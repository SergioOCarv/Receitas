# Quem pode fazer o quê

Regras das receitas e dos livros (design, seção 5.2), conferidas pelo servidor em toda ação, não só na tela. Cada regra tem um teste em `sistema/tests/Feature/Receitas/PermissoesTest.php`.

Nos exemplos, a **Ana** é dona do "Livro da família", a **Bia** é membro dele e o **Caio** não participa.

**Quem participa** de um livro: o dono e os membros. **Quem responde** por uma receita: quem a criou (o autor). Se o autor excluiu a conta ("autor removido"), quem responde é o dono do livro.

## Receitas

| Ação | Quem pode | Quem não pode | Teste |
|---|---|---|---|
| Ver a receita | Quem participa do livro | Quem não participa (para essa pessoa, a receita "não existe") e quem saiu do livro | `membros_veem_e_favoritam...`, `quem_nao_participa...`, `quem_saiu_do_livro...` |
| Favoritar | Quem participa do livro (cada pessoa tem as próprias estrelas) | Quem não participa | os mesmos |
| Editar | Quem responde pela receita, enquanto participa do livro | Os outros membros, inclusive o dono do livro (se o autor existe) | `so_o_autor_edita...`, `membro_nao_edita...`, `dono_do_livro_nao_edita...`, `autor_removido...`, `autor_que_saiu...` |
| Ver a foto da página de que a receita foi lida e tocar em "Conferi" | Quem pode editar | Os outros membros (403; eles veem só o aviso) e quem não participa (404). A foto não tem endereço público | `a_pagina_so_abre...`, `conferi_tira_o_aviso...` (`ConferirReceitaTest`) |
| Ver a foto original da receita em letra cursiva | Quem participa do livro; enquanto for rascunho, só quem pode editar | Quem não participa (404); no rascunho, os outros membros (403) | `LetraCursivaTest` |
| Apagar (vai para a lixeira) | Quem responde pela receita, enquanto participa do livro | Os mesmos de "Editar" | os mesmos |
| Tirar do livro (volta para o livro pessoal do autor) | Só o dono de um livro compartilhado, na receita de um membro | Os membros (403), quem não participa (404); o dono na receita dele mesmo (403: essa ele move) e na de autor removido (403: essa ele apaga); ninguém tira receita de um livro pessoal | `dono_do_livro_tira...`, `membro_nao_tira...`, `dono_nao_tira...`, `ninguem_tira...`; pelas telas, `TirarDoLivroTest` |
| Mover para outro livro | Só o autor, para outro livro de que ele participa | Quem não é o autor; o autor, para um livro de que não participa ou para o mesmo livro | `o_autor_move...`, `mover_para_livro...`, `so_o_autor_move...`; pelas telas, `MoverTest` |
| Copiar para um livro meu (cópia independente, de quem copiou) | Quem participa do livro da receita, para qualquer livro de que também participa | Quem não participa (404); ninguém copia para livro alheio (403) | `CopiarReceitaTest` |

## Lixeira ("Apagadas recentemente")

| Ação | Quem pode | Quem não pode | Teste |
|---|---|---|---|
| Restaurar | Quem responde pela receita, mesmo que tenha saído do livro (nesse caso ela volta para o livro pessoal dele) | Os outros (403 para quem participa do livro, 404 para quem não participa; `LixeiraTest`) | `quem_apagou_restaura...`, `autor_que_saiu_do_livro_ainda_restaura...` |
| Apagar de vez | Quem responde pela receita | Os outros (como em "Restaurar") | `quem_apagou_restaura...` |
| Ver ou editar uma receita da lixeira | Ninguém: antes, é preciso restaurar | | `receita_na_lixeira...`, `receita_fora_da_lixeira...` |

## Livros

| Ação | Quem pode | Quem não pode | Teste |
|---|---|---|---|
| Ver o livro | Quem participa | Quem não participa (para essa pessoa, o livro "não existe") | `membros_veem_o_livro...`, `o_livro_pessoal_e_so_do_dono` |
| Adicionar receita | Quem participa | Quem não participa; ninguém adiciona no livro pessoal de outra pessoa | os mesmos |
| Escolher o livro da receita nova e o livro padrão | Quem participa do livro escolhido | Quem não participa ("Escolha um dos seus livros.") | `livro_alheio_ou_inexistente...` (`CriarReceitaTest`), `livro_alheio_inexistente...` (`LivroPadraoTest`) |
| Criar livro compartilhado | Qualquer pessoa com conta, até 20; quem cria é o dono | O 21º livro | `criar_deixa_a_pessoa...`, `o_vigesimo_primeiro...` (`LivrosTest`) |
| Renomear e apagar | Só o dono, em livro compartilhado | Os membros (403), quem não participa (404) e o próprio dono no livro pessoal (403) | `membro_nao_renomeia...`, `o_livro_pessoal_nao_muda...` (`LivrosTest`) |
| Adicionar e remover membro | Só o dono, em livro compartilhado, até 20 membros | Os membros (403), quem não participa (404) e o próprio dono no livro pessoal (403) | `so_o_dono_adiciona...`, `ninguem_entra_no_livro_pessoal`, `o_vigesimo_primeiro_membro...` (`MembrosTest`) |
| Sair do livro | O membro | O dono (403: ele apaga o livro) e quem não participa (404) | `o_membro_sai_sozinho...`, `o_dono_nao_sai...` (`MembrosTest`) |
| Ver quem está no livro | Quem participa; os e-mails, só o dono | Quem não participa | `so_o_dono_recebe_os_emails` (`MembrosTest`) |

