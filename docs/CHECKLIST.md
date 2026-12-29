# Checklist do projeto Bom Bocado (Receitas)

Padrão: v2

Marcas: `[ ]` a fazer, `[~]` em andamento, `[t]` em testes, `[!]` impedida, `[x]` concluída.

O detalhe de cada passo está em `docs/superpowers/plans/2026-11-27-bom-bocado.md`.

Cada item tem um código fixo, que não muda nem é reaproveitado. `C-01` a `C-99` são os passos do plano (`C-33` = passo 33). `C-101` em diante são itens fora da numeração do plano. 🙋 = passo do Sergio. Para continuar: diga "faça o passo N".

## A fazer

### Fase 11 – Backup, segurança e lançamento
- [ ] C-74 🙋 Convidar as primeiras pessoas

### Fora do plano
- [t] C-107 Conferir que o Funnel e os contêineres de produção voltam sozinhos depois de reiniciar o notebook (`tailscale funnel status`, `docker compose -p receitas-producao ps`)
- [t] C-129 Borda branca fina no botão de compartilhar (pedido do Sergio, 2026-12-29: o botão laranja some na capa laranja das receitas do tipo "Quente" sem foto) – publicado em 2026-12-29, `71b792d`; falta o Sergio ver no celular

## Concluídas

### Início
- [x] C-101 Pasta criada (`C:\Projetos AI\Pessoal\Receitas`) – 2026-11-27, `cb936db`
- [x] C-102 `CLAUDE.md` inicial – 2026-11-27, `cb936db`
- [x] C-103 Repositório no GitHub (público) – 2026-11-27, `cb936db`
- [x] C-104 Entrevista e design aprovado – 2026-11-27, `5a12113`
- [x] C-105 Visual aprovado: opção C, nome Bom Bocado, ícone B – 2026-11-27, `b13426f`
- [x] C-106 Plano de implementação – 2026-11-27, `9af0988`

### Fase 0 – Testar os riscos
- [x] C-01 🙋 Links de exemplo (3 Instagram, 3 YouTube, 3 sites) – 2026-11-27, `e7be8f4`
- [x] C-02 Teste de leitura sem IA + relatório – 2026-11-27, `2fe1c2b`
- [x] C-03 🙋 Liberar o Funnel no Tailscale – 2026-11-27, `8aabaad`
- [x] C-04 Página de teste pelo Funnel (abrir no celular pelo 4G) – 2026-11-27, `102ef7f`
- [x] C-05 `.env` vazio – 2026-11-27, `b52d8b7`
- [x] C-06 🙋 Conta e chave da API da Anthropic – 2026-11-27, `c1b4f9d`
- [x] C-07 Teste da IA + custo por receita – 2026-11-27, `1e83668`

### Fase 1 – Esqueleto
- [x] C-08 Laravel no Docker de testes – 2026-11-27, `18dffee`
- [x] C-09 Capturas de tela de celular – 2026-11-27, `6501dc6`
- [x] C-10 Tema visual – 2026-11-27, `198fc1a`
- [x] C-11 Ícone e PWA básico – 2026-11-27, `2017450`

### Fase 2 – Publicação inicial
- [x] C-12 Arquivos de produção – 2026-11-27, `eeacf2f`
- [x] C-13 🙋 Segredos de produção – 2026-11-27, `f229a00`
- [x] C-14 Primeira publicação + Funnel – 2026-11-27, `64b1f92`
- [x] C-15 🙋 Instalar no celular – 2026-11-28, `cc333da`

### Fase 3 – Contas e acesso
- [x] C-16 Detalhar a fase – 2026-11-28, `97792c2`
- [x] C-17 Usuários e administrador – 2026-11-28, `a46e6ff`
- [x] C-18 Tela de login – 2026-11-29, `ef04419`
- [x] C-19 🙋 Conta Gmail do app + senha de app – 2026-11-29, `b27f689`
- [x] C-20 Envio de e-mail – 2026-11-29, `858f271`
- [x] C-21 Convites – 2026-11-29, `009efe5`
- [x] C-22 Aceitar convite – 2026-11-29, `d8638c2`
- [x] C-23 Esqueci a senha – 2026-11-29, `903856d`
- [x] C-24 Bolinha do usuário + opções – 2026-11-29, `2ee4bf7`
- [x] C-25 Foto do usuário – 2026-11-29, `cf2fc4b`
- [x] C-26 Mudar senha – 2026-12-06, `8493d21`
- [x] C-27 🙋 Publicar e testar no celular – 2026-12-11, `95b79ba`

