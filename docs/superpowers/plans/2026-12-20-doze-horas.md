# Doze Horas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Aplicação web "Doze Horas": a unidade prisional registra horas de estudo, o sistema calcula a remição (LEP art. 126) e emite certificados verificáveis, e empresas veem perfis anônimos com revelação de identidade só após consentimento. Publicada na HostGator.

**Architecture:** PHP 8.4 puro renderizado no servidor, uma página `.php` por tela em `public/`. A lógica fica em `app/`, fora da raiz web: regras puras de remição em `app/remicao.php`, consultas em `app/repo.php` e PDO configurável por DSN em `app/db.php`. Os dados ficam em SQLite (`data/doze.sqlite`). O JavaScript é vanilla e serve só para o mapa e as animações (Motion via ESM CDN).

**Tech Stack:** PHP 8.4 (PDO SQLite), HTML/CSS sem build, Motion 15.0.3 (`https://cdn.jsdelivr.net/npm/motion@15.0.3/+esm`), ícones Lucide em SVG inline (licença ISC), Google Fonts (Newsreader, IBM Plex Sans, IBM Plex Mono), malha dos estados do IBGE para o mapa.

**Spec:** `docs/superpowers/specs/2026-12-20-remicao-estudo-design.md`

## Global Constraints

- **Prazo:** congelar o código em 21/12/2026 às 14h. O usuário envia o e-mail até as 17h; o limite oficial é 18h. Depois do envio nada muda até 25/12.
- **Ordem de corte (do primeiro ao último a sair):** vídeo, depois o refinamento do mapa. O percurso principal, o deploy e a documentação nunca são cortados.
- **Dados:** só fictícios. O selo `DADOS FICTÍCIOS` aparece em todas as telas. O aviso `SIMULAÇÃO: unidades e números fictícios` fica dentro do mapa. Instituições certificadoras sempre exibem `(FICTÍCIA)`.
- **Credenciais:** nenhuma credencial real no repositório. Usar `.env.example` só com nomes de variáveis.
- **Remição:** 1 dia a cada 12 horas válidas. Teto de 4 horas válidas por preso por dia, o que garante as 12h "em no mínimo 3 dias". O bônus de 1/3 do §5º não é aplicado.
- **Falta grave:** dias revogados acumulados ≤ floor(dias remidos até a data da decisão ÷ 3). A falta grave nunca aparece em tela de empresa nem em `/verificar.php`.
- **Anonimato:**
  - A vitrine lista o preso só se ele tiver ≥1 certificado **e** `opt_in_vitrine = 1`.
  - O `codigo_perfil` nunca aparece em `/verificar.php`.
  - O nome só aparece para a empresa com interesse `aceito`.
- **Isolamento:** a unidade só vê os seus presos. Qualquer acesso por id de outra unidade responde 404.
- **Interface:**
  - Tema escuro em todas as telas, sem a fonte Inter.
  - Tipografia: Newsreader nos títulos, IBM Plex Sans no texto, IBM Plex Mono em números e códigos.
  - Um único acento de cor, verde-azulado (`--acento`).
  - Toda saída de texto passa por `e()` (htmlspecialchars).
- **Formulários:** todo POST exige token CSRF de sessão.
- **Repositório:** `github.com/rizzoguilherme/doze-horas`, público, criado em 20/12/2026.
- **Hospedagem:** `public/` → `~/public_html/`; `app/`, `data/` e `tests/` → `~/doze-horas/`. Domínio: `guilhermerizzo1796816728241.0541582.meusitehostgator.com.br`.

## Review Focus

1. **Lançamento inválido:** horas ≤ 0, horas > 4, data futura ou um dia que ultrapassaria 4h no total do preso. Deve ser recusado com mensagem clara, sem gravar nada. Teste na Task 2 (regras) e na Task 3 (`lancar_horas`).
2. **Revogação acima de 1/3:** deve ser recusada com mensagem que informa o máximo permitido. Teste na Task 2 e na Task 3.
3. **Empresa acessando perfil fora da vitrine** (sem opt-in, sem certificado ou com código inexistente): deve responder 404. Pedir identidade com interesse `pendente` ou `recusado` não mostra o nome. Teste na Task 3 (`perfil_para_empresa`).
4. **Código de certificado inválido ou mal formatado em `/verificar.php`:** deve mostrar "Certificado não encontrado", sem erro e sem revelar se o código existe para outra pessoa. Teste na Task 3 (`verificar_certificado`).
5. **Unidade abrindo preso de outra unidade pelo id na URL:** deve responder 404. Teste na Task 3 (`preso_da_unidade`).

