<?php

namespace App\Http\Controllers;

use App\Support\PerguntasFrequentes;
use Inertia\Inertia;
use Inertia\Response;

/** Perguntas frequentes, nas opções do usuário (passo 73a, design 5.13). */
class PerguntasController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('conta/Perguntas', ['perguntas' => PerguntasFrequentes::todas()]);
    }
}
