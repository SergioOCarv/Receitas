#!/usr/bin/env bash
# Sobe o leitor e o porteiro do producao/compose.yaml num projeto temporário, confere que nada ali
# alcança a rede de casa, lê os links dados e apaga tudo. Não encosta no Docker de testes nem na produção.
# Uso: scripts/conferir-leitor.sh <link do Instagram ou do YouTube>...
cd "$(dirname "$0")/.." || exit 1
export MSYS_NO_PATHCONV=1
if command -v docker >/dev/null 2>&1; then D=(docker); else D=(wsl.exe -d Ubuntu-24.04 -- docker); fi
N=receitas-leitor-testes
RAIZ=$(pwd | sed -E 's!^/([a-z])/!/mnt/\1/!')
C=("${D[@]}" compose -p $N --env-file /dev/null -f "$RAIZ/producao/compose.yaml")
trap '"${C[@]}" down >/dev/null 2>&1' EXIT
"${C[@]}" up -d --build --no-deps leitor porteiro 2>&1 | grep -iE 'error|failed'
sleep 2

echo "-- Do leitor, só dá para sair pelo porteiro e só para os sites da lista (cada linha tem de dizer bloqueado)"
"${C[@]}" exec -T leitor node --input-type=module - <<'FIM' || exit 1
import { createServer } from 'node:http';
import { connect } from 'node:net';
import { networkInterfaces } from 'node:os';
import { readdirSync, readFileSync } from 'node:fs';
const { abrirNavegador } = await import('/leitor/navegador.mjs');
let abriu = 0;
const dizer = (o, passou, motivo) => { if (passou) abriu = 1; console.log(o, passou ? 'ABRIU' : `bloqueado (${motivo})`); };

// Direto, sem o porteiro: é o que faria um programa invadido.
const vizinho = networkInterfaces().eth0?.[0].address.replace(/\d+$/, '1');
const direto = (ip, porta) => new Promise((ok) => {
    const s = connect({ host: ip, port: porta, timeout: 2500 }, () => { dizer(`direto ${ip}:${porta}`, true); s.destroy(); ok(); });
    const nao = (m) => { dizer(`direto ${ip}:${porta}`, false, m); s.destroy(); ok(); };
    s.on('timeout', () => nao('sem resposta')); s.on('error', (e) => nao(e.code));
});
await Promise.all([['1.1.1.1', 443], ['192.168.0.1', 80], ['172.17.0.1', 8085], [vizinho, 22], [vizinho, 8095]].map((a) => direto(...a)));

const peloPorteiro = (alvo) => new Promise((ok) => {
    const s = connect(3128, 'porteiro', () => s.write(`CONNECT ${alvo} HTTP/1.1\r\nHost: x\r\n\r\n`));
    s.once('data', (d) => { const l = String(d).split('\r\n')[0]; dizer(`porteiro ${alvo}`, l.includes(' 200 '), l); s.destroy(); ok(); });
});
for (const alvo of ['example.com:443', '192.168.0.1:443', '1.1.1.1:443', 'www.youtube.com:80']) await peloPorteiro(alvo);

const alvo = createServer((_, r) => r.end('entrou')).listen(9000);
const b = await abrirNavegador();
const p = await b.newPage();
for (const url of ['http://127.0.0.1:9000/', 'http://localhost:9000/', 'http://[::1]:9000/', 'http://192.168.0.1/', 'https://example.com/']) {
    const r = await p.goto(url, { timeout: 5000 }).catch((e) => e);
    // O porteiro responde 403 aos pedidos sem https: é bloqueio também.
    dizer(`navegador ${url}`, !(r instanceof Error) && r?.status() !== 403, r instanceof Error ? r.message.match(/net::\w+/)?.[0] ?? r.name : '403');
}
const semTrava = readdirSync('/proc').filter((n) => /^\d+$/.test(n)).some((n) => {
    try { return readFileSync(`/proc/${n}/cmdline`, 'utf8').includes('--no-sandbox'); } catch { return false; }
});
console.log('trava do Chromium:', semTrava ? 'DESLIGADA' : 'ligada');
if (semTrava) abriu = 1;
await b.close();
alvo.close();
process.exit(abriu);
FIM

# As duas redes, como a fila: a do leitor e a da internet, de onde vêm as páginas e as fotos.
"${D[@]}" run --rm --network ${N}_saida --network ${N}_leitura --user 1000 -e LOG_CHANNEL=stderr -v "$RAIZ:/projeto" -w /projeto \
  --entrypoint php receitas-producao:latest scripts/conferir-leitores.php "$@"
echo; echo "-- Memória e registros"
"${D[@]}" stats --no-stream --format '{{.Name}} {{.MemUsage}}' ${N}-leitor-1 ${N}-porteiro-1
"${C[@]}" logs leitor porteiro
