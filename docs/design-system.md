# Design system: Doze Horas

[← README](../README.md)

## Direção

O visual imita um quadro-negro de sala de aula: fundo verde-lousa quase preto, texto cor de giz e um único destaque em giz amarelo. O giz coral fica reservado para falta grave, alertas e o selo de dados fictícios. A ideia vem do assunto: o projeto trata de horas de aula dentro da prisão. Os documentos oficiais (extrato e relatório para a VEP, certidão impressa) saem em papel branco A4.

Princípios:

- O mapa manda na página inicial. O mapa do Brasil (malha do IBGE) aparece em destaque, com os estados participantes acesos e as siglas (`RN`, `BA`, `MG`, `RJ`) escritas sobre eles. O zoom só acontece quando a pessoa clica ou toca num estado; o mapa, a lista de estados e a tabela ficam ligados nos dois sentidos.
- Pouca moldura. Tabelas, etapas ("Como funciona"), números de resumo, fichas e a vitrine de perfis (`P-XXXX`, em lista horizontal) ficam direto sobre a lousa. Só os painéis de formulário e os documentos (certidão, extrato, relatório) ganham moldura.
- Cor com significado. O giz amarelo (`--color-accent`) marca ação principal, saldo de dias remidos e estado participante. O coral (`--color-alerta`) marca falta grave e o selo de dados fictícios. O vermelho aparece só em erro.
- Número é dado. Horas, dias, datas e códigos (`DH-XXXX-XXXX`, `P-XXXX`, `EXT-XXXXXXXX`, `REL-XXXXXXXX`) usam `IBM Plex Mono` com `tabular-nums`.
- Animação curta e sem biblioteca. `motion.js` e `mapa.js` fazem a entrada da página inicial, a contagem dos três indicadores, os estados acendendo em sequência, as barras de progresso (`scaleX`) e a revelação discreta ao rolar. Com `prefers-reduced-motion`, tudo isso desliga.

## Marca e ícone

- Nome: Doze Horas, em `Hanken Grotesk` 700, cor sólida `--color-ink`.
- Símbolo: um livro aberto com uma ponte embaixo e um ponto acima, em SVG inline no `app/view.php` (`viewBox="0 0 48 38"`) e no [favicon.svg](../public/favicon.svg). O livro é o estudo; a ponte, a saída para o trabalho. Na lousa, as folhas são giz amarelo, a ponte é cor de giz e o ponto é coral.

## Tokens (`public/assets/css/tokens.css`)

Cores em OKLCH. A lousa fica no matiz 165; o giz, perto de 90.

| Token | Valor | Uso |
| --- | --- | --- |
| `--color-paper` | `oklch(23.5% 0.022 165)` | Fundo da página (lousa) |
| `--color-sheet` | `oklch(27% 0.024 165)` | Painéis de formulário e documentos na tela |
| `--color-paper-2` / `--color-paper-3` | `28.5%` / `34%` | Hover de linha, rodapé, fundo de barras e selos |
| `--color-inset` | `oklch(20.5% 0.020 165)` | Áreas rebaixadas |
| `--color-ink` / `--color-ink-2` | `oklch(93% 0.020 90)` / `84%` | Títulos, dados principais e texto corrido (giz) |
| `--color-muted` | `oklch(71% 0.016 120)` | Texto secundário e metadados |
| `--color-rule` | `oklch(38% 0.020 165)` | Filetes de tabela e bordas |
| `--color-accent` / `--color-accent-2` | `oklch(83% 0.140 85)` / `89%` | Giz amarelo: ação principal, mapa ativo, saldo |
| `--color-accent-ink` | `oklch(22% 0.022 165)` | Texto sobre fundo amarelo |
| `--color-accent-veil` / `--color-accent-strong` | amarelo a `16%` / `34%` | Estados no mapa, item ativo do menu, dicas |
| `--color-alerta` / `--color-alerta-bg` | `oklch(72% 0.125 40)` / `30%` | Giz coral: falta grave, selo de dados fictícios, ponto da marca |
| `--color-error` / `--color-success` | matiz `25` / matiz `155` | Mensagens de erro e de sucesso, contato aceito |
| `--color-uf` / `--color-uf-borda` | `27%` / giz a `28%` | Estados sem unidade no mapa, contorno em traço de giz |

Espaços em múltiplos de 4px (de `2` a `96px`, `--space-3xs` a `--space-3xl`). Cantos: `8px` em painéis e documentos (`--radius-sheet`), `6px` em botões e campos (`--radius-control`) e `999px` em chips (`--radius-pill`).

## Tipografia

| Família | Papel | Por quê |
| --- | --- | --- |
| Hanken Grotesk | Interface, títulos internos, tabelas e corpo | Grotesca legível em telas de trabalho (pesos 400 a 700). |
| Newsreader | Título da página inicial, título da certidão e do extrato, numerais editoriais | Serifa para os momentos em que o documento fala com voz de instituição. |
| IBM Plex Mono | Números, datas e códigos | Algarismos tabulares para horas, dias e códigos. |

## Padrões e componentes (`public/assets/css/app.css`)

- Topo (`.topo`, `.topo__dentro`): barra fixa no alto, da cor da lousa, com um filete embaixo que muda de tom ao rolar (`.rolado`).
- Página inicial (`.inicio`, `.mapa`, `.registro`, `.como`): frase central, três indicadores, o mapa com painel lateral do estado escolhido, a lista do que se estuda, a tabela de estados e as três etapas numeradas.
- Vitrine (`.diretorio`, `.diretorio__link`): lista horizontal com código, habilidades, cursos em formação, unidade e UF, horas certificadas e situação do interesse.
- Ficha em duas colunas (`.prontuario`): coluna principal com trilhas e histórico; coluna lateral com o painel de ação (`.painel`) e blocos recolhíveis (`<details class="excecao">` para falta grave, `<details class="cadastro-inline">` para cadastro na unidade).
- Especializações (`.especializacoes`, `.especializacao`): cursos da mesma área com marca de concluído em cada um.
- Documentos (`.certificado`, `.extrato`): certidão pública com QR Code SVG (`app/qr.php`), extrato (`public/unidade/extrato.php`) e relatório mensal (`public/unidade/relatorio.php`). No `@media print` viram folha A4 branca, com timbre, tabela compacta que repete o cabeçalho, assinaturas lado a lado e páginas numeradas.
- Controles e avisos: `.btn`, `.btn--acento`, `.btn--pill`, `.btn--alerta`, `.btn--quieto`, `.campo`, `.aviso`, `.selo--ficticio`.

CSS e JS entram pela função `asset()` com `?v=filemtime`, para escapar do cache de 4h do Cloudflare na hospedagem.

## Ícones

[Lucide](https://lucide.dev) (licença ISC, versão 0.469.0) em SVG inline (`app/icons/`, função `icone()`), na cor do texto (`currentColor`) e sempre ao lado de um rótulo nas ações.

## Acessibilidade

- Foco visível (`:focus-visible`) em links, botões, campos e estados do mapa.
- Mapa com `aria-pressed`, teclado (`Enter` e `Espaço`) e toque.
- Filtros da vitrine e do catálogo com botão `Filtrar`, sem envio automático ao mudar a seleção (WCAG 3.2.2).
- Confirmação antes de ações destrutivas (falta grave e restauração da demonstração).
- Link "Pular para o conteúdo" e respeito a `prefers-reduced-motion`.
