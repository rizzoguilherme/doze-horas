<?php
require __DIR__ . '/../bootstrap.php';
exigir('dev');
$pdo = app_db();

function parse_escopo_iam(string $escopo): array
{
    $partes = explode(':', $escopo, 2);
    $papel = $partes[0] ?? '';
    $valor = $partes[1] ?? '';
    $id = (int) $valor > 0 ? (int) $valor : null;
    return match ($papel) {
        'unidade' => ['unidade', $id, null, null],
        'empresa' => ['empresa', null, $id, null],
        'escritorio' => ['escritorio', null, null, strtoupper(trim($valor)) ?: null],
        'gestor' => ['gestor', null, null, strtoupper(trim($valor)) ?: null],
        'dev' => ['dev', null, null, null],
        default => ['', null, null, null],
    };
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_ok();
    try {
        $acao = (string) ($_POST['acao'] ?? '');
        [$papelAlvo, $uId, $eId, $esUf] = parse_escopo_iam((string) ($_POST['escopo'] ?? ''));
        exigir_permissao(['criar_usuario' => 'iam.criar', 'alterar_papel' => 'iam.alterar_papel'][$acao] ?? 'acao.desconhecida');
        if ($acao === 'criar_usuario') {
            criar_usuario_iam($pdo, (string) ($_POST['nome'] ?? ''), (string) ($_POST['email'] ?? ''), (string) ($_POST['senha'] ?? ''), $papelAlvo, $uId, $eId, $esUf);
            flash('Usuário criado no IAM.');
        } elseif ($acao === 'alterar_papel') {
            $alvoId = (int) ($_POST['usuario_id'] ?? 0);
            if ($alvoId === usuario_id() && $papelAlvo !== 'dev') {
                throw new DomainException('Você não pode remover o próprio papel Dev enquanto estiver logado nesta sessão.');
            }
            atualizar_papel_usuario($pdo, $alvoId, $papelAlvo, $uId, $eId, $esUf);
            flash('Papel e vínculo IAM atualizados.');
        }
    } catch (DomainException $e) {
        flash($e->getMessage(), 'erro');
    }
    redirecionar('dev/index.php');
}

$usuarios = listar_usuarios_iam($pdo);
$unidades = linhas($pdo, 'SELECT id, nome, uf FROM unidades ORDER BY id');
$escritorios = linhas($pdo, 'SELECT uf, nome FROM escritorios_sociais ORDER BY uf');
$empresas = linhas($pdo, 'SELECT id, nome, setor FROM empresas ORDER BY nome');
$matriz = permissoes_iam();
$eventos = listar_auditoria($pdo, 20);

$contagens = [
    'usuarios' => count($usuarios),
    'presos' => (int) $pdo->query('SELECT COUNT(*) FROM presos')->fetchColumn(),
    'lancamentos' => (int) $pdo->query('SELECT COUNT(*) FROM lancamentos')->fetchColumn(),
    'certificados' => (int) $pdo->query('SELECT COUNT(*) FROM certificados')->fetchColumn(),
    'auditoria' => (int) $pdo->query('SELECT COUNT(*) FROM auditoria')->fetchColumn(),
];

function opcoes_escopo_iam(array $unidades, array $escritorios, array $empresas, string $atual = ''): string
{
    $html = '<optgroup label="Desenvolvedor &amp; IAM">';
    $html .= '<option value="dev:0"' . ($atual === 'dev:0' ? ' selected' : '') . '>Dev / Admin IAM</option>';
    $html .= '</optgroup><optgroup label="Unidade prisional">';
    foreach ($unidades as $u) {
        $v = 'unidade:' . (int) $u['id'];
        $html .= '<option value="' . $v . '"' . ($atual === $v ? ' selected' : '') . '>' . e($u['nome'] . ' (' . $u['uf'] . ')') . '</option>';
    }
    $html .= '</optgroup><optgroup label="Escritório Social">';
    foreach ($escritorios as $es) {
        $v = 'escritorio:' . $es['uf'];
        $html .= '<option value="' . $v . '"' . ($atual === $v ? ' selected' : '') . '>' . e($es['nome'] . ' (' . $es['uf'] . ')') . '</option>';
    }
    $html .= '</optgroup><optgroup label="Gestor estadual">';
    foreach (array_unique(array_column($unidades, 'uf')) as $uf) {
        $v = 'gestor:' . $uf;
        $html .= '<option value="' . $v . '"' . ($atual === $v ? ' selected' : '') . '>' . e('Gestor estadual (' . $uf . ')') . '</option>';
    }
    $html .= '</optgroup><optgroup label="Empresa parceira">';
    foreach ($empresas as $e) {
        $v = 'empresa:' . (int) $e['id'];
        $html .= '<option value="' . $v . '"' . ($atual === $v ? ' selected' : '') . '>' . e($e['nome']) . '</option>';
    }
    return $html . '</optgroup>';
}

layout_inicio('Acesso Dev & IAM', 'dev/index.php');
?>
<div class="cabeca">
  <div>
    <h1>Acesso Dev &amp; IAM</h1>
    <p>Crie contas, defina o papel de cada uma (unidade prisional, Escritório Social, empresa parceira ou desenvolvedor) e confira o ambiente.</p>
  </div>
</div>

<div class="resumo">
  <div><span class="numero numero--acento"><?= $contagens['usuarios'] ?></span><span class="fraco">usuários no IAM</span></div>
  <div><span class="numero"><?= $contagens['presos'] ?></span><span class="fraco">pessoas cadastradas</span></div>
  <div><span class="numero"><?= $contagens['lancamentos'] ?></span><span class="fraco">lançamentos de horas</span></div>
  <div><span class="numero"><?= $contagens['certificados'] ?></span><span class="fraco">certificados emitidos</span></div>
  <div><span class="numero"><?= $contagens['auditoria'] ?></span><span class="fraco">eventos auditados</span></div>
