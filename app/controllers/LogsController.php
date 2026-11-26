<?php

class LogsController extends Controller
{
    protected array $roles = ['admin'];

    public function indexAction(): void
    {
        $where = [];
        $params = [];
        if (($m = trim((string) $this->get('module', ''))) !== '') {
            $where[] = 'l.module = ?';
            $params[] = $m;
        }
        if (($q = trim((string) $this->get('q', ''))) !== '') {
            $where[] = '(l.action LIKE ? OR l.details LIKE ?)';
            array_push($params, "%$q%", "%$q%");
        }
        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $per = 30;
        $total = (int) Database::value("SELECT COUNT(*) FROM logs l $w", $params);
        $pages = max(1, (int) ceil($total / $per));
        $page = min($this->page(), $pages);
        $rows = Database::all("SELECT l.*, CONCAT_WS(' ', u.prenom, u.nom) AS user_label FROM logs l LEFT JOIN users u ON u.id = l.user_id $w ORDER BY l.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $params);
        $modules = array_column(Database::all('SELECT DISTINCT module FROM logs ORDER BY module'), 'module');
        $this->render('admin/logs', compact('rows', 'page', 'pages', 'total', 'modules', 'q', 'm'));
    }
}
