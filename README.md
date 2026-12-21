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

O **Doze Horas** é uma infraestrutura de confiança para essa lei. Não é uma plataforma de cursos: ele registra as horas de estudo lançadas pela unidade prisional, calcula a remição dentro das regras da LEP e da Resolução CNJ 391/2021, gera extrato oficial para a Vara de Execuções Penais, emite certificados verificáveis por código e QR Code e, com o consentimento da pessoa, mostra a empresas um perfil anônimo com as habilidades certificadas. O nome só aparece se a pessoa aceitar o contato.

Mote: *doze horas de estudo valem um dia a menos de pena e um ponto a mais de confiança.*

Público: equipes de unidades prisionais (quem cadastra e lança as horas), empresas que contratam egressos, administradores técnicos (IAM/auditoria) e qualquer pessoa ou juízo que precise conferir um certificado. A pessoa presa não usa o sistema diretamente: presos em geral não têm acesso à internet.

## Acesso à entrega

- **Aplicação na HostGator:** https://guilhermerizzo1796816728241.0541582.meusitehostgator.com.br
- **Código-fonte:** https://github.com/rizzoguilherme/doze-horas

## Versão entregue

**Identificação da versão:** *(preenchida no congelamento do código, antes do envio do e-mail)*

A aplicação no ar corresponde a esse commit. Restaurar os dados de demonstração pelo painel `/dev` recria o banco fictício e não altera o código entregue.

## Funcionalidades e resultados

- **Página inicial com mapa do Brasil (IBGE):** os estados com unidades participantes acendem com siglas diretas (`RN`, `BA`, `MG`, `RJ`), clique/toque com tooltip e vínculo bidirecional com a tabela de estados. Todos os totais (horas válidas, dias remidos já descontada falta grave, certificados e interesses) são calculados ao vivo a partir do banco.
- **Login único com IAM (RBAC) e painel Dev (`/dev/index.php`):** autenticação única por e-mail e senha (`password_hash`/`password_verify`) com papéis `unidade`, `empresa` e `dev` (além de botões de acesso rápido de 1 clique na tela de entrada para facilitar a avaliação). O painel `/dev` permite criar acessos, alterar papéis/vínculos, consultar a matriz RBAC, inspecionar a trilha de auditoria e restaurar a demonstração.
- **Trilha de auditoria imutável:** registra data/hora, ator (`e-mail` e papel), ação e detalhes de cada operação crítica (cadastro, lançamento de horas, emissão de certificado, falta grave, opt-in, interesses e alterações no IAM).
- **Painel da unidade + cadastro de novas pessoas:** lista das pessoas com código `P-XXXX`, horas válidas, dias remidos, revogações e saldo, além de cadastro de novas pessoas em estudo com geração automática de `P-XXXX` único.
- **Lançamento de horas por trilha**, com as regras aplicadas no servidor:
  - no máximo 4 horas válidas por dia, somando todas as trilhas (12 horas distribuídas em pelo menos 3 dias, LEP art. 126, §1º, I);
  - 12 horas válidas = 1 dia remido, calculado na hora a partir dos lançamentos, exibindo também o saldo residual de horas e quanto falta para concluir trilhas próximas do certificado.
- **Extrato oficial de remição para a VEP (`/unidade/extrato.php`):** folha documental imprimível/PDF com código de integridade (`EXT-XXXXXXXX`), quadro legal completo, revogações do art. 127 e relação cronológica dos lançamentos.
- **Certificado com código público e QR Code SVG:** código `DH-XXXX-XXXX` ao completar a carga horária da trilha, acompanhado de QR Code gerado em PHP puro (`app/qr.php`) apontando para a consulta pública.
- **Falta grave (LEP, art. 127):** registro judicial fictício com confirmação explícita e limite máximo automático de 1/3 do tempo remido até a data. A falta grave nunca aparece para empresas.
- **Vitrine anônima em diretório para empresas:** só entram pessoas com certificado que autorizaram o perfil (`P-XXXX`). A empresa filtra por habilidade e estado, vê habilidades certificadas, trilhas "em formação" e status de interesse já enviado.
- **Consentimento:** a unidade pergunta à pessoa e registra "aceitou" ou "recusou". Só com o aceite a empresa vê o nome (fictício) e o contato da unidade.
- **Verificação pública de certificado:** com códigos de exemplo clicáveis na demonstração; mostra trilha, horas, instituição, unidade, data e QR Code — nunca o nome nem o código do perfil.
- **34 testes automatizados** das regras (teto diário, 12h = 1 dia, limite de 1/3 da falta grave, isolamento entre unidades, cadastro de pessoa, IAM/login único/RBAC, trilha de auditoria, extrato VEP, QR Code ISO, anonimato da vitrine, certificados e seed determinístico).

## Tecnologias utilizadas

- **PHP 8.4** puro, sem framework e sem etapa de build. Roda nativo na hospedagem compartilhada da HostGator.
- **SQLite** via PDO (arquivo fora da pasta pública). Trocar para MySQL é só configurar `DB_DSN`.
- **HTML, CSS e JavaScript nativos** sem frameworks de interface e sem dependências JS externas. Design system editorial cívico (Papel Mineral + Verde-Mata + Liquid Glass) em [`docs/design-system.md`](docs/design-system.md).
- **Gerador QR Code SVG em PHP puro** (`app/qr.php`, ISO/IEC 18004, modo Byte, ECC-L, 100% offline).
- **Lucide** 0.469.0 para ícones utilitários em SVG inline, e símbolo próprio **Livro-Ponte** em SVG inline + `favicon.svg`.
- **Malha territorial do IBGE** (API de malhas v3) para o mapa, convertida em SVG por [`tools/gerar_mapa.php`](tools/gerar_mapa.php) em 20/12/2026.
- **Fontes:** Hanken Grotesk, Newsreader e IBM Plex Mono (Google Fonts).
- **Deploy:** Git Version Control do cPanel com [`.cpanel.yml`](.cpanel.yml).
- **Uso de IA:** desenvolvido com Claude Code (Anthropic) e Gemini (Google) como assistentes de programação, design review, pesquisa de referências, testes e documentação. Todas as decisões de produto, regras legais e escolhas visuais foram revisadas e aprovadas pelo participante.

