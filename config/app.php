<?php
// Configuración general del sistema - AutoMoto AS (El Salvador)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Zona horaria de El Salvador
date_default_timezone_set('America/El_Salvador');

// Detectar si estamos en entorno local (XAMPP / red local) o en hosting web
$hostActual = $_SERVER['HTTP_HOST'] ?? 'localhost';
$hostSinPuerto = strtolower(explode(':', $hostActual)[0]);
$esLocal = (
    PHP_SAPI === 'cli' ||
    in_array($hostSinPuerto, ['localhost', '127.0.0.1', '::1'], true) ||
    preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $hostSinPuerto) === 1
);
define('IS_LOCAL', $esLocal);

// Calcular ruta base automáticamente (sirve tanto en /system-automotoAS/ en XAMPP como en / en InfinityFree)
$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$projectRoot = realpath(dirname(__DIR__));
$baseUrl = IS_LOCAL ? '/system-automotoAS/' : '/';

if ($docRoot && $projectRoot) {
    $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
    $projectRootNorm = rtrim(str_replace('\\', '/', $projectRoot), '/');

    if (stripos($projectRootNorm, $docRootNorm) === 0) {
        $subCarpeta = trim(substr($projectRootNorm, strlen($docRootNorm)), '/');
        $baseUrl = $subCarpeta === '' ? '/' : '/' . $subCarpeta . '/';
    }
}
define('BASE_URL', $baseUrl);

// Datos del taller
define('APP_NAME', 'AutoMoto AS');
define('APP_TAGLINE', 'Taller de Motos');
define('APP_VERSION', '1.1.0');

// Moneda oficial de El Salvador: Dólar estadounidense ($)
define('APP_CURRENCY', '$');

// Estados de las órdenes de trabajo
define('ESTADOS_ORDEN', [
    'pendiente'          => ['label' => 'Pendiente',           'badge' => 'warning',   'icon' => 'fa-clock'],
    'en_diagnostico'     => ['label' => 'En Diagnóstico',      'badge' => 'info',      'icon' => 'fa-stethoscope'],
    'en_reparacion'      => ['label' => 'En Reparación',       'badge' => 'primary',   'icon' => 'fa-wrench'],
    'esperando_repuesto' => ['label' => 'Esperando Repuesto',  'badge' => 'secondary', 'icon' => 'fa-boxes-packing'],
    'listo'              => ['label' => 'Listo para Entrega',  'badge' => 'success',   'icon' => 'fa-circle-check'],
    'entregado'          => ['label' => 'Entregado',           'badge' => 'dark',      'icon' => 'fa-flag-checkered'],
    'cancelado'          => ['label' => 'Cancelado',           'badge' => 'danger',    'icon' => 'fa-ban'],
]);

// Categorías de repuestos
define('CATEGORIAS_REPUESTOS', [
    'Lubricantes y Aceites',
    'Frenos',
    'Filtros',
    'Eléctrico y Baterías',
    'Transmisión y Cadenas',
    'Llantas y Neumáticos',
    'Motor',
    'Suspensión',
    'Químicos y Limpieza',
    'Accesorios',
    'Varios'
]);

// Formas de pago
define('METODOS_PAGO', [
    'efectivo'      => 'Efectivo',
    'transferencia' => 'Transferencia Bancaria / Chivo',
    'tarjeta'       => 'Tarjeta Débito/Crédito'
]);
