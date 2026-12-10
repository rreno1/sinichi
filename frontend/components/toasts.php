<?php
$toastMessages = [];
foreach ($errors->getBag('default')->messages() as $field => $messages) {
    foreach ($messages as $message) {
        $toastMessages[] = ['field' => $field, 'message' => $message, 'href' => null];
    }
}
foreach ($toastFields?->messages() ?? [] as $field => $messages) {
    $targetStep = isset($toastProfileFields[1][$field]) ? 1 : 2;
    foreach ($messages as $message) {
        $toastMessages[] = ['field' => $field, 'message' => $message, 'href' => $targetStep === $toastStep ? '#'.$field : route('onboarding.step', $targetStep)];
    }
}
?>
<div class="toast-region" data-toast-region aria-label="Notifications">
    <?php if (is_string(session('status')) && session('status') !== ''): ?>
        <div class="toast toast--success" data-toast data-toast-kind="success">
            <div class="toast-copy" role="status"><?= e(session('status')) ?></div>
            <button class="toast-close" type="button" data-toast-close aria-label="Dismiss notification" hidden>×</button>
        </div>
    <?php endif; ?>
    <?php if ($toastMessages): ?>
        <div class="toast toast--error" data-toast data-toast-kind="error">
            <div class="toast-copy" role="alert">
                <p>Check the following and try again:</p>
                <ul>
                    <?php foreach ($toastMessages as $item): ?>
                        <li data-toast-field="<?= e($item['field']) ?>">
                            <?php if ($item['href']): ?><a href="<?= e($item['href']) ?>"><?= e($item['message']) ?></a>
                            <?php else: ?><?= e($item['message']) ?><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <button class="toast-close" type="button" data-toast-close aria-label="Dismiss notification" hidden>×</button>
        </div>
    <?php endif; ?>
</div>