## Como executar e testar

Requisitos: PHP 8.2 ou superior com a extensão `pdo_sqlite`.

```bash
git clone https://github.com/rizzoguilherme/doze-horas.git
cd doze-horas
php tests/run.php            # roda os testes; esperado: OK 34
php -S localhost:8017 -t public
```

Abra http://localhost:8017. Na primeira visita o banco `data/doze.sqlite` é criado e preenchido com os dados fictícios.

Para regerar o mapa a partir do IBGE (opcional, precisa de internet): `php tools/gerar_mapa.php`.

## Percurso para avaliação (60 segundos)

Todos os dados são **fictícios**: pessoas, unidades, empresas, instituições e números. Só a malha do mapa (IBGE) e as regras legais são reais. A senha padrão de todas as contas demo é **`demo123`** (e a tela de entrada também oferece botões de acesso rápido em 1 clique).

1. Abra a [página inicial](https://guilhermerizzo1796816728241.0541582.meusitehostgator.com.br). Quatro estados acendem (`RN`, `BA`, `MG`, `RJ`); clique ou toque num estado (ou numa linha da tabela) para ver os números sincronizados.
2. Clique em **Entrar na demonstração** e entre na **Unidade Prisional Fictícia Alfa (RJ)** (`alfa@dozehoras.demo` / `demo123`).
   - Teste cadastrar uma nova pessoa em **+ Cadastrar nova pessoa em estudo** (gera `P-XXXX` automático).
   - Abra **Dorival Ancião Prates** (faltam só **4h** para concluir *Programação web básica*): lance 4h hoje, tente lançar +1h no mesmo dia (recusado pelo teto de 4h), clique em **Emitir certificado** e abra **Emitir extrato para VEP** para ver a folha imprimível com hash de integridade.
3. Saia e entre como **Construtora Fictícia Aurora** (`aurora@dozehoras.demo` / `demo123`). Na vitrine em diretório, filtre por habilidade ou estado, veja `P-36EW` (já com contato aceito) e `P-DFUV` (com a nova habilidade certificada), e manifeste interesse em outro perfil.
4. Em **Verificar certificado**, clique em um código de exemplo (como `DH-H282-5TDS`) para ver a certidão com QR Code escaneável — sem nunca expor o nome da pessoa.
5. Entre como **Equipe Dev / IAM** (`dev@dozehoras.demo` / `demo123`) para testar a gestão de usuários/papéis (IAM), ver a **Trilha de auditoria** com as ações que você acabou de realizar e, se quiser recomeçar do zero, clique em **Restaurar demo**.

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
  schema.sql           11 tabelas (inclui usuarios com IAM e auditoria)
  auth.php, view.php, icons.php, db.php, config.php
public/                páginas servidas (vira public_html/ no servidor)
  index.php            página inicial com o mapa IBGE e totais ao vivo
  entrar.php           login único (e-mail/senha) + acessos rápidos demo + roteiro 60s
  verificar.php        verificação pública de certificado com QR Code SVG
  restaurar.php, sair.php, favicon.svg
  unidade/             painel + cadastro de pessoas, prontuário, extrato VEP, interesses
  empresa/             vitrine em diretório e perfil anônimo
  dev/                 painel Dev & IAM (usuários, papéis, auditoria, matriz RBAC, diagnóstico)
  assets/              CSS (tokens, base, app), JS nativo (mapa.js, motion.js), SVG do mapa
tools/gerar_mapa.php   gera o SVG do Brasil a partir da malha do IBGE
tests/                 runner mínimo e 34 testes automatizados
data/                  banco SQLite (ignorado pelo Git)
docs/
  perguntas-projeto.md as quatro respostas e a bibliografia
  design-system.md     direção visual, tokens, Liquid Glass e padrões de UI
  imagens/             prints do site no ar
  video/               roteiro do vídeo de pitch
  superpowers/         design e plano de implementação
```

## Documentação complementar

Consulte o documento de [entendimento do projeto](docs/perguntas-projeto.md), com as respostas às quatro perguntas obrigatórias (motivação, impacto social, funcionamento e pitch), além da bibliografia com as fontes que fundamentam as informações apresentadas.

## Limitações e próximos passos

- **Certificação fictícia:** pela LEP (art. 126, §2º), quem certifica é a autoridade educacional. Aqui as instituições são inventadas e marcadas como tal.
- **Sem o acréscimo de 1/3 do art. 126, §5º:** o bônus vale para a conclusão do ensino fundamental, médio ou superior, não para cursos de habilidade, por isso não foi aplicado.
- **Sem integração com o SEEU** (Sistema Eletrônico de Execução Unificado): o extrato para VEP é uma folha documental pronta para anexar ao pedido de remição, não uma decisão judicial automática.
- **Sem login da pessoa presa** e contas demo pré-semeadas: em produção, o IAM se integraria a Gov.br / SSO da secretaria estadual, com MFA e políticas de senha.
- **SQLite** atende a demonstração e uma unidade pequena. Para uma rede estadual, o mesmo código roda em MySQL trocando o DSN.
- Próximos passos: cadastro de trilhas pela interface (hoje vêm do seed), assinatura digital ICP-Brasil no extrato VEP, integração via API com o SEEU e piloto com uma unidade real e instituição de ensino parceira.
