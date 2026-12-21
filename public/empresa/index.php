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

$statusPorCodigo = [];
foreach (linhas($pdo, 'SELECT p.codigo_perfil, i.status FROM interesses i JOIN presos p ON p.id = i.preso_id WHERE i.empresa_id = ?', [empresa_id()]) as $row) {
    $statusPorCodigo[$row['codigo_perfil']] = $row['status'];
}
$temFiltro = $habilidade !== '' || $uf !== '';
$pnat = painel_pnat($pdo, empresa_id());

layout_inicio('Vitrine de perfis', 'empresa/index.php');
?>
<div class="cabeca">
  <div>
    <h1>Perfis com horas certificadas</h1>
    <p>Pessoas privadas de liberdade que concluíram trilhas de estudo e autorizaram aparecer aqui. Você vê habilidades e horas, não nomes. Manifeste interesse e a unidade pergunta à pessoa se ela aceita o contato.</p>
  </div>
  <form class="filtro" method="get" role="search">
    <label class="campo"><span>Habilidade</span>
      <select name="habilidade">
        <option value="">Todas</option>
        <?php foreach ($habilidades as $h): ?><option<?= $h === $habilidade ? ' selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="campo"><span>Estado</span>
      <select name="uf">
        <option value="">Todos</option>
        <?php foreach ($ufs as $u): ?><option value="<?= e($u) ?>"<?= $u === $uf ? ' selected' : '' ?>><?= e($estados[$u] ?? $u) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">Filtrar</button>
  </form>
</div>

<?php if ($pnat['contrato_federal']): $falta = max(0, $pnat['cota'] - $pnat['contratados']); ?>
<section class="painel pnat" aria-labelledby="t-pnat">
  <h2 id="t-pnat">Cota do Decreto 9.450/2018</h2>
  <div class="resumo">
    <div><span class="numero"><?= $pnat['postos'] ?></span><span class="fraco">postos no contrato com a União</span></div>
    <div><span class="numero"><?= $pnat['percentual'] ?>%</span><span class="fraco">exigidos para presos e egressos</span></div>
    <div><span class="numero"><?= $pnat['cota'] ?></span><span class="fraco">vagas da cota</span></div>
    <div><span class="numero numero--acento"><?= $pnat['contratados'] ?></span><span class="fraco">contratadas pelo Doze Horas</span></div>
  </div>
  <p class="nota"><?= $falta ? "Faltam $falta vaga(s) para cumprir a cota." : 'Cota cumprida com contratações registradas aqui.' ?> Contratos de serviço acima de R$&nbsp;330 mil por ano reservam de 3% a 6% das vagas (arts. 5º e 6º). Empresas que contratam presos e egressos também podem se inscrever no Selo Resgata, da Senappen (Ministério da Justiça).</p>
</section>
<?php endif; ?>

<div class="vitrine-meta">
  <span><?= count($perfis) ?> <?= count($perfis) === 1 ? 'perfil encontrado' : 'perfis encontrados' ?></span>
  <?php if ($temFiltro): ?>
    <a href="<?= url('empresa/index.php') ?>">Limpar filtros</a>
  <?php endif; ?>
</div>

<?php if (!$perfis): ?>
  <section class="vazio"><p>Nenhum perfil com esse filtro no momento. <a href="<?= url('empresa/index.php') ?>">Ver todos os perfis</a></p></section>
<?php else: ?>
<ul class="diretorio">
  <?php foreach ($perfis as $p): $st = $statusPorCodigo[$p['codigo_perfil']] ?? null; ?>
  <li class="diretorio__item">
    <a class="diretorio__link" href="<?= url('empresa/perfil.php?codigo=' . urlencode($p['codigo_perfil'])) ?>">
      <span class="diretorio__codigo num"><?= e($p['codigo_perfil']) ?></span>
      <span class="diretorio__hab">
        <strong><?= e(implode(', ', $p['habilidades'])) ?></strong>
        <?php if ($p['em_formacao']): ?><span class="diretorio__formacao">Em formação: <?= e(implode(', ', $p['em_formacao'])) ?></span><?php endif; ?>
      </span>
      <span class="diretorio__onde"><?= icone('map-pin') ?><?= e($p['unidade_nome']) ?>,&nbsp;<?= e($p['uf']) ?><?= $p['egressa'] ? ' · egressa' : '' ?></span>
      <span class="diretorio__horas"><span class="numero"><?= numero($p['horas_certificadas']) ?>h</span><span class="fraco">certificadas</span></span>
      <span class="diretorio__status">
        <?php if ($st === 'contratado'): ?>
          <span class="selo selo--ok">Contratado</span>
        <?php elseif ($st === 'aceito'): ?>
          <span class="selo selo--ok">Contato aceito</span>
        <?php elseif ($st === 'pendente'): ?>
          <span class="selo selo--pendente">Interesse enviado</span>
        <?php elseif ($st === 'recusado'): ?>
          <span class="selo">Recusado</span>
        <?php else: ?>
          <span>Abrir perfil</span>
        <?php endif; ?>
      </span>
    </a>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
<?php layout_fim();
