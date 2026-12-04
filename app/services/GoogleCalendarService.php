<?php

class GoogleCalendarService
{
    public const DEFAULT_CALENDAR_NAME = 'MPE — Tâches';
    private const API_URL = 'https://www.googleapis.com/calendar/v3';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const STATUS_COLORS = ['a_faire' => '9', 'en_cours' => '5', 'termine' => '10'];
    private const COLOR_STATUSES = ['9' => 'a_faire', '5' => 'en_cours', '10' => 'termine'];

    public static function configurationError(): ?string
    {
        $config = CONFIG['google_calendar'] ?? [];
        foreach (['client_id', 'client_secret', 'redirect_uri', 'token_encryption_key'] as $key) {
            if (trim((string) ($config[$key] ?? '')) === '') {
                return 'La configuration Google Calendar est incomplète. Consultez la section correspondante du README.';
            }
        }
        if (strlen($config['token_encryption_key']) < 32) {
            return 'La clé de chiffrement Google Calendar doit contenir au moins 32 caractères.';
        }
        if (!filter_var($config['redirect_uri'], FILTER_VALIDATE_URL)) {
            return 'L’URL de retour Google Calendar doit être une URL absolue valide.';
        }
        $scheme = strtolower((string) parse_url($config['redirect_uri'], PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($config['redirect_uri'], PHP_URL_HOST));
        if ($scheme !== 'https' && !in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return 'L’URL de retour Google Calendar doit utiliser HTTPS (sauf en développement local).';
        }
        if (!function_exists('curl_init') || !function_exists('openssl_encrypt') || !function_exists('openssl_decrypt')) {
            return 'Les extensions PHP cURL et OpenSSL sont nécessaires pour Google Calendar.';
        }
        return null;
    }

    public static function isConnected(): bool
    {
        return self::readSetting('google_calendar_refresh_token') !== ''
            && self::readSetting('google_calendar_id') !== '';
    }

    public static function authorizationUrl(string $state): string
    {
        self::assertConfigured();
        return self::AUTH_URL . '?' . http_build_query([
            'client_id' => CONFIG['google_calendar']['client_id'],
            'redirect_uri' => CONFIG['google_calendar']['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/calendar.app.created',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    public function connect(string $code, string $requestedCalendarName = self::DEFAULT_CALENDAR_NAME): void
    {
        self::assertConfigured();
        $tokens = $this->requestToken([
            'code' => $code,
            'client_id' => CONFIG['google_calendar']['client_id'],
            'client_secret' => CONFIG['google_calendar']['client_secret'],
            'redirect_uri' => CONFIG['google_calendar']['redirect_uri'],
            'grant_type' => 'authorization_code',
        ]);

        $refreshToken = (string) ($tokens['refresh_token'] ?? '');
        if ($refreshToken === '') {
            $storedRefreshToken = self::readSetting('google_calendar_refresh_token');
            $refreshToken = $storedRefreshToken === '' ? '' : $this->decryptToken($storedRefreshToken);
        }
        if ($refreshToken === '') {
            throw new RuntimeException('Google n’a pas fourni de jeton de renouvellement. Déconnectez l’application dans votre compte Google, puis recommencez la connexion.');
        }
        self::writeSetting('google_calendar_refresh_token', $this->encryptToken($refreshToken));

        $accessToken = (string) ($tokens['access_token'] ?? '');
        if ($accessToken === '') {
            throw new RuntimeException('Google n’a pas fourni de jeton d’accès.');
        }

        $calendarId = self::readSetting('google_calendar_id');
        $calendarName = self::readSetting('google_calendar_name') ?: self::DEFAULT_CALENDAR_NAME;
        if ($calendarId !== '') {
            try {
                $calendar = $this->apiRequest('GET', '/calendars/' . rawurlencode($calendarId), [], null, $accessToken);
                $calendarName = (string) ($calendar['summary'] ?? $calendarName);
            } catch (RuntimeException $e) {
                if ($e->getCode() !== 404) {
                    throw $e;
                }
                $calendarId = '';
            }
        }

        if ($calendarId === '') {
            $calendar = $this->apiRequest('POST', '/calendars', [], [
                'summary' => $requestedCalendarName,
                'timeZone' => CONFIG['app']['timezone'],
            ], $accessToken);
            $calendarId = (string) ($calendar['id'] ?? '');
            if ($calendarId === '') {
                throw new RuntimeException('Google a créé un agenda sans fournir son identifiant.');
            }
            $calendarName = (string) ($calendar['summary'] ?? $requestedCalendarName);
            self::writeSetting('google_calendar_sync_token', '');
        }

        self::writeSetting('google_calendar_id', $calendarId);
        self::writeSetting('google_calendar_name', $calendarName);
    }

    public function disconnect(): void
    {
        self::deleteSetting('google_calendar_refresh_token');
        self::deleteSetting('google_calendar_last_sync');
    }

    public function sync(): array
    {
        self::assertConfigured();
        if (!self::isConnected()) {
            throw new RuntimeException('Connectez d’abord un compte Google Calendar dans Paramètres → Google Calendar.');
        }

        $pdo = Database::pdo();
        $lockName = 'mpe_google_calendar_' . substr(hash('sha256', CONFIG['db']['name']), 0, 32);
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 0)');
        $lock->execute([$lockName]);
        $acquired = $lock->fetchColumn();
        if ((string) $acquired !== '1') {
            throw new RuntimeException('Une synchronisation Google Calendar est déjà en cours.');
        }

        try {
            $accessToken = $this->accessToken();
            $calendarId = self::readSetting('google_calendar_id');
            $syncToken = self::readSetting('google_calendar_sync_token');
            $fullSync = $syncToken === '';
            try {
                [$events, $nextSyncToken] = $this->listEvents($calendarId, $syncToken, $accessToken);
            } catch (RuntimeException $e) {
                if ($e->getCode() !== 410 || $syncToken === '') {
                    throw $e;
                }
                self::writeSetting('google_calendar_sync_token', '');
                $fullSync = true;
                [$events, $nextSyncToken] = $this->listEvents($calendarId, '', $accessToken);
            }

            $result = ['imported' => 0, 'updated' => 0, 'deleted' => 0, 'exported' => 0];
            $seenEventIds = [];
            foreach ($events as $event) {
                if (!empty($event['id'])) {
                    $seenEventIds[$event['id']] = true;
                }
                $this->applyGoogleEvent($calendarId, $event, $accessToken, $result);
            }
            if ($fullSync) {
                $this->reconcileMissingEvents($calendarId, $seenEventIds, $accessToken, $result);
            }
            $this->applyLocalTasks($calendarId, $accessToken, $result);

            self::writeSetting('google_calendar_sync_token', $nextSyncToken);
            self::writeSetting('google_calendar_last_sync', date('Y-m-d H:i:s'));
            return $result;
        } finally {
            $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lockName]);
            if ((string) $release->fetchColumn() !== '1') {
                throw new RuntimeException('Impossible de libérer le verrou de synchronisation Google Calendar.');
            }
        }
    }

    public static function taskHash(array $task): string
    {
        return hash('sha256', json_encode(self::taskFields($task), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    public static function taskFields(array $task): array
    {
        return [
            'titre' => trim((string) ($task['titre'] ?? '')),
            'description' => (string) ($task['description'] ?? ''),
            'date_echeance' => (string) ($task['date_echeance'] ?? ''),
            'statut' => in_array($task['statut'] ?? '', ['a_faire', 'en_cours', 'termine'], true) ? $task['statut'] : 'a_faire',
            'priorite' => in_array($task['priorite'] ?? '', ['basse', 'normale', 'haute', 'urgente'], true) ? $task['priorite'] : 'normale',
        ];
    }

    public static function taskFromEvent(array $event, array $fallback = []): ?array
    {
        $summary = trim((string) ($event['summary'] ?? $fallback['titre'] ?? ''));
        $date = self::eventDate($event['start'] ?? []);
        if ($summary === '' || $date === null) {
            return null;
        }

        $private = $event['extendedProperties']['private'] ?? [];
        $color = (string) ($event['colorId'] ?? '');
        $status = self::COLOR_STATUSES[$color] ?? ($private['mpeStatus'] ?? $fallback['statut'] ?? 'a_faire');
        if (!in_array($status, ['a_faire', 'en_cours', 'termine'], true)) {
            $status = 'a_faire';
        }
        $priority = $private['mpePriority'] ?? ($fallback['priorite'] ?? 'normale');

        return self::taskFields([
            'titre' => mb_substr($summary, 0, 255),
            'description' => (string) ($event['description'] ?? ''),
            'date_echeance' => $date,
            'statut' => $status,
            'priorite' => $priority,
        ]);
    }

    public static function eventForTask(array $task, int $taskId): array
    {
        $fields = self::taskFields($task);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $fields['date_echeance']);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new RuntimeException('La tâche ne possède pas une échéance valide pour Google Calendar.');
        }
        $event = [
            'summary' => $fields['titre'],
            'start' => ['date' => $date->format('Y-m-d')],
            'end' => ['date' => $date->modify('+1 day')->format('Y-m-d')],
            'colorId' => self::STATUS_COLORS[$fields['statut']],
            'extendedProperties' => ['private' => [
                'mpeTaskId' => (string) $taskId,
                'mpeStatus' => $fields['statut'],
                'mpePriority' => $fields['priorite'],
            ]],
        ];
        if ($fields['description'] !== '') {
            $event['description'] = $fields['description'];
        }
        return $event;
    }

    public static function calendarStatus(): array
    {
        return [
            'connected' => self::isConnected(),
            'calendar_name' => self::readSetting('google_calendar_name'),
            'last_sync' => self::readSetting('google_calendar_last_sync'),
        ];
    }

    private static function eventDate(array $start): ?string
    {
        if (!empty($start['date'])) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $start['date']);
            $errors = DateTimeImmutable::getLastErrors();
            return $date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
                ? $date->format('Y-m-d')
                : null;
        }
        if (!empty($start['dateTime'])) {
            try {
                return (new DateTimeImmutable((string) $start['dateTime']))
                    ->setTimezone(new DateTimeZone(CONFIG['app']['timezone']))
                    ->format('Y-m-d');
            } catch (Exception $e) {
                return null;
            }
        }
        return null;
    }

    private static function assertConfigured(): void
    {
        $error = self::configurationError();
        if ($error !== null) {
            throw new RuntimeException($error);
        }
    }

    private function listEvents(string $calendarId, string $syncToken, string $accessToken): array
    {
        $events = [];
        $pageToken = '';
        $nextSyncToken = '';
        do {
            $query = ['maxResults' => 250, 'showDeleted' => 'true', 'singleEvents' => 'false'];
            if ($syncToken !== '') {
                $query['syncToken'] = $syncToken;
            }
            if ($pageToken !== '') {
                $query['pageToken'] = $pageToken;
            }
            $page = $this->apiRequest(
                'GET',
                '/calendars/' . rawurlencode($calendarId) . '/events',
                $query,
                null,
                $accessToken
            );
            array_push($events, ...($page['items'] ?? []));
            $pageToken = (string) ($page['nextPageToken'] ?? '');
            $nextSyncToken = (string) ($page['nextSyncToken'] ?? $nextSyncToken);
        } while ($pageToken !== '');

        if ($nextSyncToken === '') {
            throw new RuntimeException('Google n’a pas fourni de jeton pour la prochaine synchronisation.');
        }
        return [$events, $nextSyncToken];
    }

    private function applyGoogleEvent(string $calendarId, array $event, string $accessToken, array &$result): void
    {
        if (!empty($event['recurrence']) || !empty($event['recurringEventId'])) {
            return;
        }
        $eventId = (string) ($event['id'] ?? '');
        if ($eventId === '') {
            return;
        }
        $link = Database::one(
            'SELECT * FROM google_calendar_task_links WHERE calendar_id = ? AND google_event_id = ?',
            [$calendarId, $eventId]
        );
        if (($event['status'] ?? '') === 'cancelled') {
            if ($link && !(bool) $link['event_deleted']) {
                $this->markDeletedByGoogle($link, $result);
            }
            return;
        }

        $fallbackTask = $link ? ($this->taskById((int) $link['task_id'], true) ?? []) : [];
        $taskFields = self::taskFromEvent($event, $fallbackTask);
        if ($taskFields === null) {
            return;
        }
        if (!$link) {
            $taskId = (new Task())->insert($taskFields);
            $task = $this->taskById($taskId);
            $this->saveLink($taskId, $calendarId, $event, self::taskHash($task), self::taskHash($taskFields));
            $result['imported']++;
            return;
        }

        $task = $this->taskById((int) $link['task_id'], true);
        if (!$task) {
            $this->deleteEvent($calendarId, $eventId, $accessToken);
            $this->setEventDeleted((int) $link['task_id']);
            return;
        }
        if ($task['deleted_at'] !== null) {
            if (!(bool) $link['event_deleted']) {
                $this->deleteEvent($calendarId, $eventId, $accessToken);
                $this->setEventDeleted((int) $link['task_id']);
            }
            return;
        }

        $localHash = self::taskHash($task);
        $remoteHash = self::taskHash($taskFields);
        $localChanged = $localHash !== $link['last_task_hash'];
        $remoteChanged = $remoteHash !== $link['last_google_hash'];
        if (!$localChanged && !$remoteChanged) {
            return;
        }

        $remoteIsNewer = $this->googleUpdatedAt($event) > $this->taskUpdatedAt($task);
        if ($remoteChanged && (!$localChanged || $remoteIsNewer)) {
            Database::query(
                'UPDATE tasks SET titre = ?, description = ?, date_echeance = ?, statut = ?, priorite = ? WHERE id = ?',
                [...array_values($taskFields), $task['id']]
            );
            $updatedTask = $this->taskById((int) $task['id']);
            $this->saveLink((int) $task['id'], $calendarId, $event, self::taskHash($updatedTask), $remoteHash);
            $result['updated']++;
        } elseif ($localChanged) {
            $updatedEvent = $this->putTaskEvent($task, $link, $calendarId, $accessToken);
            $updatedTask = $this->taskById((int) $task['id']);
            $updatedFields = self::taskFromEvent($updatedEvent, $updatedTask) ?? $updatedTask;
            $this->saveLink((int) $task['id'], $calendarId, $updatedEvent, self::taskHash($updatedTask), self::taskHash($updatedFields));
            $result['exported']++;
        }
    }

    private function applyLocalTasks(string $calendarId, string $accessToken, array &$result): void
    {
        $tasks = Database::all('SELECT * FROM tasks ORDER BY id');
        foreach ($tasks as $task) {
            $link = Database::one('SELECT * FROM google_calendar_task_links WHERE task_id = ?', [$task['id']]);
            if ($task['deleted_at'] !== null || !$task['date_echeance']) {
                if ($link && !(bool) $link['event_deleted'] && $link['calendar_id'] === $calendarId) {
                    $this->deleteEvent($calendarId, $link['google_event_id'], $accessToken);
                    $this->setEventDeleted((int) $task['id']);
                    $result['deleted']++;
                }
                continue;
            }

            if (!$link || $link['calendar_id'] !== $calendarId || (bool) $link['event_deleted']) {
                $event = $this->apiRequest(
                    'POST',
                    '/calendars/' . rawurlencode($calendarId) . '/events',
                    [],
                    self::eventForTask($task, (int) $task['id']),
                    $accessToken
                );
                $this->saveLink((int) $task['id'], $calendarId, $event, self::taskHash($task), self::taskHash(self::taskFromEvent($event, $task) ?? $task));
                $result['exported']++;
                continue;
            }

            $taskHash = self::taskHash($task);
            if ($taskHash === $link['last_task_hash']) {
                continue;
            }
            $event = $this->putTaskEvent($task, $link, $calendarId, $accessToken);
            $fields = self::taskFromEvent($event, $task) ?? $task;
            $this->saveLink((int) $task['id'], $calendarId, $event, $taskHash, self::taskHash($fields));
            $result['exported']++;
        }
    }

    private function reconcileMissingEvents(string $calendarId, array $seenEventIds, string $accessToken, array &$result): void
    {
        $links = Database::all(
            'SELECT * FROM google_calendar_task_links WHERE calendar_id = ? AND event_deleted = 0',
            [$calendarId]
        );
        foreach ($links as $link) {
            if (isset($seenEventIds[$link['google_event_id']])) {
                continue;
            }
            try {
                $event = $this->apiRequest(
                    'GET',
                    '/calendars/' . rawurlencode($calendarId) . '/events/' . rawurlencode($link['google_event_id']),
                    [],
                    null,
                    $accessToken
                );
                $this->applyGoogleEvent($calendarId, $event, $accessToken, $result);
            } catch (RuntimeException $e) {
                if ($e->getCode() !== 404) {
                    throw $e;
                }
                $this->markDeletedByGoogle($link, $result);
            }
        }
    }

    private function markDeletedByGoogle(array $link, array &$result): void
    {
        Database::query('UPDATE tasks SET deleted_at = COALESCE(deleted_at, NOW()) WHERE id = ?', [$link['task_id']]);
        $this->setEventDeleted((int) $link['task_id']);
        $result['deleted']++;
    }

    private function putTaskEvent(array $task, array $link, string $calendarId, string $accessToken): array
    {
        $body = self::eventForTask($task, (int) $task['id']);
        if ($link['calendar_id'] !== $calendarId || (bool) $link['event_deleted']) {
            return $this->apiRequest('POST', '/calendars/' . rawurlencode($calendarId) . '/events', [], $body, $accessToken);
        }
        try {
            return $this->apiRequest(
                'PATCH',
                '/calendars/' . rawurlencode($calendarId) . '/events/' . rawurlencode($link['google_event_id']),
                [],
                $body,
                $accessToken
            );
        } catch (RuntimeException $e) {
            if ($e->getCode() !== 404) {
                throw $e;
            }
            return $this->apiRequest('POST', '/calendars/' . rawurlencode($calendarId) . '/events', [], $body, $accessToken);
        }
    }

    private function deleteEvent(string $calendarId, string $eventId, string $accessToken): void
    {
        try {
            $this->apiRequest(
                'DELETE',
                '/calendars/' . rawurlencode($calendarId) . '/events/' . rawurlencode($eventId),
                [],
                null,
                $accessToken
            );
        } catch (RuntimeException $e) {
            if ($e->getCode() !== 404) {
                throw $e;
            }
        }
    }

    private function saveLink(int $taskId, string $calendarId, array $event, string $taskHash, string $googleHash): void
    {
        $googleUpdated = null;
        if (!empty($event['updated'])) {
            try {
                $googleUpdated = (new DateTimeImmutable($event['updated']))->setTimezone(new DateTimeZone(CONFIG['app']['timezone']))->format('Y-m-d H:i:s');
            } catch (Exception $e) {
                $googleUpdated = null;
            }
        }
        Database::query(
            'INSERT INTO google_calendar_task_links
                (task_id, calendar_id, google_event_id, last_task_hash, last_google_hash, google_etag, google_updated_at, event_deleted)
             VALUES (?, ?, ?, ?, ?, ?, ?, 0)
             ON DUPLICATE KEY UPDATE calendar_id = VALUES(calendar_id), google_event_id = VALUES(google_event_id),
                last_task_hash = VALUES(last_task_hash), last_google_hash = VALUES(last_google_hash),
                google_etag = VALUES(google_etag), google_updated_at = VALUES(google_updated_at), event_deleted = 0',
            [
                $taskId,
                $calendarId,
                (string) ($event['id'] ?? ''),
                $taskHash,
                $googleHash,
                $event['etag'] ?? null,
                $googleUpdated,
            ]
        );
    }

    private function setEventDeleted(int $taskId): void
    {
        Database::query('UPDATE google_calendar_task_links SET event_deleted = 1 WHERE task_id = ?', [$taskId]);
    }

    private function taskById(int $taskId, bool $withDeleted = false): ?array
    {
        return Database::one(
            'SELECT * FROM tasks WHERE id = ?' . ($withDeleted ? '' : ' AND deleted_at IS NULL'),
            [$taskId]
        );
    }

    private function taskUpdatedAt(array $task): int
    {
        $date = $task['updated_at'] ?? $task['created_at'] ?? '';
        $timestamp = strtotime((string) $date);
        return $timestamp === false ? 0 : $timestamp;
    }

    private function googleUpdatedAt(array $event): int
    {
        $timestamp = strtotime((string) ($event['updated'] ?? ''));
        return $timestamp === false ? 0 : $timestamp;
    }

    private function accessToken(): string
    {
        $encrypted = self::readSetting('google_calendar_refresh_token');
        $refreshToken = $this->decryptToken($encrypted);
        $tokens = $this->requestToken([
            'client_id' => CONFIG['google_calendar']['client_id'],
            'client_secret' => CONFIG['google_calendar']['client_secret'],
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);
        if (empty($tokens['access_token'])) {
            throw new RuntimeException('Google n’a pas fourni de jeton d’accès.');
        }
        if (!empty($tokens['refresh_token'])) {
            self::writeSetting('google_calendar_refresh_token', $this->encryptToken($tokens['refresh_token']));
        }
        return (string) $tokens['access_token'];
    }

    private function requestToken(array $data): array
    {
        return $this->httpRequest('POST', self::TOKEN_URL, ['Content-Type: application/x-www-form-urlencoded'], http_build_query($data), true);
    }

    private function apiRequest(string $method, string $path, array $query, ?array $body, string $accessToken): array
    {
        $url = self::API_URL . $path . ($query ? '?' . http_build_query($query) : '');
        $headers = ['Authorization: Bearer ' . $accessToken, 'Accept: application/json'];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        $json = $body === null ? null : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return $this->httpRequest($method, $url, $headers, $json, false);
    }

    protected function httpRequest(string $method, string $url, array $headers, ?string $body, bool $tokenRequest): array
    {
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Impossible de démarrer la connexion HTTPS vers Google.');
        }
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);
        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException('Connexion à Google impossible : ' . $curlError);
        }
        $data = [];
        if ($response !== '') {
            try {
                $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new RuntimeException('Google a renvoyé une réponse illisible.');
            }
            if (!is_array($data)) {
                throw new RuntimeException('Google a renvoyé une réponse inattendue.');
            }
        }
        if ($status < 200 || $status >= 300) {
            $message = $data['error']['message'] ?? $data['error_description'] ?? 'requête refusée';
            $prefix = $tokenRequest ? 'Authentification Google refusée' : 'Erreur Google Calendar';
            throw new RuntimeException($prefix . ' (HTTP ' . $status . ') : ' . $message, $status);
        }
        return $data;
    }

    private function encryptToken(string $token): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($token, 'aes-256-gcm', $this->encryptionKey(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new RuntimeException('Impossible de chiffrer le jeton Google Calendar.');
        }
        return base64_encode($iv . $tag . $ciphertext);
    }

    private function decryptToken(string $encrypted): string
    {
        $packed = base64_decode($encrypted, true);
        if ($packed === false || strlen($packed) < 29) {
            throw new RuntimeException('Le jeton Google Calendar enregistré est invalide. Reconnectez le compte Google.');
        }
        $token = openssl_decrypt(substr($packed, 28), 'aes-256-gcm', $this->encryptionKey(), OPENSSL_RAW_DATA, substr($packed, 0, 12), substr($packed, 12, 16));
        if ($token === false) {
            throw new RuntimeException('Impossible de déchiffrer le jeton Google Calendar. Vérifiez MPE_GOOGLE_TOKEN_KEY.');
        }
        return $token;
    }

    private function encryptionKey(): string
    {
        return hash('sha256', CONFIG['google_calendar']['token_encryption_key'], true);
    }

    private static function readSetting(string $key): string
    {
        return (string) (Database::value('SELECT valeur FROM settings WHERE cle_parametre = ?', [$key]) ?? '');
    }

    private static function writeSetting(string $key, string $value): void
    {
        Database::query(
            'INSERT INTO settings (cle_parametre, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)',
            [$key, $value]
        );
    }

    private static function deleteSetting(string $key): void
    {
        Database::query('DELETE FROM settings WHERE cle_parametre = ?', [$key]);
    }
}
