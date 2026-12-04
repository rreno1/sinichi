<?php
$pageTitle = 'Your medical profile';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
    <a class="inline-link" href="<?= e(route('dashboard')) ?>"><?= view('sinichi::components.icon', ['icon' => 'arrow-left'])->render() ?> Back to dashboard</a>
    <h1 id="page-title">Your medical profile</h1>
    <p class="intro">This is the saved version of your profile. Last updated <?= e($savedAt->format('d M Y')) ?>.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <?= view('sinichi::patients.summary', compact('fields', 'steps', 'data', 'sexOptions'))->render() ?>
    <form class="form-actions" method="post" action="<?= e(route('profile.edit')) ?>">
        <?= csrf_field() ?>
        <button class="primary" type="submit"><?= e($hasDraft ? 'Resume draft update' : 'Update profile') ?></button>
    </form>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
