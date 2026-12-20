<?php
// Runner mínimo: carrega app/*.php e tests/test_*.php e executa toda função test_*.
// Uso: php tests/run.php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
foreach (glob(APP_ROOT . '/app/*.php') as $f) {
    if (basename($f) !== 'config.php') require_once $f;
}

final class FalhaTeste extends Exception {}

function eq(mixed $esperado, mixed $obtido, string $msg = ''): void
{
    if ($esperado !== $obtido) {
        throw new FalhaTeste(($msg ? "$msg: " : '') . 'esperado ' . var_export($esperado, true) . ', obtido ' . var_export($obtido, true));
    }
}

function lanca(callable $fn, string $classe): void
{
    try {
        $fn();
    } catch (Throwable $t) {
        if ($t instanceof $classe) return;
        throw new FalhaTeste("esperava $classe, veio " . get_class($t) . ': ' . $t->getMessage());
    }
    throw new FalhaTeste("esperava $classe, nada foi lançado");
}

function pdo_teste(): PDO
{
    $pdo = nova_conexao('sqlite::memory:');
    migrar($pdo);
    return $pdo;
}

foreach (glob(__DIR__ . '/test_*.php') as $f) require_once $f;

$ok = 0;
$falhas = [];
foreach (get_defined_functions()['user'] as $fn) {
    if (!str_starts_with($fn, 'test_')) continue;
    try {
        $fn();
        $ok++;
    } catch (Throwable $t) {
        $falhas[] = "FALHA $fn: " . $t->getMessage() . ' (' . basename($t->getFile()) . ':' . $t->getLine() . ')';
    }
}
foreach ($falhas as $l) echo $l, PHP_EOL;
echo $falhas ? 'FALHAS ' . count($falhas) . ", OK $ok" : "OK $ok", PHP_EOL;
exit($falhas ? 1 : 0);
