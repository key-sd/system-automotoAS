<?php
/**
 * Funciones y Helpers
 * AutoMoto AS - El Salvador
 */

require_once __DIR__ . '/app.php';

/**
 * Generador de URLs absolutas relativas a la app
 */
function url($path = '') {
    return BASE_URL . ltrim($path, '/');
}

function asset($path = '') {
    return BASE_URL . 'assets/' . ltrim($path, '/');
}

/**
 * Sanitizar texto
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Formato de moneda en Dólares ($)
 */
function formatMoney($amount) {
    return '$' . number_format((float)($amount ?? 0), 2, '.', ',');
}

/**
 * Formato de fecha
 */
function formatDate($datetime, $includeTime = false) {
    if (empty($datetime)) return 'N/A';
    $time = strtotime($datetime);
    if (!$time) return 'N/A';

    $months = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'
    ];

    $d = date('d', $time);
    $m = $months[(int)date('m', $time)];
    $y = date('Y', $time);

    if ($includeTime) {
        $t = date('g:i A', $time);
        return "$d $m $y, $t";
    }

    return "$d $m $y";
}

/**
 * Badge de estado
 */
function renderStatusBadge($status) {
    $estados = ESTADOS_ORDEN;
    if (!isset($estados[$status])) {
        return '<span class="badge bg-secondary">' . e($status) . '</span>';
    }

    $info = $estados[$status];
    $customClass = 'badge-status-' . $status;
    return '<span class="badge ' . $customClass . '"><i class="fa-solid ' . $info['icon'] . ' me-1"></i> ' . $info['label'] . '</span>';
}

/**
 * Mensajes de Notificación Flash
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Sin autenticación (Acceso directo al sistema solicitado)
 */
function isLoggedIn() {
    return true;
}

function requireLogin() {
    return true;
}

function getCurrentUser() {
    return 'Taller';
}

function getCurrentUserRole() {
    return 'Administrador';
}

/**
 * Generar siguiente código correlativo de orden
 */
function generateOrderCode($pdo) {
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT codigo_orden FROM ordenes_trabajo WHERE codigo_orden LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute(["OT-$year-%"]);
    $last = $stmt->fetchColumn();

    if ($last) {
        $parts = explode('-', $last);
        $num = (int)end($parts) + 1;
    } else {
        $num = 1;
    }

    return sprintf("OT-%s-%04d", $year, $num);
}

/**
 * Recalcular totales de orden
 */
function recalculateOrderTotals($pdo, $orderId) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(subtotal), 0) FROM orden_repuestos WHERE orden_id = ?");
    $stmt->execute([$orderId]);
    $totalRepuestos = (float)$stmt->fetchColumn();

    $stmtOrder = $pdo->prepare("SELECT costo_mano_obra_final, costo_mano_obra_estimado FROM ordenes_trabajo WHERE id = ?");
    $stmtOrder->execute([$orderId]);
    $order = $stmtOrder->fetch();

    if ($order) {
        $manoObra = (float)$order['costo_mano_obra_final'];
        if ($manoObra <= 0) {
            $manoObra = (float)$order['costo_mano_obra_estimado'];
        }
        $totalGeneral = $totalRepuestos + $manoObra;

        $updateStmt = $pdo->prepare("UPDATE ordenes_trabajo SET total_repuestos = ?, total_general = ? WHERE id = ?");
        $updateStmt->execute([$totalRepuestos, $totalGeneral, $orderId]);
    }
}
