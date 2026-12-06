<?php
$states = ['awaiting_payment' => 'Payment pending', 'queued' => 'Finding a doctor', 'matched' => 'Doctor ready', 'in_room' => 'In progress', 'ready' => 'Ready to finish', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'expired' => 'Expired', 'interrupted' => 'Interrupted'];
$hasVisits = $history && $history->total() > 0;
?>
<section class="history visit-history" id="consultation-history" aria-labelledby="history-title">
    <div class="visit-history-heading"><div><h2 class="section-title" id="history-title">Consultation History</h2><p class="hint">Your recent visits and records.</p></div><?php if ($hasVisits): ?><span class="visit-count"><?= e($history->total()) ?> <?= $history->total() === 1 ? 'visit' : 'visits' ?></span><?php endif; ?></div>
    <?php if ($hasVisits): ?>
        <div class="visit-table-panel">
            <table class="visit-table" role="table" aria-labelledby="history-title">
                <thead role="rowgroup"><tr role="row"><th scope="col" role="columnheader">Date &amp; time (PHT)</th><th scope="col" role="columnheader">Doctor</th><th scope="col" role="columnheader">Status</th><th scope="col" role="columnheader"><span class="visit-sr-only">Action</span></th></tr></thead>
                <tbody role="rowgroup">
                    <?php foreach ($history as $visit): ?>
                        <?php $when = \Illuminate\Support\Carbon::parse($visit->requested_at, config('app.timezone'))->setTimezone('Asia/Manila'); ?>
                        <tr role="row">
                            <td role="cell" class="visit-date"><span class="visit-mobile-label" aria-hidden="true">Date &amp; time (PHT)</span><time datetime="<?= e($when->toIso8601String()) ?>"><strong><?= e($when->format('M j, Y')) ?></strong><small><?= e($when->format('g:i A')) ?></small></time></td>
                            <td role="cell" class="visit-doctor"><span class="visit-mobile-label" aria-hidden="true">Doctor</span><?= e($visit->doctor_name ?? 'Not assigned') ?></td>
                            <td role="cell" class="visit-status"><span class="status-pill" data-state="<?= e($visit->status) ?>"><?= e($states[$visit->status] ?? 'Unknown') ?></span></td>
                            <td role="cell" class="visit-action"><a class="visit-link" href="<?= e(route('consultations.show', $visit->id)) ?>" aria-label="<?= e(($visit->status === 'completed' ? 'View record' : 'View visit').' on '.$when->format('M j, Y g:i A')) ?>"><?= $visit->status === 'completed' ? 'View record' : 'View visit' ?> <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($history->isEmpty()): ?><tr role="row"><td role="cell" colspan="4">No visits on this page. <a href="<?= e($history->url(1)) ?>">Go to first page</a>.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <nav class="visit-pagination" aria-label="Consultation history pages">
                <p class="hint"><?= $history->firstItem() ? e($history->firstItem().'–'.$history->lastItem().' of '.$history->total().' visits') : e($history->total().' visits') ?></p>
                <div class="visit-page-controls">
                    <?php if ($history->previousPageUrl()): ?><a class="visit-page" href="<?= e($history->previousPageUrl()) ?>" rel="prev" aria-label="Previous page"><?= view('sinichi::components.icon', ['icon' => 'arrow-left'])->render() ?> Previous</a><?php else: ?><span class="visit-page visit-page--disabled" aria-disabled="true">Previous</span><?php endif; ?>
                    <span class="visit-page-number" aria-current="page">Page <?= e($history->currentPage()) ?> of <?= e($history->lastPage()) ?></span>
                    <?php if ($history->nextPageUrl()): ?><a class="visit-page" href="<?= e($history->nextPageUrl()) ?>" rel="next" aria-label="Next page">Next <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?></a><?php else: ?><span class="visit-page visit-page--disabled" aria-disabled="true">Next</span><?php endif; ?>
                </div>
            </nav>
        </div>
    <?php else: ?>
        <div class="empty-state"><span class="care-icon"><?= view('sinichi::components.icon', ['icon' => 'history'])->render() ?></span><div><h3>No consultations yet</h3><p>Visit summaries and documents will appear here after your consultations.</p></div></div>
    <?php endif; ?>
</section>
