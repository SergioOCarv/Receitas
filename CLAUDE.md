# Bom Bocado (projeto Receitas)

Andamento: docs/CHECKLIST.md
Design (aprovado): docs/superpowers/specs/2026-11-27-livro-de-receitas-design.md
Plano: docs/superpowers/plans/2026-11-27-bom-bocado.md

## Objetivo e contexto

Projeto pessoal do Sergio. App Android (PWA) **"Bom Bocado"**: livro de receitas com login (contas criadas só por convite do Sergio), livros pessoais e compartilhados, busca por nome e ingrediente e filtro por tipo. As receitas entram pelo **Compartilhar do Android** (Instagram, YouTube, sites), sem perguntas: o servidor lê o link e a API do Claude (Haiku) monta a receita. Também compartilha a receita como imagem 9:16. Aberto pela internet via Tailscale Funnel.

O Sergio faz o projeto **passo a passo, nas horas vagas**: cada passo do plano é um pedido "faça o passo N". Passos 🙋 são dele.

## Tecnologias e versões

**Laravel 12.74** (starter kit `laravel/vue-starter-kit`: Vue 3 + Inertia + TypeScript + Tailwind; telas de login em `sistema/resources/js/pages/auth/`), PHP 8.5, MariaDB 11.4, Vite + `vite-plugin-pwa`, Node 26 (no Windows, para o `npm`), Playwright (capturas de tela). Produção: Docker no WSL do notebook VPS-Claude, porta 8095, publicado pelo Tailscale Funnel em **https://vps-claude.tail263835.ts.net/** (Funnel liberado na conta do Tailscale em 2026-11-27; ligar: `tailscale funnel --bg <porta>`; desligar: `tailscale funnel --https=443 off`; ver: `tailscale funnel status`).

## Estrutura de pastas

```
CLAUDE.md        este arquivo
.gitignore
docs/
  CHECKLIST.md   andamento (um item por passo)
  superpowers/specs/   design aprovado
  superpowers/plans/   plano passo a passo
  prototipos/    protótipos visuais (HTML + PNG); aprovados: telas-bom-bocado e icones-bom-bocado (B)
  capturas/      capturas para o Sergio conferir (fora do Git)
pesquisa/        testes descartáveis da Fase 0  [a partir do passo 1]
sistema/         app Laravel (endereço de testes: http://localhost:8085/receitas)
producao/        Dockerfile, compose.yaml, publicar.ps1 (ASCII puro), env.producao.exemplo, LEIA-ME.md
scripts/         dc.sh (comando no contêiner de testes), criar-banco.php, capturar.mjs (capturas de celular), usuario-teste.php, gerar-icones.mjs
package.json     ferramentas da raiz (playwright-core para as capturas); o app tem o próprio em sistema/
```

## Comandos

Antes de tudo, ligar o Docker de testes: `powershell -File C:\Automacao\docker-ligar.ps1` (desligar no fim: `docker-desligar.ps1`).

```bash
scripts/dc.sh php artisan test                 # todos os testes (SQLite em memória)
scripts/dc.sh php artisan test --filter NomeDoTeste
scripts/dc.sh php artisan migrate              # migrações no banco receitas (MariaDB de testes)
scripts/dc.sh php ../scripts/criar-banco.php   # cria o banco receitas, se não existir
cd sistema && npm install && npm run build     # front-end, no Windows (Node 26)

# Capturas de tela de celular (360x760, Edge já instalado; npm install na raiz uma vez)
node scripts/capturar.mjs --url http://localhost:8085/receitas/login --saida docs/capturas/x.png
node scripts/capturar.mjs --url ... --saida ... --dupla              # claro e escuro lado a lado
node scripts/capturar.mjs --url ... --saida ... --inteira            # página inteira
node scripts/capturar.mjs --url http://localhost:8085/receitas/dashboard --login teste@bombocado.local:senha-de-teste-123 --saida ...
scripts/dc.sh php ../scripts/usuario-teste.php criar|apagar          # usuário de teste das capturas (só fora da produção)
node scripts/gerar-icones.mjs                                        # PNGs do ícone a partir de sistema/resources/icone/*.svg
```

