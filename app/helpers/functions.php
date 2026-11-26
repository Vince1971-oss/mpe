<?php

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    }
    return $base;
}

function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] + $params : $params;
    return base_url() . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $path): string
{
    return base_url() . '/assets/' . ltrim($path, '/');
}

function company_logo_data_uri(): ?string
{
    $filename = basename(setting('logo_documents'));
    if ($filename === '') {
        return null;
    }

    $path = ROOT . '/storage/documents/' . $filename;
    if (!is_file($path)) {
        return null;
    }

    $image = @getimagesize($path);
    $mime = $image['mime'] ?? '';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
        return null;
    }

    $data = file_get_contents($path);
    return $data === false ? null : 'data:' . $mime . ';base64,' . base64_encode($data);
}

function money($v): string
{
    return number_format((float) $v, 2, ',', ' ') . ' €';
}

function num($v, int $dec = 2): string
{
    return number_format((float) $v, $dec, ',', ' ');
}

function dfr(?string $d): string
{
    if (!$d || str_starts_with($d, '0000')) {
        return '';
    }
    $t = strtotime($d);
    return $t ? date(strlen($d) > 10 ? 'd/m/Y H:i' : 'd/m/Y', $t) : '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function flash(?string $type = null, ?string $msg = null)
{
    if ($type !== null) {
        $_SESSION['flash'][] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function old(string $key, $default = '')
{
    return $_SESSION['old'][$key] ?? $default;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_role(string ...$roles): bool
{
    $u = current_user();
    return $u && in_array($u['role'], $roles, true);
}

function badge(string $statut): string
{
    $map = [
        'brouillon' => 'secondary', 'envoye' => 'info', 'envoyee' => 'info', 'accepte' => 'success',
        'refuse' => 'danger', 'expire' => 'warning', 'payee' => 'success', 'partielle' => 'warning',
        'impayee' => 'danger', 'a_faire' => 'secondary', 'en_cours' => 'primary', 'termine' => 'success',
        'basse' => 'secondary', 'normale' => 'info', 'haute' => 'warning', 'urgente' => 'danger',
        'admin' => 'danger', 'manager' => 'primary', 'user' => 'secondary',
    ];
    $labels = [
        'envoye' => 'Envoyé', 'envoyee' => 'Envoyée', 'accepte' => 'Accepté', 'refuse' => 'Refusé',
        'expire' => 'Expiré', 'payee' => 'Payée', 'impayee' => 'Impayée', 'a_faire' => 'À faire',
        'en_cours' => 'En cours', 'termine' => 'Terminé',
    ];
    $label = $labels[$statut] ?? ucfirst($statut);
    return '<span class="badge text-bg-' . ($map[$statut] ?? 'secondary') . '">' . e($label) . '</span>';
}

function pager(int $page, int $pages): string
{
    if ($pages <= 1) {
        return '';
    }
    $out = '<nav><ul class="pagination pagination-sm">';
    for ($i = 1; $i <= $pages; $i++) {
        if ($i !== 1 && $i !== $pages && abs($i - $page) > 2) {
            if (abs($i - $page) === 3) {
                $out .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            continue;
        }
        $q = http_build_query(array_merge($_GET, ['page' => $i]));
        $out .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="?' . e($q) . '">' . $i . '</a></li>';
    }
    return $out . '</ul></nav>';
}

function cell($v, string $format = 'text'): string
{
    if ($v === null || $v === '') {
        return '<span class="text-muted">—</span>';
    }
    return match ($format) {
        'money' => e(money($v)),
        'num' => e(num($v)),
        'num0' => e(num($v, 0)),
        'date' => e(dfr($v)),
        'badge' => badge((string) $v),
        'bool' => $v ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>',
        'color' => '<span class="badge" style="background:' . e($v) . '">' . e($v) . '</span>',
        default => e($v),
    };
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (Database::pdo()->query('SELECT cle_parametre, valeur FROM settings') as $r) {
                $cache[$r['cle_parametre']] = $r['valeur'];
            }
        } catch (Throwable $e) {
        }
    }
    return $cache[$key] ?? $default;
}

function payment_beneficiary(): string
{
    $holder = trim(setting('societe_titulaire_compte'));
    return $holder !== '' ? $holder : trim(setting('societe_nom'));
}
