<?php
// Catálogo y control de inventario de repuestos
$pageTitle = "Inventario";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();

// Procesar Producto (Crear, Editar, Ajustar Stock)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Crear Producto
    if ($action === 'create_product') {
        $sku = strtoupper(trim($_POST['codigo_sku'] ?? ''));
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $categoria = trim($_POST['categoria'] ?? 'Varios');
        $stock = (int)($_POST['stock_actual'] ?? 0);
        $stockMin = (int)($_POST['stock_minimo'] ?? 3);
        $precioCompra = (float)($_POST['precio_compra'] ?? 0);
        $precioVenta = (float)($_POST['precio_venta'] ?? 0);

        if (empty($sku) || empty($nombre) || $precioVenta <= 0) {
            setFlash('error', 'El código SKU, nombre y precio de venta son obligatorios.');
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO productos (codigo_sku, nombre, descripcion, categoria, stock_actual, stock_minimo, precio_compra, precio_venta) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$sku, $nombre, $descripcion, $categoria, $stock, $stockMin, $precioCompra, $precioVenta]);
                $newId = $pdo->lastInsertId();

                if ($stock > 0) {
                    $stmtK = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, stock_anterior, stock_nuevo, motivo) VALUES (?, 'entrada', ?, 0, ?, 'Stock inicial')");
                    $stmtK->execute([$newId, $stock, $stock]);
                }

                setFlash('success', "Repuesto '$nombre' guardado.");
                header("Location: " . url('modules/inventario.php'));
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    setFlash('error', "El código SKU '$sku' ya existe.");
                } else {
                    setFlash('error', 'Error al guardar: ' . $e->getMessage());
                }
            }
        }
    }

    // Editar Producto
    if ($action === 'edit_product') {
        $id = (int)($_POST['id'] ?? 0);
        $sku = strtoupper(trim($_POST['codigo_sku'] ?? ''));
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $categoria = trim($_POST['categoria'] ?? 'Varios');
        $stockMin = (int)($_POST['stock_minimo'] ?? 3);
        $precioCompra = (float)($_POST['precio_compra'] ?? 0);
        $precioVenta = (float)($_POST['precio_venta'] ?? 0);

        if ($id > 0 && !empty($sku) && !empty($nombre)) {
            $stmt = $pdo->prepare("UPDATE productos SET codigo_sku = ?, nombre = ?, descripcion = ?, categoria = ?, stock_minimo = ?, precio_compra = ?, precio_venta = ? WHERE id = ?");
            $stmt->execute([$sku, $nombre, $descripcion, $categoria, $stockMin, $precioCompra, $precioVenta, $id]);
            setFlash('success', 'Repuesto actualizado.');
            header("Location: " . url('modules/inventario.php'));
            exit;
        }
    }

    // Ajustar Stock
    if ($action === 'adjust_stock') {
        $id = (int)($_POST['producto_id'] ?? 0);
        $tipo = $_POST['tipo_movimiento'] ?? 'entrada';
        $cantidad = (int)($_POST['cantidad'] ?? 0);
        $motivo = trim($_POST['motivo'] ?? 'Entrada de mercancía');

        if ($id > 0 && $cantidad > 0) {
            $stmtP = $pdo->prepare("SELECT stock_actual, nombre FROM productos WHERE id = ?");
            $stmtP->execute([$id]);
            $prod = $stmtP->fetch();

            if ($prod) {
                $stockAnterior = $prod['stock_actual'];
                $stockNuevo = ($tipo === 'entrada') ? ($stockAnterior + $cantidad) : max(0, $stockAnterior - $cantidad);

                $stmtUp = $pdo->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");
                $stmtUp->execute([$stockNuevo, $id]);

                $stmtK = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, stock_anterior, stock_nuevo, motivo) VALUES (?, ?, ?, ?, ?, ?)");
                $stmtK->execute([$id, $tipo === 'entrada' ? 'entrada' : 'ajuste', $cantidad, $stockAnterior, $stockNuevo, $motivo]);

                setFlash('success', "Stock actualizado para '{$prod['nombre']}'. Nuevo stock: $stockNuevo");
                header("Location: " . url('modules/inventario.php'));
                exit;
            }
        }
    }
}

