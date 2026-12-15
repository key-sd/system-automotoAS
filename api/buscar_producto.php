<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

if (!isLoggedIn()) {
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$q = trim($_GET['q'] ?? '');

try {
    $pdo = getDBConnection();
    
    if (!empty($q)) {
        $stmt = $pdo->prepare("
            SELECT id, codigo_sku, nombre, categoria, stock_actual, precio_compra, precio_venta
            FROM productos
            WHERE estado = 'activo' AND (nombre LIKE ? OR codigo_sku LIKE ? OR categoria LIKE ?)
            ORDER BY nombre ASC
            LIMIT 20
        ");
        $term = "%$q%";
        $stmt->execute([$term, $term, $term]);
    } else {
        $stmt = $pdo->query("
            SELECT id, codigo_sku, nombre, categoria, stock_actual, precio_compra, precio_venta
            FROM productos
            WHERE estado = 'activo'
            ORDER BY nombre ASC
            LIMIT 20
        ");
    }

    $productos = $stmt->fetchAll();
    echo json_encode($productos);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
