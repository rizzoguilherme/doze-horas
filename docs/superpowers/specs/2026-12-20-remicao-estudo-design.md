# Design — Sistema de remição pelo estudo e ponte com empresas

Data: 2026-12-20 · Contexto: Hackathon de Natal Papo de Dev RJ (tema Segurança Pública).
Repositório do evento: https://github.com/thaissacarvalho/hackaton-natal-papo-de-dev

## Intenção e porquê

Pessoas presas que se dedicam a estudar uma nova habilidade devem ter esse esforço
**comprovado** e **recompensado**, e isso deve abrir portas de emprego na saída.
A recompensa já existe em lei: a **remição pelo estudo** (Lei de Execução Penal,
Lei 7.210/1984, art. 126), que desconta 1 dia de pena a cada 12 horas de estudo.
O sistema registra e comprova essas horas, calcula a remição e usa o mesmo dado
comprovado para mostrar a empresas, de forma anônima, perfis de habilidade.
Reinserção reduz reincidência — esse é o vínculo com Segurança Pública.

O anonimato combate o estigma: a empresa avalia competência antes de saber quem é
a pessoa; a identidade só é revelada com consentimento do preso.

## Restrições (do regulamento do evento)

- Prazo de entrega: **21/12/2026, 18h (Brasília)**. Cerca de um dia de trabalho.
- Aplicação deve ser **publicada na HostGator** (hospedagem compartilhada → PHP).
- **Proibido usar dados pessoais reais.** Todos os dados são fictícios e marcados
  como tal na interface ("FICTÍCIO") e na documentação.
- Entregáveis obrigatórios além do app: README (template do evento),
  `docs/perguntas-projeto.md` com 4 respostas, pitch (vídeo ≤1min30 ou descritivo
  com prints), bibliografia associando cada afirmação à fonte.
- Pesos: criatividade 30%, impacto social 25%, escalabilidade 20%, técnica 15%,
  documentação 10%. Escalabilidade = potencial de alcance/replicação, não infra.
- Credenciais reais nunca no repositório; `.env.example` ou equivalente documentado.

## Objetivos

- Percurso principal completo e funcionando no ar (ver abaixo).
- Cálculo de remição fiel à regra legal adotada.
- Certificado verificável publicamente por código, sem expor identidade.
- Vitrine anônima para empresas com manifestação de interesse e fluxo de consentimento.
- Painel de impacto com indicadores que permitem verificar o benefício.

## Não-objetivos

- Login ou acesso do preso (presos em geral não têm internet).
- Integração com o SEEU ou qualquer sistema oficial.
- Conteúdo dos cursos / plataforma de ensino.
- Arquitetura para grande volume.

## Anti-objetivos (fracasso mesmo funcionando)

- Expor identidade ou dados da condenação antes do consentimento.
- Parecer usar dados reais de pessoas.
- Visual genérico de "template gerado por IA".
- Percurso principal incompleto por excesso de telas secundárias.

## Abordagens consideradas

1. **PHP puro + SQLite (escolhida).** Roda nativo na HostGator, banco em arquivo,
   deploy = enviar arquivos. Dados persistem e verificação funciona de qualquer lugar.
2. PHP + MySQL. Mesmo resultado, mais passos de deploy (criar banco no cPanel) sem
   ganho para a avaliação.
3. Site estático com localStorage. Mais rápido, mas certificado emitido num
   navegador não é verificável em outro — quebra o ponto central (comprovação).

Node/Python descartados: hospedagem compartilhada da HostGator não os roda de forma simples.
Escolha do usuário: SQLite, com atenção à escalabilidade (atendida abaixo).

## Papéis

- **Unidade prisional** (login): cadastra presos e trilhas, lança horas, emite
  certificados, registra consentimento.
- **Empresa** (login): navega na vitrine anônima, manifesta interesse.
- **Público** (sem login): verifica certificado por código.

## Percurso principal

1. Unidade lança horas de estudo de um preso numa trilha (data, horas).
2. Sistema calcula remição: **1 dia a cada 12h, distribuídas em no mínimo 3 dias**
   (LEP art. 126, §1º, I). Regra adotada: contam no máximo **4h por dia** por preso;
   remição = floor(horas_válidas / 12) dias.
3. Ao completar a carga horária da trilha, unidade emite **certificado com código**
   único. Página pública `/verificar` mostra trilha, horas, unidade, data — sem nome.
