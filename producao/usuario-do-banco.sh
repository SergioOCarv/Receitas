#!/usr/bin/env bash
# Cria o banco e o usuário do app (C-120), ou acerta a senha dele. O app não usa o root: só alcança o próprio banco.
# Quem chama é o publicar.ps1, a cada publicação. Lê o usuário e a senha do .env e não mostra nenhum valor.
# Uso, no WSL: usuario-do-banco.sh <arquivo .env> <contêiner do banco>
set -euo pipefail
valor() { grep -m1 "^$1=" "$ARQUIVO" | cut -d= -f2- | tr -d '\r"'; }
ARQUIVO=$1
CONTEINER=$2
banco=$(valor DB_DATABASE); usuario=$(valor DB_USERNAME); senha=$(valor DB_PASSWORD)

[[ "$banco" =~ ^[a-z_]+$ && "$usuario" =~ ^[a-z_]+$ ]] || { echo "DB_DATABASE e DB_USERNAME: só letras minúsculas e _."; exit 1; }
[ "$usuario" != root ] || { echo "DB_USERNAME não pode ser root: use receitas (LEIA-ME.md)."; exit 1; }
[[ "$senha" =~ ^[A-Za-z0-9]{24,}$ ]] || { echo "DB_PASSWORD: pelo menos 24 letras e números, sem símbolos."; exit 1; }

# Pela entrada, e não na linha de comando: a senha não aparece na lista de processos.
docker exec -i "$CONTEINER" sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb -uroot' <<SQL
CREATE DATABASE IF NOT EXISTS \`$banco\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$usuario'@'%';
ALTER USER '$usuario'@'%' IDENTIFIED BY '$senha';
GRANT ALL PRIVILEGES ON \`$banco\`.* TO '$usuario'@'%';
SQL
echo "Banco $banco e usuário $usuario: certos."
