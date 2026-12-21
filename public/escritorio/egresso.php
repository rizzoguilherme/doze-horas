<?php
require __DIR__ . '/../bootstrap.php';
exigir('escritorio');
$pdo = app_db();
$uf = (string) escritorio_uf();
$id = (int) ($_GET['id'] ?? 0);
$egresso = egresso_do_escritorio($pdo, $uf, $id) ?? nao_encontrado('Pessoa egressa não encontrada neste Escritório Social.');
if ($_SERVER['REQUEST_METHOD'] === 'GET') registrar_auditoria($pdo, 'ficha.consultar', $egresso['codigo_perfil'], "Ficha aberta pelo Escritório Social ($uf)");
$volta = 'escritorio/egresso.php?id=' . $id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    try {
        $acao = (string) ($_POST['acao'] ?? '');
        exigir_permissao(['vitrine' => 'vitrine.opt_in', 'responder' => 'interesse.responder'][$acao] ?? 'acao.desconhecida');
        if ($acao === 'vitrine') {
            $sim = ($_POST['sim'] ?? '') === '1';
            definir_opt_in_escritorio($pdo, $uf, $id, $sim);
            flash($sim ? 'Perfil anônimo incluído na vitrine.' : 'Perfil retirado da vitrine.');
        } elseif ($acao === 'responder') {
            $aceito = ($_POST['resposta'] ?? '') === 'aceito';
            responder_interesse_escritorio($pdo, $uf, (int) $_POST['interesse'], $aceito, hoje());
            flash($aceito ? 'Contato autorizado. A empresa agora vê o nome e o contato deste Escritório Social.' : 'Recusa registrada. A identidade segue protegida.');
        }
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
    }
    redirecionar($volta);
}

