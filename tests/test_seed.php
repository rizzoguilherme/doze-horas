<?php
declare(strict_types=1);

function test_seed_consistente(): void
{
    $pdo = nova_conexao('sqlite::memory:');
    restaurar_demo($pdo);
    $t1 = totais_impacto($pdo);
    eq(4, $t1['total']['estados_participantes']);
    eq(['BA', 'MG', 'RJ', 'RN'], array_keys($t1['estados']));
    eq(true, count(vitrine($pdo)) >= 3, 'vitrine com ao menos 3 perfis');
    eq(4, $t1['total']['interesses']);
    eq(1, $t1['total']['aceitos']);
    eq(1, (int) $pdo->query('SELECT COUNT(*) FROM revogacoes')->fetchColumn());
    eq(7, (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn(), 'usuários: 4 unidades + 3 empresas');
}

function test_seed_deterministico(): void
{
    $pdo = nova_conexao('sqlite::memory:');
    restaurar_demo($pdo);
    $a = totais_impacto($pdo);
    $codigosA = $pdo->query('SELECT codigo_perfil FROM presos ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    restaurar_demo($pdo);
    eq($a, totais_impacto($pdo));
    eq($codigosA, $pdo->query('SELECT codigo_perfil FROM presos ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
}

function test_seed_respeita_teto_diario(): void
{
    $pdo = nova_conexao('sqlite::memory:');
    restaurar_demo($pdo);
    $max = (float) $pdo->query('SELECT MAX(s) FROM (SELECT SUM(horas) AS s FROM lancamentos GROUP BY preso_id, data)')->fetchColumn();
    eq(true, $max <= 4.0, 'teto de 4h/dia');
}
