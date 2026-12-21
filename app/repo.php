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
    return linhas($pdo, 'SELECT id, trilha_id, data, horas FROM lancamentos WHERE preso_id = ? AND estornado_em IS NULL ORDER BY id', [$presoId]);
}

/** Horas válidas, remição, revogações e certificados de um preso (linha de `presos`). */
function resumo_preso(PDO $pdo, array $preso): array
{
    $lancs = lancamentos_do_preso($pdo, (int) $preso['id']);
    $horas = horas_validas_total($lancs);
    $obras = count(datas_de_leitura($pdo, (int) $preso['id']));
    $remidos = dias_remidos($horas) + dias_por_leitura($obras);
    $revogados = (int) linha($pdo, 'SELECT COALESCE(SUM(dias), 0) AS s FROM revogacoes WHERE preso_id = ?', [$preso['id']])['s'];
    $certs = (int) linha($pdo, 'SELECT COUNT(*) AS n FROM certificados WHERE preso_id = ?', [$preso['id']])['n'];
    return [
        'id' => (int) $preso['id'],
        'nome_ficticio' => $preso['nome_ficticio'],
        'codigo_perfil' => $preso['codigo_perfil'],
        'opt_in_vitrine' => (bool) $preso['opt_in_vitrine'],
        'horas_validas' => $horas,
        'obras_lidas' => $obras,
        'dias_leitura' => dias_por_leitura($obras),
        'dias_remidos' => $remidos,
        'dias_revogados' => $revogados,
        'dias_liquidos' => $remidos - $revogados,
        'certificados' => $certs,
        'saida' => $preso['saida'] ?? null,
    ];
}

/** Datas das obras lidas e validadas, opcionalmente até uma data. */
function datas_de_leitura(PDO $pdo, int $presoId, ?string $ateData = null): array
{
    return array_column(linhas($pdo, 'SELECT data FROM leituras WHERE preso_id = ? AND estornado_em IS NULL AND (? IS NULL OR data <= ?) ORDER BY data',
        [$presoId, $ateData, $ateData]), 'data');
}

/** Dias remidos até a data: estudo (12h = 1 dia) mais leitura (4 dias por obra). */
function remidos_ate(PDO $pdo, int $presoId, string $data): int
{
    return dias_remidos(horas_validas_total(lancamentos_do_preso($pdo, $presoId), $data))
        + dias_por_leitura(count(datas_de_leitura($pdo, $presoId, $data)));
}

function exigir_presa(array $preso): void
{
    if ($preso['saida']) throw new DomainException('Pessoa egressa desde ' . data_br($preso['saida']) . ': a unidade não registra mais estudo.');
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
    exigir_presa(exigir_preso($pdo, $unidadeId, $presoId));
    $trilha = linha($pdo, 'SELECT tipo, ativa FROM trilhas WHERE id = ?', [$trilhaId]) ?? throw new DomainException('Trilha inexistente.');
    if (!(int) $trilha['ativa']) throw new DomainException('Este curso foi desativado e não recebe novos lançamentos.');
    if ($trilha['tipo'] === 'leitura') {
        throw new DomainException('A leitura remite por obra validada, não por horas. Registre a obra em "Remição pela leitura".');
    }
    if (!linha($pdo, 'SELECT id FROM ofertas WHERE unidade_id = ? AND trilha_id = ?', [$unidadeId, $trilhaId])) {
        throw new DomainException('Este curso não é oferecido nesta unidade.');
    }
    $noDia = (float) linha($pdo, 'SELECT COALESCE(SUM(horas), 0) AS s FROM lancamentos WHERE preso_id = ? AND data = ? AND estornado_em IS NULL', [$presoId, $data])['s'];
    if ($erro = validar_lancamento($horas, $data, $noDia, $hoje)) {
        throw new DomainException($erro);
    }
    executar($pdo, 'INSERT INTO lancamentos (preso_id, trilha_id, data, horas, criado_em) VALUES (?, ?, ?, ?, ?)',
        [$presoId, $trilhaId, $data, $horas, $hoje]);
    registrar_auditoria($pdo, 'horas.lancar', "preso#$presoId", sprintf('%.1fh na trilha #%d em %s', $horas, $trilhaId, $data));
}

