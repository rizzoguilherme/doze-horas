<?php
require __DIR__ . '/bootstrap.php';
$pdo = app_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    try {
        if (($_POST['acao'] ?? 'login') === 'demo') {
            entrar_como((int) ($_POST['usuario'] ?? 0), $pdo);
        } else {
            autenticar((string) ($_POST['email'] ?? ''), (string) ($_POST['senha'] ?? ''), $pdo);
        }
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
        redirecionar('entrar.php');
    }
    redirecionar(destino_inicial(papel()));
}

$usuarios = listar_usuarios_iam($pdo);
$porPapel = ['unidade' => [], 'escritorio' => [], 'gestor' => [], 'empresa' => [], 'dev' => []];
foreach ($usuarios as $u) {
    $porPapel[$u['papel']][] = $u;
}
$egressosPorUf = [];
foreach (linhas($pdo, 'SELECT u.uf, COUNT(*) AS n FROM presos p JOIN unidades u ON u.id = p.unidade_id WHERE p.saida IS NOT NULL GROUP BY u.uf') as $row) {
    $egressosPorUf[$row['uf']] = (int) $row['n'];
}

layout_inicio('Entrar');
?>
<div class="cabeca">
  <div>
    <h1>Entrar no Doze Horas</h1>
    <p>Cada conta tem um papel. Ao entrar, ela abre o painel da unidade prisional, o Escritório Social do estado, a vitrine das empresas ou o painel dos desenvolvedores.</p>
  </div>
</div>

<div class="entrar-layout">
  <section class="painel" aria-labelledby="t-login">
    <h2 id="t-login">Acesso com e-mail e senha</h2>
    <form class="form" method="post">
      <?= csrf_campo() ?><input type="hidden" name="acao" value="login">
      <label class="campo"><span>E-mail</span><input type="email" name="email" required autocomplete="username" placeholder="alfa@dozehoras.demo"></label>
      <label class="campo"><span>Senha</span><input type="password" name="senha" required autocomplete="current-password" placeholder="demo123"></label>
      <p class="nota">Senha padrão das contas fictícias de demonstração: <span class="num">demo123</span>.</p>
      <div><button class="btn btn--acento" type="submit">Entrar</button></div>
    </form>

    <div class="roteiro" aria-labelledby="t-roteiro">
      <h3 id="t-roteiro">Roteiro de teste em 60 segundos</h3>
      <ol>
        <li>Entre na <strong>Unidade Alfa (RJ)</strong> e abra <strong>Dorival Ancião Prates</strong> (faltam só 4h em Programação).</li>
        <li>Lance <strong>4h</strong> hoje, clique em <strong>Emitir certificado</strong> e confira o QR Code ou o <strong>Extrato para VEP</strong>.</li>
        <li>Entre na <strong>Construtora Aurora</strong> e veja a nova habilidade na vitrine anônima (<span class="num">P-DFUV</span>).</li>
      </ol>
    </div>
  </section>

  <section class="acessos-demo" aria-labelledby="t-demo">
    <div>
      <h2 id="t-demo">Acesso rápido de demonstração</h2>
      <p class="nota">Para avaliar o protótipo em um clique, escolha qualquer conta fictícia abaixo.</p>
    </div>

    <div class="acessos-grupo">
      <h3>Unidades prisionais (cadastrar pessoas, lançar horas, certificar)</h3>
      <ul class="acessos-lista">
      <?php foreach ($porPapel['unidade'] as $u): ?>
        <li>
          <div class="acesso-row">
            <div class="acesso-row__info">
              <strong><?= e($u['unidade_nome']) ?> (<?= e($u['unidade_uf']) ?>)</strong>
              <span class="num"><?= e($u['email']) ?></span>
            </div>
            <form method="post">
              <?= csrf_campo() ?><input type="hidden" name="acao" value="demo"><input type="hidden" name="usuario" value="<?= (int) $u['id'] ?>">
              <button class="btn btn--quieto" type="submit">Entrar</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>

    <div class="acessos-grupo">
      <h3>Escritórios Sociais (acompanhamento de pessoas egressas por estado)</h3>
      <ul class="acessos-lista">
      <?php foreach ($porPapel['escritorio'] as $u):
        $qtd = $egressosPorUf[$u['escritorio_uf']] ?? 0;
      ?>
        <li>
          <div class="acesso-row">
            <div class="acesso-row__info">
              <strong><?= e($u['escritorio_nome']) ?> (<?= e($u['escritorio_uf']) ?>)<?= $qtd ? ' · ' . $qtd . ($qtd === 1 ? ' egressa' : ' egressas') : '' ?></strong>
              <span class="num"><?= e($u['email']) ?></span>
            </div>
            <form method="post">
              <?= csrf_campo() ?><input type="hidden" name="acao" value="demo"><input type="hidden" name="usuario" value="<?= (int) $u['id'] ?>">
              <button class="btn btn--quieto" type="submit">Entrar</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>

    <div class="acessos-grupo">
      <h3>Gestores estaduais (catálogo de cursos e ofertas nas unidades do estado)</h3>
      <ul class="acessos-lista">
      <?php foreach ($porPapel['gestor'] as $u): ?>
        <li>
          <div class="acesso-row">
            <div class="acesso-row__info">
              <strong><?= e($u['nome']) ?></strong>
              <span class="num"><?= e($u['email']) ?></span>
            </div>
            <form method="post">
              <?= csrf_campo() ?><input type="hidden" name="acao" value="demo"><input type="hidden" name="usuario" value="<?= (int) $u['id'] ?>">
              <button class="btn btn--quieto" type="submit">Entrar</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>

    <div class="acessos-grupo">
      <h3>Empresas parceiras (vitrine anônima e manifestação de interesse)</h3>
      <ul class="acessos-lista">
      <?php foreach ($porPapel['empresa'] as $u): ?>
        <li>
          <div class="acesso-row">
            <div class="acesso-row__info">
              <strong><?= e($u['empresa_nome']) ?> · <?= e($u['empresa_setor']) ?></strong>
              <span class="num"><?= e($u['email']) ?></span>
            </div>
            <form method="post">
              <?= csrf_campo() ?><input type="hidden" name="acao" value="demo"><input type="hidden" name="usuario" value="<?= (int) $u['id'] ?>">
              <button class="btn btn--quieto" type="submit">Entrar</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>

    <div class="acessos-grupo">
      <h3>Desenvolvedores &amp; IAM (gerenciar papéis, acessos e ambiente)</h3>
      <ul class="acessos-lista">
      <?php foreach ($porPapel['dev'] as $u): ?>
        <li>
          <div class="acesso-row">
            <div class="acesso-row__info">
              <strong><?= e($u['nome']) ?></strong>
              <span class="num"><?= e($u['email']) ?></span>
            </div>
            <form method="post">
              <?= csrf_campo() ?><input type="hidden" name="acao" value="demo"><input type="hidden" name="usuario" value="<?= (int) $u['id'] ?>">
              <button class="btn" type="submit">Abrir painel Dev</button>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>
  </section>
</div>
<?php layout_fim();
