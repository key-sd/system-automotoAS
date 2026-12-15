<?php
// Menú lateral de navegación
require_once __DIR__ . '/../config/database.php';

$activeOrdersCount = 0;
$lowStockCount = 0;

try {
    $db = getDBConnection();
    $stmtActivas = $db->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado NOT IN ('entregado', 'cancelado')");
    $activeOrdersCount = (int)$stmtActivas->fetchColumn();

    $stmtLowStock = $db->query("SELECT COUNT(*) FROM productos WHERE stock_actual <= stock_minimo AND estado = 'activo'");
    $lowStockCount = (int)$stmtLowStock->fetchColumn();
} catch (Exception $e) {
    // Si la base de datos aún no está lista continúa sin error
}
?>
<aside class="app-sidebar">
    <!-- Logotipo y título -->
    <div class="sidebar-brand justify-content-between">
        <a href="<?= url('index.php') ?>" class="d-flex align-items-center gap-2 text-decoration-none">
            <div class="brand-icon-box">
                <i class="fa-solid fa-motorcycle"></i>
            </div>
            <div>
                <h5 class="brand-title">AutoMoto <span>AS</span></h5>
                <span class="brand-subtitle">TALLER DE MOTOS</span>
            </div>
        </a>
        <button type="button" class="btn btn-sm btn-outline-light border-0 d-none sidebar-close-btn" id="sidebarClose" aria-label="Cerrar">
            <i class="fa-solid fa-xmark fs-5"></i>
        </button>
    </div>

    <!-- Enlaces del menú -->
    <ul class="sidebar-menu">
        <li class="menu-header">MENÚ</li>
        
        <li class="menu-item">
            <a href="<?= url('index.php') ?>" class="menu-link <?= ($currentScript === 'index.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="menu-item">
            <a href="<?= url('modules/agenda.php') ?>" class="menu-link <?= ($currentScript === 'agenda.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Agenda</span>
            </a>
        </li>

        <li class="menu-header">TALLER</li>

        <li class="menu-item">
            <a href="<?= url('modules/ordenes.php') ?>" class="menu-link <?= in_array($currentScript, ['ordenes.php', 'orden_nueva.php', 'orden_detalle.php']) ? 'active' : '' ?>">
                <i class="fa-solid fa-wrench"></i>
                <span class="flex-grow-1">Órdenes de Trabajo</span>
                <?php if ($activeOrdersCount > 0): ?>
                    <span class="badge rounded-pill bg-danger fs-xs"><?= $activeOrdersCount ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="menu-item">
            <a href="<?= url('modules/vehiculos.php') ?>" class="menu-link <?= in_array($currentScript, ['vehiculos.php', 'vehiculo_historial.php']) ? 'active' : '' ?>">
                <i class="fa-solid fa-motorcycle"></i>
                <span>Motos</span>
            </a>
        </li>

        <li class="menu-item">
            <a href="<?= url('modules/clientes.php') ?>" class="menu-link <?= in_array($currentScript, ['clientes.php', 'cliente_detalle.php']) ? 'active' : '' ?>">
                <i class="fa-solid fa-users"></i>
                <span>Clientes</span>
            </a>
        </li>

        <li class="menu-header">ADMINISTRACIÓN</li>

        <li class="menu-item">
            <a href="<?= url('modules/inventario.php') ?>" class="menu-link <?= ($currentScript === 'inventario.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-boxes-stacked"></i>
                <span class="flex-grow-1">Inventario</span>
                <?php if ($lowStockCount > 0): ?>
                    <span class="badge bg-warning text-dark rounded-pill fs-xs" title="Repuestos por agotarse">
                        <i class="fa-solid fa-triangle-exclamation"></i> <?= $lowStockCount ?>
                    </span>
                <?php endif; ?>
            </a>
        </li>

        <li class="menu-item">
            <a href="<?= url('modules/ingresos.php') ?>" class="menu-link <?= ($currentScript === 'ingresos.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-cash-register"></i>
                <span>Ingresos y Caja</span>
            </a>
        </li>
    </ul>

    <!-- Pie del menú lateral -->
    <div class="sidebar-footer">
        <i class="fa-solid fa-location-dot text-danger me-1"></i> Santiago de María
    </div>
</aside>
