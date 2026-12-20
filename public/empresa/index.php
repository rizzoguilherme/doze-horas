<?php
require __DIR__ . '/../bootstrap.php';
exigir('empresa');
$pdo = app_db();
$habilidade = trim((string) ($_GET['habilidade'] ?? ''));
$habilidades = array_column(linhas($pdo, 'SELECT DISTINCT habilidade FROM trilhas ORDER BY habilidade'), 'habilidade');
if (!in_array($habilidade, $habilidades, true)) $habilidade = '';
$estados = estados_br();
$ufs = array_column(linhas($pdo, 'SELECT DISTINCT uf FROM unidades ORDER BY uf'), 'uf');
usort($ufs, fn($a, $b) => strcmp($estados[$a] ?? $a, $estados[$b] ?? $b));
$uf = strtoupper(trim((string) ($_GET['uf'] ?? '')));
if (!in_array($uf, $ufs, true)) $uf = '';
$perfis = vitrine($pdo, $habilidade ?: null, $uf ?: null);

layout_inicio('Vitrine de perfis', 'empresa/index.php');
?>
<div class="cabeca">
  <div>
    <h1>Perfis com horas certificadas</h1>
    <p>Pessoas privadas de liberdade que concluíram trilhas de estudo e autorizaram aparecer aqui. Você vê habilidades e horas, não nomes. Manifeste interesse e a unidade pergunta à pessoa se ela aceita o contato.</p>
  </div>
  <form class="filtro" method="get" role="search">
    <label class="campo"><span>Habilidade</span>
      <select name="habilidade" onchange="this.form.submit()">
        <option value="">Todas</option>
        <?php foreach ($habilidades as $h): ?><option<?= $h === $habilidade ? ' selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="campo"><span>Estado</span>
      <select name="uf" onchange="this.form.submit()">
        <option value="">Todos</option>
        <?php foreach ($ufs as $u): ?><option value="<?= e($u) ?>"<?= $u === $uf ? ' selected' : '' ?>><?= e($estados[$u] ?? $u) ?></option><?php endforeach; ?>
      </select>
    </label>
    <noscript><button class="btn" type="submit">Filtrar</button></noscript>
  </form>
</div>

<?php if (!$perfis): ?>
  <section class="vazio"><p>Nenhum perfil com esse filtro no momento. <a href="<?= url('empresa/index.php') ?>">Ver todos os perfis</a></p></section>
<?php else: ?>
<ul class="lista-limpa fichas">
  <?php foreach ($perfis as $p): ?>
  <li class="ficha">
    <a class="ficha__link" href="<?= url('empresa/perfil.php?codigo=' . urlencode($p['codigo_perfil'])) ?>">
      <span class="ficha__codigo num"><?= e($p['codigo_perfil']) ?></span>
      <span class="ficha__horas"><span class="numero"><?= numero($p['horas_certificadas']) ?></span> <span class="fraco">horas certificadas</span></span>
      <span class="ficha__hab"><?= e(implode(', ', $p['habilidades'])) ?></span>
      <?php if ($p['em_formacao']): ?><span class="ficha__formacao">Em formação: <?= e(implode(', ', $p['em_formacao'])) ?></span><?php endif; ?>
      <span class="ficha__onde fraco"><?= icone('map-pin') ?><?= e($p['unidade_nome']) ?>, <?= e($p['uf']) ?></span>
    </a>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php layout_fim();
