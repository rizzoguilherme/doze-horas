<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $caminho = ''): string
{
    return '/' . ltrim($caminho, '/');
}

/** URL de arquivo estático com a data de modificação: o Cloudflare da hospedagem guarda CSS/JS por 4h. */
function asset(string $caminho): string
{
    $v = @filemtime(rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\') . '/' . ltrim($caminho, '/'));
    return url($caminho) . ($v ? '?v=' . $v : '');
}

/** Sigla => nome das 27 UFs. */
function estados_br(): array
{
    return ['AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas', 'BA' => 'Bahia', 'CE' => 'Ceará',
    'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso',
    'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná',
    'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte',
    'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo',
    'SE' => 'Sergipe', 'TO' => 'Tocantins'];
}

function numero(float|int $n): string
{
    $casas = fmod((float) $n, 1.0) === 0.0 ? 0 : 1;
    return number_format((float) $n, $casas, ',', '.');
}

function data_br(?string $d): string
{
    return $d ? implode('/', array_reverse(explode('-', $d))) : '';
}

function flash(?string $msg = null, string $tipo = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'tipo' => $tipo];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirecionar(string $caminho): never
{
    header('Location: ' . url($caminho));
    exit;
}

function nao_encontrado(string $msg = 'Página não encontrada.'): never
{
    http_response_code(404);
    layout_inicio('Não encontrado');
    echo '<section class="vazio"><h1>' . e($msg) . '</h1><p><a href="' . url() . '">Voltar ao início</a></p></section>';
    layout_fim();
    exit;
}

function selo_ficticio(): string
{
    return '<span class="selo selo--ficticio" title="Todas as pessoas, unidades, empresas e números deste site são inventados.">Dados fictícios</span>';
}

function layout_inicio(string $titulo, string $ativo = '', string $classeCorpo = ''): void
{
    $papel = papel();
    $links = match ($papel) {
        'unidade' => ['unidade/index.php' => 'Pessoas', 'unidade/interesses.php' => 'Interesses de empresas'],
        'escritorio' => ['escritorio/index.php' => 'Pessoas egressas', 'escritorio/interesses.php' => 'Interesses de empresas'],
        'empresa' => ['empresa/index.php' => 'Vitrine de perfis'],
        'gestor' => ['gestor/index.php' => 'Cursos do estado'],
        'dev' => ['dev/index.php' => 'Acesso Dev & IAM'],
        default => $classeCorpo === 'pagina-inicio'
            ? ['#registro' => 'Estados', '#como' => 'Como funciona']
            : ['index.php#registro' => 'Estados', 'index.php#como' => 'Como funciona'],
    };
    $links['cursos.php'] = 'Cursos';
    $links['verificar.php'] = 'Verificar certificado';
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> | Doze Horas</title>
<meta name="description" content="Doze Horas: remição pelo estudo comprovada e ponte anônima para o emprego. Protótipo com dados fictícios.">
<link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&family=IBM+Plex+Mono:wght@400;500&display=swap">
<link rel="stylesheet" href="<?= asset('assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/base.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="<?= e($classeCorpo) ?>">
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<header class="topo"><div class="topo__dentro">
  <a class="marca" href="<?= url() ?>" aria-label="Doze Horas, página inicial">
    <svg class="marca__livro" viewBox="0 0 48 38" fill="none" aria-hidden="true">
      <path class="marca__folha" d="M5 10C12 10 18.5 12.2 22 17V30C18.5 25.5 12 23.5 5 23.5V10Z"/>
      <path class="marca__folha" d="M43 10C36 10 29.5 12.2 26 17V30C29.5 25.5 36 23.5 43 23.5V10Z"/>
      <path class="marca__ponte" d="M5 27.5C13.5 27.5 19 30.2 24 35C29 30.2 34.5 27.5 43 27.5"/>
      <circle class="marca__sol" cx="24" cy="9.5" r="3.4"/>
    </svg>
    <span class="marca__nome">Doze Horas</span>
  </a>
  <nav class="topo__nav" aria-label="Principal">
    <?php foreach ($links as $href => $rotulo):
      $destino = str_starts_with($href, '#') ? $href : url($href);
    ?>
      <a href="<?= e($destino) ?>"<?= $ativo === $href ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="topo__conta">
    <?= selo_ficticio() ?>
    <?php if ($papel): ?>
      <span class="topo__quem"><?= e(nome_usuario()) ?></span>
      <form method="post" action="<?= url('sair.php') ?>"><?= csrf_campo() ?><button class="btn btn--quieto" type="submit">Sair</button></form>
    <?php else: ?>
      <a class="btn btn--acento btn--pill" href="<?= url('entrar.php') ?>">Entrar</a>
    <?php endif; ?>
  </div>
</div></header>
<main id="conteudo" class="conteudo">
<?php if ($f = flash()): ?>
  <p class="aviso aviso--<?= e($f['tipo']) ?>" role="status"><?= e($f['msg']) ?></p>
<?php endif;
}

function layout_fim(string $scripts = ''): void
{
    ?>
</main>
<footer class="rodape"><div class="rodape__dentro">
  <p>Protótipo do Hackathon de Natal Papo de Dev RJ 2026, tema Segurança Pública. Todas as pessoas, unidades, empresas, instituições e números são fictícios.</p>
  <p>Remição pelo estudo: Lei 7.210/1984 (LEP), arts. 126 a 129, e Resolução CNJ 391/2021. <a href="<?= url('privacidade.php') ?>">Privacidade e LGPD</a>.</p>
</div></footer>
<script src="<?= asset('assets/js/app.js') ?>"></script>
<script type="module" src="<?= asset('assets/js/motion.js') ?>"></script>
<?= $scripts ?>
</body>
</html>
<?php
}

/** Quem autorizou, quem respondeu e quais empresas viram a identidade: a prova do consentimento para o titular. */
function bloco_consentimento(array $eventos): void
{
    if (!$eventos) return;
    $nomes = ['vitrine.opt_in' => 'Vitrine', 'interesse.manifestar' => 'Interesse de empresa', 'interesse.responder' => 'Resposta da pessoa',
        'interesse.contratar' => 'Contratação', 'identidade.consultar' => 'Empresa viu a identidade'];
    ?>
    <section class="bloco" aria-labelledby="t-consentimento">
      <h2 id="t-consentimento">Consentimento e acessos à identidade</h2>
      <p class="fraco">Registro para a LGPD: o que a pessoa autorizou, quando e por quem, e cada vez que uma empresa viu o nome dela.</p>
      <div class="rolagem">
        <table class="tabela">
          <thead><tr><th>Quando</th><th>Evento</th><th>Detalhe</th><th>Registrado por</th></tr></thead>
          <tbody>
          <?php foreach ($eventos as $ev): ?>
            <tr><td class="mono"><?= e($ev['criado_em']) ?></td><td><?= e($nomes[$ev['acao']] ?? $ev['acao']) ?></td><td><?= e($ev['detalhes']) ?></td><td class="fraco"><?= e($ev['usuario_email']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php
}

/** Progresso nas especializações (ficha da unidade e perfil para empresa). */
function bloco_especializacoes(array $lista): void
{
    if (!$lista) return;
    ?>
    <section class="bloco" aria-labelledby="t-esp">
      <h2 id="t-esp">Especializações</h2>
      <ul class="lista-limpa especializacoes">
      <?php foreach ($lista as $e): ?>
        <li class="especializacao<?= $e['completa'] ? ' especializacao--completa' : '' ?>">
          <div class="trilhas__topo">
            <strong><?= e($e['nome']) ?></strong>
            <span class="num fraco"><?= $e['concluidas'] ?> de <?= $e['total'] ?> cursos · <?= $e['carga_total'] ?>h</span>
          </div>
          <ol class="especializacao__cursos">
          <?php foreach ($e['trilhas'] as $t): $feito = in_array((int) $t['id'], $e['feitos'], true); ?>
            <li class="<?= $feito ? 'feito' : '' ?>"><?= $feito ? icone('check') : '' ?><?= e($t['nome']) ?> <span class="num fraco"><?= (int) $t['carga_horaria'] ?>h</span></li>
          <?php endforeach; ?>
          </ol>
          <?php if ($e['completa']): ?><span class="selo selo--ok"><?= icone('award') ?>Especialização concluída · <?= e($e['area']) ?></span><?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
    </section>
    <?php
}

/** Estante de livros lidos e validados pela comissão (ficha da pessoa e do Escritório Social). */
function bloco_livros_lidos(array $leituras, int $diasLeitura): void
{
    if (!$leituras) return;
    $n = count($leituras);
    ?>
    <section class="bloco" aria-labelledby="t-livros">
      <div class="bloco__topo">
        <h2 id="t-livros">Livros lidos</h2>
        <span class="num fraco"><?= $n ?> <?= $n === 1 ? 'livro' : 'livros' ?> · +<?= $diasLeitura ?> dias remidos</span>
      </div>
      <ul class="lista-limpa estante">
      <?php foreach ($leituras as $l): ?>
        <li class="livro">
          <span class="livro__lombada" aria-hidden="true"></span>
          <div class="livro__capa">
            <span class="livro__icone"><?= icone('book-open') ?></span>
            <strong class="livro__titulo"><?= e($l['obra']) ?></strong>
            <div class="livro__meta">
              <span class="num fraco">Validado em <?= data_br($l['data']) ?></span>
              <span class="selo selo--ok num">+4 dias</span>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
      </ul>
      <p class="nota">Resolução CNJ 391/2021, art.&nbsp;5º: cada livro lido com relatório validado pela comissão remite 4 dias (até 12 livros em 12 meses).</p>
    </section>
    <?php
}
