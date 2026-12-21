# Entendimento do projeto — Doze Horas

[← Apresentação do projeto](../README.md)

## 1. O que motivou você a fazer esse projeto?

**Resposta:**

Escolhi a volta das pessoas presas à sociedade, porque é onde a Segurança Pública mais perde para si mesma. O estudo do Departamento Penitenciário Nacional com a UFPE mostra que 21,2% das pessoas que saem do sistema prisional voltam a ele em até um ano, e 33,5% em até cinco anos (B3). Uma pesquisa anterior do IPEA com o CNJ, em cinco estados, chegou a 24,4% (B4). Cada reincidência é um novo crime, uma nova vítima e uma nova vaga ocupada.

O que me chamou a atenção é que a lei já prevê dois caminhos de remição ligados à educação. A Lei de Execução Penal desconta um dia de pena a cada 12 horas de estudo, inclusive em cursos profissionalizantes (B1, art. 126), e a Resolução CNJ 391/2021 reconhece a capacitação profissional e a leitura: cada livro lido, com relatório validado por comissão, desconta 4 dias de pena, até 12 livros em 12 meses (B2, art. 5º). Mesmo assim, só cerca de 22,5% da população prisional estava em atividades educacionais no segundo semestre de 2024: 151.666 de 674.016 pessoas em celas físicas (B5, cálculo meu a partir dos números divulgados).

E quem estuda esbarra num segundo muro na saída. Num estudo com egressos acompanhados em Minas Gerais, só 10,3% tinham carteira assinada e 40,2% estavam desempregados; o estigma de ex-detento aparece como barreira (B6). A pessoa aprendeu uma profissão, mas não tem como provar isso a quem contrata, e quem contrata vê primeiro a ficha, não a habilidade.

O projeto nasceu dessa ideia: o mesmo registro que comprova as horas para reduzir a pena pode comprovar a habilidade para o emprego, desde que a identidade fique protegida até a pessoa decidir.

## 2. Qual o impacto social do seu projeto?

**Resposta:**

**Quem é afetado e quem usa.**

- A pessoa presa que estuda ou lê é quem se beneficia. Ela não acessa o sistema (em geral não há internet nas unidades), mas só ela decide se aparece na vitrine e se aceita um contato.
- A equipe da unidade prisional lança as horas de estudo, registra os livros validados, emite os certificados e registra as respostas.
- O Escritório Social do estado entra no sistema depois da saída da pessoa, acompanha egressos da sua UF, gerencia a autorização na vitrine e registra a resposta a interesses de empresas.
- A empresa procura gente com habilidade comprovada.
- Qualquer pessoa (um juízo, um empregador, a família) pode conferir um certificado pelo código.

**O que muda.**

1. Na pena. As horas e as leituras saem das listas soltas. O sistema aplica a regra da lei para cursos (12h = 1 dia) e para livros (4 dias por livro validado, até 12 livros em 12 meses, B2, art. 5º), mostra quantos dias foram remidos e quantos foram revogados por falta grave (B1, art. 127), e a unidade leva ao juízo um relatório pronto.
2. Na prova. O certificado tem um código público, e quem recebe o documento confere a trilha, as horas e a unidade na internet, sem depender do papel.
3. No estigma. A empresa avalia primeiro a habilidade e as horas certificadas e só depois, se a pessoa aceitar, descobre quem ela é. A falta grave e a pena nunca aparecem para a empresa.
4. Na saída. Quando a pessoa deixa a unidade, o contato com a empresa passa ao Escritório Social do estado, que acompanha egressos (B10). O certificado e o perfil continuam valendo.
5. No interesse da empresa. Quem tem contrato de serviços com a União acima de R$ 330 mil por ano precisa reservar de 3% a 6% das vagas para presos e egressos (B9, arts. 5º e 6º). A vitrine mostra quantas vagas faltam, e quem contrata também pode buscar o Selo Resgata (B11).

