<?php
require __DIR__ . '/bootstrap.php';
$pdo = app_db();
$estados = estados_br();
$ufs = array_column(linhas($pdo, 'SELECT DISTINCT uf FROM unidades ORDER BY uf'), 'uf');
$uf = in_array($_GET['uf'] ?? '', $ufs, true) ? $_GET['uf'] : null;
$cursos = cursos_oferecidos($pdo, $uf);
$porUnidade = [];
foreach ($cursos as $c) $porUnidade[$c['unidade_nome'] . ' · ' . $c['cidade'] . ', ' . $c['uf']][] = $c;
$especializacoes = especializacoes($pdo);
// Com estado escolhido, cada especialização mostra quais cursos dela são oferecidos lá.
$noEstado = $uf ? array_map('intval', array_column($cursos, 'trilha_id')) : null;
$parteDe = [];
foreach ($especializacoes as $esp) foreach ($esp['trilhas'] as $t) $parteDe[(int) $t['id']] = $esp['nome'];

layout_inicio('Cursos nas unidades', 'cursos.php');
?>
<div class="cabeca">
  <div>
    <h1>O que se estuda em cada unidade</h1>
    <p>Cursos oferecidos dentro das unidades prisionais da simulação: como a aula acontece, em que dias, quantas vagas e quem certifica. Toda hora registrada aqui conta para a remição (LEP, art.&nbsp;126).</p>
  </div>
  <form class="filtro" method="get" role="search">
    <label class="campo"><span>Estado</span>
      <select name="uf" onchange="this.form.submit()">
        <option value="">Todos</option>
        <?php foreach ($ufs as $u): ?><option value="<?= e($u) ?>"<?= $u === $uf ? ' selected' : '' ?>><?= e($estados[$u] ?? $u) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">Filtrar</button>
  </form>
</div>

<?php if ($uf): ?>
<div class="vitrine-meta">
  <span><?= e($estados[$uf] ?? $uf) ?>: <?= count($cursos) ?> <?= count($cursos) === 1 ? 'curso' : 'cursos' ?> em <?= count($porUnidade) ?> <?= count($porUnidade) === 1 ? 'unidade' : 'unidades' ?></span>
  <a href="<?= url('cursos.php') ?>">Ver todos os estados</a>
</div>
<?php endif; ?>

<dl class="modalidades" aria-label="Modalidades">
  <div><dt><span class="modalidade modalidade--presencial">Presencial</span></dt><dd>Sala, oficina ou cozinha-escola, com educador.</dd></div>
  <div><dt><span class="modalidade modalidade--ead">EAD</span></dt><dd>Videoaulas e exercícios em computador sem internet; tutor à distância.</dd></div>
  <div><dt><span class="modalidade modalidade--hibrido">Híbrido</span></dt><dd>Videoaulas com monitor presente na sala.</dd></div>
  <div><dt><span class="modalidade modalidade--leitura">Leitura</span></dt><dd>Livro + resenha avaliada por comissão (Res. CNJ 391/2021).</dd></div>
</dl>

<?php if ($especializacoes): ?>
<section class="bloco bloco--espaco" aria-labelledby="t-esp">
  <h2 id="t-esp">Especializações</h2>
  <p class="fraco">Vários cursos da mesma área, feitos em sequência. Quem conclui todos recebe o título de especialista, que aparece no perfil anônimo para as empresas.</p>
  <div class="especializacoes-catalogo">
    <?php foreach ($especializacoes as $esp): ?>
    <article class="esp-cartao">
      <p class="esp-cartao__area"><?= e($esp['area']) ?></p>
      <h3><?= e($esp['nome']) ?></h3>
      <p class="fraco"><?= e($esp['descricao']) ?></p>
      <ol class="especializacao__cursos">
        <?php foreach ($esp['trilhas'] as $t): $fora = $noEstado !== null && !in_array((int) $t['id'], $noEstado, true); ?><li<?= $fora ? ' class="fraco"' : '' ?>><?= e($t['nome']) ?> <span class="num fraco"><?= (int) $t['carga_horaria'] ?>h</span><?= $fora ? ' <span class="nota">· não oferecido neste estado</span>' : '' ?></li><?php endforeach; ?>
      </ol>
      <?php if ($noEstado !== null): $aqui = count(array_intersect(array_map('intval', array_column($esp['trilhas'], 'id')), $noEstado)); ?>
      <p class="nota"><?= $aqui ?> de <?= count($esp['trilhas']) ?> cursos oferecidos neste estado</p>
      <?php endif; ?>
      <p class="esp-cartao__total num"><?= $esp['carga_total'] ?>h no total · <?= intdiv($esp['carga_total'], 12) ?> dias remidos</p>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if (!$cursos): ?>
  <section class="vazio"><p>Nenhum curso cadastrado neste estado. <a href="<?= url('cursos.php') ?>">Ver todos</a></p></section>
<?php endif; ?>

<?php foreach ($porUnidade as $unidade => $lista): ?>
<section class="bloco bloco--espaco">
  <h2><?= e($unidade) ?> <span class="fraco num">· <?= count($lista) ?> cursos</span></h2>
  <div class="cursos">
    <?php foreach ($lista as $c): ?>
    <details class="curso">
      <summary>
        <span class="modalidade modalidade--<?= e($c['modalidade']) ?>"><?= e(['presencial' => 'Presencial', 'ead' => 'EAD', 'leitura' => 'Leitura', 'hibrido' => 'Híbrido'][$c['modalidade']]) ?></span>
        <span class="curso__nome"><strong><?= e($c['trilha_nome']) ?></strong><span class="fraco"><?= e($c['habilidade']) ?> · <?= $c['tipo'] === 'leitura' ? 'por obra lida' : (int) $c['carga_horaria'] . 'h' ?><?= isset($parteDe[(int) $c['trilha_id']]) ? ' · especialização ' . e($parteDe[(int) $c['trilha_id']]) : '' ?></span></span>
        <span class="curso__agenda num"><?= e($c['dias']) ?><br><span class="fraco"><?= e($c['horario']) ?></span></span>
        <span class="curso__vagas"><span class="numero"><?= $c['estudantes'] ?>/<?= (int) $c['vagas'] ?></span><span class="fraco">estudando / vagas</span></span>
      </summary>
      <div class="curso__corpo">
        <div>
          <h3>Como a aula acontece</h3>
          <p><?= e($c['como_funciona']) ?></p>
        </div>
        <div>
          <h3>O que se aprende</h3>
          <p><?= e($c['conteudo']) ?></p>
        </div>
        <dl class="identidade">
          <dt>Onde</dt><dd><?= e($c['local']) ?></dd>
          <dt>Quem ensina</dt><dd><?= e($c['responsavel']) ?></dd>
          <dt>Quem certifica</dt><dd><?= e($c['instituicao_nome']) ?></dd>
          <dt>Remição</dt><dd><?= $c['tipo'] === 'leitura' ? '4 dias por obra validada, até 12 obras em 12 meses' : (int) $c['carga_horaria'] . 'h completas = ' . intdiv((int) $c['carga_horaria'], 12) . ' dias a menos de pena' ?></dd>
        </dl>
      </div>
    </details>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<?php layout_fim();
