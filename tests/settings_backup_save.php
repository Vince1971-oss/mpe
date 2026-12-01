<?php
require dirname(__DIR__) . '/app/bootstrap.php';

class Database
{
    public static array $values = [];
    public static bool $committed = false;

    public static function all(string $sql, array $params = []): array
    {
        return [];
    }

    public static function pdo(): BackupSettingsFakeConnection
    {
        return new BackupSettingsFakeConnection();
    }

    public static function query(string $sql, array $params = []): void
    {
    }
}

class BackupSettingsFakeConnection
{
    public function beginTransaction(): bool { return true; }
    public function commit(): bool { Database::$committed = true; return true; }
    public function rollBack(): bool { return true; }
    public function prepare(string $sql): BackupSettingsFakeStatement { return new BackupSettingsFakeStatement(); }
}

class BackupSettingsFakeStatement
{
    public function execute(array $params): bool
    {
        Database::$values[$params[0]] = $params[1];
        return true;
    }
}

class BackupSettingsRedirect extends RuntimeException {}

class BackupSettingsSaveController extends SettingsController
{
    protected function redirect(string $route, array $params = []): never
    {
        throw new BackupSettingsRedirect($route);
    }
}

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['backup_frequency' => 'weekly', 'backup_time' => '18:30', 'backup_retention' => '12'];
try {
    (new BackupSettingsSaveController())->backupAction();
    throw new RuntimeException('La sauvegarde doit rediriger après enregistrement.');
} catch (BackupSettingsRedirect $redirect) {
    if ($redirect->getMessage() !== 'settings/backup') {
        throw new RuntimeException('Redirection incorrecte.');
    }
}
if (!Database::$committed || Database::$values !== [
    'backup_enabled' => '0',
    'backup_frequency' => 'weekly',
    'backup_time' => '18:30',
    'backup_retention' => '12',
]) {
    throw new RuntimeException('Les paramètres soumis ne sont pas correctement enregistrés.');
}
echo "Enregistrement des paramètres : test réussi.\n";
