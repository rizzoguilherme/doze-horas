<?php
declare(strict_types=1);

const HOJE = '2026-12-20';

/** 2 unidades, 1 instituição, 1 trilha de 12h, 1 empresa, 1 preso por unidade. */
function cenario(PDO $pdo): array
{
    $pdo->exec("INSERT INTO instituicoes (id, nome) VALUES (1, 'Escola Técnica Fictícia Delta')");
    $pdo->exec("INSERT INTO unidades (id, nome, uf, cidade, contato) VALUES
        (1, 'Unidade Prisional Fictícia Alfa', 'RJ', 'Rio de Janeiro', 'contato.alfa@exemplo.invalid'),
        (2, 'Unidade Prisional Fictícia Beta', 'MG', 'Belo Horizonte', 'contato.beta@exemplo.invalid')");
    $pdo->exec("INSERT INTO trilhas (id, nome, habilidade, carga_horaria, responsavel, conteudo, instituicao_id)
        VALUES (1, 'Elétrica predial', 'Elétrica', 12, 'Educador(a) Fictício(a)', 'Instalações básicas.', 1)");
    $pdo->exec("INSERT INTO empresas (id, nome, setor) VALUES (1, 'Construtora Fictícia Aurora', 'construção')");
    $pdo->exec("INSERT INTO presos (id, unidade_id, nome_ficticio, codigo_perfil, opt_in_vitrine) VALUES
        (1, 1, 'Joaquim Fictício Almeida', 'P-AAAA', 0),
        (2, 2, 'Benedito Fictício Souza', 'P-BBBB', 0)");
    return ['unidadeA' => 1, 'unidadeB' => 2, 'trilha' => 1, 'empresa' => 1, 'presoA' => 1, 'presoB' => 2];
}

function lancar_dias(PDO $pdo, array $c, int $dias): void
{
    for ($d = 1; $d <= $dias; $d++) {
        lancar_horas($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], sprintf('2026-11-%02d', $d), 4, HOJE);
    }
}

function test_fluxo_principal(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    $prog = progresso_trilhas($pdo, $c['presoA']);
    eq(true, $prog[0]['concluida'], 'trilha concluída');
    $codigo = emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    $v = verificar_certificado($pdo, $codigo);
    eq(12, $v['horas'], 'horas no certificado');
    eq(false, array_key_exists('nome_ficticio', $v), 'sem nome');
    eq(false, array_key_exists('codigo_perfil', $v), 'sem perfil');
    eq(0, count(vitrine($pdo)), 'sem opt-in não aparece');
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    eq(1, count(vitrine($pdo)), 'vitrine');
    manifestar_interesse($pdo, $c['empresa'], 'P-AAAA', HOJE);
    $p = perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA');
    eq('pendente', $p['interesse_status']);
    eq(null, $p['identidade']);
    $int = interesses_pendentes($pdo, $c['unidadeA']);
    eq(1, count($int), 'pendentes');
    responder_interesse($pdo, $c['unidadeA'], (int) $int[0]['id'], true, HOJE);
    $p = perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA');
    eq('aceito', $p['interesse_status']);
    eq('Joaquim Fictício Almeida', $p['identidade']['nome']);
    eq('contato.alfa@exemplo.invalid', $p['identidade']['unidade_contato']);
}

function test_lancamento_estoura_dia(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_horas($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], '2026-11-01', 3, HOJE);
    lanca(fn() => lancar_horas($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], '2026-11-01', 2, HOJE), DomainException::class);
    eq(1, (int) $pdo->query('SELECT COUNT(*) FROM lancamentos')->fetchColumn());
}

function test_revogacao_acima_de_um_terco(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 9); // 36h válidas = 3 dias remidos
    lanca(fn() => registrar_revogacao($pdo, $c['unidadeA'], $c['presoA'], '0000000-00.2026.8.00.0000', '2026-12-01', 2), DomainException::class);
    registrar_revogacao($pdo, $c['unidadeA'], $c['presoA'], '0000000-00.2026.8.00.0000', '2026-12-01', 1);
    $p = preso_da_unidade($pdo, $c['unidadeA'], $c['presoA']);
    eq(3, $p['dias_remidos']);
    eq(1, $p['dias_revogados']);
    eq(2, $p['dias_liquidos']);
}

function test_revogacao_conta_remidos_ate_a_data(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 9); // lançamentos de 01 a 09/11
    // Em 03/11 só havia 12h = 1 dia remido → 1/3 de 1 = 0
    lanca(fn() => registrar_revogacao($pdo, $c['unidadeA'], $c['presoA'], 'X', '2026-11-03', 1), DomainException::class);
}

