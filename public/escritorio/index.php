<?php
require __DIR__ . '/../bootstrap.php';
exigir('escritorio');
$pdo = app_db();
$uf = (string) escritorio_uf();
$escritorio = linha($pdo, 'SELECT * FROM escritorios_sociais WHERE uf = ?', [$uf]) ?? nao_encontrado('Escritório Social não encontrado.');
$egressos = egressos_do_escritorio($pdo, $uf);
$pendentes = interesses_pendentes_escritorio($pdo, $uf);

$naVitrine = count(array_filter($egressos, fn($p) => $p['opt_in_vitrine'] && $p['certificados'] > 0));
$contratados = count(array_filter($egressos, fn($p) => $p['situacao_emprego'] === 'contratado'));

layout_inicio('Pessoas egressas', 'escritorio/index.php');
?>
<div class="cabeca">
  <div>
    <h1><?= e($escritorio['nome']) ?></h1>
    <p>Acompanhamento de pessoas egressas de unidades do estado (<span class="num"><?= e($uf) ?></span>). Contato para empresas após aceite: <span class="num"><?= e($escritorio['contato']) ?></span>.</p>
  </div>
  <div class="acoes">
  <?php if ($pendentes): ?>
    <a class="btn btn--acento" href="<?= url('escritorio/interesses.php') ?>"><?= icone('briefcase') ?><?= count($pendentes) ?> interesse<?= count($pendentes) > 1 ? 's' : '' ?> aguardando resposta</a>
  <?php else: ?>
    <a class="btn" href="<?= url('escritorio/interesses.php') ?>"><?= icone('briefcase') ?>Interesses de empresas</a>
  <?php endif; ?>
  </div>
</div>

<div class="resumo">
  <div><span class="numero"><?= count($egressos) ?></span><span class="fraco">pessoas egressas acompanhadas</span></div>
  <div><span class="numero"><?= $naVitrine ?></span><span class="fraco">perfis ativos na vitrine</span></div>
  <div><span class="numero"><?= count($pendentes) ?></span><span class="fraco">interesses aguardando resposta</span></div>
  <div><span class="numero numero--acento"><?= $contratados ?></span><span class="fraco">contratações confirmadas</span></div>
</div>

<?php if (!$egressos): ?>
  <section class="vazio">
    <h2>Nenhuma pessoa egressa registrada em <?= e($uf) ?></h2>
    <p class="fraco">Quando uma unidade prisional de <?= e($uf) ?> registrar a saída de uma pessoa, o acompanhamento do perfil anônimo, dos certificados e dos contatos com empresas passa para este painel.</p>
  </section>
<?php else: ?>
<section class="bloco" aria-labelledby="t-egressos">
  <h2 id="t-egressos">Pessoas egressas em <?= e($uf) ?> (<?= count($egressos) ?>)</h2>
  <div class="rolagem">
    <table class="tabela">
      <thead><tr>
        <th>Nome e perfil</th><th>Unidade de origem</th><th>Saída</th><th class="num">Certificados</th><th class="num">Livros</th><th>Vitrine</th><th>Emprego</th>
      </tr></thead>
      <tbody>
      <?php foreach ($egressos as $p): ?>
        <tr>
          <td>
            <a href="<?= url('escritorio/egresso.php?id=' . $p['id']) ?>"><?= e($p['nome_ficticio']) ?></a>
            <span class="pessoa-codigo num"><?= e($p['codigo_perfil']) ?></span>
          </td>
          <td class="fraco"><?= e($p['unidade_nome']) ?></td>
          <td class="mono"><?= data_br($p['saida']) ?></td>
          <td class="num"><?= $p['certificados'] ?></td>
          <td class="num"><?= $p['obras_lidas'] ? '<span class="selo selo--livro">' . icone('book-open') . $p['obras_lidas'] . '</span>' : '0' ?></td>
          <td><?= $p['opt_in_vitrine'] ? '<span class="selo selo--ok">Anônimo, visível</span>' : '<span class="selo">Fora</span>' ?></td>
          <td>
            <?php if ($p['situacao_emprego'] === 'contratado'): ?>
              <span class="selo selo--ok"><?= icone('briefcase') ?>Contratada</span>
            <?php elseif ($p['situacao_emprego'] === 'aceito'): ?>
              <span class="selo selo--ok"><?= icone('check') ?>Contato aceito</span>
            <?php elseif ($p['situacao_emprego'] === 'pendente'): ?>
              <span class="selo selo--pendente"><?= icone('clock') ?>Interesse pendente</span>
            <?php else: ?>
              <span class="fraco">Sem interesse</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; layout_fim();
