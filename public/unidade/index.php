<?php
require __DIR__ . '/../bootstrap.php';
exigir('unidade');
$pdo = app_db();
$unidade = linha($pdo, 'SELECT * FROM unidades WHERE id = ?', [unidade_id()]);
$presos = presos_da_unidade($pdo, unidade_id());
$pendentes = count(interesses_pendentes($pdo, unidade_id()));
$tot = ['horas' => array_sum(array_column($presos, 'horas_validas')), 'liquidos' => array_sum(array_column($presos, 'dias_liquidos')), 'certs' => array_sum(array_column($presos, 'certificados'))];

layout_inicio('Pessoas da unidade', 'unidade/index.php');
?>
<div class="cabeca">
  <div>
    <h1><?= e($unidade['nome']) ?></h1>
    <p><?= e($unidade['cidade']) ?>, <?= e($unidade['uf']) ?>. Cada 12 horas válidas de estudo remem 1 dia de pena (LEP, art. 126), com no máximo 4 horas por dia.</p>
  </div>
  <?php if ($pendentes): ?>
    <a class="btn btn--acento" href="<?= url('unidade/interesses.php') ?>"><?= icone('briefcase') ?><?= $pendentes ?> interesse<?= $pendentes > 1 ? 's' : '' ?> aguardando resposta</a>
  <?php endif; ?>
</div>

<div class="resumo">
  <div><span class="numero"><?= numero($tot['horas']) ?></span><span class="fraco">horas válidas</span></div>
  <div><span class="numero numero--acento"><?= numero($tot['liquidos']) ?></span><span class="fraco">dias remidos, já descontada falta grave</span></div>
  <div><span class="numero"><?= numero($tot['certs']) ?></span><span class="fraco">certificados emitidos</span></div>
</div>

<section class="cartao">
  <h2>Pessoas em estudo</h2>
  <div class="rolagem">
  <table class="tabela">
    <thead><tr>
      <th>Nome</th><th class="num">Horas válidas</th><th class="num">Dias remidos</th><th class="num">Revogados</th><th class="num">Saldo</th><th class="num">Certificados</th><th>Vitrine</th>
    </tr></thead>
    <tbody>
    <?php foreach ($presos as $p): ?>
      <tr>
        <td><a href="<?= url('unidade/preso.php?id=' . $p['id']) ?>"><?= e($p['nome_ficticio']) ?></a></td>
        <td class="num"><?= numero($p['horas_validas']) ?></td>
        <td class="num"><?= $p['dias_remidos'] ?></td>
        <td class="num"><?= $p['dias_revogados'] ? '<span class="selo selo--alerta">' . $p['dias_revogados'] . '</span>' : '0' ?></td>
        <td class="num"><strong><?= $p['dias_liquidos'] ?></strong></td>
        <td class="num"><?= $p['certificados'] ?></td>
        <td><?= $p['opt_in_vitrine'] ? '<span class="selo selo--ok">Anônimo, visível</span>' : '<span class="selo">Fora</span>' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php layout_fim();
