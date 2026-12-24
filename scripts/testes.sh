#!/usr/bin/env bash
# Suíte completa em cerca de 1 minuto: roda de uma cópia em /tmp do contêiner de testes (a pasta
# do Windows é lenta) e em 3 partes ao mesmo tempo. Sai com 0 só se todas passarem.
# Uso: scripts/testes.sh            (tudo)
#      scripts/testes.sh NomeDoTeste (só o que casar com o nome)
cd "$(dirname "$0")/../sistema" || exit 1
export MSYS_NO_PATHCONV=1
if command -v docker >/dev/null 2>&1; then DOCKER=(docker); else DOCKER=(wsl.exe -d Ubuntu-24.04 -- docker); fi
COPIA=/tmp/receitas-testes
C=Teste-de-apps-pre-producao

"${DOCKER[@]}" exec -i -u ipsim "$C" bash <<'FIM' || exit 1
set -e
O=/projetos/Pessoal/Receitas/sistema; D=/tmp/receitas-testes
mkdir -p $D && cd $O
# O vendor só é copiado de novo quando o composer.lock muda.
if ! cmp -s composer.lock $D/composer.lock || [ ! -d $D/vendor ]; then rm -rf $D/vendor; cp -r vendor $D/; fi
for p in app bootstrap config database resources routes tests lang public artisan composer.json composer.lock phpunit.xml; do
  [ -e "$p" ] || continue
  rm -rf "$D/$p"; cp -r "$p" $D/
done
mkdir -p $D/storage/framework/{cache/data,sessions,views,testing} $D/storage/logs $D/storage/app/{public,private}
[ -e $D/.env ] || ln -s $O/.env $D/.env
rm -f $D/bootstrap/cache/config.php $D/bootstrap/cache/routes*.php
# O Inertia procura js/Pages; no disco do Windows maiúscula não importa, no Linux sim.
ln -sfn pages $D/resources/js/Pages
FIM

rodar() { "${DOCKER[@]}" exec -u ipsim -w "$COPIA" "$C" env TEST_TOKEN="$1" php artisan test "${@:2}"; }
if [ -n "$1" ]; then rodar receitas0 --filter "$1"; exit $?; fi

saidas=$(mktemp -d); pids=()
rodar receitas1 tests/Feature/Receitas >"$saidas/1" 2>&1 & pids+=($!)
rodar receitas2 tests/Feature/Contas tests/Feature/Auth tests/Unit >"$saidas/2" 2>&1 & pids+=($!)
rodar receitas3 tests/Feature/Livros tests/Feature/Admin tests/Feature/Importacao $(ls tests/Feature/*Test.php) >"$saidas/3" 2>&1 & pids+=($!)
falhou=0
for pid in "${pids[@]}"; do wait "$pid" || falhou=1; done
grep -hE "⨯|FAILED|Tests:" "$saidas"/*
# Pasta nova em tests/Feature precisa entrar numa das partes acima.
for pasta in tests/Feature/*/ tests/*/; do
  case "$pasta" in tests/Feature/|tests/Unit/|tests/js/|tests/arquivos/|tests/Feature/Receitas/|tests/Feature/Contas/|tests/Feature/Auth/|tests/Feature/Livros/|tests/Feature/Admin/|tests/Feature/Importacao/) ;;
    *) echo "Fora das partes: $pasta"; falhou=1 ;; esac
done
[ $falhou = 0 ] && echo "Tudo passou." || echo "HÁ FALHAS (detalhes em $saidas)."
exit $falhou