- O `dc.sh` roda como o usuário `ipsim` (o mesmo do Apache). Não passe `$variáveis` direto pelo `wsl.exe` (ver `LICOES.md`): use um script `.php` em `scripts/`.
- Sem `npm run build`, as telas dão erro 500 (falta o manifest do Vite).
- **Testes com `APP_URL` próprio:** o `sistema/phpunit.xml` fixa `APP_URL=http://localhost` e `ASSET_URL` vazio. Com o `/receitas` do `.env`, as requisições dos testes viram `/receitas/login` e todas as rotas dão 404 (aconteceu em 2026-11-27: 22 testes falharam).
- **Antes de commitar, rode `scripts/dc.sh php artisan test` sozinho e confira o código de saída** (0 = tudo passou). Não encadeie com `| grep ... &&`: o `grep` dá certo mesmo com teste falhando, e o commit sai quebrado (aconteceu no passo 10).
- **`ASSET_URL=/receitas` no `sistema/.env` de testes** (o app fica num subcaminho): sem isso, o Vite compila o CSS apontando as fontes para `/build/...` e elas não carregam (o título sai em fonte comum). Na produção (raiz do endereço) `ASSET_URL` fica vazio, e o `npm run build` tem de rodar com o `.env` de produção.
- PWA (passo 11): `sistema/public/manifest.webmanifest` e `sistema/public/sw.js` feitos à mão (o `vite-plugin-pwa` gera o service worker em `public/build/`, que não controlaria o app todo); endereços relativos (`./`) para servir em `/receitas` e na raiz; registro do service worker e ícones em `sistema/resources/views/app.blade.php` com `asset()`. Ícones em `sistema/public/icones/`, `apple-touch-icon.png`, `favicon.svg` e `favicon-32.png`. O `sw.js` ainda não guarda nada (cache na Fase 10).
- Visual: cores em `sistema/resources/css/tema.css` (`--bb-*` e `--tipo-*`, claro e `.dark`), classes Tailwind `bg-bb-*`, `text-bb-*`, `font-titulo` (Unbounded); lista de tipos em `sistema/resources/js/lib/tipos.ts`. Página de conferência `/amostra` (só no ambiente local).
- **Produção (no ar desde 2026-11-27):** publicar uma versão nova com `echo producao | powershell -File producao/publicar.ps1` (o script pede para digitar `producao`; só depois do `git push`, porque ele puxa o `main` do GitHub). Logs e reinício em `producao/LEIA-ME.md`. O app só aceita o host do `APP_URL` (`trustHosts`): pelo próprio notebook, teste com `curl.exe -H "Host: vps-claude.tail263835.ts.net" http://localhost:8095/login`. O IP real vem do `X-Forwarded-For` do Funnel (`trustProxies` em `bootstrap/app.php`, teste `IpRealTest`).
- Endereço `/receitas` no Docker de testes: `Alias` em `C:\Projetos AI\Teste-de-apps-pre-producao\config\sites.conf` e `servidor.conf` (backups `.bak-2026-11-27`).

## Decisões e motivos

