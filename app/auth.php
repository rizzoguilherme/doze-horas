<?php
// Sessão de demonstração: o avaliador entra como unidade ou empresa fictícia, sem senha.
declare(strict_types=1);

function papel(): ?string { return $_SESSION['papel'] ?? null; }
function unidade_id(): ?int { return isset($_SESSION['unidade_id']) ? (int) $_SESSION['unidade_id'] : null; }
function empresa_id(): ?int { return isset($_SESSION['empresa_id']) ? (int) $_SESSION['empresa_id'] : null; }
function nome_usuario(): ?string { return $_SESSION['nome'] ?? null; }

function exigir(string $papel): void
{
    if (papel() !== $papel) {
        header('Location: ' . url('entrar.php'));
        exit;
    }
}

function entrar_como(int $usuarioId, PDO $pdo): void
{
    $u = linha($pdo, 'SELECT * FROM usuarios WHERE id = ?', [$usuarioId]);
    if (!$u) throw new DomainException('Usuário de demonstração não encontrado.');
    session_regenerate_id(true);
    $_SESSION['papel'] = $u['papel'];
    $_SESSION['nome'] = $u['nome'];
    $_SESSION['unidade_id'] = $u['unidade_id'];
    $_SESSION['empresa_id'] = $u['empresa_id'];
}

function sair(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_ok(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Sessão expirada. Volte e tente novamente.');
    }
}

function hoje(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
}

/** Banco da aplicação; cria e semeia na primeira visita. */
function app_db(): PDO
{
    $pdo = db();
    try {
        $pdo->query('SELECT 1 FROM presos LIMIT 1');
    } catch (PDOException) {
        restaurar_demo($pdo); // portátil: vale para SQLite e MySQL
    }
    return $pdo;
}
