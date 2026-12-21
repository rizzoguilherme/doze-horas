<?php
require __DIR__ . '/bootstrap.php';
$dados = totais_impacto(app_db());
$t = $dados['total'];
$papel = papel();

$nomes = estados_br();

$svg = file_get_contents(__DIR__ . '/assets/img/brasil.svg');
$ordem = 0;
$svg = preg_replace_callback('/<path id="uf-(\w\w)" data-uf="\w\w"/', function ($m) use ($dados, $nomes, &$ordem) {
    $uf = $m[1];
    $s = $dados['estados'][$uf] ?? null;
    if (!$s) return $m[0] . ' aria-hidden="true"';
    $delay = 180 + ($ordem++ * 120);
    $rotulo = sprintf('%s: %s horas válidas, %s dias remidos, %s certificados', $nomes[$uf], numero($s['horas']), numero($s['dias_remidos']), numero($s['certificados']));
    return $m[0] . ' class="aceso" style="--uf-delay:' . $delay . 'ms" tabindex="0" role="button" aria-pressed="false" aria-label="' . e($rotulo) . '"';
}, $svg);
$svg = preg_replace('/<!--.*?-->\s*/s', '', $svg);

$dadosJs = $dados;
foreach ($dadosJs['estados'] as $uf => &$s) $s['nome'] = $nomes[$uf];
unset($s);

$ufs = array_keys($dadosJs['estados']);
// Lista de estados ao lado do mapa: de norte a sul.
$norteSul = ['RR','AP','AM','PA','MA','CE','RN','PB','PE','PI','AC','RO','TO','AL','SE','BA','MT','GO','DF','MG','ES','MS','RJ','SP','PR','SC','RS'];
$roteiro = array_values(array_filter($norteSul, fn($uf) => isset($dadosJs['estados'][$uf])));
$unidadesPorUf = [];
foreach (linhas(app_db(), 'SELECT uf, nome FROM unidades ORDER BY nome') as $u) $unidadesPorUf[$u['uf']][] = $u['nome'];
usort($ufs, fn($a, $b) => strcmp($nomes[$a], $nomes[$b]));

$trilhasHome = linhas(app_db(), 'SELECT t.nome, t.carga_horaria, COUNT(o.id) AS unidades FROM trilhas t JOIN ofertas o ON o.trilha_id = t.id WHERE t.tipo = \'curso\' GROUP BY t.id ORDER BY unidades DESC, t.nome LIMIT 4');

$ctaHref = destino_inicial($papel);
$ctaTexto = match ($papel) {
    'unidade' => 'Abrir painel da unidade',
    'escritorio' => 'Abrir painel do Escritório Social',
    'gestor' => 'Abrir cursos do estado',
    'empresa' => 'Abrir vitrine de perfis',
    'dev' => 'Abrir painel Dev & IAM',
    default => 'Entrar na demonstração',
};

layout_inicio('Remição pelo estudo e pela leitura, ponte para o emprego', '', 'pagina-inicio');
?>
<div class="inicio">
  <h1>Doze horas de estudo valem um dia a menos de pena e um ponto a mais de confiança.</h1>
  <p class="inicio__frase">Estudo e leitura viram dias a menos de pena, com certificado que qualquer pessoa confere e um perfil anônimo para quem quer contratar.</p>
  <div class="acoes">
    <a class="btn btn--acento" href="<?= url($ctaHref) ?>"><?= e($ctaTexto) ?></a>
    <a class="btn" href="<?= url('verificar.php') ?>">Verificar certificado</a>
  </div>
  <dl class="inicio__metricas" aria-label="Totais registrados na demonstração">
    <div><dt>horas válidas</dt><dd data-contar="<?= (int) round($t['horas']) ?>"><?= numero($t['horas']) ?></dd></div>
    <div><dt>dias remidos (saldo)</dt><dd class="destaque" data-contar="<?= (int) $t['dias_remidos'] ?>"><?= numero($t['dias_remidos']) ?></dd></div>
    <div><dt>certificados</dt><dd data-contar="<?= (int) $t['certificados'] ?>"><?= numero($t['certificados']) ?></dd></div>
    <div><dt>contratações pela vitrine</dt><dd data-contar="<?= (int) $t['contratados'] ?>"><?= numero($t['contratados']) ?></dd></div>
  </dl>
</div>

