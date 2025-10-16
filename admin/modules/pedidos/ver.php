<?php
session_start();

// Verificar autenticación
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: ../../index.php');
    exit;
}

// Incluir conexión a base de datos
include '../../../config/database.php';

// Verificar que se proporcione un ID
$pedido_id = intval($_GET['id'] ?? 0);
if ($pedido_id <= 0) {
    header('Location: ./');
    exit;
}

// Obtener datos del pedido
try {
    $stmt = $pdo->prepare("SELECT * FROM pedidos WHERE id = ?");
    $stmt->execute([$pedido_id]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pedido) {
        header('Location: ./');
        exit;
    }
} catch(PDOException $e) {
    $mensaje_error = "Error al cargar el pedido: " . $e->getMessage();
    $pedido = null;
}

// Obtener detalles del pedido (productos)
$detalles = [];
if ($pedido) {
    try {
        $stmt_detalles = $pdo->prepare("
            SELECT dp.*, p.nombre as producto_nombre, p.imagen as producto_imagen 
            FROM detalle_pedidos dp 
            LEFT JOIN productos p ON dp.producto_id = p.id 
            WHERE dp.pedido_id = ?
        ");
        $stmt_detalles->execute([$pedido_id]);
        $detalles = $stmt_detalles->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        $detalles = [];
    }
}

// Función para formatear fechas
function formatearFecha($fecha) {
    return date('d/m/Y H:i', strtotime($fecha));
}

// Función para obtener nombre del método de pago
function getNombreMetodoPago($metodo) {
    switch($metodo) {
        case 'transferencia': return 'Transferencia Bancaria';
        case 'giro-tigo': return 'Giro Tigo';
        case 'efectivo': return 'Contra Entrega';
        case 'retiro': return 'Retiro en Tienda';
        default: return ucfirst($metodo);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del Pedido - MODESTA Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: #f8f9fa;
            line-height: 1.6;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #00304E 0%, #2C5F7F 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .breadcrumb {
            color: #FFD700;
            font-size: 1.1rem;
        }
        
        .breadcrumb a {
            color: white;
            text-decoration: none;
            margin-right: 0.5rem;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            color: #00304E;
            font-size: 2rem;
            font-weight: bold;
        }
        
        .back-btn {
            background: #6C757D;
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: #5A6268;
        }
        
        .pedido-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .pedido-numero {
            font-size: 1.5rem;
            font-weight: bold;
            color: #00304E;
            margin-bottom: 1rem;
        }
        
        .pedido-estado {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .estado-pendiente {
            background: #FFF3CD;
            color: #856404;
        }
        
        .estado-confirmado {
            background: #D1ECF1;
            color: #0C5460;
        }
        
        .estado-preparando {
            background: #CCE5FF;
            color: #004085;
        }
        
        .estado-enviado {
            background: #D4EDDA;
            color: #155724;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .info-section {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section-title {
            color: #00304E;
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #F3D739;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #E9ECEF;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #666;
            font-weight: 500;
        }
        
        .info-value {
            color: #00304E;
            font-weight: bold;
            text-align: right;
        }
        
        .productos-section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }
        
        .producto-item {
            display: grid;
            grid-template-columns: 80px 1fr auto auto auto;
            gap: 1rem;
            padding: 1rem;
            border-bottom: 1px solid #E9ECEF;
            align-items: center;
        }
        
        .producto-item:last-child {
            border-bottom: none;
        }
        
        .producto-imagen {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .producto-nombre {
            font-weight: bold;
            color: #00304E;
        }
        
        .producto-cantidad {
            text-align: center;
            background: #F8F9FA;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: bold;
        }
        
        .producto-precio {
            color: #4ECDC4;
            font-weight: bold;
        }
        
        .producto-subtotal {
            color: #00304E;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .totales-section {
            background: #F8F9FA;
            padding: 1.5rem;
            border-radius: 10px;
            margin-top: 1rem;
        }
        
        .total-line {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            font-size: 1.1rem;
        }
        
        .total-final {
            border-top: 2px solid #00304E;
            margin-top: 1rem;
            padding-top: 1rem;
            font-size: 1.3rem;
            font-weight: bold;
            color: #00304E;
        }
        
        .actions-section {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: #00304E;
            color: #FFD700;
        }
        
        .btn-primary:hover {
            background: #003D5B;
        }
        
        .btn-success {
            background: #4ECDC4;
            color: white;
        }
        
        .btn-success:hover {
            background: #45B7D1;
        }
        
        .btn-danger {
            background: #FF6B6B;
            color: white;
        }
        
        .btn-danger:hover {
            background: #FF5252;
        }
        
        .notas-box {
            background: #FFF3CD;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #FFC107;
            margin-top: 1rem;
        }
        
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .producto-item {
                grid-template-columns: 60px 1fr;
                gap: 0.5rem;
            }
            
            .producto-cantidad, .producto-precio {
                grid-column: 2;
            }
            
            .actions-section {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="header-content">
            <div class="breadcrumb">
                <a href="../../">🛍️ Admin</a> › 
                <a href="./">📦 Pedidos</a> › 
                Detalle
            </div>
        </div>
    </header>

    <div class="container">
        <?php if ($pedido): ?>
            <div class="page-header">
                <h1 class="page-title">Detalle del Pedido</h1>
                <a href="./" class="back-btn">← Volver a Pedidos</a>
            </div>

            <div class="pedido-header">
                <div class="pedido-numero">
                    Pedido: <?php echo htmlspecialchars($pedido['numero_pedido']); ?>
                </div>
                <span class="pedido-estado estado-<?php echo $pedido['estado_pedido']; ?>">
                    <?php echo ucfirst($pedido['estado_pedido']); ?>
                </span>
                <div style="margin-top: 1rem; color: #666;">
                    Realizado el: <?php echo formatearFecha($pedido['fecha']); ?>
                </div>
            </div>

            <div class="info-grid">
                <!-- Información del Cliente -->
                <div class="info-section">
                    <h3 class="section-title">👤 Cliente</h3>
                    <div class="info-item">
                        <span class="info-label">Nombre:</span>
                        <span class="info-value"><?php echo htmlspecialchars($pedido['nombre_cliente']); ?></span>
                    </div>
                    <?php if (!empty($pedido['cedula'])): ?>
                    <div class="info-item">
                        <span class="info-label">Cédula:</span>
                        <span class="info-value"><?php echo htmlspecialchars($pedido['cedula']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-item">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($pedido['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Teléfono:</span>
                        <span class="info-value"><?php echo htmlspecialchars($pedido['telefono']); ?></span>
                    </div>
                </div>

                <!-- Información de Envío -->
                <div class="info-section">
                    <h3 class="section-title">📍 Envío</h3>
                    <div class="info-item">
                        <span class="info-label">Ciudad:</span>
                        <span class="info-value"><?php echo htmlspecialchars($pedido['ciudad']); ?></span>
                    </div>
                    <?php if (!empty($pedido['barrio'])): ?>
                    <div class="info-item">
                        <span class="info-label">Barrio:</span>
                        <span class="info-value"><?php echo htmlspecialchars($pedido['barrio']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="info-item">
                        <span class="info-label">Dirección:</span>
                        <span class="info-value"><?php echo htmlspecialchars($pedido['direccion']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Costo Envío:</span>
                        <span class="info-value">₲ <?php echo number_format($pedido['costo_envio'], 0, ',', '.'); ?></span>
                    </div>
                </div>

                <!-- Información de Pago -->
                <div class="info-section">
                    <h3 class="section-title">💳 Pago</h3>
                    <div class="info-item">
                        <span class="info-label">Método:</span>
                        <span class="info-value"><?php echo getNombreMetodoPago($pedido['metodo_pago']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Estado Pago:</span>
                        <span class="info-value"><?php echo ucfirst($pedido['estado_pago']); ?></span>
                    </div>
                    <?php if (!empty($pedido['ip_cliente'])): ?>
                    <div class="info-item">
                        <span class="info-label">IP Cliente:</span>
                        <span class="info-value"><?php echo htmlspecialchars($pedido['ip_cliente']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($pedido['notas'])): ?>
            <div class="notas-box">
                <strong>📝 Notas del Cliente:</strong><br>
                <?php echo nl2br(htmlspecialchars($pedido['notas'])); ?>
            </div>
            <?php endif; ?>

            <!-- Productos del Pedido -->
            <div class="productos-section">
                <h3 class="section-title">🛍️ Productos del Pedido</h3>
                
                <?php if (!empty($detalles)): ?>
                    <?php foreach ($detalles as $detalle): ?>
                        <div class="producto-item">
                            <img src="../../../assets/img/<?php echo htmlspecialchars($detalle['producto_imagen'] ?? 'default.jpg'); ?>" 
                                 alt="<?php echo htmlspecialchars($detalle['producto_nombre']); ?>" 
                                 class="producto-imagen"
                                 onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=80&h=80&fit=crop'">
                            <div>
                                <div class="producto-nombre"><?php echo htmlspecialchars($detalle['producto_nombre']); ?></div>
                                <div style="color: #666; font-size: 0.9rem;">Código: #<?php echo $detalle['producto_id']; ?></div>
                            </div>
                            <div class="producto-cantidad">
                                Cant: <?php echo $detalle['cantidad']; ?>
                            </div>
                            <div class="producto-precio">
                                ₲ <?php echo number_format($detalle['precio_unitario'], 0, ',', '.'); ?>
                            </div>
                            <div class="producto-subtotal">
                                ₲ <?php echo number_format($detalle['subtotal'], 0, ',', '.'); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 2rem;">No hay detalles de productos disponibles</p>
                <?php endif; ?>

                <div class="totales-section">
                    <div class="total-line">
                        <span>Subtotal:</span>
                        <span>₲ <?php echo number_format($pedido['subtotal'], 0, ',', '.'); ?></span>
                    </div>
                    <div class="total-line">
                        <span>Costo de Envío:</span>
                        <span>₲ <?php echo number_format($pedido['costo_envio'], 0, ',', '.'); ?></span>
                    </div>
                    <?php if ($pedido['costo_adicional'] > 0): ?>
                    <div class="total-line">
                        <span>Costo Adicional:</span>
                        <span>₲ <?php echo number_format($pedido['costo_adicional'], 0, ',', '.'); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="total-line total-final">
                        <span>TOTAL:</span>
                        <span>₲ <?php echo number_format($pedido['total'], 0, ',', '.'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Acciones -->
            <div class="actions-section">
                <button onclick="window.print()" class="btn btn-primary">
                    🖨️ Imprimir
                </button>
                <a href="https://wa.me/595<?php echo preg_replace('/[^0-9]/', '', $pedido['telefono']); ?>?text=Hola, sobre tu pedido <?php echo $pedido['numero_pedido']; ?>" 
                   target="_blank" class="btn btn-success">
                    💬 WhatsApp Cliente
                </a>
                <button onclick="if(confirm('¿Marcar como enviado?')) window.location.href='?cambiar_estado=<?php echo $pedido['id']; ?>&nuevo_estado=enviado'" 
                        class="btn btn-success"
                        <?php echo $pedido['estado_pedido'] === 'enviado' ? 'disabled' : ''; ?>>
                    ✅ Marcar como Enviado
                </button>
            </div>

        <?php else: ?>
            <div style="text-align: center; padding: 3rem;">
                <h2>Pedido no encontrado</h2>
                <a href="./" class="btn btn-primary" style="margin-top: 1rem;">Volver a Pedidos</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        console.log('📦 Detalle de pedido cargado');
    </script>
</body>
</html>