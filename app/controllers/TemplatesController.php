<?php

class TemplatesController extends Controller
{
    protected array $roles = ['admin'];

    public function indexAction(): void
    {
        $this->render('templates/index', ['templates' => Database::all('SELECT * FROM document_templates ORDER BY type, nom, id'), 'title' => 'Modèles de documents']);
    }

    public function editAction(): void
    {
        $id = (int) ($this->isPost() ? $this->post('id') : $this->get('id'));
        $row = $id ? $this->found(Database::one('SELECT * FROM document_templates WHERE id = ?', [$id])) : [
            'id' => 0, 'nom' => '', 'type' => 'devis', 'couleur' => '#212529', 'disposition' => 'classique',
            'logo' => 1, 'introduction' => '', 'pied' => '', 'sujet' => '', 'message' => '', 'actif' => 1,
        ];
        $errors = [];
        if ($this->isPost()) {
            foreach (['nom', 'type', 'couleur', 'disposition', 'introduction', 'pied', 'sujet', 'message'] as $key) {
                $row[$key] = trim((string) $this->post($key, ''));
            }
            $row['logo'] = $this->post('logo') === '1' ? 1 : 0;
            $row['actif'] = $this->post('actif') === '1' ? 1 : 0;
            if ($row['nom'] === '' || mb_strlen($row['nom']) > 100) {
                $errors[] = 'Le nom est obligatoire et limité à 100 caractères.';
            }
            if (!isset(DocumentTemplate::TYPES[$row['type']]) || !in_array($row['disposition'], ['classique', 'compact'], true)
                || !preg_match('/^#[0-9a-fA-F]{6}$/', $row['couleur'])) {
                $errors[] = 'Type, disposition ou couleur invalide.';
            }
            if (mb_strlen($row['sujet']) > 255 || mb_strlen($row['message']) > 10000 || mb_strlen($row['introduction']) > 10000 || mb_strlen($row['pied']) > 10000) {
                $errors[] = 'Un des textes dépasse la longueur autorisée.';
            }
            if (!$errors) {
                $values = array_map(fn($key) => $row[$key], ['nom', 'type', 'couleur', 'disposition', 'logo', 'introduction', 'pied', 'sujet', 'message', 'actif']);
                if ($id) {
                    Database::query('UPDATE document_templates SET nom=?, type=?, couleur=?, disposition=?, logo=?, introduction=?, pied=?, sujet=?, message=?, actif=? WHERE id=?', [...$values, $id]);
                } else {
                    Database::query('INSERT INTO document_templates (nom,type,couleur,disposition,logo,introduction,pied,sujet,message,actif) VALUES (?,?,?,?,?,?,?,?,?,?)', $values);
                }
                Logger::log('modèles', $id ? 'modification' : 'création', $row['nom']);
                flash('success', 'Modèle enregistré.');
                $this->redirect('templates');
            }
        }
        $this->render('templates/form', ['row' => $row, 'errors' => $errors, 'title' => 'Modèle de document']);
    }
}