- 2026-11-27: projeto criado em `C:\Projetos AI\Pessoal\Receitas`; repositório `SergioOCarv/Receitas`, **público** a pedido do Sergio (por isso, segredos só em `.env` e em `C:\Receitas-producao\segredos`).
- 2026-11-27: entrevista (P1 a P36) e design aprovados: PWA; Compartilhar do Android; Claude Haiku; notebook + Tailscale Funnel (sem domínio próprio); Laravel + MariaDB + Vue; só o Sergio cria contas; livro pessoal + livros compartilhados (membros adicionam; só o autor edita e apaga; o dono do livro "tira do livro" e a receita volta ao livro pessoal do autor); e-mail de senha por uma conta Gmail do app.
- 2026-11-27: visual "Cor por tipo" (opção C), nome **Bom Bocado**, ícone de rosquinha com fundo azul (B), botão de compartilhar laranja com o símbolo de três círculos.
- 2026-11-27: senha do banco de produção gerada pelo Claude e gravada só em `C:\Receitas-producao\segredos\` (P43); o Sergio não precisa digitá-la.
- 2026-11-27: licença **MIT** (P42), arquivo `LICENSE` na raiz, em nome de Sergio Carvalho (SergioOCarv).
- 2026-11-27: o plano detalha a parte técnica das Fases 0 a 2; as outras fases ganham o detalhe num passo próprio, logo antes de começar, porque dependem do teste do Instagram (Fase 0).

## Convenções

- Textos, comentários e commits em português do Brasil (regras do `CLAUDE.md` global).
- Imagens para o Sergio conferir: salvar no projeto e passar como link Markdown clicável.
- **README.md é público e escrito para quem encontra o projeto no GitHub** (pedido do Sergio, 2026-11-27). Atualizar com carinho sempre que o projeto avançar: ao concluir cada fase (tabela "Roteiro" e a nota de "Situação"), quando surgirem telas reais (trocar protótipos por capturas), quando houver como rodar o projeto (seção "Rodando o projeto") e quando mudar tecnologia ou arquitetura. Usar a skill `escrita-humana`. Nunca pôr dados pessoais nem segredos.

## Pendências e próximos passos

Ver `docs/CHECKLIST.md`. Próximo: passo 32 (criar receita com foto).

## Onde paramos

**Retomada (2026-12-11):**

- **Feito:** passos 1 a 27, **Fase 3 concluída** (122 testes passando). O Sergio testou na produção pelo celular: e-mail do "esqueci a senha" chegou, entrou, pôs a foto e mudou a senha. Conta de administrador na produção: `computador@ipsim.com.br`. Espaço acima do logo das telas de conta reduzido (`pt-[5vh]` no `LayoutConta.vue`): o botão "Criar minha conta" cabe em 360x760 (capturas `docs/capturas/22-convite-espaco.png` e `18-login-espaco.png`). README atualizado para o fim da Fase 3.
- Passo 28 feito: "Detalhe técnico – Fase 4" no plano (passos 29 a 37, com o 34a novo: lixeira). Decisões: P47 = 1 (lixeira "Apagadas recentemente" por 30 dias, com tela de confirmação antes de apagar) e P48 = 2 (porções e tempo em texto livre, até 40 caracteres), registradas também no design (5.9).
- Passo 29 feito (142 testes): migração `criar_tabelas_das_receitas` (`livro_membros`, `tipos` já preenchida, `receitas` com lixeira em `apagada_em`, `ingredientes`, `passos`, `receita_tipo` com `ordem`, `favoritos`), modelos `Receita`/`Ingrediente`/`Passo`/`Tipo`, `Livro::temMembro()`, `User::livrosQueParticipa()`, `App\Support\Tipos` (lista única; o `TiposTest` compara com o `tipos.ts`) e `App\Support\TextoDeBusca`. Conferência no MariaDB: `scripts/dc.sh php ../scripts/conferir-tabelas-receitas.php`. Ainda não publicado.
- Passo 30 feito (163 testes): `app/Policies/ReceitaPolicy.php` e `LivroPolicy.php` (descobertas sozinhas pelo Laravel; 404 para quem não participa, 403 para quem participa sem poder), tabela legível em `docs/permissoes.md`.
- Passo 31 feito (170 testes): lista em `GET receitas` (`ReceitaController@index`, 40 por página, "Ver mais" junta a página seguinte com `Inertia::merge`), `/` e `dashboard` redirecionam para ela (`redirectUsersTo` em `bootstrap/app.php`), componentes em `resources/js/components/receitas/`. Dados para capturas: `scripts/dc.sh php ../scripts/receitas-de-teste.php criar|apagar` (depois de `usuario-teste.php criar`). Sem foto, a linha mostra provisoriamente a cor clara do tipo principal (definitivo no passo 33).
- **Falta, em ordem:** passos 32 a 37 (`docs/CHECKLIST.md`), um por pedido do Sergio.
- **Primeiro, na próxima sessão:** ler o detalhe do passo pedido em "Detalhe técnico – Fase 4" do plano. A foto das receitas (passo 32) reaproveita as proteções da foto do perfil numa peça comum (`app/Support/LeitorDeImagem.php`). No passo 33, mostrar antes as opções de "receita sem foto" em imagem.
- **Em aberto:** nada.

Histórico:

- 2026-11-27: entrevista, design, visual e plano aprovados; repositório público; passos 1 a 7 feitos (Fase 0 concluída) (links em `pesquisa/links.md`, originais em `pesquisa/privado/`, fora do Git; resultado em `pesquisa/relatorio-leitura.md`: as 9 receitas legíveis; Instagram só com navegador sem tela, Short do YouTube só com `yt-dlp`). Funnel liberado e testado de fora (página de teste aberta pelo 4G e por um celular sem Tailscale; hoje desligado). Chave da API da Anthropic no `.env` da raiz (nome `bom-bocado`, escopo "Espaço de trabalho padrão", **vence em 01/07/2027**: trocar antes; aviso 30 dias antes previsto no passo 63), validada (lista de modelos = 200; Haiku disponível: `claude-haiku-5-5`). Passo 7 feito (`pesquisa/relatorio-ia.md`): 9/9 receitas extraídas pelo Haiku 5.5 com saída estruturada, média US$ 0,0009 (≈ R$ 0,005) por receita; no app, usar o SDK oficial PHP. **Fase 0 concluída.** Passo 8 feito: Laravel 12.74 em `sistema/`, sem cadastro aberto (27 testes passando), banco `receitas` no MariaDB de testes, `localhost:8085/receitas` respondendo. Passo 9 feito: `scripts/capturar.mjs` (celular 360x760, `--dupla` claro/escuro, `--login`). Passo 10 feito: tema visual (cores, fontes Unbounded/DM Sans servidas pelo app, claro e escuro), página `/amostra`. Passo 11 feito: ícone B em PNG (normal e maskable), manifest, service worker mínimo; Edge confirma o app instalável. **Fase 1 concluída.** Passo 12 feito: `producao/` (imagem validada: PHP 8.5.13 com as extensões; compose válido; build do front-end testado no contêiner Node). Passo 13 feito: `C:\Receitas-producao\` criado (`segredos`, `fotos`, `backup`); `segredos\.env` a partir do modelo, com a chave da API copiada do `.env` da raiz; senha do banco gerada pelo Claude (P43, 32 letras e números, nunca exibida) em `BANCO_SENHA_ROOT` (`compose.env`) e `DB_PASSWORD` (`.env`), conferidas iguais. Vazios de propósito: `APP_KEY` (gerada pelo `-Primeira`), `ASSET_URL` (raiz) e `MAIL_*` (passo 19). Passo 14 feito: produção no ar (`publicar.ps1 -Primeira`, versão 488da50), Funnel ligado (`tailscale funnel --bg 8095`, `https://vps-claude.tail263835.ts.net/login` = 200, links e cookie em https). Corrigido nesse passo: IP real (`trustProxies` só com `X-Forwarded-For`/`-Proto`, `trustHosts`; a sessão grava o IP de quem acessa, antes era sempre 172.20.0.1) e o PHP deixou de anunciar a versão (`expose_php = Off`, `php.ini-production`). Sem tarefa nova no Agendador: a `Docker-WSL (Claude)` já religa no logon. **A conferir:** o Funnel e os contêineres voltarem sozinhos na próxima vez que o notebook reiniciar (`tailscale funnel status`, `docker compose -p receitas-producao ps`). 2026-11-28: passo 15 feito (app instalado no Samsung do Sergio, abre em tela cheia; instalação pela metade na 1ª vez, resolvida com "Limpar e redefinir" o site no Chrome; detalhes no plano). O `/` agora leva ao painel/login (página Welcome removida), publicado (210aedc). IP real conferido pelo 4G. **Fase 2 concluída** (README atualizado). Ainda não existe usuário na produção (o administrador chega na Fase 3). 2026-11-28: passo 16 feito: Fase 3 detalhada no plano (seção "Detalhe técnico – Fase 3", passos 17 a 27), com P44 = 1 (sem caixinha "lembrar de mim", sempre lembra), P45 = 1 (o usuário edita o próprio nome) e P46 = 1 (lista de convites com "Reenviar" e "Cancelar"), registradas também no design. Limite de tentativas de senha (`LimiteDeSenha`) e retirada da troca de e-mail e do botão de excluir conta do kit estão no passo 18. Passo 17 feito (2026-11-28): `e_admin`, `bloqueado_em`, `foto` e `livro_padrao_id` em `users`; tabela `livros` (dono com `restrictOnDelete`: apagar usuário exige apagar os livros antes); ação `CriarConta` (cria o livro pessoal); comando `bombocado:criar-admin {email} {nome}`; middleware `RecusarBloqueado` e bloqueio no login (a mensagem de bloqueio aparece no campo de e-mail ou como aviso na tela de login, que o passo 18 estiliza). 55 testes passando, migrações conferidas no MariaDB. Ainda não publicado na produção. 2026-11-29: passo 18 feito: tela de login do Bom Bocado (`layouts/LayoutConta.vue`, `components/LogoBomBocado.vue`, captura em `docs/capturas/18-login.png`), traduções em `sistema/lang/pt_BR/` (o `config/app.php` já cai em `pt_BR` sem `.env`), login sempre lembra (P44), `app/Support/LimiteDeSenha.php` usado na confirmação de senha; saíram do kit a troca de e-mail, o excluir conta, a verificação de e-mail e a tela de aparência (o tema segue sempre o celular). 59 testes passando. Passos 17 e 18 ainda não publicados na produção (publicação da fase no passo 27). 2026-11-29: passo 19 feito: conta Gmail do app criada pelo Sergio, campos `MAIL_*` preenchidos no `sistema/.env` (SMTP do Gmail, porta 465, senha de app de 16 letras); login conferido com `scripts/dc.sh php ../scripts/testar-smtp.php` = ok (não envia nada). Uma primeira senha de app vazou na conversa (erro do dotenv por causa dos espaços) e foi descartada; ver `LICOES.md`. Falta só copiar os `MAIL_*` para `C:\Receitas-producao\segredos\.env` no passo 27. 2026-11-29: passo 20 feito: e-mails em português com botão laranja (modelos em `sistema/resources/views/vendor/`, que agora entram no Git: o `vendor/` do `.gitignore` os escondia), assunto com " - teste do docker" fora da produção (`app/Listeners/MarcarEmailDeTeste.php`), comando `bombocado:email-teste <e-mail>`, prévia sem enviar com `scripts/dc.sh php ../scripts/previa-email.php` (grava `docs/capturas/email-teste.html`). Envio real para computador@ipsim.com.br chegou na caixa de entrada (não no spam). 63 testes passando. 2026-11-29: passo 21 feito: tabela `convites`, `app/Models/Convite.php`, ação `EnviarConvite` (se o envio falhar, nada é gravado; um convite vencido do mesmo e-mail é cancelado quando se envia um novo), middleware `admin`, `routes/admin.php`, tela `pages/admin/Convites.vue` (ainda sem link no app: o item "Administração" vem no passo 24; endereço `/admin/convites`). A rota `convite.mostrar` responde 404 até o passo 22. Dados de captura: `scripts/convites-de-teste.php`; prévia: `previa-email.php convite`. 78 testes passando. 2026-11-29: passo 22 feito: `AceitarConviteController` (rotas `convite/{token}` GET e POST em `routes/auth.php`, só visitante, `throttle:10,1`), tela `pages/auth/AceitarConvite.vue`; link que não vale mostra a mesma mensagem, sem o motivo. Fluxo conferido no navegador com `scripts/capturar-convite.mjs` (preparar com `convites-de-teste.php link`). 87 testes passando. 2026-11-29: passo 23, código feito (95 testes passando): telas em português, `RedefinirSenhaNotification` pela fila e cifrada (no Docker de testes é preciso `scripts/dc.sh php artisan queue:work --stop-when-empty`), limites `pedir-link` e `nova-senha` (6/min por IP) no `AppServiceProvider`. O Sergio recebeu o e-mail, trocou a senha pelo link e entrou (conta de administrador no banco de testes: computador@ipsim.com.br). Do asus-soc, o Docker de testes só abre encaminhando a porta 8085 (aba Portas do VS Code ou `ssh -N -L 8085:localhost:8085 notebook`). 2026-11-29: passo 24 feito: barra do topo com a bolinha (`AppLayout.vue`, `BolinhaUsuario.vue`), tela `/conta` (`ContaController`, `routes/conta.php`, nome editável, "Administração" só para o admin, "Sair"); saíram as telas de configurações, o menu lateral e os componentes do kit; o navegador recebe só id, nome, e-mail e `e_admin` do usuário. "Trocar foto" e "Mudar senha" aparecem nos passos 25 e 26 (até lá, senha só pelo "esqueci a senha"). Sergio decidiu: o passo 26 desconecta os outros aparelhos também depois de redefinir a senha (registrado no plano). 97 testes passando. 2026-11-29: passo 25 feito: foto do perfil (`SalvarFotoPerfil`: 400x400 JPEG sem metadados; JPEG, PNG, WebP e HEIC até 15 MB; rotas `conta/foto`), com `intervention/image` 3 sobre **Imagick** (o GD não lê HEIC). Imagick acrescentado ao Docker de testes (`Teste-de-apps-pre-producao/Dockerfile`, backup `.bak-2026-11-29`; a KingHost também tem) e ao `producao/Dockerfile` (com envio de até 20 MB e memória de 256 MB; vale na publicação do passo 27). No Docker de testes foi criado o `storage:link`. Conferência: `scripts/conferir-imagens.php`. Revisão de segurança automática do passo 25 corrigida: limite de 20 quadros e de pontos somados, e teto de memória e disco do ImageMagick (repetir essas proteções na foto das receitas, passo 32). 115 testes passando. **Próximo: passo 26** (mudar a senha, desconectando os outros aparelhos também na redefinição). No Bash do Claude Code, `sed` e heredoc comem as barras invertidas dos namespaces PHP: usar Edit/Write. Pelo Git Bash, comandos para o Docker só com `MSYS_NO_PATHCONV=1` (ver `producao/LEIA-ME.md`). Para retomar: ler `docs/CHECKLIST.md` e o detalhe do passo no plano.
