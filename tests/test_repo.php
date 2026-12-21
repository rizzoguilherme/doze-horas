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
    $pdo->exec("INSERT INTO ofertas (unidade_id, trilha_id, modalidade, dias, horario, local, vagas, como_funciona) VALUES
        (1, 1, 'presencial', 'Seg', '08:00', 'Oficina', 10, 'Prática.'), (2, 1, 'presencial', 'Ter', '08:00', 'Oficina', 10, 'Prática.')");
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
    eq('contato.alfa@exemplo.invalid', $p['identidade']['contato']);
    eq('Unidade Prisional Fictícia Alfa', $p['identidade']['canal']);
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
    eq(['codigo_perfil', 'unidade_nome', 'uf', 'egressa', 'habilidades', 'horas_certificadas', 'em_formacao'], array_keys($v[0]));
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
    criar_oferta($pdo, $c['unidadeA'], 2, 'ead', 'Ter', '14:00', 'Sala', 10, 'Videoaulas.');
    lancar_horas($pdo, $c['unidadeA'], $c['presoA'], 2, '2026-11-10', 4, HOJE);
    $v = vitrine($pdo);
    eq(['Programação web básica'], $v[0]['em_formacao'], 'card mostra trilha em andamento');
    eq(12, $v[0]['horas_certificadas'], 'horas em andamento não contam como certificadas');
    eq(0, count(vitrine($pdo, 'Programação')), 'filtro só por habilidade certificada');
    $p = perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA');
    eq([['trilha_nome' => 'Programação web básica', 'horas' => 4.0, 'carga' => 160]], $p['em_formacao']);
}

function test_cadastrar_preso(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lanca(fn() => cadastrar_preso($pdo, $c['unidadeA'], 'AB'), DomainException::class);
    $novo = cadastrar_preso($pdo, $c['unidadeA'], 'Severino Fictício Costa', true);
    eq(true, (bool) preg_match('/^P-[A-Z0-9]{4}$/', $novo['codigo_perfil']), 'código P-XXXX');
    $p = preso_da_unidade($pdo, $c['unidadeA'], $novo['id']);
    eq('Severino Fictício Costa', $p['nome_ficticio']);
    eq(true, $p['opt_in_vitrine']);
    eq(null, preso_da_unidade($pdo, $c['unidadeB'], $novo['id']), 'isolado por unidade');
}

function test_iam_criar_autenticar_e_trocar_papel(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lanca(fn() => criar_usuario_iam($pdo, 'Dev', 'invalido', 'segredo1', 'dev', null, null), DomainException::class);
    lanca(fn() => criar_usuario_iam($pdo, 'Sem Unidade', 'u@dozehoras.demo', 'segredo1', 'unidade', null, null), DomainException::class);

    $id = criar_usuario_iam($pdo, 'Operador Novo', 'novo@dozehoras.demo', 'senha123', 'unidade', $c['unidadeA'], null);
    lanca(fn() => autenticar('novo@dozehoras.demo', 'errada', $pdo), DomainException::class);
    autenticar('novo@dozehoras.demo', 'senha123', $pdo);
    eq('unidade', papel());
    eq($c['unidadeA'], unidade_id());
    eq(null, empresa_id());

    atualizar_papel_usuario($pdo, $id, 'empresa', null, $c['empresa']);
    autenticar('novo@dozehoras.demo', 'senha123', $pdo);
    eq('empresa', papel());
    eq($c['empresa'], empresa_id());
    eq(null, unidade_id());

    atualizar_papel_usuario($pdo, $id, 'dev', null, null);
    autenticar('novo@dozehoras.demo', 'senha123', $pdo);
    eq('dev', papel());
    eq(true, pode('iam.alterar_papel'));
    eq(false, pode('horas.lancar'));
    sair();
}

function test_auditoria_e_extrato_vep(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 4); // 16h = 1 dia + 4h residual
    $ev = listar_auditoria($pdo, 10);
    eq(4, count($ev), '4 lançamentos auditados');
    eq('horas.lancar', $ev[0]['acao']);

    $ex = extrato_vep($pdo, $c['unidadeA'], $c['presoA']);
    eq(16.0, $ex['preso']['horas_validas']);
    eq(4.0, $ex['residuo_horas']);
    eq(8.0, $ex['faltam_proximo_dia']);
    eq(true, str_starts_with($ex['codigo_extrato'], 'EXT-'));
    eq(null, extrato_vep($pdo, $c['unidadeB'], $c['presoA']), 'isolamento por unidade no extrato');
}

