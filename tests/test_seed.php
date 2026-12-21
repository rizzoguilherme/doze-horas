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
    eq(5, $t1['total']['interesses']);
    eq(2, $t1['total']['aceitos'], 'aceito + contratado');
    eq(1, $t1['total']['contratados']);
    eq(7, (int) $pdo->query('SELECT COUNT(*) FROM leituras')->fetchColumn());
    eq(true, linha($pdo, 'SELECT saida FROM presos WHERE id = 13')['saida'] > linha($pdo, 'SELECT MAX(data) AS d FROM lancamentos WHERE preso_id = 13')['d'], 'saída depois do último estudo');
    eq(1, (int) $pdo->query('SELECT COUNT(*) FROM revogacoes')->fetchColumn());
    eq(16, (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn(), 'usuários: 4 unidades + 4 escritórios + 3 empresas + 1 dev + 4 gestores');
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

function test_seed_tem_pessoa_a_quatro_horas_de_concluir(): void
{
    $pdo = nova_conexao('sqlite::memory:');
    restaurar_demo($pdo);
    $p = linha($pdo, 'SELECT * FROM presos WHERE id = 4');
    eq(1, (int) $p['opt_in_vitrine'], 'está na vitrine');
    $prog = current(array_filter(progresso_trilhas($pdo, 4), fn($t) => $t['trilha']['nome'] === 'Programação web básica'));
    eq(156.0, $prog['horas_validas'], 'um lançamento de 4h conclui a trilha');
    $ultimo = $pdo->query('SELECT MAX(data) FROM lancamentos WHERE preso_id = 4')->fetchColumn();
    eq(true, $ultimo < '2026-12-20', 'sem lançamento no futuro');
}
