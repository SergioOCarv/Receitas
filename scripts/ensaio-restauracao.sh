#!/usr/bin/env bash
# Ensaio de restauração (passo 72): prova que a cópia mais nova da produção volta a ser um app inteiro.
# Restaura num banco só do ensaio, no Docker de testes, compara com a produção (só leitura), confere as fotos
# e apaga tudo no fim. Mostra só contagens: nenhum dado de pessoa vai para a tela.
# Uso (Git Bash): scripts/ensaio-restauracao.sh [pasta-da-cópia]
if [ -z "$NO_WSL" ] && ! command -v docker >/dev/null 2>&1; then
  aqui=$(cd "$(dirname "$0")" && pwd -W); aqui="/mnt/c${aqui#C:}"
  MSYS_NO_PATHCONV=1 exec wsl.exe -d Ubuntu-24.04 -- env NO_WSL=1 bash "$aqui/ensaio-restauracao.sh" "$@"
fi
set -uo pipefail
ENSAIO=receitas_ensaio
APP=Teste-de-apps-pre-producao
COPIA="${1:-$(ls -d /mnt/c/Receitas-producao/backup/bombocado-* | sort | tail -1)}"
problemas=0
ok() { echo "ok: $*"; }
falha() { echo "FALHOU: $*"; problemas=1; }
teste() { docker exec -i Teste-de-apps-pre-producao-banco sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb -uroot -N "$@"' sh "$@"; }
producao() { docker exec -i receitas-producao-banco-1 sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb -uroot -N receitas "$@"' sh "$@"; }

[ -f "$COPIA/banco.sql.gz" ] || { echo "Cópia não encontrada: $COPIA"; exit 1; }
echo "Cópia: $(basename "$COPIA")"
# Um banco com esse nome só existe se um ensaio foi interrompido: quem decide apagar é uma pessoa.
[ -z "$(teste -e "SHOW DATABASES LIKE '$ENSAIO'")" ] || { echo "O banco $ENSAIO já existe. Confira e apague antes."; exit 1; }

tmp=$(mktemp -d)
limpar() { teste -e "DROP DATABASE IF EXISTS $ENSAIO; DROP USER IF EXISTS '$ENSAIO'@'%'"; rm -rf "$tmp"; }
trap limpar EXIT

# O app pode escrever na pasta das cópias, e o servidor de testes é dividido com outros projetos. Por isso quem carrega
# e consulta a cópia é um usuário só do ensaio, que não alcança outro banco nem cria rotina, gatilho ou visão. O cliente
# roda sem os comandos de sistema, sem ler arquivos e sem ver a senha do root. O root só cria e apaga o banco do ensaio.
senha=$(head -c 24 /dev/urandom | base64 | tr -d '/+=')
ensaio() { MYSQL_PWD="$senha" docker exec -i -u mysql -e MYSQL_PWD Teste-de-apps-pre-producao-banco env -u MARIADB_ROOT_PASSWORD mariadb --sandbox --local-infile=0 -u"$ENSAIO" -N "$ENSAIO" "$@"; }

inicio=$SECONDS
teste -e "CREATE DATABASE $ENSAIO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER '$ENSAIO'@'%' IDENTIFIED BY '$senha'; GRANT SELECT, INSERT, CREATE, DROP, ALTER, INDEX, REFERENCES, LOCK TABLES ON $ENSAIO.* TO '$ENSAIO'@'%'" || exit 1
# O erro do MariaDB repete o trecho da cópia, com dados de pessoas: só o número e a linha saem na tela.
if zcat "$COPIA/banco.sql.gz" | ensaio 2>"$tmp/erro"; then ok "o banco voltou"; else falha "o banco não voltou: $(grep -oE '^ERROR [0-9]+ \([0-9A-Z]+\)( at line [0-9]+)?' "$tmp/erro" | head -1)"; exit 1; fi
mkdir "$tmp/fotos" "$tmp/paginas"
tar -xzf "$COPIA/fotos.tar.gz" -C "$tmp/fotos" && tar -xzf "$COPIA/paginas.tar.gz" -C "$tmp/paginas" && ok "as fotos voltaram" || falha "as fotos não voltaram"
echo "Tempo da restauração: $((SECONDS - inicio)) s"

# Contagens. As tabelas de movimento mudam a cada minuto, com o app em uso.
movimento=' cache cache_locks sessions jobs job_batches failed_jobs '
tabelas=$(producao -e "SHOW TABLES" | tr -d '\r')
[ "$tabelas" = "$(ensaio -e "SHOW TABLES" </dev/null | tr -d '\r')" ] && ok "as mesmas $(wc -w <<<"$tabelas") tabelas" || falha "as tabelas são diferentes"
for t in $tabelas; do
  a=$(producao -e "SELECT COUNT(*) FROM \`$t\`"); b=$(ensaio -e "SELECT COUNT(*) FROM \`$t\`")
  if [ "$a" = "$b" ]; then printf '  %-24s %s\n' "$t" "$b"
  elif [[ "$movimento" == *" $t "* ]]; then printf '  %-24s %s (agora %s: muda com o uso)\n' "$t" "$b" "$a"
  else falha "$t: $b na cópia, $a na produção"; fi
done

# Cada foto citada no banco restaurado precisa estar na cópia.
faltam=0; total=0
conferir_arquivos() { while IFS= read -r arquivo; do [ -n "$arquivo" ] || continue; total=$((total + 1)); [ -s "$1/$arquivo" ] || faltam=$((faltam + 1)); done < <(ensaio -e "$2" | tr -d '\r'); }
conferir_arquivos "$tmp/fotos" "SELECT foto FROM receitas WHERE foto IS NOT NULL UNION SELECT foto_miniatura FROM receitas WHERE foto_miniatura IS NOT NULL UNION SELECT foto FROM users WHERE foto IS NOT NULL"
conferir_arquivos "$tmp" "SELECT arquivo FROM paginas_do_pedido"
[ $faltam = 0 ] && ok "as $total fotos citadas no banco estão na cópia" || falha "$faltam de $total fotos citadas no banco não estão na cópia"

# O app de verdade lê o banco restaurado?
if DB_PASSWORD="$senha" docker exec -u ipsim -w /projetos/Pessoal/Receitas/sistema -e DB_DATABASE=$ENSAIO -e DB_USERNAME=$ENSAIO -e DB_PASSWORD "$APP" php ../scripts/ensaio-restauracao.php; then ok "o app abre as receitas restauradas"; else falha "o app não abriu as receitas restauradas"; fi

[ $problemas = 0 ] && echo "Ensaio aprovado." || echo "Ensaio com problemas."
exit $problemas
