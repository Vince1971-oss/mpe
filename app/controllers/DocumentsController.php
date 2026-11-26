<?php

class DocumentsController extends Controller
{
    public function indexAction(): void
    {
        $q = trim((string) $this->get('q', ''));
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(t.nom_fichier LIKE ? OR c.nom LIKE ? OR cl.nom LIKE ? OR cl.societe LIKE ? OR f.societe LIKE ?)';
            $params = array_fill(0, 5, "%$q%");
        }
        if ($cat = (int) $this->get('category_id')) {
            $where[] = 't.category_id = ?';
            $params[] = $cat;
        }
        $res = (new Document())->paginate(implode(' AND ', $where), $params, $this->page());
        $this->render('suivi/documents', [
            'res' => $res, 'q' => $q, 'categories' => (new Category())->choices('document'),
        ]);
    }

    public function createAction(): void
    {
        $errors = [];
        if ($this->isPost()) {
            $file = $_FILES['fichier'] ?? null;
            $ext = $file ? strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) : '';
            if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Aucun fichier reçu ou erreur de téléversement.';
            } elseif ($file['size'] > CONFIG['app']['max_upload']) {
                $errors[] = 'Fichier trop volumineux (max ' . round(CONFIG['app']['max_upload'] / 1048576) . ' Mo).';
            } elseif (!in_array($ext, CONFIG['app']['upload_ext'], true)) {
                $errors[] = 'Type de fichier non autorisé (' . implode(', ', CONFIG['app']['upload_ext']) . ').';
            }
            if (!$errors) {
                $stored = bin2hex(random_bytes(16)) . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], ROOT . '/storage/documents/' . $stored)) {
                    $errors[] = 'Impossible de sauvegarder le fichier.';
                } else {
                    $id = (new Document())->insert([
                        'client_id' => (int) $this->post('client_id') ?: null,
                        'fournisseur_id' => (int) $this->post('fournisseur_id') ?: null,
                        'category_id' => (int) $this->post('category_id') ?: null,
                        'uploaded_by' => current_user()['id'],
                        'nom_fichier' => mb_substr(basename($file['name']), 0, 255),
                        'chemin' => $stored,
                        'taille' => $file['size'],
                    ]);
                    Logger::log('documents', 'ajout', $file['name'] . " (#$id)");
                    flash('success', 'Document ajouté.');
                    $this->redirect('documents');
                }
            }
        }
        $this->render('suivi/document_form', [
            'errors' => $errors, 'categories' => (new Category())->choices('document'),
            'clients' => (new Client())->choices(), 'fournisseurs' => (new Fournisseur())->choices(),
        ]);
    }

    public function downloadAction(): void
    {
        $doc = $this->found((new Document())->find((int) $this->get('id')));
        $path = ROOT . '/storage/documents/' . basename($doc['chemin']);
        if (!is_file($path)) {
            $this->abort(404, 'Fichier introuvable sur le disque.');
        }
        $mime = mime_content_type($path) ?: 'application/octet-stream';
        $inline = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/gif'], true);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($doc['nom_fichier']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function deleteAction(): void
    {
        $this->requireManager();
        $doc = $this->found((new Document())->find((int) $this->post('id')));
        (new Document())->delete($doc['id']);
        Logger::log('documents', 'suppression', $doc['nom_fichier']);
        flash('success', 'Document déplacé dans la corbeille.');
        $this->redirect('documents');
    }
}
