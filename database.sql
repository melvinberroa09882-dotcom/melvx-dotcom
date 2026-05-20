-- ============================================================
-- DULCE DELICIAS RD — Base de Datos Completa v3
-- ============================================================
CREATE DATABASE IF NOT EXISTS dulce_delicias_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dulce_delicias_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detalles_pedido;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- Admins
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('Admin Principal','Administrador') DEFAULT 'Administrador',
    tema ENUM('claro','oscuro') DEFAULT 'oscuro',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Clientes (portal separado)
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20),
    direccion VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Productos
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    categoria ENUM('Bizcochos','Dulces','Salados','Bebidas') DEFAULT 'Dulces',
    imagen_url VARCHAR(500),
    estado TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- Pedidos
CREATE TABLE pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    fecha_pedido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_entrega DATETIME,
    total DECIMAL(10,2) DEFAULT 0,
    notas TEXT,
    estado_produccion ENUM('Pendiente','Aceptado','En Proceso','Listo','Entregado','Cancelado') DEFAULT 'Pendiente',
    notificado TINYINT(1) DEFAULT 0,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Detalles del pedido
CREATE TABLE detalles_pedido (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    especificaciones TEXT,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- DATOS INICIALES
-- ============================================================
-- Admin: admin / 12345
INSERT INTO usuarios (nombre, email, password, rol) VALUES
('Admin Principal','admin@dulcedelicias.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Admin Principal');

-- Cliente demo: maria@ejemplo.com / cliente123
INSERT INTO clientes (nombre, email, password, telefono, direccion) VALUES
('María González','maria@ejemplo.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','829-555-1234','Los Prados, Santo Domingo');

-- Productos de muestra
INSERT INTO productos (nombre, descripcion, precio, categoria, imagen_url) VALUES
('Bizcocho Dominicano','Bizcocho tradicional con suspiro y relleno de piña, decorado a tu gusto.',1500.00,'Bizcochos','https://images.unsplash.com/photo-1535141192574-5d4897c12636?w=600'),
('Pudin de Pan','Receta tradicional dominicana con canela y vainilla.',500.00,'Dulces','https://images.unsplash.com/photo-1551024506-0bccd828d307?w=600'),
('Tembleque de Coco','Postre cremoso de coco con canela, refrigerado al momento.',350.00,'Dulces','https://images.unsplash.com/photo-1488477181946-6428a0291777?w=600'),
('Galletas de Mantequilla','Docena de galletas artesanales decoradas para ocasiones especiales.',600.00,'Dulces','https://images.unsplash.com/photo-1558961363-fa8fdf82db35?w=600'),
('Cake Tres Leches','Esponjoso bizcocho bañado en tres tipos de leche con chantilly.',1200.00,'Bizcochos','https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=600'),
('Cheesecake de Fresa','Base crujiente con crema de queso y coulis de fresas frescas.',950.00,'Bizcochos','https://images.unsplash.com/photo-1565958011703-44f9829ba187?w=600');
