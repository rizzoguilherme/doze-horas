<?php
// Padrão: SQLite em data/doze.sqlite. Para MySQL, defina DB_DSN/DB_USER/DB_PASS no ambiente.
return [
    'dsn'  => getenv('DB_DSN') ?: 'sqlite:' . APP_ROOT . '/data/doze.sqlite',
    'user' => getenv('DB_USER') ?: null,
    'pass' => getenv('DB_PASS') ?: null,
];
