

document.addEventListener('DOMContentLoaded', () => {

    const html = document.documentElement;


    const themeButton = document.getElementById('themeToggle');
    const themeIcon = themeButton.querySelector('.theme-icon');
    const themeLabel = themeButton.querySelector('.theme-label');

    const themeColor = document.querySelector('meta[name="theme-color"]');

    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');

    const savedTheme = localStorage.getItem('sigrp-theme');

    let currentTheme = savedTheme || (
        systemTheme.matches ? 'dark' : 'light'
    );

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

    applyTheme(currentTheme);

    themeButton.addEventListener('click', () => {

        const newTheme = currentTheme === 'dark'
            ? 'light'
            : 'dark';

        localStorage.setItem('sigrp-theme', newTheme);

        applyTheme(newTheme);
    });

  

    systemTheme.addEventListener('change', (event) => {

        if (!localStorage.getItem('sigrp-theme')) {
            applyTheme(event.matches ? 'dark' : 'light');
        }

    });


    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    function openSidebar() {
        sidebar.classList.add('open');
        sidebarOverlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar.classList.remove('open');
        sidebarOverlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    menuToggle.addEventListener('click', openSidebar);

    sidebarClose.addEventListener('click', closeSidebar);

    sidebarOverlay.addEventListener('click', closeSidebar);


    document.addEventListener('keydown', (event) => {

        if (event.key === 'Escape') {
            closeSidebar();
        }

    });

});
