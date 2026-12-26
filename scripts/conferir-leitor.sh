#!/usr/bin/env bash
# Sobe o contêiner leitor numa rede só dele, confere que o navegador não sai do Instagram,
# lê os links dados e apaga tudo. Não encosta no Docker de testes nem na produção.
# Uso: scripts/conferir-leitor.sh <link do Instagram>...
cd "$(dirname "$0")/.." || exit 1
export MSYS_NO_PATHCONV=1
if command -v docker >/dev/null 2>&1; then D=(docker); else D=(wsl.exe -d Ubuntu-24.04 -- docker); fi
N=receitas-leitor-testes
RAIZ=$(pwd | sed -E 's!^/([a-z])/!/mnt/\1/!')
limpar() { "${D[@]}" rm -f $N >/dev/null 2>&1; "${D[@]}" network rm $N >/dev/null 2>&1; }
trap limpar EXIT
limpar

"${D[@]}" build -q -t receitas-leitor:testes "$RAIZ/producao/leitor" >/dev/null || exit 1
"${D[@]}" network create $N >/dev/null || exit 1
# As mesmas travas do producao/compose.yaml.
"${D[@]}" run -d --name $N --network $N --init --read-only --tmpfs /tmp --cap-drop ALL --cap-add SYS_CHROOT \
  --security-opt no-new-privileges:true --security-opt "seccomp=$RAIZ/producao/leitor/seccomp.json" --memory 900m --pids-limit 300 receitas-leitor:testes >/dev/null || exit 1
sleep 1

echo "-- O navegador só pode achar o Instagram (cada linha tem de dizer bloqueado)"
"${D[@]}" exec -i $N node --input-type=module - <<'FIM' || exit 1
import { createServer } from 'node:http';
const { abrirNavegador } = await import('/leitor/navegador.mjs');
const alvo = createServer((_, r) => r.end('entrou')).listen(9000);
const b = await abrirNavegador();
const p = await b.newPage();
let abriu = 0;
for (const url of ['http://127.0.0.1:9000/', 'http://localhost:9000/', 'http://[::1]:9000/', 'http://172.17.0.1:8085/', 'http://192.168.0.1/', 'https://example.com/']) {
    const r = await p.goto(url, { timeout: 5000 }).then(() => 'ABRIU', (e) => 'bloqueado ' + (e.message.match(/net::\w+/)?.[0] ?? e.name));
    if (r === 'ABRIU') abriu = 1;
    console.log(url, r);
}
const { readdirSync, readFileSync } = await import('node:fs');
const semTrava = readdirSync('/proc').filter((n) => /^\d+$/.test(n)).some((n) => {
    try { return readFileSync(`/proc/${n}/cmdline`, 'utf8').includes('--no-sandbox'); } catch { return false; }
});
console.log('trava do Chromium:', semTrava ? 'DESLIGADA' : 'ligada');
if (semTrava) abriu = 1;
await b.close();
alvo.close();
process.exit(abriu);
FIM

"${D[@]}" run --rm --network $N --user 1000 -e LEITOR_URL=http://$N:8080 -e LOG_CHANNEL=stderr -v "$RAIZ:/projeto" -w /projeto \
  --entrypoint php receitas-producao:latest scripts/conferir-leitores.php "$@"
echo; echo "-- Memória e registros do leitor"
"${D[@]}" stats --no-stream --format '{{.MemUsage}}' $N
"${D[@]}" logs $N
