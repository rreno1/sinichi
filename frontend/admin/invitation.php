<?php
$pageTitle = 'Doctor invitation';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<h1 id="page-title">Invitation created</h1>
<p class="intro">Share this code privately with the invited doctor. It expires in 24 hours and is shown only here.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<p>Invited email: <?= e($email) ?></p>
<p>Registration page: <a href="<?= e(route('doctor.register')) ?>"><?= e(route('doctor.register')) ?></a></p>
<label for="invitation">Single-use invitation code</label>
<input id="invitation" value="<?= e($invitation) ?>" readonly autocomplete="off">
<p><a href="<?= e(route('admin.doctors')) ?>">Back to applications</a></p>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
