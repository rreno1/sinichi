<?php

it('reports only the exact managed release identifier and rejects invalid markers', function () {
    $marker = base_path('../.release-sha');
    expect(file_exists($marker))->toBeFalse();

    try {
        $this->get('/release-health')->assertNotFound();
        file_put_contents($marker, str_repeat('a', 40)."\n");
        $this->get('/release-health')->assertOk()->assertContent(str_repeat('a', 40));
        file_put_contents($marker, 'invalid-marker');
        $this->get('/release-health')->assertStatus(503);
    } finally {
        if (is_file($marker)) {
            unlink($marker);
        }
    }
});
