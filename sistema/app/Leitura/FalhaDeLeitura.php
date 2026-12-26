<?php

namespace App\Leitura;

use RuntimeException;

/** Uma página que não deu para ler. A mensagem é o motivo mostrado à pessoa no rascunho. */
final class FalhaDeLeitura extends RuntimeException {}
