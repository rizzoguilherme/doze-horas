<?php
declare(strict_types=1);

// Local: app/ ao lado de public/. HostGator: public_html/ e ~/doze-horas/app.
define('APP_ROOT', is_dir(dirname(__DIR__) . '/app') ? dirname(__DIR__) : dirname(__DIR__) . '/doze-horas');

foreach (glob(APP_ROOT . '/app/*.php') as $f) {
    if (basename($f) !== 'config.php') require_once $f;
}

session_start();
