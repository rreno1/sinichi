<?php
$pageTitle = 'Administrator sign in';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<h1 id="page-title"><?= e($pageTitle) ?></h1>
<p class="intro">Development test only. Use fictional information and documents.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<form class="fields" method="post" action="<?= e(route('admin.login')) ?>">
    <?= csrf_field() ?>
    <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" required></div>
    <div><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
    <button class="primary" type="submit">Sign in</button>
</form>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
