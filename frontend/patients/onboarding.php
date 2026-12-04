<?php
$pageTitle = 'Medical profile';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard';
ob_start();
?>
    <p class="kicker">Medical profile <span aria-hidden="true">·</span> Step <?= e($step) ?> of <?= e(count($steps)) ?></p>
    <h1 id="page-title"><?= e($steps[$step]) ?></h1>
    <p class="intro">
        <?php if ($step === 1): ?>
            Start with the basics. An emergency contact is optional, and adding one does not notify them.
        <?php elseif ($step === 2): ?>
            Add information that may help with your care. Leave fields blank, or enter “None” or “Not sure” where appropriate.
        <?php else: ?>
            Check your answers before saving your profile. You can update it later.
        <?php endif; ?>
    </p>
    <ol class="steps" aria-label="Medical profile steps">
        <?php foreach ($steps as $number => $title): ?>
            <li <?php if ($number === $step): ?> aria-current="step" <?php endif; ?>>
                <?php if ($number < $step): ?>
                    <a class="step-item" href="<?= e(route('onboarding.step', $number)) ?>">
                        <span class="step-number" aria-hidden="true"><?= view('sinichi::components.icon', ['icon' => 'check'])->render() ?></span>
                        <span><?= e($title) ?></span>
                    </a>
                <?php else: ?>
                    <span class="step-item"><span class="step-number" aria-hidden="true"><?= e($number) ?></span><span><?= e($title) ?></span></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php if ($fieldErrors->any()): ?>
        <div class="errors" role="alert">
            <p>Check the following and try again:</p>
            <ul>
                <?php foreach ($fieldErrors->messages() as $field => $messages): ?>
                    <?php foreach ($messages as $message): ?>
                        <li>
                            <?php if ($step < 3): ?>
                                <a href="#<?= e($field) ?>"><?= e($message) ?></a>
                            <?php else: ?>
                                <a href="<?= e(route('onboarding.step', isset($fields[1][$field]) ? 1 : 2)) ?>"><?= e($message) ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
<?php
$introHtml = ob_get_clean();
ob_start();
?>
    <?php if ($step === 3): ?>
        <?= view('sinichi::patients.summary', compact('fields', 'steps', 'data', 'sexOptions'))->render() ?>
    <?php endif; ?>

    <form class="fields w-full" method="post" action="<?= e(route('onboarding.save', $step)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="revision" value="<?= e($revision) ?>">
        <?php if ($step === 1): ?>
            <p class="hint">Account name: <?= e(auth()->user()->name) ?></p>
            <div class="profile-columns">
                <div>
                    <label for="birth_date"><?= e($fields[1]['birth_date']) ?></label>
                    <input id="birth_date" name="birth_date" type="date" min="1900-01-01" max="<?= e(now()->toDateString()) ?>"
                        value="<?= e($data['birth_date'] ?? '') ?>" aria-describedby="birth_date_hint"
                        <?php if ($fieldErrors->has('birth_date')): ?> aria-invalid="true" <?php endif; ?>>
                    <p id="birth_date_hint" class="hint">Required before continuing.</p>
                </div>
                <div>
                    <label for="sex_at_birth"><?= e($fields[1]['sex_at_birth']) ?></label>
                    <select id="sex_at_birth" name="sex_at_birth" <?php if ($fieldErrors->has('sex_at_birth')): ?> aria-invalid="true" <?php endif; ?>>
                        <option value="">Not provided</option>
                        <?php foreach ($sexOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= (($data['sex_at_birth'] ?? '') === $value) ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <fieldset class="fields contact-fields">
                <legend>Emergency contact (optional)</legend>
                <?php foreach (['emergency_name' => [100, 'text'], 'emergency_relationship' => [80, 'text'], 'emergency_phone' => [30, 'tel']] as $key => [$limit, $type]): ?>
                    <div>
                        <label for="<?= e($key) ?>"><?= e($fields[1][$key]) ?></label>
                        <input id="<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($type) ?>" maxlength="<?= e($limit) ?>"
                            value="<?= e($data[$key] ?? '') ?>" <?php if ($fieldErrors->has($key)): ?> aria-invalid="true" <?php endif; ?>>
                    </div>
                <?php endforeach; ?>
            </fieldset>
        <?php elseif ($step === 2): ?>
            <div class="profile-columns">
                <?php foreach ($fields[2] as $key => $label): ?>
                    <div>
                        <label for="<?= e($key) ?>"><?= e($label) ?></label>
                        <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="3" maxlength="1200"
                            <?php if ($fieldErrors->has($key)): ?> aria-invalid="true" <?php endif; ?>><?= e($data[$key] ?? '') ?></textarea>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="form-actions">
            <?php if ($step === 3): ?>
                <button class="primary" name="intent" value="finish" type="submit">Save profile</button>
            <?php else: ?>
                <button class="primary" name="intent" value="continue" type="submit">Continue <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?></button>
                <button class="quiet" name="intent" value="save" type="submit" formnovalidate>Save draft</button>
            <?php endif; ?>
        </div>
    </form>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