### Fase 4 – Receitas feitas à mão
- [x] C-28 Detalhar a fase – 2026-12-11, `c70186a`
- [x] C-29 Tabelas – 2026-12-11, `a7c20de`
- [x] C-30 Regras de permissão – 2026-12-11, `cc99a88`
- [x] C-31 Lista de receitas (vazia e simples) – 2026-12-11, `779b6ab`
- [x] C-32 Criar receita com foto – 2026-12-11, `ffec26c`
- [x] C-33 Tela da receita – 2026-12-13, `abd6f70`
- [x] C-34 Editar e apagar – 2026-12-13, `4f6f86b`
- [x] C-108 Botões "Salvar rascunho" e "Salvar como receita" – 2026-12-13, `cf1964a`
- [x] C-109 Xícara e colher em ícones nos ingredientes – 2026-12-13
- [x] C-34a Lixeira (apagadas recentemente) – 2026-12-13, `5f05127`
- [x] C-35 Favoritar – 2026-12-13, `5e97635`
- [x] C-36 Tela sempre ligada – 2026-12-13, `b7df7ee`
- [x] C-37 🙋 Publicar e criar 3 receitas no celular – 2026-12-13, conferido no celular (tela ligada, favoritar, editar, apagar, restaurar)
- [x] C-110 Foto da receita: "Tirar foto" (câmera) e "Galeria" – 2026-12-13, `c5642c1`
- [x] C-111 Ícones antes das porções e do tempo – 2026-12-13, `765f55d`
- [x] C-112 "Tirar foto" vira "Remover foto" – 2026-12-13, `c5642c1`

### Fase 5 – Lista, busca e filtros
- [x] C-38 Detalhar a fase – 2026-12-13, `533f83d` (P49 = 1, P50 = 1)
- [x] C-39 Busca por nome e ingrediente – 2026-12-13, `2a253e9`
- [x] C-40 Filtros por tipo, favoritas e rascunhos – 2026-12-13, `76ad47d`
- [x] C-41 Seletor de livro – 2026-12-13, `1b4e88f` (opção A, `docs/prototipos/seletor-de-livro.png`)
- [x] C-42 🙋 Publicar e testar – 2026-12-13, `0afbbfc`, conferido no celular

### Fase 6 – Livros compartilhados
- [x] C-43 Detalhar a fase – 2026-12-13, `b3c8868` (P51 a P55 = 1)
- [x] C-44 Criar, renomear e apagar livro – 2026-12-21, `eb91c34` (opção C, `docs/prototipos/livros.png`)
- [x] C-45 Membros – 2026-12-24, `2aa2c64`
- [x] C-46 Tirar receita do livro – 2026-12-24, `9270eef`
- [x] C-47 Mover receita, livro padrão e livro da receita nova – 2026-12-24, `4beee15`
- [x] C-47a Copiar receita para um livro meu – 2026-12-24, `1bf455c`
- [x] C-48 🙋 Publicar e testar com a família – 2026-12-24, `5f05a0b`, conferido no celular (a folha "Novo livro" subiu para o alto, fora do teclado)
- [x] C-48a Excluir a própria conta – 2026-12-24, `83fe4cd`, publicado e conferido no celular com uma conta de teste

