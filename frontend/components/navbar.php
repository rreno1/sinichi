<?php
if (! isset($scriptNonce)) {
    http_response_code(404);
    exit;
}
?>
<header class="app-header">
  <div class="header-inner<?= ! empty($patientNavigation) ? ' flex-nowrap' : '' ?>">
    <a href="/" class="brand" aria-label="Sinichi home"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span><span>sinichi<span class="brand-dot">.</span><small>TELEHEALTH</small></span></a>
    <?php if (! empty($patientNavigation)): ?>
    <?php $patientProfileView = ($_GET['view'] ?? '') === 'profile'; ?>
    <span class="preview-tag hidden lg:inline-flex"><?= $privateTeamPreview ? 'Team preview' : 'Development preview' ?></span>
    <span id="role-label" class="hidden" hidden></span>
    <nav id="patient-navigation" class="group relative ml-auto" aria-label="Patient navigation" data-open="false" hidden>
      <button id="patient-menu-toggle" class="secondary grid size-11 place-items-center p-0 md:hidden" type="button"
              aria-label="Patient menu" aria-controls="patient-menu-panel" aria-expanded="false">
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
          <path d="M5 9h14M5 15h14"/>
        </svg>
      </button>
      <div id="patient-menu-panel" class="absolute right-0 top-full z-20 mt-2 hidden w-56 gap-1 rounded-xl border border-slate-200 bg-white p-2 shadow-lg group-data-[open=true]:grid md:static md:mt-0 md:flex md:w-auto md:items-center md:border-0 md:bg-transparent md:p-0 md:shadow-none">
        <a class="rounded-lg px-3 py-2 text-sm font-semibold text-teal-800 hover:bg-slate-50 aria-[current=page]:bg-teal-50" href="/patients/dashboard.php"<?= $patientProfileView ? '' : ' aria-current="page"' ?>>Dashboard</a>
        <a class="rounded-lg px-3 py-2 text-sm font-semibold text-teal-800 hover:bg-slate-50 aria-[current=page]:bg-teal-50" href="/patients/dashboard.php?view=profile"<?= $patientProfileView ? ' aria-current="page"' : '' ?>>Profile</a>
        <button id="account" class="secondary" type="button" hidden>Account</button>
        <button id="logout" class="secondary" type="button" hidden>Sign out</button>
      </div>
    </nav>
    <?php else: ?>
    <span class="preview-tag"><?= $privateTeamPreview ? 'Team preview' : 'Development preview' ?></span>
    <div class="header-actions"><span id="role-label" class="role-label" hidden></span><button id="account" class="secondary" hidden>Account</button><button id="logout" class="secondary" hidden>Sign out</button></div>
    <?php endif; ?>
  </div>
</header>
<?php if (! empty($patientNavigation)): ?>
<script nonce="<?= frontendEscape($scriptNonce) ?>">
document.addEventListener('DOMContentLoaded', () => {
    const nav = document.getElementById('patient-navigation');
    const toggle = document.getElementById('patient-menu-toggle');
    const panel = document.getElementById('patient-menu-panel');
    const content = document.getElementById('content');
    const desktop = window.matchMedia('(min-width: 48rem)');

    function setOpen(open, restoreFocus = false) {
        nav.dataset.open = String(open);
        toggle.setAttribute('aria-expanded', String(open));
        if (restoreFocus && !nav.hidden && !desktop.matches) toggle.focus();
    }
    function syncVisibility() {
        nav.hidden = document.body.dataset.session !== 'authenticated' || content.hidden;
        if (nav.hidden) setOpen(false);
    }

    toggle.addEventListener('click', () => {
        const open = nav.dataset.open !== 'true';
        setOpen(open);
        if (open) panel.querySelector('a').focus();
    });
    panel.addEventListener('click', event => {
        if (nav.dataset.open === 'true' && event.target.closest('a,button')) setOpen(false, true);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && nav.dataset.open === 'true') {
            event.preventDefault();
            setOpen(false, true);
        }
    });
    for (const type of ['pointerdown', 'focusin']) {
        document.addEventListener(type, event => {
            if (nav.dataset.open === 'true' && !nav.contains(event.target)) setOpen(false);
        });
    }
    desktop.addEventListener('change', () => {
        const focusWasInPanel = panel.contains(document.activeElement);
        const focusWasOnToggle = document.activeElement === toggle;
        setOpen(false, !desktop.matches && focusWasInPanel);
        if (desktop.matches && focusWasOnToggle && !nav.hidden) panel.querySelector('a').focus();
    });

    const observer = new MutationObserver(syncVisibility);
    observer.observe(document.body, {attributes: true, attributeFilter: ['data-session']});
    observer.observe(content, {attributes: true, attributeFilter: ['hidden']});
    syncVisibility();
});
</script>
<?php endif; ?>
