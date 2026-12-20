# Doze Horas

**Hackathon de Natal — Papo de Dev RJ · 2026**  
**Tema:** Segurança Pública  
**Participante:** Guilherme Rizzo  
**Área de atuação:** Full Stack  
**Formato da entrega:** Aplicação web  
**Pitch:** descritivo com prints no [documento complementar](docs/perguntas-projeto.md#4-faça-o-pitch-do-seu-projeto)  
**Perfil para divulgação em caso de premiação:** https://github.com/rizzoguilherme

## Sobre o projeto

A Lei de Execução Penal garante que cada 12 horas de estudo valem um dia a menos de pena (LEP, art. 126). Na prática, essas horas são registradas de forma dispersa, o que a pessoa aprendeu não vira prova que um empregador aceite e, na saída, o estigma fecha a porta antes de alguém olhar a habilidade.

O **Doze Horas** é uma infraestrutura de confiança para essa lei. Não é uma plataforma de cursos: ele registra as horas de estudo lançadas pela unidade prisional, calcula a remição dentro das regras da LEP e da Resolução CNJ 391/2021, emite certificados verificáveis por código e, com o consentimento da pessoa, mostra a empresas um perfil anônimo com as habilidades certificadas. O nome só aparece se a pessoa aceitar o contato.

Mote: *cada hora de estudo vira um dia a menos de pena e um ponto a mais de confiança.*

Público: equipes de unidades prisionais (quem lança as horas), empresas que contratam egressos e qualquer pessoa que precise conferir um certificado. A pessoa presa não usa o sistema diretamente: presos em geral não têm acesso à internet.

## Acesso à entrega

- **Aplicação na HostGator:** https://guilhermerizzo1796816728241.0541582.meusitehostgator.com.br
- **Código-fonte:** https://github.com/rizzoguilherme/doze-horas

## Versão entregue

**Identificação da versão:** *(preenchida no congelamento do código, antes do envio do e-mail)*

A aplicação no ar corresponde a esse commit. Restaurar os dados de demonstração pela própria aplicação recria o banco fictício e não altera o código entregue.

## Funcionalidades e resultados

- **Página inicial com mapa do Brasil:** os estados com unidades participantes acendem e os totais (estados, horas válidas, dias remidos, certificados, interesses) são calculados ao vivo a partir do banco.
- **Painel da unidade:** lista das pessoas da unidade com horas válidas, dias remidos e saldo.
- **Lançamento de horas por trilha**, com as regras aplicadas no servidor:
  - no máximo 4 horas válidas por dia, somando todas as trilhas (12 horas distribuídas em pelo menos 3 dias, LEP art. 126, §1º, I);
  - 12 horas válidas = 1 dia remido, calculado na hora a partir dos lançamentos, sem guardar o resultado.
- **Certificado com código público** (formato `DH-XXXX-XXXX`) ao completar a carga horária da trilha, emitido em nome de uma instituição certificadora fictícia.
- **Falta grave (LEP, art. 127):** a unidade registra a decisão judicial fictícia (processo, data, dias revogados). O sistema recusa revogar mais de 1/3 do tempo remido até a data. A falta grave nunca aparece para empresas.
- **Vitrine anônima para empresas:** só entram pessoas com certificado que autorizaram o perfil (`P-XXXX`). A empresa vê habilidade, horas e unidade, filtra por habilidade e manifesta interesse.
- **Consentimento:** a unidade pergunta à pessoa e registra "aceitou" ou "recusou". Só com o aceite a empresa vê o nome (fictício) e o contato da unidade.
- **Verificação pública de certificado:** mostra trilha, horas, instituição, unidade e data, nunca o nome nem o código do perfil.
- **Botão de restaurar dados de demonstração** para o avaliador repetir o percurso do zero.
- **27 testes automatizados** das regras (teto diário, 12h = 1 dia, limite de 1/3 da falta grave, isolamento entre unidades, nome oculto quando a pessoa recusa, falta grave fora da vitrine, certificados, seed determinístico).

## Tecnologias utilizadas

- **PHP 8.4** puro, sem framework e sem etapa de build. Roda nativo na hospedagem compartilhada da HostGator.
- **SQLite** via PDO (arquivo fora da pasta pública). Trocar para MySQL é só configurar `DB_DSN`.
- **HTML, CSS e JavaScript** sem bibliotecas de interface. Design system próprio em [`docs/design-system.md`](docs/design-system.md).
- **Motion** 15.0.3 (via CDN jsDelivr) para a única animação do site, os estados acendendo no mapa, respeitando `prefers-reduced-motion`.
- **Lucide** 0.469.0 para os ícones, como SVG inline.
- **Malha territorial do IBGE** (API de malhas v3) para o mapa, convertida em SVG por [`tools/gerar_mapa.php`](tools/gerar_mapa.php) em 20/12/2026.
- **Fontes:** Hanken Grotesk, Newsreader e IBM Plex Mono (Google Fonts).
- **Deploy:** Git Version Control do cPanel com [`.cpanel.yml`](.cpanel.yml).
- **Uso de IA:** o projeto foi desenvolvido com o Claude Code (Anthropic) como assistente de programação, na pesquisa das fontes, no código, nos testes e na documentação. As decisões de produto, as regras e as escolhas de design foram revisadas e aprovadas pelo participante.

## Como executar e testar

Requisitos: PHP 8.2 ou superior com a extensão `pdo_sqlite`.

```bash
git clone https://github.com/rizzoguilherme/doze-horas.git
cd doze-horas
php tests/run.php            # roda os testes; esperado: OK 27
php -S localhost:8017 -t public
```

Abra http://localhost:8017. Na primeira visita o banco `data/doze.sqlite` é criado e preenchido com os dados fictícios.

Para regerar o mapa a partir do IBGE (opcional, precisa de internet): `php tools/gerar_mapa.php`.

## Percurso para avaliação

Todos os dados são **fictícios**: pessoas, unidades, empresas, instituições e números. Só a malha do mapa (IBGE) e as regras legais são reais. Não há senha: as contas são de demonstração.

1. Abra a [página inicial](https://guilhermerizzo1796816728241.0541582.meusitehostgator.com.br). Quatro estados acendem (RJ, MG, RN e BA); passe o mouse ou o foco do teclado sobre eles para ver os números.
2. Clique em **Entrar na demonstração** e entre como uma **unidade**. Abra uma pessoa e lance 4 horas numa trilha. Tente lançar mais 1 hora no mesmo dia: o sistema recusa pelo teto de 4h. Veja os dias remidos e, no cartão de falta grave, o limite de 1/3.
3. Volte em **Entrar** e entre como **empresa**. Na vitrine, filtre por habilidade e abra um perfil `P-XXXX`. O perfil `P-36EW`, para a primeira empresa da lista, já tem contato aceito e mostra o nome fictício. Em outro perfil, clique em **Manifestar interesse**.
4. Entre como a **unidade** daquele perfil, abra **Interesses de empresas** e registre se a pessoa aceitou. Volte como empresa: com o aceite, o nome aparece.
5. Em **Verificar certificado**, confira o código `DH-79J2-7J4U`. A página mostra trilha, horas e unidade, sem nome.
6. Para recomeçar, use **Restaurar dados de demonstração** na tela de entrada.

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
  repo.php             consultas e comandos (lançar horas, vitrine, interesses, verificação)
  seed.php             dados fictícios determinísticos
  schema.sql           tabelas
  auth.php, view.php, icons.php, db.php, config.php
public/                páginas servidas (vira public_html/ no servidor)
  index.php            página inicial com o mapa
  entrar.php, restaurar.php, verificar.php
  unidade/             painel, detalhe da pessoa, interesses
  empresa/             vitrine e perfil anônimo
  assets/              CSS (tokens e componentes), JS (Motion), SVG do mapa
tools/gerar_mapa.php   gera o SVG do Brasil a partir da malha do IBGE
tests/                 runner mínimo e testes das regras
data/                  banco SQLite (ignorado pelo Git)
docs/
  perguntas-projeto.md as quatro respostas e a bibliografia
  design-system.md     direção visual, tokens e componentes
  imagens/             prints do site no ar
  superpowers/         design e plano de implementação
```

## Documentação complementar

Consulte o documento de [entendimento do projeto](docs/perguntas-projeto.md), com as respostas às quatro perguntas obrigatórias (motivação, impacto social, funcionamento e pitch), além da bibliografia com as fontes que fundamentam as informações apresentadas.

## Limitações e próximos passos

- **Certificação fictícia:** pela LEP (art. 126, §2º), quem certifica é a autoridade educacional. Aqui as instituições são inventadas e marcadas como tal.
- **Sem o acréscimo de 1/3 do art. 126, §5º:** o bônus vale para a conclusão do ensino fundamental, médio ou superior, não para cursos de habilidade, por isso não foi aplicado.
- **Sem integração com o SEEU** (Sistema Eletrônico de Execução Unificado): a remição calculada é uma proposta que a unidade leva ao juízo, não uma decisão.
- **Sem login da pessoa presa** e sem senha nas contas: o login é de demonstração. Uma versão real precisa de autenticação forte, trilha de auditoria e perfis por servidor.
- **SQLite** atende a demonstração e uma unidade pequena. Para uma rede estadual, o mesmo código roda em MySQL trocando o DSN.
- Próximos passos: cadastro de trilhas pela interface (hoje vêm do seed), exportação do relatório de horas para anexar ao pedido de remição, piloto com uma unidade real e uma instituição de ensino parceira.
