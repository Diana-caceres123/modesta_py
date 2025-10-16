-- ============================================
-- SISTEMA DE OFERTAS PARA BOUTIQUE MODESTA_PY
-- ============================================

-- Tabla de Ofertas (campañas promocionales)
CREATE TABLE IF NOT EXISTS ofertas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL COMMENT 'Nombre de la oferta (ej: "Black Friday", "Verano 2024")',
    descripcion TEXT COMMENT 'Descripción detallada de la oferta',
    tipo_descuento ENUM('porcentaje', 'monto_fijo') NOT NULL DEFAULT 'porcentaje',
    valor_descuento DECIMAL(10,2) NOT NULL COMMENT 'Valor del descuento (% o monto fijo)',
    fecha_inicio DATETIME NOT NULL,
    fecha_fin DATETIME NOT NULL,
    activa BOOLEAN DEFAULT TRUE,
    codigo_promocional VARCHAR(50) UNIQUE COMMENT 'Código promocional opcional',
    limite_uso INT COMMENT 'Límite de usos total (NULL = ilimitado)',
    usos_actuales INT DEFAULT 0 COMMENT 'Contador de usos actuales',
    minimo_compra DECIMAL(10,2) COMMENT 'Monto mínimo de compra para aplicar la oferta',
    imagen VARCHAR(255) COMMENT 'Imagen promocional de la oferta',
    destacada BOOLEAN DEFAULT FALSE COMMENT 'Marcar como oferta destacada',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_fechas (fecha_inicio, fecha_fin),
    INDEX idx_activa (activa),
    INDEX idx_codigo (codigo_promocional),
    INDEX idx_destacada (destacada)
);

-- Tabla intermedia para relacionar productos con ofertas (muchos a muchos)
CREATE TABLE IF NOT EXISTS producto_ofertas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    producto_id INT NOT NULL,
    oferta_id INT NOT NULL,
    precio_original DECIMAL(10,2) NOT NULL COMMENT 'Precio original del producto',
    precio_oferta DECIMAL(10,2) NOT NULL COMMENT 'Precio con descuento aplicado',
    porcentaje_descuento DECIMAL(5,2) COMMENT 'Porcentaje de descuento calculado',
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    FOREIGN KEY (oferta_id) REFERENCES ofertas(id) ON DELETE CASCADE,
    UNIQUE KEY unique_producto_oferta (producto_id, oferta_id),
    INDEX idx_producto (producto_id),
    INDEX idx_oferta (oferta_id),
    INDEX idx_activo (activo)
);

-- Tabla para categorías de ofertas (opcional, para organizar mejor)
CREATE TABLE IF NOT EXISTS categoria_ofertas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    icono VARCHAR(50) COMMENT 'Clase CSS para icono',
    color VARCHAR(7) COMMENT 'Color hexadecimal para la categoría',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Relación entre ofertas y categorías
CREATE TABLE IF NOT EXISTS oferta_categorias (
    oferta_id INT,
    categoria_id INT,
    PRIMARY KEY (oferta_id, categoria_id),
    FOREIGN KEY (oferta_id) REFERENCES ofertas(id) ON DELETE CASCADE,
    FOREIGN KEY (categoria_id) REFERENCES categoria_ofertas(id) ON DELETE CASCADE
);

-- ============================================
-- INSERTAR DATOS DE EJEMPLO
-- ============================================

-- Categorías de ofertas
INSERT INTO categoria_ofertas (nombre, descripcion, icono, color) VALUES
('Temporada', 'Ofertas por cambio de temporada', '🌟', '#FF6B6B'),
('Liquidación', 'Productos en liquidación', '🔥', '#4ECDC4'),
('Black Friday', 'Ofertas especiales de Black Friday', '⚡', '#45B7D1'),
('Nuevos Clientes', 'Descuentos para clientes nuevos', '🎁', '#96CEB4'),
('Fidelidad', 'Ofertas para clientes frecuentes', '💎', '#FFEAA7');

-- Ofertas de ejemplo
INSERT INTO ofertas (nombre, descripcion, tipo_descuento, valor_descuento, fecha_inicio, fecha_fin, codigo_promocional, minimo_compra, imagen, destacada) VALUES
('Black Friday 2024', 'Descuentos especiales en toda la tienda por Black Friday', 'porcentaje', 25.00, '2024-11-24 00:00:00', '2024-11-30 23:59:59', 'BLACK25', 50000, 'black_friday.jpg', TRUE),
('Liquidación Verano', 'Liquidación de ropa de verano con hasta 40% de descuento', 'porcentaje', 40.00, '2024-03-01 00:00:00', '2024-03-31 23:59:59', 'VERANO40', NULL, 'verano_liquidacion.jpg', TRUE),
('Descuento Nuevos Clientes', 'Bienvenida para nuevos clientes con descuento fijo', 'monto_fijo', 15000, '2024-01-01 00:00:00', '2024-12-31 23:59:59', 'BIENVENIDO', 30000, 'nuevo_cliente.jpg', FALSE),
('Fin de Temporada', 'Última oportunidad para aprovechar estos precios', 'porcentaje', 35.00, '2024-12-01 00:00:00', '2024-12-15 23:59:59', 'FINTEMP35', NULL, 'fin_temporada.jpg', TRUE),
('Ofertas de Invierno', 'Prepárate para el invierno con nuestras ofertas especiales', 'porcentaje', 20.00, '2024-06-01 00:00:00', '2024-08-31 23:59:59', 'INVIERNO20', 25000, 'invierno_ofertas.jpg', FALSE);

