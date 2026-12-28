#!/usr/bin/env bash
# Envia pela agentes@ os avisos que o Bom Bocado gravou (passo 63). Roda no notebook, no Git Bash, pela tarefa
# "\Claude\Bom Bocado - Avisos" (criar: producao/criar-tarefa-avisos.ps1).
# Uso: enviar-avisos.sh DESTINATARIO [PASTA] [CONTROLE]
# O destinatário vem só daqui, nunca do arquivo: um erro no app não manda e-mail a outra pessoa.
# Arquivo: assunto na primeira linha, uma linha vazia e o texto.
#
# A PASTA é a única que o contêiner alcança, e nada nela é confiável. Por isso este script roda de uma cópia em
# C:\Receitas-producao\tarefas, e cada aviso é levado para o CONTROLE antes de ser conferido e lido.
PARA="${1:?Uso: enviar-avisos.sh DESTINATARIO [PASTA] [CONTROLE]}"
PASTA="${2:-/c/Receitas-producao/avisos}"
CONTROLE="${3:-/c/Receitas-producao/avisos-envio}"
ENVIADOR="${ENVIADOR:-$HOME/.claude/skills/emails/scripts/enviar-agentes.sh}" # os testes trocam
# O Outlook às vezes envia e responde que falhou: repetir só de hora em hora evita uma enxurrada do mesmo aviso.
ESPERA_MIN=55
DESISTE_MIN=1440
POR_VEZ=5
# Os avisos enviados guardam nome e e-mail de quem foi indicado: saem depois de 30 dias (C-119).
GUARDA_DIAS=30

[ -d "$PASTA" ] || exit 1
mkdir -p "$CONTROLE"/{fila,enviados,falhou} && cd "$CONTROLE/fila" || exit 1
registrar() { printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >> "$CONTROLE/envios.log"; }

falhas=0 vez=0
for caminho in "$PASTA"/*.txt; do
  nome="${caminho##*/}"
  [[ "$nome" =~ ^[a-z0-9-]{1,100}\.txt$ ]] && [ -f "$caminho" ] && [ ! -L "$caminho" ] || continue
  mv -f "$caminho" "$nome" || { falhas=1; continue; }
  # De novo, agora que o app não alcança mais o arquivo: ele pode ter sido trocado no meio.
  if [ -L "$nome" ] || [ ! -f "$nome" ]; then registrar "RECUSADO (não é um arquivo comum): $nome"; rm -f "$nome"; falhas=1; fi
done

for aviso in *.txt; do
  [ -f "$aviso" ] || continue
  if [ "$(wc -c < "$aviso")" -gt 10000 ]; then registrar "RECUSADO (grande demais): $aviso"; mv -f "$aviso" ../falhou/; falhas=1; continue; fi

  tentou="$aviso.tentou"
  [ -n "$(find "$tentou" -mmin -$ESPERA_MIN 2>/dev/null)" ] && continue
  vez=$((vez + 1)); [ $vez -gt $POR_VEZ ] && break

  assunto=$(head -n 1 "$aviso" | tr -d '\r')
  if saida=$(bash "$ENVIADOR" --para "$PARA" --assunto "$assunto" --nome Sergio --corpo "$(tail -n +3 "$aviso" | tr -d '\r')" 2>&1 < /dev/null); then
    registrar "ENVIADO: $aviso"
    touch "$aviso" # o prazo de guarda conta do envio
    mv -f "$aviso" "../enviados/$(date +%Y%m%d-%H%M%S)-$aviso" || rm -f "$aviso"
    rm -f "$tentou"
    continue
  fi

  falhas=1
  registrar "FALHOU: $aviso: $(printf '%s' "$saida" | tail -n 1)"
  if [ -n "$(find "$aviso" -mmin +$DESISTE_MIN)" ]; then
    registrar "DESISTI depois de um dia: $aviso"
    mv -f "$aviso" ../falhou/; rm -f "$tentou"
  else
    touch "$tentou"
  fi
done

apagados=$(find "$CONTROLE/enviados" -maxdepth 1 -type f -name '*.txt' -mmin +$((GUARDA_DIAS * 1440)) -print -delete | wc -l)
[ "$apagados" -gt 0 ] && registrar "APAGADOS (mais de $GUARDA_DIAS dias): $apagados"
exit $falhas
