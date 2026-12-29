# Leitura de letra cursiva (C-127, 2026-12-29)

Uma foto (1200×1600, letra corrida, nítida), três leituras por modelo, esforço `medium`. Script: `ler-cursiva.mjs`. Comparação feita pelo Claude contra a própria leitura da foto; falta o Sergio confirmar.

| Modelo | Quantidades e ingredientes | Custo por leitura |
|---|---|---|
| Haiku 5.5 (o do app) | Errados nas três: trocou ingredientes e quantidades, e cada leitura deu um resultado | US$ 0,0008 |
| Sonnet 5.6 | Certos nas três; erros só em finais de palavra | US$ 0,020 |
| Opus 5.6 | Certos nas três; erros só em finais de palavra | US$ 0,031 |

Limites: é uma letra só. Não foram testados foto ruim, outras letras nem o Haiku com esforço maior.