Apagar um livro não apaga receita: cada uma volta para o livro pessoal de quem a criou, e as de autor removido vão para o do dono (`apagar_devolve...`, `receita_sem_autor...`).

Quem sai ou é removido leva as receitas que criou, inclusive as da lixeira, para o livro pessoal (`remover_leva_as_receitas...`).

## Compartilhar (pedidos de importação)

| Ação | Quem pode | Quem não pode | Teste |
|---|---|---|---|
| Fotografar uma receita (até 4 fotos) | Quem entrou no app, para qualquer livro de que participa | Livro alheio é recusado sem guardar as fotos | `FotografarTest` |
| Mandar um link ou até 4 fotos | Quem entrou no app; vai para o livro padrão da pessoa | Quem não entrou (cai no login, e o envio espera no celular por até 1 hora); outro site não envia pela pessoa: a tela pede um toque | `CompartilharTest` |
| Ler de novo um rascunho que falhou | Quem pode editar a receita, enquanto o rascunho não tem ingredientes nem preparo e o link é o mesmo | Os membros (403), quem não participa (404); a cópia de um rascunho não tem o botão | `LerDeNovoTest` |

Leitura do link pela fila: até 30 por pessoa por dia e US$ 2 por mês para todos, ajustáveis na Administração. Pedido de conta bloqueada espera, sem gastar leitura nem IA. Quem perdeu o acesso ao livro escolhido recebe a receita no livro pessoal (`LerPedidoTest`).

As fotos das páginas e as originais das receitas em letra cursiva ficam numa pasta privada, sem endereço público.

## Conta

| Ação | Quem pode | Quem não pode | Teste |
|---|---|---|---|
| Indicar alguém, até 5 por dia | Quem entrou no app | Quem não entrou. O app não diz se o e-mail já tem conta, convite ou indicação: a resposta é sempre a mesma | `IndicarTest` |
| Excluir a própria conta (na hora, com a senha) | Qualquer pessoa | O único administrador que consegue entrar (403) | `ExcluirContaTest` |

Ao excluir a conta: o livro pessoal e a lixeira da pessoa somem, com as fotos; as receitas dela nos livros dos outros ficam como "autor removido", com a foto original das que são em letra cursiva; cada livro compartilhado dela passa ao membro mais antigo ou, sem membros, é apagado com as receitas. Os pedidos de importação e as fotos das páginas também somem, assim como as indicações que ela fez e as que têm o e-mail dela. O convite que a pessoa aceitou é apagado, e os que ela enviou como administradora passam a outro administrador.

## Administração

| Ação | Quem pode | Quem não pode | Teste |
|---|---|---|---|
| Ver o consumo e o saldo da IA, ajustar os limites, informar o saldo, convidar | Só o administrador | Todos os outros (403) | `so_o_administrador_entra` (`PainelTest`), `ConvitesTest` |
| Ver as indicações, convidar ou recusar quem foi indicado | Só o administrador | Todos os outros (403) | `IndicacoesTest` |
| Bloquear e desbloquear alguém | Só o administrador, menos a si mesmo (403) | Todos os outros (403) | `bloquear_tira...`, `ninguem_bloqueia...` (`PainelTest`) |

A tela mostra o nome, o e-mail, o número de leituras e o gasto de cada pessoa, nunca o que ela leu (`pessoas_mostra_o_uso...`). Quem é bloqueado sai de todos os aparelhos; as receitas ficam nos livros, e os envios esperam o desbloqueio.

## Observações

- **Ser administrador não dá acesso às receitas dos outros.** No teste, o Caio é administrador e não vê nada do "Livro da família".
- **Duas respostas para a recusa.**
  - Quem não participa do livro recebe "página não encontrada" (404), e o app não confirma que a receita existe.
  - Quem participa, mas não pode fazer a ação, recebe "sem permissão" (403).
- **Quem sai de um livro deixa de ver as receitas dele na hora.** As receitas que essa pessoa criou voltam para o livro pessoal dela (design 5.2).
