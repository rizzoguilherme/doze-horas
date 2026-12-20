<?php
require __DIR__ . '/../bootstrap.php';
exigir('unidade');
$pdo = app_db();
$id = (int) ($_GET['id'] ?? 0);
$preso = preso_da_unidade($pdo, unidade_id(), $id) ?? nao_encontrado('Pessoa não encontrada nesta unidade.');
$volta = 'unidade/preso.php?id=' . $id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    try {
        switch ($_POST['acao'] ?? '') {
            case 'lancar':
                lancar_horas($pdo, unidade_id(), $id, (int) $_POST['trilha'], (string) $_POST['data'], (float) str_replace(',', '.', (string) $_POST['horas']), hoje());
                flash('Horas lançadas.');
                break;
            case 'certificar':
                $codigo = emitir_certificado($pdo, unidade_id(), $id, (int) $_POST['trilha'], hoje());
                flash("Certificado emitido: $codigo.");
                break;
            case 'revogar':
                registrar_revogacao($pdo, unidade_id(), $id, (string) $_POST['processo'], (string) $_POST['data'], (int) $_POST['dias']);
                flash('Revogação registrada.');
                break;
            case 'vitrine':
                $sim = ($_POST['sim'] ?? '') === '1';
                definir_opt_in($pdo, unidade_id(), $id, $sim);
                flash($sim ? 'Perfil anônimo incluído na vitrine.' : 'Perfil retirado da vitrine.');
                break;
        }
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
    }
    redirecionar($volta);
}

$trilhas = progresso_trilhas($pdo, $id);
$revogacoes = linhas($pdo, 'SELECT * FROM revogacoes WHERE preso_id = ? ORDER BY data', [$id]);
$maxAgora = max_revogavel($preso['dias_remidos'], $preso['dias_revogados']);
$ultimos = linhas($pdo, 'SELECT l.data, l.horas, t.nome FROM lancamentos l JOIN trilhas t ON t.id = l.trilha_id WHERE l.preso_id = ? ORDER BY l.data DESC, l.id DESC LIMIT 6', [$id]);

layout_inicio($preso['nome_ficticio'], 'unidade/index.php');
?>
<a class="voltar" href="<?= url('unidade/index.php') ?>"><?= icone('arrow-left') ?>Pessoas da unidade</a>
<div class="cabeca">
  <div>
    <h1><?= e($preso['nome_ficticio']) ?></h1>
    <p>Perfil anônimo na vitrine: <span class="num"><?= e($preso['codigo_perfil']) ?></span></p>
  </div>
</div>

<div class="resumo">
  <div><span class="numero"><?= numero($preso['horas_validas']) ?></span><span class="fraco">horas válidas</span></div>
  <div><span class="numero"><?= $preso['dias_remidos'] ?></span><span class="fraco">dias remidos</span></div>
  <div><span class="numero"><?= $preso['dias_revogados'] ?></span><span class="fraco">revogados por falta grave</span></div>
  <div><span class="numero numero--acento"><?= $preso['dias_liquidos'] ?></span><span class="fraco">dias de pena remidos no saldo</span></div>
</div>

