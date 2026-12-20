# Design system: Doze Horas

[← README](../README.md)

## Direção

A referência visual é o estilo de mapa dos documentários da Vox: um território escuro com textura, em que só a região que importa acende em verde-azulado translúcido com contorno fino. Trouxemos esse clima documental para o projeto porque o assunto pede seriedade, e não o visual de aplicativo de startup. O site fala de pena, de lei e de dados. O mapa do Brasil é o único elemento chamativo. Todo o resto fica quieto, para o percurso principal ser fácil de seguir.

Princípios:

- **Uma ousadia só.** O mapa da página inicial é o momento memorável. As telas de trabalho, da unidade e da empresa, são sóbrias.
- **Cor com significado.** O verde-azulado marca o que foi conquistado: estado participante, horas válidas, certificado, botão principal. O ocre (`--alerta`) marca o que exige cuidado: falta grave, erros e o selo de dados fictícios. Não há outras cores.
- **Número é dado.** Horas, dias e códigos usam fonte monoespaçada com algarismos tabulares, para alinhar e para serem copiados sem erro.
- **Movimento só em resposta ou uma vez.** Há uma única sequência de entrada: os estados acendendo e os contadores subindo. Fora isso, o movimento só responde a uma ação. `prefers-reduced-motion` desliga tudo.

## Tokens (`public/assets/css/tokens.css`)

| Token | Valor | Uso |
| --- | --- | --- |
| `--fundo` | `#131a1e` | Fundo, uma ardósia noturna azulada, não preto puro |
| `--superficie` / `--superficie-alta` | `#1a2328` / `#212c32` | Painéis, linha em foco |
| `--linha` | `#2a363c` | Bordas e divisões de tabela |
| `--texto` / `--texto-fraco` | `#e6e8e3` / `#93a09f` | Texto principal e secundário (contraste AA sobre o fundo) |
| `--acento` / `--acento-forte` / `--acento-veu` | `#46bfa8` / `#6fd6c2` / 26% | Conquista, links, foco |
| `--alerta` | `#d8a24a` | Falta grave, erros, selo de dados fictícios |
| `--trama` | pontos de 1px a cada 22px | Textura de fundo herdada do mapa de referência |

Espaços: 4, 8, 12, 16, 24, 32, 48 e 64px. Raios: 3px em controles e 6px em painéis.

## Tipografia

| Família | Papel | Por quê |
| --- | --- | --- |
| Newsreader | Títulos | Serifa de jornal, com voz editorial e séria. |
| IBM Plex Sans | Texto e interface | Sans neutra e legível. Evitamos a Inter, a fonte que mais marca sites gerados por IA. |
| IBM Plex Mono | Números e códigos | Algarismos tabulares, útil para horas, dias e códigos como `DH-K7QM-3XPA`. |

Escala: 13, 15, 16, 20 e 28px, e um título fluido entre 36 e 60px. O título usa até 18 caracteres por linha e o texto até 64.

## Componentes (`public/assets/css/base.css`)

- `.btn`, `.btn--acento` (ação principal, uma por tela), `.btn--quieto` e `.btn--alerta` (falta grave)
- `.campo`: rótulo, entrada e ajuda. Variantes de formulário: `.form` e `.form--linha`
- `.cartao`: painel de seção. `.tabela`: lista com números alinhados à direita
- `.selo--ficticio` (borda tracejada ocre, em toda página), `.selo--ok` e `.selo--alerta`
- `.aviso` e `.aviso--erro`: retorno de ações. As mensagens de erro dizem o que fazer, por exemplo "Máximo permitido agora: 2 dia(s)"
- `.numero`: dado grande em mono. `.barra`: progresso da trilha
- `.mapa`: o mapa da página inicial (ver `index.php`)

## Ícones

Usamos o [Lucide](https://lucide.dev) (licença ISC), versão estática 0.469.0. Os SVGs ficam em `app/icons/` e são inseridos inline por `icone()`, herdando `currentColor`. O traço é uniforme, de 2px, e os ícones nunca aparecem sozinhos sem texto em ações.

## Acessibilidade

- Foco visível com o contorno do acento.
- Link "Pular para o conteúdo".
- Os estados do mapa são focáveis e têm `aria-label` com os números.
- Contraste de texto AA.
- Layout que funciona até 360px de largura.
