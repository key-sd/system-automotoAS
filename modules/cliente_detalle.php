<?php
// Ficha de cliente y motos vinculadas
$pageTitle = "Ficha de Cliente";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();
$clienteId = (int)($_GET['id'] ?? 0);

if ($clienteId <= 0) {
    header("Location: " . url('modules/clientes.php'));
    exit;
}

// Agregar moto a este cliente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_vehiculo') {
    $marca = trim($_POST['marca'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $anio = !empty($_POST['anio']) ? (int)$_POST['anio'] : null;
    $placa = strtoupper(trim($_POST['placa'] ?? ''));
    $color = trim($_POST['color'] ?? '');
    $cilindraje = trim($_POST['cilindraje'] ?? '');
    $vin = trim($_POST['vin_chasis'] ?? '');
    $motor = trim($_POST['numero_motor'] ?? '');

    if (empty($marca) || empty($modelo) || empty($placa)) {
        setFlash('error', 'Marca, modelo y placa son obligatorios.');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO vehiculos (cliente_id, marca, modelo, anio, placa, color, cilindraje, vin_chasis, numero_motor) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$clienteId, $marca, $modelo, $anio, $placa, $color, $cilindraje, $vin, $motor]);
            setFlash('success', 'Moto vinculada con éxito.');
            header("Location: " . url("modules/cliente_detalle.php?id=$clienteId"));
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                setFlash('error', "La placa '$placa' ya está registrada.");
            } else {
                setFlash('error', 'Error al guardar moto: ' . $e->getMessage());
            }
        }
    }
}

$stmtCliente = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
$stmtCliente->execute([$clienteId]);
$cliente = $stmtCliente->fetch();

