<?php
// Panel principal
$pageTitle = "Inicio";
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';

$pdo = getDBConnection();

// Motos activas en el taller
$stmtActivas = $pdo->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado NOT IN ('entregado', 'cancelado')");
$motosEnTaller = (int)$stmtActivas->fetchColumn();

// Citas programadas para hoy
$stmtCitasHoy = $pdo->query("SELECT COUNT(*) FROM citas_agenda WHERE DATE(fecha_hora) = CURDATE() AND estado = 'agendada'");
$citasHoy = (int)$stmtCitasHoy->fetchColumn();

// Órdenes listas para entrega
$stmtListas = $pdo->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado = 'listo'");
$ordenesListas = (int)$stmtListas->fetchColumn();

// Total cobrado en el mes
$stmtIngresosMes = $pdo->query("SELECT COALESCE(SUM(monto), 0) FROM ingresos_caja WHERE MONTH(fecha) = MONTH(CURRENT_DATE()) AND YEAR(fecha) = YEAR(CURRENT_DATE())");
$ingresosMes = (float)$stmtIngresosMes->fetchColumn();

// Lista de motos en reparación
$stmtMotosTaller = $pdo->query("
    SELECT o.*, v.marca, v.modelo, v.placa, v.color, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono
    FROM ordenes_trabajo o
    JOIN vehiculos v ON o.vehiculo_id = v.id
    JOIN clientes c ON o.cliente_id = c.id
    WHERE o.estado NOT IN ('entregado', 'cancelado')
    ORDER BY o.fecha_ingreso DESC
    LIMIT 10
");
$motosEnTallerList = $stmtMotosTaller->fetchAll();

// Próximas citas
$stmtProximasCitas = $pdo->query("
    SELECT * FROM citas_agenda 
    WHERE fecha_hora >= NOW() AND estado = 'agendada'
    ORDER BY fecha_hora ASC 
    LIMIT 5
");
$proximasCitas = $stmtProximasCitas->fetchAll();

// Repuestos por agotarse
$stmtProductosCriticos = $pdo->query("
    SELECT * FROM productos 
    WHERE stock_actual <= stock_minimo AND estado = 'activo'
    ORDER BY stock_actual ASC 
    LIMIT 5
");
$productosCriticos = $stmtProductosCriticos->fetchAll();
?>

<!-- Encabezado -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1 text-dark">Panel Principal</h3>
    </div>
    <div class="d-flex gap-2 page-header-actions">
        <a href="<?= url('modules/orden_nueva.php') ?>" class="btn btn-primary-custom">
            <i class="fa-solid fa-plus me-1"></i> Ingresar Moto
        </a>
    </div>
</div>

<!-- Tarjetas de métricas del día -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-custom card-stat stat-primary h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Motos en Taller</span>
                    <h2 class="fw-bold my-1 text-dark"><?= $motosEnTaller ?></h2>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fa-solid fa-motorcycle"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-custom card-stat stat-wine h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Citas para Hoy</span>
                    <h2 class="fw-bold my-1 text-dark"><?= $citasHoy ?></h2>
                </div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fa-solid fa-calendar-day"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-custom card-stat stat-dark h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Listas p/ Entrega</span>
                    <h2 class="fw-bold my-1 text-dark"><?= $ordenesListas ?></h2>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-flag-checkered"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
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

<!-- Motos en taller y alertas -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card card-custom h-100 border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-screwdriver-wrench text-danger"></i>
                    <h5 class="fw-bold mb-0">Motos en Reparación</h5>
                </div>
                <a href="<?= url('modules/ordenes.php') ?>" class="btn btn-sm btn-outline-secondary">Ver todas (<?= $motosEnTaller ?>)</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($motosEnTallerList)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-motorcycle fs-1 text-secondary opacity-50 mb-3"></i>
                        <p class="mb-2">No hay motos en el taller en este momento.</p>
                        <a href="<?= url('modules/orden_nueva.php') ?>" class="btn btn-sm btn-primary-custom">
                            <i class="fa-solid fa-plus me-1"></i> Ingresar moto
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-secondary">
                                <tr>
                                    <th>CÓDIGO / MOTO</th>
                                    <th>CLIENTE</th>
                                    <th>INGRESO</th>
                                    <th>ESTADO</th>
                                    <th>ESTIMADO</th>
                                    <th class="text-end">ACCIÓN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($motosEnTallerList as $orden): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-dark font-monospace"><?= e($orden['codigo_orden']) ?></span>
                                            <div class="fw-bold mt-1 text-dark"><?= e($orden['marca']) ?> <?= e($orden['modelo']) ?></div>
                                            <small class="text-muted"><i class="fa-solid fa-id-card me-1 text-danger"></i>Placa: <?= e($orden['placa']) ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= e($orden['cliente_nombre']) ?></div>
                                            <small class="text-secondary"><i class="fa-solid fa-phone me-1"></i><?= e($orden['cliente_telefono']) ?></small>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= formatDate($orden['fecha_ingreso'], false) ?></div>
                                            <small class="text-muted"><?= date('g:i A', strtotime($orden['fecha_ingreso'])) ?></small>
                                        </td>
                                        <td>
                                            <?= renderStatusBadge($orden['estado']) ?>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark"><?= formatMoney($orden['costo_mano_obra_estimado']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= url('modules/orden_detalle.php?id=' . $orden['id']) ?>" class="btn btn-sm btn-outline-danger" title="Ver orden">
                                                <i class="fa-solid fa-gear me-1"></i> Gestionar
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Citas y Alertas -->
    <div class="col-12 col-lg-4">
        <!-- Próximas Citas -->
        <div class="card card-custom border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-calendar-day text-danger"></i>
                    <h6 class="fw-bold mb-0">Próximas Citas</h6>
                </div>
                <a href="<?= url('modules/agenda.php') ?>" class="btn btn-sm btn-link text-danger p-0 text-decoration-none">Ver Agenda</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($proximasCitas)): ?>
                    <p class="text-muted small text-center my-3">No hay citas pendientes.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($proximasCitas as $cita): ?>
                            <div class="list-group-item px-0 py-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-bold text-dark small"><?= e($cita['nombre_cliente']) ?></div>
                                        <div class="text-secondary small">
                                            <i class="fa-solid fa-motorcycle text-danger me-1"></i> <?= e($cita['moto_descripcion'] ?: 'Moto') ?>
                                            <?php if ($cita['placa']): ?>
                                                <span class="badge bg-light text-dark border ms-1"><?= e($cita['placa']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted fs-xs">
                                            <?= e($cita['motivo_servicio']) ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                            <?= date('d/M g:i A', strtotime($cita['fecha_hora'])) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Alerta de Repuestos -->
        <div class="card card-custom border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-warning"></i>
                    <h6 class="fw-bold mb-0">Repuestos por Agotarse</h6>
                </div>
                <a href="<?= url('modules/inventario.php') ?>" class="btn btn-sm btn-link text-danger p-0 text-decoration-none">Inventario</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($productosCriticos)): ?>
                    <p class="text-success small text-center my-3">
                        <i class="fa-solid fa-circle-check me-1"></i> Stock suficiente en todos los repuestos.
                    </p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($productosCriticos as $prod): ?>
                            <div class="list-group-item px-0 py-2 border-bottom d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold text-dark small"><?= e($prod['nombre']) ?></div>
                                    <small class="text-muted">SKU: <?= e($prod['codigo_sku']) ?></small>
                                </div>
                                <span class="badge bg-danger text-white">
                                    Quedan <?= $prod['stock_actual'] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
