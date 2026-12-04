<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_adresse-ip', fn (Request $request) => $request->ip());
    }

    public function test_sans_proxy_de_confiance_une_fausse_adresse_ip_est_ignoree(): void
    {
        config(['trustedproxy.proxies' => null]);

        $this->withServerVariables(['REMOTE_ADDR' => '41.78.136.124'])
            ->withHeader('X-Forwarded-For', '10.0.0.99')
            ->get('/_adresse-ip')
            ->assertSee('41.78.136.124');
    }

    public function test_un_proxy_de_confiance_transmet_l_adresse_du_visiteur(): void
    {
        config(['trustedproxy.proxies' => '203.0.113.5']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->withHeader('X-Forwarded-For', '41.78.136.124')
            ->get('/_adresse-ip')
            ->assertSee('41.78.136.124');
    }
}
