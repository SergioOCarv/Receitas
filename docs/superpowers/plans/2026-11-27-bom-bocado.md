# Bom Bocado – Plano de implementação

> **Para agentes:** SUB-SKILL OBRIGATÓRIA: use superpowers:executing-plans (execução no próprio chat, um passo por pedido do Sergio). Os passos usam caixas de seleção (`- [ ]`) para acompanhar o andamento.

**Objetivo:** PWA Android "Bom Bocado": livro de receitas com login, livros compartilhados, busca e filtros, receitas adicionadas pelo Compartilhar do Android (Instagram, YouTube, sites) e lidas pela IA, e compartilhamento da receita como imagem.

**Arquitetura:** Laravel + Inertia + Vue 3 (Vite, PWA pelo `vite-plugin-pwa`) + MariaDB, num Docker de produção no notebook VPS-Claude (no modelo do `ERP-IPSim/producao`), publicado na internet pelo Tailscale Funnel. A leitura dos links roda na fila do Laravel e usa a API do Claude (Haiku). Desenvolvimento e testes no Docker `Teste-de-apps-pre-producao`.

**Tecnologias:** PHP 8.5, Laravel (versão estável atual, com o *starter kit* Vue), Inertia, Vue 3, TypeScript, Tailwind, MariaDB 11.4, PHPUnit, Playwright (só para capturas de tela), Node 26 (no Windows, para o `npm`), SDK PHP da Anthropic (ou HTTP direto, decidido no passo 7).

**Design:** `docs/superpowers/specs/2026-11-27-livro-de-receitas-design.md` (aprovado em 2026-11-27). Protótipos em `docs/prototipos/`. Quem executa um passo lê o design junto.

---

## Como usar este plano (para o Sergio)

- Cada **passo** é um pedido: abra a conversa no projeto e diga **"faça o passo N"**. Eu faço, testo, commito e digo **o que você confere** (quase sempre um link de imagem ou um teste no celular).
- Os passos marcados com 🙋 **são seus** (criar contas, clicar em painéis, testar no celular). Eu deixo tudo pronto e digo exatamente o que fazer.
- O tempo indicado é o **seu** tempo, não o meu.
- Os passos que **detalham uma fase** (ex.: "Passo 15: detalhar a Fase 3") só acrescentam a parte técnica a este arquivo. Você só lê o resumo e aprova.
- Dá para parar entre dois passos quaisquer. O andamento fica marcado aqui e em `docs/CHECKLIST.md`.

## Restrições gerais (valem para todos os passos)

- Textos, comentários, nomes e commits em português do Brasil (`CLAUDE.md` global).
- **Repositório público:** nenhum segredo no Git. Segredos só no `.env` (desenvolvimento) e em `C:\Receitas-producao\segredos\` (produção). O `.env.example` vai para o Git sem valores.
- Testes no Docker `Teste-de-apps-pre-producao` (skill `teste-de-apps-pre-producao`): o projeto aparece em `/projetos/Pessoal/Receitas`, com endereço `http://localhost:8085/receitas`. Ligar o Docker antes: `powershell -File C:\Automacao\docker-ligar.ps1`.
- Todo e-mail enviado em teste termina o assunto com ` - teste do docker`.
- Visual conforme a seção 9 do design: cores, fontes Unbounded + DM Sans, temas claro e escuro, layout da receita com foto nos 25% de cima e texto a partir dos 15%.
- Lista fixa de tipos: seção 5.6 do design.
- Consultar o `LICOES.md` global antes de investigar erros. Pegadinhas já conhecidas: `$` no `tinker --execute` pelo WSL; `|` no `--filter` do PHPUnit; `MSYS_NO_PATHCONV=1` no Git Bash; `queue:restart` depois de mudar código da fila.
- Toda imagem para o Sergio conferir é salva em `docs/capturas/` e passada como link Markdown clicável. Essa pasta fica fora do Git, porque as capturas são de conferência.

## Pontos de atenção (o que mais pode dar errado na mão do usuário)

1. **Texto do Compartilhar com sujeira em volta do link** (ex.: "Olha essa receita 😋 https://www.instagram.com/reel/abc/?igsh=xyz"): o app precisa achar o link, limpar os parâmetros de rastreio e nunca falhar por causa do texto. Teste no Passo 50.
2. **O mesmo link compartilhado duas vezes seguidas** (toque duplo): uma receita só. Teste no Passo 50 (duplicidade) e no Passo 56 (job).
3. **Busca sem acento e sem maiúsculas** ("acucar" acha "Açúcar"): teste no Passo 39.
4. **Foto da câmera grande ou em formato HEIC**: aceitar JPEG, PNG, WebP e HEIC até 15 MB e reduzir para 1600 px. Teste no Passo 32.
5. **Receita muito longa na imagem de compartilhamento** (30 ingredientes): a fonte diminui até o mínimo e depois a receita vira duas imagens. Teste no Passo 64.
6. **Exclusão de conta de quem é dono de um livro compartilhado com membros:** o livro passa para o membro mais antigo, e nenhuma receita de outra pessoa se perde. Teste no Passo 48a.

---

## Roteiro completo

### Fase 0 – Testar os riscos antes de construir

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 1 | 🙋 + Claude | Você cola na conversa 3 links de receita do Instagram, 3 do YouTube e 3 de sites, que você usaria de verdade. Eu crio a pasta `pesquisa/` | Só colar os links | 5 min |
| 2 | Claude | Testo o que dá para ler de cada link sem IA (legenda, descrição, transcrição, dados da página, foto) e escrevo o relatório `pesquisa/relatorio-leitura.md` | Ler o resumo: o que funciona e o que não funciona em cada origem | 10 min |
| 3 | 🙋 | Ativar o Funnel no painel do Tailscale (eu passo os cliques exatos) | O painel mostra o Funnel liberado | 10 min |
| 4 | Claude | Publico uma página "Olá, Bom Bocado" temporária pelo Funnel | Abrir o link no celular **pelo 4G** (Wi-Fi desligado) | 5 min |
| 5 | Claude | Crio o `.env` e o `.env.example` com os campos vazios e comentados | Nada | 0 |
| 6 | 🙋 | Criar a conta na API da Anthropic (console.anthropic.com), pôr um crédito (US$ 5 bastam para testar), gerar a chave e colar no `.env` | O campo `ANTHROPIC_API_KEY` preenchido (eu só confiro o nome do campo, nunca o valor) | 15 min |
| 7 | Claude | Mando os textos do Passo 2 para o Claude Haiku e comparo as receitas extraídas, a tradução e o custo por receita | Ler 2 ou 3 receitas extraídas e o custo médio | 10 min |

### Fase 1 – Esqueleto do app

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 8 | Claude | Laravel novo em `sistema/` (starter kit Vue, sem cadastro aberto), banco `receitas` no Docker de testes, endereço `localhost:8085/receitas` | Captura da tela de login padrão | 5 min |
| 9 | Claude | Ferramenta de capturas de tela do celular (Playwright, 360×760) | A mesma captura, agora no tamanho de celular | 5 min |
| 10 | Claude | Cores, fontes e temas claro e escuro do design aplicados ao app (página de amostra) | Captura clara e escura da página de amostra | 5 min |
| 11 | Claude | Ícone "Bom Bocado" (B) em PNG nos tamanhos do Android e o PWA básico (manifest e service worker mínimo) | Captura do ícone nos tamanhos e do manifest validado | 5 min |

### Fase 2 – Publicação inicial (o app no seu celular cedo)

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 12 | Claude | `producao/` com Dockerfile, `compose.yaml` (web, fila, agendador, banco, porta 8095) e `publicar.ps1`, no modelo do ERP | Nada (revisão técnica minha) | 0 |
| 13 | 🙋 | Preencher a senha do banco de produção em `C:\Receitas-producao\segredos\compose.env` e conferir o `.env` de produção que eu deixo com os campos vazios | Campos preenchidos | 10 min |
| 14 | Claude | Primeira publicação; Funnel apontando para a porta 8095; a página temporária do Passo 4 sai do ar | Abrir o endereço no celular pelo 4G | 5 min |
| 15 | 🙋 | No Chrome do celular: menu → "Instalar app" | Ícone do Bom Bocado na tela inicial; o app abre em tela cheia | 5 min |

### Fase 3 – Contas e acesso

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 16 | Claude | Detalhar a Fase 3 neste plano. **Incluir obrigatoriamente** (revisão de segurança de 2026-11-27 sobre o código do starter kit): (a) limite de tentativas (`throttle`) na confirmação de senha, na troca de senha e na exclusão de conta; (b) **tirar a troca de e-mail** das configurações do kit (o design não prevê; se um dia voltar, exigir a senha atual e confirmar o novo e-mail por link, avisando o endereço antigo). Cada item com teste | Ler o resumo | 5 min |
| 17 | Claude | Usuários com administrador, bloqueio, foto e livro padrão; livro pessoal criado junto com a conta; comando para criar o administrador | Nada | 0 |
| 18 | Claude | Tela de login no visual do app, sempre lembrando (sem caixinha, P44), com limite de tentativas; limpeza do kit (troca de e-mail, excluir conta, verificação de e-mail, aparência) | Captura clara e escura | 5 min |
| 19 | 🙋 | Criar a conta Gmail do app, ligar a verificação em duas etapas, gerar a "senha de app" e colar no `.env` (campos que eu deixo prontos) | Campos preenchidos | 15 min |
| 20 | Claude | Envio de e-mail funcionando (e-mail de teste) | Receber o e-mail de teste | 5 min |
| 21 | Claude | Convites: tela do administrador "Convidar pessoa" e e-mail com o link (7 dias, uso único); lista dos convites pendentes e vencidos com "Reenviar" e "Cancelar" (P46) | Captura da tela e do e-mail | 5 min |
| 22 | Claude | Aceitar o convite: a pessoa cria a senha, e o livro pessoal nasce junto | Captura do fluxo | 5 min |
| 23 | Claude | Esqueci a senha, por e-mail | Receber o e-mail e trocar a senha (no Docker de testes) | 10 min |
| 24 | Claude | Bolinha do usuário (inicial sobre cor) e tela de opções do usuário (editar o nome, P45, e "Sair") | Captura | 5 min |
| 25 | Claude | Trocar a foto: a bolinha passa a mostrar a foto | Captura | 5 min |
| 26 | Claude | Mudar a senha nas preferências | Captura | 5 min |
| 27 | 🙋 + Claude | Publico e crio a sua conta de administrador | No celular: entrar, pôr foto, trocar a senha | 10 min |

### Fase 4 – Receitas feitas à mão

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 28 | Claude | Detalhar a Fase 4 | Ler o resumo | 5 min |
| 29 | Claude | Tabelas de livros, membros, receitas, ingredientes, passos, tipos (com a lista fixa), favoritos | Nada | 0 |
| 30 | Claude | Regras de permissão (seção 5.2 do design), com um teste para cada regra | Ler a tabela de permissões testadas | 5 min |
| 31 | Claude | Lista de receitas simples (a mais recente primeiro) e a lista vazia, com o convite "Adicione sua primeira receita" e o botão "+" | Captura | 5 min |
| 32 | Claude | Formulário de criar receita à mão, com foto (câmera ou galeria, HEIC, até 15 MB, reduzida a 1600 px) | Captura | 5 min |
| 33 | Claude | Tela da receita no layout aprovado (foto nos 25%, texto nos 15%, etiquetas coloridas, passos numerados); antes, opções em imagem para a receita sem foto | Escolher a opção "sem foto"; captura clara e escura | 10 min |
| 34 | Claude | Editar e apagar (só quem criou), com tela de confirmação antes de apagar (P47) | Captura | 5 min |
| 34a | Claude | Lixeira "Apagadas recentemente": restaurar por 30 dias, depois some sozinha (P47) | Captura | 5 min |
| 35 | Claude | Favoritar (estrela) | Captura | 5 min |
| 36 | Claude | Tela sempre ligada enquanto a receita está aberta | Nada (conferido no celular no 37) | 0 |
| 37 | 🙋 + Claude | Publico | No celular: criar 3 receitas, com foto tirada na hora; apagar e restaurar uma | 15 min |

### Fase 5 – Lista, busca e filtros

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 38 | Claude | Detalhar a Fase 5 | Ler o resumo | 5 min |
| 39 | Claude | Busca por nome e ingrediente, sem acento e sem maiúsculas | Captura com uma busca | 5 min |
| 40 | Claude | Filtros: chips dos tipos com as cores, favoritas e rascunhos | Captura | 5 min |
| 41 | Claude | Seletor de livro (todos, pessoal ou cada compartilhado) | Captura | 5 min |
| 42 | 🙋 + Claude | Publico | No celular: buscar por ingrediente e filtrar por tipo | 10 min |

### Fase 6 – Livros compartilhados

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 43 | Claude | Detalhar a Fase 6 | Ler o resumo | 5 min |
| 44 | Claude | Criar, renomear e apagar livro compartilhado (ao apagar, as receitas voltam para o livro pessoal de quem as criou) | Captura | 5 min |
| 45 | Claude | Adicionar e remover membros pelo e-mail (só quem já tem conta) | Captura | 5 min |
| 46 | Claude | Dono do livro "tira do livro" uma receita (ela volta para o livro pessoal do autor) | Captura | 5 min |
| 47 | Claude | Mover receita entre livros (só o autor), escolher o livro padrão nas preferências e o livro da receita nova (P54) | Captura | 5 min |
| 47a | Claude | Copiar uma receita para um livro meu (P55): cópia independente, com quem copiou como autor | Captura | 5 min |
| 48 | 🙋 + Claude | Publico; você convida alguém da família | No celular: criar o livro da família, adicionar a pessoa e conferir as permissões com ela | 15 min |
| 48a | Claude | **Excluir a própria conta** (design 5.14): senha + confirmação; livro pessoal apagado; receitas nos livros dos outros ficam como "autor removido" (o dono do livro passa a editar); livros dos quais ela é dona passam para o membro mais antigo ou são apagados; o único administrador não se exclui. Um teste para cada regra | Captura da tela de exclusão e a lista das regras testadas | 5 min |

### Fase 7 – Adicionar pelo Compartilhar (o coração do app)

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 49 | Claude | Detalhar a Fase 7, com a técnica que funcionou na Fase 0 | Ler o resumo | 5 min |
| 50 | Claude | App no menu Compartilhar do Android: recebe o texto ou a foto, acha e limpa o link, evita duplicidade e mostra "Recebida! Adicionando ao livro X" | Captura | 5 min |
| 50a | 🙋 + Claude | Publico o Compartilhar; os envios ficam guardados até a leitura entrar no ar | No celular: compartilhar um post, um vídeo, um site e uma foto e ver "Recebida!" | 5 min |
| 51 | Claude | Leitura segura da página (só `http`/`https`, nunca endereços da rede de casa, tempo e tamanho máximos) | Nada | 0 |
| 52 | Claude | Leitor de sites (dados de receita da página + texto) | Exemplo de um dos sites do Passo 1 | 5 min |
| 53 | Claude | Leitor do YouTube (título, descrição e transcrição) | Exemplo de um dos vídeos do Passo 1 | 5 min |
| 54 | Claude | Leitor do Instagram (a técnica do Passo 2) | Exemplo de um dos posts do Passo 1 | 5 min |
| 55 | Claude | Chamada ao Claude Haiku com resposta em formato fixo, tipos da lista e tradução | Uma receita extraída | 5 min |
| 55a | 🙋 + Claude | Leitura de foto de página impressa (revista, livro, folheto) | Pôr na pasta 3 fotos: letra cursiva, foto ruim e uma direto da câmera; ler uma receita extraída | 10 min |
| 56 | Claude | Tudo junto na fila: cria a receita (com a foto baixada) ou o rascunho com o motivo | Nada | 0 |
| 56a | Claude | "Fotografar receita" no "+", com até 4 fotos (P56, P57) | Escolher o layout; captura | 10 min |
| 56b | Claude | Aviso "Lida de uma foto: confira as quantidades", ver a página e "Conferi" (P58) | Escolher o layout; captura | 10 min |
| 57 | Claude | Aviso de rascunhos (selo na lista e contador) e "Completar rascunho" | Captura | 5 min |
| 58 | 🙋 + Claude | Publico | No celular: compartilhar 5 receitas reais (Instagram, YouTube e sites), fotografar 2 de revista ou livro e ver como ficaram | 15 min |

### Fase 8 – Limites de uso da IA

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 59 | Claude | Detalhar a Fase 8 | Ler o resumo | 5 min |
| 60 | Claude | Registro de cada chamada à IA (tokens e custo estimado) | Nada | 0 |
| 61 | Claude | Cota diária por usuário (30) e teto mensal: estourou, a receita vira rascunho com o motivo | Captura do rascunho com o motivo | 5 min |
| 62 | Claude | Tela de administração: usuários (bloquear e desbloquear), limites e consumo do mês | Captura | 5 min |
| 62a | Claude | **Saldo estimado da API** (design 5.5), só para o administrador: campo para informar à mão o saldo real; o app desconta o custo das chamadas feitas depois disso (usa o registro do passo 60); tocar no saldo abre a página oficial de cobrança no navegador; aviso pela caixa de avisos (passo 63) quando o saldo estimado ficar abaixo de US$ 1; sem crédito na conta, a receita vira rascunho com o motivo | Informar o saldo real, ver a estimativa e tocar nela para abrir a página oficial | 5 min |
| 63 | Claude | "Caixa de avisos": o app grava o aviso numa pasta, e uma tarefa do notebook envia pela `agentes@` (skill `emails`). Primeiro uso: teto em 80% e 100%; também aviso 30 dias antes de a chave da API vencer (vence em 01/07/2027) | Receber um aviso de teste | 10 min |
| 63a | Claude | **Indicar alguém** (design 5.15): formulário nas opções do usuário; aviso ao administrador pela caixa de avisos; indicações pendentes na Administração com "Convidar" ou "Recusar"; limite de 5 por dia; sem repetir quem já tem conta ou convite | Captura do formulário e da lista na Administração; receber o aviso | 10 min |

