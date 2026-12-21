# Roteiro do vídeo do pitch: Doze Horas

Duração alvo: cerca de 1min20 (limite do evento: 1min30). Cerca de 180 palavras.
Narração gerada na ElevenLabs (modelo `eleven_v4`, voz "Giovanna Rizzo"). Cenas gravadas do site com os dados fictícios.
Números com a referência da bibliografia em `docs/perguntas-projeto.md`.

| Cena | Tela | Narração |
|---|---|---|
| 1 | Página inicial, mapa do Brasil. Legenda: "1 em cada 3 egressos volta em até 5 anos (Depen/UFPE)". | "Um em cada três egressos volta ao sistema prisional em até cinco anos. E, em Minas Gerais, só um em cada dez egressos acompanhados tinha carteira assinada." (B3, B6) |
| 2 | Catálogo de cursos nas unidades. Legenda: "LEP, art. 126". | "A lei já premia quem estuda na prisão: cada doze horas de estudo valem um dia a menos de pena. Mas essa hora não vira prova pra ninguém." (B1) |
| 3 | Unidade: ficha da pessoa, lançar 4h, tentar +1h e ver a recusa, emitir certificado. | "O Doze Horas registra cada hora e aplica a regra da lei: no máximo quatro horas por dia, e o limite de um terço em caso de falta grave. No fim, emite um certificado com código público e QR Code." |
| 4 | Relatório mensal para a VEP, depois a especialização concluída do Anselmo. | "Todo mês, o relatório para a Vara de Execuções Penais sai pronto. E os cursos se somam em especializações, como eletricista instalador." |
| 5 | Empresa: vitrine anônima, depois o perfil P-XXXX. | "A empresa vê a habilidade e as horas, nunca o nome nem a pena. Ela manifesta interesse, a unidade pergunta à pessoa, e só com o aceite a identidade aparece." |
| 6 | Verificação do certificado com QR Code; mapa com zoom num estado. | "Qualquer pessoa confere o certificado pelo celular. E cada nova unidade é só um cadastro, não um sistema novo." |
| 7 | Mote na tela + endereço do site. Selo "Dados fictícios". | "Doze Horas: cada hora de estudo vira um dia a menos de pena, e um ponto a mais de confiança." |

## Notas de produção

- Todas as cenas usam os dados fictícios; o selo "Dados fictícios" fica visível.
- Cenas gravadas com Playwright no servidor local (mesmo código e mesmos dados do site no ar), para não alterar o banco da demonstração publicada.
- Montagem com `ffmpeg`: cada cena dura o tempo da sua frase na narração.
- Publicar no YouTube como "não listado" e colar o link no README (campo **Pitch**) e na pergunta 4 de `docs/perguntas-projeto.md`, **antes** do congelamento das 14h de 21/12.
- Se o vídeo não ficar pronto até lá, o pitch oficial é o descritivo com prints da pergunta 4.
