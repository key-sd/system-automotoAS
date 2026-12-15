<?php
// Comprobante de servicio e impresión de ticket
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$pdo = getDBConnection();
$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    die("Orden no válida.");
}

$stmt = $pdo->prepare("
    SELECT o.*, 
           v.marca, v.modelo, v.anio, v.placa, v.color, v.cilindraje, v.vin_chasis,
           c.nombre AS cliente_nombre, c.telefono AS cliente_telefono, c.documento_numero, c.direccion AS cliente_direccion
    FROM ordenes_trabajo o
    JOIN vehiculos v ON o.vehiculo_id = v.id
    JOIN clientes c ON o.cliente_id = c.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$orden = $stmt->fetch();

if (!$orden) {
    die("Orden no encontrada.");
}

$stmtConfig = $pdo->query("SELECT * FROM configuracion LIMIT 1");
$config = $stmtConfig->fetch();

$stmtRep = $pdo->prepare("
    SELECT r.*, p.codigo_sku, p.nombre AS producto_nombre 
    FROM orden_repuestos r
    JOIN productos p ON r.producto_id = p.id
    WHERE r.orden_id = ?
");
$stmtRep->execute([$orderId]);
$repuestos = $stmtRep->fetchAll();

$manoObra = ($orden['costo_mano_obra_final'] > 0) ? $orden['costo_mano_obra_final'] : $orden['costo_mano_obra_estimado'];
$total = (float)$orden['total_general'] > 0 ? (float)$orden['total_general'] : ((float)$manoObra + (float)$orden['total_repuestos']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0D0D0D">
    <title>Ticket - <?= e($orden['codigo_orden']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>?v=2">
    <link rel="icon" type="image/png" sizes="180x180" href="<?= asset('img/favicon.png') ?>?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('css/ticket.css') ?>?v=2">
</head>
<body>

<div class="container">
    <div class="text-center my-4 no-print">
        <button onclick="window.print()" class="btn btn-primary-custom btn-lg me-2">
            <i class="fa-solid fa-print me-1"></i> Imprimir
        </button>
        <button onclick="window.close()" class="btn btn-outline-secondary btn-lg">
            Cerrar
        </button>
    </div>

    <div class="ticket-card">
        <!-- Taller -->
        <div class="header-brand d-flex justify-content-between align-items-start">
            <div>
                <h3 class="fw-bold mb-1 text-dark">
                    <i class="fa-solid fa-motorcycle text-danger"></i> <?= e($config['nombre_taller']) ?>
                </h3>
                <p class="text-secondary small mb-1"><?= e($config['lema']) ?></p>
                <div class="small text-muted">
                    <div><strong>NIT:</strong> <?= e($config['ruc_nit']) ?> | <strong>Tel:</strong> <?= e($config['telefono']) ?></div>
                    <div><strong>Dirección:</strong> <?= e($config['direccion']) ?></div>
                </div>
            </div>
            <div class="text-end">
                <span class="badge fs-6 mb-1 text-white ticket-badge-title">COMPROBANTE</span>
                <h4 class="fw-bold text-dark font-monospace mb-0"><?= e($orden['codigo_orden']) ?></h4>
                <div class="text-muted small mt-1"><?= formatDate($orden['fecha_ingreso'], true) ?></div>
            </div>
        </div>

        <!-- Cliente y Moto -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6">
                <div class="p-3 bg-light rounded border">
                    <h6 class="fw-bold text-dark mb-2 border-bottom pb-1 fs-6">
                        <i class="fa-solid fa-user me-1 text-danger"></i> CLIENTE
                    </h6>
                    <div class="small">
                        <div><strong>Nombre:</strong> <?= e($orden['cliente_nombre']) ?></div>
                        <div><strong>Teléfono:</strong> <?= e($orden['cliente_telefono']) ?></div>
                        <div><strong>DUI:</strong> <?= e($orden['documento_numero'] ?: 'N/A') ?></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6">
                <div class="p-3 bg-light rounded border">
                    <h6 class="fw-bold text-dark mb-2 border-bottom pb-1 fs-6">
                        <i class="fa-solid fa-motorcycle me-1 text-danger"></i> MOTOCICLETA
                    </h6>
                    <div class="small">
                        <div><strong>Moto:</strong> <?= e($orden['marca']) ?> <?= e($orden['modelo']) ?> (<?= e($orden['anio'] ?: 'N/A') ?>)</div>
                        <div><strong>Placa:</strong> <span class="badge bg-dark font-monospace"><?= e($orden['placa']) ?></span></div>
                        <div><strong>Kilometraje:</strong> <?= number_format($orden['kilometraje_ingreso']) ?> km</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Trabajos -->
        <div class="mb-4 small">
            <div class="mb-2">
                <strong>Motivo / Falla:</strong>
                <p class="mb-0 text-muted p-2 bg-light rounded border"><?= nl2br(e($orden['falla_reportada'])) ?></p>
            </div>
            <?php if ($orden['trabajos_realizados']): ?>
                <div class="mb-2">
                    <strong>Trabajos Realizados:</strong>
                    <p class="mb-0 text-dark p-2 bg-light rounded border"><?= nl2br(e($orden['trabajos_realizados'])) ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Repuestos -->
        <h6 class="fw-bold text-dark mb-2 fs-6">
            <i class="fa-solid fa-boxes-packing text-danger me-1"></i> DETALLE DE REPUESTOS
        </h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm table-items mb-0">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>DESCRIPCIÓN</th>
                        <th class="text-center">CANT.</th>
                        <th class="text-end">PRECIO</th>
                        <th class="text-end">SUBTOTAL</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php if (empty($repuestos)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-2 text-muted">Solo mano de obra (sin repuestos adicionales).</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($repuestos as $r): ?>
                            <tr>
                                <td class="font-monospace"><?= e($r['codigo_sku']) ?></td>
                                <td><?= e($r['producto_nombre']) ?></td>
                                <td class="text-center fw-bold"><?= $r['cantidad'] ?></td>
                                <td class="text-end"><?= formatMoney($r['precio_unitario']) ?></td>
                                <td class="text-end fw-bold"><?= formatMoney($r['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Totales -->
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-7 small">
                <div class="p-3 bg-light rounded border">
                    <div><strong>Forma de Pago:</strong> <?= ucfirst(e($orden['metodo_pago'] ?: 'Efectivo')) ?></div>
                    <div><strong>Mecánico:</strong> <?= e($orden['mecanico_responsable'] ?: 'Taller') ?></div>
                    <div class="mt-2 text-muted fs-xs">
                        <?= e($config['mensaje_ticket']) ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-5">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Repuestos:</span>
                        <span><?= formatMoney($orden['total_repuestos']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span>Mano de Obra:</span>
                        <span><?= formatMoney($manoObra) ?></span>
                    </div>
                    <hr class="my-1">
                    <div class="d-flex justify-content-between fw-bold fs-5 ticket-total-text">
                        <span>TOTAL:</span>
                        <span><?= formatMoney($total) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Firmas -->
        <div class="row g-4 mt-4 pt-3 text-center small">
            <div class="col-6">
                <div class="signature-line">
                    <strong>Firma del Taller</strong>
                </div>
            </div>
            <div class="col-6">
                <div class="signature-line">
                    <strong>Firma del Cliente</strong>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