### Fase 9 – Compartilhar como imagem

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 64 | Claude | Detalhar a Fase 9 e gerar a imagem 9:16 no layout aprovado (receita longa: a fonte diminui e, se preciso, vira duas imagens) | Captura de uma receita curta e de uma longa | 10 min |
| 65 | Claude | Botão compartilhar abre o compartilhamento do Android com a imagem (se o celular não aceitar, baixa a imagem) | Nada | 0 |
| 66 | 🙋 + Claude | Publico | No celular: compartilhar uma receita no WhatsApp | 5 min |

### Fase 10 – Sem internet

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 67 | Claude | Detalhar a Fase 10 e guardar no celular as receitas abertas e as fotos delas | Nada | 0 |
| 68 | Claude | Aviso "sem conexão" ao tentar adicionar, editar ou buscar | Captura | 5 min |
| 69 | 🙋 + Claude | Publico | No celular, em modo avião: abrir receitas já vistas | 5 min |

### Fase 11 – Backup, segurança e lançamento

| Passo | Quem | O que acontece | O que você confere | Seu tempo |
|---|---|---|---|---|
| 70 | Claude | Detalhar a Fase 11 e montar o backup diário (banco + fotos, 30 dias, em `C:\Receitas-producao\backup`) | Ver a primeira cópia criada | 5 min |
| 71 | Claude | Aviso de falha do backup pela caixa de avisos (Passo 63) | Receber um aviso de teste | 5 min |
| 72 | Claude | Ensaio de restauração do backup no Docker de testes | Ler o resultado (contagens batendo) | 5 min |
| 73 | Claude | Revisão de segurança (`/security-review`), conferência de que nenhum segredo está no Git e README público do repositório | Ler o resumo | 10 min |
| 73a | Claude | **FAQ** (design 5.13): item nas opções do usuário; 16 perguntas; tocar abre a resposta abaixo, tocar em outra troca, tocar fora fecha tudo; respostas num arquivo de texto do app. Antes de publicar, mostro o texto de todas as respostas para você aprovar (skill `escrita-humana`) | Ler e aprovar as respostas; captura da tela com uma pergunta aberta | 15 min |
| 74 | 🙋 | Convidar as primeiras pessoas | 🎉 | 10 min |

---

## Detalhe técnico – Fase 0

### Passo 1: links de exemplo

**Arquivos:**
- Criar: `pesquisa/links.md` (os 9 links do Sergio, agrupados por origem)
- Modificar: `.gitignore` (acrescentar `docs/capturas/` e `pesquisa/saida/`)

- [ ] Pedir os 9 links ao Sergio e gravá-los em `pesquisa/links.md`.
- [ ] Commit: `Pesquisa: links de exemplo para o teste de leitura`.

### Passo 2: teste de leitura sem IA

**Arquivos:**
- Criar: `pesquisa/ler-links.mjs` (Node 26, descartável, sem dependências além do `fetch` nativo; `yt-dlp` só se for preciso para a transcrição do YouTube, sempre em pasta própria)
- Criar: `pesquisa/saida/<origem>-<n>.json` (fora do Git)
- Criar: `pesquisa/relatorio-leitura.md`

**O que medir em cada link:** código HTTP; presença de `og:title`, `og:description` e `og:image`; JSON-LD `@type: Recipe`; texto da legenda ou descrição (primeiros 500 caracteres); para o YouTube, se há transcrição; se a foto baixa.
**Técnicas a testar no Instagram, em ordem:** (a) HTML público com o User-Agent de um navegador comum, lendo `og:description`; (b) a mesma URL com `/embed/captioned/`; (c) oEmbed (exige token da Meta: só anotar como alternativa). O User-Agent é genérico, sem nenhum dado do Sergio.

- [ ] Rodar `node pesquisa/ler-links.mjs pesquisa/links.md`. Resultado esperado: um JSON por link em `pesquisa/saida/`.
- [ ] Escrever `pesquisa/relatorio-leitura.md`: uma tabela (link × o que veio) e a **técnica recomendada por origem**, mais o que vira rascunho.
- [ ] Commit: `Pesquisa: teste de leitura de Instagram, YouTube e sites`.

### Passo 3: 🙋 liberar o Funnel

- [ ] Rodar `tailscale funnel status` no notebook. Se o Funnel não estiver liberado, o comando `tailscale funnel 8099` mostra um link do painel: passar o link ao Sergio, que clica em "Enable" (HTTPS + Funnel).
- [ ] Conferir: `tailscale funnel status` sem erro de permissão.

### Passo 4: página de teste pelo Funnel

**Arquivos:** criar `pesquisa/ola/index.html` (página "Olá, Bom Bocado").

- [ ] Servir a pasta em `127.0.0.1:8099` (servidor estático do Node, em segundo plano) e rodar `tailscale funnel --bg 8099`.
- [ ] Passar ao Sergio o endereço `https://<máquina>.<tailnet>.ts.net/`, para ele abrir no celular pelo 4G.
- [ ] Depois da confirmação: `tailscale funnel --https=443 off` e parar o servidor. Anotar o endereço no `CLAUDE.md`.

### Passo 5: `.env` vazio

**Arquivos:** criar `.env` e `.env.example` na raiz (o Laravel do Passo 8 ganha o próprio `.env` em `sistema/`; este é o da pesquisa).

Campos, cada um com um comentário curto acima dizendo onde achar o valor:
```
ANTHROPIC_API_KEY=
```
- [ ] Conferir que o `.env` está no `.gitignore` (`git check-ignore .env` mostra `.env`).
- [ ] Commit só do `.env.example`.

### Passo 6: 🙋 chave da API

- [ ] O Sergio cria a conta, põe o crédito, gera a chave e cola em `ANTHROPIC_API_KEY=`.
- [ ] Conferir só que o nome existe e não está vazio, sem mostrar o valor: `grep -c '^ANTHROPIC_API_KEY=.\+' .env` deve dar `1`.

### Passo 7: teste da IA

**Arquivos:**
- Criar: `pesquisa/extrair-ia.mjs` (lê `pesquisa/saida/*.json`, chama a API Messages com o modelo Haiku mais recente e uma ferramenta `registrar_receita` cujo esquema é o da seção 5.4 do design; grava `pesquisa/saida/<arquivo>.receita.json`)
- Criar: `pesquisa/relatorio-ia.md`

Antes, carregar a skill `claude-api`, para confirmar o ID do modelo, o preço e o formato de saída estruturada.

**Esquema da ferramenta (fonte única; o Passo 55 reusa):**
```json
{ "eh_receita": "boolean", "titulo": "string", "descricao": "string", "porcoes": "integer|null",
  "tempo_minutos": "integer|null",
  "ingredientes": [{ "texto": "string", "nome_busca": "string" }],
  "passos": ["string"], "tipos": ["um ou mais da lista 5.6"], "idioma_original": "string (ISO 639-1)" }
```
- [ ] Rodar com os 9 textos. Esperado: as receitas de verdade com `eh_receita: true`, tudo em português e só tipos da lista.
- [ ] `pesquisa/relatorio-ia.md`: acertos, erros e custo médio por receita, em reais.
- [ ] Commit: `Pesquisa: extração de receitas com o Claude Haiku`.
- [ ] Decidir e anotar no relatório: SDK PHP oficial da Anthropic ou HTTP direto pelo `Http::` do Laravel.

---

## Detalhe técnico – Fase 1

### Passo 8: Laravel no Docker de testes

**Arquivos:**
- Criar: `sistema/` (projeto Laravel, *starter kit* Vue com Inertia e TypeScript)
- Criar: `scripts/dc.sh` (cópia adaptada do `ERP-IPSim/scripts/dc.sh`, com `-w "/projetos/Pessoal/Receitas/sistema"`)
- Modificar: `C:\Projetos AI\Teste-de-apps-pre-producao\config\sites.conf` (+ `Alias /receitas "/projetos/Pessoal/Receitas/sistema/public"`) e `config\servidor.conf` (a linha correspondente, conforme a pegadinha da skill)

- [ ] Criar o projeto com o `composer` **do contêiner** (o `scripts/dc.sh` ainda não serve, porque a pasta `sistema/` não existe); usar `docker exec -w /projetos/Pessoal/Receitas Teste-de-apps-pre-producao composer create-project laravel/laravel sistema` e depois instalar o *starter kit* Vue, conforme a documentação da versão instalada.
- [ ] **Desligar o cadastro aberto:** remover as rotas e telas de registro (`register`). Teste `test_cadastro_aberto_nao_existe`: `GET /register` → 404.
- [ ] `.env` de `sistema/`: `APP_NAME="Bom Bocado"`, `APP_LOCALE=pt_BR`, `APP_URL=http://localhost:8085/receitas`, `DB_HOST=banco`, `DB_DATABASE=receitas` e `DB_PASSWORD=` (vazio; pedir ao Sergio, ou ler do `.env` do ambiente de testes sem mostrar). `.env.example` igual, sem valores.
- [ ] Criar o banco `receitas` no MariaDB de testes e rodar `scripts/dc.sh php artisan migrate`.
- [ ] `npm install` e `npm run build` em `sistema/` (no Windows). Atenção ao subcaminho `/receitas`: conferir se os *assets* do Vite carregam (ajustar `ASSET_URL` ou o `base` do Vite se for preciso).
- [ ] `scripts/dc.sh php artisan test`: todos passam.
- [ ] Reiniciar o contêiner `web` e conferir `curl -s -o /dev/null -w '%{http_code}' http://localhost:8085/receitas/login` → `200`.
- [ ] Atualizar o `CLAUDE.md` do projeto (tecnologias, estrutura, comandos). Commit: `Cria o Laravel do Bom Bocado (sem cadastro aberto)`.

### Passo 9: capturas de tela de celular

**Arquivos:**
- Criar: `scripts/capturar.mjs` (Playwright usando o Edge instalado, `channel: 'msedge'`, sem baixar navegador; viewport 360×760, `deviceScaleFactor: 2`, `isMobile: true`; parâmetros: `--url`, `--saida`, `--tema claro|escuro` via `colorScheme`, `--login email:senha` opcional)
- Modificar: `sistema/package.json` (`playwright` como devDependency) ou `package.json` na raiz (decisão minha: na raiz, para não misturar com o app)

- [ ] `node scripts/capturar.mjs --url http://localhost:8085/receitas/login --saida docs/capturas/login.png` gera o PNG.
- [ ] Mostrar o link ao Sergio. Commit: `Ferramenta de capturas de tela do celular`.

### Passo 10: tema visual

**Arquivos:**
- Criar: `sistema/resources/css/tema.css` (variáveis da seção 9 do design: cores-base claro e escuro, cores dos tipos, `@media (prefers-color-scheme: dark)`)
- Modificar: `sistema/resources/css/app.css` (importar o tema; fontes Unbounded 700 e DM Sans 400/500/700 **servidas pelo próprio app**, sem Google Fonts, para funcionar sem internet)
- Criar: `sistema/resources/js/pages/Amostra.vue` e a rota `/amostra` (só em `APP_ENV=local`)

- [ ] Teste `test_amostra_so_existe_em_local`: com `APP_ENV=production`, `GET /amostra` → 404.
- [ ] Capturas `amostra-claro.png` e `amostra-escuro.png`: chips de tipos, uma linha de lista e os botões. Comparar com `docs/prototipos/telas-bom-bocado.png`.
- [ ] Commit: `Tema visual do Bom Bocado (claro e escuro)`.

### Passo 11: ícone e PWA básico

> **Feito de outro jeito (2026-11-27):** sem o `vite-plugin-pwa`, porque ele gera o service worker em `public/build/` e ali ele não controlaria o app todo. Manifest e `sw.js` escritos à mão em `sistema/public/`, com endereços relativos. Ícones: `sistema/public/icones/` (192, 512 e maskable 512), `apple-touch-icon.png`, `favicon.svg`, `favicon-32.png`. A fonte externa do kit (`fonts.bunny.net`) saiu.

**Arquivos:**
- Criar: `sistema/resources/icone/bom-bocado.svg` (o "Ícone B" de `docs/prototipos/icones-bom-bocado.html`: fundo `#4FB3FF`, massa `#F7C98B`, cobertura `#6B3E26`, confeitos branco, rosa e amarelo)
- Criar: `scripts/gerar-icones.mjs` (gera `public/icones/icone-192.png`, `icone-512.png`, `icone-maskable-512.png` (com margem de segurança) e `apple-touch-icon.png`, a partir do SVG, usando o Playwright do Passo 9)
- Modificar: `sistema/vite.config.ts` (`vite-plugin-pwa`: `name: "Bom Bocado"`, `short_name: "Bom Bocado"`, `display: "standalone"`, `theme_color: "#FFFFFF"`, `background_color: "#FFFFFF"`, os ícones e `start_url` relativo; o `share_target` só entra no Passo 50)

- [ ] `npm run build` gera `manifest.webmanifest` e `sw.js` em `public/build` (ou onde o plugin estiver configurado).
- [ ] Conferir o manifest com o Playwright: `navigator.serviceWorker.ready` resolve e o manifest tem os ícones 192 e 512.
- [ ] Captura com os ícones gerados lado a lado. Commit: `Ícone e PWA básico do Bom Bocado`.

---

## Detalhe técnico – Fase 2

### Passo 12: arquivos de produção

> **Feito em 2026-11-27**, com dois ajustes: (a) o front-end compila num contêiner `node:24-bookworm-slim` descartável, **depois** do `composer install` (o JavaScript importa o Ziggy de `vendor/`), em vez de no Windows; (b) `app/Support/EnderecoSeguro.php` força `https` nos links na produção (o Funnel entrega em HTTP). A `APP_KEY` é gerada pelo `-Primeira` e gravada direto em `segredos\.env`.