-- Relacionar ofertas con categorías
INSERT INTO oferta_categorias (oferta_id, categoria_id) VALUES
(1, 3), -- Black Friday
(2, 1), -- Liquidación Verano -> Temporada
(2, 2), -- Liquidación Verano -> Liquidación
(3, 4), -- Nuevos Clientes
(4, 1), -- Fin de Temporada -> Temporada
(4, 2), -- Fin de Temporada -> Liquidación
(5, 1); -- Ofertas de Invierno -> Temporada

-- ============================================
-- VISTAS ÚTILES PARA EL SISTEMA
-- ============================================

-- Vista para productos en oferta (con información completa)
CREATE OR REPLACE VIEW productos_en_oferta AS
SELECT 
    p.id as producto_id,
    p.nombre as producto_nombre,
    p.descripcion as producto_descripcion,
    p.categoria as producto_categoria,
    p.imagen as producto_imagen,
    p.precio as precio_original,
    po.precio_oferta,
    po.porcentaje_descuento,
    (p.precio - po.precio_oferta) as ahorro_guaranies,
    o.id as oferta_id,
    o.nombre as oferta_nombre,
    o.descripcion as oferta_descripcion,
    o.fecha_inicio,
    o.fecha_fin,
    o.codigo_promocional,
    o.imagen as oferta_imagen,
    o.destacada as es_destacada,
    DATEDIFF(o.fecha_fin, NOW()) as dias_restantes
FROM productos p
INNER JOIN producto_ofertas po ON p.id = po.producto_id
INNER JOIN ofertas o ON po.oferta_id = o.id
WHERE o.activa = TRUE 
  AND po.activo = TRUE
  AND NOW() BETWEEN o.fecha_inicio AND o.fecha_fin;

-- Vista para ofertas activas
CREATE OR REPLACE VIEW ofertas_activas AS
SELECT 
    o.*,
    COUNT(po.producto_id) as productos_incluidos,
    DATEDIFF(o.fecha_fin, NOW()) as dias_restantes,
    CASE 
        WHEN DATEDIFF(o.fecha_fin, NOW()) <= 3 THEN 'urgente'
        WHEN DATEDIFF(o.fecha_fin, NOW()) <= 7 THEN 'pronto'
        ELSE 'normal'
    END as urgencia
FROM ofertas o
LEFT JOIN producto_ofertas po ON o.id = po.oferta_id AND po.activo = TRUE
WHERE o.activa = TRUE 
  AND NOW() BETWEEN o.fecha_inicio AND o.fecha_fin
GROUP BY o.id;

-- ============================================
-- PROCEDIMIENTOS ALMACENADOS
-- ============================================

DELIMITER //

-- Procedimiento para aplicar una oferta a un producto
CREATE PROCEDURE AplicarOfertaAProducto(
    IN p_producto_id INT,
    IN p_oferta_id INT,
    IN p_precio_original DECIMAL(10,2)
)
BEGIN
    DECLARE v_tipo_descuento VARCHAR(20);
    DECLARE v_valor_descuento DECIMAL(10,2);
    DECLARE v_precio_oferta DECIMAL(10,2);
    DECLARE v_porcentaje_descuento DECIMAL(5,2);
    
    -- Obtener información de la oferta
    SELECT tipo_descuento, valor_descuento 
    INTO v_tipo_descuento, v_valor_descuento
    FROM ofertas 
    WHERE id = p_oferta_id AND activa = TRUE;
    
    -- Calcular precio con descuento
    IF v_tipo_descuento = 'porcentaje' THEN
        SET v_precio_oferta = p_precio_original * (1 - v_valor_descuento / 100);
        SET v_porcentaje_descuento = v_valor_descuento;
    ELSE
        SET v_precio_oferta = p_precio_original - v_valor_descuento;
        SET v_porcentaje_descuento = (v_valor_descuento / p_precio_original) * 100;
    END IF;
    
    -- Asegurar que el precio no sea negativo
    IF v_precio_oferta < 0 THEN
        SET v_precio_oferta = 0;
    END IF;
    
    -- Insertar o actualizar la relación
    INSERT INTO producto_ofertas (producto_id, oferta_id, precio_original, precio_oferta, porcentaje_descuento)
    VALUES (p_producto_id, p_oferta_id, p_precio_original, v_precio_oferta, v_porcentaje_descuento)
    ON DUPLICATE KEY UPDATE
        precio_original = p_precio_original,
        precio_oferta = v_precio_oferta,
        porcentaje_descuento = v_porcentaje_descuento,
        activo = TRUE;
END //

-- Función para obtener el mejor precio de un producto
CREATE FUNCTION ObtenerMejorPrecio(p_producto_id INT) 
RETURNS DECIMAL(10,2)
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE v_mejor_precio DECIMAL(10,2);
    
    SELECT MIN(po.precio_oferta) INTO v_mejor_precio
    FROM producto_ofertas po
    INNER JOIN ofertas o ON po.oferta_id = o.id
    WHERE po.producto_id = p_producto_id
      AND po.activo = TRUE
      AND o.activa = TRUE
      AND NOW() BETWEEN o.fecha_inicio AND o.fecha_fin;
    
    -- Si no hay ofertas activas, devolver el precio original
    IF v_mejor_precio IS NULL THEN
        SELECT precio INTO v_mejor_precio FROM productos WHERE id = p_producto_id;
    END IF;
    
    RETURN v_mejor_precio;
END //

DELIMITER ;
