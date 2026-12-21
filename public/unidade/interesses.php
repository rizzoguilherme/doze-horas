<?php
require __DIR__ . '/../bootstrap.php';
exigir('unidade');
$pdo = app_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    exigir_permissao('interesse.responder');
    try {
        $aceito = ($_POST['resposta'] ?? '') === 'aceito';
        responder_interesse($pdo, unidade_id(), (int) $_POST['interesse'], $aceito, hoje());
        flash($aceito ? 'Contato autorizado. A empresa agora vê o nome e o contato da unidade.' : 'Recusa registrada. A identidade segue protegida.');
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
    }
    redirecionar('unidade/interesses.php');
}

$pendentes = interesses_pendentes($pdo, unidade_id());
layout_inicio('Interesses de empresas', 'unidade/interesses.php');
?>
<div class="cabeca">
  <div>
    <h1>Interesses de empresas</h1>
    <p>Pergunte à pessoa se ela aceita o contato. Só com o aceite a empresa vê o nome e o contato da unidade.</p>
  </div>
</div>

<?php if (!$pendentes): ?>
  <section class="vazio"><p>Nenhum interesse aguardando resposta. Quando uma empresa se interessar por um perfil da vitrine, ele aparece aqui.</p></section>
<?php else: ?>
<section class="bloco">
  <div class="rolagem">
  <table class="tabela">
    <thead><tr><th>Empresa</th><th>Setor</th><th>Pessoa</th><th>Perfil</th><th>Desde</th><th>Resposta da pessoa</th></tr></thead>
    <tbody>
    <?php foreach ($pendentes as $i): ?>
      <tr>
        <td><?= e($i['empresa_nome']) ?></td>
        <td class="fraco"><?= e($i['setor']) ?></td>
        <td><?= e($i['nome_ficticio']) ?><?= $i['saida'] ? ' <span class="selo">Egressa · Escritório Social</span>' : '' ?></td>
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
<?php endif; layout_fim();
