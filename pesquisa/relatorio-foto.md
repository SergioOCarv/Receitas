# Relatório – leitura de receita por foto (passo 49)

Data: 2026-12-24. Script: `pesquisa/extrair-foto.mjs` (fotos em `pesquisa/privado/fotos` e saídas em `pesquisa/saida/foto-*.json`, fora do Git).
Modelo: **Claude Haiku 5.5** (`claude-haiku-5-5`), a foto vai direto para a IA, com saída estruturada. Cada caso rodou 2 vezes.

## Resultado

| Caso | Resultado nas 2 rodadas | Custo (US$) | Tempo |
|---|---|---|---|
| Folha de impressora (receita em 3 partes) | receita completa, 11 ingredientes | 0,0013 | 8 s |
| Folheto em 2 fotos (ingredientes e preparo) | uma receita só, 5 ingredientes | 0,0012 a 0,0015 | 5 a 7 s |
| As mesmas 2 fotos fora de ordem | igual | 0,0014 | 5 a 7 s |
| Página de revista, letra miúda e clara | receita completa, 10 ingredientes | 0,0011 | 5 s |
| Só a foto dos ingredientes | "incompleta", avisa que falta o preparo | 0,0011 | 5 s |
| Só a foto do preparo | "incompleta", avisa que faltam os ingredientes | 0,0010 | 5 s |
| Duas receitas diferentes no mesmo envio | duas receitas, sem misturar | 0,0022 | 11 s |
| Página de revista reduzida até ficar ilegível | "ilegível", sem inventar nada | 0,0004 | 3 s |
| Foto só do prato | "sem receita" | 0,0004 | 1,5 s |

- **Quantidades:** comparadas com as páginas, todas certas nas leituras conferidas, inclusive "½", "Meia colher" e "50 g".
- **Custo:** cerca de US$ 0,0011 a 0,0015 por receita (menos de R$ 0,01, com o dólar a ~R$ 5,50). As 18 leituras custaram US$ 0,02.

## Defeitos vistos

1. O "I" de "Iogurte", na fonte do folheto, saiu "logurte" (com L) em parte das leituras do preparo. Um erro de impressão ("mechendo") foi copiado numa rodada e corrigido na outra. Instrução a acrescentar: corrigir a ortografia das palavras, nunca os números.
2. Os tipos variam um pouco entre rodadas (a farofa de micro-ondas saiu "assado" numa delas). Acrescentar: micro-ondas não é "assado".
3. No título cortado ("Sorvete…"), a IA deduziu "Sorvete de limão" e marcou como deduzido. O aviso de conferência deve dizer isso.
4. O tempo só deve vir quando a página o anuncia: no pavê, uma rodada usou as 4 horas de geladeira do preparo.

## O que não foi testado

- Letra cursiva ou manuscrita (não havia foto): a regra existe, mas falta prova. Testar no passo 55a.
- Foto tremida, escura ou torta de verdade: o caso ilegível foi feito reduzindo uma foto boa.
- Foto original da câmera (as de teste vieram pelo WhatsApp, com até 1600 px) e HEIC, que o app converte para JPEG antes.
- O SDK em PHP: o teste usou o de JavaScript.

## Para o app

- Mandar as páginas em JPEG com até 2000 px no lado maior. Uma foto de 1156×1600 gastou cerca de 2.400 tokens de entrada.
- Até 4 fotos numa chamada só: a IA junta as partes e separa as receitas.
- `situacao` diferente de "ok" vira rascunho, com a `explicacao` como motivo; na "incompleta", o que foi lido entra no rascunho.
