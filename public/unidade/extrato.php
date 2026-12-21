<?php
require __DIR__ . '/../bootstrap.php';
exigir('unidade');
$pdo = app_db();
$id = (int) ($_GET['id'] ?? 0);
$ex = extrato_vep($pdo, unidade_id(), $id) ?? nao_encontrado('Pessoa não encontrada nesta unidade.');
$p = $ex['preso'];
$u = $ex['unidade'];

layout_inicio('Extrato VEP · ' . $p['nome_ficticio'], 'unidade/index.php');
?>
<div class="extrato-acoes">
  <a class="voltar" href="<?= url('unidade/preso.php?id=' . $id) ?>"><?= icone('arrow-left') ?>Voltar à ficha</a>
  <button class="btn btn--acento" type="button" onclick="window.print()">Imprimir / Salvar PDF</button>
</div>

<article class="extrato">
  <p class="extrato__timbre">Doze Horas <span>Registro de remição pelo estudo · LEP, arts. 126 a 129</span></p>
  <header class="extrato__cabeca">
    <div>
      <p class="extrato__tipo">Extrato de Frequência e Remição pelo Estudo e pela Leitura · LEP, arts.&nbsp;126 a 129</p>
      <h1><?= e($p['nome_ficticio']) ?></h1>
      <p class="fraco"><?= e($u['nome']) ?> · <?= e($u['cidade']) ?>,&nbsp;<?= e($u['uf']) ?></p>
    </div>
    <dl class="extrato__meta">
      <div><dt>Código do extrato</dt><dd class="num"><?= e($ex['codigo_extrato']) ?></dd></div>
      <div><dt>Emitido em</dt><dd class="num"><?= data_br(hoje()) ?></dd></div>
      <div><dt>Natureza</dt><dd><span class="selo selo--alerta">Dados fictícios (simulação)</span></dd></div>
    </dl>
  </header>

  <section class="extrato__resumo" aria-label="Cálculo legal da remição">
    <div><span class="numero"><?= numero($p['horas_validas']) ?>h</span><span class="fraco">horas válidas (teto 4h/dia)</span></div>
    <div><span class="numero"><?= $p['dias_remidos'] ?></span><span class="fraco">dias remidos brutos (12h = 1 dia<?= $p['obras_lidas'] ? '; ' . $p['obras_lidas'] . ($p['obras_lidas'] === 1 ? ' livro' : ' livros') . ' = ' . $p['dias_leitura'] . ' dias' : '' ?>)</span></div>
    <div><span class="numero"><?= $p['dias_revogados'] ?></span><span class="fraco">revogados (LEP, art.&nbsp;127)</span></div>
    <div><span class="numero numero--acento"><?= $p['dias_liquidos'] ?></span><span class="fraco">saldo líquido a homologar</span></div>
  </section>

  <p class="nota">
    Fração residual em saldo: <strong class="num"><?= numero($ex['residuo_horas']) ?>h</strong>
    (faltam <strong class="num"><?= numero($ex['faltam_proximo_dia']) ?>h</strong> válidas para completar o próximo dia remido, conforme LEP art.&nbsp;126, §1º, I).
  </p>

  <section class="bloco" aria-labelledby="t-ex-trilhas">
    <h2 id="t-ex-trilhas">Resumo por trilha educacional</h2>
    <div class="rolagem">
      <table class="tabela">
        <thead><tr><th>Trilha</th><th>Instituição certificadora</th><th class="num">Horas válidas</th><th class="num">Carga horária</th><th>Certificado</th></tr></thead>
        <tbody>
        <?php foreach ($ex['trilhas'] as $t): if ($t['horas_validas'] <= 0 && !$t['certificado']) continue; ?>
          <tr>
            <td><?= e($t['trilha']['nome']) ?></td>
            <td class="fraco"><?= e($t['trilha']['instituicao_nome']) ?></td>
            <td class="num"><?= numero($t['horas_validas']) ?>h</td>
            <td class="num"><?= (int) $t['trilha']['carga_horaria'] ?>h</td>
            <td class="num"><?= $t['certificado'] ? e($t['certificado']['codigo']) : 'Em andamento' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if ($ex['leituras']): ?>
  <section class="bloco" aria-labelledby="t-ex-leit">
    <h2 id="t-ex-leit">Livros lidos · remição pela leitura (Res. CNJ 391/2021, art.&nbsp;5º)</h2>
    <div class="rolagem">
      <table class="tabela">
        <thead><tr><th>Validação</th><th>Livro</th><th class="num">Dias</th></tr></thead>
        <tbody>
        <?php foreach ($ex['leituras'] as $l): ?>
          <tr><td class="num"><?= data_br($l['data']) ?></td><td><?= e($l['obra']) ?></td><td class="num">4</td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="2">Total pela leitura</td><td class="num destaque"><?= $p['dias_leitura'] ?></td></tr></tfoot>
      </table>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($ex['revogacoes']): ?>
  <section class="bloco" aria-labelledby="t-ex-rev">
    <h2 id="t-ex-rev">Revogações por falta grave (LEP, art.&nbsp;127)</h2>
    <div class="rolagem">
      <table class="tabela">
        <thead><tr><th>Data da decisão</th><th>Processo</th><th class="num">Dias revogados</th></tr></thead>
        <tbody>
        <?php foreach ($ex['revogacoes'] as $r): ?>
          <tr>
            <td class="num"><?= data_br($r['data']) ?></td>
            <td class="num"><?= e($r['processo']) ?></td>
            <td class="num">&minus;<?= (int) $r['dias'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <?php endif; ?>

  <section class="bloco" aria-labelledby="t-ex-lanc">
    <h2 id="t-ex-lanc">Relação cronológica de lançamentos (<?= count($ex['lancamentos']) ?>)</h2>
    <div class="rolagem">
      <table class="tabela">
        <thead><tr><th>Data</th><th>Trilha</th><th class="num">Horas</th></tr></thead>
        <tbody>
        <?php foreach ($ex['lancamentos'] as $l): ?>
          <tr><td class="num"><?= data_br($l['data']) ?></td><td><?= e($l['trilha_nome']) ?></td><td class="num"><?= numero((float) $l['horas']) ?>h</td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="2">Total de horas válidas</td><td class="num destaque"><?= numero($p['horas_validas']) ?>h</td></tr></tfoot>
      </table>
    </div>
  </section>

  <footer class="extrato__assinaturas">
    <div><span>Coordenação Pedagógica da Unidade</span></div>
    <div><span>Direção da Unidade Prisional</span></div>
    <div><span>Homologação · Vara de Execuções Penais</span></div>
  </footer>
  <p class="certificado__nota">Documento de demonstração do protótipo Doze Horas, com o cálculo dos arts.&nbsp;126 a 129 da LEP. Todos os nomes, processos e registros são fictícios. Código de conferência de integridade: <span class="num"><?= e($ex['codigo_extrato']) ?></span>.</p>
</article>
<?php layout_fim();
