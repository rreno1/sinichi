<?php foreach ($fields as $number => $labels): ?>
    <section class="profile-section" aria-labelledby="profile-section-<?= e($number) ?>">
        <h2 id="profile-section-<?= e($number) ?>"><?= e($steps[$number]) ?></h2>
        <dl class="profile-summary">
            <?php foreach ($labels as $key => $label): ?>
                <?php $value = $data[$key] ?? null; ?>
                <?php $display = $key === 'sex_at_birth' && $value !== null ? ($sexOptions[$value] ?? null) : $value; ?>
                <div>
                    <dt><?= e($label) ?></dt>
                    <dd><?= e($display ?? 'Not provided') ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </section>
<?php endforeach; ?>