function test_qr_code_svg_valido(): void
{
    $url = 'https://guilhermerizzo1796816728241.0541582.meusitehostgator.com.br/verificar.php?codigo=DH-H282-5TDS';
    $m = qr_matriz($url);
    $n = count($m);
    eq(true, $n >= 33 && ($n - 17) % 4 === 0, 'dimensão válida de QR ISO');
    // Verifica finder pattern no canto superior esquerdo (7x7)
    eq(true, $m[0][0] && $m[0][6] && $m[6][0] && $m[3][3] && !$m[1][1], 'finder pattern intacto');
    $svg = qr_svg($url);
    eq(true, str_contains($svg, '<svg') && str_contains($svg, 'viewBox='), 'SVG gerado');
}

function test_relatorio_mensal_separa_mes_e_unidade(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3); // 01 a 03/11, 4h cada = 12h = 1 dia
    lancar_horas($pdo, $c['unidadeB'], $c['presoB'], $c['trilha'], '2026-11-05', 4, HOJE);
    $r = relatorio_mensal($pdo, $c['unidadeA'], '2026-11');
    eq(1, count($r['linhas']), 'só pessoas da unidade');
    eq(12.0, $r['linhas'][0]['horas_mes'], 'horas no mês');
    eq(1, $r['linhas'][0]['dias_mes'], 'dias no mês');
    eq(1, $r['totais']['dias_mes'], 'total de dias');
    $dez = relatorio_mensal($pdo, $c['unidadeA'], '2026-12');
    eq(0.0, $dez['linhas'][0]['horas_mes'], 'nada lançado em dezembro');
    eq(1, $dez['linhas'][0]['dias_saldo'], 'saldo acumulado continua');
    eq(false, $r['codigo'] === $dez['codigo'], 'hash muda com o mês');
    lanca(fn() => relatorio_mensal($pdo, $c['unidadeA'], '2026-13'), DomainException::class);
}

function test_api_verificar_responde_sem_dados_pessoais(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    $codigo = emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    eq(400, resposta_verificacao($pdo, 'xyz')[0], 'formato inválido');
    eq(404, resposta_verificacao($pdo, 'DH-ZZZZ-ZZZZ')[0], 'não existe');
    [$status, $corpo] = resposta_verificacao($pdo, strtolower($codigo));
    eq(200, $status);
    eq(true, $corpo['valido']);
    eq(12, $corpo['certificado']['horas']);
    eq(false, str_contains(json_encode($corpo), 'Joaquim'), 'sem nome');
    eq(false, str_contains(json_encode($corpo), 'P-AAAA'), 'sem código de perfil');
}

function test_ofertas_de_curso_por_unidade(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    $pdo->exec('DELETE FROM ofertas');
    criar_oferta($pdo, $c['unidadeA'], $c['trilha'], 'presencial', 'Seg, Qua e Sex', '08:00-12:00', 'Sala 2', 20, 'Aulas práticas com bancada.');
    lanca(fn() => criar_oferta($pdo, $c['unidadeA'], $c['trilha'], 'ead', 'Ter', '14:00', 'Sala 1', 10, 'x'), DomainException::class);
    lanca(fn() => criar_oferta($pdo, $c['unidadeB'], $c['trilha'], 'teleporte', 'Ter', '14:00', 'Sala 1', 10, 'x'), DomainException::class);
    lancar_dias($pdo, $c, 1);
    $rj = cursos_oferecidos($pdo, 'RJ');
    eq(1, count($rj));
    eq('Sala 2', $rj[0]['local']);
    eq(1, $rj[0]['estudantes'], 'quem já tem horas na trilha');
    eq(0, count(cursos_oferecidos($pdo, 'MG')));
    $t = criar_trilha($pdo, 'Leitura dirigida', 'Leitura', 48, 'Mediador(a)', 'Resenha de obras.', 1);
    eq(true, $t > 1, 'nova trilha');
}

