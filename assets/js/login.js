
/* ==========================================
   SIGRP-ITTLA
   LOGIN - JAVASCRIPT
========================================== */

document.addEventListener('DOMContentLoaded', () => {

    const html = document.documentElement;
    const themeButton = document.getElementById('themeToggle');
    const themeIcon = themeButton.querySelector('.theme-icon');
    const themeLabel = themeButton.querySelector('.theme-label');

    const passwordInput = document.getElementById('password');
    const showPassword = document.getElementById('showPassword');

    const themeColor = document.querySelector('meta[name="theme-color"]');

    // Detectar preferencia del sistema operativo
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');

    // Recuperar preferencia guardada
    const savedTheme = localStorage.getItem('sigrp-theme');

    // Si no existe preferencia, utilizar la del sistema
    let currentTheme = savedTheme || (
        systemTheme.matches ? 'dark' : 'light'
    );

    // Aplicar tema
    function applyTheme(theme) {

        currentTheme = theme;

        html.setAttribute('data-theme', theme);

        if (theme === 'dark') {
            themeIcon.textContent = '☀';
            themeLabel.textContent = 'Modo claro';

            themeColor.content = '#101713';

        } else {
            themeIcon.textContent = '☾';
            themeLabel.textContent = 'Modo oscuro';

            themeColor.content = '#F5F7F2';
        }
    }

    // Inicializar
    applyTheme(currentTheme);

    // Cambiar manualmente
    themeButton.addEventListener('click', () => {

        const newTheme = currentTheme === 'dark'
            ? 'light'
            : 'dark';

        // Guardar preferencia del usuario
        localStorage.setItem('sigrp-theme', newTheme);

        applyTheme(newTheme);
    });

    // Detectar cambios del sistema operativo
    // Solo si el usuario no ha elegido un tema manualmente
    systemTheme.addEventListener('change', (event) => {

        const manualTheme = localStorage.getItem('sigrp-theme');

        if (!manualTheme) {
            applyTheme(event.matches ? 'dark' : 'light');
        }
    });

    // Mostrar y ocultar contraseña
    showPassword.addEventListener('click', () => {

        const isPassword = passwordInput.type === 'password';

        passwordInput.type = isPassword ? 'text' : 'password';

        showPassword.textContent = isPassword
            ? 'Ocultar'
            : 'Mostrar';

    });

});
