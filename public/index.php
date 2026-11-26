<?php
require dirname(__DIR__) . '/app/bootstrap.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

try {
    if (isset($_SERVER['MPE_NOT_FOUND']) || isset($_SERVER['REDIRECT_MPE_NOT_FOUND'])) {
        (new ErrorController())->notFoundAction();
    }

    $route = $_GET['r'] ?? 'dashboard';
    if (!is_string($route)) {
        (new ErrorController())->notFoundAction();
    }
    $route = trim($route, '/');
    $route = $route === '' ? 'dashboard' : strtolower($route);
    if (!preg_match('/\A[a-z]+(?:\/[a-z]+)?\z/', $route)) {
        (new ErrorController())->notFoundAction();
    }
    [$module, $action] = array_pad(explode('/', $route, 2), 2, 'index');
    $class = ucfirst($module) . 'Controller';
    $method = $action . 'Action';

    if (!class_exists($class) || !is_subclass_of($class, 'Controller')
        || (new ReflectionClass($class))->isAbstract() || !method_exists($class, $method)
        || !(new ReflectionMethod($class, $method))->isPublic()) {
        (new ErrorController())->notFoundAction();
    }

    $controller = new $class();

    if (!($controller instanceof AuthController) && !current_user()) {
        header('Location: ' . url('auth/login'));
        exit;
    }
    if (current_user()) {
        $roles = $controller->allowedRoles();
        if ($roles && !in_array(current_user()['role'], $roles, true)) {
            $controller = new ErrorController();
            $method = 'forbiddenAction';
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['_token'] ?? '';
        if (!hash_equals(csrf_token(), (string) $token)) {
            http_response_code(419);
            exit('Session expirée ou jeton CSRF invalide. Rechargez la page.');
        }
    }
    if (current_user() && $_SERVER['REQUEST_METHOD'] === 'GET' && $module !== 'auth'
        && $module !== 'recurringinvoices' && !($controller instanceof ErrorController)) {
        $result = RecurringInvoiceService::processDue(date('Y-m-d'));
        if ($result['created']) {
            flash('success', $result['created'] . ' facture(s) récurrente(s) créée(s) en brouillon.');
        }
        foreach ($result['errors'] as $error) {
            flash('danger', $error);
        }
    }
    $controller->$method();
} catch (Throwable $e) {
    error_log($e);
    http_response_code(500);
    echo CONFIG['app']['debug']
        ? '<pre>' . e($e) . '</pre>'
        : 'Une erreur est survenue.';
}
