<?php

// Servidor local do BuscadorSeguroTest (php -S): cada caminho imita um tipo de site.
switch (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) {
    case '/ecoa':
        header('Content-Type: application/json');
        header('Set-Cookie: rastro=1');
        echo json_encode(array_change_key_case(getallheaders()));
        break;
    case '/redireciona':
        header('Location: /ecoa', true, 302);
        break;
    case '/grande':
        for ($i = 0; $i < 200; $i++) {
            echo str_repeat('a', 10_000);
            flush();
        }
        break;
    case '/bomba':
        // 2 MB que viajam em poucos KB.
        header('Content-Encoding: gzip');
        echo gzencode(str_repeat('a', 2_000_000));
        break;
    case '/lento':
        echo 'a';
        flush();
        sleep(4);
        break;
    default:
        http_response_code(404);
}
