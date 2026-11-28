
document.addEventListener('DOMContentLoaded', () => {

    /* =====================================
       MODAL DE REVISIÓN
    ===================================== */

    const modal = document.getElementById('reviewModal');
    const closeModal = document.getElementById('closeModal');
    const cancelReview = document.getElementById('cancelReview');

    const documentId = document.getElementById('modalDocumentId');
    const modalTitle = document.getElementById('modalTitle');
    const estado = document.getElementById('estado');
    const observaciones = document.getElementById('observaciones');

    document.querySelectorAll('.review-button').forEach(button => {

        button.addEventListener('click', () => {

            documentId.value = button.dataset.id;

            modalTitle.textContent =
                'Revisar: ' + button.dataset.name;

            estado.value = button.dataset.status === 'pendiente'
                ? 'en_revision'
                : button.dataset.status;

            observaciones.value = button.dataset.observations || '';

            modal.classList.add('open');
        });

    });

    function cerrarModal() {
        modal.classList.remove('open');
    }

    closeModal.addEventListener('click', cerrarModal);
    cancelReview.addEventListener('click', cerrarModal);

    modal.addEventListener('click', event => {
        if (event.target === modal) {
            cerrarModal();
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            cerrarModal();
        }
    });



    const html = document.documentElement;
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
    const savedTheme = localStorage.getItem('sigrp-theme');

    const theme = savedTheme || (
        systemTheme.matches ? 'dark' : 'light'
    );

    html.setAttribute('data-theme', theme);

    const themeColor = document.querySelector('meta[name="theme-color"]');

    if (themeColor) {
        themeColor.content = theme === 'dark'
            ? '#101713'
            : '#F5F7F2';
    }

});