if (!$cliente) {
    echo "<div class='alert alert-danger'>Cliente no encontrado.</div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$stmtVehiculos = $pdo->prepare("SELECT * FROM vehiculos WHERE cliente_id = ? ORDER BY id DESC");
$stmtVehiculos->execute([$clienteId]);
$vehiculos = $stmtVehiculos->fetchAll();

$stmtOrdenes = $pdo->prepare("
    SELECT o.*, v.marca, v.modelo, v.placa
    FROM ordenes_trabajo o
    JOIN vehiculos v ON o.vehiculo_id = v.id
    WHERE o.cliente_id = ?
    ORDER BY o.fecha_ingreso DESC
");
$stmtOrdenes->execute([$clienteId]);
$ordenes = $stmtOrdenes->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3">
        <a href="<?= url('modules/clientes.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h3 class="fw-bold mb-0 text-dark"><?= e($cliente['nombre']) ?></h3>
            <span class="text-secondary small">Ficha del Cliente</span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 page-header-actions">
        <button class="btn btn-dark-custom btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevaMoto">
            <i class="fa-solid fa-motorcycle text-danger me-1"></i> + Agregar Moto
        </button>
        <a href="<?= url('modules/orden_nueva.php?cliente_id=' . $cliente['id']) ?>" class="btn btn-primary-custom btn-sm">
            <i class="fa-solid fa-plus me-1"></i> Nueva Orden
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Datos del Cliente -->
    <div class="col-12 col-lg-4">
        <div class="card card-custom border-0 shadow-sm mb-4">
            <div class="card-body p-4 text-center">
                <div class="avatar-circle avatar-lg mb-3">
                    <?= strtoupper(substr($cliente['nombre'], 0, 1)) ?>
                </div>
                <h5 class="fw-bold text-dark mb-1"><?= e($cliente['nombre']) ?></h5>
                <p class="text-muted small mb-3">Registrado: <?= formatDate($cliente['created_at']) ?></p>

                <div class="d-grid gap-2 mb-3">
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $cliente['telefono']) ?>" target="_blank" class="btn btn-outline-success btn-sm">
                        <i class="fa-brands fa-whatsapp me-1"></i> Enviar WhatsApp
                    </a>
                </div>

                <div class="text-start border-top pt-3 small">
                    <div class="mb-2">
                        <span class="text-secondary fw-semibold d-block">Teléfono:</span>
                        <span class="text-dark fw-bold"><?= e($cliente['telefono']) ?></span>
                    </div>
                    <div class="mb-2">
                        <span class="text-secondary fw-semibold d-block">Correo:</span>
                        <span class="text-dark"><?= e($cliente['email'] ?: 'No registrado') ?></span>
                    </div>
                    <div class="mb-2">
                        <span class="text-secondary fw-semibold d-block">Documento:</span>
                        <span class="text-dark"><?= e($cliente['documento_tipo']) ?>: <?= e($cliente['documento_numero'] ?: 'N/A') ?></span>
                    </div>
                    <div class="mb-2">
                        <span class="text-secondary fw-semibold d-block">Dirección:</span>
                        <span class="text-dark"><?= e($cliente['direccion'] ?: 'No indicada') ?></span>
                    </div>
                    <?php if ($cliente['notas']): ?>
                        <div class="mt-3 p-2 bg-light rounded border">
                            <span class="text-secondary fw-semibold d-block">Notas:</span>
                            <span class="text-muted"><?= e($cliente['notas']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Motos y Reparaciones -->
    <div class="col-12 col-lg-8">
        <!-- Motos -->
        <div class="card card-custom border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-motorcycle text-danger"></i>
                    <h5 class="fw-bold mb-0">Motos de este Cliente (<?= count($vehiculos) ?>)</h5>
                </div>
                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalNuevaMoto">
                    <i class="fa-solid fa-plus me-1"></i> Agregar Moto
                </button>
            </div>
            <div class="card-body p-3">
                <?php if (empty($vehiculos)): ?>
                    <p class="text-center py-4 text-muted mb-0">Este cliente aún no tiene motos registradas.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($vehiculos as $v): ?>
                            <div class="col-12 col-md-6">
                                <div class="border rounded-3 p-3 bg-light h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0"><?= e($v['marca']) ?> <?= e($v['modelo']) ?></h6>
                                            <span class="badge bg-dark font-monospace mt-1">Placa: <?= e($v['placa']) ?></span>
                                        </div>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                            <?= e($v['anio'] ?: 'Año N/A') ?>
                                        </span>
                                    </div>
                                    <div class="text-secondary small mb-3">
                                        <div>Color: <?= e($v['color'] ?: 'N/A') ?> | Cilindraje: <?= e($v['cilindraje'] ?: 'N/A') ?></div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="<?= url('modules/vehiculo_historial.php?id=' . $v['id']) ?>" class="btn btn-outline-dark btn-sm flex-grow-1">
                                            <i class="fa-solid fa-book-medical text-danger me-1"></i> Historial
                                        </a>
                                        <a href="<?= url('modules/orden_nueva.php?vehiculo_id=' . $v['id']) ?>" class="btn btn-primary-custom btn-sm">
                                            <i class="fa-solid fa-wrench"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Historial de Servicios -->
        <div class="card card-custom border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-danger"></i>
                    <h5 class="fw-bold mb-0">Historial de Trabajos</h5>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($ordenes)): ?>
                    <p class="text-muted text-center py-4 mb-0">No hay órdenes de trabajo para este cliente.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-secondary">
                                <tr>
                                    <th>ORDEN</th>
                                    <th>MOTO</th>
                                    <th>FECHA</th>
                                    <th>ESTADO</th>
                                    <th>TOTAL</th>
                                    <th class="text-end">ACCIÓN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ordenes as $o): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-dark font-monospace"><?= e($o['codigo_orden']) ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= e($o['marca']) ?> <?= e($o['modelo']) ?></div>
                                            <small class="text-muted"><?= e($o['placa']) ?></small>
                                        </td>
                                        <td>
                                            <div class="small"><?= formatDate($o['fecha_ingreso']) ?></div>
                                        </td>
                                        <td>
                                            <?= renderStatusBadge($o['estado']) ?>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark"><?= formatMoney($o['total_general']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= url('modules/orden_detalle.php?id=' . $o['id']) ?>" class="btn btn-sm btn-outline-danger">
                                                Ver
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
</div>

<!-- Modal: Agregar Moto -->
<div class="modal fade" id="modalNuevaMoto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white card-accent-top">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-motorcycle text-danger me-2"></i> Agregar Moto
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('modules/cliente_detalle.php?id=' . $cliente['id']) ?>">
                <input type="hidden" name="action" value="add_vehiculo">
                <div class="modal-body p-4">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Marca <span class="text-danger">*</span></label>
                            <input type="text" name="marca" class="form-control" required placeholder="Ej. Yamaha, Honda">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Modelo <span class="text-danger">*</span></label>
                            <input type="text" name="modelo" class="form-control" required placeholder="Ej. Pulsar NS200">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Placa <span class="text-danger">*</span></label>
                            <input type="text" name="placa" class="form-control text-uppercase" required placeholder="M 123-456">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Año</label>
                            <input type="number" name="anio" class="form-control" placeholder="Ej. 2023" min="1980" max="<?= date('Y') + 1 ?>">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Color</label>
                            <input type="text" name="color" class="form-control" placeholder="Ej. Negro">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Cilindraje</label>
                            <input type="text" name="cilindraje" class="form-control" placeholder="Ej. 200cc">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Nro. Chasis (VIN)</label>
                            <input type="text" name="vin_chasis" class="form-control" placeholder="Opcional">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Nro. Motor</label>
                            <input type="text" name="numero_motor" class="form-control" placeholder="Opcional">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary-custom btn-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar Moto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
