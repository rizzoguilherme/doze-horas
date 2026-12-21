<?php
// Dados de demonstração 100% FICTÍCIOS. Não representam pessoas, unidades ou empresas reais.
// Determinístico (mt_srand fixo): toda restauração gera os mesmos números e códigos.
declare(strict_types=1);

function codigo_seed(string $prefixo, int $blocos): string
{
    $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $partes = [$prefixo];
    for ($b = 0; $b < $blocos; $b++) {
        $s = '';
        for ($i = 0; $i < 4; $i++) $s .= $alfabeto[mt_rand(0, strlen($alfabeto) - 1)];
        $partes[] = $s;
    }
    return implode('-', $partes);
}

function semear(PDO $pdo): void
{
    mt_srand(2026);
    $pdo->beginTransaction();
    foreach (['especializacao_trilhas', 'especializacoes', 'ofertas', 'auditoria', 'interesses', 'revogacoes', 'certificados', 'lancamentos', 'leituras', 'presos', 'usuarios', 'trilhas', 'empresas', 'unidades', 'instituicoes', 'escritorios_sociais'] as $t) {
        $pdo->exec("DELETE FROM $t");
    }

    $pdo->exec("INSERT INTO instituicoes (id, nome) VALUES (1, 'Escola Técnica Fictícia Delta'), (2, 'Instituto Fictício Horizonte'), (3, 'Instituto Fictício de Empreendedorismo')");

    $unidades = [
        [1, 'Unidade Prisional Fictícia Alfa', 'RJ', 'Rio de Janeiro', 'contato.alfa@exemplo.invalid'],
        [2, 'Unidade Prisional Fictícia Beta', 'MG', 'Belo Horizonte', 'contato.beta@exemplo.invalid'],
        [3, 'Unidade Prisional Fictícia Gama', 'RN', 'Natal', 'contato.gama@exemplo.invalid'],
        [4, 'Unidade Prisional Fictícia Ômega', 'BA', 'Salvador', 'contato.omega@exemplo.invalid'],
    ];
    $st = $pdo->prepare('INSERT INTO unidades (id, nome, uf, cidade, contato) VALUES (?, ?, ?, ?, ?)');
    foreach ($unidades as $u) $st->execute($u);

    $trilhas = [
        [1, 'Elétrica predial', 'Elétrica', 120, 'Educador(a) Fictício(a)', 'Circuitos residenciais, quadros de distribuição e NR-10 básica.', 1],
        [2, 'Panificação', 'Panificação', 80, 'Educador(a) Fictício(a)', 'Massas, fermentação, higiene e boas práticas de manipulação.', 2],
        [3, 'Programação web básica', 'Programação', 160, 'Educador(a) Fictício(a)', 'HTML, CSS, lógica de programação e primeiros sites.', 1],
    ];
    $st = $pdo->prepare('INSERT INTO trilhas (id, nome, habilidade, carga_horaria, responsavel, conteudo, instituicao_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($trilhas as $t) $st->execute($t);
    // Leitura não conta horas: cada obra validada remite 4 dias, até 12 obras em 12 meses (Res. CNJ 391/2021, art. 5º).
    $pdo->exec("INSERT INTO trilhas (id, nome, habilidade, carga_horaria, tipo, responsavel, conteudo, instituicao_id) VALUES
        (4, 'Remição pela leitura', 'Leitura e escrita', 0, 'leitura', 'Comissão de validação fictícia', 'Empréstimo da obra na biblioteca, 21 a 30 dias de leitura e relatório avaliado pela comissão de validação.', 2)");
    $cursosEspecializacao = [
        [5, 'NR-10: segurança em eletricidade', 'Elétrica', 40, 'Educador(a) Fictício(a)', 'Riscos elétricos, bloqueio e etiquetagem, EPI e primeiros socorros.', 1],
        [6, 'Energia solar fotovoltaica', 'Elétrica', 80, 'Educador(a) Fictício(a)', 'Dimensionamento, montagem de painéis, inversores e manutenção.', 1],
        [7, 'Boas práticas na manipulação de alimentos', 'Alimentação segura', 20, 'Educador(a) Fictício(a)', 'Higiene, contaminação cruzada, armazenamento e a RDC 216 da Anvisa.', 2],
        [8, 'Confeitaria básica', 'Confeitaria', 60, 'Educador(a) Fictício(a)', 'Massas doces, recheios, coberturas e custo de produção.', 2],
        [9, 'Informática básica', 'Informática', 40, 'Educador(a) Fictício(a)', 'Teclado, arquivos, editor de texto, planilha e segurança digital.', 1],
        [10, 'Banco de dados introdutório', 'Banco de dados', 60, 'Educador(a) Fictício(a)', 'Modelagem, SQL básico e um cadastro simples ligado a um site.', 1],
        [11, 'Empreendedorismo e MEI', 'Empreendedorismo', 40, 'Educador(a) Fictício(a)', 'Plano de negócio, formalização como MEI, preço, divulgação e controle de caixa.', 3],
    ];
    foreach ($cursosEspecializacao as $t) $st->execute($t);

    // Especializações: vários cursos de uma área, na ordem em que se recomenda fazer.
    $pdo->exec("INSERT INTO especializacoes (id, nome, area, descricao) VALUES
        (1, 'Eletricista instalador', 'Elétrica', 'Da segurança (NR-10) à instalação predial e à energia solar: o percurso que as construtoras pedem.'),
        (2, 'Padeiro e confeiteiro', 'Gastronomia', 'Boas práticas, panificação e confeitaria: prepara para padarias e cozinhas industriais.'),
        (3, 'Desenvolvimento web', 'Tecnologia', 'Do computador ao primeiro site com banco de dados: base para estágio e trabalho remoto.')");
    $pdo->exec('INSERT INTO especializacao_trilhas (especializacao_id, trilha_id, ordem) VALUES
        (1, 5, 1), (1, 1, 2), (1, 6, 3), (2, 7, 1), (2, 2, 2), (2, 8, 3), (3, 9, 1), (3, 3, 2), (3, 10, 3)');

    // Cursos oferecidos em cada unidade: modalidade, agenda e como a aula acontece.
    $ofertas = [
        [1, 1, 'presencial', 'Seg, Qua e Sex', '08:00 às 12:00', 'Oficina do bloco B', 16, 'Aula prática em bancada com quadros de distribuição desligados; o educador confere cada montagem e registra a frequência no fim do turno.'],
        [1, 2, 'presencial', 'Ter e Qui', '07:00 às 11:00', 'Cozinha-escola', 12, 'Turmas pequenas na cozinha-escola; o pão produzido abastece o refeitório da unidade.'],
        [1, 3, 'hibrido', 'Seg a Sex', '14:00 às 17:00', 'Laboratório de informática (sem internet)', 20, 'Videoaulas gravadas em computadores sem acesso à internet; um monitor tira dúvidas e corrige os exercícios offline.'],
        [1, 4, 'leitura', 'Livre, com roda às sextas', '15:00 às 16:00', 'Biblioteca', 30, 'A pessoa retira o livro na biblioteca, lê em até 30 dias e entrega uma resenha à mão; a comissão avalia e valida.'],
        [2, 1, 'presencial', 'Seg a Qui', '13:00 às 17:00', 'Galpão de cursos', 14, 'Aulas práticas com kits de instalação; avaliação final montando um circuito residencial completo.'],
        [2, 2, 'presencial', 'Seg, Qua e Sex', '06:00 às 10:00', 'Padaria da unidade', 10, 'Produção real da padaria interna, em escala com a equipe da cozinha.'],
        [2, 3, 'ead', 'Ter e Qui', '08:00 às 12:00', 'Sala de EAD', 18, 'Plataforma educacional offline com trilhas de exercícios; tutor remoto responde dúvidas por mensagem uma vez por semana.'],
        [2, 4, 'leitura', 'Livre', 'Na cela, com entrega mensal', 'Biblioteca itinerante', 40, 'O carrinho da biblioteca passa nas galerias a cada 15 dias; a resenha é entregue ao pedagogo.'],
        [3, 1, 'presencial', 'Ter e Qui', '08:00 às 12:00', 'Oficina', 12, 'Teoria em sala e prática supervisionada na manutenção da própria unidade.'],
        [3, 2, 'presencial', 'Seg e Qua', '07:00 às 11:00', 'Cozinha-escola', 10, 'Panificação regional: tapioca, pão de milho e massas básicas.'],
        [3, 3, 'ead', 'Seg, Qua e Sex', '14:00 às 17:00', 'Sala de EAD', 15, 'Videoaulas e lista de exercícios impressa; correção pelo instituto parceiro a cada 15 dias.'],
        [4, 1, 'presencial', 'Seg a Sex', '08:00 às 11:00', 'Oficina do pavilhão 2', 16, 'Prática em painéis didáticos; NR-10 básica no início do curso.'],
        [4, 2, 'presencial', 'Ter, Qui e Sáb', '06:00 às 10:00', 'Cozinha-escola', 12, 'Aulas com produção para o café da manhã da unidade.'],
        [4, 3, 'hibrido', 'Ter e Qui', '13:00 às 17:00', 'Laboratório', 16, 'Projeto final: um site de portfólio feito offline, apresentado à banca do instituto.'],
        [4, 4, 'leitura', 'Livre, com roda quinzenal', '10:00 às 11:00', 'Biblioteca', 25, 'Roda de leitura quinzenal com mediadora voluntária e resenha avaliada por comissão.'],
        [1, 5, 'presencial', 'Seg e Qua', '13:00 às 17:00', 'Oficina do bloco B', 16, 'Primeiro módulo da especialização em elétrica; ninguém vai para a bancada energizada sem ele.'],
        [1, 6, 'presencial', 'Ter e Qui', '13:00 às 17:00', 'Telhado-escola do bloco B', 12, 'Montagem real de painéis no telhado-escola; a energia gerada abastece a oficina.'],
        [1, 7, 'ead', 'Sex', '08:00 às 12:00', 'Sala de EAD', 20, 'Videoaulas curtas e prova prática na cozinha-escola; abre a especialização em gastronomia.'],
        [1, 8, 'presencial', 'Sáb', '07:00 às 11:00', 'Cozinha-escola', 10, 'Produção de bolos e doces para os dias de visita das famílias.'],
        [1, 9, 'presencial', 'Seg a Qui', '08:00 às 10:00', 'Laboratório de informática (sem internet)', 20, 'Turmas de iniciantes; monitor ao lado de cada dupla de computadores.'],
        [1, 10, 'hibrido', 'Sex', '14:00 às 17:00', 'Laboratório de informática (sem internet)', 16, 'Projeto final ligado ao site da trilha de programação: um cadastro que funciona.'],
        [2, 5, 'presencial', 'Sex', '08:00 às 12:00', 'Galpão de cursos', 14, 'Teoria e simulações de bloqueio; pré-requisito para a bancada.'],
        [2, 7, 'presencial', 'Sáb', '06:00 às 10:00', 'Padaria da unidade', 10, 'Aplicado na própria padaria interna, com checklist diário.'],
        [2, 9, 'ead', 'Seg e Qua', '14:00 às 16:00', 'Sala de EAD', 18, 'Plataforma offline com exercícios guiados.'],
        [3, 7, 'presencial', 'Sex', '07:00 às 11:00', 'Cozinha-escola', 10, 'Aula prática curta antes das turmas de panificação.'],
        [3, 9, 'ead', 'Ter e Qui', '08:00 às 10:00', 'Sala de EAD', 15, 'Apostila impressa e computador compartilhado em rodízio.'],
        [4, 5, 'presencial', 'Sáb', '08:00 às 12:00', 'Oficina do pavilhão 2', 16, 'Módulo de segurança antes dos painéis didáticos.'],
        [4, 8, 'presencial', 'Qua', '06:00 às 10:00', 'Cozinha-escola', 12, 'Confeitaria para o café da manhã de domingo.'],
        [4, 10, 'hibrido', 'Qua e Sex', '13:00 às 17:00', 'Laboratório', 16, 'Continua o portfólio da programação com dados de verdade (fictícios).'],
        [1, 11, 'ead', 'Qua', '14:00 às 17:00', 'Sala de EAD', 20, 'Videoaulas e caderno de exercícios; a pessoa sai com o plano de um pequeno negócio e sabe abrir um MEI.'],
        [3, 11, 'hibrido', 'Sáb', '08:00 às 11:00', 'Laboratório', 15, 'Videoaulas com monitor e, no fim, uma feira interna onde cada um apresenta o próprio plano.'],
    ];
    $st = $pdo->prepare('INSERT INTO ofertas (unidade_id, trilha_id, modalidade, dias, horario, local, vagas, como_funciona) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($ofertas as $o) $st->execute($o);

    // Aurora e Ponte têm contrato de serviços com a União (Decreto 9.450/2018): 180 e 320 postos.
    $empresas = [
        [1, 'Construtora Fictícia Aurora', 'Construção civil', 1, 180],
        [2, 'Padaria Fictícia Trigo Bom', 'Alimentação', 0, 0],
        [3, 'Tech Fictícia Ponte', 'Tecnologia', 1, 320],
    ];
    $st = $pdo->prepare('INSERT INTO empresas (id, nome, setor, contrato_federal, postos_contrato) VALUES (?, ?, ?, ?, ?)');
    foreach ($empresas as $e) $st->execute($e);

    // Escritórios Sociais (fictícios): depois da saída, são eles que acompanham a pessoa egressa.
    $escritorios = [
        ['RJ', 'Escritório Social Fictício do Rio de Janeiro', 'escritorio.rj@exemplo.invalid'],
        ['MG', 'Escritório Social Fictício de Minas Gerais', 'escritorio.mg@exemplo.invalid'],
        ['RN', 'Escritório Social Fictício do Rio Grande do Norte', 'escritorio.rn@exemplo.invalid'],
        ['BA', 'Escritório Social Fictício da Bahia', 'escritorio.ba@exemplo.invalid'],
    ];
    $st = $pdo->prepare('INSERT INTO escritorios_sociais (uf, nome, contato) VALUES (?, ?, ?)');
    foreach ($escritorios as $es) $st->execute($es);

    $senhaDemo = password_hash('demo123', PASSWORD_DEFAULT);
    $emailsUnidade = ['alfa@dozehoras.demo', 'beta@dozehoras.demo', 'gama@dozehoras.demo', 'omega@dozehoras.demo'];
    $emailsEmpresa = ['aurora@dozehoras.demo', 'trigobom@dozehoras.demo', 'techponte@dozehoras.demo'];

    $st = $pdo->prepare('INSERT INTO usuarios (papel, nome, email, senha_hash, unidade_id, empresa_id, escritorio_uf) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($unidades as $i => $u) {
        $st->execute(['unidade', 'Equipe da ' . $u[1], $emailsUnidade[$i], $senhaDemo, $u[0], null, null]);
    }
    foreach ($escritorios as $es) {
        $st->execute(['escritorio', 'Equipe do ' . $es[1], 'escritorio.' . strtolower($es[0]) . '@dozehoras.demo', $senhaDemo, null, null, $es[0]]);
    }
    foreach ($empresas as $i => $e) {
        $st->execute(['empresa', 'RH da ' . $e[1], $emailsEmpresa[$i], $senhaDemo, null, $e[0], null]);
    }
    $st->execute(['dev', 'Equipe Dev / IAM', 'dev@dozehoras.demo', $senhaDemo, null, null, null]);
    $st = $pdo->prepare("INSERT INTO usuarios (papel, nome, email, senha_hash, gestor_uf) VALUES ('gestor', ?, ?, ?, ?)");
    foreach ($pdo->query('SELECT DISTINCT uf FROM unidades ORDER BY uf')->fetchAll(PDO::FETCH_COLUMN) as $uf) {
        $st->execute(["Secretaria Fictícia de Administração Penitenciária ($uf)", 'gestor.' . strtolower($uf) . '@dozehoras.demo', $senhaDemo, $uf]);
    }

    $nomes = [
        'Anselmo Vidal Tavares', 'Benício Prado Lustosa', 'Caetano Brum Ferraz', 'Dorival Ancião Prates',
        'Edmar Quaresma Leal', 'Florêncio Duarte Mota', 'Gumercindo Sá Barreto', 'Heráclito Pena Arruda',
        'Ismael Torquato Rios', 'Jurandir Mesquita Paz', 'Laércio Bastos Cunha', 'Moacir Fontes Valença',
        'Nivaldo Coutinho Sena', 'Otaviano Reis Maia', 'Plínio Garcez Lobo', 'Quintino Afonso Brito',
    ];

    // Programa por posição do preso na unidade: [trilha, dias de 4h, emitir certificado?]
    $programas = [
        [[1, 30, true]],
        [[2, 20, true]],
        [[3, null, false]],
        [[2, 20, true], [3, null, false]],
    ];

    $insPreso = $pdo->prepare('INSERT INTO presos (id, unidade_id, nome_ficticio, codigo_perfil, opt_in_vitrine) VALUES (?, ?, ?, ?, ?)');
    $insLanc = $pdo->prepare('INSERT INTO lancamentos (preso_id, trilha_id, data, horas, criado_em) VALUES (?, ?, ?, ?, ?)');
    $insCert = $pdo->prepare('INSERT INTO certificados (preso_id, trilha_id, codigo, emitido_em, horas) VALUES (?, ?, ?, ?, ?)');
    $carga = array_column($trilhas, 3, 0);

    $presoId = 0;
    foreach ($unidades as $ui => $u) {
        foreach ($programas as $j => $programa) {
            $presoId++;
            $optIn = ($j === 0 || ($j === 1 && $ui < 2)) ? 1 : 0;
            $insPreso->execute([$presoId, $u[0], $nomes[$presoId - 1], codigo_seed('P', 1), $optIn]);
            $dia = new DateTimeImmutable('2026-09-01');
            $dia = $dia->modify('+' . mt_rand(0, 6) . ' days');
            foreach ($programa as [$trilha, $dias, $certifica]) {
                $n = $dias ?? mt_rand(8, 30);
                for ($k = 0; $k < $n; $k++) {
                    $h = $dias === null ? (float) mt_rand(2, 4) : 4.0;
                    $insLanc->execute([$presoId, $trilha, $dia->format('Y-m-d'), $h, $dia->format('Y-m-d')]);
                    $dia = $dia->modify('+' . mt_rand(1, 2) . ' days');
                }
                if ($certifica) {
                    $insCert->execute([$presoId, $trilha, codigo_seed('DH', 2), $dia->format('Y-m-d'), $carga[$trilha]]);
                }
            }
        }
    }

    // Preso 4 (Alfa, panificação certificada): na vitrine e a 4h de concluir Programação, para a demo
    // mostrar "em formação" virar certificado com um só lançamento. Dias livres logo após o último lançamento.
    $h = (float) horas_validas_por_trilha(lancamentos_do_preso($pdo, 4))[3];
    $dia = new DateTimeImmutable((string) $pdo->query('SELECT MAX(data) FROM lancamentos WHERE preso_id = 4')->fetchColumn());
    for (; $h < 156.0; $h += $x) {
        $dia = $dia->modify('+1 day');
        $x = min(4.0, 156.0 - $h);
        $insLanc->execute([4, 3, $dia->format('Y-m-d'), $x, $dia->format('Y-m-d')]);
    }
    $pdo->exec('UPDATE presos SET opt_in_vitrine = 1 WHERE id = 4');

    // Preso 1 (Alfa, 30 dias de 4h = 10 dias remidos): falta grave com revogação de 2 dias (≤ 1/3).
    $pdo->exec("INSERT INTO revogacoes (preso_id, processo, data, dias, criado_em)
        VALUES (1, '0000001-11.2026.8.19.0000 (FICTÍCIO)', '2026-12-10', 2, '2026-12-10')");

    // Preso 1 (Alfa, elétrica certificada) completa a especialização: NR-10 (40h) e solar (80h) depois da elétrica.
    $dia = new DateTimeImmutable((string) $pdo->query('SELECT MAX(data) FROM lancamentos WHERE preso_id = 1')->fetchColumn());
    foreach ([[5, 10, 40], [6, 20, 80]] as [$trilha, $n, $horas]) {
        for ($k = 0; $k < $n; $k++) {
            $dia = $dia->modify('+1 day');
            $insLanc->execute([1, $trilha, $dia->format('Y-m-d'), 4.0, $dia->format('Y-m-d')]);
        }
        $insCert->execute([1, $trilha, codigo_seed('DH', 2), $dia->format('Y-m-d'), $horas]);
    }

    // Remição pela leitura: obras validadas pela comissão, 4 dias cada.
    $pdo->exec("INSERT INTO leituras (preso_id, obra, data, criado_em) VALUES
        (2, 'Dom Casmurro', '2026-09-28', '2026-09-28'), (2, 'O cortiço', '2026-10-29', '2026-10-29'), (2, 'Vidas secas', '2026-11-27', '2026-11-27'),
        (6, 'Capitães da Areia', '2026-10-15', '2026-10-15'), (6, 'Memórias póstumas de Brás Cubas', '2026-11-16', '2026-11-16'),
        (10, 'O alienista', '2026-11-20', '2026-11-20'), (14, 'Quarto de despejo', '2026-12-04', '2026-12-04')");

    // Preso 9 (Gama, RN, interesse pendente da Aurora) e Preso 13 (Ômega, BA, contratado pela Tech Ponte) já saíram da unidade.
    foreach ([9, 13] as $egressoId) {
        $saida = (new DateTimeImmutable((string) $pdo->query("SELECT MAX(data) FROM lancamentos WHERE preso_id = $egressoId")->fetchColumn()))->modify('+5 days');
        $pdo->prepare('UPDATE presos SET saida = ? WHERE id = ?')->execute([$saida->format('Y-m-d'), $egressoId]);
    }

    // Interesses: presos 1, 5, 9 e 13 estão na vitrine (posição 0 com opt-in); 2 e 6 também.
    $pdo->exec("INSERT INTO interesses (empresa_id, preso_id, status, criado_em, respondido_em, contratado_em) VALUES
        (1, 1, 'aceito', '2026-12-11', '2026-12-12', NULL),
        (3, 5, 'recusado', '2026-12-11', '2026-12-13', NULL),
        (1, 9, 'pendente', '2026-12-14', NULL, NULL),
        (2, 2, 'pendente', '2026-12-15', NULL, NULL),
        (3, 13, 'contratado', '2026-12-01', '2026-12-03', '2026-12-08')");

    $pdo->exec("INSERT INTO auditoria (criado_em, usuario_email, papel, acao, entidade, detalhes) VALUES
        ('2026-12-10 14:22:00', 'alfa@dozehoras.demo', 'unidade', 'falta_grave.registrar', 'preso#1', '2 dia(s) revogado(s) · Processo 0000001-11.2026.8.19.0000 (FICTÍCIO)'),
        ('2026-12-11 09:40:00', 'aurora@dozehoras.demo', 'empresa', 'interesse.manifestar', 'P-36EW', 'Construtora Fictícia Aurora manifestou interesse'),
        ('2026-12-12 16:05:00', 'alfa@dozehoras.demo', 'unidade', 'interesse.responder', 'P-36EW', 'Contato autorizado pela pessoa'),
        ('2026-12-15 11:18:00', 'trigobom@dozehoras.demo', 'empresa', 'interesse.manifestar', 'P-D9NC', 'Padaria Fictícia Trigo Bom manifestou interesse')");

    $pdo->commit();
}

function restaurar_demo(PDO $pdo): void
{
    foreach (['especializacao_trilhas', 'especializacoes', 'ofertas', 'auditoria', 'interesses', 'revogacoes', 'certificados', 'lancamentos', 'leituras', 'presos', 'usuarios', 'trilhas', 'empresas', 'unidades', 'instituicoes', 'escritorios_sociais'] as $t) {
        $pdo->exec("DROP TABLE IF EXISTS $t");
    }
    migrar($pdo);
    semear($pdo);
}