<div class="grade-2">
  <section class="cartao" aria-labelledby="t-trilhas">
    <h2 id="t-trilhas"><?= icone('scroll-text') ?> Trilhas de estudo</h2>
    <ul class="lista-limpa trilhas">
    <?php foreach ($trilhas as $t): $pct = min(100, $t['horas_validas'] / $t['trilha']['carga_horaria'] * 100); ?>
      <li>
        <div class="trilhas__topo">
          <strong><?= e($t['trilha']['nome']) ?></strong>
          <span class="num fraco"><?= numero($t['horas_validas']) ?> de <?= (int) $t['trilha']['carga_horaria'] ?>h</span>
        </div>
        <div class="barra" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $pct ?>" aria-label="Progresso em <?= e($t['trilha']['nome']) ?>"><i style="width: <?= number_format($pct, 1, '.', '') ?>%"></i></div>
        <div class="trilhas__acao">
        <?php if ($t['certificado']): ?>
          <span class="selo selo--ok"><?= icone('award') ?>Certificado</span>
          <a class="num" href="<?= url('verificar.php?codigo=' . urlencode($t['certificado']['codigo'])) ?>"><?= e($t['certificado']['codigo']) ?></a>
        <?php elseif ($t['concluida']): ?>
          <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="certificar"><input type="hidden" name="trilha" value="<?= (int) $t['trilha']['id'] ?>">
            <button class="btn btn--acento" type="submit"><?= icone('award') ?>Emitir certificado</button></form>
        <?php else: ?>
          <span class="fraco">Certifica: <?= e($t['trilha']['instituicao_nome']) ?> (fictícia)</span>
        <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
    </ul>
  </section>

  <section class="cartao" aria-labelledby="t-lancar">
    <h2 id="t-lancar"><?= icone('clock') ?> Lançar horas de estudo</h2>
    <form class="form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="acao" value="lancar">
      <label class="campo"><span>Trilha</span>
        <select name="trilha" required>
          <?php foreach ($trilhas as $t): ?><option value="<?= (int) $t['trilha']['id'] ?>"><?= e($t['trilha']['nome']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <div class="form form--linha">
        <label class="campo"><span>Data</span><input type="date" name="data" required max="<?= hoje() ?>" value="<?= hoje() ?>"></label>
        <label class="campo"><span>Horas</span><input type="number" name="horas" required min="0.5" max="4" step="0.5" value="4"></label>
      </div>
      <small class="fraco">Máximo de 4 horas por dia, somando todas as trilhas.</small>
      <div><button class="btn btn--acento" type="submit">Lançar horas</button></div>
    </form>
    <?php if ($ultimos): ?>
      <h3>Últimos lançamentos</h3>
      <table class="tabela"><tbody>
      <?php foreach ($ultimos as $l): ?>
        <tr><td class="num"><?= data_br($l['data']) ?></td><td><?= e($l['nome']) ?></td><td class="num"><?= numero((float) $l['horas']) ?>h</td></tr>
      <?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>

  <section class="cartao" aria-labelledby="t-vitrine">
    <h2 id="t-vitrine"><?= icone('eye-off') ?> Vitrine anônima</h2>
    <p class="fraco">Com a autorização da pessoa, o perfil aparece para empresas só com habilidades e horas certificadas. Nome, pena e falta grave nunca aparecem. A identidade só é revelada se ela aceitar um contato.</p>
    <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="vitrine">
      <?php if ($preso['opt_in_vitrine']): ?>
        <p><span class="selo selo--ok">Autorizou o perfil anônimo</span><?= $preso['certificados'] ? '' : ' <span class="fraco">Aparece após o primeiro certificado.</span>' ?></p>
        <input type="hidden" name="sim" value="0"><button class="btn" type="submit">Retirar da vitrine</button>
      <?php else: ?>
        <input type="hidden" name="sim" value="1"><button class="btn" type="submit">Registrar autorização da pessoa</button>
      <?php endif; ?>
    </form>
  </section>

  <section class="cartao" aria-labelledby="t-falta">
    <h2 id="t-falta"><?= icone('gavel') ?> Falta grave</h2>
    <p class="fraco">Por decisão judicial, até 1/3 do tempo remido pode ser revogado (LEP, art. 127). Registre aqui a decisão. Ela não aparece para empresas.</p>
    <?php if ($revogacoes): ?>
      <ul class="lista-limpa trilhas">
      <?php foreach ($revogacoes as $r): ?>
        <li>
          <div class="trilhas__topo"><span class="num"><?= data_br($r['data']) ?></span><span class="num"><?= (int) $r['dias'] ?> dia(s)</span></div>
          <small class="num fraco">Processo <?= e($r['processo']) ?></small>
        </li>
      <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <form class="form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="acao" value="revogar">
      <label class="campo"><span>Processo (fictício)</span><input name="processo" required placeholder="0000000-00.2026.8.00.0000"></label>
      <div class="form form--linha">
        <label class="campo"><span>Data da decisão</span><input type="date" name="data" required max="<?= hoje() ?>" value="<?= hoje() ?>"></label>
        <label class="campo"><span>Dias revogados</span><input type="number" name="dias" required min="1" step="1" value="1"></label>
      </div>
      <small class="fraco">Máximo revogável agora: <?= $maxAgora ?> dia(s).</small>
      <div><button class="btn btn--alerta" type="submit">Registrar revogação</button></div>
    </form>
  </section>
</div>
<?php layout_fim();