### Fase 7 – Adicionar pelo Compartilhar
- [x] C-49 Detalhar a fase – 2026-12-24, `6c2d6b8` (P56 a P60 = 1; leitura de foto testada)
- [x] C-50 App no menu Compartilhar – 2026-12-24, `49e8eaf`, publicado
- [x] C-51 Leitura segura da página – 2026-12-26, `9a5243e`, publicada
- [x] C-52 Leitor de sites – 2026-12-26, `e7ccc4c` (3 sites reais lidos e extraídos pela IA, cerca de US$ 0,001 cada), publicado
- [x] C-53 Leitor do YouTube – 2026-12-26, `428a013` (3 vídeos reais viraram receita, com as quantidades conferidas), publicado; o vídeo enviado em 24/12 virou receita na produção
- [x] C-116 Porteiro: a única saída do `leitor` para a internet, com lista de sites – 2026-12-26, `428a013`, publicado
- [x] C-54 Leitor do Instagram – 2026-12-26, `ef03058` (contêiner `leitor`), publicado
- [x] C-55 Chamada ao Claude Haiku – 2026-12-26, `150b0d6` (10 textos reais conferidos, cerca de US$ 0,0007 cada)
- [x] C-55a 🙋 Leitura de foto de página impressa (código pronto em `0e1d8a4`, publicado em 2026-12-26; a foto enviada em 24/12 virou receita na produção; letra cursiva testada pelo Sergio no app em 2026-12-29: avisou que não lê, como previsto; lida desde o C-128; em 2026-12-29, duas fotos novas do Sergio, uma desfocada e uma nítida, lidas sem erro) – 2026-12-29, `0e1d8a4`
- [x] C-56 Tudo junto na fila – 2026-12-26, `07f572a` (links do Instagram; publicado; o post enviado em 24/12 virou receita na produção. Fotos: C-55a; YouTube: C-53)
- [x] C-56a "Fotografar receita" no "+" – 2026-12-26, `e8eb2b3` (botões da opção 3, tela da opção 1; publicado em 2026-12-26; falta o Sergio testar a câmera)
- [x] C-56b Conferir a receita lida de uma foto – 2026-12-26, `5ffb1a9` (opção 1; publicado em 2026-12-26; falta o Sergio testar no celular)
- [x] C-57 Aviso e conclusão de rascunhos – 2026-12-26, `f809dfe` (publicado em 2026-12-26)
- [x] C-114 Corte do `nome_busca` em 300 caracteres – 2026-12-26, `07f572a`
- [x] C-117 Pacotes com avisos de segurança atualizados – 2026-12-26, `e3fdf4e` (`composer audit` limpo; no npm sobram 12 avisos moderados, só em ferramentas de desenvolvimento), publicado
- [x] C-58 🙋 Compartilhar receitas reais e fotografar – 2026-12-28, testado pelo Sergio no celular (inclusive um vídeo do YouTube sem o preparo e com ingredientes faltando na descrição, completado pela transcrição)

