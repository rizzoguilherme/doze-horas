<?php
require __DIR__ . '/../bootstrap.php';
exigir('empresa');
$pdo = app_db();
$codigo = (string) ($_GET['codigo'] ?? '');
$perfil = perfil_para_empresa($pdo, empresa_id(), $codigo) ?? nao_encontrado('Perfil não disponível na vitrine.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    try {
        manifestar_interesse($pdo, empresa_id(), $codigo, hoje());
        flash('Interesse enviado. A unidade vai perguntar à pessoa se ela aceita o contato.');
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
    <p><?= icone('map-pin') ?> <?= e($perfil['unidade_nome']) ?>, <?= e($perfil['uf']) ?></p>
  </div>
</div>

<div class="grade-2">
  <section class="cartao" aria-labelledby="t-cert">
    <h2 id="t-cert"><?= icone('award') ?> Certificados</h2>
    <table class="tabela">
      <thead><tr><th>Trilha</th><th class="num">Horas</th><th>Certificado por</th><th>Emissão</th></tr></thead>
      <tbody>
      <?php foreach ($perfil['certificados'] as $c): ?>
        <tr><td><?= e($c['trilha_nome']) ?></td><td class="num"><?= (int) $c['horas'] ?></td><td class="fraco"><?= e($c['instituicao_nome']) ?> (fictícia)</td><td class="num"><?= data_br($c['emitido_em']) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <p class="fraco">Total: <span class="num"><?= numero($perfil['horas_certificadas']) ?></span> horas certificadas.</p>
    <?php if ($perfil['em_formacao']): ?>
      <h3>Em formação</h3>
      <ul class="lista-limpa trilhas">
        <?php foreach ($perfil['em_formacao'] as $f): ?>
          <li>
            <div class="trilhas__topo"><span><?= e($f['trilha_nome']) ?></span><span class="num fraco"><?= numero($f['horas']) ?> de <?= (int) $f['carga'] ?>h</span></div>
            <div class="barra"><i style="width: <?= min(100, round($f['horas'] / max(1, $f['carga']) * 100)) ?>%"></i></div>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="nota">Horas validadas pela unidade, ainda sem certificado. Não contam como habilidade.</p>
    <?php endif; ?>
  </section>

  <section class="cartao contato" aria-labelledby="t-contato">
    <h2 id="t-contato"><?= icone('user-round') ?> Contato</h2>
    <?php if ($perfil['interesse_status'] === null): ?>
      <p>A identidade desta pessoa é protegida. Se você manifestar interesse, a unidade pergunta a ela se aceita o contato.</p>
      <form method="post"><?= csrf_campo() ?><button class="btn btn--acento" type="submit"><?= icone('briefcase') ?>Manifestar interesse</button></form>
    <?php elseif ($perfil['interesse_status'] === 'pendente'): ?>
      <p><span class="selo"><?= icone('clock') ?>Aguardando a resposta da pessoa</span></p>
      <p class="fraco">A unidade vai perguntar se ela aceita o contato. Volte a esta página depois.</p>
    <?php elseif ($perfil['interesse_status'] === 'recusado'): ?>
      <p><span class="selo"><?= icone('eye-off') ?>A pessoa preferiu não seguir com o contato</span></p>
      <p class="fraco">A identidade continua protegida. Outros perfis da vitrine podem combinar com sua vaga.</p>
    <?php else: ?>
      <p><span class="selo selo--ok"><?= icone('check') ?>A pessoa aceitou o contato</span></p>
      <dl class="identidade">
        <dt>Nome</dt><dd><?= e($perfil['identidade']['nome']) ?> <?= selo_ficticio() ?></dd>
        <dt>Falar com a unidade</dt><dd class="num"><?= e($perfil['identidade']['unidade_contato']) ?></dd>
      </dl>
    <?php endif; ?>
  </section>
</div>
<?php layout_fim();
