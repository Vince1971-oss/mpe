<?php

class SettingsController extends Controller
{
    protected array $roles = ['admin'];

    private const KEYS = [
        'societe_nom' => 'Nom de la société',
        'societe_email' => 'Email',
        'societe_telephone' => 'Téléphone',
        'societe_adresse' => 'Adresse',
        'societe_tva' => 'N° de TVA / BCE',
        'societe_iban' => 'IBAN',
        'societe_titulaire_compte' => 'Titulaire du compte bancaire',
        'taux_tva_defaut' => 'Taux de TVA par défaut (%)',
        'mention_facture' => 'Mention en pied de facture',
        'copyright_footer' => 'Copyright du pied de page',
    ];

    public function indexAction(): void
    {
        $errors = [];
        if ($this->isPost()) {
            $holder = trim((string) $this->post('societe_titulaire_compte', ''));
            if ($holder !== '' && (!mb_check_encoding($holder, 'UTF-8') || mb_strlen($holder, 'UTF-8') > 70 || preg_match('/[\r\n\x00-\x1f]/', $holder))) {
                $errors[] = 'Le titulaire du compte doit contenir au maximum 70 caractères, sans retour à la ligne.';
            }
            $file = $_FILES['logo_documents'] ?? null;
            if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'Erreur lors du téléversement du logo.';
                } elseif ($file['size'] > CONFIG['app']['max_upload']) {
                    $errors[] = 'Logo trop volumineux (max ' . round(CONFIG['app']['max_upload'] / 1048576) . ' Mo).';
                } else {
                    $image = @getimagesize($file['tmp_name']);
                    $mime = $image['mime'] ?? '';
                    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
                        $errors[] = 'Le logo doit être une image JPG, PNG ou GIF valide.';
                    }
                }
            }

            if ($errors === []) {
                $logoFilename = null;
                if ($file && $file['error'] === UPLOAD_ERR_OK) {
                    $mime = getimagesize($file['tmp_name'])['mime'];
                    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'][$mime];
                    $logoFilename = 'logo_' . bin2hex(random_bytes(16)) . '.' . $extension;
                    if (!move_uploaded_file($file['tmp_name'], ROOT . '/storage/documents/' . $logoFilename)) {
                        $errors[] = 'Impossible de sauvegarder le logo.';
                    }
                }
            }

            if ($errors === []) {
            $st = Database::pdo()->prepare('INSERT INTO settings (cle_parametre, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');
            foreach (self::KEYS as $k => $_) {
                $st->execute([$k, trim((string) $this->post($k, ''))]);
            }
                if ($logoFilename !== null) {
                    $oldLogo = setting('logo_documents');
                    $st->execute(['logo_documents', $logoFilename]);
                    if ($oldLogo !== '') {
                        $oldPath = ROOT . '/storage/documents/' . basename($oldLogo);
                        if (is_file($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                }
            Logger::log('paramètres', 'modification');
            flash('success', 'Paramètres enregistrés.');
            $this->redirect('settings');
            }
        }
        $values = [];
        foreach (self::KEYS as $k => $_) {
            $values[$k] = $this->isPost() ? trim((string) $this->post($k, '')) : setting($k);
        }
        $this->render('admin/settings', [
            'keys' => self::KEYS, 'values' => $values, 'errors' => $errors,
            'logoSrc' => company_logo_data_uri(),
            'version' => setting('version_application', '1.0.0'),
        ]);
    }

    public function mailAction(): void
    {
        if ($this->isPost()) {
            $st = Database::pdo()->prepare('INSERT INTO settings (cle_parametre, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');
            foreach (Mailer::KEYS as $k) {
                $v = trim((string) $this->post($k, ''));
                if ($k === 'smtp_pass' && $v === '') {
                    continue;
                }

                $st->execute([$k, $v]);
            }
            Logger::log('paramètres', 'modification', 'email');
            flash('success', 'Paramètres email enregistrés.');
            $this->redirect('settings/mail');
        }
        $values = [];
        foreach (Mailer::KEYS as $k) {
            $values[$k] = setting($k);
        }
        $this->render('admin/settings_mail', ['values' => $values, 'hasPass' => $values['smtp_pass'] !== '']);
    }

    public function backupAction(): void
    {
        $values = AutomaticBackup::settings();
        $errors = [];
        if ($this->isPost()) {
            foreach (['backup_enabled', 'backup_frequency', 'backup_time', 'backup_retention'] as $key) {
                $value = $this->post($key, $key === 'backup_enabled' ? '0' : '');
                $values[$key] = is_string($value) ? trim($value) : '';
            }
            $errors = AutomaticBackup::validate($values);
            if (!$errors) {
                $pdo = Database::pdo();
                $pdo->beginTransaction();
                try {
                    $st = $pdo->prepare('INSERT INTO settings (cle_parametre, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');
                    foreach (['backup_enabled', 'backup_frequency', 'backup_time', 'backup_retention'] as $key) {
                        $st->execute([$key, $values[$key]]);
                    }
                    $pdo->commit();
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    throw $e;
                }
                Logger::log('paramètres', 'modification', 'sauvegardes automatiques');
                flash('success', 'Paramètres de sauvegarde enregistrés.');
                $this->redirect('settings/backup');
            }
        }
        $this->render('admin/settings_backup', ['values' => $values, 'errors' => $errors]);
    }

    public function mailtestAction(): void
    {
        $to = trim((string) $this->post('to'));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Adresse de test invalide.');
        } elseif (!Mailer::configured()) {
            flash('danger', 'Renseignez au minimum le serveur SMTP et un email expéditeur.');
        } else {
            try {
                Mailer::send([$to], 'Test email – ' . setting('societe_nom'), '<p>Ceci est un email de test. La configuration SMTP fonctionne.</p>');
                flash('success', "Email de test envoyé à $to.");
            } catch (Exception $e) {
                flash('danger', 'Échec de l\'envoi : ' . $e->getMessage());
            }
        }
        $this->redirect('settings/mail');
    }

    public function calendarAction(): void
    {
        if (array_key_exists('code', $_GET) || array_key_exists('state', $_GET) || array_key_exists('error', $_GET)) {
            $this->googlecallbackAction();
            return;
        }
        $this->render('admin/settings_google_calendar', [
            'configurationError' => GoogleCalendarService::configurationError(),
            'status' => GoogleCalendarService::calendarStatus(),
        ]);
    }

    public function googleconnectAction(): void
    {
        if (!$this->isPost()) {
            $this->abort(405, 'La connexion doit être lancée par une requête POST.');
        }
        $error = GoogleCalendarService::configurationError();
        if ($error !== null) {
            flash('danger', $error);
            $this->redirect('settings/calendar');
        }

        $name = $this->post('calendar_name', '');
        $name = is_string($name) ? trim($name) : '';
        if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > 255 || preg_match('/[\x00-\x1f\x7f]/', $name)) {
            flash('danger', 'Le nom de l’agenda doit contenir entre 1 et 255 caractères, sans caractères de contrôle.');
            $this->redirect('settings/calendar');
        }

        $state = bin2hex(random_bytes(32));
        $_SESSION['google_calendar_oauth_state'] = $state;
        $_SESSION['google_calendar_oauth_name'] = $name;
        header('Location: ' . GoogleCalendarService::authorizationUrl($state));
        exit;
    }

    public function googlecallbackAction(): void
    {
        $expectedState = (string) ($_SESSION['google_calendar_oauth_state'] ?? '');
        $calendarName = (string) ($_SESSION['google_calendar_oauth_name'] ?? GoogleCalendarService::DEFAULT_CALENDAR_NAME);
        unset($_SESSION['google_calendar_oauth_state'], $_SESSION['google_calendar_oauth_name']);
        $state = (string) $this->get('state', '');
        if ($expectedState === '' || !hash_equals($expectedState, $state)) {
            $this->abort(403, 'La vérification de sécurité Google a échoué. Recommencez la connexion.');
        }
        if ($this->get('error')) {
            flash('danger', 'La connexion à Google Calendar a été annulée ou refusée.');
            $this->redirect('settings/calendar');
        }

        try {
            $code = (string) $this->get('code', '');
            if ($code === '') {
                throw new RuntimeException('Google n’a pas fourni de code d’autorisation.');
            }
            (new GoogleCalendarService())->connect($code, $calendarName);
            if (!GoogleCalendarService::isConnected()) {
                throw new RuntimeException('Google a répondu, mais les informations de connexion n’ont pas été enregistrées. Vérifiez la base de données utilisée par le site.');
            }
            Logger::log('paramètres', 'connexion', 'Google Calendar');
            flash('success', 'Le compte Google Calendar est connecté. Lancez une synchronisation pour transférer les tâches.');
        } catch (Throwable $e) {
            error_log($e);
            flash('danger', 'Connexion Google Calendar impossible : ' . $e->getMessage());
        }
        $this->redirect('settings/calendar');
    }

    public function googlesyncAction(): void
    {
        if (!$this->isPost()) {
            $this->abort(405, 'La synchronisation doit être lancée par une requête POST.');
        }
        try {
            $result = (new GoogleCalendarService())->sync();
            Logger::log('agenda', 'synchronisation', 'Google Calendar');
            flash('success', sprintf(
                'Synchronisation terminée : %d tâche(s) importée(s), %d mise(s) à jour, %d exportée(s), %d supprimée(s).',
                $result['imported'],
                $result['updated'],
                $result['exported'],
                $result['deleted']
            ));
        } catch (Throwable $e) {
            error_log($e);
            flash('danger', 'Échec de la synchronisation Google Calendar : ' . $e->getMessage());
        }
        $this->redirect('agenda');
    }

    public function googledisconnectAction(): void
    {
        if (!$this->isPost()) {
            $this->abort(405, 'La déconnexion doit être lancée par une requête POST.');
        }
        (new GoogleCalendarService())->disconnect();
        Logger::log('paramètres', 'déconnexion', 'Google Calendar');
        flash('success', 'Le compte Google Calendar a été déconnecté. Les tâches et l’agenda Google ne sont pas supprimés.');
        $this->redirect('settings/calendar');
    }
}