<?php
require __DIR__ . '/../bootstrap.php';
exigir('unidade');
$pdo = app_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cadastrar') {
    csrf_ok();
    exigir_permissao('preso.cadastrar');
    try {
        $novo = cadastrar_preso($pdo, unidade_id(), (string) ($_POST['nome_ficticio'] ?? ''), isset($_POST['opt_in_vitrine']));
        flash('Pessoa cadastrada com perfil anônimo ' . $novo['codigo_perfil'] . '.');
        redirecionar('unidade/preso.php?id=' . $novo['id']);
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
        redirecionar('unidade/index.php');
    }
}

$unidade = linha($pdo, 'SELECT * FROM unidades WHERE id = ?', [unidade_id()]);
$presos = presos_da_unidade($pdo, unidade_id());
$pendentes = count(interesses_pendentes($pdo, unidade_id()));
$tot = ['horas' => array_sum(array_column($presos, 'horas_validas')), 'liquidos' => array_sum(array_column($presos, 'dias_liquidos')), 'certs' => array_sum(array_column($presos, 'certificados'))];

layout_inicio('Pessoas da unidade', 'unidade/index.php');
?>
<div class="cabeca">
  <div>
    <h1><?= e($unidade['nome']) ?></h1>
    <p><?= e($unidade['cidade']) ?>,&nbsp;<?= e($unidade['uf']) ?>. Cada 12 horas válidas de estudo valem 1 dia de pena (teto de 4h por dia, LEP, art.&nbsp;126) e cada livro validado soma 4 dias (Res. CNJ 391/2021).</p>
  </div>
  <div class="acoes">
  <a class="btn" href="<?= url('unidade/relatorio.php') ?>">Relatório mensal para a VEP</a>
  <?php if ($pendentes): ?>
    <a class="btn btn--acento" href="<?= url('unidade/interesses.php') ?>"><?= icone('briefcase') ?><?= $pendentes ?> interesse<?= $pendentes > 1 ? 's' : '' ?> aguardando resposta</a>
  <?php endif; ?>
  </div>
</div>

<div class="resumo">
  <div><span class="numero"><?= numero($tot['horas']) ?></span><span class="fraco">horas válidas</span></div>
  <div><span class="numero numero--acento"><?= numero($tot['liquidos']) ?></span><span class="fraco">dias remidos, já descontada falta grave</span></div>
  <div><span class="numero"><?= numero($tot['certs']) ?></span><span class="fraco">certificados emitidos</span></div>
</div>

<details class="cadastro-inline">
  <summary><span>+ Cadastrar nova pessoa em estudo</span><span class="nota">Gera código anônimo P-XXXX automaticamente</span></summary>
  <div class="cadastro-inline__corpo">
    <form class="form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="acao" value="cadastrar">
      <div class="form form--linha">
        <label class="campo"><span>Nome completo (fictício)</span><input name="nome_ficticio" required minlength="3" placeholder="Ex.: Sebastião Fictício Moura"></label>
        <div><button class="btn btn--acento" type="submit">Cadastrar pessoa</button></div>
      </div>
      <label class="campo--check">
        <input type="checkbox" name="opt_in_vitrine" value="1">
        <span>Pessoa autorizou aparecer de forma anônima na vitrine de empresas após emitir o primeiro certificado.</span>
      </label>
      <p class="nota">Protótipo de demonstração: utilize apenas nomes inventados.</p>
    </form>
  </div>
</details>

<section class="bloco" aria-labelledby="t-pessoas">
  <h2 id="t-pessoas">Pessoas em estudo (<?= count($presos) ?>)</h2>
  <div class="rolagem">
  <table class="tabela">
    <thead><tr>
      <th>Nome e perfil</th><th class="num">Horas válidas</th><th class="num">Livros</th><th class="num">Dias remidos</th><th class="num">Revogados</th><th class="num">Saldo</th><th class="num">Certificados</th><th>Vitrine</th>
    </tr></thead>
    <tbody>
    <?php foreach ($presos as $p): ?>
      <tr>
        <td><a href="<?= url('unidade/preso.php?id=' . $p['id']) ?>"><?= e($p['nome_ficticio']) ?></a> <span class="pessoa-codigo num"><?= e($p['codigo_perfil']) ?></span><?= $p['saida'] ? ' <span class="selo">Egressa</span>' : '' ?></td>
        <td class="num"><?= numero($p['horas_validas']) ?></td>
        <td class="num"><?= $p['obras_lidas'] ? '<span class="selo selo--livro">' . icone('book-open') . $p['obras_lidas'] . '</span>' : '0' ?></td>
        <td class="num"><?= $p['dias_remidos'] ?></td>
        <td class="num"><?= $p['dias_revogados'] ? '<span class="selo selo--alerta">&minus;' . $p['dias_revogados'] . '</span>' : '0' ?></td>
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
