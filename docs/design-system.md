# Design system: Doze Horas

[← README](../README.md)

## Direção

O Doze Horas trata de pena, lei e prova pública (LEP, arts. 126 a 129). A direção visual segue um **almanaque editorial cívico claro**: papel mineral quase branco, tinta grafite profunda, um único acento dominante em **Verde-Mata institucional** e **Ocre queimado** reservado a marcações e alertas. O resultado evita os padrões visuais genéricos de sites gerados por IA (modo escuro com neon/degradê e grades repetitivas de cartões).

Princípios:

- **Protagonismo do mapa.** Na página inicial, o mapa do Brasil (malha IBGE) ocupa a maior parte da dobra com os estados participantes destacados em verde translúcido, siglas diretas (`RN`, `BA`, `MG`, `RJ`), clique/toque com tooltip e vínculo bidirecional com a tabela de estados.
- **Conteúdo aberto no papel, sem excesso de cartões.** Tabelas, etapas ("Como funciona"), números de resumo, prontuários e a vitrine de perfis (`P-XXXX`, em diretório horizontal escaneável) vivem diretamente sobre o papel mineral. Apenas painéis de formulário lateral e a **certidão verificada / extrato para VEP** usam moldura documental.
- **Menu fixo Liquid Glass.** A barra de navegação flutua em cápsula no topo (`border-radius: 999px`) com `backdrop-filter: blur(22px) saturate(185%)`, brilho especular superior e reflexo diagonal sutil sobre o conteúdo ao rolar.
- **Cor com significado.** Verde-Mata (`--color-accent`) marca o que é conquista, ação principal e estado participante. Ocre (`--color-alerta`) marca falta grave, selo de dados fictícios e o ponto focal da marca. Vermelho aparece apenas em erros.
- **Número é dado.** Horas, dias, datas e códigos (`DH-XXXX-XXXX`, `P-XXXX`, `EXT-XXXXXXXX`) usam `IBM Plex Mono` com `tabular-nums`.
- **Motion nativo e contido.** Animações em CSS e JS puro (`motion.js` e `mapa.js`, sem bibliotecas externas): entrada coreografada na Home, contagem suave nos 3 indicadores, estados acendendo em sequência + siglas surgindo, barras de progresso via `scaleX` e reveal discreto ao rolar — tudo respeitando `prefers-reduced-motion`.

## Marca e ícone

- **Nome:** Doze Horas (wordmark em `Hanken Grotesk` 700, cor sólida `--color-ink`, sem degradê).
- **Símbolo (Livro-Ponte):** SVG inline em `app/view.php` (`viewBox="0 0 48 38"`) e [favicon.svg](../public/favicon.svg). Duas páginas abertas em Verde-Mata formam um arco de ponte sobre a base em grafite, encimadas por um ponto ocre — unindo estudo (livro) e transição para o emprego (ponte).

## Tokens (`public/assets/css/tokens.css`)

Cores em OKLCH numa família orgânica fria (matiz 155–162).

| Token | Valor | Uso |
| --- | --- | --- |
| `--color-paper` | `oklch(97.6% 0.004 155)` | Fundo da página (papel mineral) |
| `--color-sheet` | `oklch(99.8% 0.001 155)` | Painéis de formulário, certidão e extrato VEP |
| `--color-paper-2` / `--color-paper-3` | `94.8%` / `91.4%` | Hover de linha, rodapé, fundo de barras e badges |
| `--color-ink` / `--color-ink-2` | `20%` / `33%` | Títulos, dados principais e texto corrido |
| `--color-muted` | `oklch(47% 0.012 160)` | Texto secundário e metadados (contraste AA/AAA) |
| `--color-rule` | `oklch(87.5% 0.008 155)` | Filetes de tabela e bordas sutis |
| `--color-accent` / `--color-accent-2` | `oklch(42% 0.095 162)` / `34%` | Verde-Mata: ação primária, mapa ativo, saldo |
| `--color-accent-veil` / `--color-accent-strong` | acento a `16%` / `34%` | Estados no mapa, item ativo do menu, dicas |
| `--color-alerta` / `--color-alerta-bg` | `oklch(48% 0.115 58)` / `96.2%` | Ocre: falta grave, selo de dados fictícios, ponto da marca |
| `--color-error` / `--color-success` | matiz `25` / matiz `160` | Mensagens de erro e sucesso / contato aceito |
| `--color-uf` / `--color-uf-borda` | `91.2%` / `98.2%` | Estados inativos no mapa |

