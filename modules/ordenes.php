<?php
$pageTitle = "Órdenes de Trabajo";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();
$filtroEstado = $_GET['estado'] ?? 'todas';

$sql = "
    SELECT o.*, v.marca, v.modelo, v.placa, v.color, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono
    FROM ordenes_trabajo o
    JOIN vehiculos v ON o.vehiculo_id = v.id
    JOIN clientes c ON o.cliente_id = c.id
";

$params = [];
if ($filtroEstado !== 'todas') {
    $sql .= " WHERE o.estado = ? ";
    $params[] = $filtroEstado;
}

$sql .= " ORDER BY o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ordenes = $stmt->fetchAll();

$contadores = [];
$stmtContadores = $pdo->query("SELECT estado, COUNT(*) as total FROM ordenes_trabajo GROUP BY estado");
while ($row = $stmtContadores->fetch()) {
    $contadores[$row['estado']] = (int)$row['total'];
}
$totalGeneral = array_sum($contadores);
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1 text-dark-theme">Órdenes de Trabajo</h3>
    </div>
    <div class="d-flex gap-2 page-header-actions">
        <a href="<?= url('modules/orden_nueva.php') ?>" class="btn btn-primary-custom">
            <i class="fa-solid fa-plus me-1"></i> Nueva Orden
        </a>
    </div>
</div>

<div class="card card-custom border-0 p-2 mb-4 shadow-sm">
    <div class="d-flex flex-wrap gap-1 order-filter-tabs">
        <a href="<?= url('modules/ordenes.php') ?>" class="btn btn-sm <?= $filtroEstado === 'todas' ? 'btn-dark' : 'btn-light' ?>">
            Todas <span class="badge bg-secondary ms-1"><?= $totalGeneral ?></span>
        </a>
        <a href="<?= url('modules/ordenes.php?estado=pendiente') ?>" class="btn btn-sm <?= $filtroEstado === 'pendiente' ? 'btn-warning text-dark fw-bold' : 'btn-light' ?>">
            Pendientes <span class="badge bg-secondary ms-1"><?= $contadores['pendiente'] ?? 0 ?></span>
        </a>
        <a href="<?= url('modules/ordenes.php?estado=en_diagnostico') ?>" class="btn btn-sm <?= $filtroEstado === 'en_diagnostico' ? 'btn-info text-white' : 'btn-light' ?>">
            En Diagnóstico <span class="badge bg-secondary ms-1"><?= $contadores['en_diagnostico'] ?? 0 ?></span>
        </a>
        <a href="<?= url('modules/ordenes.php?estado=en_reparacion') ?>" class="btn btn-sm <?= $filtroEstado === 'en_reparacion' ? 'btn-danger text-white' : 'btn-light' ?>">
            En Reparación <span class="badge bg-secondary ms-1"><?= $contadores['en_reparacion'] ?? 0 ?></span>
        </a>
        <a href="<?= url('modules/ordenes.php?estado=esperando_repuesto') ?>" class="btn btn-sm <?= $filtroEstado === 'esperando_repuesto' ? 'btn-secondary text-white' : 'btn-light' ?>">
            Esperando Repuesto <span class="badge bg-secondary ms-1"><?= $contadores['esperando_repuesto'] ?? 0 ?></span>
        </a>
        <a href="<?= url('modules/ordenes.php?estado=listo') ?>" class="btn btn-sm <?= $filtroEstado === 'listo' ? 'btn-success text-white' : 'btn-light' ?>">
            Listas <span class="badge bg-secondary ms-1"><?= $contadores['listo'] ?? 0 ?></span>
        </a>
        <a href="<?= url('modules/ordenes.php?estado=entregado') ?>" class="btn btn-sm <?= $filtroEstado === 'entregado' ? 'btn-dark text-white' : 'btn-light' ?>">
            Entregadas <span class="badge bg-secondary ms-1"><?= $contadores['entregado'] ?? 0 ?></span>
        </a>
    </div>
</div>

<div class="card card-custom border-0 p-3 mb-4 shadow-sm">
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-secondary">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" id="buscarOrdenInput" class="form-control border-start-0" placeholder="Buscar por código, cliente o placa...">
            </div>
        </div>
        <div class="col-12 col-md-6 text-md-end text-muted small">
            Mostrando <strong><?= count($ordenes) ?></strong> órdenes.
        </div>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaOrdenes">
                <thead class="table-light small text-secondary">
                    <tr>
                        <th>CÓDIGO</th>
                        <th>MOTO</th>
                        <th>CLIENTE</th>
                        <th>INGRESO</th>
                        <th>ESTADO</th>
                        <th>TOTAL</th>
                        <th class="text-end">ACCIÓN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ordenes)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No hay órdenes con este filtro.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ordenes as $o): ?>
                            <tr>
                                <td>
                                    <a href="<?= url('modules/orden_detalle.php?id=' . $o['id']) ?>" class="badge bg-dark font-monospace text-decoration-none px-2 py-1 fs-6">
                                        <?= e($o['codigo_orden']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($o['marca']) ?> <?= e($o['modelo']) ?></div>
                                    <div class="small text-muted">
                                        <span class="badge bg-light text-dark border">Placa: <?= e($o['placa']) ?></span>
                                        <span class="ms-1"><?= number_format($o['kilometraje_ingreso']) ?> km</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($o['cliente_nombre']) ?></div>
                                    <small class="text-secondary"><i class="fa-solid fa-phone me-1"></i><?= e($o['cliente_telefono']) ?></small>
                                </td>
                                <td>
                                    <div class="small"><?= formatDate($o['fecha_ingreso']) ?></div>
                                </td>
                                <td>
                                    <?= renderStatusBadge($o['estado']) ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-danger fs-6"><?= formatMoney($o['total_general'] > 0 ? $o['total_general'] : $o['costo_mano_obra_estimado']) ?></div>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('modules/orden_ticket.php?id=' . $o['id']) ?>" target="_blank" class="btn btn-outline-secondary" title="Ticket">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                        <a href="<?= url('modules/orden_detalle.php?id=' . $o['id']) ?>" class="btn btn-outline-danger">
                                            <i class="fa-solid fa-gear me-1"></i> Gestionar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    setupTableSearch('buscarOrdenInput', 'tablaOrdenes');
});
</script>
