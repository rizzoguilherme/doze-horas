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
    foreach (['interesses', 'revogacoes', 'certificados', 'lancamentos', 'presos', 'usuarios', 'trilhas', 'empresas', 'unidades', 'instituicoes'] as $t) {
        $pdo->exec("DELETE FROM $t");
    }

    $pdo->exec("INSERT INTO instituicoes (id, nome) VALUES (1, 'Escola Técnica Fictícia Delta'), (2, 'Instituto Fictício Horizonte')");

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

    $empresas = [
        [1, 'Construtora Fictícia Aurora', 'Construção civil'],
        [2, 'Padaria Fictícia Trigo Bom', 'Alimentação'],
        [3, 'Tech Fictícia Ponte', 'Tecnologia'],
    ];
    $st = $pdo->prepare('INSERT INTO empresas (id, nome, setor) VALUES (?, ?, ?)');
    foreach ($empresas as $e) $st->execute($e);

    $st = $pdo->prepare('INSERT INTO usuarios (papel, nome, unidade_id, empresa_id) VALUES (?, ?, ?, ?)');
    foreach ($unidades as $u) $st->execute(['unidade', 'Equipe da ' . $u[1], $u[0], null]);
    foreach ($empresas as $e) $st->execute(['empresa', 'RH da ' . $e[1], null, $e[0]]);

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

    // Interesses: presos 1, 5, 9 e 13 estão na vitrine (posição 0 com opt-in); 2 e 6 também.
    $pdo->exec("INSERT INTO interesses (empresa_id, preso_id, status, criado_em, respondido_em) VALUES
        (1, 1, 'aceito', '2026-12-11', '2026-12-12'),
        (3, 5, 'recusado', '2026-12-11', '2026-12-13'),
        (1, 9, 'pendente', '2026-12-14', NULL),
        (2, 2, 'pendente', '2026-12-15', NULL)");

    $pdo->commit();
}

function restaurar_demo(PDO $pdo): void
{
    migrar($pdo);
    semear($pdo);
}
