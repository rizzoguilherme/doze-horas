# Design system: Doze Horas

[← README](../README.md)

## Direção

A referência visual é o estilo de mapa dos documentários da Vox: um território escuro em que só a região que importa acende, translúcida e com contorno fino. O assunto pede seriedade, não o visual de aplicativo de startup: o site fala de pena, de lei e de dados. Por isso a interface segue o tom de um almanaque impresso, com papel e tinta invertidos (o chão é escuro, o texto é claro). Há réguas no lugar de caixas e nenhuma sombra, degradê ou vidro desfocado. O mapa do Brasil é o único elemento chamativo.

O tema foi montado com a skill Hallmark (tema Almanac, forma Workbench), que evita os padrões visuais típicos de sites gerados por IA.

Princípios:

- **Uma ousadia só.** O mapa da página inicial é o momento memorável. As telas de trabalho, da unidade e da empresa, são sóbrias.
- **Cor com significado.** O magenta (`--color-accent`) marca o que foi conquistado: estado participante, dias remidos, certificado, botão principal. O ocre (`--color-alerta`) marca o que exige cuidado: falta grave e o selo de dados fictícios. Vermelho e verde só aparecem em erro e sucesso.
- **Número é dado.** Horas, dias e códigos usam fonte monoespaçada com algarismos tabulares, para alinhar e para serem copiados sem erro.
- **Uma animação só.** Os estados participantes acendem em sequência na página inicial. Fora isso, o movimento só responde a uma ação (hover, foco, clique). Sem JavaScript ou com `prefers-reduced-motion`, o mapa já chega aceso do servidor.

## Tokens (`public/assets/css/tokens.css`)

Cores em OKLCH, numa só família de ardósia fria (matiz 245).

| Token | Valor | Uso |
| --- | --- | --- |
| `--color-paper` | `oklch(17% 0.020 245)` | Fundo da página |
| `--color-paper-2` / `--color-paper-3` | 20,5% / 25% | Linha em foco, hover, dica do mapa |
| `--color-sheet` | `oklch(21.5% 0.019 245)` | Folhas: tabelas, painéis, fichas |
| `--color-ink` / `--color-ink-2` | 95% / 86% | Títulos e texto |
| `--color-muted` | `oklch(71% 0.014 245)` | Texto secundário (contraste AA sobre o fundo) |
| `--color-rule` / `--color-rule-2` | 33% / 82% | Filete entre linhas / régua firme no topo das folhas |
| `--color-accent` / `--color-accent-2` | `oklch(70% 0.170 350)` / 77% | Conquista, botão principal, foco |
| `--color-accent-veil` | acento a 30% | Estados acesos no mapa, seleção de texto |
| `--color-alerta` | `oklch(80% 0.120 75)` | Falta grave, selo de dados fictícios |
| `--color-error` / `--color-success` | 74% matiz 27 / 80% matiz 165 | Mensagens de erro e de sucesso |
| `--color-uf` / `--color-uf-borda` | 24% / 36% | Estados apagados no mapa |

Espaços em múltiplos de 4px: 2, 4, 8, 12, 16, 24, 40, 64, 96 e 144px (`--space-3xs` a `--space-4xl`). Cantos retos: 0 nos painéis e 2px nos controles. Réguas de 1px (filete) e 2px (barra).

## Tipografia

| Família | Papel | Por quê |
| --- | --- | --- |
| Hanken Grotesk | Títulos, marca e botões | Grotesca de desenho firme, peso 600, com espaçamento levemente fechado. |
| Newsreader | Texto | Serifa de jornal, com voz editorial e séria. |
| IBM Plex Mono | Números e códigos | Algarismos tabulares, útil para horas, dias e códigos como `DH-K7QM-3XPA`. |

Escala de 13, 14, 17, 20, 25, 31 e 39px, com texto corrido em 17px. Títulos fluidos com `clamp()`: o da página inicial vai de 36 a 56px. O texto corrido usa até 65 caracteres por linha.

## Componentes (`public/assets/css/app.css`)

- `.btn`, `.btn--acento` (ação principal, uma por tela), `.btn--quieto` e `.btn--alerta` (falta grave), todos com estados de hover, foco, clique e desabilitado
- `.campo`: rótulo, entrada e ajuda. Variantes de formulário: `.form` e `.form--linha`
- `.cartao`: folha de seção, com régua firme no topo. `.grade-2`: duas folhas lado a lado
- `.tabela`: régua firme no cabeçalho, filetes entre linhas, números alinhados à direita
- `.fichas` e `.ficha__link`: perfis anônimos da vitrine; `.ficha__formacao` marca trilhas em formação
- `.trilhas` e `.barra`: progresso de trilha
- `.selo--ficticio` (ocre, em toda página), `.selo--ok` e `.selo--alerta`
- `.aviso` e `.aviso--erro`: retorno de ações, com barra lateral. As mensagens de erro dizem o que fazer, por exemplo "Máximo permitido agora: 2 dia(s)"
- `.numero`: dado grande em mono
- `.mapa`: o mapa da página inicial (ver `index.php` e `assets/js/mapa.js`)

A base (reset, títulos, links, foco) fica em `public/assets/css/base.css`. Os três arquivos são carregados com `?v=` e a data de modificação, porque o Cloudflare da hospedagem guarda CSS e JS por 4 horas.

## Ícones

Usamos o [Lucide](https://lucide.dev) (licença ISC), versão estática 0.469.0. Os SVGs ficam em `app/icons/` e são inseridos inline por `icone()`, herdando `currentColor`. O traço é uniforme, de 2px, e os ícones nunca aparecem sozinhos sem texto em ações.

## Acessibilidade

- Foco visível com contorno magenta de 2px.
- Link "Pular para o conteúdo".
- Os estados do mapa são focáveis e têm `aria-label` com os números. Clicar ou focar acende o estado, sem caixa ao redor.
- Contraste de texto AA.
- Layout que funciona até 360px de largura.
