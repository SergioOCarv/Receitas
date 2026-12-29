# Bom Bocado (projeto Receitas)

Andamento: docs/CHECKLIST.md
Design (aprovado): docs/superpowers/specs/2026-11-27-livro-de-receitas-design.md
Plano: docs/superpowers/plans/2026-11-27-bom-bocado.md
Permissões (quem pode o quê): docs/permissoes.md

## Objetivo e contexto

Projeto pessoal do Sergio. App Android (PWA) **"Bom Bocado"**: livro de receitas com login (contas criadas só por convite do Sergio), livros pessoais e compartilhados, busca por nome e ingrediente e filtro por tipo. As receitas entram pelo **Compartilhar do Android** (Instagram, YouTube, sites), sem perguntas: o servidor lê o link e a API do Claude (Haiku) monta a receita. Também compartilha a receita como imagem 9:16. Aberto pela internet via Tailscale Funnel.

O Sergio faz o projeto **passo a passo, nas horas vagas**: cada passo do plano é um pedido "faça o passo N". Passos 🙋 são dele.

## Tecnologias e versões

**Laravel 12.78** (starter kit `laravel/vue-starter-kit`: Vue 3 + Inertia + TypeScript + Tailwind; telas de login em `sistema/resources/js/pages/auth/`), PHP 8.5, MariaDB 11.4, Vite + `vite-plugin-pwa`, `intervention/image` 3 sobre **Imagick** (o GD não lê HEIC), Node 26 (no Windows, para o `npm`), Playwright (capturas de tela). Produção: Docker no WSL do notebook VPS-Claude, porta 8095, publicado pelo Tailscale Funnel em **https://vps-claude.tail263835.ts.net/** (ligar: `tailscale funnel --bg <porta>`; desligar: `tailscale funnel --https=443 off`; ver: `tailscale funnel status`).

## Estrutura de pastas

```
CLAUDE.md        este arquivo
.gitignore
docs/
  CHECKLIST.md   andamento (códigos C-nn; C-33 = passo 33)
  VENCIMENTOS.md o que vence (nunca a chave)
  permissoes.md  tabela de quem pode o quê
  superpowers/specs/   design aprovado
  superpowers/plans/   plano passo a passo
  prototipos/    protótipos visuais (HTML + PNG); aprovados: telas-bom-bocado e icones-bom-bocado (B)
  telas/         imagem do README, feita por capturar-readme.mjs (pública: só dados e fotos que possam ser publicados)
  capturas/      capturas para o Sergio conferir (fora do Git)
pesquisa/        testes descartáveis da Fase 0 (privado/ fica fora do Git)
sistema/         app Laravel (endereço de testes: http://localhost:8085/receitas)
producao/        Dockerfile, compose.yaml, publicar.ps1 (ASCII puro), env.producao.exemplo, LEIA-ME.md
scripts/         dc.sh (comando no contêiner de testes), capturas, dados de teste e conferências
package.json     ferramentas da raiz (playwright-core para as capturas); o app tem o próprio em sistema/
```

Fora do projeto: `C:\Receitas-producao\` (`segredos`, `segredos-banco`, `fotos`, `backup`).

## Comandos

Antes de tudo, ligar o Docker de testes: `powershell -File C:\Automacao\docker-ligar.ps1`. **Não desligar sem perguntar ao Sergio** (decisão de 2026-12-23): o Docker é compartilhado com outros projetos.

```bash
scripts/testes.sh                              # todos os testes, numa cópia em /tmp do contêiner (uns 20 s)
scripts/testes.sh NomeDoTeste                  # só um
scripts/dc.sh php artisan test                 # o mesmo, sem a cópia (minutos; use se desconfiar da cópia)
scripts/dc.sh php artisan migrate              # migrações no banco receitas (MariaDB de testes)
scripts/dc.sh php artisan queue:work --stop-when-empty   # envia os e-mails da fila no Docker de testes
scripts/dc.sh php ../scripts/criar-banco.php   # cria o banco receitas, se não existir
cd sistema && npm install && npm run build     # front-end, no Windows (Node 26)
cd sistema && npm test                         # testes do TypeScript (node --test, tests/js/)