---

## File Structure

```
.cpanel.yml                 deploy do cPanel Git (copia public/ para public_html)
.gitignore                  data/*.sqlite
.env.example                DB_DSN, DB_USER, DB_PASS (opcionais; padrão SQLite)
app/
  config.php                lê DB_DSN/DB_USER/DB_PASS do ambiente; padrão sqlite:data/doze.sqlite
  db.php                    db(): PDO (singleton), migrar(PDO)
  schema.sql                tabelas
  remicao.php               funções puras de regra (sem PDO)
  repo.php                  consultas e comandos (recebem PDO)
  seed.php                  semear(PDO): dados fictícios determinísticos
  auth.php                  sessão, papel atual, csrf
  view.php                  e(), layout_inicio(), layout_fim(), selo, flash
  icons.php                 icone(string $nome): string (SVG Lucide inline)
  icons/*.svg               SVGs Lucide copiados
public/
  bootstrap.php             define APP_ROOT e carrega app/
  index.php                 mapa + totais
  entrar.php                botões demo; POST cria sessão
  sair.php
  restaurar.php             POST: recria banco com seed
  verificar.php             público, ?codigo=
  unidade/index.php         lista de presos + remição
  unidade/preso.php         detalhe: lançar horas, emitir certificado, falta grave, opt-in
  unidade/interesses.php    interesses pendentes → aceitar/recusar
  empresa/index.php         vitrine anônima (filtro por habilidade)
  empresa/perfil.php        perfil + manifestar interesse + identidade se aceito
  assets/css/tokens.css     design tokens
  assets/css/base.css       componentes
  assets/js/mapa.js         acende estados (Motion)
  assets/img/brasil.svg     27 UFs, <path id="uf-XX">
tools/gerar_mapa.php        GeoJSON IBGE → brasil.svg (roda uma vez)
tests/run.php               runner mínimo
tests/test_remicao.php
tests/test_repo.php
docs/perguntas-projeto.md, docs/design-system.md, docs/imagens/, docs/video/
README.md
```

---

### Task 1: Esqueleto, PHP local, banco e runner de testes

**Files:**
- Create: `.gitignore`, `.env.example`, `.cpanel.yml`, `app/config.php`, `app/db.php`, `app/schema.sql`, `tests/run.php`, `public/bootstrap.php`

**Interfaces:**
- Produces:
  - `db(): PDO`, com `ERRMODE_EXCEPTION`, `FETCH_ASSOC` e `PRAGMA foreign_keys=ON` no SQLite.
  - `migrar(PDO $pdo): void`, que executa `schema.sql`, idempotente.
  - `nova_conexao(string $dsn, ?string $user=null, ?string $pass=null): PDO`.
  - Runner de testes: `php tests/run.php` carrega `tests/test_*.php` e executa toda função `test_*`.
  - Helpers de teste: `eq($esperado, $obtido, string $msg='')`, `lanca(callable $fn, string $classeExcecao)` e `pdo_teste(): PDO` (sqlite::memory: já migrado).
  - Saída: `OK n` ou a lista de falhas, com exit code 1 quando houver falha.

- [ ] **Step 1:** Instalar PHP local: `winget install PHP.PHP.8.4`, abrir novo shell, habilitar `extension=pdo_sqlite` e `extension=sqlite3` no `php.ini`. Verificar: `php -m` lista `pdo_sqlite`.
- [ ] **Step 2:** `git init`, criar repo: `gh repo create rizzoguilherme/doze-horas --public --source . --remote origin`. Copiar `docs/superpowers/` existentes para dentro do repo.
- [ ] **Step 3: `app/schema.sql`** (`CREATE TABLE IF NOT EXISTS`, nomes exatos usados em todas as tasks):
  ```
  instituicoes(id PK, nome TEXT NOT NULL)
  unidades(id PK, nome TEXT, uf CHAR(2), cidade TEXT, contato TEXT)
  empresas(id PK, nome TEXT, setor TEXT)
  usuarios(id PK, papel TEXT CHECK(papel IN ('unidade','empresa')), nome TEXT, unidade_id FK NULL, empresa_id FK NULL)
  trilhas(id PK, nome TEXT, habilidade TEXT, carga_horaria INT, responsavel TEXT, conteudo TEXT, instituicao_id FK)
  presos(id PK, unidade_id FK, nome_ficticio TEXT, codigo_perfil TEXT UNIQUE, opt_in_vitrine INT DEFAULT 0)
  lancamentos(id PK, preso_id FK, trilha_id FK, data TEXT 'YYYY-MM-DD', horas REAL, criado_em TEXT)
  certificados(id PK, preso_id FK, trilha_id FK, codigo TEXT UNIQUE, emitido_em TEXT, horas INT, UNIQUE(preso_id,trilha_id))
  revogacoes(id PK, preso_id FK, processo TEXT, data TEXT, dias INT, criado_em TEXT)
  interesses(id PK, empresa_id FK, preso_id FK, status TEXT CHECK(status IN ('pendente','aceito','recusado')) DEFAULT 'pendente', criado_em TEXT, respondido_em TEXT NULL, UNIQUE(empresa_id,preso_id))
  ```
