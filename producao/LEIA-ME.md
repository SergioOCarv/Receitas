# Bom Bocado em produção (notebook VPS-Claude)

O app roda no Docker do WSL2 do notebook, projeto `receitas-producao`, na porta `127.0.0.1:8095`.
Quem vem da internet entra pelo **Tailscale Funnel**: `https://vps-claude.tail263835.ts.net/` → `http://127.0.0.1:8095`.
Esta pasta só guarda os arquivos: nada é ligado sem rodar o `publicar.ps1`.

Modelo: `C:\Projetos AI\Empresas\IPSim\ERP-IPSim\producao\`.

## Contêineres

| Serviço | O que faz |
|---|---|
| `web` | Apache + PHP 8.5 com o Laravel (constrói a imagem `receitas-producao:latest`) |
| `fila` | `queue:work`: trabalhos em segundo plano (leitura de links e IA, a partir da Fase 7) |
| `agendador` | `schedule:work`: limites de uso e backup (Fases 8 e 11) |
| `banco` | MariaDB 11.4, dados no volume `dados-banco` (dentro do WSL) |
| `leitor` | Chromium sem tela que abre posts do Instagram e `yt-dlp` que lê a fala dos vídeos do YouTube. Rede sem internet, só com a `fila` e o `porteiro`; sem porta, sem banco e sem segredos |
| `porteiro` | A única saída do `leitor` para a internet: só deixa passar os sites da lista de `leitor/porteiro.mjs` (mesma imagem do `leitor`) |

A primeira publicação com o `leitor` demora mais: a imagem tem cerca de 1,3 GB.

## Pastas fora do Git (`C:\Receitas-producao\`)

| Pasta | Conteúdo |
|---|---|
| `codigo\` | clone do repositório (ninguém edita à mão: só o `publicar.ps1`) |
| `segredos\` | `.env` do app (modelo: `env.producao.exemplo`) |
| `segredos-banco\` | `compose.env` (`BANCO_SENHA_ROOT=...`), que nenhum contêiner do app enxerga |
| `fotos\` | fotos das receitas e dos perfis (`storage/app/public` do Laravel) |
| `paginas\` | fotos de páginas impressas à espera de leitura e conferência; privadas (`storage/app/private/paginas`) |
| `avisos\` | avisos ao administrador que o app acabou de gravar (`storage/app/private/avisos`) |
| `avisos-envio\` | controle do envio, fora do alcance dos contêineres: `fila`, `enviados`, `falhou` e `envios.log` |
| `tarefas\` | cópia do `enviar-avisos.sh` que o Windows executa, também fora do alcance dos contêineres |
| `backup\` | cópias do backup diário (Fase 11) |
| `publicar.log` | histórico das publicações |

## Primeira publicação

1. Crie `C:\Receitas-producao\` com as subpastas `segredos`, `segredos-banco`, `fotos`, `paginas`, `avisos` e `backup` (o `codigo` é clonado pelo script).
2. Copie `env.producao.exemplo` para `segredos\.env`. Deixe a `APP_KEY` vazia (o script gera).
3. Crie `segredos-banco\compose.env` com a linha `BANCO_SENHA_ROOT=<senha forte>` e ponha **outra** senha em `DB_PASSWORD` do `segredos\.env` (24 letras e números ou mais). O script cria o usuário do app com ela.
4. Rode `powershell -File producao\publicar.ps1 -WhatIf` para ver os passos, depois `-Primeira`.
5. Ligue o Funnel: `tailscale funnel --bg 8095`.

## Se o YouTube parar de ser lido

O YouTube muda com frequência, e o `yt-dlp` precisa acompanhar. Sinal: vários rascunhos com "não conseguiu ler a fala do vídeo".
Veja o erro com `logs --tail 50 leitor`, troque a versão e o `sha256` no `leitor/Dockerfile` e confira com
`scripts/conferir-leitor.sh <vídeo>` antes de publicar. Se aparecer `Recusado: "site:443"` no log do `porteiro`, pode faltar um site na lista
(`manifest.googlevideo.com` é normal: é o vídeo, que o app não baixa).

## Publicar uma versão nova

```
powershell -File "C:\Projetos AI\Pessoal\Receitas\producao\publicar.ps1"
```

O script pede para digitar `producao`, atualiza o código (`main`, só avanço simples), sobe os contêineres,
roda o `composer`, compila o front-end num contêiner Node descartável, migra o banco, gera os caches,
reinicia a fila e confere se `http://localhost:8095/login` (com o host do `APP_URL`) responde 200. Recusa se `codigo\` tiver mudança local.

**Parou no meio** (por exemplo, `Wsl/Service/WSAETIMEDOUT` depois de montar uma imagem): rode de novo logo em seguida, sem outro trabalho no Docker.
Os passos podem ser repetidos, e até lá a produção fica com o código novo sem os pacotes e as migrações.

## Backup