# Capturas de tela de celular (360x760, Edge já instalado; npm install na raiz uma vez)
node scripts/capturar.mjs --url http://localhost:8085/receitas/login --saida docs/capturas/x.png
node scripts/capturar.mjs --url ... --saida ... --dupla              # claro e escuro lado a lado
node scripts/capturar.mjs --url ... --saida ... --inteira            # página inteira
node scripts/capturar.mjs --url http://localhost:8085/receitas/dashboard --login teste@bombocado.local:senha-de-teste-123 --saida ...
node scripts/capturar-convite.mjs              # fluxo do convite (antes: convites-de-teste.php link)
node scripts/capturar-nova-receita.mjs         # fluxo de criar receita (antes: usuario-teste.php criar)
node scripts/capturar-receita.mjs              # tela da receita (antes: usuario-teste.php e receitas-de-teste.php criar)
node scripts/capturar-editar-apagar.mjs       # editar e apagar (antes: o mesmo do capturar-receita)
node scripts/capturar-lixeira.mjs              # desfazer, restaurar e apagar de vez (antes: o mesmo do capturar-receita)
node scripts/capturar-favorito.mjs             # estrela na receita e na lista (antes: o mesmo do capturar-receita)
node scripts/conferir-tela-ligada.mjs          # trava da tela na receita (antes: o mesmo do capturar-receita)
node scripts/conferir-voltar.mjs               # "voltar" do celular com a lista em dia (antes: usuario-teste.php criar e receitas-de-teste.php criar muitas)
node scripts/capturar-tema.mjs                 # botão de tema claro e escuro (antes: o mesmo do capturar-receita)
node scripts/capturar-menu.mjs                 # menu da foto (antes: o mesmo do capturar-receita e administracao-de-teste.php criar)
node scripts/capturar-busca.mjs                # busca sem acento e sem resultado (antes: o mesmo do capturar-receita)
node scripts/capturar-filtros.mjs              # chips de filtro (antes: o mesmo do capturar-receita)
node scripts/capturar-livros.mjs               # seletor de livro (antes: usuario-teste.php criar e receitas-de-teste.php criar livros)
node scripts/capturar-meus-livros.mjs         # "Meus livros": criar, renomear e apagar (antes: o mesmo do capturar-livros)
node scripts/capturar-membros.mjs              # pessoas do livro: aviso, adicionar, remover e sair (antes: o mesmo do capturar-livros)
node scripts/capturar-tirar-do-livro.mjs       # "Tirar do livro" (antes: usuario-teste.php criar e receitas-de-teste.php criar dono)
node scripts/capturar-mover.mjs                # livro da receita nova, mover e livro padrão (antes: o mesmo do capturar-livros)
node scripts/capturar-copiar.mjs               # "Copiar para um livro meu" (antes: o mesmo do capturar-livros)
node scripts/capturar-excluir-conta.mjs        # EXCLUI o usuário de teste (antes: o mesmo do capturar-tirar-do-livro)
node scripts/capturar-compartilhar.mjs         # menu Compartilhar, com o service worker (antes: o mesmo do capturar-receita)
node scripts/capturar-partes.mjs               # ingredientes por partes e preparo incompleto (antes: usuario-teste.php criar e receitas-de-teste.php criar partes)
node scripts/capturar-ajustes.mjs              # porções e tempo, câmera e "Remover foto" (antes: o mesmo do capturar-receita)
node scripts/capturar-rascunho.mjs             # rascunho, "Ler de novo" e leituras em andamento (antes: usuario-teste.php criar; no Git Bash)
node scripts/capturar-fotografar.mjs           # "Fotografar receita" (antes: o mesmo do capturar-livros, com o usuário recém-criado)
node scripts/capturar-conferir.mjs             # aviso, página e "Conferi" (antes: usuario-teste.php criar; no Git Bash)
node scripts/capturar-letra-cursiva.mjs        # receita manuscrita, foto original e filtro (antes: o mesmo do capturar-receita; no Git Bash)
node scripts/capturar-administracao.mjs        # Administração (antes: usuario-teste.php criar e administracao-de-teste.php criar)
node scripts/capturar-indicar.mjs              # indicar alguém e a lista de indicações (antes: o mesmo do capturar-administracao)
node scripts/capturar-perguntas.mjs            # perguntas frequentes (antes: usuario-teste.php criar)
node scripts/capturar-imagem.mjs               # a imagem 9:16 da receita (antes: npm run build; não usa dados de teste)
node scripts/capturar-compartilhar-imagem.mjs  # o botão de compartilhar, com o Android simulado (antes: o mesmo do capturar-receita)
node scripts/conferir-sem-internet.mjs         # receitas guardadas, com a rede cortada (antes: o mesmo do capturar-receita)
node scripts/conferir-aviso-sem-internet.mjs   # faixa e recados, com a rede cortada (antes: o mesmo do capturar-receita)
node scripts/capturar-readme.mjs               # telas do README (antes: usuario-teste.php criar e receitas-de-teste.php criar readme)
scripts/ensaio-restauracao.sh                  # restaura a cópia mais nova da produção no Docker de testes, confere e apaga (15 s)
node scripts/gerar-icones.mjs                  # PNGs do ícone a partir de sistema/resources/icone/*.svg

