<?php
require __DIR__ . '/../bootstrap.php';
exigir('empresa');
$pdo = app_db();
$codigo = (string) ($_GET['codigo'] ?? '');
$perfil = perfil_para_empresa($pdo, empresa_id(), $codigo) ?? nao_encontrado('Perfil não disponível na vitrine.');
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $perfil['identidade']) {
    registrar_auditoria($pdo, 'identidade.consultar', $codigo, 'Empresa #' . empresa_id() . ' viu nome e contato');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    exigir_permissao(($_POST['acao'] ?? '') === 'contratar' ? 'contratacao.registrar' : 'interesse.manifestar');
    try {
        if (($_POST['acao'] ?? '') === 'contratar') {
            registrar_contratacao($pdo, empresa_id(), $codigo, hoje());
            flash('Contratação registrada. Ela entra no indicador público de impacto.');
        } else {
            manifestar_interesse($pdo, empresa_id(), $codigo, hoje());
            flash($perfil['egressa']
                ? 'Interesse enviado. O Escritório Social do estado vai perguntar à pessoa egressa se ela aceita o contato.'
                : 'Interesse enviado. A unidade vai perguntar à pessoa se ela aceita o contato.');
        }
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
    }
    redirecionar('empresa/perfil.php?codigo=' . urlencode($codigo));
}

layout_inicio('Perfil ' . $perfil['codigo_perfil'], 'empresa/index.php');
?>
<a class="voltar" href="<?= url('empresa/index.php') ?>"><?= icone('arrow-left') ?>Vitrine de perfis</a>
<div class="cabeca">
  <div>
    <h1 class="num"><?= e($perfil['codigo_perfil']) ?></h1>
    <p><?= icone('map-pin') ?> <?= e($perfil['unidade_nome']) ?>,&nbsp;<?= e($perfil['uf']) ?><?= $perfil['egressa'] ? ' · <span class="selo">Egressa</span>' : '' ?></p>
  </div>
</div>

<div class="prontuario">
  <div class="prontuario__principal">
    <section class="bloco" aria-labelledby="t-cert">
      <h2 id="t-cert">Certificados</h2>
      <div class="rolagem">
        <table class="tabela">
          <thead><tr><th>Trilha</th><th class="num">Horas</th><th>Certificado por</th><th>Emissão</th></tr></thead>
          <tbody>
          <?php foreach ($perfil['certificados'] as $c): ?>
            <tr><td><?= e($c['trilha_nome']) ?></td><td class="num"><?= (int) $c['horas'] ?></td><td class="fraco"><?= e($c['instituicao_nome']) ?></td><td class="num"><?= data_br($c['emitido_em']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="fraco">Total: <span class="num"><?= numero($perfil['horas_certificadas']) ?></span> horas certificadas.</p>
    </section>

    <?php bloco_especializacoes($perfil['especializacoes']); ?>

    <?php if ($perfil['em_formacao']): ?>
    <section class="bloco" aria-labelledby="t-formacao">
      <h2 id="t-formacao">Em formação</h2>
      <ul class="lista-limpa trilhas">
        <?php foreach ($perfil['em_formacao'] as $f): ?>
          <li>
            <div class="trilhas__topo"><span><?= e($f['trilha_nome']) ?></span><span class="num fraco"><?= numero($f['horas']) ?> de <?= (int) $f['carga'] ?>h</span></div>
            <div class="barra"><i style="width: <?= min(100, round($f['horas'] / max(1, $f['carga']) * 100)) ?>%"></i></div>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="nota">Horas validadas pela unidade, ainda sem certificado. Não contam como habilidade certificada.</p>
    </section>
    <?php endif; ?>
  </div>

  <div class="prontuario__lateral">
    <section class="painel <?= in_array($perfil['interesse_status'], ['aceito', 'contratado'], true) ? 'contato--aceito' : '' ?>" aria-labelledby="t-contato">
      <h2 id="t-contato">Contato</h2>
      <?php if ($perfil['interesse_status'] === null): ?>
        <p>A identidade desta pessoa é protegida. Se você manifestar interesse, <?= $perfil['egressa'] ? 'o Escritório Social do estado pergunta' : 'a unidade pergunta' ?> a ela se aceita o contato.</p>
        <form method="post"><?= csrf_campo() ?><button class="btn btn--acento" type="submit"><?= icone('briefcase') ?>Manifestar interesse</button></form>
      <?php elseif ($perfil['interesse_status'] === 'pendente'): ?>
        <p><span class="selo selo--pendente"><?= icone('clock') ?>Aguardando a resposta da pessoa</span></p>
        <p class="fraco"><?= $perfil['egressa'] ? 'O Escritório Social do estado' : 'A unidade' ?> vai perguntar se ela aceita o contato. Volte a esta página depois.</p>
      <?php elseif ($perfil['interesse_status'] === 'recusado'): ?>
        <p><span class="selo"><?= icone('eye-off') ?>A pessoa preferiu não seguir com o contato</span></p>
        <p class="fraco">A identidade continua protegida. Outros perfis da vitrine podem combinar com sua vaga.</p>
      <?php else: ?>
        <?php if ($perfil['interesse_status'] === 'contratado'): ?>
          <p><span class="selo selo--ok"><?= icone('briefcase') ?>Contratação registrada</span></p>
        <?php else: ?>
          <p><span class="selo selo--ok"><?= icone('check') ?>A pessoa aceitou o contato</span></p>
        <?php endif; ?>
        <dl class="identidade">
          <dt>Nome</dt><dd><?= e($perfil['identidade']['nome']) ?></dd>
          <dt>Falar com</dt><dd><?= e($perfil['identidade']['canal']) ?></dd>
          <dt>Contato</dt><dd class="num"><?= e($perfil['identidade']['contato']) ?></dd>
        </dl>
        <?php if ($perfil['egressa']): ?>
          <p class="nota">A pessoa já saiu da unidade. Quem acompanha egressos é o Escritório Social do estado.</p>
        <?php endif; ?>
        <?php if ($perfil['interesse_status'] === 'aceito'): ?>
          <form method="post" data-confirmar="Confirmar que a empresa contratou esta pessoa?"><?= csrf_campo() ?><input type="hidden" name="acao" value="contratar">
            <button class="btn btn--acento" type="submit"><?= icone('briefcase') ?>Registrar contratação</button></form>
          <p class="nota">Conta para a cota do Decreto 9.450/2018, se a empresa tiver contrato com a União, e para o indicador público de impacto.</p>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>
</div>
<?php layout_fim();
