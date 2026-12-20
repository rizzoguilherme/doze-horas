<?php
// Consultas e comandos. Erros de regra lançam DomainException com mensagem para o usuário.
// Nada derivado é guardado: horas válidas e remição saem sempre dos lançamentos.
declare(strict_types=1);

function linhas(PDO $pdo, string $sql, array $p = []): array
{
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

function linha(PDO $pdo, string $sql, array $p = []): ?array
{
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->fetch() ?: null;
}

function executar(PDO $pdo, string $sql, array $p = []): void
{
    $pdo->prepare($sql)->execute($p);
}

function lancamentos_do_preso(PDO $pdo, int $presoId): array
{
    return linhas($pdo, 'SELECT id, trilha_id, data, horas FROM lancamentos WHERE preso_id = ? ORDER BY id', [$presoId]);
}

/** Horas válidas, remição, revogações e certificados de um preso (linha de `presos`). */
function resumo_preso(PDO $pdo, array $preso): array
{
    $lancs = lancamentos_do_preso($pdo, (int) $preso['id']);
    $horas = horas_validas_total($lancs);
    $remidos = dias_remidos($horas);
    $revogados = (int) linha($pdo, 'SELECT COALESCE(SUM(dias), 0) AS s FROM revogacoes WHERE preso_id = ?', [$preso['id']])['s'];
    $certs = (int) linha($pdo, 'SELECT COUNT(*) AS n FROM certificados WHERE preso_id = ?', [$preso['id']])['n'];
    return [
        'id' => (int) $preso['id'],
        'nome_ficticio' => $preso['nome_ficticio'],
        'codigo_perfil' => $preso['codigo_perfil'],
        'opt_in_vitrine' => (bool) $preso['opt_in_vitrine'],
        'horas_validas' => $horas,
        'dias_remidos' => $remidos,
        'dias_revogados' => $revogados,
        'dias_liquidos' => $remidos - $revogados,
        'certificados' => $certs,
    ];
}

function presos_da_unidade(PDO $pdo, int $unidadeId): array
{
    $presos = linhas($pdo, 'SELECT * FROM presos WHERE unidade_id = ? ORDER BY nome_ficticio', [$unidadeId]);
    return array_map(fn($p) => resumo_preso($pdo, $p), $presos);
}

function preso_da_unidade(PDO $pdo, int $unidadeId, int $presoId): ?array
{
    $p = linha($pdo, 'SELECT * FROM presos WHERE id = ? AND unidade_id = ?', [$presoId, $unidadeId]);
    return $p ? resumo_preso($pdo, $p) : null;
}

function exigir_preso(PDO $pdo, int $unidadeId, int $presoId): array
{
    return preso_da_unidade($pdo, $unidadeId, $presoId)
        ?? throw new DomainException('Pessoa não encontrada nesta unidade.');
}

function lancar_horas(PDO $pdo, int $unidadeId, int $presoId, int $trilhaId, string $data, float $horas, string $hoje): void
{
    exigir_preso($pdo, $unidadeId, $presoId);
    if (!linha($pdo, 'SELECT id FROM trilhas WHERE id = ?', [$trilhaId])) {
        throw new DomainException('Trilha inexistente.');
    }
    $noDia = (float) linha($pdo, 'SELECT COALESCE(SUM(horas), 0) AS s FROM lancamentos WHERE preso_id = ? AND data = ?', [$presoId, $data])['s'];
    if ($erro = validar_lancamento($horas, $data, $noDia, $hoje)) {
        throw new DomainException($erro);
    }
    executar($pdo, 'INSERT INTO lancamentos (preso_id, trilha_id, data, horas, criado_em) VALUES (?, ?, ?, ?, ?)',
        [$presoId, $trilhaId, $data, $horas, $hoje]);
}

function progresso_trilhas(PDO $pdo, int $presoId): array
{
    $porTrilha = horas_validas_por_trilha(lancamentos_do_preso($pdo, $presoId));
    $out = [];
    foreach (linhas($pdo, 'SELECT t.*, i.nome AS instituicao_nome FROM trilhas t JOIN instituicoes i ON i.id = t.instituicao_id ORDER BY t.id') as $t) {
        $h = $porTrilha[$t['id']] ?? 0.0;
        $out[] = [
            'trilha' => $t,
            'horas_validas' => $h,
            'concluida' => $h >= (int) $t['carga_horaria'],
            'certificado' => linha($pdo, 'SELECT codigo, emitido_em, horas FROM certificados WHERE preso_id = ? AND trilha_id = ?', [$presoId, $t['id']]),
        ];
    }
    return $out;
}

function emitir_certificado(PDO $pdo, int $unidadeId, int $presoId, int $trilhaId, string $hoje): string
{
    exigir_preso($pdo, $unidadeId, $presoId);
    $item = current(array_filter(progresso_trilhas($pdo, $presoId), fn($x) => (int) $x['trilha']['id'] === $trilhaId));
    if (!$item) throw new DomainException('Trilha inexistente.');
    if ($item['certificado']) throw new DomainException('Esta trilha já tem certificado emitido.');
    if (!$item['concluida']) {
        throw new DomainException('Carga horária incompleta: ' . $item['horas_validas'] . 'h de ' . $item['trilha']['carga_horaria'] . 'h.');
    }
    do {
        $codigo = gerar_codigo('DH', 2);
    } while (linha($pdo, 'SELECT id FROM certificados WHERE codigo = ?', [$codigo]));
    executar($pdo, 'INSERT INTO certificados (preso_id, trilha_id, codigo, emitido_em, horas) VALUES (?, ?, ?, ?, ?)',
        [$presoId, $trilhaId, $codigo, $hoje, (int) $item['trilha']['carga_horaria']]);
    return $codigo;
}

function registrar_revogacao(PDO $pdo, int $unidadeId, int $presoId, string $processo, string $data, int $dias): void
{
    exigir_preso($pdo, $unidadeId, $presoId);
    if ($dias < 1) throw new DomainException('Informe ao menos 1 dia revogado.');
    if (trim($processo) === '') throw new DomainException('Informe o número do processo (fictício).');
    $remidosAteData = dias_remidos(horas_validas_total(lancamentos_do_preso($pdo, $presoId), $data));
    $ja = (int) linha($pdo, 'SELECT COALESCE(SUM(dias), 0) AS s FROM revogacoes WHERE preso_id = ?', [$presoId])['s'];
    $max = max_revogavel($remidosAteData, $ja);
    if ($dias > $max) {
        throw new DomainException("A falta grave revoga no máximo 1/3 do tempo remido (LEP art. 127). Máximo permitido agora: $max dia(s).");
    }
    executar($pdo, 'INSERT INTO revogacoes (preso_id, processo, data, dias, criado_em) VALUES (?, ?, ?, ?, ?)',
        [$presoId, trim($processo), $data, $dias, date('Y-m-d')]);
}

function definir_opt_in(PDO $pdo, int $unidadeId, int $presoId, bool $sim): void
{
    exigir_preso($pdo, $unidadeId, $presoId);
    executar($pdo, 'UPDATE presos SET opt_in_vitrine = ? WHERE id = ?', [$sim ? 1 : 0, $presoId]);
}

/** Presos com opt-in e ≥1 certificado. Nunca expõe nome nem revogações. */
function vitrine(PDO $pdo, ?string $habilidade = null, ?string $uf = null): array
{
    $presos = linhas($pdo, 'SELECT p.id, p.codigo_perfil, u.nome AS unidade_nome, u.uf
        FROM presos p JOIN unidades u ON u.id = p.unidade_id
        WHERE p.opt_in_vitrine = 1 AND EXISTS (SELECT 1 FROM certificados c WHERE c.preso_id = p.id)
          AND (:uf IS NULL OR u.uf = :uf)
        ORDER BY p.codigo_perfil', ['uf' => $uf ?: null]);
    $out = [];
    foreach ($presos as $p) {
        $certs = linhas($pdo, 'SELECT t.nome, t.habilidade, c.horas FROM certificados c JOIN trilhas t ON t.id = c.trilha_id
            WHERE c.preso_id = ? ORDER BY t.nome', [$p['id']]);
        if ($habilidade !== null && $habilidade !== '' && !in_array($habilidade, array_column($certs, 'habilidade'), true)) {
            continue;
        }
        $out[] = [
            'codigo_perfil' => $p['codigo_perfil'],
            'unidade_nome' => $p['unidade_nome'],
            'uf' => $p['uf'],
            'habilidades' => array_column($certs, 'nome'),
            'horas_certificadas' => array_sum(array_map('intval', array_column($certs, 'horas'))),
            'em_formacao' => array_column(em_formacao($pdo, (int) $p['id']), 'trilha_nome'),
        ];
    }
    return $out;
}

/** Trilhas com horas válidas e ainda sem certificado: aparecem para a empresa como "em formação", nunca como habilidade. */
function em_formacao(PDO $pdo, int $presoId): array
{
    $out = [];
    foreach (progresso_trilhas($pdo, $presoId) as $t) {
        if (!$t['certificado'] && $t['horas_validas'] > 0) {
            $out[] = ['trilha_nome' => $t['trilha']['nome'], 'horas' => $t['horas_validas'], 'carga' => (int) $t['trilha']['carga_horaria']];
        }
    }
    return $out;
}

function perfil_para_empresa(PDO $pdo, int $empresaId, string $codigoPerfil): ?array
{
    $perfil = current(array_filter(vitrine($pdo), fn($v) => $v['codigo_perfil'] === $codigoPerfil));
    if (!$perfil) return null;
    $preso = linha($pdo, 'SELECT p.id, p.nome_ficticio, u.contato FROM presos p JOIN unidades u ON u.id = p.unidade_id WHERE p.codigo_perfil = ?', [$codigoPerfil]);
    $int = linha($pdo, 'SELECT status FROM interesses WHERE empresa_id = ? AND preso_id = ?', [$empresaId, $preso['id']]);
    $status = $int['status'] ?? null;
    $perfil['certificados'] = linhas($pdo, 'SELECT t.nome AS trilha_nome, t.habilidade, c.horas, c.emitido_em, i.nome AS instituicao_nome
        FROM certificados c JOIN trilhas t ON t.id = c.trilha_id JOIN instituicoes i ON i.id = t.instituicao_id
        WHERE c.preso_id = ? ORDER BY c.emitido_em', [$preso['id']]);
    $perfil['em_formacao'] = em_formacao($pdo, (int) $preso['id']);
    $perfil['interesse_status'] = $status;
    $perfil['identidade'] = $status === 'aceito'
        ? ['nome' => $preso['nome_ficticio'], 'unidade_contato' => $preso['contato']]
        : null;
    return $perfil;
}

function manifestar_interesse(PDO $pdo, int $empresaId, string $codigoPerfil, string $agora): void
{
    if (!perfil_para_empresa($pdo, $empresaId, $codigoPerfil)) {
        throw new DomainException('Perfil não disponível na vitrine.');
    }
    $presoId = (int) linha($pdo, 'SELECT id FROM presos WHERE codigo_perfil = ?', [$codigoPerfil])['id'];
    if (linha($pdo, 'SELECT id FROM interesses WHERE empresa_id = ? AND preso_id = ?', [$empresaId, $presoId])) return;
    executar($pdo, 'INSERT INTO interesses (empresa_id, preso_id, criado_em) VALUES (?, ?, ?)', [$empresaId, $presoId, $agora]);
}

function interesses_pendentes(PDO $pdo, int $unidadeId): array
{
    return linhas($pdo, "SELECT i.id, i.criado_em, e.nome AS empresa_nome, e.setor, p.nome_ficticio, p.codigo_perfil
        FROM interesses i JOIN empresas e ON e.id = i.empresa_id JOIN presos p ON p.id = i.preso_id
        WHERE p.unidade_id = ? AND i.status = 'pendente' ORDER BY i.id", [$unidadeId]);
}

function responder_interesse(PDO $pdo, int $unidadeId, int $interesseId, bool $aceito, string $agora): void
{
    $ok = linha($pdo, "SELECT i.id FROM interesses i JOIN presos p ON p.id = i.preso_id
        WHERE i.id = ? AND p.unidade_id = ? AND i.status = 'pendente'", [$interesseId, $unidadeId]);
    if (!$ok) throw new DomainException('Interesse não encontrado ou já respondido.');
    executar($pdo, 'UPDATE interesses SET status = ?, respondido_em = ? WHERE id = ?', [$aceito ? 'aceito' : 'recusado', $agora, $interesseId]);
}

/** Público. Não expõe nome, perfil nem revogações. */
function verificar_certificado(PDO $pdo, string $codigo): ?array
{
    $codigo = strtoupper(trim($codigo));
    if (!preg_match('/^DH-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $codigo)) return null;
    return linha($pdo, 'SELECT c.codigo, t.nome AS trilha_nome, t.habilidade, c.horas, i.nome AS instituicao_nome,
            u.nome AS unidade_nome, u.uf, c.emitido_em
        FROM certificados c JOIN trilhas t ON t.id = c.trilha_id JOIN instituicoes i ON i.id = t.instituicao_id
        JOIN presos p ON p.id = c.preso_id JOIN unidades u ON u.id = p.unidade_id
        WHERE c.codigo = ?', [$codigo]);
}

function totais_impacto(PDO $pdo): array
{
    $estados = [];
    foreach (linhas($pdo, 'SELECT id, uf FROM unidades ORDER BY uf') as $u) {
        $estados[$u['uf']] ??= ['unidades' => 0, 'horas' => 0.0, 'dias_remidos' => 0, 'certificados' => 0];
        $estados[$u['uf']]['unidades']++;
        foreach (linhas($pdo, 'SELECT * FROM presos WHERE unidade_id = ?', [$u['id']]) as $p) {
            $r = resumo_preso($pdo, $p);
            $estados[$u['uf']]['horas'] += $r['horas_validas'];
            $estados[$u['uf']]['dias_remidos'] += $r['dias_remidos'];
            $estados[$u['uf']]['certificados'] += $r['certificados'];
        }
    }
    $int = linha($pdo, "SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN status = 'aceito' THEN 1 ELSE 0 END), 0) AS a FROM interesses");
    return [
        'estados' => $estados,
        'total' => [
            'estados_participantes' => count($estados),
            'horas' => (float) array_sum(array_column($estados, 'horas')),
            'dias_remidos' => array_sum(array_column($estados, 'dias_remidos')),
            'certificados' => array_sum(array_column($estados, 'certificados')),
            'interesses' => (int) $int['n'],
            'aceitos' => (int) $int['a'],
        ],
    ];
}
