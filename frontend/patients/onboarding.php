<?php
$pageTitle = 'Medical profile';
$pageShell = 'shell--workspace';
$pageSurface = 'workspace wizard onboarding-card';
$showReview = $step === 3 || $editing;
$visibleSteps = $showReview ? $steps : array_slice($steps, 0, 2, true);
ob_start();
?>
    <div class="onboarding-icon" aria-hidden="true"><?= view('sinichi::components.icon', ['icon' => $step === 1 ? 'user' : 'check'])->render() ?></div>
    <p class="kicker">Your health profile <span aria-hidden="true">·</span> Step <?= e($step) ?> of <?= e(count($visibleSteps)) ?></p>
    <h1 id="page-title"><?= e($steps[$step]) ?></h1>
    <p class="intro">
        <?php if ($step === 1): ?>
            A few basics help your doctor understand your needs. Only your date of birth is required.
        <?php elseif ($step === 2): ?>
            Share what you know so your doctor can care for you safely. You can leave any of these blank and update them later.
        <?php else: ?>
            Check your answers before saving your profile. You can update it later.
        <?php endif; ?>
    </p>
    <ol class="steps onboarding-steps <?= $showReview ? 'onboarding-steps--three' : '' ?>" aria-label="Medical profile steps">
        <?php foreach ($visibleSteps as $number => $title): ?>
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

    <form class="fields w-full onboarding-form" method="post" action="<?= e(route('onboarding.save', $step)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="revision" value="<?= e($revision) ?>">
        <?php if ($step === 1): ?>
            <div class="onboarding-person"><span class="avatar" aria-hidden="true"><?= e(\Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1))) ?></span><div><strong><?= e(auth()->user()->name) ?></strong><p class="hint">Your account name</p></div></div>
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
            <details class="optional-section" <?= ($data['emergency_name'] ?? '') || ($data['emergency_relationship'] ?? '') || ($data['emergency_phone'] ?? '') || $fieldErrors->hasAny(['emergency_name', 'emergency_relationship', 'emergency_phone']) ? 'open' : '' ?>>
                <summary>Emergency contact <span class="hint">Optional</span></summary>
                <p class="hint">Adding a contact does not notify them.</p>
                <fieldset class="fields contact-fields" aria-label="Emergency contact">
                <?php foreach (['emergency_name' => [100, 'text'], 'emergency_relationship' => [80, 'text'], 'emergency_phone' => [30, 'tel']] as $key => [$limit, $type]): ?>
                    <div>
                        <label for="<?= e($key) ?>"><?= e($fields[1][$key]) ?></label>
                        <input id="<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($type) ?>" maxlength="<?= e($limit) ?>"
                            value="<?= e($data[$key] ?? '') ?>" <?php if ($fieldErrors->has($key)): ?> aria-invalid="true" <?php endif; ?>>
                    </div>
                <?php endforeach; ?>
                </fieldset>
            </details>
        <?php elseif ($step === 2): ?>
            <?php $core = ['conditions', 'allergies', 'medications']; ?>
            <div class="health-fields">
                <?php foreach ($core as $key): ?>
                    <div class="health-field">
                        <label for="<?= e($key) ?>"><?= e($fields[2][$key]) ?></label>
                        <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="2" maxlength="1200" placeholder="Add details if you know them"
                            <?php if ($fieldErrors->has($key)): ?> aria-invalid="true" <?php endif; ?>><?= e($data[$key] ?? '') ?></textarea>
                        <div class="quick-answers" hidden data-quick-answers="<?= e($key) ?>">
                            <button type="button" class="answer-chip" data-answer="None">None</button>
                            <button type="button" class="answer-chip" data-answer="Not sure">Not sure</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php $extra = array_diff_key($fields[2], array_flip($core)); ?>
            <details class="optional-section" <?= array_filter(array_intersect_key($data, $extra)) || $fieldErrors->hasAny(array_keys($extra)) ? 'open' : '' ?>>
                <summary>More about your health <span class="hint">Optional</span></summary>
                <p class="hint">Add other details if they are relevant to your care.</p>
                <div class="health-fields">
                    <?php foreach ($extra as $key => $label): ?>
                        <div class="health-field">
                            <label for="<?= e($key) ?>"><?= e($label) ?></label>
                            <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="2" maxlength="1200"
                                <?php if ($fieldErrors->has($key)): ?> aria-invalid="true" <?php endif; ?>><?= e($data[$key] ?? '') ?></textarea>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>
            <p class="onboarding-privacy">Your health information is private and helps your treating doctor provide care.</p>
        <?php endif; ?>
        <div class="form-actions">
            <?php if ($step === 3 || ($step === 2 && ! $editing)): ?>
                <button class="primary" name="intent" value="finish" type="submit">Save profile <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?></button>
                <?php if ($step === 2): ?><button class="quiet" name="intent" value="continue" type="submit">Review answers</button> <button class="quiet" name="intent" value="save" type="submit" formnovalidate>Save draft</button><?php endif; ?>
            <?php else: ?>
                <button class="primary" name="intent" value="continue" type="submit">Continue <?= view('sinichi::components.icon', ['icon' => 'arrow'])->render() ?></button>
                <button class="quiet" name="intent" value="save" type="submit" formnovalidate>Save draft</button>
            <?php endif; ?>
        </div>
    </form>
<?php
$contentHtml = ob_get_clean();
require __DIR__.'/../components/layout.php';
