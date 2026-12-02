<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class HttpsProxyTest extends TestCase
{
    public function test_forwarded_https_is_used_when_generating_asset_urls(): void
    {
        $request = Request::create('http://keuangan.example/login', 'GET', [], [], [], [
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);
        app()->instance('request', $request);
        URL::setRequest($request);

        (new AppServiceProvider(app()))->boot();

        $this->assertSame('https://keuangan.example/assets/app.css', URL::asset('assets/app.css'));
    }

    public function test_https_forwarded_by_proxy_keeps_vite_assets_on_https(): void
    {
        $this->get('http://keuangan.example/login', [
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])
            ->assertOk()
            ->assertSee('href="https://keuangan.example/build/assets/app-', false);
    }
}
