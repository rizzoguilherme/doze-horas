<?php
declare(strict_types=1);

function nova_conexao(string $dsn, ?string $user = null, ?string $pass = null): PDO
{
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    if (str_starts_with($dsn, 'sqlite:')) {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

/** Conexão única da aplicação, configurada por app/config.php (DB_DSN). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $cfg = require APP_ROOT . '/app/config.php';
        $pdo = nova_conexao($cfg['dsn'], $cfg['user'], $cfg['pass']);
    }
    return $pdo;
}

/** Colunas que vieram depois da primeira versão: [tabela, coluna, definição]. A última serve de sentinela. */
const COLUNAS_ADICIONADAS = [
    ['usuarios', 'escritorio_uf', 'CHAR(2) NULL'],
    ['trilhas', 'tipo', "TEXT NOT NULL DEFAULT 'curso'"],
    ['presos', 'saida', 'TEXT NULL'],
    ['empresas', 'contrato_federal', 'INTEGER NOT NULL DEFAULT 0'],
    ['empresas', 'postos_contrato', 'INTEGER NOT NULL DEFAULT 0'],
    ['interesses', 'contratado_em', 'TEXT NULL'],
    ['trilhas', 'ativa', 'INTEGER NOT NULL DEFAULT 1'],
    ['lancamentos', 'estorno_motivo', 'TEXT NULL'],
    ['leituras', 'estorno_motivo', 'TEXT NULL'],
    ['lancamentos', 'estornado_em', 'TEXT NULL'],
    ['leituras', 'estornado_em', 'TEXT NULL'],
    ['usuarios', 'gestor_uf', 'CHAR(2) NULL'],
];

function tem_coluna(PDO $pdo, string $tabela, string $coluna): bool
{
    try {
        $pdo->query("SELECT $coluna FROM $tabela LIMIT 0");
        return true;
    } catch (PDOException) {
        return false;
    }
}

/** Atualiza o esquema sem apagar dados: cria tabelas novas e acrescenta colunas que faltam. */
function atualizar_esquema(PDO $pdo): void
{
    [$t, $c] = COLUNAS_ADICIONADAS[array_key_last(COLUNAS_ADICIONADAS)];
    if (tem_coluna($pdo, $t, $c)) return;
    migrar($pdo);
    foreach (COLUNAS_ADICIONADAS as [$tabela, $coluna, $def]) {
        if (!tem_coluna($pdo, $tabela, $coluna)) $pdo->exec("ALTER TABLE $tabela ADD COLUMN $coluna $def");
    }
    recriar_usuarios_se_preciso($pdo);
}

/** O SQLite não altera CHECK: recria `usuarios`, sem perder ninguém, quando o papel 'gestor' ainda não é aceito. */
function recriar_usuarios_se_preciso(PDO $pdo): void
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') return;
    $sql = (string) $pdo->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'usuarios'")->fetchColumn();
    if ($sql === '' || str_contains($sql, "'gestor'")) return;
    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->beginTransaction();
    $pdo->exec('ALTER TABLE usuarios RENAME TO usuarios_antigo');
    migrar($pdo);
    $pdo->exec('INSERT INTO usuarios (id, papel, nome, email, senha_hash, unidade_id, empresa_id, escritorio_uf, gestor_uf)
        SELECT id, papel, nome, email, senha_hash, unidade_id, empresa_id, escritorio_uf, gestor_uf FROM usuarios_antigo');
    $pdo->exec('DROP TABLE usuarios_antigo');
    $pdo->commit();
    $pdo->exec('PRAGMA foreign_keys = ON');
}

function migrar(PDO $pdo): void
{
    $sql = file_get_contents(APP_ROOT . '/app/schema.sql');
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
}
