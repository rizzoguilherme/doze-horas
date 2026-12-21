<?php
require __DIR__ . '/../bootstrap.php';
exigir('escritorio');
$pdo = app_db();
$uf = (string) escritorio_uf();
$escritorio = linha($pdo, 'SELECT * FROM escritorios_sociais WHERE uf = ?', [$uf]) ?? nao_encontrado('Escritório Social não encontrado.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    exigir_permissao('interesse.responder');
    try {
        $aceito = ($_POST['resposta'] ?? '') === 'aceito';
        responder_interesse_escritorio($pdo, $uf, (int) $_POST['interesse'], $aceito, hoje());
        flash($aceito ? 'Contato autorizado. A empresa agora vê o nome e o contato deste Escritório Social.' : 'Recusa registrada. A identidade segue protegida.');
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
    }
    redirecionar('escritorio/interesses.php');
}

$todos = interesses_do_escritorio($pdo, $uf);
$pendentes = array_values(array_filter($todos, fn($i) => $i['status'] === 'pendente'));
$historico = array_values(array_filter($todos, fn($i) => $i['status'] !== 'pendente'));

layout_inicio('Interesses de empresas', 'escritorio/interesses.php');
?>
<div class="cabeca">
  <div>
    <h1>Interesses de empresas (<?= e($uf) ?>)</h1>
    <p>Consulte a pessoa egressa antes de responder. Só com o aceite a empresa vê o nome e o contato do <?= e($escritorio['nome']) ?>.</p>
  </div>
</div>

<?php if (!$pendentes): ?>
  <section class="vazio"><p>Nenhum interesse aguardando resposta para pessoas egressas de <?= e($uf) ?>.</p></section>
<?php else: ?>
<section class="bloco" aria-labelledby="t-pend">
  <h2 id="t-pend">Aguardando resposta (<?= count($pendentes) ?>)</h2>
  <div class="rolagem">
    <table class="tabela">
      <thead><tr><th>Empresa</th><th>Setor</th><th>Pessoa egressa</th><th>Perfil</th><th>Desde</th><th>Resposta da pessoa</th></tr></thead>
      <tbody>
      <?php foreach ($pendentes as $i): ?>
        <tr>
          <td><?= e($i['empresa_nome']) ?></td>
          <td class="fraco"><?= e($i['setor']) ?></td>
          <td><a href="<?= url('escritorio/egresso.php?id=' . (int) $i['preso_id']) ?>"><?= e($i['nome_ficticio']) ?></a></td>
          <td class="mono"><?= e($i['codigo_perfil']) ?></td>
          <td class="mono"><?= data_br($i['criado_em']) ?></td>
          <td>
            <form method="post" class="acoes">
              <?= csrf_campo() ?><input type="hidden" name="interesse" value="<?= (int) $i['id'] ?>">
              <button class="btn btn--acento" name="resposta" value="aceito" type="submit"><?= icone('check') ?>Aceitou</button>
              <button class="btn" name="resposta" value="recusado" type="submit"><?= icone('x') ?>Recusou</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<?php if ($historico): ?>
<section class="bloco bloco--espaco" aria-labelledby="t-hist">
  <h2 id="t-hist">Histórico de encaminhamentos</h2>
  <div class="rolagem">
    <table class="tabela">
      <thead><tr><th>Empresa</th><th>Pessoa egressa</th><th>Perfil</th><th>Situação</th><th>Data</th></tr></thead>
      <tbody>
      <?php foreach ($historico as $i): ?>
        <tr>
          <td><?= e($i['empresa_nome']) ?></td>
          <td><a href="<?= url('escritorio/egresso.php?id=' . (int) $i['preso_id']) ?>"><?= e($i['nome_ficticio']) ?></a></td>
          <td class="mono"><?= e($i['codigo_perfil']) ?></td>
          <td>
            <?php if ($i['status'] === 'contratado'): ?>
              <span class="selo selo--ok"><?= icone('briefcase') ?>Contratada</span>
            <?php elseif ($i['status'] === 'aceito'): ?>
              <span class="selo selo--ok"><?= icone('check') ?>Contato aceito</span>
            <?php else: ?>
              <span class="selo"><?= icone('eye-off') ?>Recusado</span>
            <?php endif; ?>
          </td>
          <td class="mono"><?= data_br($i['contratado_em'] ?: $i['respondido_em']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; layout_fim();
