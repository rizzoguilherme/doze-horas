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
        'empresa' => ['empresa/index.php' => 'Vitrine de perfis'],
        default => [],
    };
    $links['verificar.php'] = 'Verificar certificado';
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> | Doze Horas</title>
<meta name="description" content="Doze Horas: remição pelo estudo comprovada e ponte anônima para o emprego. Protótipo com dados fictícios.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@500;600&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&family=IBM+Plex+Mono:wght@400;500&display=swap">
<link rel="stylesheet" href="<?= asset('assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/base.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="<?= e($classeCorpo) ?>">
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<header class="topo"><div class="topo__dentro">
  <a class="marca" href="<?= url() ?>">Doze Horas <span class="marca__num">12h</span></a>
  <nav class="topo__nav" aria-label="Principal">
    <?php foreach ($links as $href => $rotulo): ?>
      <a href="<?= url($href) ?>"<?= $ativo === $href ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="topo__conta">
    <?= selo_ficticio() ?>
    <?php if ($papel): ?>
      <span class="topo__quem"><?= e(nome_usuario()) ?></span>
      <form method="post" action="<?= url('sair.php') ?>"><?= csrf_campo() ?><button class="btn btn--quieto" type="submit">Sair</button></form>
    <?php else: ?>
      <a class="btn btn--quieto" href="<?= url('entrar.php') ?>">Entrar</a>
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
  <p>Remição pelo estudo: Lei 7.210/1984 (LEP), art. 126 a 128, e Resolução CNJ 391/2021.</p>
</div></footer>
<?= $scripts ?>
</body>
</html>
<?php
}