# Dados de teste e conferências (só fora da produção), todos com scripts/dc.sh php ../scripts/<arquivo>
#   administracao-de-teste.php criar|apagar (torna o usuário de teste administrador)
#   usuario-teste.php criar|apagar          receitas-de-teste.php criar|apagar   convites-de-teste.php
#   previa-email.php [convite]              testar-smtp.php (não envia nada)
#   conferir-tabelas-receitas.php           conferir-imagens.php
```

- O `dc.sh` roda como o usuário `ipsim` (o mesmo do Apache). Não passe `$variáveis` direto pelo `wsl.exe` (ver `LICOES.md`): use um script `.php` em `scripts/`.
- **Antes de commitar, rode `scripts/testes.sh` sozinho e confira o código de saída** (0 = tudo passou). Não encadeie com `| grep ... &&`: o `grep` dá certo mesmo com teste falhando, e o commit sai quebrado.
- **Produção (no ar desde 2026-11-27):** publicar com `echo producao | powershell -File producao/publicar.ps1` (só depois do `git push`, porque ele puxa o `main` do GitHub). Logs e reinício em `producao/LEIA-ME.md`. O app só aceita o host do `APP_URL` (`trustHosts`): pelo próprio notebook, teste com `curl.exe -H "Host: vps-claude.tail263835.ts.net" http://localhost:8095/login`. O IP real vem do `X-Forwarded-For` do Funnel (`trustProxies` em `bootstrap/app.php`, teste `IpRealTest`).
- Endereço `/receitas` no Docker de testes: `Alias` em `C:\Projetos AI\Teste-de-apps-pre-producao\config\sites.conf` e `servidor.conf`.

## Peças do app

