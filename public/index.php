<?php
require __DIR__ . '/bootstrap.php';
$dados = totais_impacto(app_db());
$t = $dados['total'];

$nomes = ['AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas', 'BA' => 'Bahia', 'CE' => 'Ceará',
    'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso',
    'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná',
    'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte',
    'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo',
    'SE' => 'Sergipe', 'TO' => 'Tocantins'];

// Estados participantes já saem acesos e focáveis do servidor: sem JS (ou com reduced-motion) o mapa está completo.
$svg = file_get_contents(__DIR__ . '/assets/img/brasil.svg');
$svg = preg_replace_callback('/<path id="uf-(\w\w)" data-uf="\w\w"/', function ($m) use ($dados, $nomes) {
    $uf = $m[1];
    $s = $dados['estados'][$uf] ?? null;
    if (!$s) return $m[0] . ' aria-hidden="true"';
    $rotulo = sprintf('%s: %s horas de estudo, %s dias remidos, %s certificados', $nomes[$uf], numero($s['horas']), numero($s['dias_remidos']), numero($s['certificados']));
    return $m[0] . ' class="aceso" tabindex="0" role="img" aria-label="' . e($rotulo) . '"';
}, $svg);
$svg = preg_replace('/<!--.*?-->\s*/s', '', $svg);

$dadosJs = $dados;
foreach ($dadosJs['estados'] as $uf => &$s) $s['nome'] = $nomes[$uf];
unset($s);

$ufs = array_keys($dadosJs['estados']);
usort($ufs, fn($a, $b) => strcmp($nomes[$a], $nomes[$b]));

layout_inicio('Remição pelo estudo, ponte para o emprego', '', 'pagina-inicio');
?>
<div class="inicio">
  <div class="inicio__texto">
    <h1>Doze horas de estudo valem um dia a menos de pena e um ponto a mais de confiança.</h1>
    <p class="inicio__frase">A unidade lança as horas, o certificado prova o estudo e a empresa conhece o perfil sem saber o nome (LEP, art. 126).</p>
    <div class="acoes">
      <a class="btn btn--acento" href="<?= url('entrar.php') ?>">Entrar na demonstração</a>
      <a class="btn" href="<?= url('verificar.php') ?>">Verificar certificado</a>
    </div>
  </div>

  <figure class="mapa" aria-labelledby="mapa-legenda">
    <?= $svg ?>
    <div class="mapa__dica" role="status" aria-live="polite" hidden></div>
    <figcaption id="mapa-legenda" class="mapa__legenda">
      <span class="selo selo--ficticio">Simulação: unidades e números fictícios</span>
      <span><?= $t['estados_participantes'] ?> de 27 estados com unidades participantes. Malha: IBGE.</span>
    </figcaption>
  </figure>
</div>

<section class="registro" aria-labelledby="t-registro">
  <div>
    <h2 id="t-registro">O registro, estado por estado</h2>
    <p class="fraco">Calculado a cada visita a partir das horas lançadas pelas unidades. Cada 12 horas válidas remem um dia.</p>
  </div>
  <div class="folha rolagem">
    <table class="tabela">
      <thead><tr><th>Estado</th><th class="num">Horas válidas</th><th class="num">Dias remidos</th><th class="num">Certificados</th></tr></thead>
      <tbody>
      <?php foreach ($ufs as $uf): $s = $dadosJs['estados'][$uf]; ?>
        <tr><td><?= e($nomes[$uf]) ?></td><td class="num"><?= numero($s['horas']) ?></td><td class="num"><?= numero($s['dias_remidos']) ?></td><td class="num"><?= numero($s['certificados']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total</td><td class="num"><?= numero($t['horas']) ?></td><td class="num destaque"><?= numero($t['dias_remidos']) ?></td><td class="num"><?= numero($t['certificados']) ?></td></tr></tfoot>
    </table>
  </div>
</section>

<section class="registro" aria-labelledby="t-como">
  <div>
    <h2 id="t-como">Como funciona</h2>
  </div>
  <ol class="passos">
    <li><p><strong>A unidade lança as horas.</strong> No máximo 4 por dia, somando todas as trilhas.</p></li>
    <li><p><strong>O sistema calcula a remição e certifica.</strong> O certificado tem um código público.</p></li>
    <li><p><strong>A empresa vê o perfil anônimo.</strong> Já manifestaram interesse <?= numero($t['interesses']) ?> vezes; o nome só aparece com o aceite da pessoa (<?= numero($t['aceitos']) ?> até agora).</p></li>
  </ol>
</section>
<script type="application/json" id="dados-mapa"><?= json_encode($dadosJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php layout_fim('<script type="module" src="' . asset('assets/js/mapa.js') . '"></script>');
