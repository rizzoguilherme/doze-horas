<?php
// Regras puras da remição pelo estudo (LEP, Lei 7.210/1984, art. 126 e 127).
declare(strict_types=1);

// Teto diário garante as 12h "divididas, no mínimo, em 3 dias" (art. 126 §1º I).
const HORAS_POR_DIA_MAX = 4;
const HORAS_POR_DIA_REMIDO = 12;

/** Lançamentos ordenados por id; aplica o teto de 4h por data somando todas as trilhas. */
function horas_validas_por_trilha(array $lancs): array
{
    usort($lancs, fn($a, $b) => $a['id'] <=> $b['id']);
    $usadoNoDia = [];
    $porTrilha = [];
    foreach ($lancs as $l) {
        $livre = HORAS_POR_DIA_MAX - ($usadoNoDia[$l['data']] ?? 0.0);
        $valida = max(0.0, min((float) $l['horas'], $livre));
        $usadoNoDia[$l['data']] = ($usadoNoDia[$l['data']] ?? 0.0) + $valida;
        $porTrilha[$l['trilha_id']] = ($porTrilha[$l['trilha_id']] ?? 0.0) + $valida;
    }
    ksort($porTrilha);
    return $porTrilha;
}

function horas_validas_total(array $lancs, ?string $ateData = null): float
{
    if ($ateData !== null) {
        $lancs = array_filter($lancs, fn($l) => $l['data'] <= $ateData);
    }
    return (float) array_sum(horas_validas_por_trilha($lancs));
}

function dias_remidos(float $horasValidas): int
{
    return intdiv((int) floor($horasValidas), HORAS_POR_DIA_REMIDO);
}

/** Art. 127: a falta grave revoga no máximo 1/3 do tempo remido. */
function max_revogavel(int $remidosAteData, int $jaRevogados): int
{
    return max(0, intdiv($remidosAteData, 3) - $jaRevogados);
}

/** Devolve a mensagem de erro para o usuário, ou null se o lançamento for válido. */
function validar_lancamento(float $horas, string $data, float $horasJaNoDia, string $hoje): ?string
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
    if (!$d || $d->format('Y-m-d') !== $data) {
        return 'Data inválida. Use o formato AAAA-MM-DD.';
    }
    if ($horas <= 0) {
        return 'O número de horas deve ser maior que zero.';
    }
    if ($horas > HORAS_POR_DIA_MAX) {
        return 'Máximo de 4 horas de estudo por dia.';
    }
    if ($data > $hoje) {
        return 'Não é possível lançar horas em data futura.';
    }
    if ($horasJaNoDia + $horas > HORAS_POR_DIA_MAX) {
        $resta = HORAS_POR_DIA_MAX - $horasJaNoDia;
        return 'Este dia já tem ' . rtrim(rtrim(number_format($horasJaNoDia, 1, ',', ''), '0'), ',')
            . 'h lançadas; o máximo é 4 horas por dia (restam ' . rtrim(rtrim(number_format(max(0, $resta), 1, ',', ''), '0'), ',') . 'h).';
    }
    return null;
}

/** Código legível e não sequencial: 'DH' + 2 blocos → DH-K7QM-3XPA. */
function gerar_codigo(string $prefixo, int $blocos): string
{
    $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $partes = [$prefixo];
    for ($b = 0; $b < $blocos; $b++) {
        $s = '';
        for ($i = 0; $i < 4; $i++) {
            $s .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }
        $partes[] = $s;
    }
    return implode('-', $partes);
}
