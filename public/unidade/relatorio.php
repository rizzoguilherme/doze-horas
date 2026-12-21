<?php
require __DIR__ . '/../bootstrap.php';
exigir('unidade');
$pdo = app_db();
$unidade = linha($pdo, 'SELECT * FROM unidades WHERE id = ?', [unidade_id()]);
$meses = array_column(linhas($pdo, "SELECT DISTINCT substr(l.data, 1, 7) AS mes FROM lancamentos l JOIN presos p ON p.id = l.preso_id
    WHERE p.unidade_id = ? ORDER BY mes DESC", [unidade_id()]), 'mes');
$mes = (string) ($_GET['mes'] ?? ($meses[0] ?? substr(hoje(), 0, 7)));
try {
    $r = relatorio_mensal($pdo, unidade_id(), $mes);
} catch (DomainException) {
    nao_encontrado('Mês inválido.');
}
$nomeMes = fn(string $m) => ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'][(int) substr($m, 5, 2) - 1] . ' de ' . substr($m, 0, 4);
$t = $r['totais'];

layout_inicio('Relatório mensal VEP · ' . $nomeMes($mes), 'unidade/index.php');
?>
<div class="extrato-acoes">
  <a class="voltar" href="<?= url('unidade/index.php') ?>"><?= icone('arrow-left') ?>Pessoas da unidade</a>
  <form class="filtro" method="get">
    <label class="campo"><span>Mês de referência</span>
      <select name="mes" onchange="this.form.submit()">
        <?php foreach ($meses ?: [$mes] as $m): ?>
          <option value="<?= e($m) ?>"<?= $m === $mes ? ' selected' : '' ?>><?= e(ucfirst($nomeMes($m))) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <noscript><button class="btn" type="submit">Ver</button></noscript>
  </form>
  <button class="btn btn--acento" type="button" onclick="window.print()">Imprimir / Salvar PDF</button>
</div>

<article class="extrato">
  <p class="extrato__timbre">Doze Horas <span>Registro de remição pelo estudo · LEP, arts. 126 a 129</span></p>
  <header class="extrato__cabeca">
    <div>
      <p class="extrato__tipo">Relatório mensal de remição pelo estudo e pela leitura · LEP, art.&nbsp;126 e 129</p>
      <h1><?= e(ucfirst($nomeMes($mes))) ?></h1>
      <p class="fraco"><?= e($unidade['nome']) ?> · <?= e($unidade['cidade']) ?>,&nbsp;<?= e($unidade['uf']) ?> · para a Vara de Execuções Penais e a Defensoria Pública</p>
    </div>
    <dl class="extrato__meta">
      <div><dt>Código do relatório</dt><dd class="num"><?= e($r['codigo']) ?></dd></div>
      <div><dt>Período</dt><dd class="num"><?= data_br($r['inicio']) ?> a <?= data_br($r['fim']) ?></dd></div>
      <div><dt>Natureza</dt><dd><span class="selo selo--alerta">Dados fictícios (simulação)</span></dd></div>
    </dl>
  </header>

  <section class="extrato__resumo" aria-label="Totais do mês">
    <div><span class="numero"><?= numero($t['horas_mes']) ?>h</span><span class="fraco">horas válidas no mês</span></div>
    <div><span class="numero numero--acento"><?= numero($t['dias_mes']) ?></span><span class="fraco">dias remidos no mês</span></div>
    <div><span class="numero"><?= numero($t['revogados_mes']) ?></span><span class="fraco">dias revogados no mês (art.&nbsp;127)</span></div>
    <div><span class="numero"><?= numero($t['dias_saldo']) ?></span><span class="fraco">saldo acumulado a homologar</span></div>
  </section>

  <p class="nota">O art. 129 da LEP manda a unidade enviar todo mês ao juízo a relação de quem estudou e as horas. Aqui o relatório sai pronto no primeiro dia do mês seguinte, calculado a partir dos lançamentos diários e das obras validadas, sem esperar o fechamento do semestre.</p>

  <section class="bloco" aria-labelledby="t-rel">
    <h2 id="t-rel">Relação nominal (<?= count($r['linhas']) ?> pessoas)</h2>
    <div class="rolagem">
      <table class="tabela">
        <thead><tr><th>Pessoa</th><th class="num">Horas no mês</th><th class="num">Obras no mês</th><th class="num">Dias no mês</th><th class="num">Revogados</th><th class="num">Certificados</th><th class="num">Saldo</th></tr></thead>
        <tbody>
        <?php foreach ($r['linhas'] as $l): ?>
          <tr<?= $l['horas_mes'] <= 0 && !$l['obras_mes'] ? ' class="fraco"' : '' ?>>
            <td><?= e($l['nome']) ?></td>
            <td class="num"><?= numero($l['horas_mes']) ?>h</td>
            <td class="num"><?= $l['obras_mes'] ?></td>
            <td class="num"><?= $l['dias_mes'] ?></td>
            <td class="num"><?= $l['revogados_mes'] ? '&minus;' . $l['revogados_mes'] : '0' ?></td>
            <td class="num"><?= $l['certificados_mes'] ?></td>
            <td class="num destaque"><?= $l['dias_saldo'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td>Total</td><td class="num"><?= numero($t['horas_mes']) ?>h</td><td class="num"><?= $t['obras_mes'] ?></td><td class="num"><?= $t['dias_mes'] ?></td><td class="num"><?= $t['revogados_mes'] ?></td><td></td><td class="num destaque"><?= $t['dias_saldo'] ?></td></tr></tfoot>
      </table>
    </div>
  </section>

  <footer class="extrato__assinaturas">
    <div><span>Coordenação Pedagógica da Unidade</span></div>
    <div><span>Direção da Unidade Prisional</span></div>
    <div><span>Recebido · Vara de Execuções Penais</span></div>
  </footer>
  <p class="certificado__nota">Documento de demonstração do protótipo Doze Horas. Nomes e registros são fictícios. Código de conferência de integridade: <span class="num"><?= e($r['codigo']) ?></span>.</p>
</article>
<?php layout_fim();
