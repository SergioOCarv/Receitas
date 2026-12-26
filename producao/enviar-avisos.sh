#!/usr/bin/env bash
# Envia pela agentes@ os avisos que o Bom Bocado gravou (passo 63). Roda no notebook, no Git Bash, pela tarefa
# "\Claude\Bom Bocado - Avisos" (criar: producao/criar-tarefa-avisos.ps1).
# Uso: enviar-avisos.sh DESTINATARIO [PASTA]
# O destinatário vem só daqui, nunca do arquivo: um erro no app não manda e-mail a outra pessoa.
# Arquivo: assunto na primeira linha, uma linha vazia e o texto.
PARA="${1:?Uso: enviar-avisos.sh DESTINATARIO [PASTA]}"
PASTA="${2:-/c/Receitas-producao/avisos}"
ENVIADOR="${ENVIADOR:-$HOME/.claude/skills/emails/scripts/enviar-agentes.sh}" # os testes trocam
LOG="$PASTA/envios.log"
# O Outlook às vezes envia e responde que falhou: repetir só de hora em hora evita uma enxurrada do mesmo aviso.
ESPERA_MIN=55
DESISTE_MIN=1440
POR_VEZ=5

cd "$PASTA" || exit 1
mkdir -p enviados falhou || exit 1
registrar() { printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" >> "$LOG"; }

falhas=0 vez=0
for aviso in *.txt; do
  # Só arquivo comum e pequeno: um atalho levaria o conteúdo de outro arquivo no e-mail.
  if [ ! -f "$aviso" ] || [ -L "$aviso" ]; then continue; fi
  if [ "$(wc -c < "$aviso")" -gt 10000 ]; then registrar "RECUSADO (grande demais): $aviso"; mv -f "$aviso" falhou/; falhas=1; continue; fi

  tentou="$aviso.tentou"
  [ -n "$(find "$tentou" -mmin -$ESPERA_MIN 2>/dev/null)" ] && continue
  vez=$((vez + 1)); [ $vez -gt $POR_VEZ ] && break

  assunto=$(head -n 1 "$aviso" | tr -d '\r')
  if saida=$(bash "$ENVIADOR" --para "$PARA" --assunto "$assunto" --nome Sergio --corpo "$(tail -n +3 "$aviso" | tr -d '\r')" 2>&1 < /dev/null); then
    registrar "ENVIADO: $aviso"
    mv -f "$aviso" "enviados/$(date +%Y%m%d-%H%M%S)-$aviso" || rm -f "$aviso"
    rm -f "$tentou"
    continue
  fi

  falhas=1
  registrar "FALHOU: $aviso: $(printf '%s' "$saida" | tail -n 1)"
  if [ -n "$(find "$aviso" -mmin +$DESISTE_MIN)" ]; then
    registrar "DESISTI depois de um dia: $aviso"
    mv -f "$aviso" falhou/; rm -f "$tentou"
  else
    touch "$tentou"
  fi
done
exit $falhas
