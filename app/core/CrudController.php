<?php

abstract class CrudController extends Controller
{
    protected string $route;
    protected string $title;
    protected string $singular;
    protected string $modelClass;
    protected array $searchCols = [];
    /** key => [label, format] ; formats: text, money, date, badge, bool, num */
    protected array $listCols = [];
    protected string $order = 't.id DESC';
    protected string $icon = 'bi-circle';

    abstract protected function fields(): array;

    protected function model(): Model
    {
        return new $this->modelClass();
    }

    protected function listFilter(): array
    {
        return ['', []];
    }

    protected function prepare(array $data, ?int $id, array &$errors): array
    {
        return $data;
    }

    protected function afterSave(int $id, array $data, bool $isNew): void
    {
    }

    protected function canDelete(array $row): ?string
    {
        return null;
    }

    public function indexAction(): void
    {
        [$where, $params] = $this->listFilter();
        $q = trim((string) $this->get('q', ''));
        if ($q !== '' && $this->searchCols) {
            $likes = [];
            foreach ($this->searchCols as $c) {
                $likes[] = "$c LIKE ?";
                $params[] = '%' . $q . '%';
            }
            $where = ($where ? "($where) AND " : '') . '(' . implode(' OR ', $likes) . ')';
        }
        $res = $this->model()->paginate($where, $params, $this->page(), $this->order);
        $this->render('crud/index', $this->viewVars() + ['res' => $res, 'q' => $q]);
    }

    public function createAction(): void
    {
        $this->form(null);
    }

    public function editAction(): void
    {
        $id = (int) $this->get('id');
        $this->found($this->model()->find($id));
        $this->form($id);
    }

    public function deleteAction(): void
    {
        $this->requireManager();
        $id = (int) $this->post('id');
        $row = $this->found($this->model()->find($id));
        if ($msg = $this->canDelete($row)) {
            flash('danger', $msg);
            $this->redirect($this->route);
        }
        try {
            $this->model()->delete($id);
            Logger::log($this->route, 'suppression', "#$id");
            flash('success', $this->model()->isSoft() ? 'Élément déplacé dans la corbeille.' : 'Élément supprimé.');
        } catch (PDOException $e) {
            flash('danger', "Suppression impossible : l'élément est utilisé ailleurs.");
        }
        $this->redirect($this->route);
    }

    protected function viewVars(): array
    {
        return [
            'route' => $this->route, 'title' => $this->title, 'singular' => $this->singular,
            'fields' => $this->fields(), 'listCols' => $this->listCols, 'icon' => $this->icon,
        ];
    }

    protected function form(?int $id): void
    {
        $model = $this->model();
        $row = $id ? $model->find($id) : [];
        $errors = [];
        if ($this->isPost()) {
            $data = $this->collect($this->fields(), $id, $errors);
            $data = $this->prepare($data, $id, $errors);
            if (!$errors) {
                try {
                    if ($id) {
                        $model->update($id, $data);
                    } else {
                        $id = $model->insert($data);
                    }
                    $isNew = !$this->get('id');
                    Logger::log($this->route, $isNew ? 'création' : 'modification', "#$id");
                    $this->afterSave($id, $data, $isNew);
                    flash('success', 'Enregistré avec succès.');
                    $this->redirect($this->route);
                } catch (PDOException $e) {
                    $errors[] = $e->getCode() === '23000' ? 'Une valeur doit être unique (doublon détecté).' : 'Erreur base de données.';
                    if (CONFIG['app']['debug']) {
                        $errors[] = $e->getMessage();
                    }
                }
            }
            $_SESSION['old'] = $_POST;
            $row = array_merge($row ?: [], $_POST);
        }
        $this->render('crud/form', $this->viewVars() + ['row' => $row ?: [], 'id' => $id, 'errors' => $errors]);
    }

    protected function collect(array $fields, ?int $id, array &$errors): array
    {
        $data = [];
        foreach ($fields as $f) {
            $name = $f['name'];
            $type = $f['type'] ?? 'text';
            $label = $f['label'];
            $required = !empty($f['required']);

            if ($type === 'checkbox') {
                $data[$name] = isset($_POST[$name]) ? 1 : 0;
                continue;
            }
            $val = trim((string) ($_POST[$name] ?? ''));

            if ($type === 'password') {
                if ($val === '') {
                    if (!$id && $required) {
                        $errors[] = "$label est obligatoire.";
                    }
                    continue;
                }
                if (strlen($val) < 8) {
                    $errors[] = "$label : 8 caractères minimum.";
                    continue;
                }
                $data[$name] = password_hash($val, PASSWORD_DEFAULT);
                continue;
            }
            if ($val === '') {
                if ($required) {
                    $errors[] = "$label est obligatoire.";
                }
                $data[$name] = array_key_exists('default', $f) && $type === 'number' && $required ? $f['default'] : null;
                continue;
            }
            switch ($type) {
                case 'email':
                    if (!filter_var($val, FILTER_VALIDATE_EMAIL)) {
                        $errors[] = "$label n'est pas une adresse valide.";
                    }
                    break;
                case 'number':
                    $val = str_replace(',', '.', $val);
                    if (!is_numeric($val)) {
                        $errors[] = "$label doit être un nombre.";
                    }
                    break;
                case 'date':
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $val) || !strtotime($val)) {
                        $errors[] = "$label n'est pas une date valide.";
                    }
                    break;
                case 'select':
                    if (isset($f['options']) && !array_key_exists($val, $f['options'])) {
                        $errors[] = "$label : valeur invalide.";
                    }
                    break;
            }
            $data[$name] = $val;
        }
        return $data;
    }
}
