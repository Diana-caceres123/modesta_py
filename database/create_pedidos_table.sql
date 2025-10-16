-- Crear tabla de pedidos para MODESTA_PY
CREATE TABLE IF NOT EXISTS pedidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id VARCHAR(50) UNIQUE NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    telefono VARCHAR(50) NOT NULL,
    ciudad VARCHAR(100) NOT NULL,
    direccion TEXT NOT NULL,
    tipo_envio ENUM('domicilio', 'retiro') DEFAULT 'domicilio',
    metodo_pago ENUM('transferencia', 'efectivo', 'giros') DEFAULT 'transferencia',
    total DECIMAL(10,2) NOT NULL,
    items INT NOT NULL,
    estado ENUM('pendiente', 'confirmado', 'enviado', 'entregado', 'cancelado') DEFAULT 'pendiente',
    productos JSON NOT NULL,
    notas TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Crear índices para mejor rendimiento
CREATE INDEX idx_pedido_id ON pedidos(pedido_id);
CREATE INDEX idx_email ON pedidos(email);
CREATE INDEX idx_estado ON pedidos(estado);
CREATE INDEX idx_fecha ON pedidos(fecha_creacion);