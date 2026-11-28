
document.addEventListener('DOMContentLoaded', () => {

    // Mantener el tema utilizado en el resto del sistema
    const html = document.documentElement;

    const savedTheme = localStorage.getItem('sigrp-theme');

    const systemTheme = window.matchMedia(
        '(prefers-color-scheme: dark)'
    );

    html.setAttribute(
        'data-theme',
        savedTheme || (systemTheme.matches ? 'dark' : 'light')
    );

    // Validación visual de matrícula y correo
    const matricula = document.getElementById('numero_control');
    const correo = document.getElementById('correo');

    function validarCorreo() {

        const numero = matricula.value.trim();
        const email = correo.value.trim().toLowerCase();

        const correoEsperado =
            `l${numero}@tlalnepantla.tecnm.mx`;

        correo.setCustomValidity(
            email === correoEsperado
                ? ''
                : 'El correo institucional debe coincidir con tu número de control.'
        );
    }

    matricula.addEventListener('input', validarCorreo);
    correo.addEventListener('input', validarCorreo);

    // Confirmación de contraseña
    const password = document.getElementById('password');
    const confirmar = document.getElementById('confirmar_password');

    confirmar.addEventListener('input', () => {

        confirmar.setCustomValidity(
            password.value === confirmar.value
                ? ''
                : 'Las contraseñas no coinciden.'
        );

    });

});
