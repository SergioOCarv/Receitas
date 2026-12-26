#!/usr/bin/env bash
# Do link à receita, com os sites e a IA de verdade (gasta cerca de US$ 0,001 por link).
# Usa o leitor do producao/compose.yaml num projeto temporário e um banco descartável em /tmp do contêiner.
# Não encosta no Docker de testes nem na produção. Uso: scripts/ensaio-importacao.sh <link>...
cd "$(dirname "$0")/.." || exit 1
export MSYS_NO_PATHCONV=1
if command -v docker >/dev/null 2>&1; then D=(docker); else D=(wsl.exe -d Ubuntu-24.04 -- docker); fi
N=receitas-leitor-ensaio
RAIZ=$(pwd | sed -E 's!^/([a-z])/!/mnt/\1/!')
C=("${D[@]}" compose -p $N -f "$RAIZ/producao/compose.yaml")
trap '"${C[@]}" down >/dev/null 2>&1' EXIT
"${C[@]}" up -d --build --no-deps leitor porteiro >/dev/null 2>&1 || { echo "O leitor não subiu."; exit 1; }
sleep 2
"${D[@]}" run --rm --network ${N}_saida --network ${N}_leitura --user 1000 -v "$RAIZ:/projeto:ro" -w /projeto \
  --tmpfs /projeto/sistema/storage/framework:mode=1777 --tmpfs /projeto/sistema/storage/app:mode=1777 --tmpfs /projeto/sistema/storage/logs:mode=1777 \
  -e APP_ENV=local -e DB_CONNECTION=sqlite -e DB_DATABASE=/tmp/ensaio.sqlite -e QUEUE_CONNECTION=database -e CACHE_STORE=database -e LOG_CHANNEL=stderr \
  --entrypoint php receitas-producao:latest scripts/ensaio-importacao.php "$@"
