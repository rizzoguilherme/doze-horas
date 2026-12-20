<?php
require __DIR__ . '/bootstrap.php';
$pdo = app_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    try {
        entrar_como((int) ($_POST['usuario'] ?? 0), $pdo);
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
        redirecionar('entrar.php');
    }
    redirecionar(papel() === 'unidade' ? 'unidade/index.php' : 'empresa/index.php');
}

$unidades = linhas($pdo, "SELECT us.id, un.nome, un.uf FROM usuarios us JOIN unidades un ON un.id = us.unidade_id WHERE us.papel = 'unidade' ORDER BY un.uf");
$empresas = linhas($pdo, "SELECT us.id, em.nome, em.setor FROM usuarios us JOIN empresas em ON em.id = us.empresa_id WHERE us.papel = 'empresa' ORDER BY em.nome");

layout_inicio('Entrar');
?>
<div class="cabeca">
  <div>
    <h1>Entrar na demonstração</h1>
    <p>Escolha um papel. Não há senha: as contas são de demonstração, com dados fictícios.</p>
  </div>
</div>

<div class="grade-2">
  <section class="cartao" aria-labelledby="t-unidade">
    <h2 id="t-unidade"><?= icone('building-2') ?> Unidade prisional</h2>
    <p class="fraco">Lança horas de estudo, acompanha a remição, emite certificados, registra falta grave e responde aos interesses das empresas com o consentimento da pessoa.</p>
    <form class="form" method="post">
      <?= csrf_campo() ?>
      <label class="campo"><span>Unidade</span>
        <select name="usuario">
          <?php foreach ($unidades as $u): ?>
            <option value="<?= (int) $u['id'] ?>"><?= e($u['nome']) ?> (<?= e($u['uf']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <div><button class="btn btn--acento" type="submit">Entrar como unidade</button></div>
    </form>
  </section>

  <section class="cartao" aria-labelledby="t-empresa">
    <h2 id="t-empresa"><?= icone('briefcase') ?> Empresa parceira</h2>
    <p class="fraco">Vê perfis anônimos com horas certificadas e manifesta interesse. O nome só aparece se a pessoa aceitar o contato.</p>
    <form class="form" method="post">
      <?= csrf_campo() ?>
      <label class="campo"><span>Empresa</span>
        <select name="usuario">
          <?php foreach ($empresas as $e): ?>
            <option value="<?= (int) $e['id'] ?>"><?= e($e['nome']) ?> (<?= e($e['setor']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <div><button class="btn btn--acento" type="submit">Entrar como empresa</button></div>
    </form>
  </section>
</div>

<section class="cartao" aria-labelledby="t-restaurar">
  <h2 id="t-restaurar"><?= icone('rotate-ccw') ?> Restaurar dados de demonstração</h2>
  <p class="fraco">Se outra pessoa já testou o sistema, você pode voltar os dados fictícios ao estado inicial. O código e as regras não mudam.</p>
  <form method="post" action="<?= url('restaurar.php') ?>">
    <?= csrf_campo() ?>
    <button class="btn" type="submit">Restaurar dados de demonstração</button>
  </form>
</section>
<?php layout_fim();