4. Empresa vê perfil anônimo (ex.: "Perfil #A7K2 · Elétrica predial · 120h ·
   Unidade X") e clica em "Manifestar interesse".
5. Unidade vê o interesse, registra se o preso **aceitou ou recusou**. Se aceitou,
   a empresa passa a ver o nome (fictício) e o contato da unidade.

## Escalabilidade (decisões)

- Multi-unidade desde o início: cada unidade vê só seus presos; nova unidade/estado
  = novo cadastro, sem código novo.
- Acesso a banco via PDO, DSN em `config.php`: trocar SQLite por MySQL é uma linha.
- Trilhas cadastráveis (nome, habilidade, carga horária), nada fixo no código.
- Código aberto + script de seed fictício: qualquer instituição sobe uma cópia.
- Painel de impacto: horas registradas, dias remidos, certificados emitidos,
  interesses, consentimentos aceitos.

## Dados fictícios

Seed com algumas unidades, empresas, presos (nomes claramente inventados),
trilhas e lançamentos. Selo "FICTÍCIO" visível nas telas. Documentar como foram gerados.

## Design visual

Requisitos: evitar visual genérico de IA, ser interessante, manter clareza no
percurso principal.

**Referência do usuário:** "VOX Style Map Animation" (Pinterest, pin 1092052609654993751):
mapa escuro com textura de relevo em cinza, trama de pontos sutil, região destacada
acesa em verde-azulado translúcido com contorno fino, clima editorial/documental.

**Decisões:**
- **Tema escuro em todo o site** (decisão do usuário), com linguagem editorial/jornalística.
- **Página inicial = mapa do Brasil por estados** (SVG, sem imagem de satélite).
  Estados com unidade cadastrada acendem em verde-azulado, com animação suave de
  entrada. Os demais ficam apagados. Ao passar o mouse num estado aceso, aparecem
  os números dele. Ao lado ficam os totais do painel de impacto: estados participantes,
  horas, dias remidos, interesses.
- Textura via trama de pontos + granulado (CSS/SVG), sem assets licenciados.
- Nova unidade cadastrada → estado acende automaticamente (escalabilidade visível).
- Selo "DADOS FICTÍCIOS" sempre visível.
- Detalhes de tipografia e paleta exata: decisão do builder, seguindo a referência.
- Unidade passa a ter campo **UF** (necessário para o mapa).

## Decisões tomadas pelo Claude (após revisão; usuário pode corrigir)

- **Contas:** unidades e empresas vêm só do seed. Sem autocadastro nem papel admin.
  A escalabilidade é demonstrada pelo modelo multi-unidade e pelo seed, e documentada
  como caminho ("nova unidade = novo registro").
- **Perfil anônimo:** um por preso, agregando todos os certificados dele.
  O preso aparece na vitrine só depois do 1º certificado **e** se a unidade registrou
  que ele aceitou ser listado anonimamente (opt-in). O ID do perfil é aleatório e não
  aparece na página pública do certificado, para impedir cruzamento.
- **Horas:** tanto a remição quanto a conclusão da trilha usam as horas válidas
  (teto de 4h/dia). As horas brutas também são guardadas e exibidas.
- **Bônus de 1/3 (LEP art. 126, §5º):** não é aplicado. O §5º vale para conclusão de
  ensino fundamental, médio ou superior, e as trilhas aqui são cursos de habilidade.
  A limitação fica documentada.
- **Entregáveis não-app no plano:** README do template do evento,
  `docs/perguntas-projeto.md` (4 perguntas do template), bibliografia e pitch em
  **descritivo com prints** (vale o mesmo que vídeo pelo regulamento). Os prints
  dependem do app já publicado.
- **Segurança do banco:** o arquivo `.sqlite` fica fora da raiz pública quando possível.
  Se não for, fica numa pasta com `.htaccess` `Deny from all`. As rotas funcionam
  sem `mod_rewrite` (ex.: `verificar.php?codigo=`).

## Fontes verificadas (acesso 2026-12-20)

- LEP art. 126 §1º I (12h = 1 dia, em no mínimo 3 dias; inclui "profissionalizante" e
  "requalificação profissional"), §2º (presencial ou EaD, certificadas pelas autoridades
  educacionais), §5º (+1/3 só na conclusão de ensino fundamental/médio/superior),
  art. 127 (falta grave revoga até 1/3), art. 128 (tempo remido = pena cumprida).
  https://www.planalto.gov.br/ccivil_03/leis/l7210.htm
- CNJ Res. 391/2021: art. 2º p.ú. II (práticas não-escolares incluem capacitação
  profissional), art. 3º (horas de efetiva participação, independentemente de
  aproveitamento), art. 4º (exige projeto com carga horária, responsável, conteúdo).
  https://atos.cnj.jus.br/atos/detalhar/3918
- Reincidência DEPEN/UFPE 2022: 21,2% em 1 ano; 33,5% em 5 anos (definição 1).
  https://www.gov.br/senappen/pt-br/assuntos/noticias/depen-divulga-relatorio-previo-de-estudo-inedito-sobre-reincidencia-criminal-no-brasil
  (não usar o "38,9%" que circula na mídia, ausente na tabela oficial)
- IPEA/CNJ 2015: 24,4% de reincidência (5 UFs).
  https://www.cnj.jus.br/um-em-cada-quatro-condenados-reincide-no-crime-aponta-pesquisa
- SISDEPEN 2º sem/2024: 151.666 pessoas em atividades educacionais de 674.016 em celas
  físicas (~22,5%, cálculo próprio).
  https://agenciagov.ebc.com.br/noticias/202504/senappen-divulga-informacoes-penitenciarias-referentes-ao-segundo-semestre-de-2024
- Dilemas/SciELO (PrEsp MG 2017–2020): 10,3% com carteira assinada, 40,2% desempregados
  entre egressos; estigma como barreira.
  https://www.scielo.br/j/dilemas/a/6hbFT3NpWGZtZMVJr5BgjNC?format=pdf&lang=pt

## Decisões da sabatina (rodada 1, aprovadas pelo usuário)

- Posicionamento: "infraestrutura de confiança", não plataforma de cursos.
  Mote: "cada hora de estudo vira um dia a menos de pena e um ponto a mais de confiança".
- Pitch: vídeo ≤1min20 como pitch oficial + prints no README. Gravado após o deploy.
- Design system: `tokens.css` (cor, tipo, espaço, raio) + componentes em CSS puro,
  sem build; documentado em `docs/design-system.md`. Serifa editorial nos títulos,
  sans no texto, mono em números/códigos; verde-azulado como único acento.
- Banco: unidades(uf), usuarios(papel), presos(codigo_perfil, nome_ficticio,
  opt_in_vitrine), trilhas, lancamentos, certificados, empresas, interesses(status).
  Remição e horas válidas calculadas na hora, com teste automatizado do cálculo.
- Prioridade: percurso principal → deploy → README/perguntas/bibliografia → mapa → vídeo.
  Congelar código 21/12 14h; e-mail até 17h. Vídeo é o primeiro corte (vira descritivo).
- HostGator: Plano P ativo, domínio temporário
  `guilhermerizzo1796816728241.0541582.meusitehostgator.com.br`, servidor br1046.
  Deploy via cPanel/Gerenciador de Arquivos; fallback MySQL se faltar `pdo_sqlite`.
- Mapa: 4 unidades fictícias em 4 UFs, aviso "SIMULAÇÃO: unidades e números fictícios"
  dentro do mapa.
- Repositório: público novo em github.com/rizzoguilherme, criado em 20/12.
  Usuário envia o e-mail; Claude só prepara o texto.
- **Falta grave (LEP art. 127):** o sistema registra a revogação de até 1/3 do tempo remido.
- **Certificação:** feita por autoridade educacional **fictícia**, identificada como tal.

## Decisões da sabatina (rodada 2 e stack, aprovadas pelo usuário)

- **Nome: Doze Horas** (12h de estudo = 1 dia remido).
- **Falta grave:** unidade registra decisão judicial fictícia (nº processo, data,
  dias revogados). Sistema recusa revogar mais de 1/3 do remido até a data.
  Remição exibida = remidos − revogados. Falta grave **nunca** visível à empresa
  (nem vitrine, nem certificado). Regra do 1/3 com teste.
- **Trilha = projeto (CNJ Res. 391 art. 4º):** nome, habilidade, carga horária,
  responsável, conteúdo resumido, instituição certificadora fictícia
  (ex.: "Escola Técnica Fictícia Delta", selo FICTÍCIA). Certificado mostra
  "Certificado por: [instituição] (FICTÍCIA)". Seed: elétrica predial, panificação,
  programação web básica.
- **Vídeo:** Claude prepara roteiro e cenas (HyperFrames + gravações de tela automatizadas
  do site no ar + legendas); narração gravada pelo usuário no celular. Fallback: voz
  sintética pt-BR. Publicação no YouTube não listado pelo usuário.
- **Tipografia:** Newsreader (títulos), IBM Plex Sans (texto), IBM Plex Mono
  (números/códigos), via Google Fonts. Sem Inter.
- **Avaliador:** botões "Entrar como Unidade (demo)" / "Entrar como Empresa (demo)"
  e "Restaurar dados de demonstração" (recria o seed). README explica que restaurar
  dados não altera a versão entregue.
- **Stack:** PHP 8.4 puro (já ativo no domínio), HTML/CSS/JS vanilla, sem build.
  **Motion** (pacote `motion`, API JS vanilla) para animações, incluindo o mapa.
  Ícones **Lucide** como SVG inline. Skill `/frontend-design` aplicada na construção
  das telas. 21st e React descartados (custo de build; MCP do 21st não conectado).
- Hospedagem verificada: cPanel sem Node/Python; tem Git, SSH, Gerenciador de arquivos.

## Pendente do usuário

- Nenhum. Fato a confirmar no início da construção: `pdo_sqlite` habilitado
  (arquivo de teste no servidor; se ausente, DSN MySQL).

## Deixado ao builder

- Estrutura de pastas, esquema de tabelas, roteamento simples.
- Formato do código do certificado (curto, legível, não sequencial).
- Autenticação simples por sessão PHP com senhas em hash; credenciais de demonstração
  fictícias documentadas para o avaliador.
