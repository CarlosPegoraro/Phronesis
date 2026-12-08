<?php

use Symfony\Component\Process\Process;

test('trusted proxy configuration survives the production configuration cache', function () {
    $cacheDirectory = sys_get_temp_dir().'/phronesis-proxy-config-'.bin2hex(random_bytes(8));
    mkdir($cacheDirectory, 0700);
    $cachePath = $cacheDirectory.'/config.php';
    $environment = [
        'APP_ENV' => 'testing',
        'APP_CONFIG_CACHE' => $cachePath,
        'APP_KEY' => 'base64:MDEyMzQ1Njc4OWFiY2RlZjAxMjM0NTY3ODlhYmNkZWY=',
        'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
        'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array',
        'TRUSTED_PROXIES' => '192.0.2.10, 192.0.2.11',
    ];
    try {
        (new Process([PHP_BINARY, 'artisan', 'config:cache'], base_path(), $environment))->mustRun();
        $environment['TRUSTED_PROXIES'] = false;
        $code = <<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app['router']->get('/proxy-check', fn () => redirect('/entrar'));
$request = Illuminate\Http\Request::create('http://example.test/proxy-check', 'GET', server: [
    'REMOTE_ADDR' => '192.0.2.11', 'HTTP_X_FORWARDED_PROTO' => 'https',
]);
echo $app->handle($request)->headers->get('Location');
PHP;
        $request = new Process([PHP_BINARY, '-r', $code], base_path(), $environment);
        $request->mustRun();
        expect($request->getOutput())->toBe('https://example.test/entrar');
    } finally {
        if (file_exists($cachePath)) {
            unlink($cachePath);
        }
        rmdir($cacheDirectory);
    }
});
