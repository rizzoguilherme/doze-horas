<?php
declare(strict_types=1);

function l(int $id, int $trilha, string $data, float $horas): array
{
    return ['id' => $id, 'trilha_id' => $trilha, 'data' => $data, 'horas' => $horas];
}

function test_doze_horas_viram_um_dia(): void
{
    $lancs = [l(1, 1, '2026-12-01', 4), l(2, 1, '2026-12-02', 4), l(3, 1, '2026-12-03', 4)];
    eq(12.0, horas_validas_total($lancs));
    eq(1, dias_remidos(12.0));
}

function test_teto_quatro_horas_por_dia(): void
{
    $lancs = [l(1, 1, '2026-12-01', 4), l(2, 1, '2026-12-01', 3)];
    eq(4.0, horas_validas_total($lancs));
}

function test_teto_divide_por_ordem_de_id(): void
{
    $lancs = [l(2, 20, '2026-12-01', 3), l(1, 10, '2026-12-01', 3)];
    eq([10 => 3.0, 20 => 1.0], horas_validas_por_trilha($lancs));
}

function test_onze_horas_zero_dias(): void
{
    eq(0, dias_remidos(11.9));
}

function test_ate_data_corta(): void
{
    $lancs = [l(1, 1, '2026-12-01', 4), l(2, 1, '2026-12-02', 4), l(3, 1, '2026-12-03', 4)];
    eq(8.0, horas_validas_total($lancs, '2026-12-02'));
}

function test_max_revogavel(): void
{
    eq(3, max_revogavel(10, 0));
    eq(0, max_revogavel(10, 3));
    eq(0, max_revogavel(2, 0));
}

function test_validar_lancamento(): void
{
    $hoje = '2026-12-20';
    eq(true, str_contains((string) validar_lancamento(0, '2026-12-10', 0, $hoje), 'maior que zero'));
    eq(true, str_contains((string) validar_lancamento(5, '2026-12-10', 0, $hoje), '4 horas'));
    eq(true, str_contains((string) validar_lancamento(2, '2026-12-25', 0, $hoje), 'futura'));
    eq(true, str_contains((string) validar_lancamento(2, '2026-12-10', 3.0, $hoje), '4 horas'));
    eq(true, str_contains((string) validar_lancamento(2, '10/12/2026', 0, $hoje), 'Data'));
    eq(null, validar_lancamento(2, '2026-12-10', 2.0, $hoje));
}

function test_formato_codigo(): void
{
    eq(1, preg_match('/^DH-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', gerar_codigo('DH', 2)));
    eq(1, preg_match('/^P-[A-HJ-NP-Z2-9]{4}$/', gerar_codigo('P', 1)));
}