**Como cresce.** Para incluir uma unidade de outro estado basta cadastrá-la, e o estado acende no mapa da página inicial sem mudança no código. Os cursos também são cadastro (nome, habilidade, carga horária, instituição certificadora), como pede o art. 4º da Resolução CNJ 391 (B2). O código é aberto, roda em hospedagem compartilhada barata e passa de SQLite para MySQL só pela configuração, então uma secretaria estadual ou uma ONG de educação prisional pode subir uma cópia.

**Como verificar o impacto.** A própria página inicial mostra os indicadores, calculados a partir dos lançamentos: estados e unidades participantes, horas válidas, dias remidos, certificados emitidos, interesses de empresas, contatos aceitos e contratações registradas pela empresa depois do aceite. Num piloto real, o indicador que importa seria cruzar esses dados com a empregabilidade e a reincidência dos egressos que passaram pelo sistema, nos mesmos termos dos estudos B3 e B6. Os números desta entrega são **fictícios** e servem só para demonstrar o funcionamento.

## 3. Como o seu projeto funciona?

**Resposta:**

**Percurso principal.**

1. A unidade lança as horas de estudo de uma pessoa numa trilha (data e horas). Só aparecem os cursos oferecidos naquela unidade, que o catálogo público descreve: modalidade, dias, local, vagas e como a aula acontece.
2. O sistema valida e calcula:
   - no máximo 4 horas válidas por dia, somando todas as trilhas, para que 12 horas se distribuam em pelo menos 3 dias, como exige a lei (B1, art. 126, §1º, I);
   - 12 horas válidas = 1 dia remido;
   - na leitura, 4 dias por livro validado, até 12 livros em 12 meses (B2, art. 5º), exibidos como estante na ficha da pessoa.
   - A remição é recalculada a cada consulta a partir dos lançamentos; nada fica guardado que possa divergir.
3. Ao completar a carga horária, a unidade emite um certificado com código público `DH-XXXX-XXXX`, em nome da instituição certificadora da trilha (fictícia nesta entrega, porque pela lei quem certifica é a autoridade educacional, B1, art. 126, §2º).
4. Cursos da mesma área formam uma **especialização** (por exemplo, *Eletricista instalador*: NR-10, elétrica predial e energia solar). Com o certificado de todos os cursos, a especialização aparece concluída na ficha e no perfil para empresas.
5. Todo mês a unidade imprime o **relatório para a VEP** com horas, dias remidos, revogações e saldo de cada pessoa, como pede o art. 129 da LEP (B1).
6. Se houver falta grave, a unidade registra a decisão judicial e os dias revogados. O sistema recusa revogar mais de 1/3 do tempo remido até a data da decisão (B1, art. 127).
7. Com a autorização da pessoa, o perfil anônimo `P-XXXX` entra na vitrine. A empresa filtra por habilidade e manifesta interesse.
8. A unidade pergunta à pessoa e registra a resposta. Só com o aceite a empresa vê o nome e o contato da unidade. Se a pessoa já saiu, o contato é o do Escritório Social do estado (B10).
9. Depois do aceite, a empresa registra a contratação. Isso alimenta o contador da página inicial e, se a empresa tem contrato com a União, o painel da cota do Decreto 9.450/2018 (B9).
10. Qualquer pessoa confere um certificado em **Verificar certificado** ou apontando a câmera para o QR Code, que abre a certidão: trilha, horas, instituição, unidade e data, sem nome. Sistemas de RH podem fazer a mesma consulta pela API `GET /api/verificar?codigo=DH-XXXX-XXXX`, que responde em JSON.

**Tecnologias e por quê.**