- PWA: `sistema/public/manifest.webmanifest` e `sw.js` feitos à mão (o `vite-plugin-pwa` gera o service worker em `public/build/`, que não controlaria o app todo); endereços relativos (`./`) para servir em `/receitas` e na raiz; registro em `sistema/resources/views/app.blade.php` com `asset()`. O `sw.js` intercepta o `POST` de `compartilhar` e as leituras do app (Fase 10). O endereço do manifest leva `?v=` com o hash do conteúdo (`app.blade.php`).
- Visual: cores em `sistema/resources/css/tema.css` (`--bb-*` e `--tipo-*`, claro e `.dark`), classes `bg-bb-*`, `text-bb-*`, `font-titulo` (Unbounded). O tema segue o celular até a pessoa tocar no botão do alto da lista (C-113, opção A de `docs/prototipos/botao-tema.png`): a escolha fica no aparelho (`bb-tema`), e voltar ao tema do celular a apaga. No toque, o app muda no meio da animação da bolinha (pedido do Sergio, 2026-12-28). A regra está no `composables/useAppearance.ts` e se repete no script do `<head>` (`app.blade.php`), que evita piscar. O desenho vem da biblioteca (BIB-012): `BotaoTema.vue`, `lib/bolinhaDoTema.ts` e `css/botao-tema-bolinha.css`. Página de conferência `/amostra` (só local).
- Menu da foto (C-124, opção A de `docs/prototipos/menu-bolinha.png`, adaptado do BIB-008): `MenuDaFoto.vue`, só na lista. O "voltar" do celular o fecha pelo `CloseWatcher` do Chrome. As telas que ele abre também se abrem por "Minha conta": a seta delas usa `voltarDaConta()` (`lib/voltarDaConta.ts`). Estado anterior: marca `antes-menu-bolinha` no Git.
- Tipos de receita: lista única em `App\Support\Tipos`, comparada com `resources/js/lib/tipos.ts` pelo `TiposTest`.
- Foto (perfil e receita): conferências e limites num lugar só, `App\Support\LeitorDeImagem` (tamanho, quadros, pontos somados e teto do ImageMagick). Não contornar.
- Receitas: `App\Acoes\SalvarReceita` e `SalvarFotoReceita` (`preparar` antes de gravar qualquer coisa); permissões em `ReceitaPolicy` e `LivroPolicy` (404 para quem não participa do livro, 403 para quem participa sem poder); nas rotas de editar e apagar a permissão vai na rota (`->can`), antes da validação.
- Partes da receita (C-122): no banco e na resposta da IA, cada ingrediente leva a sua ("[Creme] 3 gemas"); no formulário, é uma linha "Creme:" com os itens embaixo. Quem converte é o `App\Support\PartesDosIngredientes`; quem agrupa nas telas e na imagem é o `lib/partes.ts`, com a mesma regra. Mostrar ingredientes: `ListaDeIngredientes.vue`.
- Preparo incompleto (C-123): a IA marca `preparo_incompleto` quando o link só traz parte dos passos (só links, não fotos). No YouTube, isso faz o app buscar a fala; se continuar faltando, a tela avisa (`AvisoDePreparoIncompleto.vue`) até alguém salvar a receita no formulário.
- Lista: a consulta fica em `App\Consultas\ListaDeReceitas`; busca e filtros vão no endereço, e a seta da receita volta a ele por `lib/enderecoDaLista.ts`.
- "Voltar" do celular (C-115): o Inertia remonta a tela com o que ficou no histórico; o `lib/listaAoVoltar.ts` (ligado no `app.ts`) atualiza a lista no lugar, com todas as páginas do "Ver mais" (cabeçalho `X-Lista-Inteira`). Envio que pode terminar depois de a pessoa sair da tela leva `async: true`, como a estrela: sem isso, a resposta a traz de volta.
- Folha com campo de texto desce do alto (`side="top"`): embaixo, o teclado do Android cobre o campo. Folha sem campo fica embaixo.
- Seletor de livro: linha própria acima dos chips, com folha de baixo (opção A, `docs/prototipos/seletor-de-livro.png`); some para quem tem um livro só. Toda escolha de livro usa a `FolhaDeLivros.vue` e, no servidor, a regra `App\Support\LivroDaPessoa`; o destino da receita nova sem escolha é o `User::livroDeDestino()`.
- Livros: `LivroController`, telas em `pages/livros/` (opção C de `docs/prototipos/livros.png`: "+" no alto, renomear e apagar nos três pontos). Devolver receitas ao autor é só pela `App\Acoes\DevolverReceitas`; tirar alguém do livro, só pela `RemoverMembro`. Pessoas do livro: `MembroController`. O aviso "Ana pôs você no livro" sai uma vez só (`livro_membros.avisado_em`).
- Lixeira: `LixeiraController`; a limpeza é o `model:prune` diário (`Receita::prunable`, fotos saem no `pruning`), agendado em `routes/console.php`; "Apagar de vez" usa o mesmo `prune()`.
- Compartilhar (passo 50): o `sw.js` guarda o envio do Android no Cache do celular (até 1 hora), e `pages/importacao/Compartilhar.vue` o manda para `importacoes`; os nomes do Cache são os mesmos em `sw.js` e `lib/compartilhado.ts`. Vira um `PedidoDeImportacao` pela `App\Acoes\RegistrarPedido`. Link: achar, limpar e comparar só por `App\Support\LinkCompartilhado`. Fotos das páginas no disco `local` (privado).
- Abrir link de fora: só pelo `App\Leitura\BuscadorSeguro` (recusa a rede de casa e conecta no IP conferido), nunca `Http::get` nem `file_get_contents`. A falha é `FalhaDeLeitura`, com o motivo pronto para o rascunho. Conferir com `scripts/conferir-buscador.php <link>`.
- Sites: `App\Leitura\LeitorDeSite` junta os dados estruturados (`Recipe` do schema.org) e o texto da página, até 30 mil caracteres; recusa páginas com mais de 50 mil marcações (prendem a fila). Conferir com sites reais: `scripts/dc.sh php ../scripts/conferir-leitores.php <link>...`.
- Instagram: `App\Leitura\LeitorDoInstagram` pede a legenda ao contêiner `leitor` (`producao/leitor/`: Node + Chromium sem tela, rede sem internet: só sai pelo contêiner `porteiro`, para os sites da lista de `porteiro.mjs`). Testes: `npm test` em `producao/leitor`; posts reais: `scripts/conferir-leitor.sh <link>...` (sobe e remove um leitor próprio; não rodar junto com o `testes.sh`, porque o WSL não responde a tempo). Link repetido: `App\Consultas\LinkNoLivro`, com o endereço final do post.
- YouTube: `App\Leitura\LeitorDoYoutube` tira título e descrição da página; a fala (`comFala`, pelo `yt-dlp` do contêiner `leitor`) só é pedida quando a IA não acha na descrição a receita ou o preparo inteiro. Vídeo dublado: usar a legenda do áudio original (`escolherLegenda`). Se parar de ler, trocar a versão do `yt-dlp` (`producao/LEIA-ME.md`).
- Rascunho (passo 57): "Ler de novo" é `LerPedido::reenviar`, só quando `Receita::podeSerLidaDeNovo()`; a leitura preenche o mesmo rascunho e nunca troca o que a pessoa escreveu (`CriarReceitaDoPedido::semTrocar`). A cópia de uma receita não leva o `pedido_id`. A lista conta as leituras e avisa do repetido por `App\Consultas\Leituras`, com `usePoll` de 4 s só enquanto houver leitura.
- IA: só pela interface `App\Ia\ExtratorDeReceita` (`ExtratorClaude`, SDK oficial PHP, `config/ia.php`). A resposta é conferida de novo em `ReceitaExtraida`, e `dados()` já sai no formato do `SalvarReceita`. Toda falha é `FalhaDeLeitura` com o motivo. Mexeu nas instruções: `scripts/conferir-ia.php <texto>...` (gasta da API; os textos de exemplo são `pesquisa/saida/*.entrada.txt`) e comparar quantidade por quantidade.
- Uso da IA (passo 60): o `ExtratorClaude` grava cada chamada em `uso_ia` (custo em milionésimos de dólar, sempre inteiro); a pessoa vem do `LerPedido`, pelo `Context`. Preços por modelo em `config/ia.php`: modelo novo precisa do preço dele lá. O total do mês (de Brasília) é o `App\Consultas\ConsumoDeIa`.
- Limites da IA (passo 61): só o `App\Ia\Limites` decide se a leitura acontece (teto do mês antes da cota do dia; zero desliga). Os valores vêm de `Configuracao::atual()`, uma linha só, com os padrões no modelo. Avisos para captura: `leituras-de-teste.php limites`.
- Fila da importação: `App\Jobs\LerPedido` (enviar só por `LerPedido::enviar`), que grava pela `App\Acoes\CriarReceitaDoPedido`. Leitor de link novo entra em `App\Leitura\Leitores::para`. O `bombocado:retomar-importacoes` (a cada 10 min) relê o que ficou parado. O `retry_after` da fila (240) tem de ser maior que o `--timeout` (180). Do link à receita, de verdade: `scripts/ensaio-importacao.sh <link>...` (gasta da API). Nos testes, `Queue::fake()` em quem cria pedido; `Http::preventStrayRequests()` vale para todos.
- Foto de página (passo 55a): `LerPedido` prepara cada página com `App\Acoes\PrepararPagina` (em pé, até 2000 px, JPEG; troca a original no disco) e chama `ExtratorDeReceita::dasPaginas`, que devolve `App\Ia\LeituraDePaginas`. Um pedido de foto pode dar até 3 receitas, com `a_conferir` e `duvidas` (título deduzido e trechos), que a tela mostra no aviso (56b). Conferir de verdade: `scripts/dc.sh php ../scripts/conferir-ia.php <foto>[,<foto>]...` (gasta da API; fotos com nomes simples em `pesquisa/privado/teste`).
- Letra cursiva (C-125): marca `receitas.letra_cursiva`, posta pela leitura ou no formulário; não é um tipo. As fotos são da receita (`fotos_originais`, arquivos em `paginas/originais`), copiadas do envio quando ela deixa de ser rascunho; só a `App\Acoes\GuardarFotosOriginais` grava, e o `forceDelete` da `Receita` as tira do disco. Quem vê: `ReceitaPolicy::verOriginal`. Compartilhar a foto (C-126): botão na `PaginasDaReceita.vue`, que manda todas as fotos por `lib/fotosOriginais.ts`. O filtro é sempre o último dos chips. Leitura (C-128): o Haiku só reconhece que é manuscrita; quem lê é o Sonnet (`ExtratorDeReceita::daManuscrita`, `ia.modelo_da_manuscrita`), uma tentativa só, para caber nos 180 s da fila. A cota do mês (`cota_manuscritas`, padrão 10, por pessoa) é conferida só pelo `Limites::conferirManuscrita`, que conta no `uso_ia` as leituras respondidas por esse modelo: trocar o modelo no meio do mês zera a conta. Falha ou limite viram rascunho com a marca, por `LeituraDePaginas::manuscritaSemLer`. O número 10 também está escrito nas perguntas frequentes.
- Fotografar receita (passo 56a): o "+" (`BotaoNovaReceita.vue`) abre "Escrever" e "Fotografar receita"; a tela é `pages/importacao/Fotografar.vue` e envia para a mesma rota do Compartilhar, com `livro_id` (é ele que faz voltar para a lista). Toda foto de página passa por `lib/reduzirFoto.ts` (2000 px) antes do envio; HEIC que o navegador não abre vai original.
- Conferir a receita de foto (passo 56b): `ConferenciaController`, `AvisoDeConferencia.vue` e `PaginasDaReceita.vue`. As fotos das páginas ficam enquanto alguma receita do envio, mesmo na lixeira, for rascunho ou estiver por conferir; só o `PedidoDeImportacao::apagarPaginasSemUso()` decide, e quem muda isso o chama. Só a página já preparada (`pronta()`) sai para a tela.
- E-mail: conta Gmail do app (SMTP, porta 465); envio pela fila; modelos em `sistema/resources/views/vendor/` (estão no Git de propósito); assunto ganha " - teste do docker" fora da produção; `bombocado:email-teste <e-mail>`.
- Excluir a conta: só pela `App\Acoes\ExcluirConta`. Depois de apagar o usuário, usar `logoutCurrentDevice()`: o `logout()` comum grava um token no usuário que já não existe. Tabela nova com dado pessoal precisa entrar nela.
- Administrador: `bombocado:criar-admin {email} {nome}`; já existe na produção e no banco de testes. Administração (passo 62, opção 1 de `docs/prototipos/administracao.png`): `/admin` com resumo e menu; pessoas, limites e convites em telas próprias. O consumo vem só do `ConsumoDeIa`; `uso_ia.leitura` é um código sorteado que junta as chamadas da mesma leitura. Valor em dólar na tela: `lib/dolar.ts`; digitado: `App\Support\Dolar`. Saldo (passo 62a): `SaldoDeIa::atual()->estimado()`, o último valor informado menos o gasto depois dele. A falta de crédito é reconhecida em `ExtratorClaude::semCredito` (a API não documenta o erro do pré-pago: conferir se um dia acontecer).
- Avisos ao administrador (passo 63): só pela `App\Avisos\CaixaDeAvisos::gravar` (chave única por aviso; nunca lança erro). Quando avisar e os textos aprovados: `AvisosDeIa`, chamado pelo `bombocado:conferir-avisos` a cada 10 min. Quem envia é a tarefa `\Claude\Bom Bocado - Avisos` (`producao/enviar-avisos.sh`, testado por `scripts/conferir-enviar-avisos.sh`; roda da cópia em `C:\Receitas-producao\tarefas`: mudou, rode o `criar-tarefa-avisos.ps1`; os enviados saem 30 dias depois do envio). Tarefa do Windows nunca roda script de `codigo\`, que os contêineres podem alterar. Aviso novo: texto aprovado uma vez pelo Sergio. Teste de ponta a ponta: `scripts/avisos-de-teste.php`.
- Indicar alguém (passo 63a, `docs/prototipos/indicar.png`): `IndicacaoController` e, na Administração, `Admin\IndicacaoController`; a lista fica na tela de convites. A resposta a quem indica é sempre a mesma, e o limite de 5 por dia conta também os repetidos: o app não revela quem tem conta. Só o `EnviarConvite` marca a indicação como convidada. Texto digitado por alguém que vai para e-mail passa antes por `App\Support\UmaLinha`; nos e-mails do Laravel, o `Markdown::withSecuredEncoding()` (`AppServiceProvider`) impede que ele vire link ou imagem.
- Perguntas frequentes (passo 73a): os textos ficam em `sistema/resources/textos/perguntas-frequentes.md` (formato explicado no alto) e foram aprovados pelo Sergio: mudou o nome de um botão ou uma regra citada ali, atualize a resposta e mostre a ele.
- Imagem da receita (passo 64, opção 3 de `docs/prototipos/imagem-compartilhar.png`): desenhada no celular por `lib/imagemDaReceita.ts`; onde vai cada texto é só conta, em `lib/paginasDaImagem.ts` (testes em `tests/js`). Igual nos dois temas: as cores da rosquinha são as `CORES_DA_IMAGEM` de `lib/tipos.ts`; mudou o `tema.css`, o teste avisa. Quem entrega ao Android é o `lib/compartilharImagens.ts` (passo 65): ele só abre logo depois de um toque, então a demora pede outro toque, e sem suporte a imagem é baixada.
- Sem internet (passo 67): `lib/receitasGuardadas.ts` guarda e apaga; o `sw.js` entrega, com os mesmos nomes de cache, e monta a lista só com as guardadas. As telas servidas assim têm a prop `semConexao`. A cópia some na tela de login, ao trocar de pessoa e quando `GET receitas/guardadas` ou um 404 diz que ela não vê mais. A página base é `/sem-conexao`, buscada sem cookies: nunca pôr dado de pessoa nela. Prop nova da `Lista.vue` precisa entrar também na `listaDasGuardadas()` do `sw.js`.
- Aviso "Sem internet" (passo 68, opção B de `docs/prototipos/sem-internet.png`): `lib/semInternet.ts` decide se há conexão (servidor fora do ar conta como sem) e, ligado no `app.ts`, transforma em recado toda falha de rede do Inertia, em qualquer tela. Botão novo que precisa do servidor: `if (barrado()) return` no toque, ou envolver com `PrecisaDeInternet.vue` (não serve para elemento `fixed`: o toque cairia no que está atrás). Na volta, só recarrega a tela que veio do celular.
- Segurança (passo 73): na produção, os contêineres só montam `codigo\sistema`; nunca montar `codigo` inteiro, porque o Windows executa o `.git` e o `publicar.ps1` dali. Cabeçalhos em `producao/apache-bombocado.conf`. Rota nova que grava arquivo ou gasta da API precisa de limite (`throttle`), como a `enviar-receita`.
- Backup (passo 70): `App\Operacao\Backup`, pelo `bombocado:backup` (diário no agendador e antes de cada publicação); só roda com `BACKUP_PASTA` (vem do `compose.yaml`). Pasta nova com arquivo que não pode se perder precisa entrar nele. A cópia mais nova vai ao OneDrive às 3h30, sem os segredos, pelo backup do notebook (`C:\Automacao\backup\backup-diario.ps1`, original no projeto `Assistente-Notebook`). Sem cópia nova há 26 horas, o `App\Avisos\AvisoDeBackup` avisa, uma vez por dia (passo 71). No Docker de testes, só como root: o `mariadb-dump` é bloqueado para o `ipsim`.

## Para a Fase 7 (resultado da Fase 0)

- Foto de página impressa: vai direto para o Haiku, até 4 por chamada, cerca de US$ 0,0011 a 0,0015 por receita (`pesquisa/relatorio-foto.md`, script `pesquisa/extrair-foto.mjs`). HEIC ainda sem teste.
- O formulário de receita já tem "Salvar rascunho" e "Salvar como receita"; o segundo tira do rascunho e apaga o `motivo_rascunho`.
- Instagram só se lê com navegador sem tela; Short do YouTube só com `yt-dlp` (`pesquisa/relatorio-leitura.md`).
- Haiku 5.5 (`claude-haiku-5-5`) com saída estruturada extraiu 9/9 receitas, cerca de US$ 0,0009 cada (`pesquisa/relatorio-ia.md`); no app, usar o SDK oficial PHP.
- Chave da API no `.env` da raiz e no de produção (nome `bom-bocado`): **vence em 01/07/2027** (aviso 30 dias antes previsto no C-63).

## Decisões em vigor

- **As receitas da produção são definitivas desde 2026-12-28** (decisão do Sergio): nunca apagar nem usar para teste. Testes, só no Docker de testes.
- Repositório `SergioOCarv/Receitas`, **público** a pedido do Sergio: segredos só em `.env`, em `C:\Receitas-producao\segredos` e em `segredos-banco`. Commits com o e-mail anônimo do GitHub (`git config user.email` deste repositório; decisão de 2026-12-26). Licença **PolyForm Noncommercial 1.0.0** desde 2026-12-29 (decisão do Sergio; antes, MIT, P42): uso comercial só com a permissão dele. O modelo do Laravel continua MIT (`LICENCAS-DE-TERCEIROS.md`). Código de terceiros que entrar no repositório precisa ir para esse arquivo.
- Design aprovado (P1 a P36): só o Sergio cria contas; livro pessoal + livros compartilhados (membros adicionam; só o autor edita e apaga; o dono do livro "tira do livro" e a receita volta ao livro pessoal do autor).
- Visual "Cor por tipo" (opção C), nome **Bom Bocado**, ícone de rosquinha com fundo azul (B), botão de compartilhar laranja com o símbolo de três círculos.
- Senhas do banco de produção geradas pelo Claude (P43): a do app (usuário `receitas`, que só alcança o próprio banco) em `segredos\.env`; a do root em `segredos-banco\compose.env`, que nenhum contêiner do app enxerga. Quem cria o usuário é o `producao/usuario-do-banco.sh`, a cada publicação (C-120).
- Login sempre lembra, sem caixinha (P44); o usuário edita o próprio nome (P45); lista de convites com "Reenviar" e "Cancelar" (P46).
- Mudar ou redefinir a senha desconecta os outros aparelhos.
- Apagar receita: tela de confirmação e lixeira "Apagadas recentemente" por 30 dias (P47). Porções e tempo em texto livre, até 40 caracteres (P48).
- O plano detalha a parte técnica de cada fase num passo próprio, logo antes de começar.
- "Xícara" e "colher" viram ícones coloridos só na lista de ingredientes (`lib/medidas.ts` e `IconeMedida.vue`); o texto salvo não muda.
- Foto da receita: botões "Tirar foto" (`capture`, abre a câmera) e "Galeria" (`EscolhaDeFoto.vue`); apagar a foto se chama sempre "Remover foto". Porções e tempo têm ícones nas cores do app (`IconeRendimento.vue`, opção 1 de `docs/prototipos/porcoes-tempo.png`).
- Receita sem foto (opção A, `docs/prototipos/sem-foto.png`): rosquinha branca sobre a cor do tipo principal; sem tipo, o azul do ícone (`CapaSemFoto.vue`, usada na lista e na tela da receita).

## Problemas conhecidos

- A suíte roda em SQLite, e a produção, em MariaDB, que é mais rígido (ex.: `coalesce` de `uuid` com número dá erro 4078). Consulta com `selectRaw` ou função do banco: conferir também no MariaDB de testes, pela captura da tela ou por um script, antes de commitar.
- Inertia 2.0.3: `reset` numa visita a transforma em recarga parcial, e as props de aviso (`status`) não vêm. A lista (`Inertia::merge`) só é emendada em recarga parcial, então um `router.post` comum já a traz inteira.
- Pasta nova em `sistema/tests/Feature/` precisa entrar numa das partes do `scripts/testes.sh`; sem isso ele sai com 1 mesmo com tudo passando.
- As cores `--bb-*` são hexadecimais: `bg-bb-fundo/85` (opacidade do Tailwind) não gera nada. Usar `bg-[color-mix(in_srgb,var(--bb-fundo)_85%,transparent)]`.
- Inertia: depois de um envio com sucesso, o `reset()` do `useForm` volta ao que foi enviado, não ao valor inicial. Para limpar o campo, atribuir o valor vazio (`FolhaAdicionarPessoa.vue`).
- Sem `npm run build`, as telas dão erro 500 (falta o manifest do Vite).
- O `sistema/phpunit.xml` fixa `APP_URL=http://localhost` e `ASSET_URL` vazio: com o `/receitas` do `.env`, todas as rotas dos testes dão 404.
- `ASSET_URL=/receitas` no `sistema/.env` de testes: sem isso as fontes não carregam. Na produção fica vazio, e o `npm run build` tem de rodar com o `.env` de produção.
- Do asus-soc, o Docker de testes só abre encaminhando a porta 8085 (aba Portas do VS Code ou `ssh -N -L 8085:localhost:8085 notebook`).
- App instalado pela metade no celular: "Limpar e redefinir" o site no Chrome e instalar de novo.

## Convenções

- Textos, comentários e commits em português do Brasil (regras do `CLAUDE.md` global).
- Imagens para o Sergio conferir: salvar no projeto e passar como link Markdown clicável.
- **README.md é público e escrito para quem encontra o projeto no GitHub** (pedido do Sergio, 2026-11-27). Atualizar sempre que o projeto avançar: ao concluir cada fase (tabela "Roteiro" e a nota de "Situação"), quando surgirem telas reais (trocar protótipos por capturas), quando houver como rodar o projeto e quando mudar tecnologia ou arquitetura. Usar a skill `escrita-humana`. Nunca pôr dados pessoais nem segredos.

## Onde paramos

- Data: 2026-12-29
- Item: nenhum em andamento (o último foi o C-121, telas reais no README)
- Situação: C-55a, C-121 e C-125 a C-128 fechados; o app publicado está em dia com o código.
- Próximo passo: o Sergio convidar as primeiras pessoas (C-74) e ver a borda do botão de compartilhar no celular (C-129, publicado). No próximo reinício do notebook, conferir o C-107.
- Bloqueio: do Sergio: C-74 (convites).
- Prazos: chave da API vence em 01/07/2027 (`docs/VENCIMENTOS.md`).
