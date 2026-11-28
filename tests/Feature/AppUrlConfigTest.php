<?php

/**
 * Evaluates config/app.php with the given environment variables (null = unset),
 * restoring the original environment afterwards.
 *
 * @param  array<string, string|null>  $vars
 * @return array<string, mixed>
 */
function appConfigWith(array $vars): array
{
    $original = [];

    foreach ($vars as $key => $value) {
        $original[$key] = [$_SERVER[$key] ?? null, $_ENV[$key] ?? null, getenv($key)];
        unset($_SERVER[$key], $_ENV[$key]);
        putenv($key);

        if ($value !== null) {
            $_SERVER[$key] = $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }

    try {
        return require config_path('app.php');
    } finally {
        foreach ($original as $key => [$server, $env, $put]) {
            unset($_SERVER[$key], $_ENV[$key]);
            putenv($key);
            if ($server !== null) {
                $_SERVER[$key] = $server;
            }
            if ($env !== null) {
                $_ENV[$key] = $env;
            }
            if ($put !== false) {
                putenv("{$key}={$put}");
            }
        }
    }
}

it('falls back to the Render external URL when APP_URL is not set', function () {
    $config = appConfigWith(['APP_URL' => null, 'RENDER_EXTERNAL_URL' => 'https://ramas.onrender.com']);

    expect($config['url'])->toBe('https://ramas.onrender.com');
});

it('prefers APP_URL when it is set (custom domain)', function () {
    $config = appConfigWith(['APP_URL' => 'https://ramas.example', 'RENDER_EXTERNAL_URL' => 'https://ramas.onrender.com']);

    expect($config['url'])->toBe('https://ramas.example');
});

it('defaults to localhost outside Render', function () {
    $config = appConfigWith(['APP_URL' => null, 'RENDER_EXTERNAL_URL' => null]);

    expect($config['url'])->toBe('http://localhost');
});
