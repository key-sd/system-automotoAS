<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$nombreCliente = trim($_POST['nombre_cliente'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$motoDesc = trim($_POST['moto_descripcion'] ?? '');
$placa = strtoupper(trim($_POST['placa'] ?? ''));
$fechaHora = trim($_POST['fecha_hora'] ?? '');
$motivo = trim($_POST['motivo_servicio'] ?? '');
$notas = trim($_POST['notas'] ?? '');
$clienteId = !empty($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
$vehiculoId = !empty($_POST['vehiculo_id']) ? (int)$_POST['vehiculo_id'] : null;

if (empty($nombreCliente) || empty($fechaHora) || empty($motivo)) {
    echo json_encode(['success' => false, 'error' => 'Por favor completa el nombre del cliente, fecha/hora y el motivo del servicio.']);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        INSERT INTO citas_agenda 
        (cliente_id, vehiculo_id, nombre_cliente, telefono, moto_descripcion, placa, fecha_hora, motivo_servicio, notas, estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'agendada')
    ");
    $stmt->execute([
        $clienteId,
        $vehiculoId,
        $nombreCliente,
        $telefono,
        $motoDesc,
        $placa,
        $fechaHora,
        $motivo,
        $notas
    ]);

    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
