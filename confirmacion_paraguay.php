<?php
session_start();
include("config/database.php");

// Verificar que venimos de un pedido válido
$numero_pedido = $_GET['pedido'] ?? '';
$total = floatval($_GET['total'] ?? 0);
$nombre = $_GET['nombre'] ?? '';
$telefono = $_GET['telefono'] ?? '';
$email = $_GET['email'] ?? '';
$ciudad = $_GET['ciudad'] ?? '';
$direccion = $_GET['direccion'] ?? '';
$metodo = $_GET['metodo'] ?? '';

if (empty($numero_pedido)) {
    header("Location: index.php");
    exit;
}

// Obtener datos del pedido de la base de datos
try {
    $stmt = $pdo->prepare("SELECT * FROM pedidos WHERE numero_pedido = ?");
    $stmt->execute([$numero_pedido]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$pedido) {
        throw new Exception("Pedido no encontrado");
    }
} catch (Exception $e) {
    $pedido = null;
}

// Función para obtener nombre del método de pago
function getNombreMetodoPago($metodo) {
    switch($metodo) {
        case 'transferencia': return 'Transferencia Bancaria';
        case 'giro-tigo': return 'Giro Tigo';
        case 'efectivo': return 'Pago Contra Entrega';
        case 'retiro': return 'Retiro en Tienda';
        default: return 'Método de Pago';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedido Confirmado - MODESTA</title>
    <link rel="stylesheet" href="assets/css/colors.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #00304E 0%, #003D5B 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        
        .success-header {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            color: white;
            padding: 3rem 2rem;
            text-align: center;
        }
        
        .success-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
            animation: scaleIn 0.5s ease;
        }
        
        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }
        
        .success-title {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .success-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .content {
            padding: 2rem;
        }
        
        .pedido-numero {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 2rem;
            border: 2px dashed #00304E;
        }
        
        .pedido-label {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .pedido-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #00304E;
            font-family: monospace;
        }
        
        .info-section {
            margin-bottom: 2rem;
        }
        
        .section-title {
            color: #00304E;
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #F3D739;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .info-item {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
        }
        
        .info-label {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        .info-value {
            color: #00304E;
            font-weight: bold;
        }
        
        .payment-instructions {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .payment-instructions h3 {
            color: #856404;
            margin-bottom: 1rem;
        }
        
        .payment-instructions ul {
            margin-left: 1.5rem;
        }
        
        .payment-instructions li {
            margin-bottom: 0.5rem;
            color: #856404;
        }
        
        .bank-info {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
        }
        
        .bank-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .bank-item:last-child {
            border-bottom: none;
        }
        
        .actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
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
            color: #F3D739;
        }
        
        .btn-primary:hover {
            background: #003D5B;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .whatsapp-btn {
            background: #25D366;
            color: white;
        }
        
        .whatsapp-btn:hover {
            background: #22c55e;
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 0;
                border-radius: 0;
            }
            
            .success-header {
                padding: 2rem 1rem;
            }
            
            .success-title {
                font-size: 1.5rem;
            }
            
            .content {
                padding: 1rem;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-header">
            <div class="success-icon">✅</div>
            <h1 class="success-title">¡Pedido Confirmado!</h1>
            <p class="success-subtitle">Tu pedido ha sido registrado exitosamente</p>
        </div>
        
        <div class="content">
            <div class="pedido-numero">
                <div class="pedido-label">Número de Pedido</div>
                <div class="pedido-value"><?php echo htmlspecialchars($numero_pedido); ?></div>
            </div>
            
            <div class="info-section">
                <h2 class="section-title">📋 Resumen del Pedido</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Cliente</div>
                        <div class="info-value"><?php echo htmlspecialchars($nombre); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Teléfono</div>
                        <div class="info-value"><?php echo htmlspecialchars($telefono); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($email); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Ciudad</div>
                        <div class="info-value"><?php echo htmlspecialchars($ciudad); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Total a Pagar</div>
                        <div class="info-value" style="font-size: 1.3rem; color: #27ae60;">
                            ₲ <?php echo number_format($total, 0, ',', '.'); ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Método de Pago</div>
                        <div class="info-value"><?php echo getNombreMetodoPago($metodo); ?></div>
                    </div>
                </div>
            </div>
            
            <?php if ($metodo === 'transferencia'): ?>
                <div class="payment-instructions">
                    <h3>🏦 Instrucciones para Transferencia Bancaria</h3>
                    <p>Por favor realiza la transferencia a una de las siguientes cuentas:</p>
                    
                    <div class="bank-info">
                        <div class="bank-item">
                            <strong>Banco:</strong>
                            <span>Banco Continental</span>
                        </div>
                        <div class="bank-item">
                            <strong>Cuenta Corriente:</strong>
                            <span>12345678</span>
                        </div>
                        <div class="bank-item">
                            <strong>Titular:</strong>
                            <span>MODESTA BOUTIQUE</span>
                        </div>
                        <div class="bank-item">
                            <strong>RUC:</strong>
                            <span>12345678-9</span>
                        </div>
                    </div>
                    
                    <p style="margin-top: 1rem;"><strong>Importante:</strong> Envía el comprobante por WhatsApp al 0984-123-456 con tu número de pedido.</p>
                </div>
            <?php elseif ($metodo === 'giro-tigo'): ?>
                <div class="payment-instructions">
                    <h3>📞 Instrucciones para Giro Tigo</h3>
                    <ul>
                        <li>Realiza el giro al número: <strong>0984-123-456</strong></li>
                        <li>Monto: <strong>₲ <?php echo number_format($total, 0, ',', '.'); ?></strong></li>
                        <li>Envía el código de confirmación por WhatsApp</li>
                        <li>Incluye tu número de pedido: <strong><?php echo $numero_pedido; ?></strong></li>
                    </ul>
                </div>
            <?php elseif ($metodo === 'efectivo'): ?>
                <div class="payment-instructions">
                    <h3>💵 Pago Contra Entrega</h3>
                    <ul>
                        <li>Pagarás al momento de recibir tu pedido</li>
                        <li>Total a pagar: <strong>₲ <?php echo number_format($total, 0, ',', '.'); ?></strong></li>
                        <li>Por favor ten el monto exacto</li>
                        <li>Te contactaremos para coordinar la entrega</li>
                    </ul>
                </div>
            <?php elseif ($metodo === 'retiro'): ?>
                <div class="payment-instructions">
                    <h3>🏪 Retiro en Tienda</h3>
                    <ul>
                        <li>Podrás retirar tu pedido en nuestra tienda</li>
                        <li>Dirección: Av. España c/ Brasil, Asunción</li>
                        <li>Horario: Lunes a Viernes 9:00 - 18:00, Sábados 9:00 - 13:00</li>
                        <li>Te avisaremos cuando esté listo para retirar</li>
                        <li>Presenta tu número de pedido: <strong><?php echo $numero_pedido; ?></strong></li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="info-section">
                <h2 class="section-title">📧 Confirmación Enviada</h2>
                <p>Hemos enviado un correo de confirmación a <strong><?php echo htmlspecialchars($email); ?></strong> con todos los detalles de tu pedido.</p>
                <p style="margin-top: 0.5rem; color: #666;">Si no lo recibes, verifica tu carpeta de spam.</p>
            </div>
            
            <div class="actions">
                <a href="https://wa.me/595984123456?text=Hola, realicé el pedido <?php echo $numero_pedido; ?>" 
                   class="btn whatsapp-btn" target="_blank">
                    💬 Contactar por WhatsApp
                </a>
                <a href="catalogo.php" class="btn btn-primary">
                    🛍️ Seguir Comprando
                </a>
                <a href="index.php" class="btn btn-secondary">
                    🏠 Volver al Inicio
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // Animación de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('.container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                container.style.transition = 'all 0.6s ease';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>
</html>