// Métricas de inventario
$stmtMetricas = $pdo->query("
    SELECT 
        COUNT(*) AS total_items,
        SUM(CASE WHEN stock_actual <= stock_minimo THEN 1 ELSE 0 END) AS total_bajo_stock,
        SUM(stock_actual * precio_compra) AS valor_costo_total,
        SUM(stock_actual * precio_venta) AS valor_venta_total
    FROM productos 
    WHERE estado = 'activo'
");
$metricas = $stmtMetricas->fetch();

$stmtProductos = $pdo->query("SELECT * FROM productos WHERE estado = 'activo' ORDER BY categoria, nombre ASC");
$productos = $stmtProductos->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1 text-dark">Inventario de Repuestos</h3>
    </div>
    <div class="d-flex gap-2 page-header-actions">
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalNuevoProducto">
            <i class="fa-solid fa-plus me-1"></i> Nuevo Repuesto
        </button>
    </div>
</div>

<!-- Métricas -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card card-custom card-stat stat-dark h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Total Repuestos</span>
                    <h2 class="fw-bold my-1 text-dark"><?= $metricas['total_items'] ?></h2>
                </div>
                <div class="stat-icon bg-dark bg-opacity-10 text-dark">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-custom card-stat stat-danger h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Por Agotarse</span>
                    <h2 class="fw-bold my-1 text-danger"><?= $metricas['total_bajo_stock'] ?></h2>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="fa-solid fa-bell"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-custom card-stat stat-primary h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Valor en Costo</span>
                    <h2 class="fw-bold my-1 text-dark"><?= formatMoney($metricas['valor_costo_total']) ?></h2>
                </div>
                <div class="stat-icon bg-secondary bg-opacity-10 text-secondary">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card card-custom card-stat stat-wine h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-secondary small fw-semibold text-uppercase">Valor en Venta</span>
                    <h2 class="fw-bold my-1 text-danger"><?= formatMoney($metricas['valor_venta_total']) ?></h2>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Buscador -->
<div class="card card-custom border-0 p-3 mb-4 shadow-sm">
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0 text-secondary">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" id="buscarProductoInput" class="form-control border-start-0" placeholder="Buscar por código, repuesto o categoría...">
            </div>
        </div>
    </div>
</div>

<!-- Tabla -->
<div class="card card-custom border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaInventario">
                <thead class="table-light small text-secondary">
                    <tr>
                        <th>SKU</th>
                        <th>REPUESTO</th>
                        <th>CATEGORÍA</th>
                        <th class="text-center">STOCK</th>
                        <th class="text-end">P. COMPRA</th>
                        <th class="text-end">P. VENTA</th>
                        <th class="text-center">MARGEN</th>
                        <th class="text-end">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($productos)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">No hay repuestos registrados.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($productos as $p): ?>
                            <?php 
                                $esBajoStock = ($p['stock_actual'] <= $p['stock_minimo']);
                                $gananciaUnitaria = $p['precio_venta'] - $p['precio_compra'];
                                $margenPorcentaje = ($p['precio_compra'] > 0) ? round(($gananciaUnitaria / $p['precio_compra']) * 100) : 100;
                            ?>
                            <tr class="<?= $esBajoStock ? 'table-danger bg-opacity-25' : '' ?>">
                                <td>
                                    <span class="badge bg-dark font-monospace"><?= e($p['codigo_sku']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($p['nombre']) ?></div>
                                    <?php if ($p['descripcion']): ?>
                                        <small class="text-muted text-truncate-250 d-block"><?= e($p['descripcion']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($p['categoria']) ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($esBajoStock): ?>
                                        <span class="stock-badge-low d-inline-block">
                                            <?= $p['stock_actual'] ?> unidades
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-6 px-2 py-1">
                                            <?= $p['stock_actual'] ?>
                                        </span>
                                    <?php endif; ?>
                                    <div class="text-muted fs-xxs">Mínimo: <?= $p['stock_minimo'] ?></div>
                                </td>
                                <td class="text-end text-muted small">
                                    <?= formatMoney($p['precio_compra']) ?>
                                </td>
                                <td class="text-end fw-bold text-dark fs-6">
                                    <?= formatMoney($p['precio_venta']) ?>
                                </td>
                                <td class="text-center small">
                                    <span class="badge bg-light text-success border border-success">
                                        +<?= $margenPorcentaje ?>%
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-success btn-ajustar-stock"
                                            data-id="<?= $p['id'] ?>"
                                            data-nombre="<?= e($p['nombre']) ?>"
                                            data-stock="<?= $p['stock_actual'] ?>"
                                            title="Entrada de mercancía">
                                            +Stock
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-editar-prod"
                                            data-id="<?= $p['id'] ?>"
                                            data-sku="<?= e($p['codigo_sku']) ?>"
                                            data-nombre="<?= e($p['nombre']) ?>"
                                            data-descripcion="<?= e($p['descripcion']) ?>"
                                            data-categoria="<?= e($p['categoria']) ?>"
                                            data-stockmin="<?= $p['stock_minimo'] ?>"
                                            data-pcompra="<?= $p['precio_compra'] ?>"
                                            data-pventa="<?= $p['precio_venta'] ?>">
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

<!-- Modal: Nuevo Producto -->
<div class="modal fade" id="modalNuevoProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white card-accent-top">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-box-open text-danger me-2"></i> Nuevo Repuesto
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('modules/inventario.php') ?>">
                <input type="hidden" name="action" value="create_product">
                <div class="modal-body p-4">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-bold">Código SKU <span class="text-danger">*</span></label>
                            <input type="text" name="codigo_sku" class="form-control text-uppercase font-monospace" required placeholder="LUB-003">
                        </div>
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-bold">Categoría</label>
                            <select name="categoria" class="form-select">
                                <?php foreach (CATEGORIAS_REPUESTOS as $cat): ?>
                                    <option value="<?= $cat ?>"><?= $cat ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nombre del Repuesto <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" class="form-control" required placeholder="Ej. Pastillas de freno delanteras">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="2" placeholder="Marca, compatibilidad, etc."></textarea>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Stock Inicial</label>
                            <input type="number" name="stock_actual" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold">Stock Mínimo (Alerta)</label>
                            <input type="number" name="stock_minimo" class="form-control" value="3" min="1">
                        </div>
                    </div>

                    <div class="row g-2 mb-2 p-3 bg-light rounded border">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Precio Compra ($)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white">$</span>
                                <input type="number" step="0.01" name="precio_compra" class="form-control" placeholder="0.00" value="0.00">
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold text-danger">Precio Venta ($) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white fw-bold text-danger">$</span>
                                <input type="number" step="0.01" name="precio_venta" class="form-control fw-bold" placeholder="0.00" required>
                            </div>
                        </div>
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

<!-- Modal: Editar Producto -->
<div class="modal fade" id="modalEditarProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-pen-to-square text-danger me-2"></i> Editar Repuesto
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('modules/inventario.php') ?>">
                <input type="hidden" name="action" value="edit_product">
                <input type="hidden" name="id" id="editProdId">
                <div class="modal-body p-4">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-5">
                            <label class="form-label small fw-bold">Código SKU</label>
                            <input type="text" name="codigo_sku" id="editProdSku" class="form-control text-uppercase font-monospace" required>
                        </div>
                        <div class="col-12 col-sm-7">
                            <label class="form-label small fw-bold">Categoría</label>
                            <select name="categoria" id="editProdCategoria" class="form-select">
                                <?php foreach (CATEGORIAS_REPUESTOS as $cat): ?>
                                    <option value="<?= $cat ?>"><?= $cat ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nombre del Repuesto</label>
                        <input type="text" name="nombre" id="editProdNombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Descripción</label>
                        <textarea name="descripcion" id="editProdDesc" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Stock Mínimo</label>
                        <input type="number" name="stock_minimo" id="editProdStockMin" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-2 p-3 bg-light rounded border">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold text-secondary">Precio Compra ($)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white">$</span>
                                <input type="number" step="0.01" name="precio_compra" id="editProdPCompra" class="form-control">
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-bold text-danger">Precio Venta ($)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white fw-bold text-danger">$</span>
                                <input type="number" step="0.01" name="precio_venta" id="editProdPVenta" class="form-control fw-bold" required>
                            </div>
                        </div>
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

<!-- Modal: Ajustar Stock -->
<div class="modal fade" id="modalAjustarStock" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white border-0">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-boxes-packing text-danger me-2"></i> Entrada / Ajuste de Stock
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= url('modules/inventario.php') ?>">
                <input type="hidden" name="action" value="adjust_stock">
                <input type="hidden" name="producto_id" id="stockProdId">
                <div class="modal-body p-4">
                    <div class="alert alert-light border mb-3">
                        <strong class="d-block text-dark" id="stockProdNombre"></strong>
                        <span class="text-secondary small">Stock actual: <b class="text-danger" id="stockProdActual"></b></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Operación</label>
                        <select name="tipo_movimiento" class="form-select">
                            <option value="entrada">+ Entrada de Mercancía</option>
                            <option value="salida">- Salida / Merma</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Cantidad <span class="text-danger">*</span></label>
                        <input type="number" name="cantidad" class="form-control form-control-lg fw-bold" min="1" value="5" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Motivo (Opcional)</label>
                        <input type="text" name="motivo" class="form-control" placeholder="Ej. Compra a proveedor">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fa-solid fa-circle-check me-1"></i> Aplicar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    setupTableSearch('buscarProductoInput', 'tablaInventario');

    const modalEditar = new bootstrap.Modal(document.getElementById('modalEditarProducto'));
    document.querySelectorAll('.btn-editar-prod').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editProdId').value = this.dataset.id;
            document.getElementById('editProdSku').value = this.dataset.sku;
            document.getElementById('editProdNombre').value = this.dataset.nombre;
            document.getElementById('editProdDesc').value = this.dataset.descripcion;
            document.getElementById('editProdCategoria').value = this.dataset.categoria;
            document.getElementById('editProdStockMin').value = this.dataset.stockmin;
            document.getElementById('editProdPCompra').value = this.dataset.pcompra;
            document.getElementById('editProdPVenta').value = this.dataset.pventa;
            modalEditar.show();
        });
    });

    const modalStock = new bootstrap.Modal(document.getElementById('modalAjustarStock'));
    document.querySelectorAll('.btn-ajustar-stock').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('stockProdId').value = this.dataset.id;
            document.getElementById('stockProdNombre').textContent = this.dataset.nombre;
            document.getElementById('stockProdActual').textContent = this.dataset.stock;
            modalStock.show();
        });
    });
});
</script>
