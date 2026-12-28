#!/usr/bin/env bash
# Testa o producao/enviar-avisos.sh com um enviador de mentira, numa pasta temporária. Não envia nada.
# Uso: scripts/conferir-enviar-avisos.sh   (no Git Bash; sai com 0 se tudo passar)
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
P="$T/avisos"; K="$T/envio"; mkdir "$P"
export ENVIADOR="$T/enviador.sh" CHAMADAS="$T/chamadas" RESPOSTA="$T/resposta"
cat > "$ENVIADOR" <<'FIM'
printf '[%s]' "$@" >> "$CHAMADAS"; echo >> "$CHAMADAS"
[ "$(cat "$RESPOSTA")" = ok ] && { echo ENVIADO; exit 0; }
echo "ERRO: sem Outlook"; exit 1
FIM
falhas=0
confere() { if eval "$2"; then echo "ok    $1"; else echo "FALHA $1"; falhas=1; fi; }
rodar() { bash "$RAIZ/producao/enviar-avisos.sh" dono@exemplo.com "$P" "$K"; }
aviso() { printf 'Assunto com "aspas" e $x\n\nTexto & mais.\n\n- item\n' > "$P/$1.txt"; }
chamadas() { [ -f "$CHAMADAS" ] && grep -c -- '--para' "$CHAMADAS" || echo 0; }

echo ok > "$RESPOSTA"
rodar; confere "pasta vazia sai com 0 e não chama ninguém" '[ $? = 0 ] && [ "$(chamadas)" = 0 ]'

aviso a; echo 'pela metade' > "$P/b.parte"; rodar
confere "envia e guarda em enviados" '[ $? = 0 ] && [ ! -e "$P/a.txt" ] && ls "$K"/enviados/*-a.txt >/dev/null'
confere "destinatário, assunto e texto intactos" 'grep -qF "[--para][dono@exemplo.com][--assunto][Assunto com \"aspas\" e \$x][--nome][Sergio][--corpo][Texto & mais." "$CHAMADAS"'
confere "não toca no arquivo pela metade" '[ -e "$P/b.parte" ] && [ "$(chamadas)" = 1 ]'

echo erro > "$RESPOSTA"; aviso c; rodar
confere "falha: sai com 1 e o aviso fica" '[ $? = 1 ] && [ -e "$K/fila/c.txt" ] && grep -q "FALHOU: c.txt: ERRO: sem Outlook" "$K/envios.log"'
rodar; confere "não repete antes de uma hora" '[ "$(chamadas)" = 2 ]'
touch -d '61 minutes ago' "$K/fila/c.txt.tentou"; echo ok > "$RESPOSTA"; rodar
confere "depois de uma hora tenta de novo e envia" '[ ! -e "$K/fila/c.txt" ] && [ ! -e "$K/fila/c.txt.tentou" ] && [ "$(chamadas)" = 3 ]'

echo erro > "$RESPOSTA"; aviso d; touch -d '2 days ago' "$P/d.txt"; rodar
confere "depois de um dia desiste e guarda em falhou" '[ -e "$K/falhou/d.txt" ] && [ ! -e "$K/fila/d.txt" ] && grep -q "DESISTI" "$K/envios.log"'

echo ok > "$RESPOSTA"; head -c 20000 /dev/zero | tr '\0' 'x' > "$P/e.txt"; rodar
confere "arquivo grande demais não é enviado" '[ -e "$K/falhou/e.txt" ] && [ "$(chamadas)" = 4 ]'
for n in 1 2 3 4 5 6 7; do aviso "f$n"; done; rodar
confere "no máximo 5 por vez" '[ "$(chamadas)" = 9 ]'
rm -f "$K"/fila/*
aviso 'Nome $(estranho)'; rodar
confere "nome fora do padrão é ignorado" '[ "$(chamadas)" = 9 ] && [ -e "$P/Nome \$(estranho).txt" ]'
confere "na pasta do app não sobra log nem subpasta" '[ -z "$(find "$P" -mindepth 1 -type d)" ] && [ ! -e "$P/envios.log" ]'
touch -d '31 days ago' "$K/enviados/velho.txt" "$K/enviados/outro.log" "$K/falhou/velho.txt"; touch -d '29 days ago' "$K/enviados/novo.txt"
aviso h; touch -d '40 days ago' "$P/h.txt"; rodar
confere "enviado há mais de 30 dias é apagado, e o log conta" '[ ! -e "$K/enviados/velho.txt" ] && grep -q "APAGADOS (mais de 30 dias): 1$" "$K/envios.log"'
confere "o de 29 dias, o que falhou e outros arquivos ficam" '[ -e "$K/enviados/novo.txt" ] && [ -e "$K/falhou/velho.txt" ] && [ -e "$K/enviados/outro.log" ]'
rodar; confere "o prazo conta do envio, não de quando o aviso foi escrito" 'ls "$K"/enviados/*-h.txt >/dev/null && [ "$(grep -c APAGADOS "$K/envios.log")" = 1 ]'
echo segredo > "$T/segredo"
if MSYS=winsymlinks:nativestrict ln -s "$T/segredo" "$P/g.txt" 2>/dev/null && [ -L "$P/g.txt" ]; then
  rodar; confere "atalho para outro arquivo não é enviado" '[ "$(chamadas)" = 10 ] && [ "$(cat "$T/segredo")" = segredo ]'
else echo "--    atalho: o Windows não deixou criar um para testar"; fi
exit $falhas