- [ ] **Step 4:** `app/config.php` retorna `['dsn'=>getenv('DB_DSN') ?: 'sqlite:'.APP_ROOT.'/data/doze.sqlite','user'=>getenv('DB_USER') ?: null,'pass'=>getenv('DB_PASS') ?: null]`. A troca para MySQL é só mudar a env. `.env.example` lista as 3 variáveis vazias, com uma linha de comentário cada.
- [ ] **Step 5:** `public/bootstrap.php`: `define('APP_ROOT', is_dir(dirname(__DIR__).'/app') ? dirname(__DIR__) : dirname(__DIR__).'/doze-horas');` e depois `require` de `app/*.php` e `session_start()`.
- [ ] **Step 6:** `.cpanel.yml`:
  ```yaml
  ---
  deployment:
    tasks:
      - export DEPLOYPATH=$HOME/public_html/
      - /bin/cp -R public/. $DEPLOYPATH
      - /bin/mkdir -p $HOME/doze-horas/data
  ```
  `.gitignore`: `data/*.sqlite`.
- [ ] **Step 7:** Escrever `tests/run.php` com `test_migrar_cria_tabelas` (conta 10 tabelas em `sqlite_master`). Rodar `php tests/run.php` → `OK 1`.
- [ ] **Step 8:** Commit `chore: esqueleto, schema e runner de testes`.

---

### Task 2: Regras puras de remição

**Files:**
- Create: `app/remicao.php`
- Test: `tests/test_remicao.php`

**Interfaces:**
- Produces (todas puras, sem PDO; `$lancs` = lista de `['id'=>int,'trilha_id'=>int,'data'=>'Y-m-d','horas'=>float]`):
  - `const HORAS_POR_DIA_MAX = 4; const HORAS_POR_DIA_REMIDO = 12;`
  - `horas_validas_por_trilha(array $lancs): array<int,float>`: teto de 4h por data, somando todas as trilhas. Quando um dia passa de 4h, as horas válidas vão para os lançamentos em ordem de `id` crescente.
  - `horas_validas_total(array $lancs, ?string $ateData=null): float`
  - `dias_remidos(float $horasValidas): int` = `intdiv((int) floor($horasValidas), 12)`
  - `max_revogavel(int $remidosAteData, int $jaRevogados): int` = `max(0, intdiv($remidosAteData, 3) - $jaRevogados)`
  - `validar_lancamento(float $horas, string $data, float $horasJaNoDia, string $hoje): ?string`: devolve a mensagem de erro, ou null se estiver válido.
  - `gerar_codigo(string $prefixo, int $blocos): string`: alfabeto `ABCDEFGHJKMNPQRSTUVWXYZ23456789`, blocos de 4 com `random_int`. Certificado: `gerar_codigo('DH', 2)` → `DH-K7QM-3XPA`. Perfil: `gerar_codigo('P', 1)` → `P-A7K2`.

- [ ] **Step 1: Testes falhando** em `tests/test_remicao.php`:
  - `test_doze_horas_viram_um_dia`: lançamentos de 4h nos dias 01, 02 e 03 → `horas_validas_total` = 12.0 e `dias_remidos(12.0)` = 1.
  - `test_teto_quatro_horas_por_dia`: um lançamento de 4h e outro de 3h no mesmo dia → total 4.0.
  - `test_teto_divide_por_ordem_de_id`: id1 (trilha A) 3h e id2 (trilha B) 3h no mesmo dia → `[A=>3.0, B=>1.0]`.
  - `test_onze_horas_zero_dias`: `dias_remidos(11.9)` = 0.
  - `test_ate_data_corta`: `horas_validas_total($lancs, '2026-12-02')` ignora os lançamentos posteriores.
  - `test_max_revogavel`: `max_revogavel(10, 0)` = 3, `max_revogavel(10, 3)` = 0, `max_revogavel(2, 0)` = 0.
  - `test_validar_lancamento`:
    - `(0,...)` → mensagem que contém "maior que zero";
    - `(5,...)` → contém "4 horas";
    - data `2026-12-25` com hoje `2026-12-20` → contém "futura";
    - `(2, d, 3.0, hoje)` → contém "4 horas";
    - `(2, d, 2.0, hoje)` → null.
  - `test_formato_codigo`: `gerar_codigo('DH',2)` casa com `/^DH-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/`.