function test_especializacao_conclui_com_todos_os_cursos(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    $nr10 = criar_trilha($pdo, 'NR-10 e segurança', 'Elétrica', 12, 'Educador(a)', 'Segurança em eletricidade.', 1);
    lanca(fn() => criar_especializacao($pdo, 'Só um curso', 'Elétrica', '', [$nr10]), DomainException::class);
    lanca(fn() => criar_especializacao($pdo, 'Curso fantasma', 'Elétrica', '', [$nr10, 999]), DomainException::class);
    criar_especializacao($pdo, 'Eletricista instalador', 'Elétrica', 'Do quadro à NR-10.', [$c['trilha'], $nr10]);
    eq(['Elétrica predial', 'NR-10 e segurança'], array_column(especializacoes($pdo)[0]['trilhas'], 'nome'), 'ordem dos cursos');
    eq(24, especializacoes($pdo)[0]['carga_total']);

    eq([], especializacoes_do_preso($pdo, $c['presoA']), 'sem horas, nada a mostrar');
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    $e = especializacoes_do_preso($pdo, $c['presoA'])[0];
    eq([1, 2, false], [$e['concluidas'], $e['total'], $e['completa']]);

    criar_oferta($pdo, $c['unidadeA'], $nr10, 'presencial', 'Sex', '08:00', 'Sala', 10, 'Teoria.');
    for ($d = 10; $d <= 12; $d++) lancar_horas($pdo, $c['unidadeA'], $c['presoA'], $nr10, "2026-11-$d", 4, HOJE);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $nr10, HOJE);
    eq(true, especializacoes_do_preso($pdo, $c['presoA'])[0]['completa'], 'todos os certificados, especialização concluída');
    eq([], especializacoes_do_preso($pdo, $c['presoB']));
}

function test_lancamento_so_em_curso_da_unidade(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    $t = criar_trilha($pdo, 'Confeitaria básica', 'Confeitaria', 60, 'Educador(a)', 'Doces.', 1);
    lanca(fn() => lancar_horas($pdo, $c['unidadeA'], $c['presoA'], $t, '2026-11-01', 4, HOJE), DomainException::class);
    criar_oferta($pdo, $c['unidadeA'], $t, 'presencial', 'Sáb', '07:00', 'Cozinha', 10, 'Prática.');
    lancar_horas($pdo, $c['unidadeA'], $c['presoA'], $t, '2026-11-01', 4, HOJE);
    eq(4.0, (float) $pdo->query('SELECT SUM(horas) FROM lancamentos')->fetchColumn());
}

