

import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.togglePassword = function () {
    const passwordField = document.getElementById('password');

    if (!passwordField) {
        return;
    }

    passwordField.type = passwordField.type === 'password' ? 'text' : 'password';
};

Alpine.start();
