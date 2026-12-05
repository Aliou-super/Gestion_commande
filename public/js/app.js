// Gestion des commandes - interactions UI
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggler = document.getElementById('sidebarToggle');

    const toggleSidebar = () => {
        sidebar?.classList.toggle('open');
        backdrop?.classList.toggle('show');
    };

    toggler?.addEventListener('click', toggleSidebar);
    backdrop?.addEventListener('click', toggleSidebar);

    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
});