- [ ] **Step 2:** `php tests/run.php` → as falhas devem mostrar "função indefinida".
- [ ] **Step 3:** Implementar `app/remicao.php` conforme as assinaturas acima.
- [ ] **Step 4:** `php tests/run.php` → OK.
- [ ] **Step 5:** Commit `feat: regras de remição (LEP art. 126) com teto de 4h/dia`.

---

### Task 3: Repositório de dados e fluxo completo

**Files:**
- Create: `app/repo.php`
- Test: `tests/test_repo.php`

**Interfaces:**
- Consumes: Task 2 (todas as funções), Task 1 (`pdo_teste()`).
- Produces (todas recebem `PDO $pdo` como 1º parâmetro; erros de regra lançam `DomainException` com mensagem para o usuário):
  - `presos_da_unidade(PDO, int $unidadeId): array`: cada item traz `id`, `nome_ficticio`, `codigo_perfil`, `horas_validas`, `dias_remidos`, `dias_revogados`, `dias_liquidos` e `certificados` (contagem).
  - `preso_da_unidade(PDO, int $unidadeId, int $presoId): ?array`: devolve null se o preso for de outra unidade.
  - `lancar_horas(PDO, int $unidadeId, int $presoId, int $trilhaId, string $data, float $horas, string $hoje): void`: valida com `validar_lancamento`.
  - `progresso_trilhas(PDO, int $presoId): array`: lista de `['trilha'=>array,'horas_validas'=>float,'concluida'=>bool,'certificado'=>?array]`.
  - `emitir_certificado(PDO, int $unidadeId, int $presoId, int $trilhaId, string $hoje): string`: devolve o código. Recusa se as horas válidas forem menores que a carga horária ou se já houver certificado.
  - `registrar_revogacao(PDO, int $unidadeId, int $presoId, string $processo, string $data, int $dias): void`: usa `max_revogavel` com os remidos até `$data`.
  - `definir_opt_in(PDO, int $unidadeId, int $presoId, bool $sim): void`
  - `vitrine(PDO, ?string $habilidade=null): array`: cada perfil traz `codigo_perfil`, `unidade_nome`, `uf`, `habilidades` (lista de nomes de trilha), `horas_certificadas` (soma de `certificados.horas`). Nunca traz nome nem revogações.
  - `perfil_para_empresa(PDO, int $empresaId, string $codigoPerfil): ?array`: devolve null se o perfil não estiver na vitrine. Traz `interesse_status` (`null`/`pendente`/`aceito`/`recusado`) e `identidade` (`['nome'=>..., 'unidade_contato'=>...]` só se `aceito`, senão null).
  - `manifestar_interesse(PDO, int $empresaId, string $codigoPerfil, string $agora): void`: idempotente.
  - `interesses_pendentes(PDO, int $unidadeId): array`
  - `responder_interesse(PDO, int $unidadeId, int $interesseId, bool $aceito, string $agora): void`
  - `verificar_certificado(PDO, string $codigo): ?array`: traz `codigo`, `trilha_nome`, `habilidade`, `horas`, `instituicao_nome`, `unidade_nome`, `uf` e `emitido_em`. Não traz nome, codigo_perfil nem revogações.
  - `totais_impacto(PDO): array`: `['estados'=>[uf=>['unidades','horas','dias_remidos','certificados']], 'total'=>['estados_participantes','horas','dias_remidos','certificados','interesses','aceitos']]`.

