<?php
require dirname(__DIR__) . '/app/bootstrap.php';

class BackupSettingsTestController extends SettingsController
{
    public array $rendered = [];

    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        $this->rendered = [$view, $data];
    }
}

$controller = new BackupSettingsTestController();
if ($controller->allowedRoles() !== ['admin']) {
    throw new RuntimeException('Les paramètres de sauvegarde doivent être réservés aux administrateurs.');
}
$_SERVER['REQUEST_METHOD'] = 'GET';
$controller->backupAction();
[$view, $data] = $controller->rendered;
if ($view !== 'admin/settings_backup' || $data['errors'] !== []) {
    throw new RuntimeException('La page des sauvegardes ne se charge pas.');
}
extract($data);
ob_start();
require ROOT . '/app/views/admin/settings_backup.php';
$html = ob_get_clean();
foreach (['name="_token"', 'name="backup_enabled"', 'name="backup_frequency"', 'name="backup_time"', 'name="backup_retention"'] as $field) {
    if (strpos($html, $field) === false) {
        throw new RuntimeException("Champ manquant : $field");
    }
}
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['backup_enabled' => '1', 'backup_frequency' => 'daily', 'backup_time' => '25:00', 'backup_retention' => '0'];
$controller->backupAction();
if (count($controller->rendered[1]['errors']) !== 2) {
    throw new RuntimeException('Le formulaire doit refuser les valeurs invalides.');
}
echo "Onglet administrateur et validation du formulaire : tests réussis.\n";
