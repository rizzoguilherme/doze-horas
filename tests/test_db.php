<?php
declare(strict_types=1);

function test_migrar_cria_tabelas(): void
{
    $pdo = pdo_teste();
    $n = (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchColumn();
    eq(10, $n, 'tabelas');
    migrar($pdo); // idempotente
    eq(1, (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn(), 'foreign_keys');
}