$trilhas = array_values(array_filter(progresso_trilhas($pdo, $id), fn($t) => $t['horas_validas'] > 0 || $t['certificado']));
$leituras = linhas($pdo, 'SELECT obra, data FROM leituras WHERE preso_id = ? AND estornado_em IS NULL ORDER BY data DESC, id DESC', [$id]);
$interesses = linhas($pdo, 'SELECT i.id, i.status, i.criado_em, i.respondido_em, i.contratado_em, e.nome AS empresa_nome, e.setor
    FROM interesses i JOIN empresas e ON e.id = i.empresa_id
    WHERE i.preso_id = ? ORDER BY i.id DESC', [$id]);
$escritorio = linha($pdo, 'SELECT nome, contato FROM escritorios_sociais WHERE uf = ?', [$uf]);

layout_inicio($egresso['nome_ficticio'], 'escritorio/index.php');
?>
<a class="voltar" href="<?= url('escritorio/index.php') ?>"><?= icone('arrow-left') ?>Pessoas egressas</a>
<div class="cabeca">
  <div>
    <h1><?= e($egresso['nome_ficticio']) ?></h1>
    <ul class="ficha-meta" aria-label="Resumo cadastral">
      <li><span class="fraco">Perfil anônimo</span> <strong class="num"><?= e($egresso['codigo_perfil']) ?></strong></li>
      <li><span class="fraco">Saída</span> <strong class="num"><?= data_br($egresso['saida']) ?></strong></li>
      <li><span class="fraco">Origem</span> <span><?= e($egresso['unidade_nome']) ?>,&nbsp;<?= e($egresso['uf']) ?></span></li>
    </ul>
  </div>
</div>

<div class="resumo">
  <div><span class="numero"><?= numero($egresso['horas_certificadas']) ?></span><span class="fraco">horas certificadas</span></div>
  <div><span class="numero"><?= $egresso['certificados'] ?></span><span class="fraco">certificados válidos</span></div>
  <div><span class="numero"><?= $egresso['obras_lidas'] ?></span><span class="fraco"><?= $egresso['obras_lidas'] === 1 ? 'livro lido' : 'livros lidos' ?> (+<?= $egresso['dias_leitura'] ?> dias)</span></div>
  <div><span class="numero numero--acento"><?= $egresso['dias_liquidos'] ?></span><span class="fraco">dias remidos no histórico</span></div>
</div>

<div class="prontuario">
  <div class="prontuario__principal">
    <section class="bloco" aria-labelledby="t-trilhas">
      <h2 id="t-trilhas">Formação e certificados</h2>
      <?php if (!$trilhas): ?>
        <p class="fraco">Nenhuma trilha com horas registradas no histórico.</p>
      <?php else: ?>
      <ul class="lista-limpa trilhas">
      <?php foreach ($trilhas as $t): $pct = min(100, $t['horas_validas'] / max(1, (int) $t['trilha']['carga_horaria']) * 100); ?>
        <li>
          <div class="trilhas__topo">
            <strong><?= e($t['trilha']['nome']) ?></strong>
            <span class="num fraco"><?= numero($t['horas_validas']) ?> de <?= (int) $t['trilha']['carga_horaria'] ?>h</span>
          </div>
          <div class="barra" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $pct ?>" aria-label="Progresso em <?= e($t['trilha']['nome']) ?>"><i style="width: <?= number_format($pct, 1, '.', '') ?>%"></i></div>
          <div class="trilhas__acao">
          <?php if ($t['certificado']): ?>
            <span class="selo selo--ok"><?= icone('award') ?>Certificado válido</span>
            <a class="num" href="<?= url('verificar.php?codigo=' . urlencode($t['certificado']['codigo'])) ?>"><?= e($t['certificado']['codigo']) ?></a>
            <span class="fraco">· <?= e($t['trilha']['instituicao_nome']) ?></span>
          <?php else: ?>
            <span class="fraco">Em andamento na unidade de origem · <?= e($t['trilha']['instituicao_nome']) ?></span>
          <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>

    <?php bloco_livros_lidos($leituras, $egresso['dias_leitura']); ?>

    <?php bloco_especializacoes(especializacoes_do_preso($pdo, $id)); ?>

    <?php bloco_consentimento(historico_consentimento($pdo, $egresso['codigo_perfil'])); ?>
  </div>

  <div class="prontuario__lateral">
    <section class="painel" aria-labelledby="t-interesses">
      <h2 id="t-interesses">Interesses de empresas</h2>
      <?php if (!$interesses): ?>
        <p class="fraco">Nenhuma empresa manifestou interesse neste perfil ainda.</p>
      <?php else: ?>
        <ul class="lista-limpa trilhas">
        <?php foreach ($interesses as $i): ?>
          <li>
            <div class="trilhas__topo">
              <strong><?= e($i['empresa_nome']) ?></strong>
              <span class="fraco"><?= e($i['setor']) ?></span>
            </div>
            <div class="trilhas__acao">
            <?php if ($i['status'] === 'pendente'): ?>
              <form method="post" class="acoes">
                <?= csrf_campo() ?><input type="hidden" name="acao" value="responder"><input type="hidden" name="interesse" value="<?= (int) $i['id'] ?>">
                <button class="btn btn--acento" name="resposta" value="aceito" type="submit"><?= icone('check') ?>Aceitou</button>
                <button class="btn" name="resposta" value="recusado" type="submit"><?= icone('x') ?>Recusou</button>
              </form>
            <?php elseif ($i['status'] === 'contratado'): ?>
              <span class="selo selo--ok"><?= icone('briefcase') ?>Contratada em <?= data_br($i['contratado_em']) ?></span>
            <?php elseif ($i['status'] === 'aceito'): ?>
              <span class="selo selo--ok"><?= icone('check') ?>Contato aceito em <?= data_br($i['respondido_em']) ?></span>
            <?php else: ?>
              <span class="selo"><?= icone('eye-off') ?>Contato recusado em <?= data_br($i['respondido_em']) ?></span>
            <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <p class="nota">Após o aceite, a empresa recebe o contato deste escritório: <span class="num"><?= e($escritorio['contato']) ?></span>.</p>
    </section>

    <section class="bloco" aria-labelledby="t-vitrine">
      <h2 id="t-vitrine">Vitrine anônima</h2>
      <p class="fraco">A pessoa egressa pode manter ou retirar o perfil anônimo da vitrine a qualquer momento. Nome e histórico disciplinar nunca aparecem na vitrine.</p>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="vitrine">
        <?php if ($egresso['opt_in_vitrine']): ?>
          <p><span class="selo selo--ok"><?= icone('check') ?>Autorizou o perfil anônimo</span><?= $egresso['certificados'] ? '' : ' <span class="nota">Aparece após o primeiro certificado.</span>' ?></p>
          <input type="hidden" name="sim" value="0"><button class="btn" type="submit">Retirar da vitrine</button>
        <?php else: ?>
          <input type="hidden" name="sim" value="1"><button class="btn" type="submit">Incluir na vitrine anônima</button>
        <?php endif; ?>
      </form>
    </section>
  </div>
</div>
<?php layout_fim();
