<?php
// Historial de reparaciones de la moto
$pageTitle = "Historial de Moto";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();
$vehiculoId = (int)($_GET['id'] ?? 0);

if ($vehiculoId <= 0) {
    header("Location: " . url('modules/vehiculos.php'));
    exit;
}

$stmt = $pdo->prepare("
    SELECT v.*, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono, c.email AS cliente_email, c.direccion AS cliente_direccion
    FROM vehiculos v
    JOIN clientes c ON v.cliente_id = c.id
    WHERE v.id = ?
");
$stmt->execute([$vehiculoId]);
$moto = $stmt->fetch();

if (!$moto) {
    echo "<div class='alert alert-danger'>Moto no encontrada.</div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$stmtOrdenes = $pdo->prepare("
    SELECT * FROM ordenes_trabajo 
    WHERE vehiculo_id = ? 
    ORDER BY fecha_ingreso DESC
");
$stmtOrdenes->execute([$vehiculoId]);
$ordenes = $stmtOrdenes->fetchAll();

$totalServicios = count($ordenes);
$totalInvertido = 0;
$ultimoKilometraje = 0;

foreach ($ordenes as $o) {
    $totalInvertido += (float)$o['total_general'];
    if ((int)$o['kilometraje_ingreso'] > $ultimoKilometraje) {
        $ultimoKilometraje = (int)$o['kilometraje_ingreso'];
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3">
        <a href="<?= url('modules/vehiculos.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h3 class="fw-bold mb-0 text-dark"><?= e($moto['marca']) ?> <?= e($moto['modelo']) ?></h3>
                <span class="badge bg-dark font-monospace fs-6 px-3 py-1"><?= e($moto['placa']) ?></span>
            </div>
            <span class="text-secondary small">Historial de Trabajos y Reparaciones</span>
        </div>
    </div>
    <div class="d-flex gap-2 page-header-actions">
        <a href="<?= url('modules/orden_nueva.php?vehiculo_id=' . $moto['id']) ?>" class="btn btn-primary-custom shadow-sm">
            <i class="fa-solid fa-wrench me-2"></i> Crear Nueva Orden para esta Moto
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Datos de la Moto -->
    <div class="col-12 col-md-4">
        <div class="card card-custom border-0 shadow-sm h-100">
            <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold small text-uppercase">
                    <i class="fa-solid fa-motorcycle text-danger me-1"></i> Datos de la Moto
                </span>
                <span class="badge bg-danger"><?= e($moto['anio'] ?: 'Año N/A') ?></span>
            </div>
            <div class="card-body p-3">
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-secondary">Marca / Modelo:</span>
                        <span class="fw-bold text-dark"><?= e($moto['marca']) ?> <?= e($moto['modelo']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-secondary">Placa:</span>
                        <span class="fw-bold font-monospace text-danger"><?= e($moto['placa']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-secondary">Color:</span>
                        <span class="text-dark"><?= e($moto['color'] ?: 'N/A') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-secondary">Cilindraje:</span>
                        <span class="text-dark"><?= e($moto['cilindraje'] ?: 'N/A') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-secondary">Chasis (VIN):</span>
                        <span class="font-monospace text-dark"><?= e($moto['vin_chasis'] ?: 'N/A') ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2">
                        <span class="text-secondary">Nro. Motor:</span>
                        <span class="font-monospace text-dark"><?= e($moto['numero_motor'] ?: 'N/A') ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Dueño -->
    <div class="col-12 col-md-4">
        <div class="card card-custom border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold small text-uppercase text-secondary">
                    <i class="fa-solid fa-user text-danger me-1"></i> Dueño
                </span>
                <a href="<?= url('modules/cliente_detalle.php?id=' . $moto['cliente_id']) ?>" class="btn btn-sm btn-link text-danger p-0 text-decoration-none">Ver Ficha</a>
            </div>
            <div class="card-body p-3">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="avatar-circle avatar-md">
                        <?= strtoupper(substr($moto['cliente_nombre'], 0, 1)) ?>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0"><?= e($moto['cliente_nombre']) ?></h6>
                        <span class="text-muted small">Cliente</span>
                    </div>
                </div>

                <div class="small">
                    <div class="mb-2">
                        <span class="text-secondary d-block">Teléfono / WhatsApp:</span>
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $moto['cliente_telefono']) ?>" target="_blank" class="fw-bold text-dark text-decoration-none">
                            <i class="fa-brands fa-whatsapp text-success me-1"></i> <?= e($moto['cliente_telefono']) ?>
                        </a>
                    </div>
                    <div class="mb-2">
                        <span class="text-secondary d-block">Dirección:</span>
                        <span><?= e($moto['cliente_direccion'] ?: 'No indicada') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Resumen -->
    <div class="col-12 col-md-4">
        <div class="card card-custom border-0 shadow-sm h-100 bg-black text-white">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <span class="text-danger small fw-bold text-uppercase">RESUMEN</span>
                    <h5 class="fw-bold mt-1 text-white">Totales de la Moto</h5>
                </div>

                <div class="my-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
                        <span class="text-white-50 small">Visitas al Taller:</span>
                        <span class="fw-bold fs-5 text-white"><?= $totalServicios ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom border-secondary border-opacity-25">
                        <span class="text-white-50 small">Último Km:</span>
                        <span class="fw-bold fs-5 text-white"><?= number_format($ultimoKilometraje) ?> km</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-white-50 small">Total Cobrado:</span>
                        <span class="fw-bold fs-5 text-danger"><?= formatMoney($totalInvertido) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Línea de Tiempo de Trabajos -->
<div class="card card-custom border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-history text-danger"></i>
            <h5 class="fw-bold mb-0">Reparaciones Realizadas Anteriormente</h5>
        </div>
        <span class="badge bg-dark rounded-pill px-3 py-2"><?= $totalServicios ?> Servicios</span>
    </div>
    <div class="card-body p-4">
        <?php if (empty($ordenes)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fa-solid fa-file-invoice fs-1 text-secondary opacity-50 mb-3"></i>
                <h5 class="fw-bold text-dark">No hay reparaciones registradas</h5>
                <p class="mb-3">Esta moto aún no tiene órdenes en el sistema.</p>
                <a href="<?= url('modules/orden_nueva.php?vehiculo_id=' . $moto['id']) ?>" class="btn btn-primary-custom">
                    <i class="fa-solid fa-plus me-1"></i> Abrir Primera Orden
                </a>
            </div>
        <?php else: ?>
            <div class="timeline">
                <?php foreach ($ordenes as $ord): ?>
                    <?php
                    $stmtRep = $pdo->prepare("
                        SELECT r.*, p.nombre AS producto_nombre, p.codigo_sku 
                        FROM orden_repuestos r 
                        JOIN productos p ON r.producto_id = p.id 
                        WHERE r.orden_id = ?
                    ");
                    $stmtRep->execute([$ord['id']]);
                    $repuestosUsados = $stmtRep->fetchAll();
                    ?>
                    <div class="timeline-item">
                        <div class="timeline-point <?= $ord['estado'] === 'entregado' ? 'completed' : '' ?>"></div>
                        
                        <div class="card border border-light-subtle shadow-sm p-4 rounded-3">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3 pb-3 border-bottom">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-dark font-monospace fs-6"><?= e($ord['codigo_orden']) ?></span>
                                        <?= renderStatusBadge($ord['estado']) ?>
                                    </div>
                                    <div class="text-secondary small mt-1">
                                        Ingreso: <strong><?= formatDate($ord['fecha_ingreso'], true) ?></strong>
                                        <?php if ($ord['fecha_terminado']): ?>
                                            | Entregado: <strong><?= formatDate($ord['fecha_terminado'], true) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fs-5 fw-bold text-danger"><?= formatMoney($ord['total_general']) ?></div>
                                    <small class="text-muted">Pago: <?= ucfirst(e($ord['metodo_pago'] ?: 'Pendiente')) ?></small>
                                </div>
                            </div>

                            <div class="row g-2 mb-3 bg-light p-2 rounded small">
                                <div class="col-6 col-md-3">
                                    <span class="text-secondary">Kilometraje:</span>
                                    <span class="fw-bold text-dark d-block"><?= number_format($ord['kilometraje_ingreso']) ?> km</span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <span class="text-secondary">Gasolina:</span>
                                    <span class="fw-bold text-dark d-block"><?= e($ord['nivel_combustible']) ?></span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <span class="text-secondary">Mecánico:</span>
                                    <span class="fw-bold text-dark d-block"><?= e($ord['mecanico_responsable'] ?: 'Taller') ?></span>
                                </div>
                                <div class="col-6 col-md-3">
                                    <span class="text-secondary">Mano de Obra:</span>
                                    <span class="fw-bold text-dark d-block"><?= formatMoney($ord['costo_mano_obra_final'] > 0 ? $ord['costo_mano_obra_final'] : $ord['costo_mano_obra_estimado']) ?></span>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-12 col-md-6">
                                    <h6 class="fw-bold text-secondary small text-uppercase mb-1">Falla Reportada:</h6>
                                    <p class="mb-0 text-dark small bg-white p-2 border rounded"><?= nl2br(e($ord['falla_reportada'])) ?></p>
                                </div>
                                <div class="col-12 col-md-6">
                                    <h6 class="fw-bold text-secondary small text-uppercase mb-1">Trabajos Realizados:</h6>
                                    <p class="mb-0 text-dark small bg-white p-2 border rounded"><?= nl2br(e($ord['trabajos_realizados'] ?: 'En proceso')) ?></p>
                                </div>
                            </div>

                            <?php if (!empty($repuestosUsados)): ?>
                                <div class="mb-3">
                                    <h6 class="fw-bold text-secondary small text-uppercase mb-2">Repuestos Utilizados (<?= count($repuestosUsados) ?>):</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered mb-0 small">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Repuesto</th>
                                                    <th class="text-center">Cant.</th>
                                                    <th class="text-end">Precio</th>
                                                    <th class="text-end">Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($repuestosUsados as $rep): ?>
                                                    <tr>
                                                        <td><?= e($rep['producto_nombre']) ?></td>
                                                        <td class="text-center fw-bold"><?= $rep['cantidad'] ?></td>
                                                        <td class="text-end"><?= formatMoney($rep['precio_unitario']) ?></td>
                                                        <td class="text-end fw-bold"><?= formatMoney($rep['subtotal']) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                                <a href="<?= url('modules/orden_ticket.php?id=' . $ord['id']) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
                                    <i class="fa-solid fa-print me-1"></i> Ticket
                                </a>
                                <a href="<?= url('modules/orden_detalle.php?id=' . $ord['id']) ?>" class="btn btn-outline-danger btn-sm">
                                    <i class="fa-solid fa-gear me-1"></i> Ver Orden
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
