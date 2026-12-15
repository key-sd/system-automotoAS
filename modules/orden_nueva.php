<?php
$pageTitle = "Ingresar Moto al Taller";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();

$preselectedVehiculoId = (int)($_GET['vehiculo_id'] ?? 0);
$preselectedClienteId = (int)($_GET['cliente_id'] ?? 0);

// Crear orden
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehiculoId = (int)($_POST['vehiculo_id'] ?? 0);
    $fechaIngreso = trim($_POST['fecha_ingreso'] ?? date('Y-m-d H:i:s'));
    $fechaEntrega = !empty($_POST['fecha_estimada_entrega']) ? trim($_POST['fecha_estimada_entrega']) : null;
    $km = (int)($_POST['kilometraje_ingreso'] ?? 0);
    $combustible = trim($_POST['nivel_combustible'] ?? '1/2');
    $falla = trim($_POST['falla_reportada'] ?? '');
    $diagnostico = trim($_POST['diagnostico'] ?? '');
    $trabajos = trim($_POST['trabajos_solicitados'] ?? '');
    $observaciones = trim($_POST['observaciones_ingreso'] ?? '');
    $costoManoObraEst = (float)($_POST['costo_mano_obra_estimado'] ?? 0.00);
    $mecanico = trim($_POST['mecanico_responsable'] ?? '');

    if ($vehiculoId <= 0 || empty($falla)) {
        setFlash('error', 'Selecciona una moto e indica la falla o trabajo a realizar.');
    } else {
        try {
            $stmtV = $pdo->prepare("SELECT cliente_id FROM vehiculos WHERE id = ?");
            $stmtV->execute([$vehiculoId]);
            $clienteId = (int)$stmtV->fetchColumn();

            if ($clienteId <= 0) {
                throw new Exception("El vehículo seleccionado no tiene cliente asignado.");
            }

            $codigoOrden = generateOrderCode($pdo);

            $stmt = $pdo->prepare("
                INSERT INTO ordenes_trabajo 
                (codigo_orden, vehiculo_id, cliente_id, fecha_ingreso, fecha_estimada_entrega, kilometraje_ingreso, nivel_combustible, falla_reportada, diagnostico, trabajos_realizados, observaciones_ingreso, costo_mano_obra_estimado, total_general, estado, metodo_pago, mecanico_responsable)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', 'pendiente', ?)
            ");

            $stmt->execute([
                $codigoOrden,
                $vehiculoId,
                $clienteId,
                $fechaIngreso,
                $fechaEntrega,
                $km,
                $combustible,
                $falla,
                $diagnostico,
                $trabajos,
                $observaciones,
                $costoManoObraEst,
                $costoManoObraEst,
                $mecanico
            ]);

            $nuevaOrdenId = $pdo->lastInsertId();
            setFlash('success', "Orden $codigoOrden creada. Ya puedes agregar repuestos y gestionar el trabajo.");
            header("Location: " . url("modules/orden_detalle.php?id=$nuevaOrdenId"));
            exit;
        } catch (Exception $e) {
            setFlash('error', 'Error al crear la orden: ' . $e->getMessage());
        }
    }
}

