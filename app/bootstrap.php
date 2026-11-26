<?php
define('ROOT', dirname(__DIR__));
define('CONFIG', require ROOT . '/config/config.php');

date_default_timezone_set(CONFIG['app']['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', CONFIG['app']['debug'] ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php-error.log');

spl_autoload_register(function (string $class) {
    foreach (['core', 'models', 'controllers', 'services', 'middleware'] as $dir) {
        $file = ROOT . "/app/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require ROOT . '/app/helpers/functions.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_name('mpe_session');
if (PHP_SAPI !== 'cli') {
    session_start();
}
