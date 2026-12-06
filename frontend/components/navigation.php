<?php $doctorAccount = auth()->user()?->role === 'doctor' && ! config('pilot.synthetic_only'); ?>
<?php $adminAccount = auth()->user()?->role === 'admin'; ?>
<?php $staffAccount = auth()->user()?->role === 'staff'; ?>
<?php $patientNav = auth()->check() && auth()->user()->role === 'patient' && auth()->user()->email_verified_at !== null && app(\App\Services\ConsultationWorkflow::class)->enabled(); ?>
<?php $dashboardRoute = $adminAccount ? 'admin.doctors' : ($staffAccount ? 'staff.dashboard' : ($doctorAccount ? 'doctor.dashboard' : 'dashboard')); ?>
<header class="frame site-header">
    <nav class="navbar" aria-label="Main navigation">
        <a class="brand" href="<?= e(auth()->check() ? route($dashboardRoute) : route('login')) ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" focusable="false"><path d="M10 4.5v11M4.5 10h11"></path></svg>
            </span>
            <span>agac telecare</span>
        </a>
        <?php if ($patientNav): ?>
            <div class="patient-nav" aria-label="Care navigation">
                <a href="<?= e(route('dashboard')) ?>" <?php if (request()->routeIs('dashboard')): ?>aria-current="page"<?php endif; ?>><?= view('sinichi::components.icon', ['icon' => 'dashboard'])->render() ?> Home</a>
                <a href="<?= e(route('consultations.index')) ?>" <?php if (request()->routeIs('consultations.*')): ?>aria-current="page"<?php endif; ?>><?= view('sinichi::components.icon', ['icon' => 'video'])->render() ?> Consultations</a>
                <a href="<?= e(route('profile')) ?>" <?php if (request()->routeIs('profile')): ?>aria-current="page"<?php endif; ?>><?= view('sinichi::components.icon', ['icon' => 'user'])->render() ?> Profile</a>
            </div>
        <?php endif; ?>
        <?php if (auth()->check()): ?>
            <div class="nav-end">
                <?php if (! $patientNav): ?>
                <a class="nav-link" href="<?= e(route($dashboardRoute)) ?>" <?php if (request()->routeIs($dashboardRoute)): ?> aria-current="page" <?php endif; ?>>Dashboard</a>
                <?php endif; ?>
                <details class="account-menu" data-account-menu>
                    <summary class="account-toggle" aria-label="Profile menu">
                        <span class="avatar" aria-hidden="true"><?= e(Illuminate\Support\Str::upper(Illuminate\Support\Str::substr(auth()->user()->name, 0, 1))) ?></span>
                        <span class="account-name" aria-hidden="true"><?= e(auth()->user()->name) ?></span>
                        <?= view('sinichi::components.icon', ['icon' => 'chevron'])->render() ?>
                    </summary>
                    <div class="account-panel">
                        <div class="account-panel-heading">
                            <strong><?= e(auth()->user()->name) ?></strong>
                            <span><?= e($adminAccount ? 'Administrator' : ($staffAccount ? 'Operations staff' : ($doctorAccount ? 'Doctor account' : 'Patient account'))) ?></span>
                        </div>
                        <?php if (! $patientNav): ?><a class="menu-row menu-dashboard" href="<?= e(route($dashboardRoute)) ?>" <?php if (request()->routeIs($dashboardRoute)): ?> aria-current="page" <?php endif; ?>>
                            <?= view('sinichi::components.icon', ['icon' => 'dashboard'])->render() ?> Dashboard
                        </a><?php endif; ?>
                        <?php if (! $doctorAccount && ! $adminAccount && ! $staffAccount): ?>
                        <a class="menu-row" href="<?= e(route('profile')) ?>" <?php if (request()->routeIs('profile')): ?> aria-current="page" <?php endif; ?>>
                            <?= view('sinichi::components.icon', ['icon' => 'user'])->render() ?> Medical profile
                        </a>
                        <a class="menu-row" href="<?= e(route('premium')) ?>">Premium · Coming soon</a>
                        <?php if (! config('pilot.synthetic_only') && ! App\Services\OwnerAcceptance::free()): ?>
                            <a class="menu-row" href="<?= e(route('payment-methods')) ?>">Payment methods</a>
                        <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($adminAccount): ?><a class="menu-row" href="<?= e(route('admin.staff')) ?>">Manage staff</a><?php endif; ?>
                        <form method="post" action="<?= e(route('logout')) ?>">
                            <?= csrf_field() ?>
                            <button class="menu-row" type="submit">
                                <?= view('sinichi::components.icon', ['icon' => 'sign-out'])->render() ?> Sign out
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        <?php endif; ?>
    </nav>
</header>