</div>

<div class="prontuario">
  <div class="prontuario__principal">
    <section class="bloco" aria-labelledby="t-usuarios">
      <h2 id="t-usuarios">Usuários e papéis (IAM)</h2>
      <div class="rolagem">
        <table class="tabela">
          <thead><tr><th>Usuário e papel</th><th>Alterar papel e vínculo</th></tr></thead>
          <tbody>
          <?php foreach ($usuarios as $u):
            $escopoAtual = match ($u['papel']) {
                'unidade' => 'unidade:' . (int) $u['unidade_id'],
                'escritorio' => 'escritorio:' . $u['escritorio_uf'],
                'gestor' => 'gestor:' . $u['gestor_uf'],
                'empresa' => 'empresa:' . (int) $u['empresa_id'],
                default => 'dev:0',
            };
          ?>
            <tr>
              <td>
                <div class="iam-user">
                  <strong><?= e($u['nome']) ?></strong>
                  <span class="selo selo--papel<?= $u['papel'] === 'dev' ? ' selo--papel-dev' : '' ?>"><?= e($matriz[$u['papel']]['rotulo'] ?? $u['papel']) ?></span>
                </div>
                <span class="nota num"><?= e($u['email']) ?></span>
              </td>
              <td>
                <form class="iam-form-linha" method="post">
                  <?= csrf_campo() ?><input type="hidden" name="acao" value="alterar_papel"><input type="hidden" name="usuario_id" value="<?= (int) $u['id'] ?>">
                  <select name="escopo" aria-label="Papel e vínculo de <?= e($u['nome']) ?>"><?= opcoes_escopo_iam($unidades, $escritorios, $empresas, $escopoAtual) ?></select>
                  <button class="btn" type="submit">Salvar</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <div class="prontuario__lateral">
    <section class="painel" aria-labelledby="t-novo-usuario">
      <h2 id="t-novo-usuario">Criar acesso no IAM</h2>
      <form class="form" method="post">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="criar_usuario">
        <label class="campo"><span>Nome do usuário</span><input name="nome" required minlength="3" placeholder="Ex.: Coordenação Pedagógica Alfa"></label>
        <label class="campo"><span>E-mail de login</span><input type="email" name="email" required placeholder="pedagogia@dozehoras.demo"></label>
        <label class="campo"><span>Senha inicial</span><input type="password" name="senha" required minlength="6" placeholder="Mínimo 6 caracteres"></label>
        <label class="campo"><span>Papel e vínculo</span>
          <select name="escopo" required><?= opcoes_escopo_iam($unidades, $escritorios, $empresas, 'unidade:1') ?></select>
        </label>
        <div><button class="btn btn--acento" type="submit">Criar acesso</button></div>
      </form>
    </section>

    <section class="bloco" aria-labelledby="t-diag">
      <h2 id="t-diag">Ambiente</h2>
      <dl class="identidade">
        <dt>Runtime</dt><dd class="num">PHP <?= e(PHP_VERSION) ?></dd>
        <dt>Banco</dt><dd class="num"><?= e($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)) ?></dd>
        <dt>Sessão ativa</dt><dd class="num"><?= e(email_usuario()) ?></dd>
      </dl>
    </section>
  </div>
</div>

<section class="bloco bloco--espaco" aria-labelledby="t-auditoria">
  <h2 id="t-auditoria">Trilha de auditoria (últimos eventos)</h2>
  <p class="nota">Registro imutável de quem lançou horas, emitiu certificados, registrou falta grave, autorizou contatos ou alterou acessos no IAM.</p>
  <div class="rolagem">
    <table class="tabela">
      <thead><tr><th>Data / hora</th><th>Ator</th><th>Ação</th><th>Detalhes</th></tr></thead>
      <tbody>
      <?php foreach ($eventos as $ev): ?>
        <tr>
          <td class="num nowrap"><?= e($ev['criado_em']) ?></td>
          <td><span class="num"><?= e($ev['usuario_email']) ?></span> <span class="nota">(<?= e($ev['papel']) ?>)</span></td>
          <td><span class="perm"><?= e($ev['acao']) ?></span></td>
          <td><strong><?= e($ev['entidade']) ?></strong> · <?= e($ev['detalhes']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="bloco bloco--espaco" aria-labelledby="t-matriz">
  <h2 id="t-matriz">Matriz de permissões (RBAC)</h2>
  <div class="rolagem">
    <table class="tabela">
      <thead><tr><th>Papel</th><th>Escopo de dados</th><th>Permissões</th></tr></thead>
      <tbody>
      <?php foreach ($matriz as $chave => $m): ?>
        <tr>
          <td><strong><?= e($m['rotulo']) ?></strong> <span class="nota num">(<?= e($chave) ?>)</span></td>
          <td><?= e($m['escopo']) ?></td>
          <td><div class="perms"><?php foreach ($m['permissoes'] as $perm): ?><span class="perm"><?= e($perm) ?></span><?php endforeach; ?></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="restaurar-faixa" aria-labelledby="t-restaurar">
  <div>
    <p id="t-restaurar"><strong>Restaurar dados de demonstração:</strong> recria o esquema e reinicia todos os usuários, pessoas, lançamentos e certificados fictícios.</p>
  </div>
  <form method="post" action="<?= url('restaurar.php') ?>" onsubmit="return confirm('Restaurar todos os dados fictícios para o estado inicial?');">
    <?= csrf_campo() ?>
    <button class="btn btn--alerta" type="submit"><?= icone('rotate-ccw') ?>Restaurar demo</button>
  </form>
</section>
<?php layout_fim();