function cenario_leitura(PDO $pdo, array $c): void
{
    $pdo->exec("INSERT INTO trilhas (id, nome, habilidade, carga_horaria, tipo, responsavel, conteudo, instituicao_id)
        VALUES (9, 'Remição pela leitura', 'Leitura', 0, 'leitura', 'Comissão', 'Relatório de leitura.', 1)");
    criar_oferta($pdo, $c['unidadeA'], 9, 'leitura', 'Livre', 'Livre', 'Biblioteca', 30, 'Empréstimo e relatório.');
}

function test_leitura_remite_quatro_dias_por_obra(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lanca(fn() => registrar_leitura($pdo, $c['unidadeA'], $c['presoA'], 'Dom Casmurro', '2026-11-10', HOJE), DomainException::class);
    cenario_leitura($pdo, $c);
    lanca(fn() => lancar_horas($pdo, $c['unidadeA'], $c['presoA'], 9, '2026-11-01', 4, HOJE), DomainException::class);
    lanca(fn() => criar_oferta($pdo, $c['unidadeB'], 9, 'presencial', 'Seg', '08:00', 'Sala', 10, 'x'), DomainException::class);
    registrar_leitura($pdo, $c['unidadeA'], $c['presoA'], 'Dom Casmurro', '2026-11-10', HOJE);
    registrar_leitura($pdo, $c['unidadeA'], $c['presoA'], 'Vidas secas', '2026-12-10', HOJE);
    lancar_dias($pdo, $c, 3);
    $p = preso_da_unidade($pdo, $c['unidadeA'], $c['presoA']);
    eq([2, 8, 9], [$p['obras_lidas'], $p['dias_leitura'], $p['dias_remidos']], '2 obras = 8 dias, mais 12h = 1 dia');
    eq(false, in_array(9, array_map(fn($t) => (int) $t['trilha']['id'], progresso_trilhas($pdo, $c['presoA'])), true), 'leitura não é curso com carga');
    eq(1, max_revogavel(remidos_ate($pdo, $c['presoA'], '2026-11-15'), 0), 'até 15/11: 1 obra = 4 dias, 1/3 = 1');
    $rel = relatorio_mensal($pdo, $c['unidadeA'], '2026-12');
    eq([1, 4], [$rel['linhas'][0]['obras_mes'], $rel['linhas'][0]['dias_mes']]);
}

function test_saida_passa_contato_ao_escritorio_social(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    $pdo->exec("INSERT INTO escritorios_sociais (uf, nome, contato) VALUES ('RJ', 'Escritório Social Fictício RJ', 'es.rj@exemplo.invalid')");
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    lanca(fn() => registrar_saida($pdo, $c['unidadeA'], $c['presoA'], '2026-12-21', HOJE), DomainException::class);
    registrar_saida($pdo, $c['unidadeA'], $c['presoA'], '2026-12-05', HOJE);
    lanca(fn() => lancar_horas($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], '2026-12-06', 4, HOJE), DomainException::class);
    lanca(fn() => registrar_saida($pdo, $c['unidadeA'], $c['presoA'], '2026-12-06', HOJE), DomainException::class);
    eq(true, vitrine($pdo)[0]['egressa']);
    manifestar_interesse($pdo, $c['empresa'], 'P-AAAA', HOJE);
    responder_interesse($pdo, $c['unidadeA'], (int) interesses_pendentes($pdo, $c['unidadeA'])[0]['id'], true, HOJE);
    $id = perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA')['identidade'];
    eq(['Escritório Social Fictício RJ', 'es.rj@exemplo.invalid'], [$id['canal'], $id['contato']]);
}

