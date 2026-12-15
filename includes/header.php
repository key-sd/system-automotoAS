<?php
// Cabecera común del sistema
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

$flash = getFlash();
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0D0D0D">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' | ' : '' ?><?= APP_NAME ?></title>

    <!-- Logo en la pestaña del navegador -->
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/favicon.svg') ?>?v=2">
    <link rel="icon" type="image/png" sizes="180x180" href="<?= asset('img/favicon.png') ?>?v=2">
    <link rel="apple-touch-icon" href="<?= asset('img/favicon.png') ?>?v=2">
    
    <!-- Tipografía legible para web y móvil -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Framework y librerías CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.7/dist/sweetalert2.min.css">
    
    <!-- Estilos propios y responsivos -->
    <link rel="stylesheet" href="<?= asset('css/custom.css') ?>?v=3">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>?v=3">
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<div class="app-wrapper">
