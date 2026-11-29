<?php

// Só as regras usadas pelo app. Regra nova num formulário: acrescentar a mensagem aqui.
return [
    'confirmed' => 'A confirmação não confere com :attribute.',
    'current_password' => 'Senha incorreta.',
    'email' => 'Informe um e-mail válido.',
    'lowercase' => ':Attribute deve estar em letras minúsculas.',
    'max' => [
        'string' => ':Attribute pode ter no máximo :max caracteres.',
    ],
    'min' => [
        'string' => ':Attribute precisa ter pelo menos :min caracteres.',
    ],
    'required' => 'Informe :attribute.',
    'string' => ':Attribute precisa ser um texto.',
    'unique' => 'Já existe uma conta com :attribute.',

    'attributes' => [
        'email' => 'o e-mail',
        'name' => 'o nome',
        'nome' => 'o nome',
        'password' => 'a senha',
        'current_password' => 'a senha atual',
        'password_confirmation' => 'a confirmação da senha',
        'token' => 'o código do link',
    ],
];
