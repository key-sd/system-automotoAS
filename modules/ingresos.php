<?php
$pageTitle = "Ingresos y Caja";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();

// Ingreso manual
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'manual_income') {
    $descripcion = trim($_POST['descripcion'] ?? '');
    $monto = (float)($_POST['monto'] ?? 0);
    $metodo = $_POST['metodo_pago'] ?? 'efectivo';
    $fecha = !empty($_POST['fecha']) ? $_POST['fecha'] : date('Y-m-d H:i:s');

    if (empty($descripcion) || $monto <= 0) {
        setFlash('error', 'La descripción y el monto son requeridos.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO ingresos_caja (tipo, descripcion, monto, metodo_pago, fecha) VALUES ('venta_repuesto', ?, ?, ?, ?)");
        $stmt->execute([$descripcion, $monto, $metodo, $fecha]);
        setFlash('success', 'Ingreso registrado en caja.');
        header("Location: " . url('modules/ingresos.php'));
        exit;
    }
}

// Filtro de fechas
$fechaDesde = $_GET['desde'] ?? date('Y-m-01');
$fechaHasta = $_GET['hasta'] ?? date('Y-m-d');

// Métricas
$stmtHoy = $pdo->query("SELECT COALESCE(SUM(monto), 0) FROM ingresos_caja WHERE DATE(fecha) = CURDATE()");
$ingresosHoy = (float)$stmtHoy->fetchColumn();

$stmtSemana = $pdo->query("SELECT COALESCE(SUM(monto), 0) FROM ingresos_caja WHERE YEARWEEK(fecha, 1) = YEARWEEK(CURDATE(), 1)");
$ingresosSemana = (float)$stmtSemana->fetchColumn();

$stmtMes = $pdo->query("SELECT COALESCE(SUM(monto), 0) FROM ingresos_caja WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())");
$ingresosMes = (float)$stmtMes->fetchColumn();

$stmtMetodos = $pdo->prepare("
    SELECT metodo_pago, COALESCE(SUM(monto), 0) AS total_metodo, COUNT(*) AS cantidad 
    FROM ingresos_caja 
    WHERE DATE(fecha) BETWEEN ? AND ?
    GROUP BY metodo_pago
");
$stmtMetodos->execute([$fechaDesde, $fechaHasta]);
$metodosData = $stmtMetodos->fetchAll();

$stmtListado = $pdo->prepare("
    SELECT i.*, o.codigo_orden 
    FROM ingresos_caja i
    LEFT JOIN ordenes_trabajo o ON i.orden_id = o.id
    WHERE DATE(i.fecha) BETWEEN ? AND ?
    ORDER BY i.fecha DESC
");
$stmtListado->execute([$fechaDesde, $fechaHasta]);
$ingresos = $stmtListado->fetchAll();

$totalRango = array_sum(array_column($ingresos, 'monto'));
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1 text-dark-theme">Ingresos y Caja</h3>
    </div>
    <div class="d-flex gap-2 page-header-actions">
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalIngresoManual">
            <i class="fa-solid fa-plus me-1"></i> Registrar Ingreso Manual
        </button>
    </div>
</div>

<!-- Métricas de Ingresos -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card card-custom card-stat stat-primary h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Ingresos de Hoy</span>
                    <h2 class="fw-bold my-1 text-dark"><?= formatMoney($ingresosHoy) ?></h2>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fa-solid fa-coins"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card card-custom card-stat stat-wine h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Esta Semana</span>
                    <h2 class="fw-bold my-1 text-dark"><?= formatMoney($ingresosSemana) ?></h2>
                </div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fa-solid fa-calendar-week"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card card-custom card-stat stat-danger h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Ingresos del Mes</span>
                    <h2 class="fw-bold my-1 text-danger"><?= formatMoney($ingresosMes) ?></h2>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fa-solid fa-cash-register"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Filtro -->
    <div class="col-12 col-lg-7">
        <div class="card card-custom border-0 shadow-sm p-4 h-100">
            <h6 class="fw-bold text-dark mb-3">
                <i class="fa-solid fa-filter text-danger me-1"></i> Filtrar por Fecha
            </h6>
            <form method="GET" action="<?= url('modules/ingresos.php') ?>" class="row g-2 align-items-end">
                <div class="col-12 col-sm-5">
                    <label class="form-label small text-secondary">Desde:</label>
                    <input type="date" name="desde" class="form-control" value="<?= e($fechaDesde) ?>" required>
                </div>
                <div class="col-12 col-sm-5">
                    <label class="form-label small text-secondary">Hasta:</label>
                    <input type="date" name="hasta" class="form-control" value="<?= e($fechaHasta) ?>" required>
                </div>
                <div class="col-12 col-sm-2">
                    <button type="submit" class="btn btn-dark-custom w-100">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </div>
            </form>
            <div class="mt-3 text-secondary small">
                Total en este rango: <strong class="text-danger fs-5"><?= formatMoney($totalRango) ?></strong>
            </div>
        </div>
    </div>

    <!-- Formas de Pago -->
    <div class="col-12 col-lg-5">
        <div class="card card-custom border-0 shadow-sm p-4 h-100">
            <h6 class="fw-bold text-dark mb-3">
                <i class="fa-solid fa-credit-card text-danger me-1"></i> Formas de Pago
            </h6>
            <?php if (empty($metodosData)): ?>
                <p class="text-muted small text-center my-3">Sin movimientos en este periodo.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($metodosData as $md): ?>
                        <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-semibold text-dark text-capitalize">
                                    <i class="fa-solid fa-circle-dot text-danger me-1 icon-dot-tiny"></i>
                                    <?= e($md['metodo_pago']) ?>
                                </span>
                                <small class="text-muted d-block"><?= $md['cantidad'] ?> cobros</small>
                            </div>
                            <span class="fw-bold text-dark"><?= formatMoney($md['total_metodo']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tabla -->
<div class="card card-custom border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-list-check text-danger"></i>
            <h5 class="fw-bold mb-0">Cobros Realizados</h5>
        </div>
        <span class="badge bg-dark rounded-pill px-3 py-2"><?= count($ingresos) ?> Registros</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-secondary">
                    <tr>
                        <th>FECHA</th>
                        <th>CONCEPTO</th>
                        <th>TIPO</th>
                        <th>FORMA DE PAGO</th>
                        <th class="text-end">MONTO</th>
                        <th class="text-end">TICKET</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ingresos)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No hay cobros en este periodo.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ingresos as $ing): ?>
                            <tr>
                                <td>
                                    <div class="small fw-semibold"><?= formatDate($ing['fecha'], false) ?></div>
                                    <small class="text-muted"><?= date('g:i A', strtotime($ing['fecha'])) ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($ing['descripcion']) ?></div>
                                    <?php if ($ing['codigo_orden']): ?>
                                        <a href="<?= url('modules/orden_detalle.php?id=' . $ing['orden_id']) ?>" class="badge bg-dark font-monospace text-decoration-none">
                                            <?= e($ing['codigo_orden']) ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-secondary border">
                                        <?= $ing['tipo'] === 'orden_servicio' ? 'Servicio Taller' : 'Venta Mostrador' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-dark bg-opacity-10 text-dark border">
                                        <?= ucfirst(e($ing['metodo_pago'])) ?>
                                    </span>
                                </td>
                                <td class="text-end fw-bold fs-6 text-success">
                                    +<?= formatMoney($ing['monto']) ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($ing['orden_id']): ?>
                                        <a href="<?= url('modules/orden_ticket.php?id=' . $ing['orden_id']) ?>" target="_blank" class="btn btn-sm btn-outline-dark" title="Ticket">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Ingreso Manual -->
<div class="modal fade" id="modalIngresoManual" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-cash-register text-danger me-2"></i> Registrar Ingreso Manual
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('modules/ingresos.php') ?>">
                <input type="hidden" name="action" value="manual_income">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Concepto <span class="text-danger">*</span></label>
                        <input type="text" name="descripcion" class="form-control" required placeholder="Ej. Venta mostrador de 1L Aceite Motul 7100">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Monto ($) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white fw-bold text-danger">$</span>
                                <input type="number" step="0.01" name="monto" class="form-control fw-bold" required placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Forma de Pago</label>
                            <select name="metodo_pago" class="form-select">
                                <option value="efectivo">Efectivo</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="tarjeta">Tarjeta</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Fecha</label>
                        <input type="datetime-local" name="fecha" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary-custom btn-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
