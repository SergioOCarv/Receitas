# Ler receitas em letra cursiva (C-128)

Situação: aprovado pelo Sergio em 2026-12-29. Continua o C-125 (`2026-12-29-letra-cursiva-design.md`); a pesquisa está em `pesquisa/relatorio-cursiva.md`.

## Decidido pelo Sergio
- Ler a letra cursiva com o Sonnet e pedir conferência.
- Até 10 receitas manuscritas por mês, por usuário.

## O que a pessoa vê
1. Fotografa como hoje. A receita chega preenchida, com a marca "Letra cursiva" e o aviso de conferência que já existe nas fotos, com as dúvidas listadas.
2. "Ver a página" mostra a foto junto do que foi lido. "Conferi" tira o aviso, e a foto continua em "Ver a receita original".
3. Se a leitura não der certo, ou se as 10 do mês acabaram, tudo funciona como hoje: rascunho com o motivo, e a foto fica ao salvar.

## Proposto pelo Claude
- **Texto do limite:** "Você já usou as 10 leituras de letra cursiva deste mês. Dá para guardar só a foto agora ou ler de novo a partir do dia 1º."
- **O que conta:** cada leitura respondida pelo Sonnet, inclusive "Ler de novo". O mês é o de Brasília. Falha sem resposta não conta.
- **Ajuste:** o 10 vira um campo em "Limites e saldo", na Administração. Zero desliga só a leitura de letra cursiva.
- **Os outros limites continuam:** cota diária e teto do mês para todos, conferidos de novo antes da chamada ao Sonnet.
- **Receitas já salvas só com a foto** não são lidas nesta versão. O rascunho ainda vazio pode usar "Ler de novo".

## Caminhos considerados
1. **O Haiku reconhece a letra cursiva, e só então o Sonnet lê (escolha do Claude).** A foto impressa continua barata; a manuscrita paga as duas chamadas (cerca de US$ 0,021).
2. **Sonnet em toda foto.** Uma chamada só, mas a página impressa ficaria uns 20 vezes mais cara.
3. **A pessoa avisar que é letra cursiva antes de enviar.** Pouparia a chamada do Haiku (US$ 0,001), à custa de mais um toque.

## Parte técnica
- `config/ia.php` ganha o modelo da letra cursiva e os preços por modelo; `Preco` passa a receber o modelo.
- `ExtratorDeReceita` ganha a leitura de manuscrita, com instruções próprias; o resultado é uma `LeituraDePaginas` que continua marcada como manuscrita, agora com receitas.
- A contagem do mês sai do `uso_ia` (modelo e código da leitura), sem tabela nova. `configuracoes` ganha `cota_manuscritas`, com padrão 10. Só o `Limites` decide.
- O Sonnet tem uma tentativa só, de até 60 s, para as duas chamadas caberem nos 180 s da fila.
- Recusa ou resposta fora do formato: rascunho com o motivo, nunca receita pela metade sem aviso.

## Como conferir
- Testes sem a API: caminho feliz, limite, zero, teto, falha, "Ler de novo", custo por modelo e foto mantida depois do "Conferi".
- Leitura de verdade da "Carne louca" pelo código do app, quantidade por quantidade.
- Capturas e a resposta nova das perguntas frequentes aprovadas antes de publicar.
