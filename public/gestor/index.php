<?php
require __DIR__ . '/../bootstrap.php';
exigir('gestor');
$pdo = app_db();
$uf = gestor_uf() ?? nao_encontrado('Acesso de gestor sem estado vinculado.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    try {
        $acao = (string) ($_POST['acao'] ?? '');
        exigir_permissao([
            'especializacao' => 'especializacao.criar', 'trilha' => 'curso.criar', 'oferta' => 'oferta.criar',
            'ativar' => 'curso.desativar', 'encerrar' => 'oferta.encerrar',
        ][$acao] ?? 'acao.desconhecida');
        if ($acao === 'ativar') {
            $ativa = ($_POST['ativa'] ?? '') === '1';
            definir_trilha_ativa($pdo, (int) $_POST['trilha_id'], $ativa, $uf);
            flash($ativa ? 'Curso reativado.' : 'Curso desativado. Ele saiu do catálogo e não recebe novos lançamentos; os certificados continuam válidos.');
        } elseif ($acao === 'encerrar') {
            encerrar_oferta($pdo, (int) $_POST['oferta_id'], $uf);
            flash('Oferta encerrada. As horas já lançadas e os certificados continuam valendo.');
        } elseif ($acao === 'especializacao') {
            criar_especializacao($pdo, (string) $_POST['nome'], (string) $_POST['area'], (string) $_POST['descricao'], (array) ($_POST['trilhas'] ?? []));
            flash('Especialização criada. Ela já aparece no catálogo público.');
        } elseif ($acao === 'trilha') {
            criar_trilha($pdo, (string) $_POST['nome'], (string) $_POST['habilidade'], (int) $_POST['carga'], (string) $_POST['responsavel'], (string) $_POST['conteudo'], (int) $_POST['instituicao_id']);
            flash('Curso cadastrado. Agora ofereça-o em uma unidade.');
        } else {
            criar_oferta($pdo, (int) $_POST['unidade_id'], (int) $_POST['trilha_id'], (string) $_POST['modalidade'], (string) $_POST['dias'], (string) $_POST['horario'], (string) $_POST['local'], (int) $_POST['vagas'], (string) $_POST['como_funciona'], $uf);
            flash('Curso ofertado na unidade.');
        }
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
    }
    redirecionar('gestor/index.php');
}

