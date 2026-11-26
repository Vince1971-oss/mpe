<?php

abstract class Controller
{
    /** Roles allowed to use this controller (empty = any authenticated user). */
    protected array $roles = [];

    public function allowedRoles(): array
    {
        return $this->roles;
    }

    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require ROOT . "/app/views/$view.php";
        $content = ob_get_clean();
        require ROOT . "/app/views/layout/$layout.php";
        unset($_SESSION['old']);
    }

    protected function redirect(string $route, array $params = []): never
    {
        header('Location: ' . url($route, $params));
        exit;
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function get(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    protected function post(string $key, $default = null)
    {
        return $_POST[$key] ?? $default;
    }

    protected function page(): int
    {
        return max(1, (int) $this->get('page', 1));
    }

    protected function abort(int $code, string $msg = ''): never
    {
        http_response_code($code);
        $this->render('layout/error', ['code' => $code, 'msg' => $msg ?: ($code === 404 ? 'Page introuvable' : 'Accès refusé')],
            current_user() ? 'main' : 'auth');
        exit;
    }

    protected function found(?array $row): array
    {
        return $row ?? $this->abort(404, 'Élément introuvable');
    }

    protected function requireManager(): void
    {
        if (!is_role('admin', 'manager')) {
            $this->abort(403, 'Action réservée aux managers et administrateurs.');
        }
    }

    protected function back(string $fallbackRoute): never
    {
        $this->redirect($fallbackRoute);
    }
}
