<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

/*
 * Hub trusts forwarded headers from the proxies in HUB_TRUSTED_PROXIES only
 * (the opt-in HTTPS proxy of compose.yaml), and from nobody by default.
 */

beforeEach(function () {
    Route::middleware('web')->get('/_proxy-probe', fn (Request $request) => [
        'secure' => $request->isSecure(),
        'ip' => $request->ip(),
        'url' => url('/login'),
        'hot' => Vite::hotFile(),
    ]);
});

afterEach(function () {
    // Symfony keeps the trusted proxies in a static property.
    Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
});

/**
 * @param  list<string>  $trusted
 * @param  array<string, string>  $headers
 * @return array{secure: bool, ip: string, url: string, hot: string}
 */
function probeThroughProxy(array $trusted, string $from, array $headers = []): array
{
    config(['hub.trusted_proxies' => $trusted]);

    return test()
        ->withServerVariables(['REMOTE_ADDR' => $from, 'HTTP_HOST' => '192.0.2.10:8443'])
        ->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-For' => '192.0.2.55',
            ...$headers,
        ])
        ->get('http://192.0.2.10:8443/_proxy-probe')
        ->assertOk()
        ->json();
}

test('the scheme and client address from a trusted proxy are honoured', function (string $entry) {
    expect(probeThroughProxy([$entry], '172.20.0.7'))
        ->secure->toBeTrue()
        ->ip->toBe('192.0.2.55')
        ->url->toBe('https://192.0.2.10:8443/login');
})->with(['address' => '172.20.0.7', 'range' => '172.20.0.0/29']);

test('a proxy can be trusted by its host name', function () {
    expect(probeThroughProxy(['localhost'], '127.0.0.1'))->secure->toBeTrue();
});

test('forwarded headers from any other address are ignored', function (array $trusted) {
    expect(probeThroughProxy($trusted, '172.20.0.1'))
        ->secure->toBeFalse()
        ->ip->toBe('172.20.0.1')
        ->url->toBe('http://192.0.2.10:8443/login');
})->with([
    'no proxy configured' => [[]],
    'another address' => [['172.20.0.7']],
    'a name that does not resolve' => [['proxy.invalid']],
    'a wildcard, which is not supported' => [['*']],
]);

test('a trusted proxy cannot change the host', function () {
    expect(probeThroughProxy(['172.20.0.7'], '172.20.0.7', ['X-Forwarded-Host' => 'evil.example']))
        ->url->toBe('https://192.0.2.10:8443/login');
});

test('the session cookie is secure behind the proxy only', function (string $from, bool $secure) {
    config(['hub.trusted_proxies' => ['172.20.0.7'], 'session.secure' => null]);

    $cookie = $this->withServerVariables(['REMOTE_ADDR' => $from])
        ->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->get('http://192.0.2.10:8443/login')
        ->assertOk()
        ->getCookie(config('session.cookie'), decrypt: false);

    expect($cookie?->isSecure())->toBe($secure);
})->with([
    'proxy' => ['172.20.0.7', true],
    'direct' => ['172.20.0.1', false],
]);

test('requests through the proxy never use the Vite dev server', function () {
    $this->withVite();

    expect(probeThroughProxy(['172.20.0.7'], '172.20.0.1')['hot'])->toBe(public_path('hot'));

    $hot = probeThroughProxy(['172.20.0.7'], '172.20.0.7')['hot'];

    expect($hot)->not->toBe(public_path('hot'))
        ->and(file_exists($hot))->toBeFalse();
});

test('HUB_TRUSTED_PROXIES is a comma-separated list that is empty by default', function (string $value, array $expected) {
    $name = 'HUB_TRUSTED_PROXIES';
    $server = $_SERVER[$name] ?? null;
    $environment = $_ENV[$name] ?? null;
    $_SERVER[$name] = $_ENV[$name] = $value;

    try {
        expect((require config_path('hub.php'))['trusted_proxies'])->toBe($expected);
    } finally {
        $_SERVER[$name] = $server;
        $_ENV[$name] = $environment;

        if ($server === null) {
            unset($_SERVER[$name]);
        }

        if ($environment === null) {
            unset($_ENV[$name]);
        }
    }
})->with([
    'empty' => ['', []],
    'one name' => ['https-proxy', ['https-proxy']],
    'several' => ['https-proxy, 10.0.0.0/8,', ['https-proxy', '10.0.0.0/8']],
]);
