<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#F3F5F4">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#121816">
    <title><?= e($pageTitle) ?> · Agac Telecare</title>
    <link rel="stylesheet" href="<?= e(asset('css/output.css')) ?>?v=<?= e(filemtime(public_path('css/output.css'))) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/account.css')) ?>?v=<?= e(filemtime(public_path('css/account.css'))) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/interface.css')) ?>?v=<?= e(filemtime(public_path('css/interface.css'))) ?>">
    <?php if ($pageStyles ?? false): ?>
        <link rel="stylesheet" href="<?= e(asset('css/consultation-video.css')) ?>?v=<?= e(filemtime(public_path('css/consultation-video.css'))) ?>">
    <?php endif; ?>
</head>
<body class="min-h-screen antialiased">
    <a class="skip" href="#main">Skip to content</a>
    <?= view('sinichi::components.navigation')->render() ?>
    <?php if (config('pilot.synthetic_only')): ?>
        <aside class="frame pilot-notice" aria-label="Test preview notice">Test preview. Use fictional information only.</aside>
    <?php endif; ?>
    <main class="frame <?= e($pageShell ?? 'shell--auth auth-layout') ?>" id="main" tabindex="-1">
        <?php if (! isset($pageShell)): ?>
            <aside class="auth-aside" aria-label="About Agac Telecare">
                <div class="auth-emblem" aria-hidden="true">
                    <?= view('sinichi::components.icon', ['icon' => 'video'])->render() ?>
                </div>
                <div class="auth-story">
                    <h2>Care starts with a conversation.</h2>
                    <p>Keep your medical profile and consultation records in one place.</p>
                </div>
            </aside>
        <?php endif; ?>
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
            <?php if (! isset($pageShell)): ?>
                <p class="auth-safety">For a medical emergency, seek immediate in-person care.</p>
            <?php endif; ?>
        </section>
    </main>
    <?php if (auth()->check()): ?>
        <script defer src="<?= e(asset('js/navigation.js')) ?>?v=<?= e(filemtime(public_path('js/navigation.js'))) ?>"></script>
    <?php endif; ?>
    <script defer src="<?= e(asset('js/interface.js')) ?>?v=<?= e(filemtime(public_path('js/interface.js'))) ?>"></script>
</body>
</html>
