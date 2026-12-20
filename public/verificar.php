<?php
require __DIR__ . '/bootstrap.php';
$pdo = app_db();
$codigo = trim((string) ($_GET['codigo'] ?? ''));
$cert = $codigo !== '' ? verificar_certificado($pdo, $codigo) : null;

layout_inicio('Verificar certificado', 'verificar.php');
?>
<div class="cabeca">
  <div>
    <h1>Verificar certificado</h1>
    <p>Confira se um certificado de horas de estudo foi emitido no Doze Horas. A verificação mostra a trilha, as horas e a unidade, nunca o nome da pessoa.</p>
  </div>
</div>

<form class="form form--linha verificar" method="get">
  <label class="campo"><span>Código do certificado</span><input name="codigo" value="<?= e($codigo) ?>" placeholder="DH-XXXX-XXXX" autocomplete="off" spellcheck="false" required></label>
  <div><button class="btn btn--acento" type="submit"><?= icone('search') ?>Verificar</button></div>
</form>

<?php if ($codigo !== '' && $cert): ?>
  <section class="cartao certificado" aria-live="polite">
    <p><span class="selo selo--ok"><?= icone('shield-check') ?>Certificado válido</span></p>
    <h2><?= e($cert['trilha_nome']) ?></h2>
    <dl class="identidade">
      <dt>Código</dt><dd class="num"><?= e($cert['codigo']) ?></dd>
      <dt>Carga horária</dt><dd class="num"><?= (int) $cert['horas'] ?> horas</dd>
      <dt>Certificado por</dt><dd><?= e($cert['instituicao_nome']) ?> (FICTÍCIA)</dd>
      <dt>Unidade</dt><dd><?= e($cert['unidade_nome']) ?>, <?= e($cert['uf']) ?></dd>
      <dt>Emissão</dt><dd class="num"><?= data_br($cert['emitido_em']) ?></dd>
    </dl>
    <p class="fraco">Comprovante de horas emitido no Doze Horas. A certificação oficial cabe à autoridade educacional (LEP, art. 126, §2º). Neste protótipo, a instituição certificadora é fictícia.</p>
  </section>
<?php elseif ($codigo !== ''): ?>
  <p class="aviso aviso--erro" role="status" aria-live="polite"><?= icone('x') ?>Certificado não encontrado. Confira o código, que tem o formato DH-XXXX-XXXX.</p>
<?php endif; ?>
<?php layout_fim();