$instituicoes = linhas($pdo, 'SELECT id, nome FROM instituicoes ORDER BY nome');
$trilhas = linhas($pdo, 'SELECT id, nome, carga_horaria FROM trilhas WHERE ativa = 1 ORDER BY nome');
$catalogo = linhas($pdo, 'SELECT t.id, t.nome, t.carga_horaria, t.tipo, t.ativa,
    (SELECT COUNT(*) FROM ofertas o WHERE o.trilha_id = t.id) AS ofertas,
    (SELECT COUNT(*) FROM certificados c WHERE c.trilha_id = t.id) AS certificados
    FROM trilhas t ORDER BY t.ativa DESC, t.nome');
$unidades = linhas($pdo, 'SELECT id, nome, uf FROM unidades WHERE uf = ? ORDER BY nome', [$uf]);
$ofertas = cursos_oferecidos($pdo, $uf);

layout_inicio('Cursos do estado', 'gestor/index.php');
?>
<div class="cabeca">
  <div>
    <h1>Cursos do estado (<?= e($uf) ?>)</h1>
    <p>A secretaria estadual cuida do catálogo: só oferta e encerra cursos nas unidades de <?= e($uf) ?>. Cadastre o curso uma vez e depois diga em quais unidades ele acontece, com modalidade, dias, horário e vagas. O catálogo público em <a href="<?= url('cursos.php') ?>">Cursos</a> atualiza na hora.</p>
  </div>
</div>

<div class="prontuario">
  <section class="painel" aria-labelledby="t-oferta">
    <h2 id="t-oferta">Ofertar curso numa unidade</h2>
    <form class="form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="acao" value="oferta">
      <div class="form">
        <label class="campo"><span>Unidade</span><select name="unidade_id" required>
          <?php foreach ($unidades as $u): ?><option value="<?= $u['id'] ?>"><?= e($u['nome']) ?> (<?= e($u['uf']) ?>)</option><?php endforeach; ?>
        </select></label>
        <label class="campo"><span>Curso</span><select name="trilha_id" required>
          <?php foreach ($trilhas as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['nome']) ?> · <?= $t['carga_horaria'] ? (int) $t['carga_horaria'] . 'h' : 'por obra' ?></option><?php endforeach; ?>
        </select></label>
        <label class="campo"><span>Modalidade</span><select name="modalidade">
          <?php foreach (MODALIDADES as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?>
        </select></label>
      </div>
      <div class="form form--linha">
        <label class="campo"><span>Dias</span><input name="dias" required placeholder="Seg, Qua e Sex"></label>
        <label class="campo"><span>Horário</span><input name="horario" required placeholder="08:00 às 12:00"></label>
        <label class="campo"><span>Local</span><input name="local" required placeholder="Oficina do bloco B"></label>
        <label class="campo"><span>Vagas</span><input name="vagas" type="number" min="1" value="15" required></label>
      </div>
      <label class="campo"><span>Como a aula acontece</span><input name="como_funciona" required placeholder="Aula prática em bancada; o educador registra a frequência no fim do turno."></label>
      <div><button class="btn btn--acento" type="submit">Ofertar na unidade</button></div>
    </form>
  </section>

  <section class="painel" aria-labelledby="t-trilha">
    <h2 id="t-trilha">Novo curso</h2>
    <form class="form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="acao" value="trilha">
      <label class="campo"><span>Nome</span><input name="nome" required placeholder="Manutenção de bicicletas"></label>
      <div class="form form--linha">
        <label class="campo"><span>Habilidade (aparece na vitrine)</span><input name="habilidade" required placeholder="Mecânica"></label>
        <label class="campo"><span>Carga horária</span><input name="carga" type="number" min="12" step="12" value="60" required></label>
      </div>
      <label class="campo"><span>Quem ensina</span><input name="responsavel" required placeholder="Educador(a) Fictício(a)"></label>
      <label class="campo"><span>Conteúdo</span><input name="conteudo" required placeholder="Freios, câmbio, rodas e atendimento."></label>
      <label class="campo"><span>Instituição certificadora</span><select name="instituicao_id">
        <?php foreach ($instituicoes as $i): ?><option value="<?= $i['id'] ?>"><?= e($i['nome']) ?></option><?php endforeach; ?>
      </select></label>
      <div><button class="btn" type="submit">Cadastrar curso</button></div>
    </form>
  </section>
</div>

<section class="painel bloco--espaco" aria-labelledby="t-especializacao">
  <h2 id="t-especializacao">Nova especialização</h2>
  <p class="fraco">Junte de 2 a 4 cursos da mesma área, na ordem recomendada. Quem tiver o certificado de todos vira especialista.</p>
  <form class="form" method="post">
    <?= csrf_campo() ?><input type="hidden" name="acao" value="especializacao">
    <div class="form form--linha">
      <label class="campo"><span>Nome</span><input name="nome" required placeholder="Mecânico de bicicletas"></label>
      <label class="campo"><span>Área</span><input name="area" required placeholder="Mecânica"></label>
    </div>
    <label class="campo"><span>Para que prepara</span><input name="descricao" placeholder="Oficinas de bairro e entregas por aplicativo."></label>
    <div class="form form--linha">
      <?php for ($n = 1; $n <= 4; $n++): ?>
      <label class="campo"><span><?= $n ?>º curso<?= $n > 2 ? ' (opcional)' : '' ?></span><select name="trilhas[]"<?= $n <= 2 ? ' required' : '' ?>>
        <option value="">—</option>
        <?php foreach ($trilhas as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['nome']) ?> · <?= $t['carga_horaria'] ? (int) $t['carga_horaria'] . 'h' : 'por obra' ?></option><?php endforeach; ?>
      </select></label>
      <?php endfor; ?>
    </div>
    <div><button class="btn" type="submit">Criar especialização</button></div>
  </form>
</section>

<section class="bloco bloco--espaco" aria-labelledby="t-ofertas">
  <h2 id="t-ofertas">Cursos em andamento nas unidades (<?= count($ofertas) ?>)</h2>
  <div class="rolagem">
    <table class="tabela">
      <thead><tr><th>Unidade</th><th>Curso</th><th>Modalidade</th><th>Agenda</th><th class="num">Estudando / vagas</th><th><span class="sr-only">Ação</span></th></tr></thead>
      <tbody>
      <?php foreach ($ofertas as $o): ?>
        <tr>
          <td><?= e($o['unidade_nome']) ?> <span class="fraco">(<?= e($o['uf']) ?>)</span></td>
          <td><?= e($o['trilha_nome']) ?></td>
          <td><span class="modalidade modalidade--<?= e($o['modalidade']) ?>"><?= e(MODALIDADES[$o['modalidade']]) ?></span></td>
          <td class="fraco"><?= e($o['dias']) ?> · <?= e($o['horario']) ?></td>
          <td class="num"><?= $o['estudantes'] ?>/<?= (int) $o['vagas'] ?></td>
          <td><form method="post" onsubmit="return confirm('Encerrar esta oferta? A unidade deixa de lançar horas neste curso.')"><?= csrf_campo() ?><input type="hidden" name="acao" value="encerrar"><input type="hidden" name="oferta_id" value="<?= (int) $o['id'] ?>"><button class="btn btn--pequeno" type="submit">Encerrar</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="bloco bloco--espaco" aria-labelledby="t-catalogo">
  <h2 id="t-catalogo">Cursos cadastrados (<?= count($catalogo) ?>)</h2>
  <p class="fraco">Curso que deixou de existir é desativado, não apagado: sai do catálogo e das novas ofertas, mas as horas lançadas e os certificados emitidos continuam valendo e verificáveis.</p>
  <div class="rolagem">
    <table class="tabela">
      <thead><tr><th>Curso</th><th class="num">Carga</th><th class="num">Unidades</th><th class="num">Certificados</th><th>Situação</th><th><span class="sr-only">Ação</span></th></tr></thead>
      <tbody>
      <?php foreach ($catalogo as $t): $ativa = (bool) $t['ativa']; ?>
        <tr<?= $ativa ? '' : ' class="fraco"' ?>>
          <td><?= e($t['nome']) ?></td>
          <td class="num"><?= $t['tipo'] === 'leitura' ? 'por obra' : (int) $t['carga_horaria'] . 'h' ?></td>
          <td class="num"><?= (int) $t['ofertas'] ?></td>
          <td class="num"><?= (int) $t['certificados'] ?></td>
          <td><?= $ativa ? '<span class="selo selo--ok">Ativo</span>' : '<span class="selo">Desativado</span>' ?></td>
          <td><form method="post"<?= $ativa ? ' onsubmit="return confirm(\'Desativar este curso? Ele sai do catálogo e não recebe novos lançamentos.\')"' : '' ?>><?= csrf_campo() ?><input type="hidden" name="acao" value="ativar"><input type="hidden" name="trilha_id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="ativa" value="<?= $ativa ? '0' : '1' ?>"><button class="btn btn--pequeno" type="submit"><?= $ativa ? 'Desativar' : 'Reativar' ?></button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php layout_fim();