- PHP 8.4 puro com SQLite via PDO. A entrega precisava rodar na HostGator, em hospedagem compartilhada. PHP roda lá sem build e sem servidor de aplicação; o SQLite é um arquivo, guardado fora da pasta pública.
- Por que um servidor: um certificado guardado só no navegador de quem emitiu não poderia ser conferido em outro aparelho.
- Interface em HTML, CSS e JavaScript nativos, sem framework. O visual imita quadro-negro e giz: fundo verde-lousa, texto cor de giz e destaque em giz amarelo. A interface usa uma fonte grotesca, os títulos e a certidão usam serifa, e os números usam fonte mono. Os documentos para a VEP imprimem em papel branco A4, com cabeçalho, assinaturas e páginas numeradas.
- As animações são CSS e JS próprios (`mapa.js` e `motion.js`) e param com `prefers-reduced-motion`. O QR Code SVG é gerado em PHP puro (`app/qr.php`), sem dependência externa. Os ícones são do Lucide (B8), e o símbolo da marca, um livro aberto sobre uma ponte, foi desenhado para o projeto.
- O mapa vem da malha territorial pública do IBGE (B7), com as siglas dos estados. Clicar num estado dá zoom e mostra os números dele.
- Segurança: login único por e-mail e senha (`password_hash`/`password_verify`) com papéis (`unidade`, `escritorio`, `gestor`, `empresa`, `dev`) e trilha de auditoria imutável no banco. Token CSRF em todo formulário, cookie de sessão `HttpOnly`/`SameSite`/`Secure` e cabeçalhos `Content-Security-Policy` (sem script inline), `X-Frame-Options` e `Referrer-Policy`. LGPD na prática: página de privacidade, histórico de consentimento na ficha e registro de cada abertura de ficha e de cada vez que uma empresa vê a identidade. O extrato e o relatório mensal para a VEP levam código de integridade (`EXT-XXXXXXXX`, `REL-XXXXXXXX`).
- Fiz o projeto com Claude Code e Gemini como assistentes de programação e revisão de design. As regras, as decisões e as aprovações foram minhas.

**Dados.** Todas as pessoas, unidades, empresas, instituições, processos e números são **fictícios**, criados por um script determinístico (`app/seed.php`):

- 4 unidades em RJ, MG, RN e BA;
- 16 pessoas com nomes inventados (além da possibilidade de cadastrar novas pessoas pela interface da unidade);
- 10 cursos em 3 modalidades (presencial, EAD e híbrido) e o projeto de remição pela leitura, oferecidos em cada unidade com agenda e vagas;
- 7 livros lidos e validados, duas pessoas egressas e 4 Escritórios Sociais fictícios com login próprio por UF;
- 3 especializações (eletricista instalador, padeiro e confeiteiro, desenvolvimento web);
- 3 empresas (2 com contrato federal), 1 contratação, 12 contas IAM de demonstração (4 unidades, 4 Escritórios Sociais, 3 empresas e 1 dev) e lançamentos que respeitam o teto diário.

A interface marca tudo como "Dados fictícios". Os contatos usam o domínio reservado `exemplo.invalid`. Só a malha do mapa (IBGE) e as regras legais são reais.

**O que funciona.** O percurso inteiro funciona, com 55 testes automatizados das regras (histórico de consentimento LGPD, páginas sem script inline, gestor estadual restrito ao seu estado, estorno com motivo, curso desativado, atualização de esquema sem perda de dados, teto diário, 12h = 1 dia, leitura com teto de 12 livros, limite de 1/3, saída e login/isolamento do Escritório Social por UF, contratação e cota do Decreto 9.450, isolamento entre unidades, lançamento só em curso da unidade, relatório mensal, API de verificação, cursos e especializações, cadastro de pessoa, IAM/login único, trilha de auditoria, extrato VEP, QR Code ISO, anonimato da vitrine, certificados e seed). O avaliador pode restaurar os dados de demonstração pelo painel `/dev` a qualquer momento.

**Limitações.**

- As contas de demonstração usam senha padrão fictícia (`demo123`) e botões de acesso rápido para facilitar a avaliação; em produção, o IAM integraria com Gov.br / SSO da secretaria estadual.
- Não há integração direta com o SEEU (Sistema Eletrônico de Execução Unificado); o sistema gera o extrato pronto para anexar ao pedido.
- O acréscimo de 1/3 do art. 126, §5º, não foi aplicado, porque vale para a conclusão do ensino fundamental, médio ou superior, e não para cursos de habilidade (B1).

## 4. Faça o pitch do seu projeto

**Resposta:**

**Vídeo (1min12, YouTube não listado):** https://youtu.be/jdZlXx8ng9M. Abaixo, o mesmo pitch em descritivo com prints.

