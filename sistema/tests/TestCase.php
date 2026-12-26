<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /** Nenhum teste chama a internet: um pedido sem dublê falha na hora. */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }
}
