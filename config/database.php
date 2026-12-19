<?php
// Conexión PDO con detección automática de entorno (Local XAMPP vs InfinityFree)
require_once __DIR__ . '/app.php';

if (IS_LOCAL) {
    // Entorno local (XAMPP)
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'db_automoto');
} else {
    // Entorno web (InfinityFree) -> reemplaza estos 4 datos con los de tu panel de InfinityFree
    define('DB_HOST', 'sql204.infinityfree.com');
    define('DB_USER', 'if0_43705452');
    define('DB_PASS', 'keysd794');
    define('DB_NAME', 'if0_43705452_db_automoto');
}

function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                $options
            );
        } catch (PDOException $e) {
            // Solo en local (XAMPP) intenta crear la BD automáticamente si aún no existe
            if (IS_LOCAL) {
                try {
                    $rootPdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
                    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

                    $pdo = new PDO(
                        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                        DB_USER,
                        DB_PASS,
                        $options
                    );

                    $sqlFile = __DIR__ . '/../database/schema.sql';
                    if (file_exists($sqlFile)) {
                        $pdo->exec(file_get_contents($sqlFile));
                    }
                    return $pdo;
                } catch (PDOException $e2) {
                    $e = $e2;
                }
            }

            http_response_code(500);
            $msg = IS_LOCAL
                ? "No se pudo conectar a MySQL local. Verifica que MySQL esté iniciado en XAMPP. Detalle: " . $e->getMessage()
                : "No se pudo conectar a la base de datos en el servidor. Verifica las credenciales de InfinityFree en config/database.php.";
            die(htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'));
        }
    }

    return $pdo;
}
