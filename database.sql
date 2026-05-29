-- ============================================
-- Halcon OMS - Order Management System
-- Base de datos
-- ============================================

CREATE DATABASE IF NOT EXISTS halcon_oms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE halcon_oms;

-- Roles de usuario
CREATE TABLE roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(200)
);

INSERT INTO roles (nombre, descripcion) VALUES
('admin', 'Administrador del sistema'),
('vendedor', 'Gestión de ventas y clientes'),
('almacen', 'Control de inventario y despacho'),
('repartidor', 'Entrega de pedidos'),
('cliente', 'Portal de cliente');

-- Usuarios
CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rol_id) REFERENCES roles(id)
);

-- Contraseña de todos: password123
INSERT INTO usuarios (nombre, email, password, rol_id) VALUES
('Admin Sistema', 'admin@halcon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Carlos Ventas', 'vendedor@halcon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
('Luis Almacén', 'almacen@halcon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3),
('Pedro Repartidor', 'repartidor@halcon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4),
('Constructora ABC', 'cliente@halcon.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 5);

-- Productos (materiales de construcción)
CREATE TABLE productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    stock INT DEFAULT 0,
    unidad VARCHAR(30) DEFAULT 'pieza',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO productos (nombre, descripcion, precio, stock, unidad) VALUES
('Cemento Portland 50kg', 'Saco de cemento Portland gris', 185.00, 500, 'saco'),
('Varilla 3/8" x 12m', 'Varilla corrugada de acero', 210.00, 300, 'pieza'),
('Block 15x20x40', 'Block de concreto estándar', 12.50, 2000, 'pieza'),
('Grava 3/4"', 'Grava para concreto por tonelada', 750.00, 150, 'tonelada'),
('Arena fina', 'Arena fina para aplanados por m³', 520.00, 80, 'm³'),
('Alambre recocido kg', 'Alambre recocido para amarre', 45.00, 400, 'kg'),
('Tabicón 7x14x28', 'Tabicón rojo de barro', 8.50, 5000, 'pieza'),
('Pintura vinílica 19L', 'Pintura vinílica interior blanca', 890.00, 60, 'cubeta');

-- Órdenes
CREATE TABLE ordenes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    folio VARCHAR(20) NOT NULL UNIQUE,
    cliente_id INT NOT NULL,
    vendedor_id INT,
    repartidor_id INT,
    estado ENUM('pendiente','confirmada','en_almacen','en_ruta','entregada','cancelada') DEFAULT 'pendiente',
    direccion_entrega TEXT NOT NULL,
    notas TEXT,
    total DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES usuarios(id),
    FOREIGN KEY (vendedor_id) REFERENCES usuarios(id),
    FOREIGN KEY (repartidor_id) REFERENCES usuarios(id)
);

-- Detalle de órdenes
CREATE TABLE orden_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    orden_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad DECIMAL(10,2) NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (orden_id) REFERENCES ordenes(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- Historial de estados (tracking)
CREATE TABLE orden_tracking (
    id INT PRIMARY KEY AUTO_INCREMENT,
    orden_id INT NOT NULL,
    estado VARCHAR(50) NOT NULL,
    comentario TEXT,
    usuario_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (orden_id) REFERENCES ordenes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Evidencias de entrega
CREATE TABLE evidencias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    orden_id INT NOT NULL,
    archivo VARCHAR(255) NOT NULL,
    tipo VARCHAR(50) DEFAULT 'foto',
    descripcion TEXT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (orden_id) REFERENCES ordenes(id) ON DELETE CASCADE
);

-- Facturas
CREATE TABLE facturas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    orden_id INT NOT NULL UNIQUE,
    folio_factura VARCHAR(30) NOT NULL UNIQUE,
    fecha_emision DATE NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    iva DECIMAL(12,2) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    estado ENUM('emitida','pagada','cancelada') DEFAULT 'emitida',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (orden_id) REFERENCES ordenes(id)
);

-- Datos de ejemplo
INSERT INTO ordenes (folio, cliente_id, vendedor_id, repartidor_id, estado, direccion_entrega, total) VALUES
('ORD-2026-001', 5, 2, 4, 'entregada', 'Av. Reforma 123, Col. Centro, CDMX', 4850.00),
('ORD-2026-002', 5, 2, 4, 'en_ruta', 'Calle Morelos 45, Col. Del Valle, CDMX', 12300.00),
('ORD-2026-003', 5, 2, NULL, 'en_almacen', 'Blvd. Insurgentes 890, Tijuana, BC', 6750.00),
('ORD-2026-004', 5, 2, NULL, 'confirmada', 'Paseo de la Reforma 500, CDMX', 2100.00),
('ORD-2026-005', 5, 2, NULL, 'pendiente', 'Av. Juárez 77, Guadalajara, Jal', 890.00);

INSERT INTO orden_items (orden_id, producto_id, cantidad, precio_unitario, subtotal) VALUES
(1, 1, 10, 185.00, 1850.00), (1, 2, 15, 210.00, 3000.00),
(2, 3, 500, 12.50, 6250.00), (2, 4, 8, 750.00, 6000.00),
(3, 5, 5, 520.00, 2600.00), (3, 6, 50, 45.00, 2250.00), (3, 7, 230, 8.50, 1955.00),
(4, 8, 2, 890.00, 1780.00), (4, 1, 5, 185.00, 925.00),
(5, 8, 1, 890.00, 890.00);

INSERT INTO orden_tracking (orden_id, estado, comentario, usuario_id) VALUES
(1, 'pendiente', 'Orden creada', 2),
(1, 'confirmada', 'Orden confirmada por vendedor', 2),
(1, 'en_almacen', 'Material preparado en almacén', 3),
(1, 'en_ruta', 'Salió a entrega', 4),
(1, 'entregada', 'Entrega exitosa. Cliente firmó de recibido.', 4),
(2, 'pendiente', 'Orden creada', 2),
(2, 'confirmada', 'Orden confirmada', 2),
(2, 'en_almacen', 'Listo en almacén', 3),
(2, 'en_ruta', 'En camino al cliente', 4);

INSERT INTO facturas (orden_id, folio_factura, fecha_emision, subtotal, iva, total, estado) VALUES
(1, 'FAC-2026-001', '2026-04-15', 4181.03, 668.97, 4850.00, 'pagada'),
(2, 'FAC-2026-002', '2026-05-02', 10603.45, 1696.55, 12300.00, 'emitida');
