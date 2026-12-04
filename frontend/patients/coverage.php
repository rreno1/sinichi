<?php
$pageTitle = 'PhilHealth preferences';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
<p class="kicker">Optional · Coverage preferences</p>
<h1 id="page-title">PhilHealth coverage</h1>
<p class="intro">Tell us whether you would like to use PhilHealth if eligible services become available through a formal accredited-clinic arrangement.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<section class="panel">
    <h2>Coverage is not yet available</h2>
    <p>Saving your preference does not register you with PhilHealth, verify eligibility, or reduce consultation fees. Do not submit a PhilHealth number, identity document or selfie here.</p>
    <p>All consultations remain self-pay until applicable coverage is confirmed. You can change this preference later.</p>
    <form class="fields" method="post" action="<?= e(route('coverage.save')) ?>"><?= csrf_field() ?>
        <label><input type="radio" name="interested" value="1" required <?= ($preference && $preference->interested) ? 'checked' : '' ?>> I am interested in future PhilHealth coverage.</label>
        <label><input type="radio" name="interested" value="0" required <?= ($preference && ! $preference->interested) ? 'checked' : '' ?>> Skip for now / self-pay.</label>
        <button class="primary" type="submit">Continue</button>
    </form>
</section>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