- [ ] **Step 1: Testes falhando** em `tests/test_repo.php`. Uma fixture `cenario(PDO)` cria 2 unidades, 1 instituição, 1 trilha (12h), 1 empresa e 1 preso em cada unidade. Testes:
  - `test_fluxo_principal`: 4h nos dias 01, 02 e 03 → `progresso_trilhas` mostra a trilha concluída → `emitir_certificado` devolve o código → `verificar_certificado(codigo)['horas']` = 12 e o resultado não tem as chaves `nome_ficticio` nem `codigo_perfil` → `definir_opt_in(true)` → `vitrine()` tem 1 perfil → `manifestar_interesse` → `perfil_para_empresa(...)['identidade']` = null → `responder_interesse(aceito)` → `identidade['nome']` igual ao nome fictício.
  - `test_lancamento_estoura_dia`: 3h e depois 2h no mesmo dia → `lanca(fn => lancar_horas(...), DomainException::class)` e continua só 1 linha em `lancamentos`.
  - `test_revogacao_acima_de_um_terco`: com 36h válidas (3 dias remidos), revogar 2 → `DomainException`; revogar 1 → ok e `dias_liquidos` = 2.
  - `test_unidade_nao_ve_preso_de_outra`: `preso_da_unidade(pdo, unidadeA, presoDeB)` = null e `lancar_horas` com o preso de B pela unidade A → `DomainException`.
  - `test_perfil_fora_da_vitrine`: preso sem opt-in → `perfil_para_empresa` = null. Com opt-in mas sem certificado → null.
  - `test_recusado_nao_revela`: com o interesse `recusado`, `identidade` = null.
  - `test_verificar_codigo_invalido`: `verificar_certificado('xx')` = null e `verificar_certificado('DH-AAAA-AAAA')` = null.
  - `test_certificado_sem_horas_suficientes`: com 8h → `emitir_certificado` lança `DomainException`.
  - `test_revogacao_some_da_vitrine`: depois de uma revogação, as chaves dos itens de `vitrine()` são exatamente `codigo_perfil`, `unidade_nome`, `uf`, `habilidades` e `horas_certificadas`.
- [ ] **Step 2:** `php tests/run.php` → falhas.
- [ ] **Step 3:** Implementar `app/repo.php`. O cálculo de horas sempre parte de `SELECT id, trilha_id, data, horas FROM lancamentos WHERE preso_id=? ORDER BY id` e passa pelas funções da Task 2. Nada derivado é guardado. A única exceção é `certificados.horas`, a carga emitida.
- [ ] **Step 4:** `php tests/run.php` → OK.
- [ ] **Step 5:** Commit `feat: repositório com fluxo de certificado, vitrine e consentimento`.

---

### Task 4: Seed fictício e restauração

**Files:**
- Create: `app/seed.php`
- Modify: `tests/test_repo.php`

**Interfaces:**
- Consumes: Task 1 (`migrar`), Task 3 (`totais_impacto`, `vitrine`).
- Produces:
  - `semear(PDO $pdo): void`: apaga todas as linhas, recria e usa `mt_srand(2026)`, para os números serem sempre iguais.
  - `restaurar_demo(PDO $pdo): void` = `migrar` + `semear`.

Conteúdo exato:
- **Instituições:** "Escola Técnica Fictícia Delta" e "Instituto Fictício Horizonte".
- **Unidades:** "Unidade Prisional Fictícia Alfa" (RJ), "… Beta" (MG), "… Gama" (RN) e "… Ômega" (BA). Contato: `contato.<nome>@exemplo.invalid`.
- **Trilhas:**
  - Elétrica predial, 120h, Delta;
  - Panificação, 80h, Horizonte;
  - Programação web básica, 160h, Delta.
  - Responsável: "Educador(a) Fictício(a)". Conteúdo: 1 frase cada.
- **Empresas:** "Construtora Fictícia Aurora" (construção), "Padaria Fictícia Trigo Bom" (alimentação) e "Tech Fictícia Ponte" (tecnologia). Cada uma tem 1 usuário.
- **Usuários de unidade:** 1 por unidade.
- **Presos:** 4 por unidade, com nomes inventados de nome + sobrenome. Cerca de metade tem lançamentos suficientes para pelo menos 1 certificado, e 6 deles têm opt-in.
- **Interesses:** 2 pendentes, 1 aceito e 1 recusado.
- **Revogação:** 1 revogação válida em um preso.
- **Datas:** lançamentos entre 2026-09-01 e 2026-12-15, com no máximo 4h por dia.

- [ ] **Step 1:** Teste `test_seed_consistente`: depois de `restaurar_demo`, `totais_impacto()['total']['estados_participantes']` = 4, `count(vitrine())` ≥ 3, e rodar duas vezes dá os mesmos totais.
- [ ] **Step 2:** Rodar → falha. Implementar. Rodar → OK.
- [ ] **Step 3:** Commit `feat: dados fictícios determinísticos e restauração`.

---

### Task 5: Design system, layout e ícones

**Files:**
- Create: `public/assets/css/tokens.css`, `public/assets/css/base.css`, `app/view.php`, `app/icons.php`, `app/icons/*.svg`, `app/auth.php`, `docs/design-system.md`

