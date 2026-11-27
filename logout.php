<?php
declare(strict_types=1);
require __DIR__ . '/config/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('painel.php');
}
verify_csrf();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $parameters = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $parameters['path'], $parameters['domain'], $parameters['secure'], $parameters['httponly']);
}
session_destroy();
redirect('login.php');
