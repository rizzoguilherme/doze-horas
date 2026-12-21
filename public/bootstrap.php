<?php
declare(strict_types=1);

// Local: app/ ao lado de public/. HostGator: public_html/ e ~/doze-horas/app.
define('APP_ROOT', is_dir(dirname(__DIR__) . '/app') ? dirname(__DIR__) : dirname(__DIR__) . '/doze-horas');

foreach (glob(APP_ROOT . '/app/*.php') as $f) {
    if (basename($f) !== 'config.php') require_once $f;
}

// Cookie de sessão fora do alcance de JavaScript, só em HTTPS quando houver, e não enviado por outros sites.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off']);
session_start();
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
}