**O problema.** Um em cada três egressos volta ao sistema prisional em até cinco anos (B3). A lei já premia quem estuda e quem lê na prisão: cada 12 horas de estudo valem um dia a menos de pena (B1) e cada livro validado por comissão desconta quatro dias, até 48 dias por ano (B2). Na saída, porém, o que a pessoa aprendeu não vale como prova, e o estigma fala mais alto: só 10,3% dos egressos acompanhados em Minas Gerais tinham carteira assinada (B6).

**A solução.** O Doze Horas transforma o estudo e a leitura em duas provas: uma para o juiz e outra para o empregador. A unidade registra as horas de curso e os livros validados, o sistema calcula a remição dentro da lei e emite certificados verificáveis. A empresa encontra um perfil anônimo pela habilidade e só conhece a pessoa se ela aceitar. Depois da saída, o Escritório Social do estado continua o acompanhamento no próprio painel.

![Página inicial: os estados com unidade participante acendem no mapa, e os totais vêm do banco a cada visita](imagens/01-inicio-mapa.png)

O catálogo mostra o que se estuda em cada unidade: modalidade, dias, local, vagas e quem certifica.

![Catálogo público de cursos por unidade](imagens/07-cursos.png)

Quem mantém o catálogo é o gestor estadual: cria cursos, oferta e encerra nas unidades do próprio estado.

![Gestor estadual: cursos e ofertas nas unidades do estado](imagens/11-gestor-cursos.png)

A unidade lança as horas de estudo e os livros lidos e vê, para cada pessoa, horas válidas, livros, dias remidos e revogações. O sistema aplica o teto de 4 horas por dia, o limite de 12 livros em 12 meses e o teto de 1/3 da falta grave, e só aceita horas em cursos que a unidade oferece.

![Painel da unidade com as pessoas e seus saldos de remição](imagens/02-painel-unidade.png)

![Ficha da pessoa: progresso em cada curso, certificado emitido e lançamento de horas](imagens/03-detalhe-pessoa.png)

Cursos da mesma área formam uma especialização, concluída quando a pessoa tem o certificado de todos.

![Especialização Eletricista instalador concluída: 3 de 3 cursos, 240h](imagens/08-especializacao.png)

Todo mês, o relatório para a Vara de Execuções Penais sai pronto para imprimir (LEP, art. 129).

![Relatório mensal para a VEP com horas, dias remidos e saldo de cada pessoa](imagens/09-relatorio-vep.png)

Depois da saída, o Escritório Social do estado acompanha a pessoa egressa e responde às empresas por ela.

![Escritório Social: ficha da pessoa egressa com certificados e interesses de empresas](imagens/12-escritorio-egresso.png)

A empresa vê habilidades e horas, nunca nomes, pena ou falta grave.

![Vitrine de perfis anônimos para empresas](imagens/04-vitrine-empresa.png)

Só depois do aceite da pessoa a empresa vê o nome e o contato da unidade.

![Perfil com contato aceito pela pessoa](imagens/05-perfil-aceito.png)

Cada consentimento fica registrado com data e autor, e cada vez que uma empresa vê a identidade também (LGPD).

![Histórico de consentimento e acessos à identidade na ficha da pessoa](imagens/10-consentimento-lgpd.png)

Qualquer pessoa confere o certificado pelo código ou pelo QR Code, sem ver o nome. Sistemas de RH fazem a mesma consulta pela API em JSON.

![Verificação pública de certificado](imagens/06-verificacao-certificado.png)

**Para quem.** Para unidades prisionais que precisam comprovar a remição pelo estudo e pela leitura, para Escritórios Sociais que acompanham egressos na volta ao trabalho, para empresas que querem contratar sabendo o que a pessoa estudou e, antes de tudo, para quem estudou e merece ser visto pela habilidade antes da ficha. Um estado novo entra com o cadastro de uma unidade, e o mapa acende. *Doze horas de estudo valem um dia a menos de pena e um ponto a mais de confiança.*

## Bibliografia

### B1 — Lei nº 7.210, de 11 de julho de 1984 (Lei de Execução Penal)