**Arquivos (modelo: `C:\Projetos AI\Empresas\IPSim\ERP-IPSim\producao\`):**
- Criar: `producao/Dockerfile` (`php:8.5-apache`, extensões `pdo_mysql intl zip gd exif bcmath opcache` + `mariadb-client`; `APACHE_DOCUMENT_ROOT=/app/sistema/public`)
- Criar: `producao/compose.yaml` (projeto `receitas-producao`; serviços `web` (`127.0.0.1:8095:80`), `fila` (`queue:work --tries=1 --timeout=120`), `agendador` (`schedule:work`) e `banco` (`mariadb:11.4`, volume `dados-banco`, healthcheck); volumes `/mnt/c/Receitas-producao/codigo:/app`, `/mnt/c/Receitas-producao/segredos:/segredos:ro`, `/mnt/c/Receitas-producao/backup:/backup` e `/mnt/c/Receitas-producao/fotos:/app/sistema/storage/app/public`)
- Criar: `producao/env.producao.exemplo` (o `.env` de produção sem valores: `APP_ENV=production`, `APP_DEBUG=false`, `ASSET_URL=` **vazio** (o app fica na raiz; o `/receitas` é só do Docker de testes), `APP_URL=https://<endereço do Funnel>`, banco, e-mail e `ANTHROPIC_API_KEY`)
- Criar: `producao/publicar.ps1` (como o do ERP: pede para digitar `producao`, recusa se `codigo\` tiver mudança local, `git pull`, sobe os contêineres, `composer install --no-dev`, `npm` **no Windows** (`npm ci && npm run build` em `codigo\sistema`), `migrate --force`, caches, `storage:link`, `queue:restart`, permissões de `storage`; aceita `-WhatIf` e `-Primeira`)
- Criar: `producao/LEIA-ME.md`

- [ ] Conferir que a porta 8095 está livre no WSL: `wsl -d Ubuntu-24.04 -- ss -ltn | grep 8095` não mostra nada.
- [ ] `publicar.ps1 -WhatIf` lista os passos sem executar nada.
- [ ] Commit: `Arquivos de produção do Bom Bocado (Docker no notebook)`.

### Passo 13: 🙋 segredos de produção

- [ ] Criar `C:\Receitas-producao\segredos\`, `backup\` e `fotos\`; copiar `env.producao.exemplo` para `segredos\.env` e criar `segredos\compose.env` com `BANCO_SENHA_ROOT=` vazio.
- [ ] O Sergio preenche `BANCO_SENHA_ROOT`, `DB_PASSWORD` (a mesma) e `ANTHROPIC_API_KEY`. `APP_KEY` é gerada pelo `-Primeira`.
- [ ] Conferir só os nomes das chaves preenchidas, sem os valores.

### Passo 14: primeira publicação + Funnel

- [x] `publicar.ps1 -Primeira`: clona `https://github.com/SergioOCarv/Receitas.git` em `C:\Receitas-producao\codigo`, gera a `APP_KEY`, cria o banco e migra.
- [x] `curl -s -o /dev/null -w '%{http_code}' http://localhost:8095/login` → `200`.
- [x] `tailscale funnel --bg 8095`. Conferir `https://<endereço>/login` → `200` (de fora: pedir ao Sergio, pelo 4G).
- [x] Conferir pelo Funnel se os links da página saem em `https://` (`EnderecoSeguro`, passo 12) e se o app recebe o **IP real** de quem acessa (cabeçalho `X-Forwarded-For` do Tailscale). Se o IP chegar sempre o mesmo (o do Docker), configurar os proxies confiáveis (`trustProxies`) no `bootstrap/app.php`, porque o limite de tentativas de login usa o IP e, sem isso, um erro de senha de uma pessoa bloquearia todo mundo.
- [x] Tarefa no Agendador para religar a produção no login do Windows (no modelo de `instalar-tarefas.ps1 -Somente DockerLogon` do ERP) e conferir que o Funnel continua após reiniciar (o `--bg` é persistente; confirmar).
- [x] Atualizar o `CLAUDE.md` (endereço, comandos de produção). Commit.

Feito em 2026-11-27. Tarefa nova não foi preciso: a `\Claude\Docker-WSL (Claude)` já tem gatilho de logon e sobe o Docker pelo systemd, e os contêineres têm `restart: unless-stopped`. O `--bg` do Funnel fica gravado no Tailscale; conferir na próxima vez que o notebook reiniciar. IP real: `trustProxies` (só `X-Forwarded-For` e `-Proto`) e `trustHosts` em `bootstrap/app.php`; a sessão passou a gravar o IP de quem acessa, e não mais o 172.20.0.1 do Docker.

### Passo 15: 🙋 instalar no celular

- [x] O Sergio abre o endereço no Chrome do Android → menu ⋮ → "Instalar app".
- [x] Esperado: o ícone azul da rosquinha na tela inicial com o nome "Bom Bocado"; ao abrir, tela cheia sem a barra do Chrome, na tela de login.

Feito em 2026-11-28 (Samsung, Android). Na primeira tentativa, o app ficou instalado pela metade: o Chrome dizia "já está instalado", mas não havia ícone nem app na gaveta. Resolveu com "Limpar e redefinir" nas configurações do site e instalar de novo (o "Bloquear layout da tela inicial" do Samsung pode impedir o ícone). "Criar atalho" faz só um atalho do Chrome, que abre com a barra de endereço: não usar. O app abria na página de boas-vindas do Laravel: o `/` passou a levar ao painel (e, sem login, à tela de login), teste `EnderecoInicialTest`. IP real conferido: a sessão do celular gravou o IPv6 da operadora.


---

## Detalhe técnico – Fase 3

Detalhado no passo 16 (2026-11-28). Decisões do Sergio nesse passo: **P44 = 1** (sem a caixinha "lembrar de mim": o app sempre lembra); **P45 = 1** (a pessoa pode editar o próprio nome nas opções do usuário); **P46 = 1** (a Administração lista os convites pendentes e vencidos, com "Reenviar" e "Cancelar"). Decisões minhas, aceitas no mesmo passo: o botão de excluir conta do kit sai já (a exclusão certa é o passo 48a); a conta do administrador nasce sem senha conhecida, e o Sergio define a senha pelo "esqueci a senha"; a tabela `livros` (sem membros) entra no passo 17, porque o livro pessoal nasce com a conta.

**Regras que valem para toda a fase:**
- Tudo em português do Brasil na tela e nos e-mails. Arquivos de tradução próprios em `sistema/lang/pt_BR/` (`auth.php`, `passwords.php`, `validation.php` só com as regras usadas, e `pt_BR.json` para as frases soltas). `APP_LOCALE=pt_BR` já está no `.env`.
- Visual da seção 9 do design (Unbounded nos títulos, DM Sans no texto, cores `bb`, claro e escuro). As telas de conta usam um layout próprio, `layouts/LayoutConta.vue`: logo da rosquinha, título em Unbounded e o conteúdo numa coluna de até 400 px.
- **Limite de tentativas de senha** (`app/Support/LimiteDeSenha.php`): `conferir(string $chave, string $campo): void` lança `ValidationException` no campo quando há 5 erros no último minuto ("Muitas tentativas. Tente de novo em N segundos."); `errou(string $chave): void`; `acertou(string $chave): void`. A chave leva o id do usuário (ex.: `confirmar-senha|7`). Usado na confirmação de senha (18), na troca de senha (26) e na exclusão de conta (48a, obrigatório).
- Toda ação confere a permissão no servidor. Rotas do administrador atrás do middleware `admin` (403 para quem não é).
- Antes de commitar: `scripts/dc.sh php artisan test` sozinho, código de saída 0.

### Passo 17: usuários, administrador e livro pessoal

**Arquivos:**
- Criar: migração `adicionar_campos_de_conta_aos_usuarios` (`e_admin` bool padrão falso, `bloqueado_em` timestamp nulo, `foto` string nula, `livro_padrao_id` nulo, chave estrangeira para `livros` com `nullOnDelete`).
- Criar: migração `criar_tabela_livros` (`id`, `nome`, `dono_id` → `users`, `e_pessoal` bool, `timestamps`). Os membros entram na Fase 6.
- Criar: `app/Models/Livro.php` (`dono()`), e em `User`: `livros()`, `livroPessoal()`, `livroPadrao()`, `estaBloqueado(): bool`. `e_admin` e `bloqueado_em` fora do `$fillable`.
- Criar: `app/Acoes/CriarConta.php` → `executar(string $nome, string $email, ?string $senha): User`. Numa transação: cria o usuário (senha nula vira uma senha aleatória de 64 caracteres, que ninguém conhece), cria o livro pessoal "Meu livro" e o põe como livro padrão.
- Criar: comando `bombocado:criar-admin {email} {nome}`: usa o `CriarConta` sem senha, marca `e_admin`, recusa e-mail que já existe e termina com "Conta criada. Defina a senha pelo 'Esqueci a senha' na tela de login."
- Criar: middleware `app/Http/Middleware/RecusarBloqueado.php` no grupo `web`: usuário bloqueado é deslogado na próxima requisição e volta ao login com "Sua conta está bloqueada. Fale com o administrador."
- Modificar: `LoginRequest::authenticate`: conta bloqueada não entra (mesma mensagem), e o erro conta como tentativa.
- Modificar: `UserFactory` (estados `admin()` e `bloqueado()`).
- Teste: `tests/Feature/Contas/CriarContaTest.php`, `CriarAdminTest.php`, `BloqueioTest.php`.

- [x] Testes (escrever antes, ver falhar): `CriarConta` cria o usuário, o livro pessoal (`e_pessoal` verdadeiro, dono = o usuário) e o livro padrão = o pessoal; sem senha, ninguém entra com senha vazia; o comando cria um administrador e recusa e-mail repetido; bloqueado não entra no login (e a mensagem é a de bloqueio); bloqueado já logado é deslogado na próxima página; `e_admin` não é gravado por formulário (mass assignment).
- [x] Rodar as migrações no banco de testes: `scripts/dc.sh php artisan migrate`.
- [x] Commit: `Contas: administrador, bloqueio e livro pessoal (passo 17)`.

### Passo 18: tela de login e limpeza do kit

**Arquivos:**
- Criar: `sistema/lang/pt_BR/*` (ver regras da fase).
- Criar: `layouts/LayoutConta.vue`; modificar `pages/auth/Login.vue` (textos em português, sem a caixinha "lembrar de mim", logo da rosquinha no lugar do logo do Laravel, botão "Entrar", link "Esqueci a senha").
- Modificar: `LoginRequest`: `Auth::attempt(..., remember: true)` sempre (P44). O limite de 5 tentativas por e-mail + IP do kit fica.
- **Limpeza do kit (revisão de segurança de 2026-11-27):**
  - tirar a troca de e-mail: `ProfileUpdateRequest` só com `name` (o perfil do kit some no passo 24; até lá, só o nome);
  - tirar o botão de excluir conta: `components/DeleteUser.vue` e a rota `profile.destroy` (a exclusão certa é o passo 48a);
  - tirar a verificação de e-mail (rotas `verification.*`, `VerifyEmail.vue`, controladores e `EmailVerificationTest`): a conta nasce por convite, e o e-mail já é conhecido. O `verified` sai da rota `dashboard`;
  - tirar a tela de aparência (`settings/Appearance.vue`, rota `appearance`): o tema segue o celular;
  - limite na confirmação de senha: `ConfirmablePasswordController::store` usa o `LimiteDeSenha` (chave `confirmar-senha|<id>`).
- Teste: `tests/Feature/Auth/LoginTest.php` (substitui o `AuthenticationTest` do kit, em português), `tests/Feature/Auth/LimpezaDoKitTest.php`, `PasswordConfirmationTest` ajustado.

- [x] Testes: login entra e grava o cookie "lembrar" (`remember_web_*`) sem marcar nada; senha errada não entra; a 6.ª tentativa errada mostra "Muitas tentativas"; a página de login está em português; `PATCH settings/profile` com outro `email` **não** muda o e-mail; `DELETE settings/profile` dá 404 ou 405; `verify-email` e `settings/appearance` dão 404; confirmação de senha: a 6.ª errada no minuto mostra "Muitas tentativas", e a certa, depois de esperar (`$this->travel(61)->seconds()`), passa.
- [x] `npm run build`; captura clara e escura: `node scripts/capturar.mjs --url http://localhost:8085/receitas/login --saida docs/capturas/18-login.png --dupla`.
- [x] Commit: `Tela de login do Bom Bocado e limpeza do kit (passo 18)`.

### Passo 19: 🙋 conta Gmail do app

- [x] Eu deixo prontos, vazios e comentados, os campos `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS` no `sistema/.env` (testes) e no `.env.example`, com `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.gmail.com` e `MAIL_PORT=465`. Confiro o `.gitignore`.
- [x] O Sergio cria a conta Gmail do app, liga a verificação em duas etapas, gera a "senha de app" (myaccount.google.com → Segurança → Senhas de app) e preenche os três campos do `sistema/.env`. Eu confiro só os nomes preenchidos, nunca os valores.
- [x] Na produção, os mesmos valores são copiados do `sistema/.env` para `C:\Receitas-producao\segredos\.env` no passo 27, sem aparecer na tela.

### Passo 20: envio de e-mail

**Arquivos:**
- Criar: `app/Listeners/MarcarEmailDeTeste.php` (evento `MessageSending`): fora da produção, acrescenta ` - teste do docker` ao fim do assunto (regra geral do plano).
- Criar: tema dos e-mails (`php artisan vendor:publish --tag=laravel-mail`, ajustado: nome "Bom Bocado", cor `#FF6B2C` no botão, sem "Regards, Laravel", rodapé em português).
- Criar: comando `bombocado:email-teste {para}`.
- Teste: `tests/Feature/EmailTest.php`.

- [x] Testes (mailer `array`): o assunto ganha ` - teste do docker` fora da produção e não ganha em produção; o comando manda um e-mail para o endereço pedido.
- [x] Envio real pelo Docker de testes: `scripts/dc.sh php artisan bombocado:email-teste <e-mail do Sergio>`. O Sergio confirma que chegou (e não caiu no spam).
- [x] Commit: `E-mail do Bom Bocado pelo Gmail do app (passo 20)`.

### Passo 21: convites (administrador)

**Arquivos:**
- Criar: migração `criar_tabela_convites` (`id`, `nome`, `email`, `token_hash` (SHA-256 do token; o token só existe no link), `convidado_por_id`, `expira_em`, `usado_em` nulo, `cancelado_em` nulo, `timestamps`).
- Criar: `app/Models/Convite.php` (`situacao(): string` → `pendente`, `vencido`, `aceito` ou `cancelado`; `scopeAbertos` = pendentes e vencidos) e `app/Acoes/EnviarConvite.php` → `executar(string $nome, string $email, User $admin): Convite` (gera token de 64 caracteres, validade de 7 dias, manda a notificação). **Reenviar** gera token e prazo novos no mesmo convite, e o link antigo deixa de valer.
- Criar: `app/Notifications/ConviteNotification.php` (assunto "Você foi convidado para o Bom Bocado"; botão "Criar minha senha" com `route('convite.mostrar', $token)`; texto dizendo que o link vale 7 dias e uma vez só).
- Criar: middleware `admin` (alias em `bootstrap/app.php`).
- Criar: `app/Http/Controllers/Admin/ConviteController.php`: `index` (GET `admin/convites`), `store` (POST), `reenviar` (POST `admin/convites/{convite}/reenviar`) e `destroy` (DELETE `admin/convites/{convite}`, marca `cancelado_em`).
- Criar: `pages/admin/Convites.vue` (formulário "Convidar pessoa", com nome e e-mail; lista dos convites abertos com a situação, a validade e os botões "Reenviar" e "Cancelar").
- Teste: `tests/Feature/Admin/ConvitesTest.php`.

- [x] Testes: quem não é administrador recebe 403 em todas as rotas; convidar manda a notificação (`Notification::fake`) e grava só o hash do token; e-mail que já tem conta ou convite pendente é recusado com mensagem no campo; reenviar troca o token (o antigo deixa de achar o convite) e renova os 7 dias; cancelar tira o convite da lista; convite aceito some da lista.
- [x] Capturas: a tela de convites (com um convite pendente e um vencido) e o e-mail (o HTML da notificação gravado num arquivo e capturado pelo `capturar.mjs`).
- [x] Commit: `Convites do administrador (passo 21)`.

### Passo 22: aceitar o convite

**Arquivos:**
- Criar: `app/Http/Controllers/AceitarConviteController.php`: `mostrar` (GET `convite/{token}`, só visitante) e `aceitar` (POST `convite/{token}`), com `throttle:10,1`.
- Criar: `pages/auth/AceitarConvite.vue` (nome já preenchido e editável, e-mail só para ver, senha e confirmação; botão "Criar minha conta").
- Reaproveitar: `CriarConta` (passo 17), na mesma transação que marca `usado_em`.
- Teste: `tests/Feature/Contas/AceitarConviteTest.php`.

- [x] Testes: link válido mostra a tela com nome e e-mail; aceitar cria a conta, o livro pessoal e o livro padrão, marca o convite como usado e já entra no app; o mesmo link de novo, um link vencido, cancelado ou inventado mostram "Este convite não vale mais. Peça um novo ao administrador." (sem dizer o motivo); senha curta ou sem confirmação é recusada; se o e-mail ganhou conta nesse meio-tempo, recusa sem criar outra.
- [x] Captura do fluxo (tela do convite e o app logo depois).
- [x] Commit: `Aceitar convite e criar a senha (passo 22)`.

### Passo 23: esqueci a senha

**Arquivos:**
- Modificar: `pages/auth/ForgotPassword.vue` e `ResetPassword.vue` (português, `LayoutConta`).
- Criar: `app/Notifications/RedefinirSenhaNotification.php` (português, botão "Criar nova senha", validade de 60 minutos) e `User::sendPasswordResetNotification`.
- Modificar: `routes/auth.php`: `throttle:6,1` (por IP) no POST de `forgot-password` e de `reset-password`, além do intervalo de 60 s por e-mail do próprio Laravel.
- Teste: `tests/Feature/Auth/EsqueciASenhaTest.php` (substitui o `PasswordResetTest` do kit).

- [x] Testes: pedir o link manda a notificação em português; e-mail sem conta recebe a mesma resposta ("Se o e-mail tiver conta, o link chega em instantes"), sem revelar nada; o 7.º pedido no minuto é barrado; o link troca a senha, e a senha antiga deixa de valer; o link usado uma vez não vale de novo.
- [x] Envio real no Docker de testes para o e-mail do Sergio; ele troca a senha pelo link e entra.
- [x] Commit: `Esqueci a senha em português (passo 23)`.

### Passo 24: bolinha do usuário e opções

**Arquivos:**
- Criar: `components/BolinhaUsuario.vue` (inicial do nome sobre uma cor da paleta dos tipos, escolhida pelo id; com foto, a foto).
- Modificar: `layouts/AppLayout.vue` → barra de cima do design ("Bom Bocado" em Unbounded à esquerda, bolinha à direita). Tirar a barra lateral e o menu do kit (`AppSidebar`, `NavMain`, `NavUser`, `UserMenuContent`, `PlaceholderPattern`).
- Modificar: `pages/Dashboard.vue` → "Suas receitas vão aparecer aqui" (a lista vazia de verdade é o passo 31).
- Criar: `app/Http/Controllers/ContaController.php` e `pages/conta/Opcoes.vue` (GET `conta`): nome (editável, P45, PATCH `conta/nome`), "Trocar foto" (25), "Mudar senha" (26), "Administração" (só o administrador; leva a `admin/convites`) e "Sair". Os itens das fases seguintes ("Livro padrão", "Indicar alguém", "FAQ", "Excluir minha conta") entram nos passos deles, sem aparecer antes.
- Remover: `routes/settings.php`, `pages/settings/*`, `layouts/settings/*` e os testes `Settings/*` (o que valia passa para `conta`).
- Teste: `tests/Feature/Contas/OpcoesTest.php`.

- [x] Testes: a página de opções abre logada e manda para o login sem estar; o administrador vê "Administração" e o usuário comum não; mudar o nome grava (obrigatório, até 80 caracteres) e não aceita mudar o e-mail; "Sair" desloga; `settings/*` dá 404.
- [x] Captura clara e escura da tela inicial com a bolinha e da tela de opções.
- [x] Commit: `Bolinha do usuário e tela de opções (passo 24)`.

### Passo 25: trocar a foto

**Arquivos:**
- Biblioteca de imagem (vale também para o passo 32): `intervention/image` 3 com o driver GD. **Conferir no começo do passo** se o GD do PHP 8.5 lê HEIC no Docker de testes e na imagem de produção; se não ler, trocar para o Imagick nas duas (o Docker de testes imita a KingHost: anotar a diferença no `CLAUDE.md`).
- Criar: `app/Acoes/SalvarFotoPerfil.php` → `executar(User $usuario, UploadedFile $arquivo): void` (recorta quadrado, reduz para 400×400, grava JPEG em `storage/app/public/perfis/<id>-<aleatório>.jpg` e apaga a foto anterior).
- Criar: POST `conta/foto` e DELETE `conta/foto` (tirar a foto); tela com o seletor de arquivo (câmera ou galeria: `accept="image/*"`).
- Teste: `tests/Feature/Contas/FotoPerfilTest.php` (`Storage::fake('public')`, `UploadedFile::fake()->image()`).

- [x] Testes: JPEG, PNG e WebP até 15 MB são aceitos, e a foto sai 400×400; PDF, arquivo maior que 15 MB e imagem quebrada são recusados com mensagem em português; a foto antiga é apagada ao trocar; tirar a foto volta para a inicial.
- [x] Captura da bolinha com foto (clara e escura).
- [x] Commit: `Foto do perfil (passo 25)`.

### Passo 26: mudar a senha

**Arquivos:**
- Criar: GET/PUT `conta/senha` e `pages/conta/Senha.vue` (senha atual, nova senha e confirmação).
- Lógica: confere a senha atual com o `LimiteDeSenha` (chave `trocar-senha|<id>`), grava a nova, encerra as outras sessões e mostra "Senha alterada". Decisão do Sergio (2026-11-29): vale também para a redefinição pelo "esqueci a senha"; o `Auth::logoutOtherDevices` sozinho não basta (falta apagar as sessões do banco ou ligar o `AuthenticateSession`).
- Teste: `tests/Feature/Contas/MudarSenhaTest.php` (substitui o `PasswordUpdateTest` do kit).

- [x] Testes: senha atual certa troca a senha; errada não troca; a 6.ª errada no minuto mostra "Muitas tentativas", mesmo com a senha certa; nova senha curta ou sem confirmação é recusada; as outras sessões do usuário saem.
- [x] Captura.
- [x] Commit: `Mudar a senha (passo 26)`.

### Passo 27: 🙋 publicar e criar a conta do Sergio

- [x] Copiar `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS` do `sistema/.env` para `C:\Receitas-producao\segredos\.env`, sem mostrar os valores; conferir só que estão preenchidos.
- [x] Publicar (`echo producao | powershell -File producao/publicar.ps1`); conferir o login pelo Funnel (200).
- [x] Criar o administrador na produção: `docker compose -p receitas-producao exec -T -u www-data web php artisan bombocado:criar-admin <e-mail do Sergio> "Sergio"` (pelo Git Bash, com `MSYS_NO_PATHCONV=1`).
- [x] O Sergio, no celular: "Esqueci a senha" → recebe o e-mail (sem " - teste do docker" no assunto) → cria a senha → entra → põe a foto → troca a senha.
- [x] Atualizar o README (fim da Fase 3: roteiro e "Situação"), o `CLAUDE.md` e o checklist. Commit.

---

## Detalhe técnico – Fase 4

Detalhado no passo 28 (2026-12-11). Decisões do Sergio nesse passo:
- **P47 = 1:** a receita apagada vai para uma **lixeira por 30 dias** ("Apagadas recentemente"), de onde pode ser restaurada. Antes de apagar, **sempre uma tela de confirmação**. Entra como passo 34a.
- **P48 = 2:** porções e tempo são **texto curto livre** (até 40 caracteres: "4 porções", "40 min", "1 noite na geladeira").

Decisões minhas, aceitas no mesmo passo:
- a lista aparece já nesta fase, ainda simples, para o passo 37 (busca, filtros e seletor de livro continuam na Fase 5);
- só o título é obrigatório, e receita criada à mão nunca é rascunho;
- a receita nova vai para o livro padrão (escolher outro livro só na Fase 6);
- foto reduzida a no máximo 1600 px de largura, sem cortar, mais uma miniatura quadrada de 240 px, com as proteções da foto do perfil numa peça comum;
- a receita sem foto ganha um fundo na cor do tipo principal, com opções mostradas no passo 33;
- ingredientes e passos são escritos um por linha;
- as regras de permissão são testadas direto na *policy*;
- a tela fica sempre ligada sozinha.

**Regras que valem para toda a fase:**
- Visual da seção 9 do design e do protótipo `docs/prototipos/telas-bom-bocado.html` (lista e receita), claro e escuro.
- **Quem é membro de um livro:** o dono (`livros.dono_id`) ou quem está em `livro_membros`. O dono não entra em `livro_membros`. `Livro::temMembro(User $u): bool` é a única porta para essa pergunta.
- **Toda ação confere a permissão no servidor** pelas *policies* (`ReceitaPolicy`, `LivroPolicy`), com `$this->authorize()` ou `can:` na rota. Receita de livro em que a pessoa não é membro dá **404**, não 403: o app não confirma que ela existe.
- Os tipos têm uma lista só no PHP: `app/Support/Tipos.php` (`TODOS`: slug → nome, na ordem dos filtros). A migração grava a tabela `tipos` a partir dela, e um teste confere que o `resources/js/lib/tipos.ts` tem os mesmos slugs, na mesma ordem.
- Fotos das receitas no disco `public`, em `receitas/<id da receita>-<20 letras aleatórias>.jpg` e `...-mini.jpg`. O nome aleatório impede adivinhar o endereço de uma foto (as fotos dos livros compartilhados não ficam atrás do login, como as do perfil).
- Antes de commitar: `scripts/dc.sh php artisan test` sozinho, código de saída 0.

### Passo 29: tabelas

**Arquivos:**
- Criar: `app/Support/Tipos.php` (ver as regras da fase).
- Criar: migração `criar_tabelas_das_receitas`:
  - `livro_membros` (`livro_id` cascata, `user_id` cascata, `timestamps`, único `livro_id+user_id`). O `created_at` serve para achar o "membro mais antigo" do passo 48a;
  - `tipos` (`id`, `slug` único, `nome`, `ordem`), preenchida na própria migração a partir de `Tipos::TODOS`, para a produção já nascer com a lista;
  - `receitas`:
    - `id`, `livro_id` → `livros` (`restrictOnDelete`: apagar um livro exige tirar as receitas antes, Fase 6);
    - `autor_id` → `users` nulo (`nullOnDelete`; nulo = "autor removido", 48a);
    - `situacao` (`pronta` | `rascunho`, padrão `pronta`), `titulo` (120), `descricao` (texto nulo), `porcoes` (40, nulo), `tempo` (40, nulo);
    - `foto` e `foto_miniatura` (nulos), `link_origem` (2048, nulo), `idioma_original` (10, nulo), `motivo_rascunho` (nulo);
    - `apagada_em` (nulo, a lixeira), `timestamps`; índice `livro_id+apagada_em+created_at`;
  - `ingredientes` (`receita_id` cascata, `ordem`, `texto` (300), `nome_busca` (300));
  - `passos` (`receita_id` cascata, `ordem`, `texto` (texto));
  - `receita_tipo` (`receita_id` cascata, `tipo_id`, `ordem`, chave `receita_id+tipo_id`; o de `ordem` 0 é o **tipo principal**, que dá a cor);
  - `favoritos` (`user_id` cascata, `receita_id` cascata, `created_at`, chave `user_id+receita_id`).
- Criar: modelos `Receita` (`SoftDeletes` com `const DELETED_AT = 'apagada_em'`; `livro()`, `autor()`, `ingredientes()` e `passos()` ordenados, `tipos()` ordenado pela `ordem` do pivô, `tipoPrincipal()`, `favoritadaPor()`), `Ingrediente`, `Passo` e `Tipo`. Em `Livro`: `membros()` (belongsToMany pela `livro_membros`, com `withTimestamps`), `receitas()` e `temMembro()`. Em `User`: `livrosQueParticipa()` (dono ou membro), `favoritos()`.
- Criar: `app/Support/TextoDeBusca.php` → `normalizar(string $texto): string` (minúsculas, sem acento: `Str::ascii`, espaços repetidos viram um). Usado no `nome_busca`, e a busca da Fase 5 usa a mesma função.
- Criar: `ReceitaFactory` (com estados `comIngredientes()`, `rascunho()`, `semAutor()`) e `LivroFactory` (estado `compartilhado()`).
- Teste: `tests/Feature/Receitas/TabelasTest.php`, `tests/Unit/TextoDeBuscaTest.php`, `tests/Feature/Receitas/TiposTest.php`.

- [x] Testes (escrever antes, ver falhar): a migração deixa os 18 tipos na ordem certa; os slugs do `tipos.ts` são os mesmos do `Tipos.php`; ingredientes e passos voltam na ordem gravada; o tipo principal é o de ordem 0; apagar a receita (`delete`) só preenche o `apagada_em`, e ela some das consultas normais; `forceDelete` leva junto ingredientes, passos, tipos e favoritos; `livro_membros` não aceita a mesma pessoa duas vezes; não dá para apagar um livro que tem receitas; `TextoDeBusca::normalizar('  Açúcar   MASCAVO ')` = `acucar mascavo`.
- [x] Migrações no banco de testes (`scripts/dc.sh php artisan migrate`) e conferência das tabelas no MariaDB.
- [x] Commit: `Receitas: tabelas e lista fixa de tipos (passo 29)`.

### Passo 30: regras de permissão

**Arquivos:**
- Criar: `app/Policies/LivroPolicy.php`: `ver` e `adicionarReceita` (membro).
- Criar: `app/Policies/ReceitaPolicy.php`:
  - `ver` e `favoritar`: membro do livro da receita;
  - `editar` e `apagar`: o autor; sem autor ("autor removido"), o dono do livro;
  - `tirarDoLivro`: o dono do livro, só em livro compartilhado, e não na receita dele mesmo (a dele, ele move);
  - `mover`: só o autor, e só para um livro em que ele é membro;
  - `restaurar` e `apagarDeVez` (lixeira): quem pode `apagar`.
- Criar: `docs/permissoes.md`, uma tabela legível (quem → o que pode → teste que prova), gerada à mão a partir dos testes. É o que o Sergio confere.
- Teste: `tests/Feature/Receitas/PermissoesTest.php`, com um livro pessoal e um compartilhado montados no próprio teste (dono, membro, autor, estranho, autor removido). As telas dos livros compartilhados só vêm na Fase 6.

- [x] Testes, um para cada linha da tabela, inclusive os "não pode": estranho não vê; membro vê e favorita a receita dos outros, mas não edita nem apaga; dono do livro não edita a receita de um membro, mas tira do livro; ninguém "tira do livro" uma receita do livro pessoal; autor removido: o dono do livro edita e apaga; mover para livro em que não é membro é recusado; membro que saiu do livro deixa de ver.
- [x] Commit: `Receitas: regras de permissão com testes (passo 30)`.

### Passo 31: lista de receitas (vazia e simples)

**Arquivos:**
- Criar: `app/Http/Controllers/ReceitaController.php` com `index` (GET `receitas`, nome `receitas.index`): receitas não apagadas dos livros em que a pessoa participa, a mais recente primeiro, 40 por página (`paginate`, link "Ver mais" no fim), com miniatura, título, tipos e se é favorita. Só os campos que a lista mostra vão para o navegador.
- Modificar: `routes/web.php`: `/` e `dashboard` passam a redirecionar para `receitas` (quem tem o app instalado ou um link antigo não se perde). Os testes que usam `dashboard` são ajustados.
- Criar: `pages/receitas/Lista.vue` (substitui o `Dashboard.vue`) e `components/receitas/LinhaReceita.vue` (foto de 68 px arredondada, título, etiquetas coloridas, estrela), `components/receitas/EtiquetaTipo.vue` e `components/receitas/BotaoNovaReceita.vue` (o "+" redondo no canto de baixo, leva a `receitas/nova`).
- **Lista vazia:** desenho da rosquinha, "Adicione sua primeira receita" e uma frase curta apontando o "+". Na Fase 7 a frase ganha o "ou use o Compartilhar".
- Teste: `tests/Feature/Receitas/ListaTest.php`.

- [x] Testes: sem login, vai para o login; a lista mostra as receitas dos livros da pessoa e não mostra as de livros alheios nem as apagadas; a mais recente vem primeiro; a página 2 existe com mais de 40; `/` e `dashboard` levam a `receitas`.
- [x] Capturas claras e escuras da lista vazia e da lista com 4 receitas de exemplo (`scripts/receitas-de-teste.php criar|apagar`, usando o usuário de teste).
- [x] Commit: `Lista de receitas e lista vazia (passo 31)`.

### Passo 32: criar receita com foto

**Arquivos:**
- Criar: `app/Support/LeitorDeImagem.php`, a parte comum das fotos, tirada do `SalvarFotoPerfil`:
  - confere o tipo real do arquivo (JPEG, PNG, WebP, HEIC);
  - aplica os limites de quadros (20) e de pontos somados (64 milhões) e o teto de memória e disco do ImageMagick;
  - abre a imagem sem metadados e sem animação, e devolve a imagem da Intervention;
  - os erros são as mesmas mensagens em português.
- Modificar: `SalvarFotoPerfil` passa a usar o `LeitorDeImagem`. Os testes da foto do perfil não mudam e continuam passando.
- Criar: `app/Acoes/SalvarFotoReceita.php` → `executar(Receita $receita, UploadedFile $arquivo): void`. Grava a foto (no máximo 1600 px de largura, proporção mantida, sem aumentar imagem pequena, JPEG 82) e a miniatura (240×240 recortada), e apaga as anteriores.
- Criar: `app/Acoes/SalvarReceita.php` → `executar(Receita $receita, array $dados): Receita`. Numa transação: grava os campos, troca ingredientes (cada linha não vazia vira um, com `nome_busca` normalizado), passos e tipos (na ordem escolhida). Serve para criar e para editar (passo 34).
- Criar: `app/Http/Requests/ReceitaRequest.php`:
  - `titulo` obrigatório, até 120;
  - `descricao` até 1000; `porcoes` e `tempo` até 40 cada;
  - `ingredientes` e `passos` como texto, com até 100 e 60 linhas, cada linha até 300 e 2000 caracteres;
  - `tipos`: lista de slugs da `Tipos::TODOS`, até 5;
  - `link_origem`: nulo ou `http`/`https`, até 2048;
  - `foto`: nula ou arquivo até 15 MB.
- Criar: GET `receitas/nova` e POST `receitas` (no livro padrão, conferido pela `LivroPolicy::adicionarReceita`; volta para a tela da receita com "Receita criada").
- Criar: `pages/receitas/Formulario.vue`, o mesmo para criar e editar:
  - título, foto com prévia (`accept="image/*"`: câmera ou galeria), porções, tempo, tipos em chips coloridos (o primeiro tocado é o principal, com uma marquinha), ingredientes e passos (caixas de texto, um por linha, com o exemplo no espaço vazio) e link de origem;
  - botão "Salvar" fixo embaixo;
  - a foto sobe junto com o formulário, com a barra de progresso do Inertia.
- Teste: `tests/Feature/Receitas/CriarReceitaTest.php`, `tests/Unit/LeitorDeImagemTest.php`.

- [x] Testes: criar só com título funciona, e a receita fica `pronta`, com autor = a pessoa e no livro padrão; linhas vazias de ingredientes e passos são ignoradas; a ordem dos tipos é a escolhida; tipo fora da lista e link `javascript:` são recusados; foto grande sai com 1600 px de largura e a miniatura com 240×240; foto pequena não é aumentada; PDF, arquivo maior que 15 MB e imagem quebrada são recusados com mensagem em português; foto com mais quadros ou pontos que o limite é recusada (como no passo 25); os testes da foto do perfil continuam passando.
- [x] Teste à mão com uma foto HEIC de verdade (a do passo 25 serve) no Docker de testes.
- [x] Capturas do formulário vazio e preenchido (claro e escuro).
- [x] Commit: `Criar receita à mão, com foto (passo 32)`.

### Passo 33: tela da receita

**Arquivos:**
- Criar: `show` no `ReceitaController` (GET `receitas/{receita}`, `ReceitaPolicy::ver`; receita apagada ou de livro alheio = 404). Vão para a tela:
  - os campos da receita e o nome do livro;
  - o nome do autor ou "autor removido";
  - se é favorita;
  - o que a pessoa pode fazer (`pode.editar`, `pode.apagar`), calculado pela policy no servidor.
- Criar: `pages/receitas/Receita.vue` no layout aprovado:
  - foto nos 25% de cima, sumindo para baixo; título em Unbounded a partir dos 15%;
  - etiquetas dos tipos, porções e tempo; descrição;
  - ingredientes com divisória fina; passos com o número num círculo da cor do tipo principal;
  - link de origem ("Ver a receita original", abre em outra aba, `rel="noopener noreferrer"`);
  - no topo: voltar à esquerda; estrela (passo 35) e compartilhar à direita. O compartilhar aparece desligado até a Fase 9.
- **Receita sem foto:** antes de escrever o código, eu mostro 3 opções numa imagem (ex.: cor do tipo principal com a rosquinha clara; degradê da cor do tipo; cor neutra com o ícone do tipo). O Sergio escolhe, e a escolhida também serve de miniatura na lista.
- Teste: `tests/Feature/Receitas/VerReceitaTest.php`.

- [x] Imagem das opções de "sem foto" em `docs/prototipos/` para o Sergio escolher (escolhida a A, em `sem-foto.png`: rosquinha branca sobre a cor do tipo principal; sem tipo, azul do ícone).
- [x] Testes: membro vê; estranho e receita apagada dão 404; `pode.editar` só para quem pode; "autor removido" aparece quando não há autor; o link de origem só sai se for `http`/`https`.
- [x] Capturas claras e escuras: receita com foto, sem foto e com 20 ingredientes (rolagem).
- [x] Commit: `Tela da receita (passo 33)`.

### Passo 34: editar e apagar

**Arquivos:**
- Criar: GET `receitas/{receita}/editar` e PUT `receitas/{receita}` (enviado como POST com `_method=put`, por causa da foto), com `ReceitaPolicy::editar`. Reaproveitam o `Formulario.vue`, o `ReceitaRequest` e o `SalvarReceita`; a foto pode ser trocada ou tirada ("Tirar a foto" apaga os dois arquivos).
- Criar: GET `receitas/{receita}/apagar`, a **tela de confirmação** (P47):
  - miniatura e título da receita;
  - "Apagar esta receita?" e "Ela fica em Apagadas recentemente por 30 dias, e você pode restaurá-la nesse tempo.";
  - botão vermelho "Apagar receita" e o "Cancelar", que volta à receita.
- Criar: DELETE `receitas/{receita}` (`ReceitaPolicy::apagar`): manda para a lixeira (`delete`, preenche `apagada_em`) e volta à lista com "Receita apagada". O link "Desfazer" nesse aviso entra no passo 34a, junto com a rota de restaurar.
- Na tela da receita, "Editar" e "Apagar" ficam num menu de três pontos e só aparecem para quem pode.
- Teste: `tests/Feature/Receitas/EditarReceitaTest.php`, `ApagarReceitaTest.php`.

- [x] Testes: o autor edita, e os ingredientes antigos são trocados (não somados); quem não é o autor recebe 403 na edição, na tela de confirmação e no DELETE; trocar a foto apaga os arquivos antigos; "Tirar a foto" apaga os dois; apagar não apaga do banco nem a foto, só tira da lista; a receita apagada dá 404 na tela da receita.
- [x] Capturas: formulário de edição, tela de confirmação e a lista com o aviso "Receita apagada".
- [x] Commit: `Editar e apagar receita, com confirmação (passo 34)`.

### Passo 34a: lixeira, "Apagadas recentemente" (P47)

**Arquivos:**
- Criar: GET `conta/apagadas` e `pages/conta/Apagadas.vue`:
  - a lista das receitas que a pessoa apagou nos últimos 30 dias, com miniatura, título e "some em N dias";
  - "Restaurar" em cada uma; "Apagar de vez" com a mesma tela de confirmação, que nesse caso diz "Não tem volta.";
  - quando vazia, "Nada apagado nos últimos 30 dias".
- Criar: POST `receitas/{id}/restaurar` e DELETE `receitas/{id}/de-vez` (com `withTrashed`, `ReceitaPolicy::restaurar` e `apagarDeVez`).
  - Ao restaurar, a receita volta para o livro em que estava. Se a pessoa não for mais membro daquele livro, ela vai para o livro pessoal dela, com o aviso "Voltou para o seu livro pessoal".
  - Apagar de vez leva a foto e a miniatura do disco.
- O aviso "Receita apagada" da lista (passo 34) ganha o link "Desfazer", que restaura na hora.
- Item "Apagadas recentemente" na tela de opções (`conta`), logo antes de "Sair".
- `Receita` usa `Prunable`: `prunable()` = apagadas há mais de 30 dias; `pruning()` apaga as fotos. No `routes/console.php`: `Schedule::command('model:prune')->daily()`. O contêiner `agendador` da produção já roda o `schedule:work`.
- Teste: `tests/Feature/Receitas/LixeiraTest.php`.

- [x] Testes: a lista mostra só o que a pessoa pode restaurar; o "Desfazer" restaura; restaurar devolve a receita à lista, no mesmo livro; quem saiu do livro recupera a receita no livro pessoal; "Apagar de vez" tira do banco e do disco; estranho recebe 404 ou 403; o `model:prune` apaga a de 31 dias (com as fotos) e deixa a de 29 dias (`$this->travel`).
- [x] Captura da tela "Apagadas recentemente" com 2 receitas.
- [x] Commit: `Lixeira de receitas por 30 dias (passo 34a)`.

### Passo 35: favoritar

**Arquivos:**
- Criar: POST e DELETE `receitas/{receita}/favorito` (`ReceitaPolicy::favoritar`), sem sair da tela (Inertia `preserveScroll`, a estrela muda na hora e volta se o servidor recusar).
- Modificar: a estrela na tela da receita (sobre a foto) e na linha da lista (só mostra, não é botão, para não dar toque errado ao rolar).
- Teste: `tests/Feature/Receitas/FavoritoTest.php`.

- [x] Testes: favoritar e desfavoritar; favoritar duas vezes não duplica; os favoritos são de cada pessoa (outro membro não vê a estrela de quem favoritou); estranho recebe 404.
- [x] Capturas: a estrela acesa na receita e na lista.
- [x] Commit: `Favoritar receita (passo 35)`.

### Passo 36: tela sempre ligada

**Arquivos:**
- Criar: `composables/useTelaLigada.ts`:
  - pede o `navigator.wakeLock.request('screen')` quando a receita abre e solta quando sai da tela;
  - pede de novo quando o app volta a ficar visível (`visibilitychange`), porque o Android solta a trava ao trocar de app;
  - sem suporte ou com recusa, não faz nada e não mostra erro.
- Modificar: `Receita.vue` usa o composable.
- Teste: `resources/js` não tem testes de unidade hoje. A conferência é pelo Playwright: um script curto confere que `navigator.wakeLock` foi pedido (com um `wakeLock` falso injetado na página) e solto ao sair.

- [x] Conferência pelo Playwright (a trava é pedida ao abrir, de novo ao voltar a ficar visível, e solta ao sair).
- [x] Commit: `Tela sempre ligada na receita (passo 36)`.

### Passo 37: 🙋 publicar e criar 3 receitas no celular

- [x] Publicar (`echo producao | powershell -File producao/publicar.ps1`, depois do `git push`). As migrações rodam na publicação; conferir que a tabela `tipos` da produção tem os 18 tipos.
- [x] Conferir que o agendador da produção está com o `model:prune` (`schedule:list` no contêiner `agendador`).
- [x] O Sergio, no celular: criar 3 receitas, com foto tirada na hora (uma sem foto, para ver o fundo); abrir uma e ver que a tela não apaga; favoritar; editar uma; apagar outra, restaurar pelas "Apagadas recentemente".
- [x] Atualizar o README (fim da Fase 4: roteiro, "Situação" e, se der, trocar o protótipo por capturas reais), o `CLAUDE.md` e o checklist. Commit.

---

## Detalhe técnico – Fase 5

Detalhado no passo 38 (2026-12-13). Decisões do Sergio nesse passo:
- **P49 = 1:** como os chips se combinam: um tipo por vez, e "Favoritas" e "Rascunhos" somam com ele ("Favoritas" + "Doce" = as doces favoritas). "Todas" limpa tudo.
- **P50 = 1:** quais tipos aparecem nos chips: só os que têm alguma receita no livro escolhido, na ordem da lista fixa.

Decisões minhas:
- a busca procura **cada palavra** digitada no título ou nos ingredientes, e a receita precisa ter todas ("frango limao" acha o frango com limão no ingrediente);
- o título ganha uma coluna `titulo_busca`, no formato do `nome_busca` dos ingredientes. Assim a busca sem acento funciona igual no MariaDB e no SQLite dos testes, sem depender da *collation*;
- busca, filtros e livro ficam no endereço (`?busca=…&tipo=doce&favoritas=1&livro=3`): voltar da receita para a lista mantém o que estava filtrado, e "Ver mais" continua no mesmo filtro;
- a busca roda sozinha enquanto a pessoa digita (espera 300 ms depois da última letra), sem botão;
- o chip "Rascunhos" só aparece quando há rascunho; o seletor de livro só aparece para quem participa de mais de um livro (até a Fase 6, só quem foi posto num livro de teste);
- filtro com livro alheio ou tipo fora da lista é ignorado, sem erro e sem mostrar nada de fora.

**Regras que valem para toda a fase:**
- Visual da lista do protótipo C (`docs/prototipos/telas-bom-bocado.html`): campo de busca arredondado, chips roláveis na horizontal, com o ponto da cor do tipo; o chip ativo fica cheio da cor. Claro e escuro.
- A consulta da lista continua num lugar só: uma classe `App\Consultas\ListaDeReceitas` recebe o usuário e os filtros e devolve a consulta pronta. O `index` só monta a página.
- As receitas visíveis continuam sendo só as dos livros em que a pessoa participa. Todo filtro é aplicado **dentro** desse conjunto, nunca no lugar dele.
- O `%` e o `_` digitados são escapados no `LIKE` (buscar "50%" não vira "qualquer coisa").
- Mudar filtro ou busca faz uma visita comum do Inertia (`router.get` com `preserveState` e `replace`), que traz a lista inteira. Só o "Ver mais" usa recarga parcial, que emenda (ver "Problemas conhecidos" no `CLAUDE.md`).
- Antes de commitar: `scripts/dc.sh php artisan test` sozinho, código de saída 0.

### Passo 39: busca por nome e ingrediente

**Arquivos:**
- Criar: migração `titulo_busca_nas_receitas`: coluna `titulo_busca` (120, padrão `''`), preenchida na própria migração para as receitas que já existem (`TextoDeBusca::normalizar`).
- Modificar: `Receita` preenche o `titulo_busca` no evento `saving`, para servir a qualquer caminho de gravação (formulário agora, Compartilhar na Fase 7).
- Criar: `app/Consultas/ListaDeReceitas.php` → `para(User $usuario, array $filtros): Builder`, com a consulta de hoje (livros da pessoa, tipos, favorita, a mais recente primeiro) e a busca: o texto normalizado é quebrado em palavras (no máximo 6), e cada palavra precisa estar no `titulo_busca` ou no `nome_busca` de algum ingrediente (`whereHas`).
- Modificar: `ReceitaController::index` valida `busca` (texto até 100) e usa a consulta; devolve também `filtros` (o que está aplicado), para a tela se montar a partir do endereço.
- Criar: `components/receitas/CampoDeBusca.vue`: lupa, "Buscar por nome ou ingrediente", botão "×" para limpar, teclado do celular com a tecla "Buscar" (`enterkeyhint="search"`).
- Modificar: `Lista.vue`: o campo no topo; sem resultado, "Nenhuma receita encontrada" e o botão "Limpar busca" (diferente da lista vazia de quem ainda não tem receita).
- Modificar: `scripts/receitas-de-teste.php criar` ganha receitas com acento no título e no ingrediente (para a captura).
- Teste: `tests/Feature/Receitas/BuscaTest.php`.

- [ ] Testes (escrever antes, ver falhar): "acucar" acha "Açúcar" no ingrediente; "BOLO" acha "bolo" no título; "pao de queijo" acha "Pão de Queijo"; duas palavras exigem as duas ("frango limao" não acha o frango sem limão); a busca não mostra receita de livro alheio nem apagada; "50%" não acha tudo; busca vazia ou só com espaços mostra a lista inteira; mais de 100 caracteres é recusado; o `titulo_busca` é preenchido ao criar e ao editar; a migração preenche as receitas antigas.
- [ ] Captura clara e escura: uma busca sem acento achando uma receita com acento, e a tela "Nenhuma receita encontrada".
- [ ] Commit: `Busca por nome e ingrediente, sem acento (passo 39)`.

### Passo 40: filtros em chips

**Arquivos:**
- Modificar: `ListaDeReceitas` aceita `tipo` (slug da `Tipos::TODOS`), `favoritas` (só as que a pessoa favoritou) e `rascunhos` (só `situacao = rascunho`), combinados como decidido no P49 e somados à busca.
- Modificar: `ReceitaController::index` devolve `chips`: os tipos que aparecem (P50) e se há rascunho, calculados nos livros visíveis, com uma consulta só (sem uma por tipo).
- Criar: `components/receitas/ChipsDeFiltro.vue`: "Todas", "★ Favoritas", "Rascunhos" (tracejado, como a etiqueta da lista) e os tipos com o ponto colorido. Rola na horizontal sem barra; o chip ativo fica cheio da cor do tipo (Favoritas e Rascunhos, da cor do texto). Ao abrir a lista já filtrada, o chip ativo aparece na tela (rola até ele).
- Modificar: `Lista.vue`: os chips logo abaixo da busca; sem resultado com filtro, "Nenhuma receita neste filtro" e "Ver todas".
- Teste: `tests/Feature/Receitas/FiltrosTest.php`.

- [ ] Testes: o filtro de tipo mostra só as receitas com aquele tipo (principal ou não); favoritas mostra só as da pessoa (não as de outro membro); rascunhos mostra só rascunhos; tipo e favoritas somam (P49); filtro + busca somam; slug desconhecido é ignorado; os `chips` trazem só os tipos usados (P50) e o "tem rascunho" certo; "Ver mais" (página 2) continua filtrado.
- [ ] Captura clara e escura: lista filtrada por um tipo, com o chip cheio da cor, e o filtro de favoritas.
- [ ] Commit: `Filtros por tipo, favoritas e rascunhos (passo 40)`.

### Passo 41: seletor de livro

**Arquivos:**
- **Antes do código**, eu mostro 2 ou 3 opções numa imagem de onde e como fica o seletor (ex.: "Todos os livros ▾" acima dos chips abrindo uma folha de baixo; o nome do livro no lugar do "Bom Bocado" do topo; um chip a mais no começo dos chips). O Sergio escolhe.
- Modificar: `ListaDeReceitas` aceita `livro` (id): só vale se a pessoa participa do livro; senão, é ignorado (mostra todos).
- Modificar: `ReceitaController::index` devolve `livros`: os livros da pessoa (o pessoal primeiro, com o nome "Meu livro"; depois os compartilhados em ordem alfabética), só o id e o nome.
- Criar: `components/receitas/SeletorDeLivro.vue`, na opção escolhida. Some quando a pessoa tem um livro só.
- Os chips (P50) e o "tem rascunho" passam a ser calculados no livro escolhido.
- Teste: `tests/Feature/Receitas/SeletorDeLivroTest.php`, com um livro compartilhado montado pela `LivroFactory::compartilhado()`.

- [ ] Imagem das opções do seletor em `docs/prototipos/` para o Sergio escolher.
- [ ] Testes: escolher o livro pessoal mostra só as dele; escolher o compartilhado mostra as de todos os membros nele; livro alheio é ignorado e não revela nada; os `livros` vêm na ordem certa e sem livro alheio; com um livro só, a lista de livros tem um item (a tela esconde o seletor); livro + tipo + busca somam.
- [ ] Captura clara e escura com o seletor aberto e com um livro compartilhado escolhido.
- [ ] Commit: `Seletor de livro na lista (passo 41)`.

### Passo 42: 🙋 publicar e buscar no celular

- [ ] Publicar (`echo producao | powershell -File producao/publicar.ps1`, depois do `git push`). A migração do `titulo_busca` preenche as receitas que já estão na produção; conferir que nenhuma ficou com o `titulo_busca` vazio.
- [ ] O Sergio, no celular: buscar uma receita por um ingrediente, sem acento; filtrar por tipo; filtrar as favoritas; abrir uma receita e voltar (o filtro continua).
- [ ] Atualizar o README (fim da Fase 5: roteiro e "Situação"), o `CLAUDE.md` e o checklist. Commit.

---

## Detalhe técnico – Fase 6

Detalhado no passo 43 (2026-12-13). Decisões do Sergio nesse passo:
- **P51 = 1:** o membro pode **sair do livro** sozinho ("Sair do livro", com confirmação). As receitas dele voltam para o livro pessoal dele. O dono continua podendo remover.
- **P52 = 1:** quem é posto num livro fica sabendo **pelo app**: o livro aparece no seletor, e a lista mostra uma vez só "Ana pôs você no livro Família". Sem e-mail.
- **P53 = 1:** ao apagar um livro, as receitas de **autor removido** vão para o **livro pessoal do dono**, ainda "autor removido" (o dono continua respondendo por elas).
- **P54 = 1:** o formulário da receita nova ganha o campo **"Livro"** (só para quem tem mais de um livro), já preenchido com o livro escolhido no seletor da lista; com o seletor em "Todos", o livro padrão.
- **P55 = 1:** qualquer participante pode **copiar** uma receita que vê para um livro de que participa. A cópia é independente, com quem copiou como autor. Entra como passo 47a.

Decisões minhas, aceitas no mesmo passo:
- telas "Meus livros" (pelas opções da conta e pelo "Gerenciar livros" no fim da folha do seletor) e a tela de cada livro, com opções de layout mostradas antes do código do passo 44;
- nome do livro até 60 caracteres, sem repetir entre os livros do mesmo dono; o livro pessoal não muda de nome nem é apagado;
- no máximo 20 livros compartilhados por dono e 20 membros por livro;
- todos os participantes veem quem está no livro (nome e bolinha); só o dono vê os e-mails. E-mail sem conta (ou de conta bloqueada): "Não há conta com esse e-mail. Só quem já usa o Bom Bocado entra num livro.";
- o dono não sai do próprio livro (ele apaga); passar o livro a outra pessoa só na exclusão da conta (48a);
- apagar livro tem tela de confirmação com botão vermelho e não passa pela lixeira;
- quem sai ou é removido leva todas as receitas dele para o livro pessoal, inclusive as da lixeira; quem perde um livro que era o padrão volta ao pessoal;
- "Tirar do livro", "Mover para outro livro" e "Copiar para um livro meu" ficam no menu de três pontos da receita;
- a cópia leva título, descrição, foto (arquivos duplicados no disco), porções, tempo, ingredientes, passos, tipos, link de origem e situação; não leva as estrelas nem guarda de quem foi copiada; copiar duas vezes dá duas cópias;
- na exclusão da conta: as receitas que ela tinha na lixeira são apagadas de vez (inclusive nos livros compartilhados), as sessões dela são encerradas e não vai e-mail. A limpeza dos pedidos de importação (Fase 7), das indicações (63a) e o registro de uso da IA sem o nome (Fase 8) ficam para os passos que criam essas tabelas.

**Regras que valem para toda a fase:**
- Visual da seção 9 do design e do protótipo C, claro e escuro. Folhas de baixo com o `Sheet side="bottom"`, como a do `SeletorDeLivro.vue`.
- **Quem participa** continua sendo o dono (`livros.dono_id`) ou quem está em `livro_membros`; o dono não entra em `livro_membros`. `Livro::temMembro()` é a única porta para essa pergunta.
- **Toda ação confere a permissão no servidor** pelas *policies*, com `->can()` na rota sempre que der (antes da validação). Quem não participa do livro recebe **404**; quem participa sem poder, **403**. Ser administrador não dá acesso a livro alheio.
- **Devolver receitas ao autor** tem uma peça só, `App\Acoes\DevolverReceitas`, usada em apagar livro (44), remover e sair (45) e excluir a conta (48a):
  - `doAutor(Livro $livro, User $autor)`: as receitas dele naquele livro, inclusive as da lixeira (`withTrashed`), vão para o livro pessoal dele;
  - `todasDoLivro(Livro $livro)`: cada receita vai para o pessoal do autor; sem autor, para o pessoal do dono (P53).
- **Livro padrão que deixa de valer** volta ao pessoal (`livro_padrao_id` do pessoal) na mesma transação que tirou o acesso. O `livroDeDestino` do `ReceitaController` continua como segunda proteção.
- Cada mudança de livro, membro ou receita que mexe em mais de uma tabela roda numa transação. Arquivos de foto só são apagados depois do *commit* (`DB::afterCommit`), para uma falha não deixar receita sem foto.
- A lista de livros da pessoa (pessoal primeiro, como "Meu livro"; depois os outros em ordem alfabética) vem sempre do `ListaDeReceitas::livros()`, que já existe: seletor, formulário, "Mover", "Copiar" e livro padrão usam a mesma.
- O `docs/permissoes.md` ganha as linhas de cada passo, com o teste que prova cada regra; a frase "chegam na Fase 6" sai.
- Antes de commitar: `scripts/dc.sh php artisan test` sozinho, código de saída 0.

### Passo 44: criar, renomear e apagar livro

**Arquivos:**
- **Antes do código**, eu mostro 2 ou 3 opções numa imagem (`docs/prototipos/livros.png`) da tela "Meus livros" e da tela de um livro (nome, participantes, ações). O Sergio escolhe.
- Criar: `app/Acoes/DevolverReceitas.php` (ver as regras da fase).
- Criar: `app/Acoes/ApagarLivro.php` → `executar(Livro $livro): void`. Numa transação: `DevolverReceitas::todasDoLivro`; quem tinha o livro como padrão volta ao pessoal; apaga o livro (`livro_membros` vai junto, em cascata).
- Modificar: `app/Policies/LivroPolicy.php`: `renomear` e `apagar` (só o dono, e nunca no livro pessoal: 403 para o dono, 404 para quem não participa).
- Criar: `app/Http/Requests/LivroRequest.php`: `nome` obrigatório, sem espaços nas pontas, até 60, único entre os livros do mesmo dono (ignorando o próprio livro ao renomear). Ao criar, o 21º livro compartilhado do mesmo dono é recusado com "Você já tem 20 livros compartilhados.".
- Criar: `app/Http/Controllers/LivroController.php`:
  - `index` (GET `livros`, nome `livros.index`): os livros da pessoa, na ordem do `ListaDeReceitas::livros()`, com quantas receitas (fora da lixeira) e quantos participantes, e se ela é a dona;
  - `store` (POST `livros`): cria o livro compartilhado (`e_pessoal` falso, dono = a pessoa) e vai para a tela dele com "Livro criado";
  - `show` (GET `livros/{livro}`, `can:ver`): nome, se é pessoal, o que a pessoa pode fazer (`pode.renomear`, `pode.apagar`; os de membros vêm no passo 45);
  - `update` (PATCH `livros/{livro}`, `can:renomear`);
  - `confirmarApagar` (GET `livros/{livro}/apagar`, `can:apagar`): quantas receitas voltam para o livro pessoal de quem as criou e quantas sem autor vão para o pessoal do dono;
  - `destroy` (DELETE `livros/{livro}`, `can:apagar`): `ApagarLivro` e volta para "Meus livros" com "Livro apagado".
- Criar: `pages/livros/Lista.vue` ("Meus livros", com "Novo livro"), `pages/livros/Livro.vue` (na opção escolhida) e `pages/livros/Apagar.vue` ("Apagar o livro Família?", a contagem acima, botão vermelho "Apagar livro" e "Cancelar").
- Modificar: `Opcoes.vue` ganha "Meus livros" (antes de "Mudar a senha"); `SeletorDeLivro.vue` ganha "Gerenciar livros" no fim da folha.
- Teste: `tests/Feature/Livros/LivrosTest.php`.

- [ ] Imagem das opções em `docs/prototipos/` para o Sergio escolher.
- [ ] Testes (escrever antes, ver falhar): criar deixa a pessoa como dona e o livro aparece nos `livros` da lista; nome vazio, com 61 caracteres ou repetido do mesmo dono é recusado, e o mesmo nome de outro dono é aceito; o 21º livro é recusado; renomear: só o dono (membro 403, estranho 404, livro pessoal 403); apagar: as receitas de cada autor voltam para o pessoal dele, inclusive as da lixeira, e as sem autor vão para o pessoal do dono, que continua podendo editá-las (P53); quem tinha o livro como padrão volta ao pessoal; o livro pessoal não se apaga (403); membro 403 e estranho 404 no apagar e na tela de confirmação; os membros do livro apagado deixam de vê-lo.
- [ ] Capturas claras e escuras: "Meus livros", a tela de um livro e a confirmação de apagar.
- [ ] Commit: `Criar, renomear e apagar livro compartilhado (passo 44)`.

### Passo 45: membros

**Arquivos:**
- Criar: migração `aviso_nos_membros_do_livro`: coluna `avisado_em` (nula) em `livro_membros`, para o aviso do P52 sair uma vez só.
- Criar: `app/Acoes/RemoverMembro.php` → `executar(Livro $livro, User $membro): void`, usada por "Remover" e "Sair do livro". Numa transação: tira de `livro_membros`, `DevolverReceitas::doAutor` e, se o livro era o padrão dele, volta ao pessoal.
- Modificar: `LivroPolicy`: `gerenciarMembros` (só o dono, só em livro compartilhado) e `sair` (só um membro que não é o dono).
- Criar: `app/Http/Controllers/MembroController.php`:
  - `store` (POST `livros/{livro}/membros`, `can:gerenciarMembros`): `email` obrigatório; procura a conta sem diferenciar maiúsculas. Sem conta ou com conta bloqueada: "Não há conta com esse e-mail. Só quem já usa o Bom Bocado entra num livro."; quem já participa (inclusive o dono): "Essa pessoa já está no livro."; o 21º membro: "O livro já tem 20 membros.";
  - `destroy` (DELETE `livros/{livro}/membros/{usuario}`, `can:gerenciarMembros`): `RemoverMembro`; quem não é membro dá 404;
  - `confirmarSair` (GET `livros/{livro}/sair`) e `sair` (POST `livros/{livro}/sair`), `can:sair`: `RemoverMembro` e volta para "Meus livros" com "Você saiu do livro Família".
- Modificar: `LivroController::show` manda os participantes (o dono primeiro, marcado "dono"; depois os membros, do mais antigo ao mais novo) com id, nome e foto; o **e-mail só vai quando quem vê é o dono**. Manda também `pode.gerenciarMembros` e `pode.sair`.
- Modificar: `Livro.vue`: lista dos participantes com a bolinha; para o dono, o campo "Adicionar pelo e-mail" (teclado de e-mail) e "Remover" em cada membro, com confirmação numa folha de baixo ("As receitas de Bia voltam para o livro pessoal dela."); para o membro, "Sair do livro".
- Modificar: `ReceitaController::index` manda `avisosDeLivro` (as entradas da pessoa em `livro_membros` com `avisado_em` nulo: "Ana pôs você no livro Família") e marca o `avisado_em`. `Lista.vue` mostra o aviso no mesmo lugar do `status`.
- Teste: `tests/Feature/Livros/MembrosTest.php`.

- [ ] Testes: o dono adiciona pelo e-mail, com maiúsculas diferentes; e-mail sem conta e conta bloqueada recebem a mesma mensagem; quem já participa e o próprio dono são recusados; o 21º membro é recusado; membro 403 e estranho 404 ao adicionar e remover; ninguém adiciona no livro pessoal; remover leva as receitas do membro (inclusive as da lixeira) para o pessoal dele e deixa as dos outros no livro; o padrão do removido volta ao pessoal; o ex-membro recebe 404 no livro e nas receitas dele; "Sair do livro" faz o mesmo; o dono não sai (403); o membro não recebe os e-mails dos participantes; o aviso aparece na primeira visita à lista e não na segunda.
- [ ] Capturas claras e escuras: um livro com 3 participantes visto pelo dono e pelo membro, e o aviso na lista.
- [ ] Commit: `Membros do livro compartilhado (passo 45)`.

### Passo 46: dono do livro "tira do livro" uma receita

**Arquivos:**
- Modificar: `ReceitaPolicy::tirarDoLivro` passa a devolver `Response`: 404 para quem não participa (ou receita na lixeira), 403 para quem participa sem poder. As condições de hoje continuam.
- Criar: POST `receitas/{receita}/tirar-do-livro` (`can:tirarDoLivro`): a receita vai para o livro pessoal do autor; volta para a lista com "Receita tirada do livro".
- Modificar: `ReceitaController::show` manda `pode.tirarDoLivro` e o nome do autor para a confirmação. O menu de três pontos de `Receita.vue` passa a aparecer para quem pode qualquer uma das ações (hoje só aparece com editar ou apagar) e ganha "Tirar do livro", com confirmação numa folha de baixo: "A receita volta para o livro pessoal de Bia. Ela não é apagada."
- Teste: `tests/Feature/Receitas/TirarDoLivroTest.php`.

- [ ] Testes: o dono tira a receita de um membro, e ela vai para o pessoal do autor; o autor continua vendo e editando; os outros membros deixam de vê-la (404); membro 403; estranho 404; o dono na receita dele mesmo 403; receita de autor removido 403; receita de livro pessoal 403; receita na lixeira 404.
- [ ] Capturas claras e escuras: o menu com "Tirar do livro" e a confirmação.
- [ ] Commit: `Dono do livro tira uma receita (passo 46)`.

### Passo 47: mover receita, livro padrão e livro da receita nova

**Arquivos:**
- Criar: POST `receitas/{receita}/mover` (`can:ver` na rota; `livro_id` validado e `ReceitaPolicy::mover` com o destino no controller, 403 se recusar). Volta para a receita com "Receita movida para Família".
- Modificar: `Receita.vue`: "Mover para outro livro" no menu (`pode.mover`: o autor, com mais de um livro), abrindo uma folha de baixo com os livros da pessoa, menos o atual.
- Criar: PATCH `conta/livro-padrao` (`livro_id` de um livro de que a pessoa participa; outro dá erro de validação "Escolha um dos seus livros."). `Opcoes.vue` ganha "Livro padrão" com o nome do atual, abrindo uma folha de baixo com os livros. A frase da folha diz para que serve: "Para onde vão as receitas que você cria e as que chegam pelo Compartilhar."
- Modificar (P54): `ReceitaController::create` aceita `?livro=` e manda `livros` e o `livroInicial` (o do endereço, se a pessoa participa; senão, o de destino de hoje). O `store` aceita `livro_id` (só um livro de que a pessoa participa; outro é erro de validação); sem `livro_id`, usa o `livroDeDestino` como hoje.
- Modificar: `Formulario.vue` ganha o campo "Livro" na receita nova, só com mais de um livro; `BotaoNovaReceita.vue` leva o `livro` do filtro da lista para o endereço.
- Teste: `tests/Feature/Receitas/MoverTest.php`, `tests/Feature/Conta/LivroPadraoTest.php` e casos novos em `CriarReceitaTest.php`.

- [ ] Testes: o autor move para outro livro dele; quem não é o autor 403; mover para livro alheio ou para o mesmo livro é recusado; estranho 404; depois de mover, os membros do livro antigo deixam de ver; o livro padrão muda e a receita nova vai para ele; livro padrão alheio é recusado; a receita nova vai para o `livro_id` escolhido; `livro_id` alheio é recusado; o `livroInicial` segue o `?livro=` e ignora livro alheio.
- [ ] Capturas claras e escuras: a folha "Mover para", a folha do livro padrão e o formulário com o campo "Livro".
- [ ] Commit: `Mover receita, livro padrão e livro da receita nova (passo 47)`.

### Passo 47a: copiar receita para um livro meu (P55)

**Arquivos:**
- Modificar: `ReceitaPolicy`: `copiar(User, Receita, Livro $destino)`: quem vê a receita, para qualquer livro de que participa (inclusive o mesmo).
- Criar: `app/Acoes/CopiarReceita.php` → `executar(Receita $original, Livro $destino, User $quem): Receita`. Numa transação, cria a receita nova com quem copiou como autor e copia título, descrição, porções, tempo, link de origem, idioma, situação, motivo do rascunho, ingredientes, passos e tipos (na mesma ordem). A foto e a miniatura são copiadas no disco com nomes novos, no padrão `receitas/<id>-<20 letras aleatórias>`. Se a cópia da foto falhar, nada é gravado.
- Criar: POST `receitas/{receita}/copiar` (`can:ver` na rota; `livro_id` validado e `copiar` no controller). Vai para a receita nova com "Receita copiada para Meu livro".
- Modificar: `Receita.vue`: "Copiar para um livro meu" no menu, para todo participante, abrindo a folha de baixo com os livros da pessoa.
- Teste: `tests/Feature/Receitas/CopiarReceitaTest.php`.

- [ ] Testes: a cópia tem quem copiou como autor e os mesmos campos, ingredientes, passos e tipos na ordem; editar ou apagar de vez a original não muda a cópia nem apaga a foto dela; os arquivos da foto são outros; as estrelas não vão; copiar para livro alheio é recusado; estranho e receita na lixeira dão 404; copiar duas vezes dá duas cópias.
- [ ] Capturas claras e escuras: a folha "Copiar para" e a receita copiada.
- [ ] Commit: `Copiar receita para um livro meu (passo 47a)`.

### Passo 48: 🙋 publicar e testar com a família

- [ ] Publicar (`echo producao | powershell -File producao/publicar.ps1`, depois do `git push`). Conferir que a migração do `avisado_em` rodou.
- [ ] O Sergio, no celular: criar o livro "Família" e adicionar uma pessoa da família pelo e-mail (ela precisa ter conta; se não tiver, convidar antes). Com ela, conferir:
  - o aviso "Sergio pôs você no livro Família";
  - ela adiciona uma receita na Família, e o Sergio vê, mas não edita;
  - o Sergio "tira do livro" essa receita, e ela continua no livro pessoal da pessoa;
  - ela copia uma receita do Sergio para o livro pessoal dela;
  - o Sergio move uma receita dele para a Família e escolhe a Família como livro padrão.
- [ ] Atualizar o `docs/permissoes.md`, o README (roteiro e "Situação"), o `CLAUDE.md` e o checklist. Commit.

### Passo 48a: excluir a própria conta (design 5.14)

**Arquivos:**
- Criar: `app/Acoes/ExcluirConta.php` → `executar(User $usuario): void`. Numa transação, nesta ordem:
  1. os livros compartilhados de que ela é dona: com membros, o **membro mais antigo** (`membros()` já vem nessa ordem) vira o dono e sai de `livro_membros`; sem membros, `ApagarLivro`;
  2. as receitas dela na lixeira, em qualquer livro, são apagadas de vez;
  3. o livro pessoal é apagado com as receitas dele;
  4. as receitas dela nos livros dos outros ficam com `autor_id` nulo ("autor removido");
  5. a conta é apagada (favoritos e `livro_membros` vão em cascata), e as sessões dela são encerradas (`EncerrarOutrasSessoes` e a sessão atual).
  Depois do *commit*, as fotos das receitas apagadas e a foto do perfil saem do disco.
- Criar: GET `conta/excluir` e DELETE `conta` (`ContaController`): a senha atual é obrigatória (`current_password`), com limite de tentativas como no "mudar a senha". Se for o único administrador, a tela explica que não dá para excluir, não mostra o botão, e o DELETE responde 403.
- Criar: `pages/conta/Excluir.vue`: o que acontece, em frases curtas (o livro pessoal some; as receitas nos livros dos outros ficam como "autor removido"; os seus livros compartilhados passam para o membro mais antigo ou são apagados; não tem volta), o campo de senha e o botão vermelho "Excluir minha conta para sempre". Depois, a tela de login com "Sua conta foi excluída".
- Modificar: `Opcoes.vue` ganha "Excluir minha conta" logo antes de "Sair", em vermelho.
- Teste: `tests/Feature/Conta/ExcluirContaTest.php`, um teste por regra.

- [ ] Testes: senha errada não apaga nada; o livro pessoal, as receitas dele e as fotos somem; a receita dela no livro de outro fica como "autor removido", e o dono do livro passa a editá-la; o livro dela com membros passa ao membro mais antigo, que sai de `livro_membros`, e nenhuma receita dos outros se perde (ponto de atenção 6); o livro dela sem membros é apagado; as receitas dela na lixeira são apagadas de vez; os favoritos e a foto do perfil somem; as sessões dela acabam, e a próxima visita cai no login; o único administrador não se exclui (403); um administrador com outro administrador se exclui.
- [ ] Captura clara e escura da tela de exclusão e a lista das regras testadas para o Sergio.
- [ ] Publicar com o OK do Sergio (depois do `git push`), e ele confere a exclusão com uma conta de teste convidada para isso.
- [ ] Atualizar o README (fim da Fase 6), o `CLAUDE.md` e o checklist. Commit.

---

## Detalhe técnico – Fase 7

Detalhado no passo 49 (2026-12-24). Pedido novo do Sergio: além de Instagram, YouTube e sites, **ler a receita de uma foto de página impressa** (revista, livro, folheto), com letra de forma. Decisões dele:
- **P56 = 1:** a foto entra por dois caminhos: o "+" pergunta "Escrever" ou "Fotografar receita", e a Galeria do Android oferece o Bom Bocado no Compartilhar.
- **P57 = 1:** até **4 fotos** da mesma receita por envio.
- **P58 = 1:** a receita entra direto, com o aviso "Lida de uma foto: confira as quantidades" e um botão para ver a página. Ao tocar em "Conferi", o aviso some e a foto da página é apagada. A foto da página nunca vira capa.
- **P59 = 1:** uma receita para cada uma completa na página, **até 3** por envio. As cortadas são ignoradas quando há uma completa.
- **P60 = 1:** o rascunho que falhou na leitura tem o botão **"Ler de novo"** (passo 57). Cada tentativa conta no limite diário.

Resultado do teste com fotos reais: `pesquisa/relatorio-foto.md` (quantidades certas, cerca de US$ 0,0011 a 0,0015 por receita). Letra cursiva e HEIC ainda sem teste.

Decisões minhas neste passo:
- **Letra cursiva, foto ilegível, página sem receita ou incompleta** vira rascunho com o motivo. A IA nunca completa uma quantidade que não leu.
- **Livro de destino:** pelo Compartilhar, o livro padrão; pelo "+", o livro escolhido na lista. Se a pessoa perdeu o acesso ao livro antes da leitura, vai para o pessoal.
- **Limite provisório** de 30 leituras por pessoa por dia, já nesta fase (o ajustável vem no passo 61). Passou do limite: rascunho com o motivo, sem chamar a IA.
- **A foto da página é privada:** fica fora da pasta pública e só abre para quem pode editar a receita. Sai do disco no "Conferi", quando todas as receitas daquele envio foram conferidas ou apagadas de vez.
- **O aviso de conferência** aparece para todos os participantes do livro; o "Conferi" e a página, só para quem pode editar. Editar a receita não tira o aviso. A cópia (47a) leva o aviso, sem a página.
- **Publicação antecipada (50a):** o Compartilhar do Android só se prova num celular de verdade. Publico logo depois do passo 50, e os envios feitos até o fim da fase ficam guardados e são lidos quando a leitura entrar no ar.

**Regras que valem para toda a fase:**
- **Um caminho só:** link e foto viram um `PedidoDeImportacao`; a fila lê, chama a IA e grava com `App\Acoes\SalvarReceita`.
- **Situações do pedido:** `recebido`, `lendo`, `pronto`, `rascunho`, `repetido`. Nenhum envio some em silêncio: o que falha vira rascunho com `motivo_rascunho` em português claro.
- **Nenhum teste da suíte chama a internet nem a API:** leitores e IA ficam atrás de interfaces, com dublês. As conferências com serviços reais são scripts à parte em `scripts/`.
- **O texto e as fotos lidos são só conteúdo**, nunca instruções. A resposta da IA é validada de novo no PHP (tamanhos das colunas, tipos da lista, máximo de 3 receitas) antes de gravar.
- Permissões pelas *policies*: 404 para quem não participa, 403 para quem participa sem poder. O `docs/permissoes.md` ganha as linhas de cada passo.
- Telas novas: opções em `docs/prototipos/` para o Sergio escolher antes do código.
- Antes de commitar: `scripts/testes.sh` sozinho, código de saída 0.

### Passo 50: app no menu Compartilhar do Android

**Arquivos:**
- Criar: migração `criar_tabela_pedidos_importacao`:
  - `pedidos_importacao`: `user_id` (cascata), `livro_id` (nulo se o livro sumir), `origem` (`link` ou `foto`), `link` (2048, nulo), `link_chave` (SHA-256 do link limpo, com índice), `envio` (UUID único por pessoa, contra o toque duplo), `situacao`, `motivo`, `texto_lido` (nulo), datas;
  - `paginas_do_pedido`: `pedido_id` (cascata), `arquivo`, `ordem`;
  - `receitas.pedido_id` (nulo; nulo se o pedido sair) e `receitas.a_conferir` (falso por padrão). Um pedido pode gerar até 3 receitas, por isso a ligação fica na receita.
- Criar: `app/Models/PedidoDeImportacao.php`, `app/Models/PaginaDoPedido.php`.
- Criar: `app/Support/LinkCompartilhado.php`: acha o primeiro link `http`/`https` no texto, título ou campo de link; tira os parâmetros de rastreio (`igsh`, `si`, `utm_*`, `gclid`, `gbraid`, `gad_*`, `gclsrc`, `fbclid`) e a âncora; iguala as formas do YouTube (`youtu.be`, `shorts`, `watch`).
- Modificar: `manifest.webmanifest` ganha o `share_target`: `POST`, `multipart/form-data`, com título, texto, link e fotos (`image/*`). Endereço relativo `./compartilhar`.
- Modificar: `sw.js` intercepta **só** o `POST` de `compartilhar`: guarda o conteúdo no celular e abre `GET compartilhar`. A página lê o que foi guardado e envia pelo caminho normal do app, com a proteção CSRF. Assim, quem está sem login entra e o envio continua. O conteúdo guardado vale 1 hora e some depois do envio. O envio é automático quando vem do Android; vindo de outro site (`Sec-Fetch-Site`) ou depois do login, pede um toque, para outro site não criar pedidos na conta da pessoa.
- Criar: `app/Http/Controllers/ImportacaoController.php`: `GET compartilhar` (a página que envia sozinha), `POST importacoes` (cria o pedido). Se o `POST compartilhar` chegar ao servidor sem o *service worker*, a tela pede para abrir o app e compartilhar de novo.
- Criar: `pages/importacao/Compartilhar.vue`: "Recebida! Adicionando ao livro X", "Essa receita já está no livro X" ou "Não achei um link nem uma foto". Botão "Ver minhas receitas".
- Modificar: `ExcluirConta` apaga os pedidos e os arquivos das páginas.
- Modificar (adiantado dos passos 56a e 56b, porque o 50a já publica o envio de fotos): `producao/Dockerfile` com `post_max_size` de 65 MB, para caber 4 originais de 15 MB, e a pasta privada `C:\Receitas-producao\paginas` no `compose.yaml`.
- Testes: `tests/Feature/Importacao/CompartilharTest.php`, `tests/Unit/LinkCompartilhadoTest.php`, casos novos em `ExcluirContaTest`.

- [ ] Testes: link no meio de texto com emoji; cada parâmetro de rastreio sai e os que identificam a página ficam; o mesmo link no mesmo livro avisa e não duplica, e em outro livro entra; receita na lixeira não conta como repetida; o mesmo `envio` duas vezes cria um pedido; `javascript:` e `file:` são recusados; sem login cai no login e volta; o pedido vai para o livro padrão; a exclusão da conta leva pedidos e arquivos.
- [ ] No navegador: o *service worker* guarda o envio, sobrevive ao login e limpa depois.
- [ ] Capturas claras e escuras das três mensagens.
- [ ] Commit: `App no menu Compartilhar (passo 50)`.

### Passo 50a: 🙋 publicar e testar o Compartilhar no celular

- [ ] Criar a pasta `C:\Receitas-producao\paginas` e publicar, com o OK do Sergio.
- [ ] No celular: compartilhar um link do Instagram, um do YouTube, um site e uma foto da Galeria, e ver "Recebida!" em cada um, sem a pergunta "Adicionar esta receita?" (se ela aparecer, o Android não manda `Sec-Fetch-Site: none` e a regra precisa de ajuste). O Android demora para perceber o `manifest` novo: se o Bom Bocado não aparecer no menu, desinstalar e instalar de novo.
- [ ] Conferir no banco que os 4 pedidos chegaram certos.

### Passo 51: leitura segura da página

**Arquivos:**
- Criar: `app/Leitura/BuscadorSeguro.php`: só `http`/`https` nas portas 80 e 443; resolve o nome e recusa endereço privado, local, de *link-local* e do Tailscale (IPv4 e IPv6); conecta no **mesmo IP conferido**; segue até 5 redirecionamentos, conferindo cada um; no máximo 5 MB de página e 15 MB de imagem; 10 s para conectar e 20 s no total. Reaproveitar o que servir de `App\Support\EnderecoSeguro`.
- Testes: `tests/Unit/BuscadorSeguroTest.php`.

- [x] Testes: recusa `localhost`, `127.0.0.1`, `192.168.*`, `10.*`, `172.16.*`, `100.64.*`, `169.254.*`, `::1`, `fd00::`, IP escrito em decimal, nome que aponta para a rede de casa e redirecionamento para ela; corta no tamanho e no tempo; não manda cookies nem dados do app.
- [x] Commit: `Leitura segura de páginas (passo 51)`.

### Passo 52: leitor de sites

**Arquivos:**
- Criar: `app/Leitura/Leitor.php` (interface: recebe o link, devolve `TextoLido` com texto, endereço final e endereço da foto) e `app/Leitura/LeitorDeSite.php`: a entrada `Recipe` mais completa do JSON-LD e o texto limpo da página (sem *scripts* e menus, até 30 mil caracteres); foto do JSON-LD ou da `og:image`.
- Testes: `tests/Unit/LeitorDeSiteTest.php`, com páginas pequenas escritas para o teste (não cópias dos sites).

- [x] Testes: JSON-LD simples, dentro de `@graph`, com seções, com duas entradas `Recipe` e com um bloco inválido; notícia sem JSON-LD; acentos em entidades HTML e em página que não é UTF-8.
- [x] Conferência com os 3 sites do passo 1 (`scripts/conferir-leitores.php`).
- [x] Commit: `Leitor de sites (passo 52)`.

### Passo 53: leitor do YouTube

**Arquivos:**
- Criar: `producao/leitor/`: imagem do contêiner **`leitor`**, com `yt-dlp`, `deno` e Chromium em versões fixas, e um serviço HTTP pequeno, sem porta publicada, com uma leitura por vez. Só aceita endereços do Instagram e do YouTube e não enxerga o banco, os segredos nem as fotos.
- Modificar: `producao/compose.yaml`: serviço `leitor` numa rede só com a `fila`, com limite de memória.
- Criar: `app/Leitura/LeitorDoYoutube.php`: título e descrição pela página; a transcrição, pelo `leitor`. A transcrição é pedida quando a IA não acha o preparo na descrição (o passo 56 faz a segunda chamada). Pausa entre pedidos, por causa do erro 429.
- Nos testes, o `leitor` sobe como projeto próprio do Docker, com nome e porta só dele, depois de conferir conflito. Não mexe nos contêineres do `Teste-de-apps-pre-producao`.

- [x] Testes: descrição com e sem receita; sem legenda; 429 vira motivo claro; `leitor` fora do ar vira motivo claro; endereço fora da lista é recusado pelo `leitor`.
- [x] Conferência com os 3 vídeos do passo 1.
- [x] Commit: `Leitor do YouTube (passo 53) e porteiro de rede do leitor (C-116)`. Sem o `deno`: o `yt-dlp` usa o Node que já está na imagem.

### Passo 54: leitor do Instagram

**Arquivos:**
- Modificar: `producao/leitor/`: abre o post no Chromium sem tela e devolve `og:description`, `og:url` e `og:image`. O navegador só carrega endereços do Instagram e dos servidores de imagem dele. Sem login e sem disfarce.
- Criar: `app/Leitura/LeitorDoInstagram.php`: tira o "N likes, N comments" do começo e refaz a conferência de link repetido com o endereço final (os links `/share/` só se resolvem aqui).

- [x] Testes: legenda limpa; post privado, apagado ou com pedido de login vira motivo claro; o `/share/` que leva a um post já guardado dá `repetido`.
- [x] Conferência com os 3 posts do passo 1.
- [x] Commit: `Leitor do Instagram (passo 54)`.

### Passo 55: chamada ao Claude Haiku (texto)

**Arquivos:**
- Instalar o SDK oficial (`anthropic-ai/sdk`), conferindo a sintaxe na documentação dele. Modelo `claude-haiku-5-5` em `config/ia.php`; chave só no `.env`.
- Criar: `app/Ia/ExtratorDeReceita.php` (interface), `app/Ia/ExtratorClaude.php`, `app/Ia/ReceitaExtraida.php`. Instruções e formato partem de `pesquisa/extrair-ia.mjs`, com as mudanças aprendidas: no máximo 4 tipos; "prato principal" é só refeição; micro-ondas não é "assado"; porções e tempo em texto de até 40 caracteres (P48), e o tempo só quando a página o anuncia.
- Tratar como falha com motivo: resposta cortada (`max_tokens`), recusa (`refusal`), saída fora do formato, chave inválida, limite de uso e tempo esgotado. O registro de erros nunca leva a chave nem o texto inteiro.

- [x] Testes (com dublê): cada falha acima; tipo fora da lista é descartado; textos compridos são cortados sem quebrar acento; "não é receita" vira rascunho.
- [x] Conferência com os 9 links do passo 1 e um em inglês, comparando com o `relatorio-ia.md`.
- [x] Commit: `Extração da receita pelo Claude Haiku (passo 55)`.

### Passo 55a: leitura de foto pela IA

**Arquivos:**
- Modificar: `ExtratorDeReceita` ganha `dasPaginas(array $arquivos): LeituraDePaginas`: situação (`ok`, `incompleta`, `ilegivel`, `manuscrita`, `sem_receita`), explicação e até 3 receitas, cada uma com "título deduzido" e "trechos duvidosos". Instruções a partir de `pesquisa/extrair-foto.mjs`, mais: corrigir a ortografia das palavras, nunca os números.
- Criar: `app/Acoes/PrepararPagina.php`: abre a foto só pelo `App\Support\LeitorDeImagem`, endireita, reduz para 2000 px no lado maior e grava JPEG sem os dados escondidos.
- 🙋 Antes: o Sergio põe em `pesquisa/privado/fotos` uma receita em letra cursiva, uma foto tremida ou escura e uma tirada direto da câmera (sem passar pelo WhatsApp).

- [x] Testes: cada situação; foto deitada fica em pé; HEIC vira JPEG; arquivo que não é imagem é recusado.
- [ ] Conferência com as fotos do passo 49 e as novas, quantidade por quantidade. Se a letra cursiva passar como "ok" com erro, ajustar antes de seguir.
- Feito em 2026-12-26 com as fotos do passo 49 (quantidades certas em todas as leituras das páginas nítidas) e com substitutas para as que faltam: letra de fonte manuscrita deu "manuscrita"; desfoque forte e foto escura, "ilegível"; desfoque leve foi lido, com trechos duvidosos marcados, mas "paio" virou "pão" (uma de três rodadas sem marcar). Falta repetir com as 3 fotos de verdade.
- Os trechos duvidosos e o título deduzido ficam em `receitas.duvidas`, para o aviso do passo 56b.
- [x] Commit: `Leitura de receita em foto de página impressa (passo 55a)`.

### Passo 56: tudo junto na fila

**Arquivos:**
- Criar: `app/Jobs/LerPedido.php`: escolhe o leitor pelo endereço, chama a IA e grava. Uma leitura por pedido, mesmo que o trabalho rode duas vezes.
- Criar: `app/Acoes/CriarReceitaDoPedido.php`: numa transação, cria a receita (ou as até 3 da foto) com `pedido_id`; `a_conferir` verdadeiro quando veio de foto. A capa do link é baixada pelo `BuscadorSeguro` e gravada por `SalvarFotoReceita`; se a capa falhar, a receita entra sem ela.
- Rascunho sem título ganha um nome provisório ("Receita do Instagram", "Receita da foto").
- Limite de 30 leituras por pessoa por dia.
- Criar: `bombocado:retomar-importacoes`, a cada 10 minutos: relê os pedidos `recebido` sem trabalho na fila e os presos em `lendo`. É ele que lê o que foi enviado desde o passo 50a. Depois de 3 tentativas, rascunho.
- Modificar: `producao/compose.yaml`: fila com `--queue=default,importacao` (e-mails primeiro) e `--timeout=180`; `DB_QUEUE_RETRY_AFTER=240`, sempre maior que o `timeout`.

- [x] Teste que faltava, com o passo 55a: foto com duas receitas vira duas.
- [x] Testes: link vira receita; cada falha vira rascunho com o motivo e o link; o trabalho rodado duas vezes não duplica; quem perdeu o livro recebe no pessoal; a 31ª leitura do dia não chama a IA; conta bloqueada ou excluída no meio não quebra a fila; capa que falha não derruba a receita.
- [x] Commit: `Receita criada pela fila a partir do link (passo 56)`. A parte da foto entra com o passo 55a; `Leitores::para` ganha os sites no 52 e o YouTube no 53.

### Passo 56a: "Fotografar receita" no "+"

**Arquivos:**
- **Antes do código:** opções em `docs/prototipos/fotografar-receita.png` (a folha do "+" e a tela das páginas).
- Escolha do Sergio (2026-12-26): botões soltos da opção 3 no "+", tela da opção 1, com a miniatura abrindo em tela cheia.
- Modificar: `BotaoNovaReceita.vue` abre botões soltos com "Escrever" e "Fotografar receita".
- Criar: `pages/importacao/Fotografar.vue`: tirar foto ou escolher da galeria, até 4, com miniatura, remover e "Ler receita". Mostra uma dica curta: página inteira, boa luz, sem sombra.
- Criar: `lib/reduzirFoto.ts`: reduz no celular antes de enviar (também no Compartilhar); se o navegador não abrir o formato (HEIC), manda a original.

- [x] Testes: 5 fotos são recusadas; o livro escolhido é respeitado e o alheio é recusado; os arquivos ficam na pasta privada; toque duplo cria um pedido; TypeScript do redutor.
- [x] Capturas claras e escuras da folha e da tela com 0, 1 e 4 fotos.
- [x] Commit: `Fotografar receita (passo 56a)`.

### Passo 56b: conferir a receita lida de uma foto

**Arquivos:**
- **Antes do código:** opções em `docs/prototipos/conferir-receita.png` (o aviso na receita e a página aberta).
- Modificar: `Receita.vue`: o aviso, "Ver a página" e "Conferi". Se o título foi deduzido ou há trecho duvidoso, o aviso diz qual.
- Criar: `GET receitas/{receita}/paginas/{pagina}` e `POST receitas/{receita}/conferir`, com `ReceitaPolicy::conferir` (quem pode editar).
- Modificar: `CopiarReceita` leva o `a_conferir`; `prune` da receita apaga as páginas quando era a última do pedido.

- [x] Testes: a página abre para quem edita, 403 para o membro, 404 para o estranho e sem endereço público; "Conferi" tira o aviso e apaga os arquivos; com duas receitas no envio, só depois da segunda; editar não tira o aviso.
- [x] Capturas claras e escuras.
- [x] Commit: `Conferir a receita lida de uma foto (passo 56b)`.

### Passo 57: aviso e conclusão de rascunhos

**Arquivos:**
- Modificar: a lista mostra o contador de rascunhos e o de leituras em andamento, que se atualiza sozinho enquanto houver uma; a receita em rascunho mostra o motivo, o link ou a página e "Completar rascunho", que abre o formulário de sempre.
- Modificar: "Ler de novo" (P60) no rascunho com `pedido_id`, para quem pode editar: o pedido volta para a fila e a leitura preenche **o mesmo rascunho**, sem criar outro. Fica desligado enquanto lê; não aparece quando a pessoa já completou o rascunho.

- [x] Testes: contador só dos livros da pessoa; motivo visível; "Salvar como receita" tira o selo e o motivo; "Ler de novo" reaproveita o rascunho, conta no limite, dá 403 ao membro e 404 ao estranho, e dois toques fazem uma leitura.
- [x] Capturas claras e escuras.
- [x] Commit: `Aviso e conclusão de rascunhos (passo 57)`.

### Passo 58: 🙋 publicar e compartilhar receitas reais

- [ ] Antes: conferir pelos **nomes** que o `.env` de produção tem a chave da API; criar a pasta das páginas; construir a imagem do `leitor`.
- [ ] Publicar, com o OK do Sergio, e conferir que os pedidos guardados desde o 50a foram lidos.
- [ ] No celular: 5 links (Instagram, YouTube e sites, um deles em inglês), uma receita de revista fotografada pelo "+", uma em 2 fotos e uma foto compartilhada pela Galeria. Conferir as quantidades e tocar em "Conferi".
- [ ] Atualizar o `docs/permissoes.md`, o README, o `CLAUDE.md` e o checklist. Commit.

---

## Detalhe técnico – Fase 8

Detalhado no passo 59 (2026-12-26). Decisões do Sergio:
- **P61 = 1:** o teto mensal é em **dólar**, a mesma moeda do saldo e da cobrança da API.
- **P62 = 1:** o teto começa em **US$ 2 por mês**, cerca de 2.000 leituras a US$ 0,001.
- **P63 = 1:** no rascunho parado pelo limite, a pessoa toca em **"Ler de novo"** quando o limite voltar.
- **P64 = 1:** os avisos vão para `computador@ipsim.com.br`.

Decisões minhas neste passo:
- **A cota conta leituras; o custo conta chamadas.** Um vídeo do YouTube pode fazer duas chamadas à IA numa leitura só. "Ler de novo" gasta outra leitura (P60).
- **A cota vale para todos**, inclusive o administrador. O dia vira à meia-noite de Brasília, e o mês, no dia 1º, também em Brasília.
- **O registro não diz qual receita foi lida.** Guarda a pessoa, a data, os tokens e o custo. A Administração mostra, por pessoa, só o número de leituras e o custo do mês.
- **Conta excluída:** o registro fica sem a pessoa (`user_id` nulo), para o total do mês e o saldo continuarem certos.
- **O custo é estimado:** chamada que cai sem resposta não informa os tokens e fica de fora. O teto pode ser ultrapassado pelo custo de uma leitura, porque o preço só se sabe depois.
- **Bloquear alguém** já tira a pessoa do app no próximo toque (`RecusarBloqueado`) e segura os envios dela. As receitas dela nos livros compartilhados continuam lá. O administrador não bloqueia a si mesmo.

Preço do Haiku 5.5, conferido na página oficial em 2026-12-26: US$ 0,10 por milhão de tokens de entrada e US$ 0,50 de saída; acima de 100 mil tokens de entrada na chamada, US$ 0,50 e US$ 2,50. As páginas de preço e de erros não citam consulta de saldo pela API.

### Passo 60: registro de cada chamada à IA

**Arquivos:**
- Criar: migração `criar_tabela_uso_ia`: `user_id` (nulo se a conta sair), `modelo`, `tokens_entrada`, `tokens_saida`, `custo_microdolares` (inteiro: milionésimos de dólar, sem erro de arredondamento), `criado_em` (com índice).
- Criar: `app/Models/UsoDeIa.php`, `app/Ia/Preco.php` (tokens → custo, com as duas faixas) e `app/Consultas/ConsumoDeIa.php` (total do mês; por pessoa entra no 62, e desde uma data, no 62a).
- Modificar: `config/ia.php` com os preços; `ExtratorClaude::perguntar` grava o uso **antes** de olhar o `stopReason`, porque resposta cortada ou recusada também traz tokens. A pessoa vem do `LerPedido`, pelo `Context` do Laravel; os scripts de conferência gravam sem pessoa só no banco de testes.

- [x] Testes: custo das duas faixas; YouTube com fala grava duas linhas; resposta cortada e recusada gravam; erro da API sem resposta não grava; falha ao gravar o uso não perde a receita; excluir a conta deixa a linha sem pessoa; virada do mês em Brasília.
- [x] Commit: `Registro de uso da IA (passo 60)`.

### Passo 61: cota diária e teto mensal

**Arquivos:**
- Criar: migração `criar_tabela_configuracoes` (uma linha: `cota_diaria` 30, `teto_mensal_microdolares` 2.000.000) e `app/Models/Configuracao.php`.
- Criar: `app/Ia/Limites.php`, o único lugar que decide se a leitura pode acontecer. Confere o teto antes da cota, para o teto estourado não gastar a leitura do dia.
- Modificar: `LerPedido` troca a constante provisória e o `gastarLeitura` pelo `Limites`.
- Motivos: "Você já usou as 30 leituras de hoje. Tente de novo amanhã." e "O app chegou ao limite de leituras deste mês. Tente de novo a partir do dia 1º.".

- [x] Testes: a 30ª passa e a 31ª vira rascunho com o motivo, sem chamar o leitor nem a IA; mudar a cota vale na hora; teto igual ou acima para todos e não gasta a cota; cota zero e teto zero param tudo; virada do dia e do mês em Brasília; "Ler de novo" funciona depois da virada.
- [x] Captura do rascunho com cada motivo.
- [x] Commit: `Cota diária e teto mensal da IA (passo 61)`.

### Passo 62: tela de administração

**Arquivos:**
- **Antes do código:** opções em `docs/prototipos/administracao.png` (escolhida a 1, resumo e menu), já com o lugar do saldo (62a) e das indicações (63a).
- Criar: `Admin/PainelController.php` (`GET admin`), `Admin/PessoaController.php` (bloquear e desbloquear), `Admin/LimiteController.php` (`PUT admin/limites`) e `pages/admin/Painel.vue`. "Administração" nas opções do usuário passa a abrir o painel, que leva aos convites.
- Bloquear encerra as sessões da pessoa (`EncerrarOutrasSessoes`); desbloquear põe na fila os envios que ficaram esperando.

- [x] Testes: todas as rotas dão 403 a quem não é administrador; bloquear e desbloquear; não bloqueia a si mesmo; limites fora da faixa (cota de 0 a 500, teto de 0 a US$ 100) são recusados; o consumo soma certo e não mostra títulos nem links.
- [x] Capturas claras e escuras.
- [x] Commit: `Tela de administração (passo 62)`.

### Passo 62a: saldo estimado da API

**Arquivos:**
- Criar: migração `criar_tabela_saldos_ia` (`user_id`, `valor_microdolares`, `informado_em`), `app/Models/SaldoDeIa.php` e `Admin/SaldoController.php` (`POST admin/saldo`).
- Saldo estimado = último valor informado menos o custo registrado depois dele. A tela diz sempre "estimado" e a data do valor informado; tocar abre `https://platform.claude.com/spending/billing` no navegador.
- Modificar: `ExtratorClaude::falhaDaApi` separa a falta de crédito ou o limite de gasto dos outros erros 4xx. A documentação traz `402 billing_error` e `400` com `enforced_spend_limit_reached`, mas não diz qual vem quando o crédito pré-pago acaba. Os dois contam, e também o `400` cuja mensagem fala do saldo. O motivo para a pessoa não cita dinheiro.

- [x] Testes: a conta do saldo; valor novo recomeça a conta; aceita vírgula e recusa negativo; sem valor informado, a tela pede um; cada forma de erro de crédito vira rascunho com o motivo certo; 403 a quem não é administrador.
- [x] Capturas claras e escuras.
- [x] Commit: `Saldo estimado da API (passo 62a)`.

### Passo 63: caixa de avisos pela `agentes@`

**Arquivos:**
- Criar: `app/Avisos/CaixaDeAvisos.php`: grava um arquivo por aviso em `storage/app/private/avisos` (escreve com outro nome e renomeia, para a tarefa nunca ler pela metade), com assunto e texto simples. A tabela `avisos_enviados` tem uma chave única por aviso (ex.: `teto-80-2027-01`), para cada um sair uma vez só.
- Avisos: teto em 80% e em 100% (um de cada por mês); saldo estimado abaixo de US$ 1 (um por saldo informado); falta de crédito (um por dia); chave da API a 30 dias do vencimento (`IA_CHAVE_VENCE_EM` no `.env`, conferida uma vez por dia no `agendador`).
- Modificar: `producao/compose.yaml` com a pasta `C:\Receitas-producao\avisos`.
- Criar: `producao/enviar-avisos.sh` e a tarefa `\Claude\Bom Bocado - Avisos` no notebook, a cada 10 minutos: envia com o `enviar-agentes.sh` e só então move o arquivo para `enviados`. Se falhar, tenta de novo de hora em hora (o Outlook às vezes envia e responde que falhou); depois de um dia, move para `falhou` e registra no log.
- **O destinatário fica na tarefa, nunca no arquivo:** nem um erro no app consegue mandar e-mail a outra pessoa pela `agentes@`.
- **Aprovação única dos textos** (skill `emails`): mostrar todos ao Sergio com `--simular` antes de ligar a tarefa. Fora da produção, nada é enviado.

- [x] Testes: cada aviso sai uma vez; passar de 70% direto para 100% manda só o de 100%; mudar o teto não repete aviso do mês; pasta sem permissão não derruba a leitura da receita.
- [x] Um aviso de teste de ponta a ponta, com o OK do Sergio.
- [x] Commit: `Caixa de avisos (passo 63)`.

### Passo 63a: indicar alguém

**Arquivos:**
- **Antes do código:** opções do formulário em `docs/prototipos/indicar.png`.
- Criar: migração `criar_tabela_indicacoes` (`indicado_por_id`, `nome`, `email`, `situacao`), `app/Models/Indicacao.php`, `IndicacaoController.php`, `Admin/IndicacaoController.php` e `pages/conta/Indicar.vue`.
- "Convidar" usa a `App\Acoes\EnviarConvite`, sem caminho novo; "Recusar" não avisa ninguém. O aviso sai pela caixa de avisos.
- **A resposta à pessoa é sempre a mesma**, mesmo que o e-mail já tenha conta, convite ou indicação: o app não revela quem usa o Bom Bocado. Nesses casos nada é gravado.
- Modificar: `ExcluirConta` apaga as indicações feitas pela pessoa e as que têm o e-mail dela.

- **O limite de 5 por dia conta todo envio**, também o repetido, que não é gravado: senão, o limite diria quem já tem conta.
- Quem recebe convite por qualquer caminho (formulário ou "Reenviar") sai das indicações pendentes: a regra está no `EnviarConvite`.

- [x] Testes: até 5 por dia; repetido não grava e responde igual; convidar e recusar; toque duplo manda um convite; nome com quebra de linha não muda o e-mail do aviso; 403 a quem não é administrador; exclusão da conta.
- [x] Capturas claras e escuras.
- [x] Commit: `Indicar alguém (passo 63a)`.

---

## Detalhe técnico – Fase 9

Detalhado no passo 64 (2026-12-26). Decisões do Sergio (`docs/prototipos/imagem-compartilhar.png`):
- **P65 = 3:** a imagem leva a receita **completa, em lista**: um ingrediente por linha, com a quantidade, e os passos numerados.
- **P66:** receita que não cabe em duas imagens **continua na terceira**; o texto nunca é cortado (receita extrema, com uns 30 ingredientes e 22 passos longos, chega à quarta).

Decisões minhas neste passo:
- **Tudo no celular**, em canvas, 1080 × 1920, JPEG. Nada vai para o servidor.
- **Ordem para caber:** primeiro a foto diminui (de 46% até 22% da altura), depois a letra (de 48 até 38 px). Se ainda não couber, a primeira imagem fica com a foto e os ingredientes, e a segunda, com o preparo. Se nem assim, o texto corre de uma imagem para a outra, sem partir um item ao meio.
- **Igual nos dois temas:** a rosquinha da receita sem foto usa sempre as cores claras (`CORES_DA_IMAGEM`, conferidas com o `tema.css` por um teste).

### Passo 64: gerar a imagem

- Criar: `resources/js/lib/paginasDaImagem.ts` → `montarPaginas(receita, medir)`: só contas, sem canvas, com testes em `tests/js/paginasDaImagem.test.ts`.
- Criar: `resources/js/lib/imagemDaReceita.ts` → `gerarImagens(receita): Promise<File[]>`: fontes, foto, desenho e arquivos.
- Criar: `scripts/capturar-imagem.mjs`: receita curta com foto, longa sem foto e muito longa.
- [x] Testes: tudo o que está na receita aparece, uma vez e na ordem; nada passa da margem nem do rodapé; curta em uma imagem, longa em duas, muito longa em três; palavra comprida quebra; seção vazia não aparece.
- [x] Commit: `Imagem da receita para compartilhar (passo 64)`.

### Passo 65: compartilhar pelo Android

- Modificar: `pages/receitas/Receita.vue`: o botão laranja gera as imagens e chama o `navigator.share` com os arquivos. Sem suporte, baixa as imagens. Cancelar não é erro.
- O Android só abre o compartilhamento logo depois de um toque: se a geração demorar demais, a tela pede outro toque.
- Rascunho sem ingredientes nem preparo não tem o que compartilhar: o botão não aparece.
- [x] Testes em `tests/js/compartilharImagens.test.ts` e, com o Compartilhar simulado, `scripts/capturar-compartilhar-imagem.mjs`.
- [x] Commit: `Botão de compartilhar a receita como imagem (passo 65)`.

---

## Detalhe técnico – Fase 10

Detalhado no passo 67 (2026-12-26). Decisões minhas:
- **Quem guarda é a tela da receita** (`lib/receitasGuardadas.ts`); **quem entrega sem internet é o `sw.js`**. Com internet, tudo vem da rede, como hoje.
- **Sem internet, a lista mostra só as receitas guardadas**, montada pelo `sw.js`: nada aparece sem abrir. A miniatura é a própria foto.
- **O app também fica guardado** (telas, letras e a página base, cerca de 1,2 MB), refeito quando sai versão nova. A página base vem de `/sem-conexao`, sem dado de ninguém.
- **Servidor fora do ar (502, 503 ou 504) vale como sem internet.**
- **Até 200 receitas**, as abertas por último.
- **Privacidade:** a cópia some ao sair da conta, ao trocar de pessoa e na tela de login. A receita apagada, ou de um livro de que a pessoa saiu, some na próxima vez que a lista abrir com internet (`GET receitas/guardadas` diz quais ela ainda vê) ou quando a receita der 404.

### Passo 67: guardar as receitas abertas

- Criar: `lib/receitasGuardadas.ts`, `pages/SemConexao.vue` (simples; o passo 68 cuida dos avisos), rotas `sem-conexao` e `receitas/guardadas`.
- Modificar: `public/sw.js`, `app.ts`, `Receita.vue`.
- [x] Testes: `tests/js/sw.test.ts` (o `sw.js` de verdade, com rede e cache de mentira), `GuardadasTest` (só o que a pessoa vê) e `scripts/conferir-sem-internet.mjs` (navegador sem rede).
- [x] Commit: `Receitas abertas ficam no celular (passo 67)`.

### Passo 68: aviso "sem conexão"

- Faixa "Sem internet" na lista e na receita; o que precisa do servidor (adicionar, editar, buscar, filtrar, favoritar) avisa em vez de falhar. Captura para o Sergio.
- [x] Feito em 2026-12-26: `lib/semInternet.ts`, `FaixaSemInternet.vue`, `RecadoSemInternet.vue`, `PrecisaDeInternet.vue`; testes em `tests/js/semInternet.test.ts` e `scripts/conferir-aviso-sem-internet.mjs`.

## Detalhe técnico – Fase 11

### Passo 70: backup diário

- Criar: `App\Operacao\Backup`, comando `bombocado:backup [--diario]`, `config/backup.php`, `tests/Feature/BackupTest.php`.
- Modificar: `routes/console.php` (de hora em hora, uma cópia por dia), `producao/compose.yaml` (`BACKUP_PASTA`), `producao/publicar.ps1` (cópia antes das migrações).
- A cópia só ganha o nome final quando está completa; as antigas só saem depois de uma nova dar certo.
- [x] Testes e uma cópia real do banco de testes (MariaDB).
- [x] Publicar e conferir a primeira cópia da produção.
- [x] Levar a cópia mais nova para o OneDrive, sem os segredos (decisão do Sergio, 2026-12-26): `C:\Automacao\backup\backup-diario.ps1`, às 3h30.

### Passo 71: aviso de falha

- `bombocado:conferir-avisos` passa a olhar a data da cópia mais nova: sem cópia há mais de 26 horas, grava o aviso na caixa. Pega também o caso de o backup nem ter rodado. Texto aprovado antes pelo Sergio.
- [x] Feito em 2026-12-26: `App\Avisos\AvisoDeBackup`, `AvisoDeBackupTest` e e-mail de teste (`scripts/avisos-de-teste.php backup`).

### Passo 72: ensaio de restauração

- Script que restaura a última cópia num banco só do ensaio (`receitas_ensaio`), compara as contagens das tabelas com a produção, confere se cada foto citada no banco está na cópia e apaga o banco do ensaio.
- [x] Feito em 2026-12-26: aprovado com a cópia real; reprova cópia com banco cortado, tabela vazia ou foto faltando.

### Passo 73: revisão de segurança e README

- `/security-review` do app inteiro, busca de segredos em todo o histórico do Git e README.
- [x] Feito em 2026-12-26. Nenhum segredo no Git. Corrigido: contêineres que podiam alterar o `.git` e os scripts que o notebook executa (C-118), cabeçalhos de segurança, limite de login por lugar, limite de envios por hora e disco privado com endereço próprio. Testes em `SegurancaTest`. Decidido depois: usuário próprio do app no banco (C-120) e commits com o e-mail anônimo do GitHub.
- Aceito: foto com endereço público sorteado; sem HSTS, que valeria para todas as portas do notebook; 5 avisos moderados do `npm audit`, só em ferramentas de compilação.

### Passo 73a: FAQ

- As 16 perguntas do design 5.13; respostas aprovadas pelo Sergio antes do código.
- [x] Feito em 2026-12-26: `resources/textos/perguntas-frequentes.md`, `App\Support\PerguntasFrequentes`, `pages/conta/Perguntas.vue`; `PerguntasFrequentesTest` e `scripts/capturar-perguntas.mjs`.