**Interfaces:**
- Produces:
  - `e(?string $s): string`
  - `layout_inicio(string $titulo, string $ativo=''): void` e `layout_fim(): void`. O cabeçalho traz a marca "Doze Horas", a navegação por papel, o link "Verificar certificado", Sair e o selo "DADOS FICTÍCIOS".
  - `flash(?string $msg=null): ?string`
  - `icone(string $nome, string $classe=''): string`
  - `auth.php`: `papel(): ?string`, `unidade_id(): ?int`, `empresa_id(): ?int`, `exigir(string $papel): void` (redireciona para `/entrar.php`), `csrf_campo(): string`, `csrf_ok(): void` (encerra com 400 se o token for inválido) e `entrar_como(int $usuarioId, PDO $pdo): void`.
  - Classes CSS:
    - `.btn`, `.btn--acento`, `.campo`;
    - `.cartao`, `.tabela`;
    - `.selo` (variantes `--ficticio`, `--ok`, `--alerta`);
    - `.numero` (mono grande), `.aviso`, `.mapa`.

- [ ] **Step 1:** Invocar a skill `frontend-design:frontend-design` com a referência "VOX Style Map Animation" e as decisões tipográficas e de cor do spec. Definir os tokens em `tokens.css`:
  - `--fundo` (quase preto azulado), `--superficie`, `--linha`, `--texto`, `--texto-fraco`, `--acento` (verde-azulado), `--alerta`;
  - escala de espaços 4/8/12/16/24/32/48/64;
  - raio 2px;
  - trama de pontos no fundo via `radial-gradient` e granulado via SVG `feTurbulence` inline.
- [ ] **Step 2:** Baixar os SVGs Lucide usados (`map-pin`, `clock`, `award`, `shield-check`, `building-2`, `user-round`, `log-out`, `search`, `check`, `x`, `rotate-ccw`, `briefcase`, `gavel`, `eye-off`) de `https://unpkg.com/lucide-static@latest/icons/<nome>.svg` para `app/icons/`.
- [ ] **Step 3:** Implementar `view.php`, `icons.php` e `auth.php`. Fontes carregadas por `<link>` do Google Fonts no `layout_inicio`.
- [ ] **Step 4:** Escrever `docs/design-system.md` com os tokens, os componentes, a tipografia, a referência visual e o porquê de cada escolha.
- [ ] **Step 5:** Teste `test_e_escapa`: `e('<b>')` = `'&lt;b&gt;'`. Rodar → OK.
- [ ] **Step 6:** Commit `feat: design system escuro editorial e layout`.

---

### Task 6: Telas da unidade

**Files:**
- Create: `public/entrar.php`, `public/sair.php`, `public/restaurar.php`, `public/unidade/index.php`, `public/unidade/preso.php`, `public/unidade/interesses.php`

**Interfaces:**
- Consumes: Tasks 3–5.

- [ ] **Step 1:** `entrar.php`:
  - GET mostra dois cartões, "Entrar como Unidade (demo)" com um select das unidades e "Entrar como Empresa (demo)" com um select das empresas, mais o botão "Restaurar dados de demonstração" (POST para `restaurar.php`).
  - O POST chama `entrar_como` e redireciona para o painel do papel.
  - Se o banco não existir, chamar `restaurar_demo` automaticamente.
- [ ] **Step 2:** `unidade/index.php`: tabela de presos com o nome fictício e as colunas horas válidas, dias remidos, dias revogados, dias líquidos e certificados. Cada linha leva ao detalhe.
- [ ] **Step 3:** `unidade/preso.php?id=`:
  - Se `preso_da_unidade` devolver null → 404.
  - Seções:
    - Progresso por trilha (barra de horas e botão "Emitir certificado" quando a trilha estiver concluída);
    - Lançar horas (trilha, data, horas);
    - Falta grave (processo fictício, data, dias, mostrando "máximo revogável agora: N");
    - Vitrine (toggle de opt-in).
  - Os POST têm CSRF e `DomainException` vira flash de erro.
  - Uma nota fixa: "Remição: 1 dia a cada 12h (LEP art. 126). Máx. 4h/dia."
