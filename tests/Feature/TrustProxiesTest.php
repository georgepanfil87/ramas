<?php

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

function throughTrustProxies(Request $request): Request
{
    app(TrustProxies::class)->handle($request, fn () => new Response);

    return $request;
}

it('treats requests forwarded as https by any proxy as secure', function () {
    $request = throughTrustProxies(Request::create('http://ramas.example/', server: [
        'REMOTE_ADDR' => '10.20.30.40',
        'HTTP_X_FORWARDED_PROTO' => 'https',
        'HTTP_X_FORWARDED_PORT' => '443',
    ]));

    expect($request->isSecure())->toBeTrue()
        ->and($request->getSchemeAndHttpHost())->toBe('https://ramas.example');
});

it('keeps plain requests without forwarded headers as http', function () {
    $request = throughTrustProxies(Request::create('http://ramas.example/', server: [
        'REMOTE_ADDR' => '10.20.30.40',
    ]));

    expect($request->isSecure())->toBeFalse();
});

it('ignores a spoofed X-Forwarded-Host', function () {
    $request = throughTrustProxies(Request::create('http://ramas.example/', server: [
        'REMOTE_ADDR' => '10.20.30.40',
        'HTTP_X_FORWARDED_PROTO' => 'https',
        'HTTP_X_FORWARDED_PORT' => '443',
        'HTTP_X_FORWARDED_HOST' => 'evil.example',
    ]));

    expect($request->getHost())->toBe('ramas.example');
});

it('roots generated URLs at APP_URL in production, whatever the request host', function () {
    config(['app.url' => 'https://ramas.example']);
    app()->detectEnvironment(fn () => 'production');
    app()->instance('request', Request::create('http://evil.example:8080/'));
    URL::setRequest(app('request'));

    (new AppServiceProvider(app()))->boot();

    expect(url('/verificare'))->toBe('https://ramas.example/verificare');
});
