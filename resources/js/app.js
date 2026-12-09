

import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.togglePassword = function () {
    const passwordField = document.getElementById('password');

    if (!passwordField) {
        return;
    }

    passwordField.type = passwordField.type === 'password' ? 'text' : 'password';
};

// Sidebar drawer untuk layar kecil
(function () {
    const toggle = document.getElementById('sidebar-toggle');
    const backdrop = document.getElementById('sidebar-backdrop');
    const sidebar = document.getElementById('app-sidebar');

    if (!toggle || !sidebar) {
        return;
    }

    const setOpen = (open) => {
        document.body.classList.toggle('sidebar-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('sidebar-open')));
    backdrop?.addEventListener('click', () => setOpen(false));
    sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
    document.addEventListener('keydown', (event) => event.key === 'Escape' && setOpen(false));
    window.matchMedia('(min-width: 901px)').addEventListener('change', () => setOpen(false));
})();

Alpine.start();
