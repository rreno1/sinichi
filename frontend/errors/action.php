<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · agac telecare</title>
    <link rel="stylesheet" href="<?= e(asset('assets/css/account.css')) ?>">
</head>
<body>
    <main class="frame shell--auth">
        <section class="card auth-card" aria-labelledby="page-title">
            <h1 id="page-title"><?= e($title) ?></h1>
            <p class="intro" role="alert"><?= e($help) ?></p>
            <p class="links"><a href="<?= e(url($destination)) ?>"><?= e($label) ?></a></p>
        </section>
    </main>
</body>
</html>
