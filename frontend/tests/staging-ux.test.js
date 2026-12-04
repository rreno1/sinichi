import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = name => readFileSync(new URL('../' + name, import.meta.url), 'utf8');

test('the PHP shell stays neutral while restoring a protected workspace', () => {
    const shell = source('components/page-start.php');
    assert.match(shell, /data-session="pending"/);
    assert.match(shell, /<p id="workspace-loading" role="status"/);
    assert.match(shell, /if \(! empty\(\$isGuestPage\)\): \?>\s*<section id="welcome"[^>]* hidden>/);
    assert.ok(shell.indexOf('id="workspace"') < shell.indexOf('id="welcome"'));
});

test('disabled team self-service is not rendered or entered from a reset link', () => {
    const auth = source('auth/login.php');
    assert.match(auth, /if \(! \$privateTeamPreview\): \?>\s*<button[^>]+data-switch/);
    assert.match(auth, /if \(! \$privateTeamPreview\): \?>\s*<template id="forgot-template">/);
    assert.match(source('components/scripts/workspace.php'), /hasResetLink&&document\.body\.dataset\.teamPreview!=='true'/);
});

test('camera and microphone failures explain how to retry without exposing raw errors', () => {
    const video = source('components/scripts/pages-video.php');
    const start = video.indexOf('function mediaRecovery(');
    const end = video.indexOf('    join.addEventListener(',start);
    assert.ok(start >= 0 && end > start);
    const message = runInNewContext(video.slice(start,end) + '\nmediaRecovery');
    assert.match(message({ name: 'NotFoundError' }), /connect or enable both/i);
    assert.match(message({ name: 'NotAllowedError' }), /browser settings/i);
    assert.match(message({ name: 'NotReadableError' }), /close other apps/i);
    assert.doesNotMatch(message({ name: 'Unknown', message: 'raw details' }), /raw details/);
});
