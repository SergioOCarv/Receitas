import assert from 'node:assert/strict';
import { test } from 'node:test';
import { enderecoDoInstagram, interpretar } from '../instagram.mjs';

const POST = {
    endereco: 'https://www.instagram.com/reel/Abc_-123/?utm_source=x',
    titulo: 'Instagram',
    url: 'https://www.instagram.com/cozinheira/reel/Abc_-123/',
    descricao: '10 likes, 2 comments - cozinheira no May 1, 2026: "Bolo"',
    imagem: 'https://scontent.cdninstagram.com/foto.jpg',
};

test('aceita só endereços do Instagram', () => {
    assert.equal(enderecoDoInstagram('https://www.instagram.com/share/abc'), 'https://www.instagram.com/share/abc');
    assert.equal(enderecoDoInstagram('http://instagram.com/p/abc/'), 'https://instagram.com/p/abc/');

    for (const link of [
        'https://instagram.com.golpe.com/p/abc', 'https://golpeinstagram.com/p/abc', 'https://golpe.com/?x=instagram.com',
        'https://www.instagram.com:8080/p/abc', 'https://a@www.instagram.com/p/abc', 'file:///etc/passwd', 'http://192.168.0.1/', 'nada', undefined, 5,
    ]) {
        assert.equal(enderecoDoInstagram(link), null, String(link));
    }
});

test('devolve a legenda, a foto e o endereço do post sem o nome do perfil', () => {
    assert.deepEqual(interpretar(POST), {
        legenda: POST.descricao,
        endereco: 'https://www.instagram.com/reel/Abc_-123/',
        foto: POST.imagem,
    });
});

test('post sem foto ainda é lido', () => {
    assert.equal(interpretar({ ...POST, imagem: undefined }).foto, null);
});

test('perfil não é post', () => {
    assert.deepEqual(interpretar({ ...POST, url: 'https://www.instagram.com/cozinheira/' }), { erro: 'nao_e_post' });
});

test('post apagado ou privado', () => {
    for (const titulo of ['Post não está disponível • Instagram', "Post isn't available • Instagram"]) {
        assert.deepEqual(interpretar({ endereco: POST.endereco, titulo }), { erro: 'indisponivel' });
    }
});

test('pedido de login', () => {
    for (const caminho of ['accounts/login/?next=x', 'challenge/?next=x']) {
        assert.deepEqual(interpretar({ endereco: `https://www.instagram.com/${caminho}`, titulo: 'Entrar' }), { erro: 'login' });
    }
});

test('página que ainda não carregou', () => {
    assert.equal(interpretar({ endereco: 'https://www.instagram.com/share/abc', titulo: 'Instagram' }), null);
});
