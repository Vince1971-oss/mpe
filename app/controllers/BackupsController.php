<?php

class BackupsController extends Controller
{
    protected array $roles = ['admin'];

    private function dir(): string
    {
        return ROOT . '/storage/backups';
    }

    public function indexAction(): void
    {
        $files = [];
        foreach (glob($this->dir() . '/*.sql') ?: [] as $f) {
            $files[] = ['name' => basename($f), 'size' => filesize($f), 'date' => date('Y-m-d H:i:s', filemtime($f))];
        }
        usort($files, fn($a, $b) => strcmp($b['name'], $a['name']));
        $this->render('admin/backups', ['files' => $files]);
    }

    public function createAction(): void
    {
        $retention = CONFIG['backup']['retention'] ?? BackupService::DEFAULT_RETENTION;
        $path = BackupService::create($this->dir(), (int) $retention);
        $name = basename($path);
        Logger::log('sauvegardes', 'création', $name);
        flash('success', "Sauvegarde $name créée.");
        $this->redirect('backups');
    }

    public function downloadAction(): void
    {
        $path = $this->path((string) $this->get('file'));
        header('Content-Type: application/sql');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        readfile($path);
        exit;
    }

    public function deleteAction(): void
    {
        $path = $this->path((string) $this->post('file'));
        unlink($path);
        Logger::log('sauvegardes', 'suppression', basename($path));
        flash('success', 'Sauvegarde supprimée.');
        $this->redirect('backups');
    }

    private function path(string $name): string
    {
        if (!preg_match('/^mpe_\d{8}_\d{6}\.sql$/', $name) || !is_file($this->dir() . '/' . $name)) {
            $this->abort(404, 'Sauvegarde introuvable.');
        }
        return $this->dir() . '/' . $name;
    }
}
