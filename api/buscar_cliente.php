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
if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT id, nombre, telefono, email, documento_numero, direccion 
        FROM clientes 
        WHERE nombre LIKE ? OR telefono LIKE ? OR documento_numero LIKE ?
        ORDER BY nombre ASC 
        LIMIT 10
    ");
    $term = "%$q%";
    $stmt->execute([$term, $term, $term]);
    $clientes = $stmt->fetchAll();

    echo json_encode($clientes);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
