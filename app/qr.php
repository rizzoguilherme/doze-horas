<?php
// Gerador de QR Code SVG (ISO/IEC 18004, modo Byte, ECC-L, versões 1 a 10 — até 271 bytes).
// PHP puro, zero dependências externas, funciona offline e na impressão da certidão.
declare(strict_types=1);

/** Retorna um <svg> limpo e escaneável para a string $texto. */
function qr_svg(string $texto, string $classe = 'qr-svg', string $rotulo = 'QR Code de verificação'): string
{
    $m = qr_matriz($texto);
    $n = count($m);
    $quiet = 4; // margem branca mínima da norma; com 3 alguns celulares falham sobre fundo escuro
    $tam = $n + $quiet * 2;
    $d = '';
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            if ($m[$y][$x]) {
                $d .= 'M' . ($x + $quiet) . ',' . ($y + $quiet) . 'h1v1h-1z';
            }
        }
    }
    return '<svg class="' . e($classe) . '" viewBox="0 0 ' . $tam . ' ' . $tam . '" role="img" aria-label="' . e($rotulo) . '" shape-rendering="crispEdges">'
        . '<rect width="' . $tam . '" height="' . $tam . '" fill="#ffffff"/>'
        . '<path d="' . $d . '" fill="#141c18"/>'
        . '</svg>';
}