- **Autor ou instituição:** Presidência da República (Planalto)
- **Publicação:** 1984, texto compilado com alterações posteriores
- **Link ou identificação da fonte:** https://www.planalto.gov.br/ccivil_03/leis/l7210.htm
- **Data de acesso:** 20/12/2026
- **Informação utilizada:**
  - art. 126, §1º, I: 1 dia de pena a cada 12 horas de estudo, divididas em no mínimo 3 dias, incluindo ensino profissionalizante e requalificação profissional;
  - §2º: certificação pelas autoridades educacionais;
  - §5º: acréscimo de 1/3 só na conclusão de ensino fundamental, médio ou superior;
  - art. 127: falta grave revoga até 1/3 do tempo remido;
  - art. 128: tempo remido conta como pena cumprida.
  - art. 129: a unidade envia todo mês ao juízo a relação de quem estudou, com as horas (base do relatório mensal para a VEP).
- **Onde foi utilizada:** perguntas 1, 2, 3 e 4; regras do sistema (`app/remicao.php`); limitações no README.

### B2 — Resolução CNJ nº 391, de 10 de maio de 2021

- **Autor ou instituição:** Conselho Nacional de Justiça
- **Publicação:** 2021
- **Link ou identificação da fonte:** https://atos.cnj.jus.br/atos/detalhar/3918
- **Data de acesso:** 20/12/2026
- **Informação utilizada:**
  - art. 2º, parágrafo único, II: práticas educativas não escolares incluem capacitação profissional;
  - art. 3º: contam as horas de efetiva participação;
  - art. 4º: cada atividade precisa de projeto com carga horária, responsável e conteúdo (modelo das "trilhas");
  - art. 5º: remição pela leitura, com 4 dias por obra lida e avaliada, até 12 obras em 12 meses, 21 a 30 dias de leitura e relatório avaliado por comissão.
- **Onde foi utilizada:** perguntas 1, 2 e 3; modelo de dados das trilhas; regra da leitura (`app/remicao.php`).

### B3 — Reincidência criminal no Brasil (relatório prévio)

- **Autor ou instituição:** Departamento Penitenciário Nacional (Depen, atual Senappen), com a Universidade Federal de Pernambuco
- **Publicação:** 2022
- **Link ou identificação da fonte:** https://www.gov.br/senappen/pt-br/assuntos/noticias/depen-divulga-relatorio-previo-de-estudo-inedito-sobre-reincidencia-criminal-no-brasil
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** reincidência de 21,2% em até 1 ano e de 33,5% em até 5 anos, pela definição 1 do estudo. O valor de 38,9%, que circula na imprensa, não foi usado por não constar da tabela oficial.
- **Onde foi utilizada:** perguntas 1, 2 e 4.

### B4 — Reincidência criminal no Brasil (relatório de pesquisa)

- **Autor ou instituição:** Instituto de Pesquisa Econômica Aplicada (IPEA) e Conselho Nacional de Justiça
- **Publicação:** 2015
- **Link ou identificação da fonte:** https://www.cnj.jus.br/um-em-cada-quatro-condenados-reincide-no-crime-aponta-pesquisa
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** taxa de reincidência de 24,4% numa amostra de cinco unidades da federação.
- **Onde foi utilizada:** pergunta 1.

### B5 — Senappen divulga informações penitenciárias referentes ao segundo semestre de 2024

- **Autor ou instituição:** Agência Gov (EBC), com dados do SISDEPEN/Senappen
- **Publicação:** abril de 2025
- **Link ou identificação da fonte:** https://agenciagov.ebc.com.br/noticias/202504/senappen-divulga-informacoes-penitenciarias-referentes-ao-segundo-semestre-de-2024
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** 151.666 pessoas em atividades educacionais e 674.016 pessoas em celas físicas. O percentual de cerca de 22,5% é cálculo próprio a partir desses dois números, não um dado publicado pela fonte.
- **Onde foi utilizada:** pergunta 1.

### B6 — Estudo sobre egressos do sistema prisional em Minas Gerais (Programa de Inclusão Social de Egressos, 2017 a 2020)

