<?php
/**
 * Conexión directa a la Base de Datos con PDO
 * AutoMoto AS - El Salvador
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'automoto_db');

function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        try {
            // Conexión directa a la base de datos de phpMyAdmin
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ]);
        } catch (PDOException $e) {
            // Si la base de datos 'automoto_db' aún no existe en phpMyAdmin, la crea automáticamente sin redirigir
            try {
                $rootPdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
                $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                
                $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]);

                $sqlFile = __DIR__ . '/../database/schema.sql';
                if (file_exists($sqlFile)) {
                    $pdo->exec(file_get_contents($sqlFile));
                }
            } catch (PDOException $e2) {
                die("<div style='font-family:sans-serif;padding:25px;background:#111;color:#fff;border-left:4px solid #b10218;'>
                    <h3 style='color:#c90f27;margin-top:0;'>Error de conexión con MySQL</h3>
                    <p>No se pudo conectar a MySQL. Asegúrate de tener iniciado <strong>MySQL en XAMPP</strong>.</p>
                    <small style='color:#888;'>Detalle: " . htmlspecialchars($e2->getMessage()) . "</small>
                </div>");
            }
        }
    }

    return $pdo;
}
