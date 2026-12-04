<?php
$pageTitle = 'Medical document draft';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace';
ob_start();
?>
<h1 id="page-title"><?= e(\App\Services\ConsultationWorkflow::DOCUMENTS[$draft->kind]) ?></h1>
<p class="intro">Fictional test draft — not for medical use, not signed, not a prescription or certificate.</p>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
<p>Reference <?= e($row->reference) ?></p>
<p><?= nl2br(e($body)) ?></p>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
