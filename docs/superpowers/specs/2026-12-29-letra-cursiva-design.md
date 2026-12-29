# Receitas em letra cursiva (C-125)

Situação: aprovado pelo Sergio em 2026-12-29.

## Para quê

Guardar receitas manuscritas (o caderno de um amigo, por exemplo) só com a foto, sem copiar nada na hora. Hoje o app avisa que não lê letra cursiva e apaga a foto quando o rascunho é salvo como receita.

## O que muda para a pessoa

Pedido pelo Sergio:
- O aviso do rascunho continua como está.
- Ao completar o rascunho e salvar como receita, a foto fica. O botão "Ver a receita original" a abre em tela cheia, com toque para aproximar.
- Toda receita desse tipo recebe a marca "Letra cursiva", e a lista ganha o filtro "Letra cursiva", o último à direita.
- Todos os que participam do livro veem a foto original (decisão de 2026-12-29).

Proposto pelo Claude:
- **Marca automática**, feita na leitura. Não conta entre os 5 tipos nem muda a cor da receita.
- **Marcar à mão:** o formulário mostra a opção "Letra cursiva (guardar a foto original)" quando a receita tem a foto da página. Serve para quando a IA responder "ilegível". Desmarcar avisa que a foto será apagada ao salvar.
- **O filtro** só aparece quando há alguma receita dessas, como os outros, e soma com a busca, o tipo e as favoritas. Os rascunhos em letra cursiva também entram nele.
- **No rascunho**, a foto continua visível só para quem pode editar. Os outros a veem quando ele vira receita.
- **Cópia:** leva a marca e as fotos, em arquivos próprios. A cópia de um rascunho leva só a marca.
- **Apagar:** a foto fica na lixeira junto com a receita e some quando ela é apagada de vez.
- **Excluir a conta:** a receita que fica no livro de outra pessoa mantém a foto; as do livro pessoal somem com ela.
- **Link e foto na mesma receita:** o botão "Ver a receita original" abre a foto, e o link aparece como "Abrir o link da receita".

## Fora desta versão

- Ler a letra cursiva com a IA.
- Abrir a foto sem internet (o botão fica apagado, com o recado de sempre).
- Acrescentar ou trocar a foto original depois de salva.
- Recuperar fotos de receitas manuscritas já salvas: elas foram apagadas. Um rascunho ainda vazio e com a foto pode receber a marca pelo "Ler de novo" ou à mão.

## Caminhos considerados

1. **Fotos próprias da receita (escolha do Claude).** Ao salvar, o app copia as páginas do envio para a receita. A foto segue a receita na cópia, na lixeira e na exclusão da conta. Custa uma tabela nova.
2. **Manter as fotos no envio.** Menos código, mas a cópia ficaria sem foto, e excluir a conta apagaria a foto de receitas que continuam nos livros dos outros.
3. **"Letra cursiva" como mais um tipo.** O filtro sairia quase pronto, mas a marca ocuparia um dos 5 tipos, poderia dar a cor da receita, e a IA e a pessoa poderiam marcá-la sem haver foto.

## Parte técnica

- `receitas.letra_cursiva` (booleano, falso) e tabela `fotos_originais` (`receita_id` com exclusão em cascata, `arquivo`, `ordem`).
- Os arquivos ficam no disco privado, dentro da pasta `paginas`, que o backup já leva.
- `LeituraDePaginas` já distingue `manuscrita`; `CriarReceitaDoPedido` passa a gravar a marca. As instruções da IA não mudam.
- Ao salvar como receita, uma ação única copia as páginas prontas antes do `apagarPaginasSemUso()`. Se a cópia do arquivo falhar, nada é salvo e as páginas do envio ficam.
- Os arquivos saem do disco só depois de o banco confirmar, em todos os caminhos de exclusão definitiva: "Apagar de vez", limpeza diária, livro apagado e conta excluída.
- Rota própria para a foto, com a permissão `ver` da receita (404 para quem não participa do livro) e `no-store`. `docs/permissoes.md` ganha a linha.
- `PaginasDaReceita.vue` é reaproveitada para mostrar a foto.
- O filtro novo entra também na lista sem internet do `sw.js`.

## Como conferir

- Testes: marca na leitura, foto mantida ao salvar, marca manual, desmarcar, quem vê e quem não vê, cópia, lixeira, exclusão da conta, filtro sozinho e somado.
- Migração e filtro também no MariaDB de testes.
- Capturas da receita, do formulário e do filtro, no claro e no escuro, para o Sergio aprovar antes de publicar.
- Pergunta nova nas perguntas frequentes, com o texto aprovado pelo Sergio.
