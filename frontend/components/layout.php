<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#E6FFF7">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#04140F">
    <title><?= e($pageTitle) ?> · Sinichi</title>
    <link rel="stylesheet" href="<?= e(asset('css/output.css')) ?>?v=<?= e(filemtime(public_path('css/output.css'))) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/account.css')) ?>?v=<?= e(filemtime(public_path('css/account.css'))) ?>">
</head>
<body class="min-h-screen antialiased">
    <a class="skip" href="#main">Skip to content</a>
    <?= view('sinichi::components.navigation')->render() ?>
    <?php if (config('pilot.synthetic_only')): ?>
        <aside class="frame pilot-notice" aria-label="Test preview notice">Test preview. Use fictional information only.</aside>
    <?php endif; ?>
    <main class="frame <?= e($pageShell ?? 'shell--auth') ?>" id="main" tabindex="-1">
        <section class="<?= e($pageSurface ?? 'card auth-card') ?>" aria-labelledby="page-title">
            <?= $introHtml ?>
            <?php if (session('status')): ?>
                <p class="status" role="status"><?= e(session('status')) ?></p>
            <?php endif; ?>
            <?php if ($errors->any()): ?>
                <div class="errors" role="alert">
                    <p>Check the following and try again:</p>
                    <ul><?php foreach ($errors->all() as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <?= $contentHtml ?>
        </section>
    </main>
    <?php if (auth()->check()): ?>
        <script defer src="<?= e(asset('js/navigation.js')) ?>?v=<?= e(filemtime(public_path('js/navigation.js'))) ?>"></script>
    <?php endif; ?>
</body>
</html>
