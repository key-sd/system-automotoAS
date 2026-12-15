// Interacciones generales de la aplicación

document.addEventListener('DOMContentLoaded', function () {
    // Menú lateral responsivo en móviles
    const sidebar = document.querySelector('.app-sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');
    const backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        if (sidebar && backdrop) {
            sidebar.classList.add('sidebar-open');
            backdrop.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeSidebar() {
        if (sidebar && backdrop) {
            sidebar.classList.remove('sidebar-open');
            backdrop.classList.remove('show');
            document.body.style.overflow = '';
        }
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Cerrar menú al presionar enlace en pantallas móviles
    document.querySelectorAll('.sidebar-menu .menu-link').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992) closeSidebar();
        });
    });

    // Selector de nivel de gasolina
    const fuelOptions = document.querySelectorAll('.fuel-option');
    fuelOptions.forEach(option => {
        option.addEventListener('click', function () {
            fuelOptions.forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');
            const targetInput = document.getElementById('nivel_combustible');
            if (targetInput) {
                targetInput.value = this.dataset.val;
            }
        });
    });
});

// Buscador en tablas en tiempo real
function setupTableSearch(inputId, tableId) {
    const searchInput = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    if (!searchInput || !table) return;

    searchInput.addEventListener('keyup', function () {
        const query = this.value.toLowerCase().trim();
        const rows = table.querySelectorAll('tbody tr');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    });
}
