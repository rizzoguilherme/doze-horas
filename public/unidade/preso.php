<?php
require __DIR__ . '/../bootstrap.php';
exigir('unidade');
$pdo = app_db();
$id = (int) ($_GET['id'] ?? 0);
$preso = preso_da_unidade($pdo, unidade_id(), $id) ?? nao_encontrado('Pessoa não encontrada nesta unidade.');
$volta = 'unidade/preso.php?id=' . $id;
if ($_SERVER['REQUEST_METHOD'] === 'GET') registrar_auditoria($pdo, 'ficha.consultar', $preso['codigo_perfil'], 'Ficha aberta pela unidade');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    try {
        $acao = (string) ($_POST['acao'] ?? '');
        exigir_permissao([
            'lancar' => 'horas.lancar', 'certificar' => 'certificado.emitir', 'revogar' => 'falta_grave.registrar',
            'leitura' => 'leitura.registrar', 'saida' => 'saida.registrar', 'vitrine' => 'vitrine.opt_in', 'estornar' => 'registro.estornar',
        ][$acao] ?? 'acao.desconhecida');
        switch ($acao) {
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
            case 'leitura':
                registrar_leitura($pdo, unidade_id(), $id, (string) $_POST['obra'], (string) $_POST['data'], hoje());
                flash('Livro registrado: +4 dias remidos.');
                break;
            case 'saida':
                registrar_saida($pdo, unidade_id(), $id, (string) $_POST['data'], hoje());
                flash('Saída registrada. Daqui em diante, o contato com empresas passa pelo Escritório Social do estado.');
                break;
            case 'estornar':
                estornar_registro($pdo, unidade_id(), $id, (string) ($_POST['registro'] ?? ''), (string) ($_POST['motivo'] ?? ''), hoje());
                flash('Registro estornado. Ele saiu do cálculo e continua no histórico.');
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

$ofertados = array_map('intval', array_column(linhas($pdo, 'SELECT o.trilha_id FROM ofertas o JOIN trilhas t ON t.id = o.trilha_id WHERE o.unidade_id = ? AND t.ativa = 1', [unidade_id()]), 'trilha_id'));
// Mostra só cursos da unidade, mais os que a pessoa já cursou (ex.: transferida de outra unidade).
$trilhas = array_values(array_filter(progresso_trilhas($pdo, $id),
    fn($t) => in_array((int) $t['trilha']['id'], $ofertados, true) || $t['horas_validas'] > 0 || $t['certificado']));
$trilhasAtivas = array_values(array_filter($trilhas, fn($t) => $t['horas_validas'] > 0 || $t['certificado']));
$trilhasDisponiveis = array_values(array_filter($trilhas, fn($t) => $t['horas_validas'] <= 0 && !$t['certificado']));
$revogacoes = linhas($pdo, 'SELECT * FROM revogacoes WHERE preso_id = ? ORDER BY data', [$id]);
$maxAgora = max_revogavel($preso['dias_remidos'], $preso['dias_revogados']);
$ultimos = linhas($pdo, 'SELECT l.data, l.horas, l.estorno_motivo, t.nome FROM lancamentos l JOIN trilhas t ON t.id = l.trilha_id WHERE l.preso_id = ? ORDER BY l.data DESC, l.id DESC LIMIT 6', [$id]);
$leituras = linhas($pdo, 'SELECT obra, data FROM leituras WHERE preso_id = ? AND estornado_em IS NULL ORDER BY data DESC, id DESC', [$id]);
// Registros que ainda podem ser corrigidos: horas de cursos sem certificado e livros, os mais recentes primeiro.
$corrigiveis = array_merge(
    array_map(fn($r) => ['ref' => 'h:' . $r['id'], 'texto' => data_br($r['data']) . ' · ' . $r['nome'] . ' · ' . numero((float) $r['horas']) . 'h'],
        linhas($pdo, 'SELECT l.id, l.data, l.horas, t.nome FROM lancamentos l JOIN trilhas t ON t.id = l.trilha_id
            WHERE l.preso_id = ? AND l.estornado_em IS NULL AND NOT EXISTS (SELECT 1 FROM certificados c WHERE c.preso_id = l.preso_id AND c.trilha_id = l.trilha_id)
            ORDER BY l.data DESC, l.id DESC LIMIT 20', [$id])),
    array_map(fn($r) => ['ref' => 'l:' . $r['id'], 'texto' => data_br($r['data']) . ' · Livro: ' . $r['obra']],
        linhas($pdo, 'SELECT id, data, obra FROM leituras WHERE preso_id = ? AND estornado_em IS NULL ORDER BY data DESC, id DESC', [$id])),
);
$ofereceLeitura = (bool) linha($pdo, "SELECT o.id FROM ofertas o JOIN trilhas t ON t.id = o.trilha_id WHERE o.unidade_id = ? AND t.tipo = 'leitura'", [unidade_id()]);
$escritorio = linha($pdo, 'SELECT es.nome, es.contato FROM escritorios_sociais es JOIN unidades u ON u.uf = es.uf WHERE u.id = ?', [unidade_id()]);
$egressa = $preso['saida'] !== null;
$residuoHoras = round(fmod((float) $preso['horas_validas'], 12.0), 1);
$faltamProximoDia = round(12.0 - $residuoHoras, 1);

layout_inicio($preso['nome_ficticio'], 'unidade/index.php');
?>
<a class="voltar" href="<?= url('unidade/index.php') ?>"><?= icone('arrow-left') ?>Pessoas da unidade</a>
<div class="cabeca">
  <div>
    <h1><?= e($preso['nome_ficticio']) ?></h1>
    <ul class="ficha-meta" aria-label="Resumo cadastral">
      <li><span class="fraco">Perfil na vitrine</span> <strong class="num"><?= e($preso['codigo_perfil']) ?></strong></li>
      <li><span class="fraco">Saldo residual</span> <strong class="num"><?= numero($residuoHoras) ?>h</strong> <span class="fraco">(faltam <span class="num"><?= numero($faltamProximoDia) ?>h</span> para +1 dia)</span></li>
      <li><?= $preso['opt_in_vitrine'] ? '<span class="selo selo--ok">' . icone('check') . 'Vitrine autorizada</span>' : '<span class="selo">Fora da vitrine</span>' ?></li>
    </ul>
  </div>
  <a class="btn" href="<?= url('unidade/extrato.php?id=' . $id) ?>"><?= icone('scroll-text') ?>Emitir extrato para VEP</a>
</div>

<?php if ($egressa): ?>
<p class="aviso"><?= icone('log-out') ?><span>Egressa desde <strong class="num"><?= data_br($preso['saida']) ?></strong>. O histórico fica guardado e os certificados continuam válidos.<?= $escritorio ? ' Empresas interessadas agora falam com o ' . e($escritorio['nome']) . '.' : '' ?></span></p>
<?php endif; ?>

<div class="resumo">
  <div><span class="numero"><?= numero($preso['horas_validas']) ?></span><span class="fraco">horas válidas</span></div>
  <div><span class="numero"><?= $preso['obras_lidas'] ?></span><span class="fraco"><?= $preso['obras_lidas'] === 1 ? 'livro lido' : 'livros lidos' ?> (+<?= $preso['dias_leitura'] ?> dias)</span></div>
  <div><span class="numero"><?= $preso['dias_remidos'] ?></span><span class="fraco">dias remidos</span></div>
  <div><span class="numero"><?= $preso['dias_revogados'] ?></span><span class="fraco">revogados por falta grave</span></div>
  <div><span class="numero numero--acento"><?= $preso['dias_liquidos'] ?></span><span class="fraco">dias de pena remidos no saldo</span></div>
</div>

<div class="prontuario">
  <div class="prontuario__principal">
    <section class="bloco" aria-labelledby="t-trilhas">
      <div class="bloco__topo">
        <h2 id="t-trilhas">Trilhas de estudo</h2>
        <?php if ($trilhasAtivas): ?>
          <span class="num fraco"><?= count($trilhasAtivas) ?> <?= count($trilhasAtivas) === 1 ? 'curso iniciado' : 'cursos iniciados' ?></span>
        <?php endif; ?>
      </div>
      <?php if (!$trilhasAtivas): ?>
        <p class="fraco">Nenhum curso iniciado ainda. Lance as primeiras horas no painel ao lado.</p>
      <?php else: ?>
      <ul class="lista-limpa trilhas">
      <?php foreach ($trilhasAtivas as $t): $pct = min(100, $t['horas_validas'] / $t['trilha']['carga_horaria'] * 100); ?>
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
          <?php else:
            $faltam = round((float) $t['trilha']['carga_horaria'] - (float) $t['horas_validas'], 1);
          ?>
            <?php if ($faltam > 0 && $faltam <= 12): ?>
              <span class="trilhas__dica">Faltam <?= numero($faltam) ?>h (<?= (int) ceil($faltam / 4) ?> dia<?= $faltam > 4 ? 's' : '' ?> de estudo) para concluir e liberar o certificado</span>
            <?php else: ?>
              <span class="fraco">Certifica: <?= e($t['trilha']['instituicao_nome']) ?></span>
            <?php endif; ?>
          <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
      <?php endif; ?>

      <?php if ($trilhasDisponiveis): ?>
      <details class="trilhas-disponiveis">
        <summary>Outros cursos oferecidos na unidade (<?= count($trilhasDisponiveis) ?>)</summary>
        <ul class="lista-limpa trilhas-disponiveis__lista">
        <?php foreach ($trilhasDisponiveis as $t): ?>
          <li>
            <span><?= e($t['trilha']['nome']) ?></span>
            <span class="num fraco"><?= (int) $t['trilha']['carga_horaria'] ?>h · <?= e($t['trilha']['instituicao_nome']) ?></span>
          </li>
        <?php endforeach; ?>
        </ul>
      </details>
      <?php endif; ?>
    </section>

    <?php bloco_livros_lidos($leituras, $preso['dias_leitura']); ?>

    <?php bloco_especializacoes(especializacoes_do_preso($pdo, $id)); ?>

    <?php bloco_consentimento(historico_consentimento($pdo, $preso['codigo_perfil'])); ?>

    <?php if ($ultimos): ?>
    <section class="bloco" aria-labelledby="t-ultimos">
      <h2 id="t-ultimos">Últimos lançamentos</h2>
      <div class="rolagem">
        <table class="tabela">
          <thead><tr><th>Data</th><th>Trilha</th><th class="num">Horas</th></tr></thead>
          <tbody>
          <?php foreach ($ultimos as $l): ?>
            <tr<?= $l['estorno_motivo'] !== null ? ' class="fraco"' : '' ?>><td class="mono"><?= data_br($l['data']) ?></td><td><?= e($l['nome']) ?><?= $l['estorno_motivo'] !== null ? ' <span class="selo">Estornado: ' . e($l['estorno_motivo']) . '</span>' : '' ?></td><td class="num"><?= $l['estorno_motivo'] !== null ? '<s>' . numero((float) $l['horas']) . 'h</s>' : numero((float) $l['horas']) . 'h' ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($corrigiveis): ?>
    <section class="painel" aria-labelledby="t-corrigir">
      <h2 id="t-corrigir">Corrigir um registro</h2>
      <p class="fraco">Lançou errado? O estorno tira o registro do cálculo da remição, mas ele continua no histórico e na auditoria, com o motivo. Horas de curso já certificado não podem ser estornadas.</p>
      <form class="form" method="post">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="estornar">
        <div class="form form--linha">
          <label class="campo"><span>Registro</span><select name="registro" required>
            <?php foreach ($corrigiveis as $r): ?><option value="<?= e($r['ref']) ?>"><?= e($r['texto']) ?></option><?php endforeach; ?>
          </select></label>
          <label class="campo"><span>Motivo</span><input name="motivo" required minlength="5" placeholder="Lançado na pessoa errada"></label>
        </div>
        <div><button class="btn" type="submit">Estornar registro</button></div>
      </form>
    </section>
    <?php endif; ?>
  </div>

  <div class="prontuario__lateral">
    <?php if (!$egressa): ?>
    <section class="painel" aria-labelledby="t-lancar">
      <h2 id="t-lancar">Lançar horas de estudo</h2>
      <form class="form" method="post">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="lancar">
        <label class="campo"><span>Trilha</span>
          <select name="trilha" required>
            <?php foreach ($trilhas as $t): if (!in_array((int) $t['trilha']['id'], $ofertados, true) || $t['certificado']) continue; ?><option value="<?= (int) $t['trilha']['id'] ?>"><?= e($t['trilha']['nome']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <div class="form form--linha">
          <label class="campo"><span>Data</span><input type="date" name="data" required max="<?= hoje() ?>" value="<?= hoje() ?>"></label>
          <label class="campo"><span>Horas</span><input type="number" name="horas" required min="0.5" max="4" step="0.5" value="4"></label>
        </div>
        <p class="nota">Máximo de 4 horas por dia, somando todas as trilhas.</p>
        <div><button class="btn btn--acento" type="submit">Lançar horas</button></div>
      </form>
    </section>
    <?php endif; ?>

    <?php if ($ofereceLeitura && !$egressa): ?>
    <section class="painel" aria-labelledby="t-leitura">
      <h2 id="t-leitura">Registrar livro lido</h2>
      <p class="nota">Cada livro lido, com relatório validado pela comissão, remite 4 dias. Limite de 12 livros em 12 meses (Res. CNJ 391/2021, art.&nbsp;5º).</p>
      <form class="form" method="post">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="leitura">
        <label class="campo"><span>Título do livro</span><input name="obra" required maxlength="120" placeholder="Vidas secas"></label>
        <label class="campo"><span>Data da validação</span><input type="date" name="data" required max="<?= hoje() ?>" value="<?= hoje() ?>"></label>
        <div><button class="btn" type="submit"><?= icone('book-open') ?>Registrar livro validado</button></div>
      </form>
    </section>
    <?php endif; ?>

    <section class="bloco" aria-labelledby="t-vitrine">
      <h2 id="t-vitrine">Vitrine anônima</h2>
      <p class="fraco">Com a autorização da pessoa, o perfil aparece para empresas apenas com habilidades e horas certificadas. Nome, pena e falta grave nunca aparecem.</p>
      <form method="post"><?= csrf_campo() ?><input type="hidden" name="acao" value="vitrine">
        <?php if ($preso['opt_in_vitrine']): ?>
          <p><span class="selo selo--ok"><?= icone('check') ?>Autorizou o perfil anônimo</span><?= $preso['certificados'] ? '' : ' <span class="nota">Aparece após o primeiro certificado.</span>' ?></p>
          <input type="hidden" name="sim" value="0"><button class="btn" type="submit">Retirar da vitrine</button>
        <?php else: ?>
          <input type="hidden" name="sim" value="1"><button class="btn" type="submit">Registrar autorização da pessoa</button>
        <?php endif; ?>
      </form>
    </section>

    <details class="excecao"<?= $revogacoes ? ' open' : '' ?>>
      <summary>Falta grave<?= $revogacoes ? ' (' . count($revogacoes) . ')' : '' ?></summary>
      <div class="excecao__corpo">
        <p class="fraco">Por decisão judicial, até 1/3 do tempo remido pode ser revogado (LEP, art.&nbsp;127). Este registro nunca aparece para empresas.</p>
        <?php if ($revogacoes): ?>
          <ul class="lista-limpa trilhas">
          <?php foreach ($revogacoes as $r): ?>
            <li>
              <div class="trilhas__topo"><span class="num"><?= data_br($r['data']) ?></span><span class="selo selo--alerta num">&minus;<?= (int) $r['dias'] ?> dia(s)</span></div>
              <p class="nota num">Processo <?= e($r['processo']) ?></p>
            </li>
          <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if ($maxAgora > 0): ?>
          <form class="form" method="post" data-confirmar="Confirmar o registro de revogação por falta grave (LEP, art. 127)? Esta ação altera o saldo de dias remidos.">
            <?= csrf_campo() ?><input type="hidden" name="acao" value="revogar">
            <label class="campo"><span>Processo (fictício)</span><input name="processo" required placeholder="0000000-00.2026.8.00.0000"></label>
            <div class="form form--linha">
              <label class="campo"><span>Data da decisão</span><input type="date" name="data" required max="<?= hoje() ?>" value="<?= hoje() ?>"></label>
              <label class="campo"><span>Dias revogados</span><input type="number" name="dias" required min="1" max="<?= $maxAgora ?>" step="1" value="1"></label>
            </div>
            <p class="nota">Máximo revogável agora: <?= $maxAgora ?> dia(s).</p>
            <div><button class="btn btn--alerta" type="submit">Registrar revogação</button></div>
          </form>
        <?php else: ?>
          <p class="nota">Nenhum dia disponível para revogação no momento (limite de 1/3 já atingido ou sem saldo remido).</p>
        <?php endif; ?>
      </div>
    </details>

    <?php if (!$egressa): ?>
    <details class="excecao excecao--neutro">
      <summary>Registrar saída</summary>
      <div class="excecao__corpo">
        <p class="fraco">Quando a pessoa sai da unidade, o estudo para de ser lançado aqui e o contato com empresas passa ao <?= $escritorio ? e($escritorio['nome']) : 'Escritório Social do estado' ?>, que acompanha egressos. Certificados e perfil anônimo continuam valendo.</p>
        <form class="form" method="post" data-confirmar="Registrar a saída desta pessoa? Depois disso a unidade não lança mais estudo para ela.">
          <?= csrf_campo() ?><input type="hidden" name="acao" value="saida">
          <label class="campo"><span>Data da saída</span><input type="date" name="data" required max="<?= hoje() ?>" value="<?= hoje() ?>"></label>
          <div><button class="btn" type="submit">Registrar saída</button></div>
        </form>
      </div>
    </details>
    <?php endif; ?>
  </div>
</div>
<?php layout_fim();
