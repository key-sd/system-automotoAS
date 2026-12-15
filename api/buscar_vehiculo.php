<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

if (!isLoggedIn()) {
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$clienteId = isset($_GET['cliente_id']) ? (int)$_GET['cliente_id'] : 0;
$q = trim($_GET['q'] ?? '');

try {
    $pdo = getDBConnection();
    
    if ($clienteId > 0) {
        $stmt = $pdo->prepare("
            SELECT v.*, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono
            FROM vehiculos v
            JOIN clientes c ON v.cliente_id = c.id
            WHERE v.cliente_id = ?
            ORDER BY v.marca, v.modelo
        ");
        $stmt->execute([$clienteId]);
    } else if (!empty($q)) {
        $stmt = $pdo->prepare("
            SELECT v.*, c.nombre AS cliente_nombre, c.telefono AS cliente_telefono
            FROM vehiculos v
            JOIN clientes c ON v.cliente_id = c.id
            WHERE v.placa LIKE ? OR v.marca LIKE ? OR v.modelo LIKE ? OR c.nombre LIKE ?
            ORDER BY v.placa ASC
            LIMIT 15
        ");
        $term = "%$q%";
        $stmt->execute([$term, $term, $term, $term]);
    } else {
        echo json_encode([]);
        exit;
    }

    $vehiculos = $stmt->fetchAll();
    echo json_encode($vehiculos);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
