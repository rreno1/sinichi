<?php $doctorAccount = auth()->user()?->role === 'doctor' && ! config('pilot.synthetic_only'); ?>
<?php $adminAccount = auth()->user()?->role === 'admin'; ?>
<?php $staffAccount = auth()->user()?->role === 'staff'; ?>
<?php $dashboardRoute = $adminAccount ? 'admin.doctors' : ($staffAccount ? 'staff.dashboard' : ($doctorAccount ? 'doctor.dashboard' : 'dashboard')); ?>
<header class="frame site-header">
    <nav class="navbar" aria-label="Main navigation">
        <a class="brand" href="<?= e(auth()->check() ? route($dashboardRoute) : route('login')) ?>">
            <span>agac telecare</span>
        </a>
        <?php if (auth()->check()): ?>
            <div class="nav-end">
                <details class="account-menu" data-account-menu>
                    <summary class="account-toggle" aria-label="Profile menu">
                        <svg class="account-symbol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="9" r="3"/><path d="M5.5 18a7 7 0 0 1 13 0" stroke-linecap="round"/></svg>
                    </summary>
                    <div class="account-panel">
                        <div class="account-panel-heading">
                            <strong><?= e(auth()->user()->name) ?></strong>
                            <span><?= e($adminAccount ? 'Administrator' : ($staffAccount ? 'Operations staff' : ($doctorAccount ? 'Doctor account' : 'Patient account'))) ?></span>
                        </div>
                        <a class="menu-row menu-dashboard" href="<?= e(route($dashboardRoute)) ?>" <?php if (request()->routeIs($dashboardRoute)): ?> aria-current="page" <?php endif; ?>>
                            <?= view('sinichi::components.icon', ['icon' => 'dashboard'])->render() ?> Dashboard
                        </a>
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
