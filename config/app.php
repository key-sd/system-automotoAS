<?php
/**
 * Configuraciones Generales
 * AutoMoto AS - El Salvador
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Zona Horaria El Salvador
date_default_timezone_set('America/El_Salvador');

// Ruta Base Web
define('BASE_URL', '/system-automotoAS/');

// Nombre del Taller
define('APP_NAME', 'AutoMoto AS');
define('APP_TAGLINE', 'Taller de Motos');
define('APP_VERSION', '1.1.0');

// Moneda oficial de El Salvador: DÓLAR ESTADOUNIDENSE ($)
define('APP_CURRENCY', '$');

// Estados de las Órdenes de Trabajo
define('ESTADOS_ORDEN', [
    'pendiente'          => ['label' => 'Pendiente',           'badge' => 'warning', 'icon' => 'fa-clock'],
    'en_diagnostico'     => ['label' => 'En Diagnóstico',      'badge' => 'info',    'icon' => 'fa-stethoscope'],
    'en_reparacion'      => ['label' => 'En Reparación',       'badge' => 'primary', 'icon' => 'fa-wrench'],
    'esperando_repuesto' => ['label' => 'Esperando Repuesto',  'badge' => 'secondary','icon' => 'fa-boxes-packing'],
    'listo'              => ['label' => 'Listo para Entrega',  'badge' => 'success', 'icon' => 'fa-circle-check'],
    'entregado'          => ['label' => 'Entregado',           'badge' => 'dark',    'icon' => 'fa-flag-checkered'],
    'cancelado'          => ['label' => 'Cancelado',           'badge' => 'danger',  'icon' => 'fa-ban'],
]);

// Categorías de Repuestos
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

// Métodos de Pago
define('METODOS_PAGO', [
    'efectivo'      => 'Efectivo',
    'transferencia' => 'Transferencia Bancaria / Chivo',
    'tarjeta'       => 'Tarjeta Débito/Crédito'
]);