### Fase 8
- [x] C-59 Detalhar a fase – 2026-12-26, `f525048` (P61 a P64 = 1)
- [x] C-50a Publicar e testar o Compartilhar no celular – 2026-12-28 (foto, Instagram, YouTube e um site comum; o "Bolo de fubá simples" entrou igual ao original)
- [x] C-60 Registro de uso – 2026-12-26, `211655b` (conferido com uma leitura real; publicado em 2026-12-26)
- [x] C-61 Cota diária e teto mensal – 2026-12-26, `633ef72` (30 por dia e US$ 2 por mês; publicado em 2026-12-26)
- [x] C-62 Tela de administração – 2026-12-26, `fcd204e` (opção 1; publicado em 2026-12-26)
- [x] C-62a Saldo estimado da API – 2026-12-26, `b7713c2` (publicado em 2026-12-26; saldo real informado pelo Sergio em 2026-12-28)
- [x] C-63 Caixa de avisos pela `agentes@` – 2026-12-26, `3cfd237` (textos aprovados; publicado em `b064e7b`; tarefa de avisos ligada em 2026-12-26)
- [x] C-63a Indicar alguém – 2026-12-26, `bfd2b53` (formulário 1, lista A, texto do aviso aprovado; publicado em `0e0aaa8`)
- [x] C-64 Detalhar a Fase 9 e gerar a imagem 9:16 – 2026-12-26, `c40df45` (opção 3; publicado em `c2e5443`)
- [x] C-65 Compartilhamento do Android – 2026-12-26, `9ab5074` (publicado em `c2e5443`)
- [x] C-66 Publicar e compartilhar no WhatsApp – 2026-12-28 (testado pelo Sergio no celular)
- [x] C-67 Detalhar a Fase 10 e guardar as receitas abertas – 2026-12-26, `c37b059` (publicado em `22c6123`)
- [x] C-68 Aviso "sem conexão" – 2026-12-26, `421d25e` (faixa preta, opção B; publicado em `22c6123`)
- [x] C-69 Publicar e testar em modo avião – 2026-12-28 (testado pelo Sergio no celular)
- [x] C-70 Detalhar a Fase 11 e backup diário – 2026-12-26, `fabb893` (publicado em `9d85f95`; a cópia mais nova vai também ao OneDrive)
- [x] C-71 Aviso de falha do backup – 2026-12-26, `0c6a489` (publicado em `f100718`)
- [x] C-72 Ensaio de restauração – 2026-12-26 (aprovado: 25 tabelas, 8 receitas, 12 fotos; `scripts/ensaio-restauracao.sh`)
- [x] C-73a FAQ (perguntas frequentes) – 2026-12-26, `f821c0a` (respostas aprovadas pelo Sergio; publicado em `cc16bde`)
- [x] C-73 Revisão de segurança e README – 2026-12-26, `f2c3fd8` (publicado em `b749fb4`)
- [x] C-125 Receitas em letra cursiva: foto original guardada, marca e filtro – 2026-12-29, `9b74d6d` (desenho em `docs/superpowers/specs/2026-12-29-letra-cursiva-design.md`; publicado em `028e1e9` e testado no celular pelo Sergio)
- [x] C-126 Botão de compartilhar dentro da foto original da receita em letra cursiva – 2026-12-29, `26ff6a3` (publicado e testado no celular pelo Sergio)
- [x] C-127 Teste de leitura de letra cursiva pela IA – 2026-12-29 (`pesquisa/relatorio-cursiva.md`: o Haiku erra, o Sonnet acertou a foto testada, conferida pelo Sergio; ele decidiu ler com o Sonnet)
- [x] C-128 Ler letra cursiva com o Sonnet, com conferência e até 10 por mês por usuário (desenho em `docs/superpowers/specs/2026-12-29-ler-letra-cursiva-design.md`), testado no celular pelo Sergio – 2026-12-29, `e1b669b`
- [x] C-121 Telas reais no README, no lugar do protótipo (`scripts/capturar-readme.mjs`; fotos do Pexels, aprovadas pelo Sergio) – 2026-12-29, no commit "Telas reais no README"
- [x] C-122 Partes da receita como subtítulo dos ingredientes – 2026-12-28, `cf5c146` (em "Editar", a parte é uma linha com dois-pontos; publicado em `cc16bde`)
- [x] C-123 Aviso de preparo incompleto, e no YouTube a fala também nesse caso – 2026-12-28, `cf5c146` (publicado em `cc16bde`)
- [x] C-119 Avisos enviados apagados 30 dias depois do envio – 2026-12-28 (no `enviar-avisos.sh`; ligado na tarefa do notebook)
- [x] C-115 Lista em dia no "voltar" do celular, e voltar logo depois da estrela não traz mais a receita de volta – 2026-12-28, `51b4789` (publicado em `93a3002`)
- [x] C-113 Botão de tema claro e escuro ao lado da foto de perfil, na lista – 2026-12-28, `be6df50` (opção A, a bolinha da biblioteca; publicado em 2026-12-28 e testado no celular pelo Sergio)
- [x] C-124 Menu da foto com as descrições ao lado, adaptado do BIB-008 – 2026-12-28, `23c43d8` (opção A; publicado em 2026-12-28 e aprovado pelo Sergio no celular; para voltar, `git revert 23c43d8`)
- [x] C-120 Usuário próprio do app no banco da produção, no lugar do `root` – 2026-12-26, `fda05b9` (publicado em `b749fb4`)
- [x] C-118 Contêineres sem acesso ao `.git` e aos scripts de publicação – 2026-12-26, `f2c3fd8` (publicado em `b749fb4`)
