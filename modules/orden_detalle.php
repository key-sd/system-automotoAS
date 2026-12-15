<?php
// Detalle de orden, repuestos y cobro
$pageTitle = "Detalle de Orden";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$pdo = getDBConnection();
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    header("Location: " . url('modules/ordenes.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Cambiar estado de la orden
    if ($action === 'update_status') {
        $nuevoEstado = $_POST['estado'] ?? 'pendiente';
        $stmt = $pdo->prepare("UPDATE ordenes_trabajo SET estado = ? WHERE id = ?");
        $stmt->execute([$nuevoEstado, $orderId]);
        setFlash('success', "Estado cambiado a: " . ESTADOS_ORDEN[$nuevoEstado]['label']);
        header("Location: " . url("modules/orden_detalle.php?id=$orderId"));
        exit;
    }

    // Guardar diagnóstico y avance
    if ($action === 'save_work_notes') {
        $diagnostico = trim($_POST['diagnostico'] ?? '');
        $trabajos = trim($_POST['trabajos_realizados'] ?? '');
        $mecanico = trim($_POST['mecanico_responsable'] ?? '');

        $stmt = $pdo->prepare("UPDATE ordenes_trabajo SET diagnostico = ?, trabajos_realizados = ?, mecanico_responsable = ? WHERE id = ?");
        $stmt->execute([$diagnostico, $trabajos, $mecanico, $orderId]);
        setFlash('success', 'Notas de trabajo guardadas.');
        header("Location: " . url("modules/orden_detalle.php?id=$orderId"));
        exit;
    }

    // Agregar repuesto usado (descuenta unidades del stock)
    if ($action === 'add_part') {
        $productoId = (int)($_POST['producto_id'] ?? 0);
        $cantidad = (int)($_POST['cantidad'] ?? 1);
        $precioUnitario = (float)($_POST['precio_unitario'] ?? 0);

        if ($productoId <= 0 || $cantidad <= 0) {
            setFlash('error', 'Selecciona un repuesto y cantidad válida.');
        } else {
            try {
                $pdo->beginTransaction();

                $stmtP = $pdo->prepare("SELECT codigo_sku, nombre, stock_actual, precio_venta FROM productos WHERE id = ? FOR UPDATE");
                $stmtP->execute([$productoId]);
                $prod = $stmtP->fetch();

                if (!$prod) {
                    throw new Exception("El repuesto no existe.");
                }

                if ($prod['stock_actual'] < $cantidad) {
                    throw new Exception("Stock insuficiente. Solo quedan {$prod['stock_actual']} de '{$prod['nombre']}'.");
                }

                if ($precioUnitario <= 0) {
                    $precioUnitario = (float)$prod['precio_venta'];
                }
                $subtotal = $precioUnitario * $cantidad;

                // Registrar en la orden
                $stmtInsert = $pdo->prepare("INSERT INTO orden_repuestos (orden_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmtInsert->execute([$orderId, $productoId, $cantidad, $precioUnitario, $subtotal]);

                // Descontar inventario
                $nuevoStock = $prod['stock_actual'] - $cantidad;
                $stmtUpdateStock = $pdo->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");
                $stmtUpdateStock->execute([$nuevoStock, $productoId]);

                // Registrar movimiento
                $stmtKardex = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, orden_id, tipo, cantidad, stock_anterior, stock_nuevo, motivo) VALUES (?, ?, 'salida_orden', ?, ?, ?, ?)");
                $stmtKardex->execute([$productoId, $orderId, $cantidad, $prod['stock_actual'], $nuevoStock, "Uso en Orden #$orderId"]);

                recalculateOrderTotals($pdo, $orderId);

                $pdo->commit();
                setFlash('success', "Repuesto '{$prod['nombre']}' agregado y descontado del inventario.");
            } catch (Exception $e) {
                $pdo->rollBack();
                setFlash('error', $e->getMessage());
            }
        }
        header("Location: " . url("modules/orden_detalle.php?id=$orderId"));
        exit;
    }

    // Quitar repuesto (devuelve unidades al inventario)
    if ($action === 'remove_part') {
        $repuestoItemId = (int)($_POST['repuesto_item_id'] ?? 0);

        try {
            $pdo->beginTransaction();

            $stmtR = $pdo->prepare("SELECT * FROM orden_repuestos WHERE id = ? AND orden_id = ?");
            $stmtR->execute([$repuestoItemId, $orderId]);
            $repItem = $stmtR->fetch();

            if ($repItem) {
                $prodId = $repItem['producto_id'];
                $cant = $repItem['cantidad'];

                $stmtP = $pdo->prepare("SELECT stock_actual FROM productos WHERE id = ? FOR UPDATE");
                $stmtP->execute([$prodId]);
                $prod = $stmtP->fetch();

                if ($prod) {
                    $stockRestaurado = $prod['stock_actual'] + $cant;
                    $stmtUpdateStock = $pdo->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");
                    $stmtUpdateStock->execute([$stockRestaurado, $prodId]);

                    $stmtKardex = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, orden_id, tipo, cantidad, stock_anterior, stock_nuevo, motivo) VALUES (?, ?, 'ajuste', ?, ?, ?, ?)");
                    $stmtKardex->execute([$prodId, $orderId, $cant, $prod['stock_actual'], $stockRestaurado, "Devolución en Orden #$orderId"]);
                }

                $stmtDel = $pdo->prepare("DELETE FROM orden_repuestos WHERE id = ?");
                $stmtDel->execute([$repuestoItemId]);

                recalculateOrderTotals($pdo, $orderId);

                $pdo->commit();
                setFlash('success', "Repuesto retirado y unidades devueltas al inventario.");
            } else {
                $pdo->rollBack();
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('error', 'Error: ' . $e->getMessage());
        }

        header("Location: " . url("modules/orden_detalle.php?id=$orderId"));
        exit;
    }

    // Finalizar, cobrar y marcar como entregada
    if ($action === 'finalize_order') {
        $costoFinalManoObra = (float)($_POST['costo_mano_obra_final'] ?? 0.00);
        $metodoPago = $_POST['metodo_pago'] ?? 'efectivo';
        $trabajosRealizados = trim($_POST['trabajos_realizados_cierre'] ?? '');

        try {
            $pdo->beginTransaction();

            $stmtSum = $pdo->prepare("SELECT COALESCE(SUM(subtotal), 0) FROM orden_repuestos WHERE orden_id = ?");
            $stmtSum->execute([$orderId]);
            $totalRepuestos = (float)$stmtSum->fetchColumn();

            $totalGeneral = $costoFinalManoObra + $totalRepuestos;

            $stmtUpdate = $pdo->prepare("
                UPDATE ordenes_trabajo 
                SET estado = 'entregado',
                    fecha_terminado = NOW(),
                    costo_mano_obra_final = ?,
                    total_repuestos = ?,
                    total_general = ?,
                    metodo_pago = ?,
                    trabajos_realizados = CASE WHEN ? != '' THEN ? ELSE trabajos_realizados END
                WHERE id = ?
            ");
            $stmtUpdate->execute([$costoFinalManoObra, $totalRepuestos, $totalGeneral, $metodoPago, $trabajosRealizados, $trabajosRealizados, $orderId]);

            $stmtInfo = $pdo->prepare("
                SELECT o.codigo_orden, v.marca, v.modelo, v.placa, c.nombre AS cliente_nombre 
                FROM ordenes_trabajo o
                JOIN vehiculos v ON o.vehiculo_id = v.id
                JOIN clientes c ON o.cliente_id = c.id
                WHERE o.id = ?
            ");
            $stmtInfo->execute([$orderId]);
            $info = $stmtInfo->fetch();

            $concepto = "Liquidación {$info['codigo_orden']} ({$info['marca']} {$info['modelo']} - {$info['cliente_nombre']})";

            $stmtCheckIngreso = $pdo->prepare("SELECT id FROM ingresos_caja WHERE orden_id = ?");
            $stmtCheckIngreso->execute([$orderId]);
            $ingresoExistente = $stmtCheckIngreso->fetchColumn();

            if ($ingresoExistente) {
                $stmtIngreso = $pdo->prepare("UPDATE ingresos_caja SET monto = ?, metodo_pago = ?, descripcion = ?, fecha = NOW() WHERE id = ?");
                $stmtIngreso->execute([$totalGeneral, $metodoPago, $concepto, $ingresoExistente]);
            } else {
                $stmtIngreso = $pdo->prepare("INSERT INTO ingresos_caja (orden_id, tipo, descripcion, monto, metodo_pago, fecha) VALUES (?, 'orden_servicio', ?, ?, ?, NOW())");
                $stmtIngreso->execute([$orderId, $concepto, $totalGeneral, $metodoPago]);
            }

            $pdo->commit();
            setFlash('success', "Orden finalizada y entregada. Se registró el cobro de " . formatMoney($totalGeneral) . " en Caja.");
        } catch (Exception $e) {
            $pdo->rollBack();
            setFlash('error', 'Error al finalizar: ' . $e->getMessage());
        }

        header("Location: " . url("modules/orden_detalle.php?id=$orderId"));
        exit;
    }
}

// Consultar datos de la orden
$stmt = $pdo->prepare("
    SELECT o.*, 
           v.id AS vehiculo_id, v.marca, v.modelo, v.anio, v.placa, v.color, v.cilindraje,
           c.id AS cliente_id, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono
    FROM ordenes_trabajo o
    JOIN vehiculos v ON o.vehiculo_id = v.id
    JOIN clientes c ON o.cliente_id = c.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$orden = $stmt->fetch();

if (!$orden) {
    echo "<div class='alert alert-danger'>Orden no encontrada.</div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$stmtRepuestos = $pdo->prepare("
    SELECT r.*, p.codigo_sku, p.nombre AS producto_nombre, p.stock_actual 
    FROM orden_repuestos r
    JOIN productos p ON r.producto_id = p.id
    WHERE r.orden_id = ?
    ORDER BY r.id ASC
");
$stmtRepuestos->execute([$orderId]);
$repuestosOrden = $stmtRepuestos->fetchAll();

$productosActivos = $pdo->query("SELECT id, codigo_sku, nombre, categoria, stock_actual, precio_venta FROM productos WHERE estado = 'activo' ORDER BY categoria, nombre ASC")->fetchAll();

$manoObraActual = ($orden['costo_mano_obra_final'] > 0) ? (float)$orden['costo_mano_obra_final'] : (float)$orden['costo_mano_obra_estimado'];
$totalRepuestosActual = (float)$orden['total_repuestos'];
$totalGeneralActual = $manoObraActual + $totalRepuestosActual;
?>

<!-- Encabezado de la orden -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div class="d-flex align-items-center gap-3">
        <a href="<?= url('modules/ordenes.php') ?>" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h3 class="fw-bold mb-0 text-dark"><?= e($orden['codigo_orden']) ?></h3>
                <?= renderStatusBadge($orden['estado']) ?>
            </div>
            <span class="text-secondary small">
                Ingresó: <?= formatDate($orden['fecha_ingreso'], true) ?>
            </span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 page-header-actions">
        <a href="<?= url('modules/orden_ticket.php?id=' . $orden['id']) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
            <i class="fa-solid fa-print me-1"></i> Imprimir Ticket
        </a>
        <a href="<?= url('modules/vehiculo_historial.php?id=' . $orden['vehiculo_id']) ?>" class="btn btn-outline-danger btn-sm">
            <i class="fa-solid fa-book-medical me-1"></i> Ver Historial de la Moto
        </a>
    </div>
</div>

<!-- Selector de estado rápido -->
<div class="card card-custom border-0 p-3 mb-4 shadow-sm bg-white">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="fw-bold small text-secondary">Cambiar Estado:</span>
            <form method="POST" action="<?= url('modules/orden_detalle.php?id=' . $orden['id']) ?>" class="d-inline-flex gap-2">
                <input type="hidden" name="action" value="update_status">
                <select name="estado" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                    <?php foreach (ESTADOS_ORDEN as $key => $info): ?>
                        <option value="<?= $key ?>" <?= $orden['estado'] === $key ? 'selected' : '' ?>>
                            <?= $info['label'] ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <div class="text-muted small">
            <?php if ($orden['fecha_terminado']): ?>
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                    <i class="fa-solid fa-check me-1"></i> Entregada: <?= formatDate($orden['fecha_terminado'], true) ?>
                </span>
            <?php else: ?>
                <span>Promesa de entrega: <strong><?= formatDate($orden['fecha_estimada_entrega'], true) ?></strong></span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Columna Izquierda: Moto y Repuestos -->
    <div class="col-12 col-lg-7">
        <!-- Ficha de moto y cliente -->
        <div class="card card-custom border-0 shadow-sm mb-4">
            <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold small text-uppercase">
                    <i class="fa-solid fa-motorcycle text-danger me-1"></i> Moto y Cliente
                </span>
                <span class="badge bg-danger font-monospace"><?= e($orden['placa']) ?></span>
            </div>
            <div class="card-body p-3">
                <div class="row g-2 small">
                    <div class="col-12 col-sm-6">
                        <div class="p-3 bg-light rounded h-100">
                            <span class="text-secondary d-block">Moto:</span>
                            <strong class="text-dark fs-6"><?= e($orden['marca']) ?> <?= e($orden['modelo']) ?></strong> (<?= e($orden['anio'] ?: 'N/A') ?>)
                            <div class="text-muted">Color: <?= e($orden['color'] ?: 'N/A') ?></div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <div class="p-3 bg-light rounded h-100">
                            <span class="text-secondary d-block">Cliente:</span>
                            <strong class="text-dark fs-6"><?= e($orden['cliente_nombre']) ?></strong>
                            <div class="mt-1">
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $orden['cliente_telefono']) ?>" target="_blank" class="text-success text-decoration-none fw-bold">
                                    <i class="fa-brands fa-whatsapp me-1"></i> <?= e($orden['cliente_telefono']) ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-2 mt-2 pt-2 border-top small text-muted">
                    <div class="col-6 col-sm-4">
                        Km entrada: <strong><?= number_format($orden['kilometraje_ingreso']) ?> km</strong>
                    </div>
                    <div class="col-6 col-sm-4">
                        Gasolina: <strong><?= e($orden['nivel_combustible']) ?></strong>
                    </div>
                    <div class="col-12 col-sm-4">
                        Mecánico: <strong><?= e($orden['mecanico_responsable'] ?: 'Taller') ?></strong>
                    </div>
                </div>

                <?php if ($orden['observaciones_ingreso']): ?>
                    <div class="mt-2 p-2 bg-warning bg-opacity-10 border border-warning border-opacity-25 rounded small text-dark">
                        <strong>Detalles al recibir:</strong> <?= e($orden['observaciones_ingreso']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Trabajos y Avances -->
        <div class="card card-custom border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <span class="fw-bold small text-uppercase text-secondary">
                    <i class="fa-solid fa-wrench text-danger me-1"></i> Trabajos Realizados
                </span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= url('modules/orden_detalle.php?id=' . $orden['id']) ?>">
                    <input type="hidden" name="action" value="save_work_notes">

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Falla Reportada</label>
                        <div class="p-2 bg-light rounded text-muted small border">
                            <?= nl2br(e($orden['falla_reportada'])) ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Diagnóstico del Mecánico</label>
                        <textarea name="diagnostico" class="form-control" rows="2" placeholder="¿Qué se encontró al revisar?"><?= e($orden['diagnostico']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Trabajos y Solución Aplicada</label>
                        <textarea name="trabajos_realizados" class="form-control" rows="3" placeholder="Detalle de trabajos ejecutados"><?= e($orden['trabajos_realizados']) ?></textarea>
                    </div>

                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-sm-7">
                            <input type="text" name="mecanico_responsable" class="form-control form-control-sm" placeholder="Mecánico responsable" value="<?= e($orden['mecanico_responsable']) ?>">
                        </div>
                        <div class="col-12 col-sm-5 text-sm-end">
                            <button type="submit" class="btn btn-outline-dark btn-sm w-100">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar Avances
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Repuestos Usados -->
        <div class="card card-custom border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fa-solid fa-boxes-packing text-danger me-1"></i> Repuestos e Insumos Usados
                    </h6>
                    <small class="text-secondary">Se descuentan automáticamente del inventario.</small>
                </div>
                <span class="badge bg-danger rounded-pill"><?= count($repuestosOrden) ?> Items</span>
            </div>
            <div class="card-body p-4">
                <!-- Agregar repuesto -->
                <form method="POST" action="<?= url('modules/orden_detalle.php?id=' . $orden['id']) ?>" class="p-3 bg-light rounded-3 border mb-3">
                    <input type="hidden" name="action" value="add_part">
                    <span class="small fw-bold text-dark d-block mb-2">
                        + Agregar artículo de inventario:
                    </span>
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-6">
                            <label class="form-label small text-muted mb-1">Repuesto</label>
                            <select name="producto_id" class="form-select form-select-sm" required>
                                <option value="">-- Seleccionar repuesto --</option>
                                <?php foreach ($productosActivos as $pa): ?>
                                    <option value="<?= $pa['id'] ?>">
                                        <?= e($pa['nombre']) ?> (Quedan: <?= $pa['stock_actual'] ?> | <?= formatMoney($pa['precio_venta']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small text-muted mb-1">Cantidad</label>
                            <input type="number" name="cantidad" class="form-control form-control-sm" min="1" value="1" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <button type="submit" class="btn btn-primary-custom btn-sm w-100">
                                <i class="fa-solid fa-plus me-1"></i> Agregar
                            </button>
                        </div>
                    </div>
                </form>

                <?php if (empty($repuestosOrden)): ?>
                    <p class="text-muted small text-center my-3">No se han usado repuestos en esta orden.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>REPUESTO</th>
                                    <th class="text-center">CANT.</th>
                                    <th class="text-end">PRECIO</th>
                                    <th class="text-end">SUBTOTAL</th>
                                    <th class="action-col"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($repuestosOrden as $ro): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark small"><?= e($ro['producto_nombre']) ?></div>
                                            <small class="text-muted">SKU: <?= e($ro['codigo_sku']) ?></small>
                                        </td>
                                        <td class="text-center fw-bold"><?= $ro['cantidad'] ?></td>
                                        <td class="text-end small"><?= formatMoney($ro['precio_unitario']) ?></td>
                                        <td class="text-end fw-bold small text-dark"><?= formatMoney($ro['subtotal']) ?></td>
                                        <td class="text-center">
                                            <form method="POST" action="<?= url('modules/orden_detalle.php?id=' . $orden['id']) ?>" onsubmit="return confirm('¿Quitar este repuesto? Las unidades volverán al inventario.');">
                                                <input type="hidden" name="action" value="remove_part">
                                                <input type="hidden" name="repuesto_item_id" value="<?= $ro['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm border-0 py-0 px-1" title="Quitar">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="3" class="fw-bold text-end small">Subtotal Repuestos:</td>
                                    <td class="fw-bold text-end text-danger small"><?= formatMoney($totalRepuestosActual) ?></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Columna Derecha: Cobro y Cierre -->
    <div class="col-12 col-lg-5">
        <div class="card card-custom border-0 shadow-sm mb-4 card-accent-top">
            <div class="card-header bg-dark text-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="fa-solid fa-cash-register text-danger me-2"></i> Cobro y Entrega
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="bg-light p-3 rounded-3 mb-4 border">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Presupuesto inicial estimado:</span>
                        <span class="text-muted fw-semibold"><?= formatMoney($orden['costo_mano_obra_estimado']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Repuestos usados:</span>
                        <span class="text-dark fw-bold"><?= formatMoney($totalRepuestosActual) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-secondary">Mano de obra final:</span>
                        <span class="text-dark fw-bold"><?= formatMoney($manoObraActual) ?></span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark fs-6">TOTAL A COBRAR:</span>
                        <span class="fw-bold fs-4 text-danger"><?= formatMoney($totalGeneralActual) ?></span>
                    </div>
                </div>

                <form method="POST" action="<?= url('modules/orden_detalle.php?id=' . $orden['id']) ?>" onsubmit="return confirm('¿Confirmar cobro y entrega? Se guardará en la caja.');">
                    <input type="hidden" name="action" value="finalize_order">

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">
                            Confirmar o Ajustar Mano de Obra ($): <span class="text-danger">*</span>
                        </label>
                        <p class="text-muted fs-xs">
                            El presupuesto estimado fue de <strong><?= formatMoney($orden['costo_mano_obra_estimado']) ?></strong>. Confirma si quedó igual o si varió.
                        </p>
                        <div class="input-group">
                            <span class="input-group-text bg-white fw-bold text-danger"><?= APP_CURRENCY ?></span>
                            <input type="number" step="0.01" name="costo_mano_obra_final" class="form-control form-control-lg fw-bold" value="<?= $manoObraActual > 0 ? $manoObraActual : $orden['costo_mano_obra_estimado'] ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Forma de Pago <span class="text-danger">*</span></label>
                        <select name="metodo_pago" class="form-select" required>
                            <?php foreach (METODOS_PAGO as $key => $label): ?>
                                <option value="<?= $key ?>" <?= ($orden['metodo_pago'] === $key || ($orden['metodo_pago'] === 'pendiente' && $key === 'efectivo')) ? 'selected' : '' ?>>
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold text-dark">Resumen para el Ticket</label>
                        <input type="text" name="trabajos_realizados_cierre" class="form-control" placeholder="Ej. Cambio de aceite y frenos" value="<?= e($orden['trabajos_realizados']) ?>">
                    </div>

                    <?php if ($orden['estado'] === 'entregado'): ?>
                        <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success small mb-3">
                            <i class="fa-solid fa-circle-check me-1"></i> Esta orden ya fue entregada y cobrada.
                        </div>
                        <button type="submit" class="btn btn-dark-custom w-100">
                            <i class="fa-solid fa-rotate me-1"></i> Actualizar Cobro
                        </button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary-custom btn-lg w-100 shadow">
                            <i class="fa-solid fa-circle-check me-2"></i> Terminar Trabajo y Cobrar
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
