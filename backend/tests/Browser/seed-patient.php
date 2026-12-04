<?php

declare(strict_types=1);

// Disposable browser fixture only. Never callable through the application.
require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$database = config('database.default');
$testMysql = $database === 'mysql'
    && config('database.connections.mysql.database') === 'sinichi_test'
    && in_array(config('database.connections.mysql.host'), ['localhost', '127.0.0.1'], true)
    && ! config('database.connections.mysql.url');
$testSqlite = $database === 'sqlite'
    && config('database.connections.sqlite.database') === sys_get_temp_dir().'/sinichi_browser_test.sqlite'
    && ! config('database.connections.sqlite.url');
$password = config('demo.password');

if (! $app->environment(['local', 'testing']) || (! $testMysql && ! $testSqlite)
    || ! is_string($password) || strlen($password) < 12) {
    throw new RuntimeException('Patient browser fixture requires an isolated test database and a synthetic password.');
}

// Independent of the unverified account registered through the browser.
// The factory provides a verified email but intentionally no patient records.
App\Models\User::factory()->patient()->create([
    'name' => 'Synthetic Onboarding Patient',
    'email' => 'browser-onboarding@sinichi.test',
    'password' => $password,
]);
