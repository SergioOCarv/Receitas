<img src="sistema/public/icones/icone-192.png" alt="Ícone do Bom Bocado: uma rosquinha de chocolate mordida, sobre fundo azul" width="96" align="right">

# Bom Bocado

Um livro de receitas para o celular Android. Viu uma receita no Instagram, no YouTube ou num site? Toque em **Compartilhar → Bom Bocado** e pronto: o app lê o link, monta a receita com ingredientes e modo de preparo, escolhe os tipos (quente, gelado, assado, bebida…) e guarda no seu livro. Sem formulário e sem perguntas.

> **Situação:** em construção. No app publicado já dá para entrar por convite, escrever uma receita com foto, editar, apagar (e restaurar em até 30 dias), favoritar, buscar por nome ou ingrediente e filtrar por tipo, favoritas e rascunhos. A tela fica ligada enquanto a receita está aberta. Também dá para criar livros compartilhados e pôr neles quem já tem conta. As receitas podem mudar de livro ou ser copiadas para um livro próprio, e cada pessoa pode excluir a própria conta. Testado em celular Android. Um post do Instagram, um vídeo do YouTube ou uma página de receita mandados pelo Compartilhar do Android viram receita sozinhos, com a foto. Fotos de páginas impressas (revista, livro, folheto) também, até 4 por envio, e receitas escritas à mão, com a foto original guardada junto. A receita lida de foto chega com um aviso para conferir as quantidades, com a página aberta ao lado dos ingredientes. O botão laranja transforma a receita em imagem para mandar no WhatsApp. As receitas já abertas continuam no celular quando a internet cai, e o servidor faz um backup por dia. Falta convidar as primeiras pessoas. O andamento está no [roteiro](#roteiro) abaixo.

![Quatro telas do Bom Bocado: a lista, um sorvete de limão, uma farofa no tema escuro e a imagem para compartilhar](docs/telas/bom-bocado.png)

*Telas do app: lista de receitas, receita no tema claro, receita no tema escuro e imagem para compartilhar. As receitas são exemplos. Fotos: [Anfel Lanane](https://www.pexels.com/photo/18024092/) e [Daniel Duarte](https://www.pexels.com/photo/16976659/), no Pexels.*

## O que o app faz

- **Adiciona receitas pelo Compartilhar do Android.** Funciona com posts e reels do Instagram, vídeos e Shorts do YouTube e páginas de sites de receita.
- **Organiza sozinho.** Uma IA (Claude Haiku, da Anthropic) transforma o texto do post, a descrição do vídeo ou a página numa receita padronizada, em português, mesmo quando a original está em outro idioma.
- **Busca por nome ou ingrediente.** "frango", "leite condensado", "acucar" (sem acento também vale).
- **Filtra por tipo**, cada um com sua cor: quente, frio, gelado, assado, frito, bebida, doce, salgado, sobremesa e outros.
- **Guarda as favoritas** e deixa restaurar uma receita apagada por 30 dias.
- **Livros compartilhados.** Cada pessoa tem seu livro pessoal e pode criar livros com a família ou amigos.
- **Compartilha a receita como imagem** no formato de story, pronta para o WhatsApp ou o Instagram.
- **Abre receitas já vistas sem internet** e mantém a tela ligada enquanto você cozinha.
- **Acesso por convite.** Não há cadastro aberto: o administrador convida as pessoas.

## Como uma receita entra no livro

```mermaid
sequenceDiagram
    participant P as Pessoa (Android)
    participant A as Bom Bocado (servidor)
    participant L as Leitor de links
    participant IA as Claude Haiku
    P->>A: Compartilhar → Bom Bocado (texto com o link)
    A-->>P: "Recebida! Adicionando ao seu livro"
    A->>L: Lê o link (fila, em segundo plano)
    L-->>A: Legenda, descrição, transcrição ou página + foto
    A->>IA: Texto da receita
    IA-->>A: Receita no formato fixo (título, ingredientes, passos, tipos)
    A-->>P: Receita aparece no livro
```

Se algo der errado (post privado, vídeo sem a receita escrita, limite de uso atingido), a receita entra como **rascunho** com o link guardado, para completar à mão depois. Nada se perde.

## O que os testes mostraram

Antes de escrever o app, testamos o caminho mais arriscado com 9 receitas reais (3 do Instagram, 3 do YouTube, 3 de sites). Os relatórios completos estão em [`pesquisa/`](pesquisa/).

| Origem | Como a receita é lida |
|---|---|
| Instagram | Só abrindo o link num navegador sem tela: a legenda inteira do post vem nos metadados da página. Uma requisição simples volta sem a legenda. |
| YouTube | A descrição do vídeo costuma ter a receita. Quando tem só os ingredientes, ou quando é um Short falado, usamos a legenda automática do vídeo (via [`yt-dlp`](https://github.com/yt-dlp/yt-dlp)). |
| Sites | Sites de receita publicam os dados no padrão [schema.org/Recipe](https://schema.org/Recipe). Quando não publicam (uma notícia com receita no meio do texto, por exemplo), o texto da página vai para a IA. |

As 9 receitas foram extraídas. O custo médio foi de **US$ 0,0009 por receita** com o Claude Haiku 5.5, menos de 1 centavo de real. Mil receitas custam cerca de US$ 0,90.

## Tecnologias

| Parte | Escolha |
|---|---|
| App no celular | PWA (app web instalável pelo Chrome), com *Web Share Target* para aparecer no menu Compartilhar do Android |
| Servidor | Laravel (PHP 8.5) com Inertia e Vue 3 |
| Banco de dados | MariaDB 11.4 |
| Leitura dos links | Chromium sem tela (Instagram) e `yt-dlp` (legendas do YouTube) |
| Extração das receitas | API da Anthropic, modelo Claude Haiku 5.5, com saída estruturada |
| Hospedagem | Docker num computador de casa, publicado na internet pelo [Tailscale Funnel](https://tailscale.com/kb/1223/funnel) |

O app não funciona no iPhone: o iOS não deixa um app web aparecer no menu Compartilhar.

## Arquitetura

```mermaid
flowchart LR
    Celular["Celular Android<br/>(PWA instalado)"] -- HTTPS --> Funnel["Tailscale Funnel"]
    Funnel --> App["app<br/>Laravel + Vue"]
    App --> Banco[("banco<br/>MariaDB")]
    App --> Fila["fila<br/>(trabalhos em segundo plano)"]
    Fila --> Leitor["leitor<br/>Chromium + yt-dlp"]
    Leitor --> Porteiro["porteiro<br/>(só os sites da lista)"]
    Fila --> Claude["API da Anthropic<br/>Claude Haiku"]
    Agendador["agendador<br/>(limites e backup)"] --> Banco
```

Cada caixa é um contêiner Docker, menos o Funnel e a API da Anthropic, que são serviços externos.

## Privacidade e segurança

- **Nenhum segredo fica neste repositório.** Chaves de API, senhas do banco e do e-mail ficam em arquivos `.env` que não vão para o Git. O modelo de cada um, sem valores, está em `.env.example`.
- **O que o app guarda:** nome, e-mail, senha (com hash), foto de perfil, as receitas e suas fotos, e o registro de uso da IA (para os limites de custo).
- **Quem vê o quê:** o livro pessoal é privado. Num livro compartilhado, todos os membros veem as receitas, mas só quem criou uma receita pode editá-la ou apagá-la.
- **Excluir a conta** apaga o livro pessoal e os dados da pessoa na hora, sem precisar pedir a ninguém.
- **Leitura de links:** o servidor só abre endereços `http` e `https` públicos, nunca endereços da rede interna, e com limite de tempo e de tamanho.
- **Limites de uso:** cada pessoa tem uma cota diária de receitas lidas pela IA e outra, mensal, para as escritas à mão, e há um teto de gasto mensal para o app todo.
- **Contêineres separados:** o leitor de links abre páginas de terceiros, por isso não vê o banco, as senhas nem as fotos, e só alcança o Instagram e o YouTube. O app não consegue alterar os scripts de publicação.
- **Tentativas de senha:** errar demais bloqueia a conta por um minuto; errar em muitas contas a partir do mesmo lugar bloqueia o lugar por até 10 minutos.
- **Backup:** uma cópia diária do banco e das fotos fica guardada por 30 dias, e a mais nova vai também para fora do computador. A restauração já foi ensaiada com uma cópia de verdade ([`scripts/ensaio-restauracao.sh`](scripts/ensaio-restauracao.sh)). Quem exclui a conta some do app na hora e das cópias em até 30 dias.
- **Fotos:** o endereço de cada foto é um nome sorteado, impossível de adivinhar, mas quem recebe esse endereço consegue abrir a foto sem entrar no app.

## Rodando o projeto

Você precisa de PHP 8.5 com Composer, Node 26, um MariaDB 11.4 (ou outro banco aceito pelo Laravel) e o Imagick no PHP, que lê as fotos HEIC dos celulares.

```bash
cd sistema
composer install
cp .env.example .env            # preencha DB_HOST, DB_DATABASE, DB_USERNAME e DB_PASSWORD
php artisan key:generate
php artisan migrate
npm install && npm run build
php artisan serve               # abre em http://localhost:8000
php artisan test                # roda os testes
php artisan queue:work --queue=default,importacao   # em outro terminal: lê os links e envia os e-mails
```

A leitura de links precisa também de uma chave da API da Anthropic (`ANTHROPIC_API_KEY` no `.env`). Sites comuns são lidos pelo próprio app. O Instagram e a fala dos vídeos do YouTube dependem do contêiner `leitor`, que está em [`producao/leitor/`](producao/leitor/). Para montar tudo com Docker, veja [`producao/LEIA-ME.md`](producao/LEIA-ME.md).

Os ícones são gerados a partir dos desenhos em `sistema/resources/icone/` com `node scripts/gerar-icones.mjs` (na raiz, depois de `npm install`; usa o Microsoft Edge instalado).

Não há cadastro aberto. Crie o administrador com `php artisan bombocado:criar-admin <e-mail> <nome>` e defina a senha pelo "Esqueci a senha" da tela de login. Para isso, o envio de e-mail precisa estar configurado (campos `MAIL_*` do `.env`) e a fila rodando (`php artisan queue:work`). Depois, o administrador convida as outras pessoas pela tela de Administração.

Os testes da Fase 0 podem ser repetidos com Node 26 e uma chave da API da Anthropic. Os links do teste ficam numa pasta que não vai para o repositório, então é preciso criar o seu arquivo de links:

```bash
cd pesquisa && npm install && cd ..
node pesquisa/ler-links.mjs <arquivo com um link por linha>   # leitura sem IA
node --env-file=.env pesquisa/extrair-ia.mjs                  # extração com a IA
```

## Organização do repositório

```
docs/
  superpowers/specs/   design aprovado (o que o app faz e por quê)
  superpowers/plans/   plano de implementação, passo a passo
  prototipos/          protótipos visuais (HTML e PNG)
  telas/               telas do app, com receitas de exemplo
  CHECKLIST.md         andamento de cada passo
pesquisa/              testes de viabilidade da Fase 0 (scripts e relatórios)
sistema/               o app Laravel (a partir da Fase 1)
producao/              Docker e scripts de produção (a partir da Fase 2)
```

## Roteiro

O trabalho está dividido em 12 fases e 77 passos pequenos, cada um feito e testado antes do próximo. Detalhes em [`docs/CHECKLIST.md`](docs/CHECKLIST.md).

| Fase | O que entrega | Situação |
|---|---|---|
| 0 | Testes de viabilidade: leitura de Instagram, YouTube e sites; custo da IA; publicação pela internet | Concluída |
| 1 | Esqueleto do app, tema visual (claro e escuro), ícone e PWA | Concluída |
| 2 | Primeira publicação: o app instalável no celular | Concluída |
| 3 | Contas: login, convites, esqueci a senha, foto de perfil | Concluída |
| 4 | Receitas feitas à mão, com foto | Concluída |
| 5 | Lista, busca e filtros | Concluída |
| 6 | Livros compartilhados e exclusão de conta | Concluída |
| 7 | Adicionar receitas pelo Compartilhar do Android | Concluída |
| 8 | Limites de uso da IA, avisos e indicações | Concluída |
| 9 | Compartilhar a receita como imagem | Concluída |
| 10 | Uso sem internet | Concluída |
| 11 | Backup, revisão de segurança, perguntas frequentes e lançamento | Em andamento |

## Como o projeto é feito

O Bom Bocado é um projeto pessoal, construído com a ajuda do [Claude Code](https://claude.com/claude-code). O processo está todo no repositório:

1. Uma entrevista com perguntas e opções definiu o que o app deve fazer. O resultado é o [design](docs/superpowers/specs/2026-11-27-livro-de-receitas-design.md).
2. O visual foi escolhido entre três propostas de protótipo ([opções](docs/prototipos/visual-opcoes-A-B-C.png)) e o ícone entre três variações ([ícones](docs/prototipos/icones-bom-bocado.png)).
3. O [plano](docs/superpowers/plans/2026-11-27-bom-bocado.md) quebra o trabalho em passos de poucos minutos, para avançar nas horas vagas.
4. Os riscos foram testados antes de construir (Fase 0).

Textos, comentários e mensagens de commit são em português do Brasil.

## Licença

[PolyForm Noncommercial 1.0.0](LICENSE). Você pode usar, copiar, modificar e distribuir o código para fins não comerciais, desde que mantenha o aviso de autoria e o texto da licença (ou o link dela). O código é oferecido como está, sem garantia.

Para uso comercial, peça permissão antes, pelo meu perfil no GitHub: [SergioOCarv](https://github.com/SergioOCarv).

As versões publicadas antes de 29/12/2026, quando a licença mudou, saíram com a MIT e continuam com ela. As partes feitas por outras pessoas estão em [LICENCAS-DE-TERCEIROS.md](LICENCAS-DE-TERCEIROS.md).

A licença cobre o código deste repositório. As fotos de comida não entram nela: as dos protótipos vêm do [Unsplash](https://unsplash.com/license), as das telas do app vêm do [Pexels](https://www.pexels.com/license/), e cada uma segue a licença de lá.