- [ ] **Step 4:** `unidade/interesses.php`: lista dos interesses pendentes, com a empresa, o setor e o perfil, e os botões "Preso aceitou" e "Preso recusou".
- [ ] **Step 5:** Verificar com `php -S localhost:8000 -t public` e o navegador do app: entrar como Unidade Alfa → lançar 4h → tentar 1h a mais no mesmo dia (deve aparecer a mensagem de erro) → emitir o certificado de um preso concluído → registrar a revogação acima do limite (deve dar erro) e a dentro do limite (deve funcionar).
- [ ] **Step 6:** Commit `feat: telas da unidade`.

---

### Task 7: Telas da empresa e verificação pública

**Files:**
- Create: `public/empresa/index.php`, `public/empresa/perfil.php`, `public/verificar.php`

- [ ] **Step 1:** `empresa/index.php`: grade de cartões de perfil. Cada cartão traz `P-XXXX` em fonte mono, as habilidades, as horas certificadas e a unidade/UF. Filtro por habilidade via GET. A grade entra com o `stagger` do Motion.
- [ ] **Step 2:** `empresa/perfil.php?codigo=`:
  - Perfil null → 404.
  - Botão "Manifestar interesse".
  - Estado do interesse: pendente (aguardando consentimento), recusado ou aceito (mostra o nome fictício e o contato da unidade).
- [ ] **Step 3:** `verificar.php`:
  - Campo de código.
  - Código válido → cartão com o selo `--ok` e a frase "Certificado por: {instituicao} (FICTÍCIA)".
  - Código inválido → "Certificado não encontrado".
  - Nota: "Comprovante de horas emitido no Doze Horas. A certificação oficial cabe à autoridade educacional (LEP art. 126 §2º)."
- [ ] **Step 4:** Verificar no navegador: entrar como Empresa → filtrar → abrir perfil → manifestar interesse → trocar para Unidade → aceitar → voltar como Empresa e ver a identidade. Testar também `/verificar.php` com um código válido e com `DH-AAAA-AAAA`.
- [ ] **Step 5:** Commit `feat: vitrine anônima, consentimento e verificação`.

---

### Task 8: Página inicial com mapa

**Files:**
- Create: `tools/gerar_mapa.php`, `public/assets/img/brasil.svg`, `public/assets/js/mapa.js`, `public/index.php`

**Interfaces:**
- Consumes: `totais_impacto()` (Task 3).
- Produces: `index.php` embute `<script type="application/json" id="dados-mapa">` com `totais_impacto()`. `mapa.js` lê esse JSON.

- [ ] **Step 1:** `tools/gerar_mapa.php`:
  - Baixa `https://servicodados.ibge.gov.br/api/v3/malhas/paises/BR?formato=application/vnd.geo+json&qualidade=minima&intrarregiao=UF`.
  - Projeta em equiretangular com escala por cos(15°) em viewBox 1000×1000.
  - Converte `codarea` em sigla pelo mapa fixo dos 27 códigos IBGE (11=RO … 53=DF).
  - Escreve um `<path id="uf-XX" data-uf="XX">` por estado.
  - Rodar uma vez e commitar o SVG. Registrar a fonte e a data no README.
- [ ] **Step 2:** `index.php`:
  - SVG inline à esquerda, com os estados em `--superficie`.
  - Coluna à direita com os totais (`.numero`): estados participantes X de 27, horas, dias remidos, certificados e interesses.
  - Aviso `SIMULAÇÃO: unidades e números fictícios` dentro do mapa.
  - Mote: "Cada hora de estudo vira um dia a menos de pena e um ponto a mais de confiança."
  - Chamadas para "Entrar" e "Verificar certificado".
- [ ] **Step 3:** `mapa.js`:
  - `import { animate, stagger } from "https://cdn.jsdelivr.net/npm/motion@15.0.3/+esm"`.
  - Os estados presentes em `dados.estados` ganham a classe `aceso` e são animados com `fill` e `opacity`, `delay: stagger(0.15)`.
  - Os contadores animam de 0 ao valor com `animate(0, n, {onUpdate})`.
  - Hover ou foco num estado aceso mostra um tooltip com os números da UF.
  - Respeitar `prefers-reduced-motion`: sem animação, estados já acesos.
  - Os paths recebem `tabindex=0` e `aria-label`.
- [ ] **Step 4:** Verificar no navegador: os 4 estados acendem em sequência, o tooltip funciona e, com reduced-motion, a página aparece estática.
- [ ] **Step 5:** Commit `feat: página inicial com mapa de estados participantes`.

---

### Task 9: Deploy na HostGator