/** Constrói a matriz booleana NxN do QR Code (ECC nível L, modo Byte). */
function qr_matriz(string $texto): array
{
    // Tabela por versão (ECC-L): [totalDataCodewords, ecCodewordsPorBloco, blocosGrupo1, dadosPorBloco1, blocosGrupo2, dadosPorBloco2, alinhamentos]
    $specs = [
        1  => [19,  7,  1, 19, 0, 0,  []],
        2  => [34,  10, 1, 34, 0, 0,  [6, 18]],
        3  => [55,  15, 1, 55, 0, 0,  [6, 22]],
        4  => [80,  20, 1, 80, 0, 0,  [6, 26]],
        5  => [108, 26, 1, 108, 0, 0, [6, 30]],
        6  => [136, 18, 2, 68, 0, 0,  [6, 34]],
        7  => [156, 20, 2, 78, 0, 0,  [6, 22, 38]],
        8  => [194, 24, 2, 97, 0, 0,  [6, 24, 42]],
        9  => [232, 30, 2, 116, 0, 0, [6, 26, 46]],
        10 => [274, 18, 2, 68, 2, 69, [6, 28, 50]],
    ];

    $bytes = array_values(unpack('C*', $texto) ?: []);
    $len = count($bytes);
    $ver = null;
    foreach ($specs as $v => $sp) {
        $charBits = $v <= 9 ? 8 : 16;
        $capBits = $sp[0] * 8;
        if (4 + $charBits + $len * 8 <= $capBits) {
            $ver = $v;
            break;
        }
    }
    if ($ver === null) {
        throw new InvalidArgumentException('Texto grande demais para o gerador QR interno.');
    }

    [$totalData, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data, $aligns] = $specs[$ver];

    // 1. Fluxo de bits: modo Byte (0100) + comprimento + dados + terminador + padding
    $bits = [];
    $pushBits = static function (int $val, int $count) use (&$bits): void {
        for ($i = $count - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    };
    $pushBits(0b0100, 4);
    $pushBits($len, $ver <= 9 ? 8 : 16);
    foreach ($bytes as $b) {
        $pushBits($b, 8);
    }
    $maxBits = $totalData * 8;
    $term = min(4, $maxBits - count($bits));
    $pushBits(0, $term);
    while (count($bits) % 8 !== 0) {
        $bits[] = 0;
    }
    $dataCw = [];
    for ($i = 0; $i < count($bits); $i += 8) {
        $v = 0;
        for ($j = 0; $j < 8; $j++) $v = ($v << 1) | $bits[$i + $j];
        $dataCw[] = $v;
    }
    $pads = [0xEC, 0x11];
    $pi = 0;
    while (count($dataCw) < $totalData) {
        $dataCw[] = $pads[$pi++ & 1];
    }

    // 2. Divisão em blocos + Reed-Solomon GF(256)
    $blocks = [];
    $ecBlocks = [];
    $offset = 0;
    $gen = qr_rs_gen($ecPerBlock);
    for ($i = 0; $i < $g1Blocks; $i++) {
        $blk = array_slice($dataCw, $offset, $g1Data);
        $offset += $g1Data;
        $blocks[] = $blk;
        $ecBlocks[] = qr_rs_rem($blk, $gen);
    }
    for ($i = 0; $i < $g2Blocks; $i++) {
        $blk = array_slice($dataCw, $offset, $g2Data);
        $offset += $g2Data;
        $blocks[] = $blk;
        $ecBlocks[] = qr_rs_rem($blk, $gen);
    }

    // Intercalação dos codewords de dados e de correção
    $finalCw = [];
    $maxDataLen = max($g1Data, $g2Data);
    for ($i = 0; $i < $maxDataLen; $i++) {
        foreach ($blocks as $blk) {
            if (isset($blk[$i])) $finalCw[] = $blk[$i];
        }
    }
    for ($i = 0; $i < $ecPerBlock; $i++) {
        foreach ($ecBlocks as $ec) {
            $finalCw[] = $ec[$i];
        }
    }

    // 3. Monta matriz base com padrões funcionais
    $size = $ver * 4 + 17;
    $mat = array_fill(0, $size, array_fill(0, $size, false));
    $func = array_fill(0, $size, array_fill(0, $size, false));

    $setFunc = static function (int $x, int $y, bool $v) use (&$mat, &$func, $size): void {
        if ($x >= 0 && $y >= 0 && $x < $size && $y < $size) {
            $mat[$y][$x] = $v;
            $func[$y][$x] = true;
        }
    };

    // Padrões de localização (finders) + separadores
    foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as [$fx, $fy]) {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $in = $dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6;
                $dark = $in && (
                    $dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 ||
                    ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4)
                );
                $setFunc($fx + $dx, $fy + $dy, $dark);
            }
        }
    }

    // Padrões de alinhamento
    $ac = count($aligns);
    for ($i = 0; $i < $ac; $i++) {
        for ($j = 0; $j < $ac; $j++) {
            if (($i === 0 && $j === 0) || ($i === 0 && $j === $ac - 1) || ($i === $ac - 1 && $j === 0)) continue;
            $cx = $aligns[$i];
            $cy = $aligns[$j];
            for ($dy = -2; $dy <= 2; $dy++) {
                for ($dx = -2; $dx <= 2; $dx++) {
                    $dark = max(abs($dx), abs($dy)) !== 1;
                    $setFunc($cx + $dx, $cy + $dy, $dark);
                }
            }
        }
    }

    // Linhas de temporização (timing)
    for ($i = 8; $i < $size - 8; $i++) {
        if (!$func[6][$i]) $setFunc($i, 6, $i % 2 === 0);
        if (!$func[$i][6]) $setFunc(6, $i, $i % 2 === 0);
    }

    // Reserva áreas de formato e versão
    for ($i = 0; $i < 9; $i++) {
        if ($i !== 6) {
            $func[8][$i] = true;
            $func[$i][8] = true;
        }
    }
    for ($i = 0; $i < 8; $i++) {
        $func[8][$size - 1 - $i] = true;
        $func[$size - 1 - $i][8] = true;
    }
    $setFunc(8, $size - 8, true); // dark module

    if ($ver >= 7) {
        $vBits = qr_version_bits($ver);
        for ($i = 0; $i < 18; $i++) {
            $bit = (($vBits >> $i) & 1) === 1;
            $a = intdiv($i, 3);
            $b = $size - 11 + ($i % 3);
            $setFunc($a, $b, $bit);
            $setFunc($b, $a, $bit);
        }
    }

    // 4. Posiciona bits dos codewords em zigue-zague
    $bitStream = [];
    foreach ($finalCw as $cw) {
        for ($i = 7; $i >= 0; $i--) $bitStream[] = (($cw >> $i) & 1) === 1;
    }
    $bi = 0;
    $up = true;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) $right = 5;
        for ($vert = 0; $vert < $size; $vert++) {
            $y = $up ? $size - 1 - $vert : $vert;
            for ($j = 0; $j < 2; $j++) {
                $x = $right - $j;
                if (!$func[$y][$x]) {
                    $mat[$y][$x] = $bitStream[$bi] ?? false;
                    $bi++;
                }
            }
        }
        $up = !$up;
    }

    // 5. Escolhe a máscara com menor penalidade (0..7)
    $bestMask = 0;
    $bestScore = PHP_INT_MAX;
    $bestMat = $mat;
    for ($mask = 0; $mask < 8; $mask++) {
        $cand = $mat;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if (!$func[$y][$x] && qr_mask_bit($mask, $x, $y)) {
                    $cand[$y][$x] = !$cand[$y][$x];
                }
            }
        }
        qr_apply_format($cand, $mask, $size);
        $score = qr_penalty($cand, $size);
        if ($score < $bestScore) {
            $bestScore = $score;
            $bestMask = $mask;
            $bestMat = $cand;
        }
    }
    unset($bestMask);
    return $bestMat;
}

