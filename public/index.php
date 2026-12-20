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

layout_inicio('Remição pelo estudo, ponte para o emprego', '', 'pagina-inicio');
?>
<div class="inicio">
  <figure class="mapa" aria-labelledby="mapa-legenda">
    <?= $svg ?>
    <div class="mapa__dica" role="status" aria-live="polite" hidden></div>
    <figcaption id="mapa-legenda" class="mapa__legenda">
      <span class="selo selo--ficticio">Simulação: unidades e números fictícios</span>
      <span class="fraco">Estados com unidades participantes acendem. Malha: IBGE.</span>
    </figcaption>
  </figure>

  <div class="inicio__texto">
    <p class="sobretitulo">Lei de Execução Penal, art. 126</p>
    <h1>Cada hora de estudo vira um dia a menos de pena e um ponto a mais de confiança.</h1>
    <p class="inicio__lede">Doze horas de estudo dão direito a um dia a menos de pena. O Doze Horas registra essas horas, calcula a remição e certifica o que a pessoa aprendeu. Com o consentimento dela, empresas veem as habilidades sem saber quem ela é.</p>
    <div class="acoes">
      <a class="btn btn--acento" href="<?= url('entrar.php') ?>"><?= icone('user-round') ?>Entrar na demonstração</a>
      <a class="btn" href="<?= url('verificar.php') ?>"><?= icone('shield-check') ?>Verificar certificado</a>
    </div>

    <dl class="impacto">
      <div><dt>Estados participantes</dt><dd><span class="numero numero--acento" data-contar="<?= $t['estados_participantes'] ?>"><?= $t['estados_participantes'] ?></span> <span class="fraco num">de 27</span></dd></div>
      <div><dt>Horas de estudo válidas</dt><dd><span class="numero" data-contar="<?= $t['horas'] ?>"><?= numero($t['horas']) ?></span></dd></div>
      <div><dt>Dias de pena remidos</dt><dd><span class="numero" data-contar="<?= $t['dias_remidos'] ?>"><?= numero($t['dias_remidos']) ?></span></dd></div>
      <div><dt>Certificados emitidos</dt><dd><span class="numero" data-contar="<?= $t['certificados'] ?>"><?= numero($t['certificados']) ?></span></dd></div>
      <div><dt>Interesses de empresas</dt><dd><span class="numero" data-contar="<?= $t['interesses'] ?>"><?= numero($t['interesses']) ?></span> <span class="fraco"><?= numero($t['aceitos']) ?> com contato aceito</span></dd></div>
    </dl>
  </div>
</div>
<script type="application/json" id="dados-mapa"><?= json_encode($dadosJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php layout_fim('<script type="module" src="' . url('assets/js/mapa.js') . '"></script>');
