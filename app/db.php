<?php
declare(strict_types=1);

function nova_conexao(string $dsn, ?string $user = null, ?string $pass = null): PDO
{
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    if (str_starts_with($dsn, 'sqlite:')) {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

/** Conexão única da aplicação, configurada por app/config.php (DB_DSN). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $cfg = require APP_ROOT . '/app/config.php';
        $pdo = nova_conexao($cfg['dsn'], $cfg['user'], $cfg['pass']);
    }
    return $pdo;
}

function migrar(PDO $pdo): void
{
    $sql = file_get_contents(APP_ROOT . '/app/schema.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
}