Espaços em múltiplos de 4px (`2` a `96px`, `--space-3xs` a `--space-3xl`). Cantos: `8px` em painéis/documentos (`--radius-sheet`), `6px` em botões/campos (`--radius-control`) e `999px` na barra Liquid Glass e chips (`--radius-pill`).

## Tipografia

| Família | Papel | Por quê |
| --- | --- | --- |
| Hanken Grotesk | Interface, títulos internos, tabelas e corpo | Grotesca limpa e legível em telas operacionais (pesos 400–700). |
| Newsreader | Título da Home, título da certidão/extrato e numerais editoriais | Serifa editorial reservada aos momentos de voz institucional e fé pública. |
| IBM Plex Mono | Números, datas e códigos | Algarismos tabulares para horas, dias, `DH-XXXX-XXXX`, `P-XXXX` e `EXT-XXXXXXXX`. |

## Padrões e componentes (`public/assets/css/app.css`)

- **Topo Liquid Glass (`.topo`, `.topo__dentro`):** barra sticky flutuante em cápsula; ganha elevação extra (`.rolado`) ao rolar a página.
- **Home (`.inicio`, `.mapa`, `.registro`, `.como`):** hero assimétrico (`0.84fr / 1.36fr`) priorizando o mapa, tabela aberta de estados clicável e 3 etapas abertas numeradas com `Newsreader`.
- **Vitrine em diretório (`.diretorio`, `.diretorio__link`):** lista horizontal escaneável com código, habilidades, "em formação", unidade/UF, horas certificadas e status de interesse.
- **Prontuário em 2 colunas (`.prontuario`):** coluna principal aberta (`7fr`) com trilhas, histórico ou tabelas; coluna lateral (`5fr`) com painel de ação (`.painel`) e blocos recolhíveis (`<details class="excecao">` para falta grave, `<details class="cadastro-inline">` para cadastro na unidade).
- **Documentos imprimíveis (`.certificado`, `.extrato`):** certidão pública com QR Code SVG gerado em PHP puro (`app/qr.php`) e Extrato Oficial para VEP (`public/unidade/extrato.php`), ambos otimizados com `@media print`.
- **Controles e avisos:** `.btn`, `.btn--acento`, `.btn--pill`, `.btn--alerta`, `.btn--quieto`, `.campo`, `.aviso`, `.selo--ficticio`.

Os CSS/JS são carregados via `asset()` com `?v=filemtime` para contornar o cache de 4h do Cloudflare na hospedagem.

## Ícones

Ícones [Lucide](https://lucide.dev) (licença ISC, versão 0.469.0) em SVG inline (`app/icons/`, função `icone()`), herdando `currentColor`, sempre acompanhados de texto nas ações.

## Acessibilidade e verificação

- Auditado com `impeccable detect` (v0.1.22 via Puppeteer) em desktop (`1280×800`) e mobile (`390×844`) com **0 alertas** de contraste, tamanho de fonte, overflow, `line-length`, `straggler` ou `nested-cards`.
- Foco visível de alto contraste (`:focus-visible`), contorno grafite de `3px` nos estados focados do mapa (sem caixa retangular), `aria-pressed` e suporte a `Enter`/`Espaço` + toque.
- Filtros da vitrine com botão explícito `Filtrar` (sem auto-submit no `onchange` do teclado, WCAG 3.2.2) e confirmação em ações destrutivas (falta grave e restauração da demo).
- Link "Pular para o conteúdo" e suporte completo a `prefers-reduced-motion`.