function qr_gf_mul(int $a, int $b): int
{
    $r = 0;
    for ($i = 0; $i < 8; $i++) {
        if ($b & 1) $r ^= $a;
        $hi = $a & 0x80;
        $a = ($a << 1) & 0xFF;
        if ($hi) $a ^= 0x1D;
        $b >>= 1;
    }
    return $r;
}

function qr_rs_gen(int $deg): array
{
    $poly = [1];
    $root = 1;
    for ($i = 0; $i < $deg; $i++) {
        $next = array_fill(0, count($poly) + 1, 0);
        for ($j = 0; $j < count($poly); $j++) {
            $next[$j] ^= $poly[$j];
            $next[$j + 1] ^= qr_gf_mul($poly[$j], $root);
        }
        $poly = $next;
        $root = qr_gf_mul($root, 2);
    }
    return array_slice($poly, 1);
}

function qr_rs_rem(array $data, array $gen): array
{
    $deg = count($gen);
    $rem = array_fill(0, $deg, 0);
    foreach ($data as $b) {
        $factor = $b ^ array_shift($rem);
        $rem[] = 0;
        if ($factor !== 0) {
            for ($i = 0; $i < $deg; $i++) {
                $rem[$i] ^= qr_gf_mul($gen[$i], $factor);
            }
        }
    }
    return $rem;
}

function qr_mask_bit(int $m, int $x, int $y): bool
{
    return match ($m) {
        0 => (($x + $y) % 2) === 0,
        1 => ($y % 2) === 0,
        2 => ($x % 3) === 0,
        3 => (($x + $y) % 3) === 0,
        4 => ((intdiv($y, 2) + intdiv($x, 3)) % 2) === 0,
        5 => (($x * $y) % 2 + ($x * $y) % 3) === 0,
        6 => ((($x * $y) % 2 + ($x * $y) % 3) % 2) === 0,
        default => ((($x + $y) % 2 + ($x * $y) % 3) % 2) === 0,
    };
}

function qr_apply_format(array &$mat, int $mask, int $size): void
{
    // ECC-L = 01 (bits 4..3), mask (bits 2..0)
    $data = (0b01 << 3) | $mask;
    $rem = $data;
    for ($i = 0; $i < 10; $i++) {
        $rem = ($rem << 1) ^ ((($rem >> 9) & 1) ? 0x537 : 0);
    }
    $bits = (($data << 10) | $rem) ^ 0x5412;

    for ($i = 0; $i <= 5; $i++) $mat[$i][8] = (($bits >> $i) & 1) === 1;
    $mat[7][8] = (($bits >> 6) & 1) === 1;
    $mat[8][8] = (($bits >> 7) & 1) === 1;
    $mat[8][7] = (($bits >> 8) & 1) === 1;
    for ($i = 9; $i < 15; $i++) $mat[8][14 - $i] = (($bits >> $i) & 1) === 1;

    for ($i = 0; $i < 8; $i++) $mat[8][$size - 1 - $i] = (($bits >> $i) & 1) === 1;
    for ($i = 8; $i < 15; $i++) $mat[$size - 15 + $i][8] = (($bits >> $i) & 1) === 1;
}

function qr_version_bits(int $ver): int
{
    $rem = $ver;
    for ($i = 0; $i < 12; $i++) {
        $rem = ($rem << 1) ^ ((($rem >> 11) & 1) ? 0x1F25 : 0);
    }
    return ($ver << 12) | $rem;
}

function qr_penalty(array $mat, int $size): int
{
    $score = 0;
    for ($y = 0; $y < $size; $y++) {
        $run = 1;
        for ($x = 1; $x < $size; $x++) {
            if ($mat[$y][$x] === $mat[$y][$x - 1]) {
                $run++;
                if ($run === 5) $score += 3;
                elseif ($run > 5) $score++;
            } else {
                $run = 1;
            }
        }
    }
    for ($x = 0; $x < $size; $x++) {
        $run = 1;
        for ($y = 1; $y < $size; $y++) {
            if ($mat[$y][$x] === $mat[$y - 1][$x]) {
                $run++;
                if ($run === 5) $score += 3;
                elseif ($run > 5) $score++;
            } else {
                $run = 1;
            }
        }
    }
    for ($y = 0; $y < $size - 1; $y++) {
        for ($x = 0; $x < $size - 1; $x++) {
            $c = $mat[$y][$x];
            if ($c === $mat[$y][$x + 1] && $c === $mat[$y + 1][$x] && $c === $mat[$y + 1][$x + 1]) {
                $score += 3;
            }
        }
    }
    return $score;
}
