# Doze Horas

**Hackathon de Natal — Papo de Dev RJ · 2026**  
**Tema:** Segurança Pública  
**Participante:** Guilherme Rizzo  
**Área de atuação:** Full Stack  
**Formato da entrega:** Aplicação web  
**Pitch:** [vídeo de 1min12 no YouTube](https://youtu.be/jdZlXx8ng9M) e descritivo com prints no [documento complementar](docs/perguntas-projeto.md#4-faça-o-pitch-do-seu-projeto)  
**Perfil para divulgação em caso de premiação:** https://github.com/rizzoguilherme

## Sobre o projeto

A Lei de Execução Penal desconta um dia de pena a cada 12 horas de estudo (LEP, art. 126), e a Resolução CNJ 391/2021 soma quatro dias por livro lido e validado por comissão, até 12 livros em 12 meses. Na prática, esses registros ficam soltos, o que a pessoa aprendeu não vira prova que um empregador aceite e, na saída, o estigma fecha a porta antes de alguém olhar a habilidade.

O **Doze Horas** registra as horas de estudo e os livros validados que a unidade prisional lança e calcula a remição pelas regras da LEP e da Resolução CNJ 391/2021. Com esses registros, gera o extrato e o relatório mensal para a Vara de Execuções Penais e emite certificados que qualquer pessoa confere por código ou QR Code. Se a pessoa autorizar, as empresas veem um perfil anônimo com as habilidades certificadas, e o nome só aparece quando ela aceita o contato. Depois da saída, o acompanhamento passa ao Escritório Social do estado.

Mote: *doze horas de estudo valem um dia a menos de pena e um ponto a mais de confiança.*

Quem usa: a equipe da unidade prisional (cadastra as pessoas e lança as horas), os Escritórios Sociais estaduais (acompanham egressos após a saída), as empresas que contratam egressos, a equipe técnica (acessos e auditoria) e qualquer pessoa ou juízo que precise conferir um certificado. A pessoa presa não usa o sistema, porque em geral não tem acesso à internet.

## Acesso à entrega

Aplicação na HostGator: https://guilhermerizzo1796816728241.0541582.meusitehostgator.com.br

**Código-fonte, quando aplicável:** https://github.com/rizzoguilherme/doze-horas

## Versão entregue

**Identificação da versão:** tag [`entrega-2026-12-21`](https://github.com/rizzoguilherme/doze-horas/releases/tag/entrega-2026-12-21). O hash completo do commit vai no e-mail de submissão.

A aplicação no ar corresponde a esse commit. O repositório, o site e o vídeo ficam sem alteração e acessíveis de 21 a 25/12/2026. Restaurar os dados de demonstração pelo painel `/dev` recria o banco fictício e não altera o código entregue.

## Funcionalidades e resultados

- Página inicial com mapa do Brasil (malha do IBGE). Os estados com unidades participantes acendem com a sigla (`RN`, `BA`, `MG`, `RJ`). Um clique ou toque no estado, no mapa, na lista ou na tabela, dá zoom e mostra os números dele no painel ao lado; outro clique ou `Esc` volta ao Brasil. Os totais (horas válidas, dias remidos já descontada a falta grave, certificados, interesses e contratações) são calculados do banco a cada visita.
- Login único com papéis (IAM/RBAC) e painel Dev (`/dev/index.php`). Entrada por e-mail e senha (`password_hash`/`password_verify`) com os papéis `unidade`, `escritorio`, `gestor`, `empresa` e `dev`; para a avaliação, a tela de entrada também tem botões que entram com um clique. No painel `/dev` dá para criar acessos, mudar papel e vínculo, ver a matriz RBAC e a trilha de auditoria e restaurar a demonstração. O `dev` cuida só de acessos e ambiente: não cadastra cursos nem mexe em dados das pessoas. A matriz vale de verdade: cada ação gravada confere a permissão do papel no servidor (`exigir_permissao()`), e um teste garante que nenhuma tela usa permissão fora da matriz.
- Trilha de auditoria só de inclusão (a aplicação nunca altera nem apaga um registro): data e hora, quem fez (e-mail e papel), a ação e os detalhes de cada cadastro, lançamento de horas, certificado, estorno, falta grave, autorização de perfil, curso desativado, interesse e mudança de acesso.
- Painel da unidade: lista as pessoas com código `P-XXXX`, horas válidas, dias remidos, revogações e saldo. O cadastro de uma pessoa nova gera um `P-XXXX` único.
- Lançamento de horas por trilha, com as regras aplicadas no servidor:
  - só nos cursos oferecidos naquela unidade;
  - no máximo 4 horas válidas por dia, somando todas as trilhas (12 horas distribuídas em pelo menos 3 dias, LEP art. 126, §1º, I);
  - 12 horas válidas = 1 dia remido, calculado a partir dos lançamentos. A ficha mostra também o saldo de horas que sobrou e quanto falta para o certificado de cada trilha.
- Correção sem apagar: lançamento de horas ou livro registrado por engano é estornado com motivo obrigatório. O registro sai do cálculo da remição, do extrato e do relatório, mas continua no histórico e na auditoria. O sistema recusa o estorno de horas de curso já certificado e o que deixaria a falta grave acima de 1/3 do tempo remido.
- Remição pela leitura (Resolução CNJ 391/2021, art. 5º): a leitura não conta horas. Cada livro lido, com relatório validado pela comissão, remite 4 dias, até 12 livros em qualquer janela de 12 meses (no máximo 48 dias por ano). A unidade registra o livro e a data da validação; o sistema recusa o 13º livro, exibe a estante de livros lidos na ficha da pessoa e soma os dias no saldo, no extrato e no relatório mensal.
- Saída e painel do Escritório Social (`/escritorio/index.php`): quando a pessoa sai, a unidade registra a data. O histórico e os certificados continuam valendo, a unidade para de lançar estudo e o acompanhamento passa ao Escritório Social do estado, que tem login próprio (isolado por UF) para acompanhar egressos, gerenciar o opt-in na vitrine e responder interesses de empresas. Com o aceite, o contato exibido à empresa passa a ser o Escritório Social do estado.
- Extrato de remição para a VEP (`/unidade/extrato.php`): folha A4 para imprimir ou salvar em PDF, com código de integridade (`EXT-XXXXXXXX`), quadro legal, revogações do art. 127, lançamentos em ordem de data, campos de assinatura e páginas numeradas.
- Relatório mensal para a VEP (`/unidade/relatorio.php`): o art. 129 da LEP manda a unidade enviar todo mês ao juízo a relação de quem estudou. O relatório sai pronto por mês: horas, dias remidos, revogações, certificados e saldo de cada pessoa, com código de conferência (`REL-XXXXXXXX`) e impressão A4.
- Catálogo público de cursos (`/cursos.php`): o que se estuda em cada unidade, com modalidade (presencial, EAD, híbrido ou leitura), dias, horário, local, vagas, como a aula acontece, quem ensina e quem certifica. Filtro por estado.
- Especializações: vários cursos da mesma área em sequência (ex.: *Eletricista instalador* = NR-10 + Elétrica predial + Energia solar, 240h). Quem tem o certificado de todos os cursos conclui a especialização, que aparece na ficha da unidade e no perfil anônimo para empresas.
- Gestor estadual (`/gestor/index.php`): a secretaria de administração penitenciária de cada estado cuida do catálogo. Cria cursos, oferece cada um nas unidades do seu estado (modalidade, agenda, vagas) e monta especializações; não enxerga nem altera ofertas de outros estados. Curso que deixou de existir é desativado, não apagado: sai do catálogo e não recebe lançamentos, mas os certificados já emitidos continuam verificáveis. Também dá para encerrar a oferta de um curso numa unidade só. Se outro estado ainda oferece o curso, o gestor não pode desativá-lo para todos: encerra só as ofertas do próprio estado. O catálogo público mostra a mudança na hora.
- Certificado com código público e QR Code: ao completar a carga horária da trilha, a unidade emite o código `DH-XXXX-XXXX`. O QR Code, gerado em PHP puro (`app/qr.php`), aponta para a consulta pública e, lido pelo celular, abre a certidão.
- Falta grave (LEP, art. 127): a unidade registra a decisão judicial (fictícia) e confirma antes de gravar. O sistema não deixa revogar mais de 1/3 do tempo remido até a data. A falta grave nunca aparece para empresas.
- Vitrine anônima para empresas: só entram pessoas com certificado que autorizaram o perfil (`P-XXXX`). A empresa filtra por habilidade e estado e vê as habilidades certificadas, as trilhas "em formação" e os interesses que já enviou.
- Consentimento: a unidade pergunta à pessoa e registra "aceitou" ou "recusou". Só com o aceite a empresa vê o nome (fictício) e o contato da unidade, ou do Escritório Social se a pessoa já saiu.
- Contratação e indicador de impacto: depois do aceite, a empresa registra a contratação. O número de contratações aparece na página inicial, ao lado de horas, dias remidos e certificados.
- Cota do Decreto 9.450/2018: a empresa com contrato de serviços com a União informa os postos do contrato. A vitrine mostra o percentual exigido (3% até 200 postos, 4% até 500, 5% até 1.000 e 6% acima disso), quantas vagas isso dá e quantas já foram preenchidas pelo Doze Horas. Empresas sem contrato federal não veem o painel.
- Verificação pública de certificado, com códigos de exemplo clicáveis na demonstração. Mostra trilha, horas, instituição, unidade, data e QR Code. O nome e o código do perfil ficam de fora.
- API pública de verificação (`GET /api/verificar?codigo=DH-XXXX-XXXX`): responde em JSON (200 válido, 400 formato inválido, 404 inexistente), com CORS aberto, para sistemas de RH conferirem certificados sem intervenção manual. Também não traz nome nem código de perfil.
- LGPD na prática: página pública de privacidade (`/privacidade.php`) com controlador, bases legais, quem vê o quê e direitos do titular; a ficha da pessoa mostra o histórico de consentimento (quem autorizou a vitrine, quando, e cada vez que uma empresa viu a identidade); toda abertura de ficha fica na trilha de auditoria.
- Segurança do navegador: cookie de sessão `HttpOnly`, `SameSite=Lax` e `Secure` em HTTPS; cabeçalhos `Content-Security-Policy` (sem script inline), `X-Frame-Options`, `X-Content-Type-Options` e `Referrer-Policy`; token CSRF em todo formulário.
- 55 testes automatizados das regras (histórico de consentimento, páginas sem script inline, escopo do gestor estadual por UF, estorno, curso desativado, atualização de esquema sem perda de dados, teto diário, 12h = 1 dia, leitura a 4 dias por obra com teto de 12, limite de 1/3 da falta grave, saída e login/isolamento do Escritório Social por UF, contratação e cota do Decreto 9.450, isolamento entre unidades, lançamento só em curso da unidade, cadastro de pessoa, IAM/login único/RBAC, trilha de auditoria, extrato VEP, relatório mensal, API de verificação, cursos e especializações, QR Code ISO, anonimato da vitrine, certificados e seed determinístico).

## Tecnologias utilizadas

- PHP 8.4 puro, sem framework e sem etapa de build. Roda direto na hospedagem compartilhada da HostGator.
- SQLite via PDO, num arquivo fora da pasta pública. Para usar MySQL basta configurar `DB_DSN`.
- HTML, CSS e JavaScript nativos, sem framework de interface e sem dependências JS externas. O visual imita quadro-negro e giz (fundo verde-lousa, texto cor de giz, destaque em giz amarelo); os documentos imprimem em papel branco A4. Detalhes em [`docs/design-system.md`](docs/design-system.md).
- Gerador de QR Code SVG em PHP puro (`app/qr.php`, ISO/IEC 18004, modo Byte, ECC-L), sem chamada externa.
- Lucide 0.469.0 nos ícones, em SVG inline. O símbolo da marca (livro aberto sobre uma ponte) é próprio, em SVG inline e no `favicon.svg`.
- Malha territorial do IBGE (API de malhas v3) para o mapa, convertida em SVG por [`tools/gerar_mapa.php`](tools/gerar_mapa.php) em 20/12/2026.
- Fontes: Hanken Grotesk, Newsreader e IBM Plex Mono (Google Fonts).
- Deploy pelo Git Version Control do cPanel com [`.cpanel.yml`](.cpanel.yml).
- Uso de IA: o projeto foi feito com Claude Code (Anthropic) e Gemini (Google) como assistentes de programação, revisão de design, pesquisa de referências, testes e documentação. Eu revisei e aprovei as decisões de produto, as regras legais e as escolhas visuais.

## Como executar e testar

Requisitos: PHP 8.2 ou superior com a extensão `pdo_sqlite`.

```bash
git clone https://github.com/rizzoguilherme/doze-horas.git
cd doze-horas
php tests/run.php            # roda os testes; esperado: OK 55
php -S localhost:8017 -t public
```

Abra http://localhost:8017. Na primeira visita o banco `data/doze.sqlite` é criado e preenchido com os dados fictícios.

Para regerar o mapa a partir do IBGE (opcional, precisa de internet): `php tools/gerar_mapa.php`.

## Percurso para avaliação

Leva cerca de 60 segundos.

Todos os dados são **fictícios**: pessoas, unidades, empresas, instituições e números. Só a malha do mapa (IBGE) e as regras legais são reais. A senha padrão de todas as contas demo é **`demo123`** (e a tela de entrada também oferece botões de acesso rápido em 1 clique).

1. Abra a [página inicial](https://guilhermerizzo1796816728241.0541582.meusitehostgator.com.br). Quatro estados acendem (`RN`, `BA`, `MG`, `RJ`). Clique num estado, ou numa linha da tabela, para ver os números dele.
2. Clique em **Entrar na demonstração** e entre na **Unidade Prisional Fictícia Alfa (RJ)** (`alfa@dozehoras.demo` / `demo123`).
   - Teste cadastrar uma nova pessoa em **+ Cadastrar nova pessoa em estudo** (gera `P-XXXX` automático).
   - Abra **Dorival Ancião Prates** (faltam só **4h** para concluir *Programação web básica*): lance 4h hoje, tente lançar +1h no mesmo dia (recusado pelo teto de 4h), clique em **Emitir certificado** e abra **Emitir extrato para VEP** para ver a folha imprimível com hash de integridade.
   - Volte a **Pessoas da unidade** e abra **Relatório mensal para a VEP** (imprime em uma página A4).
   - Abra **Anselmo Vidal Tavares** para ver a especialização *Eletricista instalador* concluída (3 de 3 cursos).
   - Abra **Benício Prado Lustosa** para ver a estante de **Livros lidos** e registre mais um livro em **Registrar livro lido**: são +4 dias no saldo. Em **Registrar saída**, veja como a pessoa vira egressa.
3. Saia e entre no **Escritório Social Fictício do Rio Grande do Norte** (`escritorio.rn@dozehoras.demo` / `demo123`) para ver a pessoa egressa acompanhada e responder ao interesse pendente da Construtora Aurora, ou no **Escritório Social da Bahia** (`escritorio.ba@dozehoras.demo`) para ver a egressa já contratada.
4. Saia e entre como **Construtora Fictícia Aurora** (`aurora@dozehoras.demo` / `demo123`). Na vitrine em diretório, filtre por habilidade ou estado, veja `P-36EW` (já com contato aceito) e `P-DFUV` (com a nova habilidade certificada), e manifeste interesse em outro perfil. No alto da vitrine fica a cota do Decreto 9.450/2018; abra `P-36EW` e clique em **Registrar contratação** para ver a cota e o contador da página inicial subirem. Na **Tech Fictícia Ponte** (`techponte@dozehoras.demo`), o perfil `P-AAD2` já foi contratado e, como a pessoa saiu, o contato é o Escritório Social da Bahia.
5. Em **Cursos**, veja as especializações e como as aulas acontecem em cada unidade.
6. Em **Verificar certificado**, clique em um código de exemplo (como `DH-H282-5TDS`) para ver a certidão. Aponte a câmera do celular para o QR Code: ele abre a certidão, sem nunca expor o nome da pessoa. A mesma consulta em JSON: `/api/verificar?codigo=DH-H282-5TDS`.
7. Entre como **Gestor estadual (RJ)** (`gestor.rj@dozehoras.demo` / `demo123`). Em **Cursos do estado**, cadastre um curso, oferte numa unidade do RJ ou desative um curso que deixou de existir.
8. Entre como **Equipe Dev / IAM** (`dev@dozehoras.demo` / `demo123`). Ali você cria usuários e muda papéis e vê na **Trilha de auditoria** o que acabou de fazer. **Restaurar demo** volta tudo ao início.

## Configuração e variáveis de ambiente

Nenhuma variável é obrigatória: sem configuração, o app usa SQLite em `data/doze.sqlite`. Para usar MySQL, defina as variáveis do [`.env.example`](.env.example) no ambiente do servidor (por exemplo, `SetEnv` no `.htaccess`):

| Variável | Finalidade |
|---|---|
| `DB_DSN` | DSN do PDO, ex.: `mysql:host=localhost;dbname=NOME_DO_BANCO;charset=utf8mb4` |
| `DB_USER` | Usuário do banco (só MySQL) |
| `DB_PASS` | Senha do banco (só MySQL), criada por quem hospeda. Nunca commitar o valor real. |

## Organização do projeto

```text
README.md
.cpanel.yml            deploy na HostGator: copia public/ para public_html/
.env.example           variáveis opcionais do banco
app/                   regras e acesso a dados (fora da pasta pública)
  remicao.php          regras puras: teto diário, 12h = 1 dia, 1/3 da falta grave, códigos
  repo.php             consultas e comandos (presos, horas, vitrine, IAM, auditoria, extrato VEP)
  qr.php               gerador QR Code SVG em PHP puro (ISO/IEC 18004)
  seed.php             dados fictícios determinísticos (inclui contas IAM e auditoria inicial)
  schema.sql           16 tabelas (inclui usuarios com IAM, leituras, escritorios_sociais e auditoria)
  auth.php, view.php, icons.php, db.php, config.php
public/                páginas servidas (vira public_html/ no servidor)
  index.php            página inicial com o mapa IBGE e totais ao vivo
  entrar.php           login único (e-mail/senha) + acessos rápidos demo + roteiro 60s
  verificar.php        verificação pública de certificado com QR Code SVG
  cursos.php           catálogo público de cursos e especializações
  api/verificar.php    API JSON de verificação de certificado
  restaurar.php, sair.php, favicon.svg
  unidade/             painel + cadastro de pessoas, prontuário, extrato VEP, relatório mensal, interesses
  escritorio/          painel do Escritório Social por UF, ficha de egressos e interesses
  empresa/             vitrine em diretório e perfil anônimo
  dev/                 painel Dev & IAM (usuários, papéis, auditoria, matriz RBAC, diagnóstico) e cadastro de cursos
  assets/              CSS (tokens, base, app), JS nativo (mapa.js, motion.js), SVG do mapa
tools/gerar_mapa.php   gera o SVG do Brasil a partir da malha do IBGE
tests/                 runner mínimo e 55 testes automatizados
data/                  banco SQLite (ignorado pelo Git)
docs/
  perguntas-projeto.md as quatro respostas e a bibliografia
  design-system.md     direção visual, tokens e padrões de interface
  imagens/             prints do site no ar
  video/               roteiro e legenda do vídeo de pitch
  superpowers/         design e plano de implementação
```

## Documentação complementar

Consulte o documento de [entendimento do projeto](docs/perguntas-projeto.md), com as respostas às quatro perguntas obrigatórias (motivação, impacto social, funcionamento e pitch), além da bibliografia com as fontes que fundamentam as informações apresentadas.

## Limitações e próximos passos

- Certificação fictícia: pela LEP (art. 126, §2º), quem certifica é a autoridade educacional. Aqui as instituições são inventadas e marcadas como tal.
- Sem o acréscimo de 1/3 do art. 126, §5º: o bônus vale só para quem conclui o ensino fundamental, médio ou superior, e os cursos daqui são de habilidade.
- Sem integração com o SEEU (Sistema Eletrônico de Execução Unificado): o extrato é uma folha para anexar ao pedido de remição. Quem decide continua sendo o juízo.
- A pessoa presa não tem login, e as contas de demonstração já vêm criadas. Em produção, o login usaria o Gov.br ou o SSO da secretaria estadual, com MFA e política de senha.
- Os dias remidos que o sistema calcula são uma proposta: pela LEP (art. 126, §8º), quem declara a remição é o juiz. Falta a etapa de homologação, com um papel de leitura para a VEP marcando o que foi declarado.
- A instituição de ensino ainda não tem papel próprio. Em produção, ela confirmaria a carga horária e emitiria os certificados, que hoje saem pela unidade.
- O acesso rápido da demonstração entra em qualquer conta sem senha, inclusive a `dev`, que pode restaurar a demonstração. Em produção, ele sai, junto com a senha comum `demo123`.
- O login não limita tentativas de senha, e o encarregado de dados da página de privacidade é fictício. Em produção, entram limite de tentativas por conta e por IP, o encarregado real da secretaria e o relatório de impacto à proteção de dados (LGPD, art. 38).
- O esquema é atualizado sem apagar dados (`atualizar_esquema()` cria tabelas e colunas que faltam), mas não há backup automático. Em produção, é preciso cópia diária do banco fora do servidor.
- O SQLite atende a demonstração e uma unidade pequena. Para uma rede estadual, o mesmo código roda em MySQL trocando o DSN. Os totais da página inicial são recalculados a cada visita; com muitas pessoas, viram consulta agregada ou cache.
- A cota do Decreto 9.450/2018 conta só as contratações registradas aqui; o decreto permite dispensa quando a contratação é inviável (art. 5º, §4º), e isso fica com o órgão contratante.
- O Selo Resgata (Senappen) é só citado. Os critérios e os prazos mudam a cada ciclo, por portaria, e não foram automatizados.
- Próximos passos: assinatura digital ICP-Brasil no extrato VEP, integração via API com o SEEU, cursos de instituições reais como o Sebrae e o Senai no catálogo e piloto com uma unidade real, uma instituição de ensino parceira e o Escritório Social do estado.

## Materiais complementares — opcional

- Vídeo de pitch: https://youtu.be/jdZlXx8ng9M (roteiro e legenda em [docs/video/](docs/video/))
- Design system: [docs/design-system.md](docs/design-system.md)