O contêiner `agendador` faz uma cópia por dia, logo depois da meia-noite, em `C:\Receitas-producao\backup\bombocado-AAAA-MM-DD-HHMMSS\`: `banco.sql.gz`, `fotos.tar.gz` e `paginas.tar.gz`. Se falhar, tenta de novo a cada hora. Ficam 30 dias (e sempre as 7 últimas). O `publicar.ps1` também faz uma cópia antes de mexer no banco e para se ela falhar.

Fazer uma agora: `wsl -d Ubuntu-24.04 -- docker exec -u www-data receitas-producao-web-1 php artisan bombocado:backup`

### Restaurar

Ensaiar antes, sem tocar na produção: `scripts/ensaio-restauracao.sh [pasta-da-cópia]` (restaura no Docker de testes, compara com a produção e apaga tudo no fim).

De verdade, dentro do WSL (`wsl -d Ubuntu-24.04`), com `C=/mnt/c/Receitas-producao/backup/bombocado-...`. **Troca o banco inteiro pelo da cópia**: faça antes um backup do estado atual.

```bash
docker stop receitas-producao-web-1 receitas-producao-fila-1 receitas-producao-agendador-1
zcat $C/banco.sql.gz | docker exec -i receitas-producao-banco-1 sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb --sandbox --local-infile=0 -uroot receitas'
tar -xzf $C/fotos.tar.gz -C /mnt/c/Receitas-producao/fotos
tar -xzf $C/paginas.tar.gz -C /mnt/c/Receitas-producao/paginas
docker start receitas-producao-web-1 receitas-producao-fila-1 receitas-producao-agendador-1
```

Em outro computador: monte a produção pela "Primeira publicação" e depois restaure. Os segredos não estão no backup: a `APP_KEY` e as senhas são criadas de novo, e a chave da API sai do console da Anthropic.

## Avisos por e-mail

O app só grava o aviso em `avisos\`. Quem envia, pela `agentes@`, é a tarefa `\Claude\Bom Bocado - Avisos`, a cada 10 minutos, com o
`enviar-avisos.sh` (precisa do Outlook aberto na tela do notebook). O destinatário fica na tarefa. Criar ou recriar (também depois de mudar o `enviar-avisos.sh`), sempre da pasta do projeto:

```
powershell -File producao\criar-tarefa-avisos.ps1 -Para <e-mail>
```

Os enviados são apagados 30 dias depois do envio; os de `falhou` ficam até alguém tirar.
Aviso que falha é tentado de hora em hora por um dia e depois vai para `avisos-envio\falhou`; o motivo fica em `avisos-envio\envios.log`. Para mandar de novo,
mova o arquivo para `avisos-envio\fila`. Trocou a chave da API: troque também o `IA_CHAVE_VENCE_EM` em `segredos\.env` e publique.

## Ver logs e reiniciar

```
wsl.exe -d Ubuntu-24.04 -- docker compose -p receitas-producao ps
wsl.exe -d Ubuntu-24.04 -- docker compose -p receitas-producao logs --tail 100 web
wsl.exe -d Ubuntu-24.04 -- docker compose -p receitas-producao logs --tail 100 fila
wsl.exe -d Ubuntu-24.04 -- docker compose -p receitas-producao restart fila
```

O log da aplicação fica em `codigo\sistema\storage\logs\`.

## Cuidados

- **HTTPS:** o Funnel entrega o app em HTTP para o contêiner. Com `APP_ENV=production` e `APP_URL` em `https://`, o app força `https` nos links (`app/Support/EnderecoSeguro.php`). Sem isso, o navegador bloqueia (conteúdo misto) e o PWA não instala.
- **IP real e host:** o Funnel entrega pelo portão do Docker (172.20.0.1) e manda o IP de quem acessa em `X-Forwarded-For`. O `bootstrap/app.php` confia nisso só para o notebook e as redes do Docker, e só nos cabeçalhos de IP e https. O `trustHosts` recusa (400) qualquer host que não seja o do `APP_URL`: para testar pelo próprio notebook, mande o host (`curl.exe -H "Host: vps-claude.tail263835.ts.net" http://localhost:8095/login`).
- **Religar depois de reiniciar:** a tarefa `\Claude\Docker-WSL (Claude)` (gatilho de logon) sobe o Docker; os contêineres voltam sozinhos (`restart: unless-stopped`) e o Funnel `--bg` fica gravado no Tailscale (`tailscale funnel status`).
- **Consultas rápidas no contêiner:** `tinker` precisa de `-e HOME=/tmp` (ex.: `... exec -T -e HOME=/tmp -u www-data web php artisan tinker --execute="..."`). **Pelo Git Bash, só com `MSYS_NO_PATHCONV=1`**: sem isso, o `/tmp` vira `C:/Users/...` e o tinker cria uma pasta `sistema/C:` no código de produção, que trava a próxima publicação (aconteceu em 2026-11-28; basta apagar a pasta).
- **`ASSET_URL` fica vazio** na produção. O `/receitas` é só do Docker de testes.
- **Front-end depois do Composer:** o JavaScript importa o Ziggy de `vendor/`.
- Se der erro 500 por permissão: `wsl.exe -d Ubuntu-24.04 -- docker compose -p receitas-producao exec -u root web chmod -R a+rwX storage bootstrap/cache`.
