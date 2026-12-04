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
    <span id="role-label" class="hidden" hidden></span>
    <nav id="patient-navigation" class="relative ml-auto flex items-center gap-2" aria-label="Patient navigation" hidden>
      <button id="patient-menu-toggle" class="secondary relative z-30 grid size-11 place-items-center p-0 md:hidden" type="button"
              aria-label="Patient menu" aria-controls="patient-menu-panel" aria-expanded="false">
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
          <path d="M5 9h14M5 15h14"/>
        </svg>
      </button>
      <a class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-teal-800 hover:bg-slate-50 aria-[current=page]:bg-teal-50 md:block"
         href="/patients/dashboard.php"<?= $patientProfileView ? '' : ' aria-current="page"' ?>>Dashboard</a>
      <button id="patient-profile-toggle" class="secondary hidden items-center gap-2 md:flex" type="button"
              aria-controls="patient-menu-panel" aria-expanded="false">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
          <circle cx="12" cy="8" r="3"/><path d="M5 20v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2"/>
        </svg>
        Profile
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="m6 9 6 6 6-6"/>
        </svg>
      </button>
      <div id="patient-menu-backdrop" class="fixed inset-0 z-10 bg-slate-900/30 md:hidden" aria-hidden="true" hidden></div>
      <div id="patient-menu-panel" class="absolute right-0 top-full z-20 mt-2 grid w-56 gap-1 rounded-xl border border-slate-200 bg-white p-2 shadow-lg" hidden>
        <a class="rounded-lg px-3 py-2 text-sm font-semibold text-teal-800 hover:bg-slate-50 aria-[current=page]:bg-teal-50 md:hidden"
           href="/patients/dashboard.php"<?= $patientProfileView ? '' : ' aria-current="page"' ?>>Dashboard</a>
        <a class="rounded-lg px-3 py-2 text-sm font-semibold text-teal-800 hover:bg-slate-50 aria-[current=page]:bg-teal-50"
           href="/patients/dashboard.php?view=profile"<?= $patientProfileView ? ' aria-current="page"' : '' ?>>My profile</a>
        <button id="logout" class="secondary text-left" type="button" hidden>Sign out</button>
      </div>
    </nav>
    <?php else: ?>

    <div class="header-actions"><span id="role-label" class="role-label" hidden></span><button id="account" class="secondary" hidden>Account</button><button id="logout" class="secondary" hidden>Sign out</button></div>
    <?php endif; ?>
  </div>
</header>
<?php if (! empty($patientNavigation)): ?>
<script nonce="<?= frontendEscape($scriptNonce) ?>">
document.addEventListener('DOMContentLoaded', () => {
    const nav = document.getElementById('patient-navigation');
    const mobile = document.getElementById('patient-menu-toggle');
    const profile = document.getElementById('patient-profile-toggle');
    const panel = document.getElementById('patient-menu-panel');
    const backdrop = document.getElementById('patient-menu-backdrop');
    const content = document.getElementById('content');
    const desktop = window.matchMedia('(min-width: 48rem)');
    const currentTrigger = () => desktop.matches ? profile : mobile;
    const firstLink = () => panel.querySelector(desktop.matches ? 'a[href$="?view=profile"]' : 'a');
    let open = false;

    function setOpen(next, restoreFocus = false) {
        open = next;
        panel.hidden = !open;
        backdrop.hidden = !open || desktop.matches;
        mobile.setAttribute('aria-expanded', String(open && !desktop.matches));
        profile.setAttribute('aria-expanded', String(open && desktop.matches));
        if (restoreFocus && !nav.hidden) currentTrigger().focus();
    }
    function syncVisibility() {
        nav.hidden = document.body.dataset.session !== 'authenticated' || content.hidden;
        if (nav.hidden) setOpen(false);
    }
    for (const trigger of [mobile, profile]) {
        trigger.addEventListener('click', () => {
            setOpen(!open);
            if (open) firstLink().focus();
        });
    }
    backdrop.addEventListener('click', () => setOpen(false, true));
    panel.addEventListener('click', event => {
        if (open && event.target.closest('a,button')) setOpen(false, true);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && open) {
            event.preventDefault();
            setOpen(false, true);
        }
    });
    for (const type of ['pointerdown', 'focusin']) {
        document.addEventListener(type, event => {
            if (open && !nav.contains(event.target)) setOpen(false);
        });
    }
    desktop.addEventListener('change', () => {
        const focus = document.activeElement;
        setOpen(false, panel.contains(focus) || focus === mobile || focus === profile);
    });
    const observer = new MutationObserver(syncVisibility);
    observer.observe(document.body, {attributes: true, attributeFilter: ['data-session']});
    observer.observe(content, {attributes: true, attributeFilter: ['hidden']});
    syncVisibility();
});
</script>
<?php endif; ?>
