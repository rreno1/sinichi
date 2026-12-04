<?php
    $paths = [
        'chevron' => 'm6 9 6 6 6-6',
        'arrow' => 'M4 12h15m-6-6 6 6-6 6',
        'arrow-left' => 'M20 12H5m6 6-6-6 6-6',
        'check' => 'm5 12 4 4L19 6',
        'dashboard' => 'M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z',
        'user' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m12-14a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
        'sign-out' => 'M10 17l5-5-5-5m5 5H3m10-8h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6',
        'video' => 'M22 8l-6 4 6 4V8zM4 5h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z',
        'calendar' => 'M4 5h16a1 1 0 0 1 1 1v14H3V6a1 1 0 0 1 1-1Zm3-2v4m10-4v4M3 10h18',
        'history' => 'M3 13a9 9 0 1 0 2-6L3 9m0-5v5h5m4-2v6l4 2',
    ];
?>
<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <path d="<?= e($paths[$icon]) ?>"></path>
</svg>
