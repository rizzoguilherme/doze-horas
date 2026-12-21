<?php
// Sessão, autenticação única (e-mail + senha) e IAM por papel (unidade, empresa, dev).
declare(strict_types=1);

function papel(): ?string { return $_SESSION['papel'] ?? null; }
function usuario_id(): ?int { return isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null; }
function unidade_id(): ?int { return isset($_SESSION['unidade_id']) ? (int) $_SESSION['unidade_id'] : null; }
function empresa_id(): ?int { return isset($_SESSION['empresa_id']) ? (int) $_SESSION['empresa_id'] : null; }
function escritorio_uf(): ?string { return isset($_SESSION['escritorio_uf']) && $_SESSION['escritorio_uf'] !== '' ? (string) $_SESSION['escritorio_uf'] : null; }
function gestor_uf(): ?string { return isset($_SESSION['gestor_uf']) && $_SESSION['gestor_uf'] !== '' ? (string) $_SESSION['gestor_uf'] : null; }
function nome_usuario(): ?string { return $_SESSION['nome'] ?? null; }
function email_usuario(): ?string { return $_SESSION['email'] ?? null; }

/** Matriz IAM (RBAC): permissões explícitas por papel. */
function permissoes_iam(): array
{
    return [
        'unidade' => [
            'rotulo' => 'Unidade prisional',
            'escopo' => 'Apenas pessoas e interesses da própria unidade',
            'permissoes' => ['preso.cadastrar', 'horas.lancar', 'certificado.emitir', 'leitura.registrar', 'registro.estornar', 'falta_grave.registrar', 'saida.registrar', 'vitrine.opt_in', 'interesse.responder', 'ficha.consultar'],
        ],
        'empresa' => [
            'rotulo' => 'Empresa parceira',
            'escopo' => 'Perfis anônimos com opt-in e ≥1 certificado; identidade só após aceite',
            'permissoes' => ['vitrine.consultar', 'interesse.manifestar', 'contratacao.registrar', 'identidade.consultar'],
        ],
        'escritorio' => [
            'rotulo' => 'Escritório Social',
            'escopo' => 'Pessoas egressas do próprio estado, autorização da vitrine e interesses de empresas',
            'permissoes' => ['egresso.acompanhar', 'vitrine.opt_in', 'interesse.responder', 'ficha.consultar'],
        ],
        'gestor' => [
            'rotulo' => 'Gestor estadual',
            'escopo' => 'Catálogo de cursos e ofertas nas unidades do próprio estado',
            'permissoes' => ['curso.criar', 'curso.desativar', 'oferta.criar', 'oferta.encerrar', 'especializacao.criar'],
        ],
        'dev' => [
            'rotulo' => 'Desenvolvedor / Admin IAM',
            'escopo' => 'Gestão de acessos (IAM), diagnóstico e restauração da demo; não mexe em cursos nem em dados das pessoas',
            'permissoes' => ['iam.listar', 'iam.criar', 'iam.alterar_papel', 'ambiente.diagnosticar', 'demo.restaurar'],
        ],
    ];
}

function pode(string $permissao): bool
{
    $p = papel();
    if (!$p) return false;
    $matriz = permissoes_iam();
    return in_array($permissao, $matriz[$p]['permissoes'] ?? [], true);
}

/** Barra a ação quando o papel da sessão não tem a permissão na matriz IAM. */
function exigir_permissao(string $permissao): void
{
    if (!pode($permissao)) {
        http_response_code(403);
        exit('Seu perfil não tem permissão para esta ação.');
    }
}

function destino_inicial(?string $papel): string
{
    return match ($papel) {
        'unidade' => 'unidade/index.php',
        'empresa' => 'empresa/index.php',
        'escritorio' => 'escritorio/index.php',
        'gestor' => 'gestor/index.php',
        'dev' => 'dev/index.php',
        default => 'entrar.php',
    };
}

function exigir(string $papel): void
{
    if (papel() !== $papel) {
        header('Location: ' . url('entrar.php'));
        exit;
    }
}

function iniciar_sessao_usuario(array $u): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $_SESSION['usuario_id'] = (int) $u['id'];
    $_SESSION['papel'] = $u['papel'];
    $_SESSION['nome'] = $u['nome'];
    $_SESSION['email'] = $u['email'];
    $_SESSION['unidade_id'] = $u['unidade_id'] !== null ? (int) $u['unidade_id'] : null;
    $_SESSION['empresa_id'] = $u['empresa_id'] !== null ? (int) $u['empresa_id'] : null;
    $_SESSION['escritorio_uf'] = isset($u['escritorio_uf']) && $u['escritorio_uf'] !== null ? (string) $u['escritorio_uf'] : null;
    $_SESSION['gestor_uf'] = isset($u['gestor_uf']) && $u['gestor_uf'] !== null ? (string) $u['gestor_uf'] : null;
}

function autenticar(string $email, string $senha, PDO $pdo): void
{
    $email = mb_strtolower(trim($email));
    if ($email === '' || $senha === '') {
        throw new DomainException('Informe e-mail e senha para entrar.');
    }
    $u = linha($pdo, 'SELECT * FROM usuarios WHERE lower(email) = ?', [$email]);
    if (!$u || !password_verify($senha, (string) $u['senha_hash'])) {
        throw new DomainException('E-mail ou senha inválidos.');
    }
    iniciar_sessao_usuario($u);
}

function entrar_como(int $usuarioId, PDO $pdo): void
{
    $u = linha($pdo, 'SELECT * FROM usuarios WHERE id = ?', [$usuarioId]);
    if (!$u) throw new DomainException('Usuário de demonstração não encontrado.');
    iniciar_sessao_usuario($u);
}

function sair(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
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

function agora_br(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');
}

/** Banco da aplicação: semeia a demonstração só no banco vazio; nos demais, atualiza o esquema sem apagar nada. */
function app_db(): PDO
{
    $pdo = db();
    if (!tem_coluna($pdo, 'usuarios', 'id')) {
        restaurar_demo($pdo);
        return $pdo;
    }
    atualizar_esquema($pdo);
    return $pdo;
}
