CREATE DATABASE IF NOT EXISTS `automoto_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `automoto_db`;

-- Configuración general del taller
CREATE TABLE IF NOT EXISTS `configuracion` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre_taller` VARCHAR(120) NOT NULL DEFAULT 'AutoMoto AS',
    `lema` VARCHAR(255) DEFAULT 'Mantenimiento y Reparación de Motos',
    `ruc_nit` VARCHAR(50) DEFAULT 'NIT: 0614-120590-102-1',
    `telefono` VARCHAR(30) DEFAULT '+503 7890-1234',
    `email` VARCHAR(100) DEFAULT 'taller@automotoas.com',
    `direccion` VARCHAR(255) DEFAULT 'San Salvador, El Salvador',
    `moneda` VARCHAR(10) DEFAULT '$',
    `mensaje_ticket` TEXT DEFAULT 'Gracias por su preferencia. Garantía de 30 días en servicio mecánico.',
    `logo_url` VARCHAR(255) DEFAULT 'assets/img/logo.png',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Usuarios del sistema
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `usuario` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `rol` ENUM('admin', 'mecanico') DEFAULT 'admin',
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Clientes
CREATE TABLE IF NOT EXISTS `clientes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(120) NOT NULL,
    `telefono` VARCHAR(30) NOT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `documento_tipo` VARCHAR(30) DEFAULT 'DUI',
    `documento_numero` VARCHAR(40) DEFAULT NULL,
    `direccion` VARCHAR(255) DEFAULT NULL,
    `notas` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_cliente_telefono` (`telefono`),
    INDEX `idx_cliente_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Motocicletas
CREATE TABLE IF NOT EXISTS `vehiculos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `cliente_id` INT NOT NULL,
    `marca` VARCHAR(60) NOT NULL,
    `modelo` VARCHAR(80) NOT NULL,
    `anio` INT DEFAULT NULL,
    `placa` VARCHAR(30) NOT NULL UNIQUE,
    `color` VARCHAR(40) DEFAULT NULL,
    `cilindraje` VARCHAR(30) DEFAULT NULL,
    `vin_chasis` VARCHAR(60) DEFAULT NULL,
    `numero_motor` VARCHAR(60) DEFAULT NULL,
    `notas_generales` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_vehiculo_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
    INDEX `idx_vehiculo_placa` (`placa`),
    INDEX `idx_vehiculo_marca_mod` (`marca`, `modelo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inventario de repuestos y productos
CREATE TABLE IF NOT EXISTS `productos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `codigo_sku` VARCHAR(50) NOT NULL UNIQUE,
    `nombre` VARCHAR(150) NOT NULL,
    `descripcion` TEXT DEFAULT NULL,
    `categoria` VARCHAR(60) NOT NULL DEFAULT 'Varios',
    `stock_actual` INT NOT NULL DEFAULT 0,
    `stock_minimo` INT NOT NULL DEFAULT 3,
    `precio_compra` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `precio_venta` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `estado` ENUM('activo', 'inactivo') DEFAULT 'activo',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_prod_sku` (`codigo_sku`),
    INDEX `idx_prod_categoria` (`categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Órdenes de trabajo
CREATE TABLE IF NOT EXISTS `ordenes_trabajo` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `codigo_orden` VARCHAR(30) NOT NULL UNIQUE,
    `vehiculo_id` INT NOT NULL,
    `cliente_id` INT NOT NULL,
    `fecha_ingreso` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_estimada_entrega` DATETIME DEFAULT NULL,
    `fecha_terminado` DATETIME DEFAULT NULL,
    `kilometraje_ingreso` INT DEFAULT 0,
    `nivel_combustible` VARCHAR(30) DEFAULT '1/2',
    `falla_reportada` TEXT NOT NULL,
    `diagnostico` TEXT DEFAULT NULL,
    `trabajos_realizados` TEXT DEFAULT NULL,
    `observaciones_ingreso` TEXT DEFAULT NULL,
    `costo_mano_obra_estimado` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `costo_mano_obra_final` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_repuestos` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_general` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `estado` ENUM('pendiente', 'en_diagnostico', 'en_reparacion', 'esperando_repuesto', 'listo', 'entregado', 'cancelado') DEFAULT 'pendiente',
    `metodo_pago` ENUM('pendiente', 'efectivo', 'transferencia', 'tarjeta', 'mixto') DEFAULT 'pendiente',
    `mecanico_responsable` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_orden_vehiculo` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_orden_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
    INDEX `idx_orden_estado` (`estado`),
    INDEX `idx_orden_fecha_ingreso` (`fecha_ingreso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Repuestos utilizados en cada orden
CREATE TABLE IF NOT EXISTS `orden_repuestos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `orden_id` INT NOT NULL,
    `producto_id` INT NOT NULL,
    `cantidad` INT NOT NULL DEFAULT 1,
    `precio_unitario` DECIMAL(10,2) NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_repuesto_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_trabajo` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_repuesto_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Historial de entradas y salidas de inventario
CREATE TABLE IF NOT EXISTS `movimientos_inventario` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `producto_id` INT NOT NULL,
    `orden_id` INT DEFAULT NULL,
    `tipo` ENUM('entrada', 'salida_orden', 'ajuste') NOT NULL,
    `cantidad` INT NOT NULL,
    `stock_anterior` INT NOT NULL,
    `stock_nuevo` INT NOT NULL,
    `motivo` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_mov_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mov_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_trabajo` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Registro de ingresos y caja
CREATE TABLE IF NOT EXISTS `ingresos_caja` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `orden_id` INT DEFAULT NULL,
    `tipo` ENUM('orden_servicio', 'venta_repuesto', 'otro') DEFAULT 'orden_servicio',
    `descripcion` VARCHAR(255) NOT NULL,
    `monto` DECIMAL(10,2) NOT NULL,
    `metodo_pago` ENUM('efectivo', 'transferencia', 'tarjeta', 'mixto') DEFAULT 'efectivo',
    `fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ingreso_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_trabajo` (`id`) ON DELETE SET NULL,
    INDEX `idx_ingreso_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Agenda de citas
CREATE TABLE IF NOT EXISTS `citas_agenda` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `cliente_id` INT DEFAULT NULL,
    `vehiculo_id` INT DEFAULT NULL,
    `nombre_cliente` VARCHAR(120) NOT NULL,
    `telefono` VARCHAR(30) DEFAULT NULL,
    `moto_descripcion` VARCHAR(120) DEFAULT NULL,
    `placa` VARCHAR(30) DEFAULT NULL,
    `fecha_hora` DATETIME NOT NULL,
    `motivo_servicio` VARCHAR(255) NOT NULL,
    `estado` ENUM('agendada', 'en_taller', 'cancelada') DEFAULT 'agendada',
    `notas` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_cita_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_cita_vehiculo` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`id`) ON DELETE SET NULL,
    INDEX `idx_cita_fecha` (`fecha_hora`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==============================================================
-- DATOS BASE Y 1 REGISTRO DE PRUEBA
-- ==============================================================

-- Datos del taller
INSERT INTO `configuracion` (`id`, `nombre_taller`, `lema`, `ruc_nit`, `telefono`, `email`, `direccion`, `moneda`, `mensaje_ticket`)
VALUES (1, 'AutoMoto AS', 'Mantenimiento y Reparación de Motos', 'NIT: 0614-120590-102-1', '+503 7890-1234', 'taller@automotoas.com', 'San Salvador, El Salvador', '$', 'Gracias por su preferencia. Garantía de 30 días en servicio mecánico.')
ON DUPLICATE KEY UPDATE `moneda` = '$';

-- Credenciales del administrador (usuario: admin | clave: admin123)
INSERT INTO `usuarios` (`id`, `nombre`, `usuario`, `password`, `rol`, `activo`)
VALUES (1, 'Administrador', 'admin', '$2y$10$sYsegznBXCSs.K5JIeqlvOklpFflmJObvVZPBLyAEpBrgQbzN8t/m', 'admin', 1)
ON DUPLICATE KEY UPDATE `usuario` = VALUES(`usuario`);

-- 1 Cliente de prueba
INSERT INTO `clientes` (`id`, `nombre`, `telefono`, `email`, `documento_tipo`, `documento_numero`, `direccion`)
VALUES (1, 'Carlos Mendoza', '7812-9844', 'carlos.mendoza@email.com', 'DUI', '04891234-5', 'San Salvador')
ON DUPLICATE KEY UPDATE `nombre` = VALUES(`nombre`);

-- 1 Motocicleta de prueba
INSERT INTO `vehiculos` (`id`, `cliente_id`, `marca`, `modelo`, `anio`, `placa`, `color`, `cilindraje`)
VALUES (1, 1, 'Yamaha', 'MT-03', 2022, 'M 489-123', 'Negro / Rojo', '321cc')
ON DUPLICATE KEY UPDATE `placa` = VALUES(`placa`);

-- 1 Orden de trabajo de prueba
INSERT INTO `ordenes_trabajo` (`id`, `codigo_orden`, `vehiculo_id`, `cliente_id`, `fecha_ingreso`, `fecha_estimada_entrega`, `kilometraje_ingreso`, `nivel_combustible`, `falla_reportada`, `diagnostico`, `trabajos_realizados`, `costo_mano_obra_estimado`, `costo_mano_obra_final`, `total_repuestos`, `total_general`, `estado`, `metodo_pago`, `mecanico_responsable`)
VALUES (1, 'OT-2026-0001', 1, 1, NOW(), DATE_ADD(NOW(), INTERVAL 1 DAY), 14200, '1/2', 'Mantenimiento general y revisión de frenos', 'Pendiente de revisión completa', '', 15.00, 0.00, 0.00, 15.00, 'en_reparacion', 'pendiente', 'Taller')
ON DUPLICATE KEY UPDATE `codigo_orden` = VALUES(`codigo_orden`);
