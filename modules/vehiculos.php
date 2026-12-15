<?php
$pageTitle = "Motos";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();

// Registrar moto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_moto') {
    $clienteId = (int)($_POST['cliente_id'] ?? 0);
    $marca = trim($_POST['marca'] ?? '');
    $modelo = trim($_POST['modelo'] ?? '');
    $anio = !empty($_POST['anio']) ? (int)$_POST['anio'] : null;
    $placa = strtoupper(trim($_POST['placa'] ?? ''));
    $color = trim($_POST['color'] ?? '');
    $cilindraje = trim($_POST['cilindraje'] ?? '');
    $vin = trim($_POST['vin_chasis'] ?? '');
    $motor = trim($_POST['numero_motor'] ?? '');

    if ($clienteId <= 0 || empty($marca) || empty($modelo) || empty($placa)) {
        setFlash('error', 'Cliente, marca, modelo y placa son obligatorios.');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO vehiculos (cliente_id, marca, modelo, anio, placa, color, cilindraje, vin_chasis, numero_motor) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$clienteId, $marca, $modelo, $anio, $placa, $color, $cilindraje, $vin, $motor]);
            setFlash('success', "Moto con placa '$placa' registrada.");
            header("Location: " . url('modules/vehiculos.php'));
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

// Consultar motos
$stmt = $pdo->query("
    SELECT v.*, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono,
           COUNT(o.id) AS total_visitas,
           MAX(o.fecha_ingreso) AS ultima_visita
    FROM vehiculos v
    JOIN clientes c ON v.cliente_id = c.id
    LEFT JOIN ordenes_trabajo o ON v.id = o.vehiculo_id
    GROUP BY v.id
    ORDER BY v.id DESC
");
$vehiculos = $stmt->fetchAll();

$clientes = $pdo->query("SELECT id, nombre, telefono FROM clientes ORDER BY nombre ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1 text-dark-theme">Motos Registradas</h3>
    </div>
    <div class="d-flex gap-2 page-header-actions">
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalNuevaMotocicleta">
            <i class="fa-solid fa-plus me-1"></i> Registrar Moto
        </button>
    </div>
</div>

<div class="card card-custom border-0 p-3 mb-4 shadow-sm">
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-secondary">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" id="buscarMotoInput" class="form-control border-start-0" placeholder="Buscar por placa, marca, modelo o cliente...">
            </div>
        </div>
        <div class="col-12 col-md-6 text-md-end text-muted small">
            Motos registradas: <strong class="text-dark"><?= count($vehiculos) ?></strong>
        </div>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaMotos">
                <thead class="table-light small text-secondary">
                    <tr>
                        <th>PLACA</th>
                        <th>MARCA Y MODELO</th>
                        <th>AÑO / CILINDRAJE</th>
                        <th>DUEÑO</th>
                        <th class="text-center">SERVICIOS</th>
                        <th class="text-end">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vehiculos)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No hay motos registradas todavía.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($vehiculos as $v): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-dark font-monospace px-3 py-2 fs-6">
                                        <?= e($v['placa']) ?>
                                    </span>
                                    <div class="text-muted small mt-1">Color: <?= e($v['color'] ?: 'N/A') ?></div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark fs-6"><?= e($v['marca']) ?> <?= e($v['modelo']) ?></div>
                                    <?php if ($v['vin_chasis']): ?>
                                        <small class="text-muted">Chasis: <?= e($v['vin_chasis']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><?= e($v['anio'] ?: 'Año N/A') ?></div>
                                    <small class="text-secondary"><?= e($v['cilindraje'] ?: '') ?></small>
                                </td>
                                <td>
                                    <a href="<?= url('modules/cliente_detalle.php?id=' . $v['cliente_id']) ?>" class="fw-semibold text-dark text-decoration-none">
                                        <i class="fa-solid fa-user me-1 text-danger"></i> <?= e($v['cliente_nombre']) ?>
                                    </a>
                                    <div class="text-muted small">
                                        <i class="fa-solid fa-phone me-1"></i> <?= e($v['cliente_telefono']) ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                        <i class="fa-solid fa-wrench me-1"></i> <?= $v['total_visitas'] ?> <?= $v['total_visitas'] == 1 ? 'servicio' : 'servicios' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('modules/vehiculo_historial.php?id=' . $v['id']) ?>" class="btn btn-outline-dark" title="Ver Historial">
                                            <i class="fa-solid fa-book-medical text-danger me-1"></i> Historial
                                        </a>
                                        <a href="<?= url('modules/orden_nueva.php?vehiculo_id=' . $v['id']) ?>" class="btn btn-primary-custom" title="Nueva Orden">
                                            <i class="fa-solid fa-plus me-1"></i> Nueva Orden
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

<!-- Modal: Registrar Moto -->
<div class="modal fade" id="modalNuevaMotocicleta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-motorcycle text-danger me-2"></i> Registrar Moto
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('modules/vehiculos.php') ?>">
                <input type="hidden" name="action" value="create_moto">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Dueño / Cliente <span class="text-danger">*</span></label>
                        <select name="cliente_id" class="form-select" required>
                            <option value="">-- Seleccionar Cliente --</option>
                            <?php foreach ($clientes as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?> (<?= e($c['telefono']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Marca <span class="text-danger">*</span></label>
                            <input type="text" name="marca" class="form-control" required placeholder="Ej. Yamaha, Bajaj">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Modelo <span class="text-danger">*</span></label>
                            <input type="text" name="modelo" class="form-control" required placeholder="Ej. MT-03, Pulsar">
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    setupTableSearch('buscarMotoInput', 'tablaMotos');
});
</script>
