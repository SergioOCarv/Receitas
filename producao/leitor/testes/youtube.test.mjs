import assert from 'node:assert/strict';
import { test } from 'node:test';
import { comPausa, enderecoDoYoutube, escolherLegenda, motivoDoErro, textoDaLegenda } from '../youtube.mjs';

const VIDEO = 'https://www.youtube.com/watch?v=T1wIU_EYhS4';
const faixa = (url) => [{ ext: 'vtt', url: 'outro' }, { ext: 'json3', url }];

test('só aceita o endereço de um vídeo', () => {
    assert.equal(enderecoDoYoutube(VIDEO), VIDEO);
    for (const link of [`${VIDEO}&list=x`, 'https://www.youtube.com/@canal', 'https://www.youtube.com.golpe.com/watch?v=T1wIU_EYhS4',
        'http://192.168.0.1/watch?v=T1wIU_EYhS4', '--exec=ls', `${VIDEO}\n`, null, {}]) {
        assert.equal(enderecoDoYoutube(link), null);
    }
});

test('escolhe a legenda escrita e, sem ela, a automática no idioma falado', () => {
    const automaticas = { af: faixa('traduzida'), en: faixa('en'), 'en-orig': faixa('en-falado') };

    assert.equal(escolherLegenda({ subtitles: { en: faixa('a'), 'pt-BR': faixa('b') }, automatic_captions: automaticas, language: 'en' }), 'b');
    assert.equal(escolherLegenda({ subtitles: { fr: faixa('a'), en: faixa('b') }, automatic_captions: automaticas, language: 'en-US' }), 'b');
    assert.equal(escolherLegenda({ subtitles: { live_chat: faixa('chat') }, automatic_captions: automaticas, language: 'en' }), 'en-falado');
    assert.equal(escolherLegenda({ automatic_captions: automaticas, language: null }), 'en-falado');
    assert.equal(escolherLegenda({ automatic_captions: { pt: faixa('pt') }, language: 'pt' }), 'pt');
    assert.equal(escolherLegenda({ subtitles: { fr: faixa('fr') }, automatic_captions: {}, language: 'en' }), 'fr');
    assert.equal(escolherLegenda({ subtitles: {}, automatic_captions: {}, language: 'pt' }), null);
});

test('no vídeo com dublagem automática, usa a fala original', () => {
    const dublado = { language: 'en', automatic_captions: { 'en-orig': faixa('dublagem'), en: faixa('en'), 'pt-orig': faixa('original') } };

    assert.equal(escolherLegenda({ ...dublado, formats: [{ language: 'en-US', language_preference: 5 }, { language: 'pt-BR', language_preference: 10 }] }), 'original');
    assert.equal(escolherLegenda({ ...dublado, formats: [{ language: 'en-US', language_preference: 10 }] }), 'dublagem');
    assert.equal(escolherLegenda(dublado), 'original');
});

test('junta a fala e corta a longa demais', () => {
    assert.equal(textoDaLegenda({ events: [{ segs: [{ utf8: 'Bata' }, { utf8: ' os ovos' }] }, { tStartMs: 1 }, { segs: [{ utf8: '\n' }] }, { segs: [{ utf8: 'e asse.' }] }] }), 'Bata os ovos e asse.');
    assert.equal(textoDaLegenda({ events: [{ segs: [{ utf8: 'a'.repeat(30_000) }] }] }).length, 25_000);
    assert.equal(textoDaLegenda({}), '');
});

test('reconhece os erros do yt-dlp', () => {
    assert.equal(motivoDoErro('ERROR: Unable to download: HTTP Error 429: Too Many Requests'), 'limite');
    assert.equal(motivoDoErro("ERROR: [youtube] x: Sign in to confirm you're not a bot."), 'limite');
    assert.equal(motivoDoErro('ERROR: [youtube] x: Private video. Sign in'), 'indisponivel');
    assert.equal(motivoDoErro('ERROR: outra coisa'), null);
});

test('espera entre uma leitura e outra, mesmo depois de um erro', async () => {
    const ler = comPausa(async (x) => { if (x === 'erro') throw new Error('x'); return x; }, 80);
    const inicio = Date.now();
    await ler('erro').catch(() => {});
    assert.ok(Date.now() - inicio < 60);
    assert.equal(await ler('b'), 'b');
    assert.ok(Date.now() - inicio >= 75);
});