<section id="mapa" class="historia" aria-labelledby="t-historia">
  <h2 id="t-historia" class="sr-only">O mapa, estado por estado</h2>
  <figure class="mapa" aria-labelledby="mapa-legenda">
    <div class="mapa__palco">
      <?= $svg ?>
    </div>
    <ol class="mapa__lista" aria-label="Estados com unidade participante">
      <?php foreach ($roteiro as $uf): ?>
        <li><a href="#info-<?= e($uf) ?>" data-uf="<?= e($uf) ?>"><?= e($nomes[$uf]) ?></a></li>
      <?php endforeach; ?>
    </ol>
    <figcaption id="mapa-legenda" class="mapa__legenda">
      <span class="mapa__chave"><i class="mapa__amostra mapa__amostra--ativo" aria-hidden="true"></i>Unidade participante (<?= $t['estados_participantes'] ?> de 27)</span>
      <span>Malha IBGE · Dados fictícios</span>
    </figcaption>
  </figure>

  <div class="mapa__painel" aria-live="polite">
    <article class="mapa__info" data-uf="">
      <p class="historia__rotulo">Simulação nacional</p>
      <h3><?= $t['estados_participantes'] ?> estados já registram estudo e leitura.</h3>
      <p>Cada 12 horas válidas valem 1 dia a menos de pena e cada livro validado soma 4 dias, tudo calculado na hora, sem esperar relatório semestral. Clique num estado aceso para ver os números dele.</p>
    </article>
    <?php foreach ($roteiro as $uf): $s = $dadosJs['estados'][$uf]; ?>
    <article class="mapa__info" id="info-<?= e($uf) ?>" data-uf="<?= e($uf) ?>" hidden>
      <p class="historia__rotulo"><?= e($uf) ?></p>
      <h3><?= e($nomes[$uf]) ?></h3>
      <p class="fraco"><?= e(implode(', ', $unidadesPorUf[$uf] ?? [])) ?></p>
      <dl class="historia__numeros">
        <div><dt>horas válidas</dt><dd><?= numero($s['horas']) ?></dd></div>
        <div><dt>dias remidos</dt><dd class="destaque"><?= numero($s['dias_remidos']) ?></dd></div>
        <div><dt>certificados</dt><dd><?= numero($s['certificados']) ?></dd></div>
      </dl>
      <button type="button" class="btn btn--quieto mapa__voltar">← Ver o Brasil inteiro</button>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section id="cursos" class="estuda" aria-labelledby="t-estuda">
  <div class="estuda__topo">
    <h2 id="t-estuda">O que se estuda</h2>
    <a href="<?= url('cursos.php') ?>">Ver cursos por unidade <span aria-hidden="true">→</span></a>
  </div>
  <ul class="estuda__lista">
    <?php foreach ($trilhasHome as $tr): ?>
    <li>
      <span class="estuda__horas num"><?= (int) $tr['carga_horaria'] ?>h</span>
      <strong><?= e($tr['nome']) ?></strong>
      <span class="fraco"><?= (int) $tr['unidades'] ?> unidades · <?= intdiv((int) $tr['carga_horaria'], 12) ?> dias a menos ao concluir</span>
    </li>
    <?php endforeach; ?>
  </ul>
</section>

<section id="registro" class="registro" aria-labelledby="t-registro">
  <div>
    <h2 id="t-registro">O registro, estado por estado</h2>
    <p class="fraco">Calculado a cada visita a partir dos lançamentos das unidades participantes na simulação. Clique em um estado para destacá-lo no mapa.</p>
  </div>
  <div class="rolagem">
    <table class="tabela">
      <thead><tr><th>Estado</th><th class="num">Horas válidas</th><th class="num">Dias remidos</th><th class="num">Certificados</th></tr></thead>
      <tbody>
      <?php foreach ($ufs as $uf): $s = $dadosJs['estados'][$uf]; ?>
        <tr data-uf="<?= e($uf) ?>"><td><?= e($nomes[$uf]) ?></td><td class="num"><?= numero($s['horas']) ?></td><td class="num"><?= numero($s['dias_remidos']) ?></td><td class="num"><?= numero($s['certificados']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total</td><td class="num"><?= numero($t['horas']) ?></td><td class="num destaque"><?= numero($t['dias_remidos']) ?></td><td class="num"><?= numero($t['certificados']) ?></td></tr></tfoot>
    </table>
    <p class="nota tabela__nota">A divisão por 12 horas é individual por pessoa (frações ficam de saldo); o total de dias remidos soma os livros validados (4 dias por livro, Res. CNJ 391/2021) e já desconta revogações por falta grave (LEP, art.&nbsp;127).</p>
  </div>
</section>

<section id="como" class="como" aria-labelledby="t-como">
  <div class="como__topo">
    <h2 id="t-como">Como funciona</h2>
    <p class="fraco">Três etapas levam do registro na unidade até a vaga de trabalho. A identidade fica protegida até o aceite.</p>
  </div>
  <ol class="passos">
    <li>
      <span class="passos__num">1</span>
      <span class="passos__titulo">A unidade registra estudo e leitura</span>
      <p>Até 4 horas de estudo por dia, somando todas as trilhas, além dos livros lidos e validados pela comissão da unidade.</p>
    </li>
    <li>
      <span class="passos__num">2</span>
      <span class="passos__titulo">O sistema calcula a remição e certifica</span>
      <p>Cada 12 horas válidas valem 1 dia a menos de pena e cada livro validado soma 4 dias (até 12 livros em 12 meses). Ao concluir o curso, a pessoa recebe um certificado com código público e QR Code.</p>
    </li>
    <li>
      <span class="passos__num">3</span>
      <span class="passos__titulo">A empresa vê o perfil anônimo</span>
      <p>Já houve <?= numero($t['interesses']) ?> manifestações de interesse; o nome só é revelado após aceite da pessoa (<?= numero($t['aceitos']) ?> até agora).</p>
    </li>
  </ol>
</section>
<script type="application/json" id="dados-mapa"><?= json_encode($dadosJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php layout_fim('<script type="module" src="' . asset('assets/js/mapa.js') . '"></script>');
