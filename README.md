# 🏍️ AutoMoto AS - Taller de Motocicletas (El Salvador)

Sistema web de gestión para taller de motos en El Salvador (Precios en Dólares USD - `$`).

---

## 📂 Estructura del Proyecto

* **`index.php`**: Panel Principal (único archivo en la raíz).
* **`modules/`**: Todos los módulos de gestión (agenda, clientes, motos, órdenes, inventario, caja).
* **`database/schema.sql`**: Archivo SQL para importar en phpMyAdmin.
* **`config/database.php`**: Conexión directa a MySQL (`automoto_db` en `localhost`).
* **`includes/`**: Componentes visuales (header, sidebar, topbar, footer).
* **`assets/`**: Estilos con la paleta oficial (#0D0D0D, #B10218, #C90F27) y scripts.

---

## 🗄️ Base de Datos en phpMyAdmin

La conexión es directa a:
* **Host:** `localhost`
* **Base de datos:** `automoto_db`
* **Usuario:** `root`
* **Contraseña:** *(vacía por defecto en XAMPP)*

Si necesitas importar o restablecer la base de datos:
1. Abre **phpMyAdmin**: [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/)
2. Importa el archivo: `database/schema.sql`
