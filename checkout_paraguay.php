<?php
session_start();
include("config/database.php");

if (empty($_SESSION['carrito'])) {
    header("Location: carrito.php");
    exit;
}

$subtotal = 0;
$productos_carrito = array();

$productos_ids = array_keys($_SESSION['carrito']);
$placeholders = str_repeat('?,', count($productos_ids) - 1) . '?';
$sql = "SELECT * FROM productos WHERE id IN ($placeholders) AND activo = 1";
$stmt = $pdo->prepare($sql);
$stmt->execute($productos_ids);

while ($producto = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $cantidad = $_SESSION['carrito'][$producto['id']];
    $subtotal += $producto['precio'] * $cantidad;
    $producto['cantidad'] = $cantidad;
    $productos_carrito[] = $producto;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MODESTA - Checkout Paraguay</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="assets/css/colors.css">
    
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Arial', sans-serif; 
            margin: 20px; 
            background: linear-gradient(135deg, var(--azul-marino) 0%, #003D5B 100%);
            min-height: 100vh;
            color: var(--negro);
        }
        
        .container { 
            max-width: 1000px; 
            margin: 0 auto; 
            background: var(--blanco); 
            padding: 40px; 
            border-radius: 20px; 
            box-shadow: var(--sombra-suave);
            position: relative;
            overflow: hidden;
        }
        
        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--dorado) 0%, #FFD700 100%);
        }
        
        .title { 
            color: var(--azul-marino); 
            text-align: center; 
            margin-bottom: 30px; 
            font-size: 2.5rem;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .subtitle {
            text-align: center;
            color: var(--azul-marino);
            margin-bottom: 40px;
            font-size: 1.1rem;
            opacity: 0.8;
        }
        
        .form-section {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 40px;
            margin-top: 30px;
        }
        
        .form-container {
            background: var(--gris-claro);
            padding: 30px;
            border-radius: 15px;
            border: 2px solid var(--dorado);
        }
        
        .section-title {
            color: var(--azul-marino);
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--dorado);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group { 
            margin-bottom: 20px; 
        }
        
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: bold; 
            color: var(--azul-marino);
            font-size: 0.95rem;
        }
        
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; 
            padding: 12px 15px; 
            border: 2px solid var(--gris-medio); 
            border-radius: 10px; 
            box-sizing: border-box;
            font-size: 1rem;
            transition: var(--transicion-normal);
            background: var(--blanco);
        }
        
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--dorado);
            box-shadow: 0 0 0 3px rgba(243, 215, 57, 0.2);
        }
        
        .form-row { 
            display: flex; 
            gap: 20px; 
        }
        
        .form-row .form-group { 
            flex: 1; 
        }
        
        .payment-options { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 15px; 
            margin: 20px 0; 
        }
        
        .payment-option { 
            border: 2px solid var(--gris-medio); 
            padding: 20px; 
            text-align: center; 
            cursor: pointer; 
            border-radius: 15px; 
            transition: var(--transicion-normal); 
            background: var(--blanco);
        }
        
        .payment-option:hover { 
            border-color: var(--dorado); 
            transform: translateY(-3px);
            box-shadow: var(--sombra-hover);
        }
        
        .payment-option.selected { 
            border-color: var(--dorado); 
            background: linear-gradient(135deg, var(--dorado) 0%, #FFD700 100%);
            color: var(--azul-marino);
            transform: translateY(-3px);
            box-shadow: var(--sombra-hover);
        }
        
        .payment-icon { 
            font-size: 30px; 
            margin-bottom: 10px; 
        }
        
        .payment-name {
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        
        .payment-desc {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .payment-option.selected .payment-desc {
            opacity: 1;
            font-weight: 500;
        }
        
        .submit-btn { 
            width: 100%; 
            padding: 18px; 
            background: linear-gradient(135deg, var(--azul-marino) 0%, var(--azul-marino-hover) 100%);
            color: var(--blanco); 
            border: none; 
            border-radius: 15px; 
            font-size: 18px; 
            font-weight: bold;
            cursor: pointer; 
            margin-top: 30px;
            transition: var(--transicion-normal);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .submit-btn:hover {
            background: linear-gradient(135deg, var(--azul-marino-hover) 0%, var(--azul-marino) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 48, 78, 0.3);
        }
        
        .submit-btn:disabled { 
            background: var(--gris-medio); 
            cursor: not-allowed; 
            transform: none;
            box-shadow: none;
        }
        
        .product-summary { 
            background: var(--blanco); 
            padding: 25px; 
            border-radius: 15px; 
            margin-bottom: 20px; 
            border: 2px solid var(--dorado);
            position: sticky;
            top: 20px;
            height: fit-content;
        }
        
        .summary-title {
            color: var(--azul-marino);
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--dorado);
        }
        
        .product-item { 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            padding: 15px 0; 
            border-bottom: 1px solid var(--gris-claro); 
        }
        
        .product-item:last-child {
            border-bottom: none;
        }
        
        .product-info {
            flex: 1;
        }
        
        .product-name {
            color: var(--azul-marino);
            font-weight: 600;
            margin-bottom: 3px;
        }
        
        .product-quantity {
            color: var(--azul-marino);
            font-size: 0.9rem;
            opacity: 0.7;
        }
        
        .product-price {
            color: var(--azul-marino);
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .total-line { 
            display: flex; 
            justify-content: space-between; 
            font-weight: bold; 
            font-size: 20px; 
            margin-top: 20px; 
            padding-top: 20px; 
            border-top: 3px solid var(--dorado);
            color: var(--azul-marino);
        }
        
        .error { 
            background: #fee; 
            color: #c33; 
            padding: 15px; 
            border-radius: 10px; 
            margin-bottom: 20px; 
            border: 2px solid #fcc;
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 10px;
                padding: 20px;
            }
            
            .form-section {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .product-summary {
                order: -1;
                position: static;
            }
            
            .form-row {
                flex-direction: column;
                gap: 10px;
            }
            
            .payment-options {
                grid-template-columns: 1fr;
            }
            
            .title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="title">Finalizar Compra</h1>
        <p class="subtitle">Completa tus datos para confirmar tu pedido en MODESTA</p>
        
        <?php if (isset($_SESSION['error_checkout'])): ?>
            <div class="error"><?php echo $_SESSION['error_checkout']; unset($_SESSION['error_checkout']); ?></div>
        <?php endif; ?>

        <div class="form-section">
            <div class="form-container">
                <form id="checkout-form" method="POST" action="php/procesar_checkout_paraguay.php">
                    
                    <h3 class="section-title">
                        👤 Información Personal
                    </h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Nombre Completo *</label>
                            <input type="text" name="nombre" required placeholder="Tu nombre completo">
                        </div>
                        <div class="form-group">
                            <label>Cédula de Identidad</label>
                            <input type="text" name="cedula" placeholder="1.234.567">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required placeholder="tu@email.com">
                        </div>
                        <div class="form-group">
                            <label>Teléfono/WhatsApp *</label>
                            <input type="tel" name="telefono" required placeholder="0984 123 456">
                        </div>
                    </div>

                    <h3 class="section-title">
                        📍 Información de Envío
                    </h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Ciudad *</label>
                            <select name="ciudad" required>
                                <option value="">Selecciona tu ciudad</option>
                                <optgroup label="Área Metropolitana (Envío gratis +₲300.000)">
                                    <option value="Asunción">Asunción</option>
                                    <option value="San Lorenzo">San Lorenzo</option>
                                    <option value="Luque">Luque</option>
                                    <option value="Capiatá">Capiatá</option>
                                    <option value="Fernando de la Mora">Fernando de la Mora</option>
                                </optgroup>
                                <optgroup label="Interior (₲35.000)">
                                    <option value="Pedro Juan Caballero">Pedro Juan Caballero</option>
                                    <option value="Ciudad del Este">Ciudad del Este</option>
                                    <option value="Encarnación">Encarnación</option>
                                </optgroup>
                                <optgroup label="Otras ciudades (₲50.000)">
                                    <option value="Otra">Otra ciudad</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Barrio</label>
                            <input type="text" name="barrio" placeholder="Nombre del barrio">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Dirección Completa *</label>
                        <input type="text" name="direccion" required placeholder="Calle, número, referencias importantes">
                    </div>

                    <div class="form-group">
                        <label>Notas del Pedido</label>
                        <textarea name="notas" rows="3" placeholder="Instrucciones especiales para la entrega..."></textarea>
                    </div>

                    <h3 class="section-title">
                        💳 Método de Pago
                    </h3>
                    
                    <div class="payment-options">
                        <div class="payment-option" onclick="selectPayment('transferencia', this)">
                            <div class="payment-icon">🏦</div>
                            <div class="payment-name">Transferencia</div>
                            <div class="payment-desc">Bancos paraguayos</div>
                        </div>
                        <div class="payment-option" onclick="selectPayment('giro-tigo', this)">
                            <div class="payment-icon">📞</div>
                            <div class="payment-name">Giro Tigo</div>
                            <div class="payment-desc">Envío por celular</div>
                        </div>
                        <div class="payment-option" onclick="selectPayment('efectivo', this)">
                            <div class="payment-icon">💵</div>
                            <div class="payment-name">Contra Entrega</div>
                            <div class="payment-desc">+₲15.000 adicional</div>
                        </div>
                        <div class="payment-option" onclick="selectPayment('retiro', this)">
                            <div class="payment-icon">🏪</div>
                            <div class="payment-name">Retiro en Tienda</div>
                            <div class="payment-desc">Sin costo adicional</div>
                        </div>
                    </div>

                    <input type="hidden" name="metodo_pago" id="metodo_pago">
                    <input type="hidden" name="total" value="<?php echo $subtotal; ?>">

                    <button type="submit" class="submit-btn" id="submit-btn" disabled>
                        Selecciona un método de pago
                    </button>
                </form>
            </div>

            <div class="product-summary">
                <h3 class="summary-title">📋 Resumen del Pedido</h3>
                
                <?php foreach ($productos_carrito as $producto): ?>
                <div class="product-item">
                    <div class="product-info">
                        <div class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></div>
                        <div class="product-quantity">Cantidad: <?php echo $producto['cantidad']; ?></div>
                    </div>
                    <div class="product-price">
                        ₲ <?php echo number_format($producto['precio'] * $producto['cantidad'], 0, ',', '.'); ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div class="total-line">
                    <span>Total:</span>
                    <span id="total-display">₲ <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedMethod = null;

        function selectPayment(method, element) {
            document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            selectedMethod = method;
            document.getElementById('metodo_pago').value = method;
            
            const btn = document.getElementById('submit-btn');
            btn.disabled = false;
            btn.textContent = 'Confirmar Pedido - ' + getMethodName(method);
        }

        function getMethodName(method) {
            switch(method) {
                case 'transferencia': return 'Transferencia Bancaria';
                case 'giro-tigo': return 'Giro Tigo';
                case 'efectivo': return 'Contra Entrega';
                case 'retiro': return 'Retiro en Tienda';
                default: return 'Finalizar Compra';
            }
        }

        document.getElementById('checkout-form').addEventListener('submit', function(e) {
            if (!selectedMethod) {
                e.preventDefault();
                Swal.fire({
                    title: 'Método de pago requerido',
                    text: 'Por favor selecciona un método de pago',
                    icon: 'warning',
                    confirmButtonColor: '#00304E'
                });
                return;
            }
            
            const requiredFields = ['nombre', 'email', 'telefono', 'ciudad', 'direccion'];
            let valid = true;
            
            requiredFields.forEach(field => {
                const input = document.querySelector(`[name="${field}"]`);
                if (!input.value.trim()) {
                    input.style.borderColor = '#e74c3c';
                    valid = false;
                } else {
                    input.style.borderColor = '#CCCCCC';
                }
            });
            
            if (!valid) {
                e.preventDefault();
                Swal.fire({
                    title: 'Campos requeridos',
                    text: 'Por favor completa todos los campos marcados con *',
                    icon: 'warning',
                    confirmButtonColor: '#00304E'
                });
            }
        });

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