- [ ] **Step 1:** Subir `public/info-sqlite.php` com `<?php echo extension_loaded('pdo_sqlite') ? 'sim' : 'nao';` pelo Gerenciador de Arquivos, abrir no navegador e **apagar o arquivo em seguida**. Se der `nao`, configurar `DB_DSN` MySQL via `SetEnv` no `.htaccess` de `public_html` e criar o banco no cPanel, com a confirmação do usuário antes.
- [ ] **Step 2:** `git push -u origin main`. No cPanel, em Git Version Control, clonar `https://github.com/rizzoguilherme/doze-horas` em `~/doze-horas` e rodar "Deploy HEAD Commit" (usa o `.cpanel.yml`).
- [ ] **Step 3:** Conferir as permissões de escrita de `~/doze-horas/data` (755). Abrir `/entrar.php`, que deve criar o banco sozinho.
- [ ] **Step 4:** Smoke no domínio: refazer os percursos das Tasks 6, 7 e 8. Confirmar pelo Gerenciador de Arquivos que `doze.sqlite` está em `~/doze-horas/data/`, fora de `public_html`, e que nenhum `.sqlite` foi copiado para `public_html`.
- [ ] **Step 5:** Commit de eventuais ajustes. Redeploy.

---

### Task 10: Documentação de entrega

**Files:**
- Create: `README.md`, `docs/perguntas-projeto.md`, `docs/imagens/*.png`

- [ ] **Step 1:** Prints do site no ar (home, painel da unidade, detalhe do preso, vitrine, perfil aceito, verificação) via navegador do app → `docs/imagens/`.
- [ ] **Step 2:** `README.md` seguindo exatamente as seções do template do evento:
  - cabeçalho (Participante: Guilherme Rizzo; Área: Full Stack; Formato: aplicação web);
  - Sobre;
  - Acesso;
  - Versão entregue (link do commit, preenchido na Task 12);
  - Funcionalidades;
  - Tecnologias, com o uso de IA declarado;
  - Como executar e testar (`php tests/run.php`, `php -S`);
  - Percurso para avaliação (botões demo e restaurar; dados fictícios × IBGE público);
  - Configuração (`.env.example`);
  - Organização;
  - Documentação complementar;
  - Limitações (sem §5º, sem SEEU, sem login do preso, certificação fictícia);
  - Materiais.
- [ ] **Step 3:** `docs/perguntas-projeto.md` com as 4 respostas e a bibliografia B1… a partir da seção "Fontes verificadas" do spec, mais a malha IBGE, o Motion e o Lucide. Cada número citado leva o "(Bn)" correspondente. O percentual de ~22,5% fica marcado como cálculo próprio.
- [ ] **Step 4:** Revisar o checklist de `docs/submissao.md` do evento item a item.
- [ ] **Step 5:** Commit `docs: README, perguntas, bibliografia e prints`. Deploy.

---

### Task 11: Vídeo do pitch (cortável)

- [ ] **Step 1:** Roteiro de ≤1min20 em `docs/video/roteiro.md`, em 5 blocos:
  1. o problema, com os dados de reincidência e emprego (B…);
  2. a lei de 12h = 1 dia;
  3. a demonstração: mapa, lançamento, certificado, vitrine e consentimento;
  4. a escalabilidade (estado acende);
  5. o fecho com o mote.
- [ ] **Step 2:** Gravar as cenas do site no ar com Playwright (vídeo do contexto) em `docs/video/cenas/`.
- [ ] **Step 3:** Usar a skill `hyperframes` para compor as cenas, as legendas e a narração. O usuário grava a voz no celular; o fallback é TTS pt-BR. Renderizar para MP4 com ≤90s.
- [ ] **Step 4:** O usuário publica no YouTube como não listado. Colocar o link no README e em `perguntas-projeto.md`. Commit.

---

### Task 12: Congelamento e e-mail

- [ ] **Step 1:** `php tests/run.php` → OK. Último deploy. Smoke final no domínio.
- [ ] **Step 2:** Na seção "Versão entregue" do README, apontar para a tag: `https://github.com/rizzoguilherme/doze-horas/releases/tag/entrega-2026-12-21`. Assim o README não precisa conter o próprio hash. Depois: commit, push, `git tag entrega-2026-12-21`, `git push origin entrega-2026-12-21` e deploy desse commit. O hash completo (`git rev-parse HEAD`) vai no e-mail.
- [ ] **Step 3:** Preencher `templates/email-submissao.md` em `docs/email-submissao.md`, com o assunto `[Hackathon de Natal 2026] Submissão — Guilherme Rizzo — Doze Horas`. O usuário revisa e envia. Claude não envia.
- [ ] **Step 4:** Depois do envio, não alterar nada até 25/12.