$stmtMotos = $pdo->query("
    SELECT v.*, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono 
    FROM vehiculos v 
    JOIN clientes c ON v.cliente_id = c.id 
    ORDER BY v.placa ASC
");
$todasLasMotos = $stmtMotos->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1 text-dark-theme">Ingreso de Moto al Taller</h3>
    </div>
    <div>
        <a href="<?= url('modules/ordenes.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<form method="POST" action="<?= url('modules/orden_nueva.php') ?>" id="formNuevaOrden">
    <div class="row g-4">
        <!-- Moto y Entrada -->
        <div class="col-12 col-lg-6">
            <div class="card card-custom border-0 shadow-sm mb-4">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <span class="fw-bold small text-uppercase">
                        <i class="fa-solid fa-motorcycle text-danger me-1"></i> Moto y Cliente
                    </span>
                    <a href="<?= url('modules/vehiculos.php') ?>" class="btn btn-sm btn-outline-light py-0 fs-xs">+ Nueva Moto</a>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Seleccionar Moto <span class="text-danger">*</span></label>
                        <select name="vehiculo_id" id="selectVehiculo" class="form-select form-select-lg" required>
                            <option value="">-- Buscar por Placa, Moto o Cliente --</option>
                            <?php foreach ($todasLasMotos as $m): ?>
                                <?php 
                                    $isSelected = ($m['id'] == $preselectedVehiculoId) || ($preselectedClienteId > 0 && $m['cliente_id'] == $preselectedClienteId);
                                ?>
                                <option value="<?= $m['id'] ?>" 
                                    data-placa="<?= e($m['placa']) ?>"
                                    data-marca="<?= e($m['marca']) ?> <?= e($m['modelo']) ?>"
                                    data-cliente="<?= e($m['cliente_nombre']) ?>"
                                    data-telefono="<?= e($m['cliente_telefono']) ?>"
                                    <?= $isSelected ? 'selected' : '' ?>>
                                    [<?= e($m['placa']) ?>] <?= e($m['marca']) ?> <?= e($m['modelo']) ?> - <?= e($m['cliente_nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="fichaVehiculoPreview" class="bg-light p-3 rounded-3 border d-none">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <span class="badge bg-danger font-monospace fs-6" id="previewPlaca"></span>
                                <h6 class="fw-bold text-dark mt-1 mb-0" id="previewMarca"></h6>
                            </div>
                            <div class="text-sm-end">
                                <span class="text-secondary small d-block">Cliente:</span>
                                <strong class="text-dark" id="previewCliente"></strong>
                                <div class="text-muted small" id="previewTelefono"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Check-in -->
            <div class="card card-custom border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <span class="fw-bold small text-uppercase text-secondary">
                        <i class="fa-solid fa-clipboard-check text-danger me-1"></i> Datos de Ingreso
                    </span>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Fecha de Ingreso <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="fecha_ingreso" class="form-control" required value="<?= date('Y-m-d\TH:i') ?>">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Fecha Estimada de Entrega</label>
                            <input type="datetime-local" name="fecha_estimada_entrega" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime('+1 day 17:00')) ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Kilometraje (km)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fa-solid fa-gauge text-danger"></i></span>
                                <input type="number" name="kilometraje_ingreso" class="form-control" placeholder="0" value="0">
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Mecánico Asignado</label>
                            <input type="text" name="mecanico_responsable" class="form-control" placeholder="Ej. Mario">
                        </div>
                    </div>

                    <!-- Gasolina -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold d-block">
                            <i class="fa-solid fa-gas-pump text-danger me-1"></i> Gasolina:
                        </label>
                        <input type="hidden" name="nivel_combustible" id="nivel_combustible" value="1/2">
                        <div class="fuel-level-group">
                            <div class="fuel-option" data-val="Reserva">Reserva</div>
                            <div class="fuel-option" data-val="1/4">1/4</div>
                            <div class="fuel-option selected" data-val="1/2">1/2</div>
                            <div class="fuel-option" data-val="3/4">3/4</div>
                            <div class="fuel-option" data-val="Lleno">Lleno</div>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold">Observaciones / Detalles físicos de la moto</label>
                        <textarea name="observaciones_ingreso" class="form-control" rows="2" placeholder="Rayones, accesorios, espejos, casco que deja el cliente, etc."></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Falla y Costo Estimado -->
        <div class="col-12 col-lg-6">
            <div class="card card-custom border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <span class="fw-bold small text-uppercase text-secondary">
                        <i class="fa-solid fa-wrench text-danger me-1"></i> Trabajo y Presupuesto
                    </span>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">
                            Falla Reportada / Motivo de Ingreso <span class="text-danger">*</span>
                        </label>
                        <textarea name="falla_reportada" class="form-control" rows="3" required placeholder="¿Qué le pasa a la moto?"><?= e($_GET['falla'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">
                            Trabajos a Realizar
                        </label>
                        <textarea name="trabajos_solicitados" class="form-control" rows="3" placeholder="Ej. Cambio de aceite, ajuste de frenos y lavado"></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark">
                            Diagnóstico Inicial (Opcional)
                        </label>
                        <textarea name="diagnostico" class="form-control" rows="2" placeholder="Observaciones al recibirla"></textarea>
                    </div>

                    <!-- Costo Aproximado -->
                    <div class="p-3 bg-light rounded-3 border border-danger border-opacity-25 mb-4">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <label class="form-label fw-bold mb-0 text-dark">
                                Costo Aproximado de Mano de Obra:
                            </label>
                            <span class="badge bg-secondary">Presupuesto inicial</span>
                        </div>
                        <p class="text-muted small mb-2">
                            Modifica el costo estimado al terminar el trabajo, y sumar los repuestos que se usaron.
                        </p>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-white fw-bold text-danger"><?= APP_CURRENCY ?></span>
                            <input type="number" step="0.01" name="costo_mano_obra_estimado" class="form-control fw-bold" placeholder="0.00" value="0.00" required>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary-custom btn-lg">
                            <i class="fa-solid fa-circle-check me-2"></i> Crear Orden e Ingresar Moto
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectVehiculo = document.getElementById('selectVehiculo');
    const previewBox = document.getElementById('fichaVehiculoPreview');
    const previewPlaca = document.getElementById('previewPlaca');
    const previewMarca = document.getElementById('previewMarca');
    const previewCliente = document.getElementById('previewCliente');
    const previewTelefono = document.getElementById('previewTelefono');

    function actualizarPreview() {
        const option = selectVehiculo.options[selectVehiculo.selectedIndex];
        if (selectVehiculo.value) {
            previewPlaca.textContent = option.dataset.placa;
            previewMarca.textContent = option.dataset.marca;
            previewCliente.textContent = option.dataset.cliente;
            previewTelefono.textContent = option.dataset.telefono;
            previewBox.classList.remove('d-none');
        } else {
            previewBox.classList.add('d-none');
        }
    }

    selectVehiculo.addEventListener('change', actualizarPreview);
    actualizarPreview();
});
</script>