function progresso_trilhas(PDO $pdo, int $presoId): array
{
    $porTrilha = horas_validas_por_trilha(lancamentos_do_preso($pdo, $presoId));
    $out = [];
    foreach (linhas($pdo, 'SELECT t.*, i.nome AS instituicao_nome FROM trilhas t JOIN instituicoes i ON i.id = t.instituicao_id WHERE t.tipo = \'curso\' ORDER BY t.id') as $t) {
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
    registrar_auditoria($pdo, 'certificado.emitir', $codigo, $item['trilha']['nome'] . ' (' . (int) $item['trilha']['carga_horaria'] . 'h)');
    return $codigo;
}

function registrar_revogacao(PDO $pdo, int $unidadeId, int $presoId, string $processo, string $data, int $dias): void
{
    exigir_preso($pdo, $unidadeId, $presoId);
    if ($dias < 1) throw new DomainException('Informe ao menos 1 dia revogado.');
    if (trim($processo) === '') throw new DomainException('Informe o número do processo (fictício).');
    $remidosAteData = remidos_ate($pdo, $presoId, $data);
    $ja = (int) linha($pdo, 'SELECT COALESCE(SUM(dias), 0) AS s FROM revogacoes WHERE preso_id = ?', [$presoId])['s'];
    $max = max_revogavel($remidosAteData, $ja);
    if ($dias > $max) {
        throw new DomainException("A falta grave revoga no máximo 1/3 do tempo remido (LEP art. 127). Máximo permitido agora: $max dia(s).");
    }
    executar($pdo, 'INSERT INTO revogacoes (preso_id, processo, data, dias, criado_em) VALUES (?, ?, ?, ?, ?)',
        [$presoId, trim($processo), $data, $dias, hoje()]);
    registrar_auditoria($pdo, 'falta_grave.registrar', "preso#$presoId", "$dias dia(s) revogado(s) · Processo " . trim($processo));
}

function definir_opt_in(PDO $pdo, int $unidadeId, int $presoId, bool $sim): void
{
    $p = exigir_preso($pdo, $unidadeId, $presoId);
    executar($pdo, 'UPDATE presos SET opt_in_vitrine = ? WHERE id = ?', [$sim ? 1 : 0, $presoId]);
    registrar_auditoria($pdo, 'vitrine.opt_in', $p['codigo_perfil'], $sim ? 'Autorizou perfil anônimo na vitrine' : 'Retirou perfil da vitrine');
}

/** Cadastra nova pessoa em estudo na unidade, gerando código anônimo único P-XXXX. */
function cadastrar_preso(PDO $pdo, int $unidadeId, string $nomeFicticio, bool $optIn = false): array
{
    $nomeFicticio = trim(preg_replace('/\s+/', ' ', $nomeFicticio) ?? '');
    if (mb_strlen($nomeFicticio) < 3) {
        throw new DomainException('Informe um nome fictício com pelo menos 3 caracteres.');
    }
    if (!linha($pdo, 'SELECT id FROM unidades WHERE id = ?', [$unidadeId])) {
        throw new DomainException('Unidade prisional inexistente.');
    }
    do {
        $codigo = gerar_codigo('P', 1);
    } while (linha($pdo, 'SELECT id FROM presos WHERE codigo_perfil = ?', [$codigo]));
    executar(
        $pdo,
        'INSERT INTO presos (unidade_id, nome_ficticio, codigo_perfil, opt_in_vitrine) VALUES (?, ?, ?, ?)',
        [$unidadeId, $nomeFicticio, $codigo, $optIn ? 1 : 0]
    );
    $novoId = (int) $pdo->lastInsertId();
    registrar_auditoria($pdo, 'preso.cadastrar', $codigo, "Cadastro na unidade #$unidadeId (vitrine: " . ($optIn ? 'sim' : 'não') . ')');
    return ['id' => $novoId, 'codigo_perfil' => $codigo];
}

/** IAM: lista usuários com papel e vínculo, sem nunca expor hash de senha. */
function listar_usuarios_iam(PDO $pdo): array
{
    return linhas($pdo, "SELECT us.id, us.papel, us.nome, us.email, us.unidade_id, us.empresa_id, us.escritorio_uf, us.gestor_uf,
            un.nome AS unidade_nome, un.uf AS unidade_uf,
            em.nome AS empresa_nome, em.setor AS empresa_setor,
            es.nome AS escritorio_nome
        FROM usuarios us
        LEFT JOIN unidades un ON un.id = us.unidade_id
        LEFT JOIN empresas em ON em.id = us.empresa_id
        LEFT JOIN escritorios_sociais es ON es.uf = us.escritorio_uf
        ORDER BY CASE us.papel WHEN 'dev' THEN 1 WHEN 'gestor' THEN 2 WHEN 'unidade' THEN 3 WHEN 'escritorio' THEN 4 ELSE 5 END, us.id");
}

/** Devolve [unidade_id, empresa_id, escritorio_uf, gestor_uf]. Para escritório e gestor, $uf é a UF do vínculo. */
function validar_vinculo_iam(PDO $pdo, string $papel, ?int $unidadeId, ?int $empresaId, ?string $uf = null): array
{
    if (!in_array($papel, ['unidade', 'empresa', 'escritorio', 'gestor', 'dev'], true)) {
        throw new DomainException('Papel IAM inválido.');
    }
    if ($papel === 'unidade') {
        if (!$unidadeId || !linha($pdo, 'SELECT id FROM unidades WHERE id = ?', [$unidadeId])) {
            throw new DomainException('Selecione uma unidade prisional válida para o papel Unidade.');
        }
        return [$unidadeId, null, null, null];
    }
    if ($papel === 'empresa') {
        if (!$empresaId || !linha($pdo, 'SELECT id FROM empresas WHERE id = ?', [$empresaId])) {
            throw new DomainException('Selecione uma empresa parceira válida para o papel Empresa.');
        }
        return [null, $empresaId, null, null];
    }
    if ($papel === 'escritorio') {
        $uf = strtoupper(trim((string) $uf));
        if ($uf === '' || !linha($pdo, 'SELECT uf FROM escritorios_sociais WHERE uf = ?', [$uf])) {
            throw new DomainException('Selecione um Escritório Social válido para o papel Escritório Social.');
        }
        return [null, null, $uf, null];
    }
    if ($papel === 'gestor') {
        $uf = strtoupper(trim((string) $uf));
        if ($uf === '' || !linha($pdo, 'SELECT id FROM unidades WHERE uf = ?', [$uf])) {
            throw new DomainException('Selecione um estado com unidade participante para o papel Gestor estadual.');
        }
        return [null, null, null, $uf];
    }
    return [null, null, null, null];
}

function criar_usuario_iam(PDO $pdo, string $nome, string $email, string $senha, string $papel, ?int $unidadeId, ?int $empresaId, ?string $escritorioUf = null): int
{
    $nome = trim(preg_replace('/\s+/', ' ', $nome) ?? '');
    $email = mb_strtolower(trim($email));
    if (mb_strlen($nome) < 3) throw new DomainException('Informe um nome com pelo menos 3 caracteres.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new DomainException('Informe um e-mail válido.');
    if (mb_strlen($senha) < 6) throw new DomainException('A senha deve ter pelo menos 6 caracteres.');
    if (linha($pdo, 'SELECT id FROM usuarios WHERE lower(email) = ?', [$email])) {
        throw new DomainException('Já existe um acesso cadastrado com este e-mail.');
    }
    [$uId, $eId, $esUf, $gUf] = validar_vinculo_iam($pdo, $papel, $unidadeId, $empresaId, $escritorioUf);
    executar(
        $pdo,
        'INSERT INTO usuarios (papel, nome, email, senha_hash, unidade_id, empresa_id, escritorio_uf, gestor_uf) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$papel, $nome, $email, password_hash($senha, PASSWORD_DEFAULT), $uId, $eId, $esUf, $gUf]
    );
    $novoId = (int) $pdo->lastInsertId();
    registrar_auditoria($pdo, 'iam.criar_usuario', $email, "Papel $papel");
    return $novoId;
}

function atualizar_papel_usuario(PDO $pdo, int $usuarioId, string $papel, ?int $unidadeId, ?int $empresaId, ?string $escritorioUf = null): void
{
    $u = linha($pdo, 'SELECT email FROM usuarios WHERE id = ?', [$usuarioId]);
    if (!$u) {
        throw new DomainException('Usuário não encontrado.');
    }
    [$uId, $eId, $esUf, $gUf] = validar_vinculo_iam($pdo, $papel, $unidadeId, $empresaId, $escritorioUf);
    executar(
        $pdo,
        'UPDATE usuarios SET papel = ?, unidade_id = ?, empresa_id = ?, escritorio_uf = ?, gestor_uf = ? WHERE id = ?',
        [$papel, $uId, $eId, $esUf, $gUf, $usuarioId]
    );
    registrar_auditoria($pdo, 'iam.alterar_papel', (string) $u['email'], "Novo papel: $papel");
}

function registrar_auditoria(PDO $pdo, string $acao, string $entidade, string $detalhes, ?string $email = null, ?string $papelAtor = null): void
{
    $atorEmail = $email ?? email_usuario() ?? 'sistema@dozehoras.demo';
    $atorPapel = $papelAtor ?? papel() ?? 'sistema';
    $quando = function_exists('agora_br') ? agora_br() : date('Y-m-d H:i:s');
    executar(
        $pdo,
        'INSERT INTO auditoria (criado_em, usuario_email, papel, acao, entidade, detalhes) VALUES (?, ?, ?, ?, ?, ?)',
        [$quando, $atorEmail, $atorPapel, $acao, $entidade, $detalhes]
    );
}

function listar_auditoria(PDO $pdo, int $limite = 40): array
{
    return linhas($pdo, 'SELECT * FROM auditoria ORDER BY id DESC LIMIT ?', [$limite]);
}

/** Dados completos e hash determinístico de integridade para o Extrato Oficial da VEP. */
function extrato_vep(PDO $pdo, int $unidadeId, int $presoId): ?array
{
    $preso = preso_da_unidade($pdo, $unidadeId, $presoId);
    if (!$preso) return null;
    $unidade = linha($pdo, 'SELECT * FROM unidades WHERE id = ?', [$unidadeId]);
    $trilhas = progresso_trilhas($pdo, $presoId);
    $revogacoes = linhas($pdo, 'SELECT * FROM revogacoes WHERE preso_id = ? ORDER BY data, id', [$presoId]);
    $lancamentos = linhas($pdo, 'SELECT l.data, l.horas, t.nome AS trilha_nome FROM lancamentos l JOIN trilhas t ON t.id = l.trilha_id WHERE l.preso_id = ? AND l.estornado_em IS NULL ORDER BY l.data, l.id', [$presoId]);
    $leituras = linhas($pdo, 'SELECT obra, data FROM leituras WHERE preso_id = ? AND estornado_em IS NULL ORDER BY data, id', [$presoId]);
    $residuoHoras = round(fmod((float) $preso['horas_validas'], 12.0), 1);
    $payload = json_encode([$preso['id'], $preso['horas_validas'], $preso['dias_liquidos'], $lancamentos, $revogacoes, $leituras]);
    $hash = 'EXT-' . strtoupper(substr(hash('sha256', (string) $payload), 0, 8));
    return [
        'preso' => $preso,
        'unidade' => $unidade,
        'trilhas' => $trilhas,
        'revogacoes' => $revogacoes,
        'lancamentos' => $lancamentos,
        'leituras' => $leituras,
        'residuo_horas' => $residuoHoras,
        'faltam_proximo_dia' => round(12.0 - $residuoHoras, 1),
        'codigo_extrato' => $hash,
    ];
}

/** Presos com opt-in e ≥1 certificado. Nunca expõe nome nem revogações. */
function vitrine(PDO $pdo, ?string $habilidade = null, ?string $uf = null): array
{
    $presos = linhas($pdo, 'SELECT p.id, p.codigo_perfil, p.saida, u.nome AS unidade_nome, u.uf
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
            'egressa' => $p['saida'] !== null,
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
    $preso = linha($pdo, 'SELECT p.id, p.nome_ficticio, p.saida, u.nome AS unidade_nome, u.contato, es.nome AS escritorio_nome, es.contato AS escritorio_contato
        FROM presos p JOIN unidades u ON u.id = p.unidade_id LEFT JOIN escritorios_sociais es ON es.uf = u.uf WHERE p.codigo_perfil = ?', [$codigoPerfil]);
    $int = linha($pdo, 'SELECT status FROM interesses WHERE empresa_id = ? AND preso_id = ?', [$empresaId, $preso['id']]);
    $status = $int['status'] ?? null;
    $perfil['certificados'] = linhas($pdo, 'SELECT t.nome AS trilha_nome, t.habilidade, c.horas, c.emitido_em, i.nome AS instituicao_nome
        FROM certificados c JOIN trilhas t ON t.id = c.trilha_id JOIN instituicoes i ON i.id = t.instituicao_id
        WHERE c.preso_id = ? ORDER BY c.emitido_em', [$preso['id']]);
    $perfil['em_formacao'] = em_formacao($pdo, (int) $preso['id']);
    $perfil['especializacoes'] = especializacoes_do_preso($pdo, (int) $preso['id']);
    $perfil['interesse_status'] = $status;
    // Depois da saída, quem acompanha a pessoa é o Escritório Social do estado, não mais a unidade.
    $egressa = $preso['saida'] !== null && $preso['escritorio_nome'] !== null;
    $perfil['identidade'] = in_array($status, ['aceito', 'contratado'], true)
        ? [
            'nome' => $preso['nome_ficticio'],
            'canal' => $egressa ? $preso['escritorio_nome'] : $preso['unidade_nome'],
            'contato' => $egressa ? $preso['escritorio_contato'] : $preso['contato'],
        ]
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
    registrar_auditoria($pdo, 'interesse.manifestar', $codigoPerfil, "Empresa #$empresaId manifestou interesse");
}

function interesses_pendentes(PDO $pdo, int $unidadeId): array
{
    return linhas($pdo, "SELECT i.id, i.criado_em, e.nome AS empresa_nome, e.setor, p.nome_ficticio, p.codigo_perfil, p.saida, es.nome AS escritorio_nome
        FROM interesses i JOIN empresas e ON e.id = i.empresa_id JOIN presos p ON p.id = i.preso_id
        JOIN unidades u ON u.id = p.unidade_id LEFT JOIN escritorios_sociais es ON es.uf = u.uf
        WHERE p.unidade_id = ? AND i.status = 'pendente' ORDER BY i.id", [$unidadeId]);
}

function responder_interesse(PDO $pdo, int $unidadeId, int $interesseId, bool $aceito, string $agora): void
{
    $ok = linha($pdo, "SELECT i.id, i.empresa_id, p.codigo_perfil FROM interesses i JOIN presos p ON p.id = i.preso_id
        WHERE i.id = ? AND p.unidade_id = ? AND i.status = 'pendente'", [$interesseId, $unidadeId]);
    if (!$ok) throw new DomainException('Interesse não encontrado ou já respondido.');
    executar($pdo, 'UPDATE interesses SET status = ?, respondido_em = ? WHERE id = ?', [$aceito ? 'aceito' : 'recusado', $agora, $interesseId]);
    registrar_auditoria($pdo, 'interesse.responder', $ok['codigo_perfil'], 'Empresa #' . $ok['empresa_id'] . ': ' . ($aceito ? 'contato autorizado pela pessoa' : 'contato recusado pela pessoa'));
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
            $estados[$u['uf']]['dias_remidos'] += $r['dias_liquidos'];
            $estados[$u['uf']]['certificados'] += $r['certificados'];
        }
    }
    $int = linha($pdo, "SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN status IN ('aceito', 'contratado') THEN 1 ELSE 0 END), 0) AS a,
        COALESCE(SUM(CASE WHEN status = 'contratado' THEN 1 ELSE 0 END), 0) AS c FROM interesses");
    return [
        'estados' => $estados,
        'total' => [
            'estados_participantes' => count($estados),
            'horas' => (float) array_sum(array_column($estados, 'horas')),
            'dias_remidos' => array_sum(array_column($estados, 'dias_remidos')),
            'certificados' => array_sum(array_column($estados, 'certificados')),
            'interesses' => (int) $int['n'],
            'aceitos' => (int) $int['a'],
            'contratados' => (int) $int['c'],
        ],
    ];
}

/** Relatório do mês para a VEP: horas e dias do mês por pessoa, mais o saldo acumulado. */
function relatorio_mensal(PDO $pdo, int $unidadeId, string $mes): array
{
    if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $mes)) throw new DomainException('Mês inválido.');
    $inicio = $mes . '-01';
    $fim = date('Y-m-t', strtotime($inicio));
    $antes = date('Y-m-d', strtotime($inicio . ' -1 day'));
    $linhas = [];
    $totais = ['horas_mes' => 0.0, 'obras_mes' => 0, 'dias_mes' => 0, 'revogados_mes' => 0, 'dias_saldo' => 0];
    foreach (presos_da_unidade($pdo, $unidadeId) as $p) {
        $lancs = lancamentos_do_preso($pdo, (int) $p['id']);
        $hFim = horas_validas_total($lancs, $fim);
        $hAntes = horas_validas_total($lancs, $antes);
        $obrasFim = count(datas_de_leitura($pdo, (int) $p['id'], $fim));
        $obrasAntes = count(datas_de_leitura($pdo, (int) $p['id'], $antes));
        $remFim = dias_remidos($hFim) + dias_por_leitura($obrasFim);
        $remAntes = dias_remidos($hAntes) + dias_por_leitura($obrasAntes);
        $revMes = (int) linha($pdo, 'SELECT COALESCE(SUM(dias), 0) AS d FROM revogacoes WHERE preso_id = ? AND data BETWEEN ? AND ?', [$p['id'], $inicio, $fim])['d'];
        $revAte = (int) linha($pdo, 'SELECT COALESCE(SUM(dias), 0) AS d FROM revogacoes WHERE preso_id = ? AND data <= ?', [$p['id'], $fim])['d'];
        $l = [
            'nome' => $p['nome_ficticio'],
            'codigo_perfil' => $p['codigo_perfil'],
            'horas_mes' => round($hFim - $hAntes, 1),
            'obras_mes' => $obrasFim - $obrasAntes,
            'dias_mes' => $remFim - $remAntes,
            'revogados_mes' => $revMes,
            'dias_saldo' => $remFim - $revAte,
            'certificados_mes' => (int) linha($pdo, 'SELECT COUNT(*) AS n FROM certificados WHERE preso_id = ? AND emitido_em BETWEEN ? AND ?', [$p['id'], $inicio, $fim])['n'],
        ];
        foreach ($totais as $k => $_) $totais[$k] += $l[$k];
        $linhas[] = $l;
    }
    $codigo = 'REL-' . strtoupper(substr(hash('sha256', json_encode([$unidadeId, $mes, $linhas])), 0, 8));
    return ['mes' => $mes, 'inicio' => $inicio, 'fim' => $fim, 'linhas' => $linhas, 'totais' => $totais, 'codigo' => $codigo];
}

/** Resposta da API pública de verificação: [status HTTP, corpo]. Nunca expõe nome nem perfil. */
function resposta_verificacao(PDO $pdo, string $codigo): array
{
    $codigo = strtoupper(trim($codigo));
    if (!preg_match('/^DH-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $codigo)) {
        return [400, ['valido' => false, 'erro' => 'Formato esperado: DH-XXXX-XXXX']];
    }
    $c = verificar_certificado($pdo, $codigo);
    if (!$c) return [404, ['valido' => false, 'codigo' => $codigo, 'erro' => 'Certificado não encontrado']];
    return [200, ['valido' => true, 'certificado' => [
        'codigo' => $c['codigo'],
        'trilha' => $c['trilha_nome'],
        'habilidade' => $c['habilidade'],
        'horas' => (int) $c['horas'],
        'instituicao' => $c['instituicao_nome'],
        'unidade' => $c['unidade_nome'],
        'uf' => $c['uf'],
        'emitido_em' => $c['emitido_em'],
    ], 'aviso' => 'Protótipo com dados fictícios.']];
}

const MODALIDADES = ['presencial' => 'Presencial', 'ead' => 'A distância (EAD)', 'leitura' => 'Remição pela leitura', 'hibrido' => 'Híbrido'];

function criar_trilha(PDO $pdo, string $nome, string $habilidade, int $carga, string $responsavel, string $conteudo, int $instituicaoId): int
{
    if (trim($nome) === '' || trim($habilidade) === '' || $carga < 12) throw new DomainException('Informe nome, habilidade e carga horária de ao menos 12h.');
    if (!linha($pdo, 'SELECT id FROM instituicoes WHERE id = ?', [$instituicaoId])) throw new DomainException('Instituição inválida.');
    executar($pdo, 'INSERT INTO trilhas (nome, habilidade, carga_horaria, responsavel, conteudo, instituicao_id) VALUES (?, ?, ?, ?, ?, ?)',
        [trim($nome), trim($habilidade), $carga, trim($responsavel), trim($conteudo), $instituicaoId]);
    $id = (int) $pdo->lastInsertId();
    registrar_auditoria($pdo, 'trilha.criar', "trilha#$id", trim($nome) . " ({$carga}h)");
    return $id;
}

function criar_oferta(PDO $pdo, int $unidadeId, int $trilhaId, string $modalidade, string $dias, string $horario, string $local, int $vagas, string $comoFunciona, ?string $uf = null): void
{
    if ($uf !== null && !linha($pdo, 'SELECT id FROM unidades WHERE id = ? AND uf = ?', [$unidadeId, $uf])) {
        throw new DomainException('Você só oferta cursos nas unidades do seu estado.');
    }
    if (!isset(MODALIDADES[$modalidade])) throw new DomainException('Modalidade inválida.');
    if ($vagas < 1 || trim($dias) === '' || trim($horario) === '') throw new DomainException('Informe dias, horário e vagas.');
    $t = linha($pdo, 'SELECT tipo, ativa FROM trilhas WHERE id = ?', [$trilhaId]) ?? throw new DomainException('Curso inválido.');
    if (!(int) $t['ativa']) throw new DomainException('Este curso está desativado. Reative-o antes de ofertar.');
    $tipo = $t['tipo'];
    if (($tipo === 'leitura') !== ($modalidade === 'leitura')) {
        throw new DomainException('A modalidade "leitura" é só para o projeto de remição pela leitura.');
    }
    if (linha($pdo, 'SELECT id FROM ofertas WHERE unidade_id = ? AND trilha_id = ?', [$unidadeId, $trilhaId])) {
        throw new DomainException('Este curso já é oferecido nesta unidade.');
    }
    executar($pdo, 'INSERT INTO ofertas (unidade_id, trilha_id, modalidade, dias, horario, local, vagas, como_funciona) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$unidadeId, $trilhaId, $modalidade, trim($dias), trim($horario), trim($local), $vagas, trim($comoFunciona)]);
    registrar_auditoria($pdo, 'oferta.criar', "unidade#$unidadeId", "Trilha #$trilhaId · $modalidade · " . trim($dias));
}

/** Catálogo público de cursos por unidade; conta só quem já tem horas na trilha, sem identificar ninguém. */
function cursos_oferecidos(PDO $pdo, ?string $uf = null): array
{
    $sql = 'SELECT o.*, t.nome AS trilha_nome, t.habilidade, t.carga_horaria, t.tipo, t.conteudo, t.responsavel, i.nome AS instituicao_nome,
            u.nome AS unidade_nome, u.uf, u.cidade,
            (SELECT COUNT(DISTINCT l.preso_id) FROM lancamentos l JOIN presos p ON p.id = l.preso_id
              WHERE l.trilha_id = o.trilha_id AND p.unidade_id = o.unidade_id AND l.estornado_em IS NULL) AS estudantes
        FROM ofertas o JOIN trilhas t ON t.id = o.trilha_id JOIN instituicoes i ON i.id = t.instituicao_id JOIN unidades u ON u.id = o.unidade_id
        WHERE t.ativa = 1';
    $p = [];
    if ($uf) { $sql .= ' AND u.uf = ?'; $p[] = $uf; }
    $linhas = linhas($pdo, $sql . ' ORDER BY u.uf, u.nome, t.nome', $p);
    foreach ($linhas as &$l) $l['estudantes'] = (int) $l['estudantes'];
    return $linhas;
}

/** Especialização: vários cursos de uma área; concluída quando a pessoa tem o certificado de todos. */
function criar_especializacao(PDO $pdo, string $nome, string $area, string $descricao, array $trilhaIds): int
{
    $ids = array_values(array_filter(array_unique(array_map('intval', $trilhaIds))));
    if (trim($nome) === '' || trim($area) === '') throw new DomainException('Informe nome e área da especialização.');
    if (count($ids) < 2) throw new DomainException('Uma especialização reúne ao menos 2 cursos.');
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    if ((int) linha($pdo, "SELECT COUNT(*) AS n FROM trilhas WHERE id IN ($marcas)", $ids)['n'] !== count($ids)) {
        throw new DomainException('Curso inválido na especialização.');
    }
    executar($pdo, 'INSERT INTO especializacoes (nome, area, descricao) VALUES (?, ?, ?)', [trim($nome), trim($area), trim($descricao)]);
    $id = (int) $pdo->lastInsertId();
    foreach ($ids as $ordem => $t) {
        executar($pdo, 'INSERT INTO especializacao_trilhas (especializacao_id, trilha_id, ordem) VALUES (?, ?, ?)', [$id, $t, $ordem + 1]);
    }
    registrar_auditoria($pdo, 'especializacao.criar', "especializacao#$id", trim($nome) . ' · ' . count($ids) . ' cursos');
    return $id;
}

function especializacoes(PDO $pdo): array
{
    $cursos = linhas($pdo, 'SELECT et.especializacao_id, t.id, t.nome, t.habilidade, t.carga_horaria
        FROM especializacao_trilhas et JOIN trilhas t ON t.id = et.trilha_id ORDER BY et.ordem');
    $lista = linhas($pdo, 'SELECT * FROM especializacoes ORDER BY area, nome');
    foreach ($lista as &$e) {
        $e['trilhas'] = array_values(array_filter($cursos, fn($t) => (int) $t['especializacao_id'] === (int) $e['id']));
        $e['carga_total'] = (int) array_sum(array_column($e['trilhas'], 'carga_horaria'));
    }
    return $lista;
}

/** Só as especializações em que a pessoa já estudou algum curso, com quantos certificados tem. */
function especializacoes_do_preso(PDO $pdo, int $presoId): array
{
    $cert = array_map('intval', array_column(linhas($pdo, 'SELECT trilha_id FROM certificados WHERE preso_id = ?', [$presoId]), 'trilha_id'));
    $estudou = array_map('intval', array_column(linhas($pdo, 'SELECT DISTINCT trilha_id FROM lancamentos WHERE preso_id = ? AND estornado_em IS NULL', [$presoId]), 'trilha_id'));
    $saida = [];
    foreach (especializacoes($pdo) as $e) {
        $ids = array_map('intval', array_column($e['trilhas'], 'id'));
        if (!array_intersect($ids, $estudou)) continue;
        $e['feitos'] = array_values(array_intersect($ids, $cert));
        $e['concluidas'] = count($e['feitos']);
        $e['total'] = count($ids);
        $e['completa'] = $e['concluidas'] === $e['total'];
        $saida[] = $e;
    }
    return $saida;
}

/** Res. CNJ 391/2021, art. 5º: a comissão validou o relatório de leitura; cada obra remite 4 dias. */
function registrar_leitura(PDO $pdo, int $unidadeId, int $presoId, string $obra, string $data, string $hoje): void
{
    exigir_presa(exigir_preso($pdo, $unidadeId, $presoId));
    if (!linha($pdo, "SELECT o.id FROM ofertas o JOIN trilhas t ON t.id = o.trilha_id WHERE o.unidade_id = ? AND t.tipo = 'leitura'", [$unidadeId])) {
        throw new DomainException('Esta unidade não oferece remição pela leitura.');
    }
    if ($erro = validar_leitura($obra, $data, datas_de_leitura($pdo, $presoId), $hoje)) {
        throw new DomainException($erro);
    }
    executar($pdo, 'INSERT INTO leituras (preso_id, obra, data, criado_em) VALUES (?, ?, ?, ?)', [$presoId, trim($obra), $data, $hoje]);
    registrar_auditoria($pdo, 'leitura.registrar', "preso#$presoId", trim($obra) . " · validada em $data");
}

/** A pessoa saiu: deixa de estudar na unidade e o contato com empresas passa ao Escritório Social do estado. */
function registrar_saida(PDO $pdo, int $unidadeId, int $presoId, string $data, string $hoje): void
{
    exigir_presa(exigir_preso($pdo, $unidadeId, $presoId));
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
    if (!$d || $d->format('Y-m-d') !== $data || $data > $hoje) throw new DomainException('Data de saída inválida.');
    executar($pdo, 'UPDATE presos SET saida = ? WHERE id = ?', [$data, $presoId]);
    registrar_auditoria($pdo, 'preso.saida', "preso#$presoId", "Saída em $data");
}

/** Só depois do aceite. Alimenta o indicador de impacto (interesse que virou emprego). */
function registrar_contratacao(PDO $pdo, int $empresaId, string $codigoPerfil, string $hoje): void
{
    $int = linha($pdo, "SELECT i.id FROM interesses i JOIN presos p ON p.id = i.preso_id
        WHERE i.empresa_id = ? AND p.codigo_perfil = ? AND i.status = 'aceito'", [$empresaId, $codigoPerfil])
        ?? throw new DomainException('Só é possível registrar contratação depois que a pessoa aceita o contato.');
    executar($pdo, "UPDATE interesses SET status = 'contratado', contratado_em = ? WHERE id = ?", [$hoje, $int['id']]);
    registrar_auditoria($pdo, 'interesse.contratar', $codigoPerfil, "Empresa #$empresaId registrou a contratação");
}

/** Cota do Decreto 9.450/2018 para a empresa e quantas pessoas ela já contratou pelo Doze Horas. */
function painel_pnat(PDO $pdo, int $empresaId): array
{
    $e = linha($pdo, 'SELECT contrato_federal, postos_contrato FROM empresas WHERE id = ?', [$empresaId]);
    $postos = $e && $e['contrato_federal'] ? (int) $e['postos_contrato'] : 0;
    return [
        'contrato_federal' => $postos > 0,
        'postos' => $postos,
        'percentual' => percentual_pnat($postos),
        'cota' => cota_pnat($postos),
        'contratados' => (int) linha($pdo, "SELECT COUNT(*) AS n FROM interesses WHERE empresa_id = ? AND status = 'contratado'", [$empresaId])['n'],
    ];
}

/** Pessoas egressas (com data de saída) oriundas de unidades da UF do Escritório Social. */
function egressos_do_escritorio(PDO $pdo, string $uf): array
{
    $presos = linhas($pdo, 'SELECT p.*, u.nome AS unidade_nome, u.cidade AS unidade_cidade
        FROM presos p JOIN unidades u ON u.id = p.unidade_id
        WHERE u.uf = ? AND p.saida IS NOT NULL
        ORDER BY p.saida DESC, p.nome_ficticio', [$uf]);
    $out = [];
    foreach ($presos as $p) {
        $r = resumo_preso($pdo, $p);
        $ints = linhas($pdo, 'SELECT status FROM interesses WHERE preso_id = ?', [$p['id']]);
        $statuses = array_column($ints, 'status');
        $situacao = match (true) {
            in_array('contratado', $statuses, true) => 'contratado',
            in_array('aceito', $statuses, true) => 'aceito',
            in_array('pendente', $statuses, true) => 'pendente',
            default => null,
        };
        $horasCert = (int) linha($pdo, 'SELECT COALESCE(SUM(horas), 0) AS s FROM certificados WHERE preso_id = ?', [$p['id']])['s'];
        $r['unidade_nome'] = $p['unidade_nome'];
        $r['unidade_cidade'] = $p['unidade_cidade'];
        $r['horas_certificadas'] = $horasCert;
        $r['situacao_emprego'] = $situacao;
        $r['interesses_pendentes'] = count(array_filter($statuses, fn($s) => $s === 'pendente'));
        $out[] = $r;
    }
    return $out;
}

/** Ficha de uma pessoa egressa da UF do Escritório Social (retorna null se ainda presa ou de outra UF). */
function egresso_do_escritorio(PDO $pdo, string $uf, int $presoId): ?array
{
    $p = linha($pdo, 'SELECT p.*, u.nome AS unidade_nome, u.cidade AS unidade_cidade, u.uf
        FROM presos p JOIN unidades u ON u.id = p.unidade_id
        WHERE p.id = ? AND u.uf = ? AND p.saida IS NOT NULL', [$presoId, $uf]);
    if (!$p) return null;
    $r = resumo_preso($pdo, $p);
    $r['unidade_nome'] = $p['unidade_nome'];
    $r['unidade_cidade'] = $p['unidade_cidade'];
    $r['uf'] = $p['uf'];
    $r['horas_certificadas'] = (int) linha($pdo, 'SELECT COALESCE(SUM(horas), 0) AS s FROM certificados WHERE preso_id = ?', [$presoId])['s'];
    return $r;
}

function interesses_pendentes_escritorio(PDO $pdo, string $uf): array
{
    return linhas($pdo, "SELECT i.id, i.criado_em, i.status, e.nome AS empresa_nome, e.setor,
            p.id AS preso_id, p.nome_ficticio, p.codigo_perfil, p.saida, u.nome AS unidade_nome
        FROM interesses i JOIN empresas e ON e.id = i.empresa_id JOIN presos p ON p.id = i.preso_id JOIN unidades u ON u.id = p.unidade_id
        WHERE u.uf = ? AND p.saida IS NOT NULL AND i.status = 'pendente'
        ORDER BY i.id", [$uf]);
}

function interesses_do_escritorio(PDO $pdo, string $uf): array
{
    return linhas($pdo, "SELECT i.id, i.criado_em, i.respondido_em, i.contratado_em, i.status, e.nome AS empresa_nome, e.setor,
            p.id AS preso_id, p.nome_ficticio, p.codigo_perfil, p.saida, u.nome AS unidade_nome
        FROM interesses i JOIN empresas e ON e.id = i.empresa_id JOIN presos p ON p.id = i.preso_id JOIN unidades u ON u.id = p.unidade_id
        WHERE u.uf = ? AND p.saida IS NOT NULL
        ORDER BY CASE i.status WHEN 'pendente' THEN 1 WHEN 'aceito' THEN 2 WHEN 'contratado' THEN 3 ELSE 4 END, i.id DESC", [$uf]);
}

function responder_interesse_escritorio(PDO $pdo, string $uf, int $interesseId, bool $aceito, string $agora): void
{
    $ok = linha($pdo, "SELECT i.id, p.codigo_perfil FROM interesses i JOIN presos p ON p.id = i.preso_id JOIN unidades u ON u.id = p.unidade_id
        WHERE i.id = ? AND u.uf = ? AND p.saida IS NOT NULL AND i.status = 'pendente'", [$interesseId, $uf]);
    if (!$ok) throw new DomainException('Interesse não encontrado ou já respondido.');
    executar($pdo, 'UPDATE interesses SET status = ?, respondido_em = ? WHERE id = ?', [$aceito ? 'aceito' : 'recusado', $agora, $interesseId]);
    registrar_auditoria($pdo, 'interesse.responder', (string) $ok['codigo_perfil'], $aceito ? "Escritório Social ($uf): contato autorizado pela pessoa egressa" : "Escritório Social ($uf): contato recusado pela pessoa egressa");
}

function definir_opt_in_escritorio(PDO $pdo, string $uf, int $presoId, bool $sim): void
{
    $p = egresso_do_escritorio($pdo, $uf, $presoId);
    if (!$p) throw new DomainException('Pessoa egressa não encontrada neste Escritório Social.');
    executar($pdo, 'UPDATE presos SET opt_in_vitrine = ? WHERE id = ?', [$sim ? 1 : 0, $presoId]);
    registrar_auditoria($pdo, 'vitrine.opt_in', $p['codigo_perfil'], $sim ? "Escritório Social ($uf): autorizou perfil na vitrine" : "Escritório Social ($uf): retirou perfil da vitrine");
}

/**
 * Corrige um registro errado sem apagar: o lançamento de horas (h:ID) ou o livro (l:ID) fica marcado como
 * estornado, com motivo, sai do cálculo da remição e continua no histórico e na auditoria.
 */
function estornar_registro(PDO $pdo, int $unidadeId, int $presoId, string $ref, string $motivo, string $hoje): void
{
    exigir_preso($pdo, $unidadeId, $presoId);
    $motivo = trim(preg_replace('/\s+/', ' ', $motivo) ?? '');
    if (mb_strlen($motivo) < 5) throw new DomainException('Explique o motivo do estorno (pelo menos 5 caracteres).');
    if (!preg_match('/^([hl]):(\d+)$/', $ref, $m)) throw new DomainException('Escolha o registro que será estornado.');
    [$tabela, $id] = [$m[1] === 'h' ? 'lancamentos' : 'leituras', (int) $m[2]];
    $reg = linha($pdo, "SELECT * FROM $tabela WHERE id = ? AND preso_id = ? AND estornado_em IS NULL", [$id, $presoId])
        ?? throw new DomainException('Registro não encontrado ou já estornado.');
    if ($tabela === 'lancamentos' && linha($pdo, 'SELECT id FROM certificados WHERE preso_id = ? AND trilha_id = ?', [$presoId, $reg['trilha_id']])) {
        throw new DomainException('Esse curso já tem certificado emitido. As horas dele não podem ser estornadas.');
    }
    $pdo->beginTransaction();
    executar($pdo, "UPDATE $tabela SET estornado_em = ?, estorno_motivo = ? WHERE id = ?", [$hoje, $motivo, $id]);
    $r = resumo_preso($pdo, linha($pdo, 'SELECT * FROM presos WHERE id = ?', [$presoId]));
    if ($r['dias_revogados'] > intdiv($r['dias_remidos'], 3)) {
        $pdo->rollBack();
        throw new DomainException('O estorno deixaria a falta grave acima de 1/3 do tempo remido (LEP art. 127). Fale com a VEP antes.');
    }
    $o_que = $tabela === 'lancamentos' ? sprintf('%.1fh em %s', $reg['horas'], $reg['data']) : 'Livro "' . $reg['obra'] . '"';
    registrar_auditoria($pdo, $tabela === 'lancamentos' ? 'horas.estornar' : 'leitura.estornar', "preso#$presoId", "$o_que estornado: $motivo");
    $pdo->commit();
}

/** Desativa ou reativa um curso. Desativado, sai do catálogo e não recebe lançamentos; certificados seguem válidos. */
function definir_trilha_ativa(PDO $pdo, int $trilhaId, bool $ativa, ?string $uf = null): void
{
    $t = linha($pdo, 'SELECT nome FROM trilhas WHERE id = ?', [$trilhaId]) ?? throw new DomainException('Curso inexistente.');
    // Gestor estadual não tira do ar um curso que outro estado ainda oferece: ele encerra só a oferta do seu estado.
    if ($uf !== null && !$ativa && linha($pdo, 'SELECT o.id FROM ofertas o JOIN unidades u ON u.id = o.unidade_id WHERE o.trilha_id = ? AND u.uf <> ?', [$trilhaId, $uf])) {
        throw new DomainException('Outro estado ainda oferece este curso. Encerre só as ofertas das suas unidades.');
    }
    executar($pdo, 'UPDATE trilhas SET ativa = ? WHERE id = ?', [$ativa ? 1 : 0, $trilhaId]);
    registrar_auditoria($pdo, $ativa ? 'curso.reativar' : 'curso.desativar', "trilha#$trilhaId", $t['nome']);
}

/** A unidade deixa de oferecer o curso. As horas já lançadas e os certificados continuam valendo. */
function encerrar_oferta(PDO $pdo, int $ofertaId, ?string $uf = null): void
{
    $o = linha($pdo, 'SELECT o.unidade_id, t.nome FROM ofertas o JOIN trilhas t ON t.id = o.trilha_id JOIN unidades u ON u.id = o.unidade_id
        WHERE o.id = ? AND (? IS NULL OR u.uf = ?)', [$ofertaId, $uf, $uf])
        ?? throw new DomainException('Oferta não encontrada nas unidades do seu estado.');
    executar($pdo, 'DELETE FROM ofertas WHERE id = ?', [$ofertaId]);
    registrar_auditoria($pdo, 'oferta.encerrar', 'unidade#' . $o['unidade_id'], $o['nome']);
}

/** LGPD (art. 37): consentimentos, respostas a empresas e cada vez que uma empresa viu a identidade da pessoa. */
function historico_consentimento(PDO $pdo, string $codigoPerfil, int $limite = 15): array
{
    return linhas($pdo, "SELECT criado_em, usuario_email, papel, acao, detalhes FROM auditoria
        WHERE entidade = ? AND acao IN ('vitrine.opt_in', 'interesse.manifestar', 'interesse.responder', 'interesse.contratar', 'identidade.consultar')
        ORDER BY id DESC LIMIT $limite", [$codigoPerfil]);
}