function test_contratacao_e_cota_pnat(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    $pdo->exec('UPDATE empresas SET contrato_federal = 1, postos_contrato = 150 WHERE id = 1');
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    manifestar_interesse($pdo, $c['empresa'], 'P-AAAA', HOJE);
    lanca(fn() => registrar_contratacao($pdo, $c['empresa'], 'P-AAAA', HOJE), DomainException::class);
    responder_interesse($pdo, $c['unidadeA'], (int) interesses_pendentes($pdo, $c['unidadeA'])[0]['id'], true, HOJE);
    registrar_contratacao($pdo, $c['empresa'], 'P-AAAA', HOJE);
    eq('contratado', perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA')['interesse_status']);
    eq('Joaquim Fictício Almeida', perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA')['identidade']['nome'], 'contratado continua vendo o nome');
    eq(['contrato_federal' => true, 'postos' => 150, 'percentual' => 3, 'cota' => 5, 'contratados' => 1], painel_pnat($pdo, $c['empresa']));
    eq([1, 1], [totais_impacto($pdo)['total']['aceitos'], totais_impacto($pdo)['total']['contratados']]);
}

function test_escritorio_social_login_e_acompanhamento(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    $pdo->exec("INSERT INTO escritorios_sociais (uf, nome, contato) VALUES
        ('RJ', 'Escritório Social Fictício RJ', 'es.rj@exemplo.invalid'),
        ('MG', 'Escritório Social Fictício MG', 'es.mg@exemplo.invalid')");

    lanca(fn() => criar_usuario_iam($pdo, 'ES Inválido', 'esx@dozehoras.demo', 'senha123', 'escritorio', null, null, 'ZZ'), DomainException::class);
    $uid = criar_usuario_iam($pdo, 'Equipe ES RJ', 'es.rj@dozehoras.demo', 'senha123', 'escritorio', null, null, 'RJ');
    autenticar('es.rj@dozehoras.demo', 'senha123', $pdo);
    eq('escritorio', papel());
    eq('RJ', escritorio_uf());
    eq(null, unidade_id());
    eq(null, empresa_id());
    eq('escritorio/index.php', destino_inicial(papel()));
    eq(true, pode('egresso.acompanhar'));
    eq(false, pode('horas.lancar'));

    // Enquanto presa, a pessoa não aparece no Escritório Social.
    eq([], egressos_do_escritorio($pdo, 'RJ'), 'sem egressas antes da saída');
    eq(null, egresso_do_escritorio($pdo, 'RJ', $c['presoA']));

    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    registrar_saida($pdo, $c['unidadeA'], $c['presoA'], '2026-12-05', HOJE);

    $egRJ = egressos_do_escritorio($pdo, 'RJ');
    eq(1, count($egRJ), 'egressa aparece no Escritório Social do próprio estado');
    eq([], egressos_do_escritorio($pdo, 'MG'), 'isolamento por UF');

    // Escritório de outra UF não altera opt-in nem responde interesse.
    lanca(fn() => definir_opt_in_escritorio($pdo, 'MG', $c['presoA'], false), DomainException::class);
    definir_opt_in_escritorio($pdo, 'RJ', $c['presoA'], false);
    eq(false, egresso_do_escritorio($pdo, 'RJ', $c['presoA'])['opt_in_vitrine']);
    definir_opt_in_escritorio($pdo, 'RJ', $c['presoA'], true);

    manifestar_interesse($pdo, $c['empresa'], 'P-AAAA', HOJE);
    $pend = interesses_pendentes_escritorio($pdo, 'RJ');
    eq(1, count($pend));
    eq([], interesses_pendentes_escritorio($pdo, 'MG'));
    lanca(fn() => responder_interesse_escritorio($pdo, 'MG', (int) $pend[0]['id'], true, HOJE), DomainException::class);
    responder_interesse_escritorio($pdo, 'RJ', (int) $pend[0]['id'], true, HOJE);

    $perfil = perfil_para_empresa($pdo, $c['empresa'], 'P-AAAA');
    eq('aceito', $perfil['interesse_status']);
    eq(['Escritório Social Fictício RJ', 'es.rj@exemplo.invalid'], [$perfil['identidade']['canal'], $perfil['identidade']['contato']]);

    atualizar_papel_usuario($pdo, $uid, 'escritorio', null, null, 'MG');
    autenticar('es.rj@dozehoras.demo', 'senha123', $pdo);
    eq('MG', escritorio_uf());
    sair();
}

function test_estorno_tira_do_calculo_e_guarda_historico(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    $id = (int) $pdo->query('SELECT MAX(id) FROM lancamentos')->fetchColumn();
    lanca(fn() => estornar_registro($pdo, $c['unidadeA'], $c['presoA'], "h:$id", 'ok', HOJE), DomainException::class);
    lanca(fn() => estornar_registro($pdo, $c['unidadeB'], $c['presoA'], "h:$id", 'Pessoa errada', HOJE), DomainException::class);
    estornar_registro($pdo, $c['unidadeA'], $c['presoA'], "h:$id", 'Lançado na pessoa errada', HOJE);
    $r = resumo_preso($pdo, linha($pdo, 'SELECT * FROM presos WHERE id = ?', [$c['presoA']]));
    eq(8.0, $r['horas_validas'], 'estornado sai do cálculo');
    eq(3, (int) $pdo->query('SELECT COUNT(*) FROM lancamentos')->fetchColumn(), 'registro continua no banco');
    eq('horas.estornar', $pdo->query('SELECT acao FROM auditoria ORDER BY id DESC LIMIT 1')->fetchColumn());
    lanca(fn() => estornar_registro($pdo, $c['unidadeA'], $c['presoA'], "h:$id", 'De novo', HOJE), DomainException::class);
    // Depois do estorno, o dia volta a aceitar 4h.
    lancar_horas($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], '2026-11-03', 4, HOJE);
}

function test_estorno_bloqueado_com_certificado_ou_falta_grave(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    lanca(fn() => estornar_registro($pdo, $c['unidadeA'], $c['presoA'], 'h:1', 'Erro de digitação', HOJE), DomainException::class);

    cenario_leitura($pdo, $c);
    registrar_leitura($pdo, $c['unidadeA'], $c['presoA'], 'Dom Casmurro', '2026-11-10', HOJE);
    registrar_revogacao($pdo, $c['unidadeA'], $c['presoA'], '0001', '2026-11-20', 1);
    $leitura = (int) $pdo->query('SELECT id FROM leituras')->fetchColumn();
    // 5 dias remidos, 1 revogado: sem o livro sobra 1 dia, e 1 revogado passaria de 1/3.
    lanca(fn() => estornar_registro($pdo, $c['unidadeA'], $c['presoA'], "l:$leitura", 'Relatório não validado', HOJE), DomainException::class);
    eq(null, $pdo->query('SELECT estornado_em FROM leituras')->fetchColumn(), 'rollback mantém o livro');
}

function test_curso_desativado_some_do_catalogo_e_nao_recebe_horas(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    $codigo = emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_trilha_ativa($pdo, $c['trilha'], false);
    eq(0, count(cursos_oferecidos($pdo)), 'fora do catálogo');
    lanca(fn() => lancar_horas($pdo, $c['unidadeB'], $c['presoB'], $c['trilha'], '2026-11-01', 4, HOJE), DomainException::class);
    eq(true, verificar_certificado($pdo, $codigo) !== null, 'certificado segue verificável');
    definir_trilha_ativa($pdo, $c['trilha'], true);
    eq(2, count(cursos_oferecidos($pdo)), 'reativado');
    $oferta = (int) $pdo->query('SELECT id FROM ofertas WHERE unidade_id = 2')->fetchColumn();
    encerrar_oferta($pdo, $oferta);
    lanca(fn() => lancar_horas($pdo, $c['unidadeB'], $c['presoB'], $c['trilha'], '2026-11-01', 4, HOJE), DomainException::class);
}

function test_atualizar_esquema_preserva_dados(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 2);
    $pdo->exec('ALTER TABLE lancamentos DROP COLUMN estornado_em');
    $pdo->exec('ALTER TABLE leituras DROP COLUMN estornado_em');
    $pdo->exec('ALTER TABLE usuarios DROP COLUMN gestor_uf'); // sentinela: a coluna mais nova
    atualizar_esquema($pdo);
    eq(true, tem_coluna($pdo, 'lancamentos', 'estornado_em'), 'coluna recriada');
    eq(2, (int) $pdo->query('SELECT COUNT(*) FROM lancamentos')->fetchColumn(), 'lançamentos preservados');
}

function test_matriz_iam_cobre_permissoes_usadas_nas_telas(): void
{
    $usadas = [];
    foreach (glob(APP_ROOT . '/public/{,*/}*.php', GLOB_BRACE) as $f) {
        preg_match_all("/'([a-z_]+\\.[a-z_]+)'/", (string) file_get_contents($f), $m);
        if (str_contains((string) file_get_contents($f), 'exigir_permissao')) $usadas = array_merge($usadas, $m[1]);
    }
    $todas = array_merge(...array_column(permissoes_iam(), 'permissoes'));
    $faltando = array_diff(array_unique(array_filter($usadas, fn($p) => preg_match('/^[a-z_]+\.(?!php$)[a-z_]+$/', $p) && $p !== 'acao.desconhecida')), $todas);
    eq([], array_values($faltando), 'permissão usada sem estar na matriz');
}

function test_gestor_so_mexe_nas_unidades_do_estado(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    $id = criar_usuario_iam($pdo, 'Secretaria RJ', 'gestor.rj@exemplo.invalid', 'segredo1', 'gestor', null, null, 'RJ');
    eq('RJ', linha($pdo, 'SELECT gestor_uf FROM usuarios WHERE id = ?', [$id])['gestor_uf']);
    lanca(fn() => criar_usuario_iam($pdo, 'Secretaria SP', 'gestor.sp@exemplo.invalid', 'segredo1', 'gestor', null, null, 'SP'), DomainException::class);
    $t = criar_trilha($pdo, 'Pintura predial', 'Pintura', 24, 'Educador(a)', 'Massa e tinta.', 1);
    lanca(fn() => criar_oferta($pdo, $c['unidadeB'], $t, 'presencial', 'Seg', '08:00', 'Pátio', 10, 'Prática.', 'RJ'), DomainException::class);
    criar_oferta($pdo, $c['unidadeA'], $t, 'presencial', 'Seg', '08:00', 'Pátio', 10, 'Prática.', 'RJ');
    $ofertaMg = (int) $pdo->query('SELECT id FROM ofertas WHERE unidade_id = 2')->fetchColumn();
    lanca(fn() => encerrar_oferta($pdo, $ofertaMg, 'RJ'), DomainException::class);
    // A trilha 1 também é oferecida em MG: o gestor do RJ não pode desativá-la para todos.
    lanca(fn() => definir_trilha_ativa($pdo, $c['trilha'], false, 'RJ'), DomainException::class);
    definir_trilha_ativa($pdo, $t, false, 'RJ');
    eq(0, (int) linha($pdo, 'SELECT ativa FROM trilhas WHERE id = ?', [$t])['ativa']);
}

function test_dev_nao_tem_permissao_de_catalogo(): void
{
    $m = permissoes_iam();
    eq([], array_values(array_intersect(['curso.criar', 'curso.desativar', 'oferta.criar', 'oferta.encerrar'], $m['dev']['permissoes'])));
    eq(true, in_array('curso.desativar', $m['gestor']['permissoes'], true));
}

function test_migracao_aceita_papel_gestor_sem_perder_usuarios(): void
{
    $pdo = pdo_teste();
    $pdo->exec("INSERT INTO usuarios (papel, nome, email, senha_hash) VALUES ('dev', 'Dev', 'dev@exemplo.invalid', 'x')");
    // Simula o banco publicado antes do papel gestor: CHECK antigo e sem a coluna gestor_uf.
    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->exec('ALTER TABLE usuarios RENAME TO u_novo');
    $pdo->exec("CREATE TABLE usuarios (id INTEGER PRIMARY KEY, papel TEXT NOT NULL CHECK (papel IN ('unidade', 'empresa', 'escritorio', 'dev')),
        nome TEXT NOT NULL, email TEXT NOT NULL UNIQUE, senha_hash TEXT NOT NULL, unidade_id INTEGER NULL, empresa_id INTEGER NULL, escritorio_uf CHAR(2) NULL)");
    $pdo->exec('INSERT INTO usuarios SELECT id, papel, nome, email, senha_hash, unidade_id, empresa_id, escritorio_uf FROM u_novo');
    $pdo->exec('DROP TABLE u_novo');
    $pdo->exec('PRAGMA foreign_keys = ON');
    atualizar_esquema($pdo);
    eq(1, (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn(), 'usuário preservado');
    $pdo->exec("INSERT INTO unidades (id, nome, uf, cidade, contato) VALUES (1, 'U', 'RJ', 'Rio', 'c@exemplo.invalid')");
    criar_usuario_iam($pdo, 'Secretaria RJ', 'g@exemplo.invalid', 'segredo1', 'gestor', null, null, 'RJ');
    eq(2, (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn(), 'papel gestor aceito');
}

function test_historico_de_consentimento_registra_quem_autorizou(): void
{
    $pdo = pdo_teste();
    $c = cenario($pdo);
    lancar_dias($pdo, $c, 3);
    emitir_certificado($pdo, $c['unidadeA'], $c['presoA'], $c['trilha'], HOJE);
    definir_opt_in($pdo, $c['unidadeA'], $c['presoA'], true);
    manifestar_interesse($pdo, $c['empresa'], 'P-AAAA', HOJE);
    responder_interesse($pdo, $c['unidadeA'], (int) interesses_pendentes($pdo, $c['unidadeA'])[0]['id'], true, HOJE);
    $acoes = array_column(historico_consentimento($pdo, 'P-AAAA'), 'acao');
    eq(['interesse.responder', 'interesse.manifestar', 'vitrine.opt_in'], $acoes);
}

function test_paginas_sem_script_inline_para_a_csp(): void
{
    foreach (glob(APP_ROOT . '/{app,public}/{,*/}*.php', GLOB_BRACE) as $f) {
        eq(0, preg_match('/\son(click|submit|change|load|input)=/', (string) file_get_contents($f)), basename($f) . ' tem handler inline');
    }
}
