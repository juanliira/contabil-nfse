<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Como a SPA: o Sanctum só abre sessão para pedidos vindos de um domínio do front.
        $this->withHeader('Referer', 'http://localhost/');
    }
}
