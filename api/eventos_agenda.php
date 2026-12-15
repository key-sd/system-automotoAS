<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

$events = [];

try {
    $pdo = getDBConnection();

    // 1. Citas de la agenda
    $stmtCitas = $pdo->query("
        SELECT id, nombre_cliente, telefono, moto_descripcion, placa, fecha_hora, motivo_servicio, estado
        FROM citas_agenda
        WHERE estado != 'cancelada'
    ");
    $citas = $stmtCitas->fetchAll();

    foreach ($citas as $c) {
        $events[] = [
            'id' => 'cita_' . $c['id'],
            'title' => '🏍️ ' . $c['nombre_cliente'] . ' (' . ($c['placa'] ?: $c['moto_descripcion']) . ')',
            'start' => $c['fecha_hora'],
            'backgroundColor' => '#B10218',
            'borderColor' => '#6D0B1A',
            'textColor' => '#ffffff',
            'extendedProps' => [
                'tipo' => 'cita',
                'cita_id' => $c['id'],
                'cliente' => $c['nombre_cliente'],
                'telefono' => $c['telefono'],
                'moto' => $c['moto_descripcion'],
                'placa' => $c['placa'],
                'motivo' => $c['motivo_servicio'],
                'estado' => $c['estado']
            ]
        ];
    }

    // 2. Órdenes de trabajo activas
    $stmtOrdenes = $pdo->query("
        SELECT o.id, o.codigo_orden, o.fecha_estimada_entrega, o.estado, v.marca, v.modelo, v.placa, c.nombre AS cliente_nombre
        FROM ordenes_trabajo o
        JOIN vehiculos v ON o.vehiculo_id = v.id
        JOIN clientes c ON o.cliente_id = c.id
        WHERE o.fecha_estimada_entrega IS NOT NULL AND o.estado NOT IN ('entregado', 'cancelado')
    ");
    $ordenes = $stmtOrdenes->fetchAll();

    foreach ($ordenes as $o) {
        $events[] = [
            'id' => 'orden_' . $o['id'],
            'title' => '⏳ Entrega: ' . $o['codigo_orden'] . ' - ' . $o['marca'] . ' ' . $o['modelo'] . ' (' . $o['placa'] . ')',
            'start' => $o['fecha_estimada_entrega'],
            'backgroundColor' => '#0D0D0D',
            'borderColor' => '#C90F27',
            'textColor' => '#ffffff',
            'url' => url('modules/orden_detalle.php?id=' . $o['id']),
            'extendedProps' => [
                'tipo' => 'orden',
                'orden_id' => $o['id'],
                'codigo' => $o['codigo_orden'],
                'cliente' => $o['cliente_nombre'],
                'estado' => $o['estado']
            ]
        ];
    }

    echo json_encode($events);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
