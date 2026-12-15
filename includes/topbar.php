<?php
// Barra superior con fecha y accesos rápidos
$diasSemana = ['Sunday' => 'Domingo', 'Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles', 'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado'];
$meses = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];

$diaEng = date('l');
$mesEng = date('F');
$fechaEspanol = ($diasSemana[$diaEng] ?? $diaEng) . ', ' . date('d') . ' de ' . ($meses[$mesEng] ?? $mesEng) . ' de ' . date('Y');
?>
<div class="app-main">
    <header class="app-topbar">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <!-- Botón para abrir menú en celular o tablet -->
            <button class="btn btn-outline-dark d-lg-none topbar-menu-btn" id="sidebarToggle" type="button" aria-label="Abrir menú">
                <i class="fa-solid fa-bars"></i>
            </button>

            <!-- Marca compacta visible solo en móviles y tablets -->
            <a href="<?= url('index.php') ?>" class="d-flex d-lg-none align-items-center gap-2 text-decoration-none topbar-mobile-brand">
                <img src="<?= asset('img/favicon.svg') ?>?v=2" alt="AutoMoto AS" class="topbar-mobile-logo">
                <span class="fw-bold text-dark">AutoMoto <span class="text-danger">AS</span></span>
            </a>

            <!-- Fecha en pantallas grandes -->
            <div class="text-secondary small d-none d-lg-flex align-items-center gap-1">
                <i class="fa-regular fa-clock text-danger"></i>
                <span><?= $fechaEspanol ?></span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <a href="<?= url('modules/agenda.php') ?>" class="btn btn-outline-dark btn-sm d-inline-flex align-items-center gap-1 topbar-action-btn" title="Agenda">
                <i class="fa-solid fa-calendar-plus text-danger"></i>
                <span class="d-none d-md-inline">Agendar Cita</span>
            </a>
            <a href="<?= url('modules/orden_nueva.php') ?>" class="btn btn-primary-custom btn-sm d-inline-flex align-items-center gap-1 topbar-action-btn">
                <i class="fa-solid fa-plus"></i>
                <span class="d-none d-sm-inline">Nueva</span> Orden
            </a>
        </div>
    </header>

    <div class="content-body">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show shadow-sm" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check text-success' : 'fa-circle-exclamation text-danger' ?> fs-5"></i>
                    <div><?= e($flash['message']) ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>
