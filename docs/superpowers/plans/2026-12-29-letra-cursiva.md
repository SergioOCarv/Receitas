# Plano: receitas em letra cursiva (C-125)

> Execução direta na sessão (superpowers:executing-plans). Desenho aprovado: `docs/superpowers/specs/2026-12-29-letra-cursiva-design.md`.

**Objetivo:** guardar a foto da receita manuscrita, com marca e filtro "Letra cursiva".

**Arquitetura:** marca `receitas.letra_cursiva` e tabela `fotos_originais`. Só a ação `App\Acoes\GuardarFotosOriginais` copia e apaga; os arquivos ficam em `paginas/originais`, no disco privado, que o backup já leva.

**Regras gerais:** testes com `scripts/testes.sh`; conferir a consulta no MariaDB; publicar só depois de o Sergio aprovar as telas e o texto.

## Pontos de atenção (cada um com teste)
1. O arquivo da página sumiu do disco: a receita é salva mesmo assim.
2. Uma receita volta a ser rascunho: os outros deixam de ver a foto, e a cópia não a leva.
3. "Ler de novo" não tira a marca feita à mão.
4. Marcar uma receita sem foto não faz nada.
5. Salvar duas vezes não repete a foto.

## Tarefa 1: servidor
Arquivos: migração `2026_12_29_000001_letra_cursiva_nas_receitas`, `Models/FotoOriginal`, `Acoes/GuardarFotosOriginais`, `Receita`, `CriarReceitaDoPedido`, `CopiarReceita`, `LeituraDePaginas`, `ReceitaRequest`, `ReceitaController`, `ConferenciaController`, `ReceitaPolicy::verOriginal`, rota `receitas.original`.
- [ ] Testes em `tests/Feature/Importacao/LetraCursivaTest.php`, falhando
- [ ] `GuardarFotosOriginais::acompanhar(Receita): void` e `copiar(Receita $de, Receita $para): void`
- [ ] Tela da receita recebe `originais: list<string>` e `receita.letraCursiva`; o formulário, `letraCursiva: ?bool` (nulo esconde a opção)
- [ ] Testes passando e commit

## Tarefa 2: filtro
Arquivos: `ListaDeReceitas` (`cursiva`), `ReceitaController::filtrosDaLista` (`?cursiva=1`), `chips.cursiva`, `FiltrosTest`.
- [ ] Teste do filtro sozinho, somado e do chip; código; commit

## Tarefa 3: telas
Arquivos: `EtiquetaCursiva.vue`, `LinhaReceita.vue`, `ChipsDeFiltro.vue`, `Lista.vue`, `Receita.vue`, `Formulario.vue`, `PaginasDaReceita.vue`, `receitasGuardadas.ts`, `sw.js`, `types/receitas.ts`.
- [ ] Marca, filtro no fim, botão "Ver a receita original" e opção no formulário
- [ ] `scripts/capturar-letra-cursiva.mjs`, no claro e no escuro, contra o MariaDB

## Tarefa 4: fechamento
- [ ] `docs/permissoes.md`, `CLAUDE.md`, checklist e proposta de texto para as perguntas frequentes
- [ ] 🙋 Sergio aprova as telas e o texto; depois, push e publicação
