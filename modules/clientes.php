<?php
// Directorio y gestión de clientes
$pageTitle = "Clientes";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();

// Procesar nuevo cliente o edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'edit') {
        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $docTipo = trim($_POST['documento_tipo'] ?? 'DUI');
        $docNum = trim($_POST['documento_numero'] ?? '');
        $direccion = trim($_POST['direccion'] ?? '');
        $notas = trim($_POST['notas'] ?? '');

        if (empty($nombre) || empty($telefono)) {
            setFlash('error', 'El nombre y teléfono son obligatorios.');
        } else {
            if ($action === 'create') {
                $stmt = $pdo->prepare("INSERT INTO clientes (nombre, telefono, email, documento_tipo, documento_numero, direccion, notas) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nombre, $telefono, $email, $docTipo, $docNum, $direccion, $notas]);
                setFlash('success', 'Cliente guardado correctamente.');
            } else {
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE clientes SET nombre = ?, telefono = ?, email = ?, documento_tipo = ?, documento_numero = ?, direccion = ?, notas = ? WHERE id = ?");
                $stmt->execute([$nombre, $telefono, $email, $docTipo, $docNum, $direccion, $notas, $id]);
                setFlash('success', 'Cliente actualizado.');
            }
            header("Location: " . url('modules/clientes.php'));
            exit;
        }
    }
}

// Consultar clientes y total de motos
$stmt = $pdo->query("
    SELECT c.*, COUNT(v.id) AS total_vehiculos 
    FROM clientes c 
    LEFT JOIN vehiculos v ON c.id = v.cliente_id 
    GROUP BY c.id 
    ORDER BY c.nombre ASC
");
$clientes = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1 text-dark">Clientes</h3>
    </div>
    <div class="d-flex gap-2 page-header-actions">
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalNuevoCliente">
            <i class="fa-solid fa-user-plus me-1"></i> Nuevo Cliente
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
                <input type="text" id="buscarClienteInput" class="form-control border-start-0" placeholder="Buscar por nombre, teléfono, DUI...">
            </div>
        </div>
        <div class="col-12 col-md-6 text-md-end text-muted small">
            Total de clientes: <strong class="text-dark"><?= count($clientes) ?></strong>
        </div>
    </div>
</div>

<div class="card card-custom border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaClientes">
                <thead class="table-light small text-secondary">
                    <tr>
                        <th>CLIENTE</th>
                        <th>TELÉFONO / WHATSAPP</th>
                        <th>DOCUMENTO</th>
                        <th>DIRECCIÓN</th>
                        <th class="text-center">MOTOS</th>
                        <th class="text-end">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clientes)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No hay clientes registrados aún.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clientes as $c): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-circle avatar-sm">
                                            <?= strtoupper(substr($c['nombre'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <a href="<?= url('modules/cliente_detalle.php?id=' . $c['id']) ?>" class="fw-bold text-dark text-decoration-none">
                                                <?= e($c['nombre']) ?>
                                            </a>
                                            <div class="text-muted small"><?= e($c['email'] ?: 'Sin correo') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $c['telefono']) ?>" target="_blank" class="text-decoration-none text-dark fw-semibold">
                                        <i class="fa-brands fa-whatsapp text-success me-1"></i> <?= e($c['telefono']) ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?= e($c['documento_tipo']) ?>: <?= e($c['documento_numero'] ?: 'N/A') ?>
                                    </span>
                                </td>
                                <td class="text-muted small">
                                    <?= e($c['direccion'] ?: 'No indicada') ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-dark rounded-pill px-3 py-2">
                                        <i class="fa-solid fa-motorcycle text-danger me-1"></i> <?= $c['total_vehiculos'] ?> <?= $c['total_vehiculos'] == 1 ? 'moto' : 'motos' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('modules/cliente_detalle.php?id=' . $c['id']) ?>" class="btn btn-outline-dark" title="Ver ficha">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-secondary btn-editar-cliente" 
                                            data-id="<?= $c['id'] ?>"
                                            data-nombre="<?= e($c['nombre']) ?>"
                                            data-telefono="<?= e($c['telefono']) ?>"
                                            data-email="<?= e($c['email']) ?>"
                                            data-doctipo="<?= e($c['documento_tipo']) ?>"
                                            data-docnum="<?= e($c['documento_numero']) ?>"
                                            data-direccion="<?= e($c['direccion']) ?>"
                                            data-notas="<?= e($c['notas']) ?>">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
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

<!-- Modal: Nuevo Cliente -->
<div class="modal fade" id="modalNuevoCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white card-accent-top">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-user-plus text-danger me-2"></i> Registrar Cliente
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('modules/clientes.php') ?>">
                <input type="hidden" name="action" value="create">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nombre Completo <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" class="form-control" required placeholder="Ej. Roberto Sánchez">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-bold">Teléfono / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="telefono" class="form-control" required placeholder="Ej. 7890-1234">
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-bold">Correo (Opcional)</label>
                            <input type="email" name="email" class="form-control" placeholder="correo@ejemplo.com">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-bold">Documento</label>
                            <select name="documento_tipo" class="form-select">
                                <option value="DUI">DUI</option>
                                <option value="NIT">NIT</option>
                                <option value="Licencia">Licencia</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-8">
                            <label class="form-label small fw-bold">Número de Documento</label>
                            <input type="text" name="documento_numero" class="form-control" placeholder="00000000-0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Dirección</label>
                        <input type="text" name="direccion" class="form-control" placeholder="San Salvador, etc.">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Notas</label>
                        <textarea name="notas" class="form-control" rows="2" placeholder="Notas sobre el cliente"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary-custom btn-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar Cliente
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Editar Cliente -->
<div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-user-pen text-danger me-2"></i> Editar Cliente
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('modules/clientes.php') ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editClienteId">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nombre Completo <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" id="editNombre" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-bold">Teléfono / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="telefono" id="editTelefono" class="form-control" required>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-bold">Correo</label>
                            <input type="email" name="email" id="editEmail" class="form-control">
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-4">
                            <label class="form-label small fw-bold">Documento</label>
                            <select name="documento_tipo" id="editDocTipo" class="form-select">
                                <option value="DUI">DUI</option>
                                <option value="NIT">NIT</option>
                                <option value="Licencia">Licencia</option>
                                <option value="Otro">Otro</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-8">
                            <label class="form-label small fw-bold">Número de Documento</label>
                            <input type="text" name="documento_numero" id="editDocNum" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Dirección</label>
                        <input type="text" name="direccion" id="editDireccion" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Notas</label>
                        <textarea name="notas" id="editNotas" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary-custom btn-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    setupTableSearch('buscarClienteInput', 'tablaClientes');

    const modalEditar = new bootstrap.Modal(document.getElementById('modalEditarCliente'));
    document.querySelectorAll('.btn-editar-cliente').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editClienteId').value = this.dataset.id;
            document.getElementById('editNombre').value = this.dataset.nombre;
            document.getElementById('editTelefono').value = this.dataset.telefono;
            document.getElementById('editEmail').value = this.dataset.email;
            document.getElementById('editDocTipo').value = this.dataset.doctipo;
            document.getElementById('editDocNum').value = this.dataset.docnum;
            document.getElementById('editDireccion').value = this.dataset.direccion;
            document.getElementById('editNotas').value = this.dataset.notas;
            modalEditar.show();
        });
    });
});
</script>
