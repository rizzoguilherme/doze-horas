<?php
// Gera public/assets/img/brasil.svg a partir da malha pública do IBGE (UFs, qualidade mínima).
// Rodar uma vez: php tools/gerar_mapa.php. O SVG gerado é versionado.
$fonte = 'https://servicodados.ibge.gov.br/api/v3/malhas/paises/BR?formato=application/vnd.geo+json&qualidade=minima&intrarregiao=UF';
$json = file_get_contents($fonte) ?: exit("Falha ao baixar a malha do IBGE.\n");
$geo = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

$siglas = [11 => 'RO', 12 => 'AC', 13 => 'AM', 14 => 'RR', 15 => 'PA', 16 => 'AP', 17 => 'TO',
    21 => 'MA', 22 => 'PI', 23 => 'CE', 24 => 'RN', 25 => 'PB', 26 => 'PE', 27 => 'AL', 28 => 'SE', 29 => 'BA',
    31 => 'MG', 32 => 'ES', 33 => 'RJ', 35 => 'SP', 41 => 'PR', 42 => 'SC', 43 => 'RS',
    50 => 'MS', 51 => 'MT', 52 => 'GO', 53 => 'DF'];

// Equiretangular com correção cos(15°) na longitude (latitude média do país).
$k = cos(deg2rad(15));
$anel = fn(array $f) => $f['geometry']['type'] === 'Polygon' ? [$f['geometry']['coordinates']] : $f['geometry']['coordinates'];
$minX = $minY = INF; $maxX = $maxY = -INF;
foreach ($geo['features'] as $f) foreach ($anel($f) as $poly) foreach ($poly as $ring) foreach ($ring as [$lon, $lat]) {
    $minX = min($minX, $lon * $k); $maxX = max($maxX, $lon * $k);
    $minY = min($minY, -$lat); $maxY = max($maxY, -$lat);
}
$escala = 960 / max($maxX - $minX, $maxY - $minY);
$dx = (1000 - ($maxX - $minX) * $escala) / 2;
$dy = (1000 - ($maxY - $minY) * $escala) / 2;
$pt = fn($lon, $lat) => sprintf('%.1f,%.1f', ($lon * $k - $minX) * $escala + $dx, (-$lat - $minY) * $escala + $dy);

$paths = [];
foreach ($geo['features'] as $f) {
    $uf = $siglas[(int) $f['properties']['codarea']] ?? exit("Código IBGE desconhecido: {$f['properties']['codarea']}\n");
    $d = '';
    foreach ($anel($f) as $poly) foreach ($poly as $ring) {
        $d .= 'M' . implode('L', array_map(fn($c) => $pt($c[0], $c[1]), $ring)) . 'Z';
    }
    $paths[$uf] = "  <path id=\"uf-$uf\" data-uf=\"$uf\" d=\"$d\"/>";
}
ksort($paths);
if (count($paths) !== 27) exit('Esperava 27 UFs, veio ' . count($paths) . ".\n");

$svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 1000 1000\" class=\"mapa__svg\" role=\"group\" aria-label=\"Mapa do Brasil por estado\">\n"
    . "  <!-- Fonte: malha territorial IBGE (API de malhas v3), gerada em " . date('Y-m-d') . " por tools/gerar_mapa.php -->\n"
    . implode("\n", $paths) . "\n</svg>\n";
@mkdir(__DIR__ . '/../public/assets/img', 0755, true);
file_put_contents(__DIR__ . '/../public/assets/img/brasil.svg', $svg);
echo 'OK: ' . count($paths) . ' UFs, ' . round(strlen($svg) / 1024) . " KB\n";