- **Autor ou instituição:** Dilemas: Revista de Estudos de Conflito e Controle Social (UFRJ), via SciELO
- **Publicação:** artigo disponível na SciELO
- **Link ou identificação da fonte:** https://www.scielo.br/j/dilemas/a/6hbFT3NpWGZtZMVJr5BgjNC?format=pdf&lang=pt
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** entre os egressos acompanhados, 10,3% com carteira assinada e 40,2% desempregados; o estigma de ex-detento aparece como barreira ao emprego.
- **Onde foi utilizada:** perguntas 1, 2 e 4.

### B7 — API de malhas geográficas v3 (unidades da federação do Brasil)

- **Autor ou instituição:** Instituto Brasileiro de Geografia e Estatística (IBGE)
- **Publicação:** serviço online
- **Link ou identificação da fonte:** https://servicodados.ibge.gov.br/api/v3/malhas/paises/BR?formato=application/vnd.geo+json&qualidade=minima&intrarregiao=UF
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** contornos das 27 UFs, convertidos em SVG por `tools/gerar_mapa.php`.
- **Onde foi utilizada:** mapa da página inicial; pergunta 3.

### B8 — Lucide (biblioteca de ícones)

- **Autor ou instituição:** Lucide Contributors, licença ISC
- **Publicação:** versão 0.469.0 (pacote `lucide-static`)
- **Link ou identificação da fonte:** https://lucide.dev
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** ícones em SVG inline da interface.
- **Onde foi utilizada:** `app/icons/`; pergunta 3.

### B9 — Decreto nº 9.450, de 24 de julho de 2018 (Política Nacional de Trabalho no âmbito do Sistema Prisional)

- **Autor ou instituição:** Presidência da República (Planalto)
- **Publicação:** 2018
- **Link ou identificação da fonte:** https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2018/decreto/d9450.htm
- **Data de acesso:** 20/12/2026
- **Informação utilizada:**
  - art. 5º: contratação de serviços pela administração federal com valor anual acima de R$ 330 mil exige emprego de presos e egressos; §4º permite dispensa justificada quando for inviável;
  - art. 6º: 3% das vagas até 200 funcionários, 4% de 201 a 500, 5% de 501 a 1.000 e 6% acima de 1.000.
- **Onde foi utilizada:** pergunta 2; painel da cota na vitrine (`app/remicao.php`, `painel_pnat`).

### B10 — Escritórios Sociais ressignificam cidadania para milhares de pessoas egressas

- **Autor ou instituição:** Conselho Nacional de Justiça (programa Fazendo Justiça, com o PNUD)
- **Publicação:** notícia do CNJ
- **Link ou identificação da fonte:** https://www.cnj.jus.br/escritorios-sociais-ressignificam-cidadania-para-milhares-de-pessoas-egressas/
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** o Escritório Social é um serviço público, mantido pelo Executivo com o Judiciário, que atende pessoas egressas e suas famílias com qualificação, documentação, moradia e saúde.
- **Onde foi utilizada:** perguntas 2 e 3; troca do contato da unidade pelo do Escritório Social depois da saída.

### B11 — Portaria Senappen nº 247, de 6 de setembro de 2023 (Selo Resgata, 5º ciclo)

- **Autor ou instituição:** Secretaria Nacional de Políticas Penais (Senappen), Ministério da Justiça e Segurança Pública
- **Publicação:** 2023
- **Link ou identificação da fonte:** https://www.gov.br/senappen/pt-br/assuntos/noticias/5o-ciclo-de-concessao-do-selo-resgata-de-responsabilidade-social-pelo-trabalho-no-sistema-penal/SEI_MJ25373986Portaria.pdf
- **Data de acesso:** 20/12/2026
- **Informação utilizada:** o Selo Resgata reconhece empresas, órgãos públicos e empreendimentos que contratam pessoas presas, cumprindo alternativas penais ou egressas. Os critérios mudam a cada ciclo; por isso o sistema só cita o selo e não calcula elegibilidade.
- **Onde foi utilizada:** pergunta 2; texto do painel da cota na vitrine.