function test_unidade_nao_ve_preso_de_outra(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    eq(null, preso_da_unidade($pdo, $c['unidadeA'], $c['presoB']));
    lanca(fn() => lancar_horas($pdo, $c['unidadeA'], $c['presoB'], $c['trilha'], '2026-11-01', 2, HOJE), DomainException::class);
    lanca(fn() => definir_opt_in($pdo, $c['unidadeA'], $c['presoB'], true), DomainException::class);
    eq(1, count(presos_da_unidade($pdo, $c['unidadeA'])));
}

function test_perfil_fora_da_vitrine(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    eq(null, perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA'), 'sem opt-in nem certificado');
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    eq(null, perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA'), 'opt-in sem certificado');
    eq(null, perfil_para_empresa($pdo, $c['empresa'], 'P-ZZZZ'), 'inexistente');
    lanca(fn() => manifestar_interesse($pdo, $c['empresa'], 'P-AAAA', HOJE), DomainException::class);
}

function test_recusado_nao_revela(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    manifestar_interesse($pdo, $c['empresa'], 'P-AAAA', HOJE);
    manifestar_interesse($pdo, $c['empresa'], 'P-AAAA', HOJE); // idempotente
    $int = interesses_pendentes($pdo, $c['unidadeA']);
    eq(1, count($int));
    eq([], interesses_pendentes($pdo, $c['unidadeB']), 'outra unidade não vê');
    lanca(fn() => responder_interesse($pdo, $c['unidadeB'], (int) $int[0]['id'], true, HOJE), DomainException::class);
    responder_interesse($pdo, $c['unidadeA'], (int) $int[0]['id'], false, HOJE);
    $p = perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA');
    eq('recusado', $p['interesse_status']);
    eq(null, $p['identidade']);
}

function test_verificar_codigo_invalido(): void
{
    $pdo = pdo_teste();
    cenario($pdo);
    eq(null, verificar_certificado($pdo, 'xx'));
    eq(null, verificar_certificado($pdo, 'DH-AAAA-AAAA'));
}

function test_certificado_sem_horas_suficientes(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 2); // 8h
    lanca(fn() => emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE), DomainException::class);
}

function test_certificado_duplicado(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    lanca(fn() => emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE), DomainException::class);
}

function test_revogacao_some_da_vitrine(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 9);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    registrar_revogacao($pdo, $c['unidadeA'], $c['presoA'], 'X', '2026-12-01', 1);
    $v = vitrine($pdo);
    eq(['codigo_perfil', 'unidade_nome', 'uf', 'habilidades', 'horas_certificadas', 'em_formacao'], array_keys($v[0]));
    eq(['Elétrica predial'], $v[0]['habilidades']);
    eq(12, $v[0]['horas_certificadas']);
    eq(1, count(vitrine($pdo, 'Elétrica')));
    eq(0, count(vitrine($pdo, 'Panificação')));
}

function test_vitrine_filtra_por_estado(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    eq(1, count(vitrine($pdo, null, 'RJ')), 'estado da unidade');
    eq(0, count(vitrine($pdo, null, 'MG')), 'outro estado');
    eq(1, count(vitrine($pdo, 'Elétrica', 'RJ')), 'habilidade e estado juntos');
    eq(0, count(vitrine($pdo, 'Panificação', 'RJ')));
}

function test_totais_impacto(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    $t = totais_impacto($pdo);
    eq(2, $t['total']['estados_participantes']);
    eq(12.0, $t['total']['horas']);
    eq(1, $t['total']['dias_remidos']);
    eq(1, $t['total']['certificados']);
    eq(1, $t['estados']['RJ']['dias_remidos']);
    eq(0.0, $t['estados']['MG']['horas']);
}

function test_em_formacao_aparece_sem_certificar(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    $pdo->exec("INSERT INTO trilhas (id, nome, habilidade, carga_horaria, responsavel, conteudo, instituicao_id)
        VALUES (2, 'Programação web básica', 'Programação', 160, 'Educador(a) Fictício(a)', 'HTML e CSS.', 1)");
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    lancar_horas($pdo, $c['unidadeA'], $c['presoA'], 2, '2026-11-10', 4, HOJE);
    $v = vitrine($pdo);
    eq(['Programação web básica'], $v[0]['em_formacao'], 'card mostra trilha em andamento');
    eq(12, $v[0]['horas_certificadas'], 'horas em andamento não contam como certificadas');
    eq(0, count(vitrine($pdo, 'Programação')), 'filtro só por habilidade certificada');
    $p = perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA');
    eq([['trilha_nome' => 'Programação web básica', 'horas' => 4.0, 'carga' => 160]], $p['em_formacao']);
}
