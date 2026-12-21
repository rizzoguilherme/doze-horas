<?php
require __DIR__ . '/bootstrap.php';
$pdo = app_db();
$codigo = trim((string) ($_GET['codigo'] ?? ''));
$cert = $codigo !== '' ? verificar_certificado($pdo, $codigo) : null;
$exemplos = linhas($pdo, 'SELECT c.codigo, t.nome AS trilha_nome FROM certificados c JOIN trilhas t ON t.id = c.trilha_id ORDER BY c.id LIMIT 2');

$urlVerificacao = '';
if ($cert) {
    // O celular não alcança localhost: rodando local, o QR aponta para o site publicado (seed igual, mesmos códigos).
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $local = $host === '' || preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$/', $host);
    $origem = $local ? 'https://guilhermerizzo1796816728241.0541582.meusitehostgator.com.br' : 'https://' . $host;
    $urlVerificacao = $origem . url('verificar.php?codigo=' . urlencode($cert['codigo']));
}

layout_inicio('Verificar certificado', 'verificar.php');
?>
<div class="cabeca">
  <div>
    <h1>Verificar certificado</h1>
    <p>Confira se um certificado de horas de estudo foi emitido no Doze Horas. A consulta mostra a trilha, a carga horária e a unidade. O nome da pessoa não aparece.</p>
  </div>
</div>

<?php ob_start(); ?>
<form class="form form--linha verificar" method="get">
  <label class="campo"><span>Código do certificado</span><input name="codigo" value="<?= e($codigo) ?>" placeholder="DH-XXXX-XXXX" autocomplete="off" spellcheck="false" required></label>
  <div><button class="btn btn--acento" type="submit"><?= icone('search') ?>Verificar</button></div>
</form>

<?php if ($exemplos): ?>
  <p class="exemplos-codigo">
    <span>Testar com um código da demonstração:</span>
    <?php foreach ($exemplos as $ex): ?>
      <a class="exemplo-chip" href="<?= url('verificar.php?codigo=' . urlencode($ex['codigo'])) ?>" title="<?= e($ex['trilha_nome']) ?>"><?= e($ex['codigo']) ?></a>
    <?php endforeach; ?>
  </p>
<?php endif; ?>

<?php $busca = ob_get_clean(); if (!$cert) echo $busca; ?>

<?php if ($codigo !== '' && $cert): ?>
  <section class="certificado" aria-live="polite">
    <div class="certificado__cabeca">
      <span class="selo selo--ok"><?= icone('shield-check') ?>Certificado válido</span>
      <button class="btn btn--quieto" type="button" onclick="window.print()">Imprimir certidão</button>
    </div>
    <div class="certificado__corpo">
      <div class="certificado__dados">
        <h2><?= e($cert['trilha_nome']) ?></h2>
        <dl class="identidade">
          <dt>Código público</dt><dd class="num"><?= e($cert['codigo']) ?></dd>
          <dt>Carga horária</dt><dd class="num"><?= (int) $cert['horas'] ?> horas</dd>
          <dt>Certificado por</dt><dd><?= e($cert['instituicao_nome']) ?></dd>
          <dt>Unidade</dt><dd><?= e($cert['unidade_nome']) ?>,&nbsp;<?= e($cert['uf']) ?></dd>
          <dt>Emissão</dt><dd class="num"><?= data_br($cert['emitido_em']) ?></dd>
        </dl>
      </div>
      <figure class="certificado__qr">
        <?= qr_svg($urlVerificacao, 'qr-svg', 'QR Code para verificar o certificado ' . $cert['codigo']) ?>
        <figcaption>Aponte a câmera para validar esta certidão online</figcaption>
      </figure>
    </div>
    <p class="certificado__nota">Comprovante de horas emitido no Doze Horas. A certificação educacional oficial cabe à autoridade competente (LEP, art.&nbsp;126, §2º). Neste protótipo, instituições, unidades e registros são fictícios.</p>
  </section>
<?php elseif ($codigo !== ''): ?>
  <p class="aviso aviso--erro" role="status" aria-live="polite"><?= icone('x') ?>Certificado não encontrado. Confira o código (formato DH-XXXX-XXXX) ou teste um dos exemplos acima.</p>
<?php endif; ?>
<?php if ($cert): ?><div class="bloco--espaco verificar-outro"><h2>Verificar outro código</h2><?= $busca ?></div><?php endif; ?>
<?php layout_fim();
