<?php

// Invoked from backend on the server; prints no configuration or credentials.
declare(strict_types=1);

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$fail = static function (string $reason): never {
    fwrite(STDERR, "Runtime check blocked: {$reason}\n");
    exit(1);
};

if (! config('pilot.synthetic_only')) {
    $fail('synthetic-only mode is mandatory');
}

if (! $app->environment('production') || config('app.debug') || ! config('app.key')
    || config('app.url') !== getenv('AGAC_EXPECTED_URL')
    || ! config('session.secure') || ! config('session.encrypt')
    || config('session.driver') !== 'database' || config('cache.default') !== 'database'
    || config('queue.default') !== 'database') {
    $fail('environment, origin or persistence configuration does not match the approved contract');
}

foreach (['pilot.consultation_rehearsal', 'pilot.doctor_review', 'pilot.video_sandbox', 'video.enabled', 'premium.rehearsal', 'xendit.enabled', 'xendit.paid_rehearsal', 'xendit.saved_card_rehearsal'] as $flag) {
    if (config($flag)) {
        $fail('clinical or payment rehearsal flags must remain disabled');
    }
}
if (config('xendit.secret_key') || config('xendit.webhook_token')) {
    $fail('provider credentials are not permitted in this release target');
}

try {
    $db = \Illuminate\Support\Facades\DB::connection();
    if ($db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== getenv('AGAC_EXPECTED_DB')) {
        $fail('not the configured dedicated MySQL database');
    }
    $db->select('select 1');
    $migrator = $app->make('migrator');
    if (! $migrator->repositoryExists()) {
        $fail('migration repository missing');
    }
    $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
    $ran = $migrator->getRepository()->getRan();
    sort($files);
    sort($ran);
    if ($files !== $ran) {
        $fail('database schema history differs from release; migration review required');
    }
} catch (\Throwable) {
    $fail('database or migration check failed');
}
echo "Runtime contract OK\n";
