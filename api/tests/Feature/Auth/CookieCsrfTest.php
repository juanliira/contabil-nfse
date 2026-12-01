<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Http\Middleware\ValidarCsrf;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CookieCsrfTest extends TestCase
{
    #[Test]
    public function csrf_usa_cookie_proprio_e_nao_o_xsrf_token_compartilhado(): void
    {
        $resposta = $this->withHeader('Referer', 'http://localhost/')->get('/sanctum/csrf-cookie')->assertNoContent();

        $nomes = array_map(fn ($c) => $c->getName(), $resposta->headers->getCookies());
        $this->assertContains(ValidarCsrf::COOKIE, $nomes);
        $this->assertNotContains('XSRF-TOKEN', $nomes);
    }
}
