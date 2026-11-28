
document.addEventListener('DOMContentLoaded', () => {

    const html = document.documentElement;

    const savedTheme = localStorage.getItem('sigrp-theme');

    const systemTheme = window.matchMedia(
        '(prefers-color-scheme: dark)'
    );

    const theme = savedTheme || (
        systemTheme.matches ? 'dark' : 'light'
    );

    html.setAttribute('data-theme', theme);

    const themeColor = document.querySelector(
        'meta[name="theme-color"]'
    );

    if (themeColor) {
        themeColor.content = theme === 'dark'
            ? '#101713'
            : '#F5F7F2';
    }

});
