-- ==========================================================
-- SCRIPT DE INICIALIZACIÓN DE BASE DE DATOS (01_schema.sql)
-- Base de Datos: tiendita_db
-- ==========================================================

-- 1. Desactivar temporalmente la verificación de claves foráneas para asegurar la limpieza
SET FOREIGN_KEY_CHECKS = 0;

-- 2. Eliminar tablas existentes (si las hubiera) para un inicio limpio
DROP TABLE IF EXISTS Detalle_Venta;
DROP TABLE IF EXISTS Ventas;
DROP TABLE IF EXISTS Productos;
DROP TABLE IF EXISTS Usuarios;

-- 3. Crear la tabla Usuarios
CREATE TABLE Usuarios (
    usuario_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_usuario VARCHAR(50) NOT NULL UNIQUE,
    clave_acceso VARCHAR(255) NOT NULL, -- Se recomienda almacenar un hash de la contraseña
    rol ENUM('Admin', 'Vendedor') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Crear la tabla Productos
CREATE TABLE Productos (
    producto_id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    precio DECIMAL(10, 2) NOT NULL, -- Precio de venta al público
    stock INT NOT NULL, -- Cantidad disponible
    codigo_barra VARCHAR(50) UNIQUE -- Para búsquedas rápidas en el POS
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Crear la tabla Ventas (Encabezado de la transacción)
CREATE TABLE Ventas (
    venta_id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    usuario_id INT, -- Quién realizó la venta
    FOREIGN KEY (usuario_id) REFERENCES Usuarios(usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Crear la tabla Detalle_Venta (Ítems vendidos en cada transacción)
CREATE TABLE Detalle_Venta (
    detalle_id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario_vendido DECIMAL(10, 2) NOT NULL, -- Precio al momento de la venta
    FOREIGN KEY (venta_id) REFERENCES Ventas(venta_id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES Productos(producto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==========================================================
-- DATOS DE PRUEBA
-- ==========================================================

-- A. Insertar Usuarios
INSERT INTO Usuarios (usuario_id, nombre_usuario, clave_acceso, rol) VALUES 
(1, 'vendedor1', 'hash_ejemplo_v1', 'Vendedor'),
(2, 'admin_tienda', 'hash_ejemplo_a1', 'Admin');

-- B. Insertar Productos (Inventario inicial)
INSERT INTO Productos (nombre, precio, stock, codigo_barra) VALUES
('Refresco de Cola 600ml', 15.00, 50, '7501000001'),
('Bolsa de Papas Fritas', 12.50, 30, '7502000002'),
('Caja de Leche 1L', 25.00, 20, '7503000003'),
('Huevo por pieza', 3.00, 100, '7504000004'),
('Pan Blanco Rebanado', 35.00, 15, '7505000005');

-- C. Insertar Venta de Ejemplo (Simulación de una transacción)
-- Esto verifica que las tablas de ventas funcionen.
INSERT INTO Ventas (venta_id, fecha, total, usuario_id) 
VALUES (1, NOW(), 55.00, 1);

-- D. Insertar Detalle de la Venta (Venta ID 1)
INSERT INTO Detalle_Venta (venta_id, producto_id, cantidad, precio_unitario_vendido) VALUES
(1, 1, 1, 15.00),  -- 1 Refresco
(1, 2, 2, 12.50),  -- 2 Papas
(1, 4, 5, 3.00);   -- 5 Huevos

-- E. Ajuste de stock post-venta (si no se usa la aplicación, se haría manualmente aquí)
-- El sistema PHP lo hará automáticamente al ejecutar la transacción
UPDATE Productos SET stock = stock - 1 WHERE producto_id = 1; -- 49
UPDATE Productos SET stock = stock - 2 WHERE producto_id = 2; -- 28
UPDATE Productos SET stock = stock - 5 WHERE producto_id = 4; -- 95

-- 7. Reactivar la verificación de claves foráneas
SET FOREIGN_KEY_CHECKS = 1;
