<?php
/**
 * Checkout especializado para Paraguay - MODESTA
 * Sistema completo de compra adaptado para métodos de pago paraguayos
 */

session_start();

// Configuración de errores para debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Incluir configuración de base de datos
include("config/database.php");

// Verificar que hay productos en el carrito
if (empty($_SESSION['carrito'])) {
    header("Location: carrito.php");
    exit;
}

// Manejar mensajes de error
$error_mensaje = $_SESSION['error_checkout'] ?? '';
unset($_SESSION['error_checkout']);

// Calcular totales del carrito
$subtotal = 0;
$total_items = 0;
$productos_carrito = array();

try {
    $productos_ids = array_keys($_SESSION['carrito']);
    $placeholders = str_repeat('?,', count($productos_ids) - 1) . '?';
    
    $sql = "SELECT * FROM productos WHERE id IN ($placeholders) AND activo = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($productos_ids);
    
    while ($producto = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $cantidad = $_SESSION['carrito'][$producto['id']];
        $subtotal += $producto['precio'] * $cantidad;
        $total_items += $cantidad;
        
        $producto['cantidad'] = $cantidad;
        $productos_carrito[] = $producto;
    }
} catch (Exception $e) {
    die("Error al cargar productos del carrito: " . $e->getMessage());
}

// Si no hay productos válidos, redirigir
if (empty($productos_carrito)) {
    $_SESSION['error_checkout'] = "No hay productos válidos en el carrito";
    header("Location: carrito.php");
    exit;
}

// Incluir header si existe
if (file_exists('includes/header.php')) {
    include 'includes/header.php';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MODESTA - Checkout Paraguay</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Fuentes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }

        .checkout-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
        }

        .checkout-form {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .order-summary {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            height: fit-content;
            position: sticky;
            top: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .checkout-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: #00304E;
            margin-bottom: 0.5rem;
            text-align: center;
        }

        .checkout-subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-icon {
            font-size: 1.5rem;
            margin-right: 0.8rem;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #333;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-input, .form-select {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e8ecf0;
            border-radius: 12px;
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: white;
        }

        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .form-textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e8ecf0;
            border-radius: 12px;
            font-family: 'Inter', sans-serif;
            resize: vertical;
            min-height: 100px;
            transition: all 0.3s ease;
        }

        .form-textarea:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        /* Métodos de Pago */
        .payment-methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 1.5rem 0;
        }

        .payment-option {
            border: 2px solid #e8ecf0;
            border-radius: 15px;
            padding: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            background: white;
        }

        .payment-option:hover {
            border-color: #4facfe;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .payment-option.selected {
            border-color: #4facfe;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 172, 254, 0.3);
        }

        .payment-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .payment-name {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.3rem;
        }

        .payment-desc {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .payment-option.selected .payment-desc {
            opacity: 0.9;
        }

        /* Resumen de Pedido */
        .summary-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .product-item {
            display: flex;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .product-image {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 1rem;
        }

        .product-details {
            flex: 1;
        }

        .product-name {
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
            margin-bottom: 0.2rem;
        }

        .product-quantity {
            font-size: 0.8rem;
            color: #666;
        }

        .product-price {
            font-weight: 600;
            color: #333;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .summary-line:last-child {
            border-bottom: none;
        }

        .summary-total {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 15px;
            margin-top: 1rem;
            text-align: center;
        }

        .total-label {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 0.3rem;
        }

        .total-amount {
            font-size: 1.8rem;
            font-weight: 800;
        }

        /* Botones */
        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 15px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 2rem;
            box-shadow: 0 10px 20px rgba(79, 172, 254, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(79, 172, 254, 0.4);
        }

        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .processing-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .processing-content {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            text-align: center;
            max-width: 400px;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #4facfe;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1.5rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border: 2px solid #fcc;
        }

        .success-message {
            background: #efe;
            color: #363;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            border: 2px solid #cfc;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 0 0.5rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .payment-methods {
                grid-template-columns: 1fr;
            }
            
            .checkout-form {
                padding: 1.5rem;
            }
            
            .order-summary {
                order: -1;
                position: static;
            }
        }
    </style>
</head>
<body>
    <div class="checkout-container">
        <!-- Formulario Principal -->
        <div class="checkout-form">
            <h1 class="checkout-title">🛍️ Finalizar Compra</h1>
            <p class="checkout-subtitle">Completa tus datos para confirmar tu pedido</p>
            
            <?php if ($error_mensaje): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_mensaje); ?>
                </div>
            <?php endif; ?>

            <form id="checkout-form" onsubmit="handleFormSubmit(event)">
                <!-- Información Personal -->
                <div class="section-header">
                    <span class="section-icon">👤</span>
                    <h3 class="section-title">Información Personal</h3>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="nombre">Nombre Completo *</label>
                        <input type="text" id="nombre" name="nombre" class="form-input" required 
                               placeholder="Tu nombre completo">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cedula">Cédula de Identidad</label>
                        <input type="text" id="cedula" name="cedula" class="form-input" 
                               placeholder="1.234.567" oninput="formatParaguayanCedula(event)">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="email">Email *</label>
                        <input type="email" id="email" name="email" class="form-input" required 
                               placeholder="tu@email.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="telefono">Teléfono/WhatsApp *</label>
                        <input type="tel" id="telefono" name="telefono" class="form-input" required 
                               placeholder="0984 123 456" oninput="formatParaguayanPhone(event)">
                    </div>
                </div>

                <!-- Información de Envío -->
                <div class="section-header">
                    <span class="section-icon">📍</span>
                    <h3 class="section-title">Información de Envío</h3>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="ciudad">Ciudad *</label>
                        <select id="ciudad" name="ciudad" class="form-select" required onchange="updateShippingCost()">
                            <option value="">Selecciona tu ciudad</option>
                            <optgroup label="🏙️ Área Metropolitana (Envío gratis con compras +₲300.000)">
                                <option value="Asunción">Asunción</option>
                                <option value="San Lorenzo">San Lorenzo</option>
                                <option value="Luque">Luque</option>
                                <option value="Capiatá">Capiatá</option>
                                <option value="Fernando de la Mora">Fernando de la Mora</option>
                                <option value="Lambaré">Lambaré</option>
                                <option value="Mariano Roque Alonso">Mariano Roque Alonso</option>
                                <option value="Ñemby">Ñemby</option>
                                <option value="Villa Elisa">Villa Elisa</option>
                                <option value="San Antonio">San Antonio</option>
                            </optgroup>
                            <optgroup label="🌆 Ciudades del Interior (₲35.000)">
                                <option value="Pedro Juan Caballero">Pedro Juan Caballero</option>
                                <option value="Ciudad del Este">Ciudad del Este</option>
                                <option value="Encarnación">Encarnación</option>
                                <option value="Coronel Oviedo">Coronel Oviedo</option>
                                <option value="Caaguazú">Caaguazú</option>
                            </optgroup>
                            <optgroup label="🏘️ Otras Ciudades (₲50.000)">
                                <option value="Otra">Otra ciudad</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="barrio">Barrio</label>
                        <input type="text" id="barrio" name="barrio" class="form-input" 
                               placeholder="Nombre del barrio">
                    </div>
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="direccion">Dirección Completa *</label>
                    <input type="text" id="direccion" name="direccion" class="form-input" required 
                           placeholder="Calle, número, referencias importantes">
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="notas">Notas del Pedido</label>
                    <textarea id="notas" name="notas" class="form-textarea" 
                              placeholder="Instrucciones especiales para la entrega, comentarios adicionales..."></textarea>
                </div>

                <!-- Métodos de Pago -->
                <div class="section-header">
                    <span class="section-icon">💳</span>
                    <h3 class="section-title">Método de Pago</h3>
                </div>

                <div class="payment-methods">
                    <div class="payment-option" onclick="selectPaymentMethod('transferencia', this)">
                        <span class="payment-icon">🏦</span>
                        <div class="payment-name">Transferencia</div>
                        <div class="payment-desc">Bancos paraguayos</div>
                    </div>
                    <div class="payment-option" onclick="selectPaymentMethod('giro-tigo', this)">
                        <span class="payment-icon">📞</span>
                        <div class="payment-name">Giro Tigo</div>
                        <div class="payment-desc">Envío por celular</div>
                    </div>
                    <div class="payment-option" onclick="selectPaymentMethod('efectivo', this)">
                        <span class="payment-icon">💵</span>
                        <div class="payment-name">Contra Entrega</div>
                        <div class="payment-desc">Efectivo al recibir<br><small>+₲15.000</small></div>
                    </div>
                    <div class="payment-option" onclick="selectPaymentMethod('retiro', this)">
                        <span class="payment-icon">🏪</span>
                        <div class="payment-name">Retiro en Tienda</div>
                        <div class="payment-desc">Sin costo adicional</div>
                    </div>
                </div>

                <button type="submit" id="submit-button" class="btn-submit" disabled>
                    🚀 Selecciona un método de pago
                </button>
            </form>
        </div>

        <!-- Resumen del Pedido -->
        <div class="order-summary">
            <h3 class="summary-title">📋 Resumen del Pedido</h3>
            
            <div class="products-list">
                <?php foreach ($productos_carrito as $producto): ?>
                <div class="product-item">
                    <img src="assets/img/<?php echo htmlspecialchars($producto['imagen'] ?? 'default-product.svg'); ?>" 
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                         class="product-image"
                         onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=50&h=50&fit=crop'">
                    <div class="product-details">
                        <div class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></div>
                        <div class="product-quantity">Cantidad: <?php echo $producto['cantidad']; ?></div>
                    </div>
                    <div class="product-price">
                        ₲ <?php echo number_format($producto['precio'] * $producto['cantidad'], 0, ',', '.'); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="summary-line">
                <span>Subtotal (<?php echo $total_items; ?> productos):</span>
                <span id="subtotal-amount">₲ <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
            </div>

            <div class="summary-line">
                <span>Costo de envío:</span>
                <span id="shipping-cost">-</span>
            </div>

            <div class="summary-line">
                <span>Costo adicional:</span>
                <span id="additional-cost">₲ 0</span>
            </div>

            <div class="summary-total">
                <div class="total-label">Total a Pagar</div>
                <div class="total-amount" id="final-total">₲ <?php echo number_format($subtotal, 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>

    <!-- Overlay de Procesamiento -->
    <div class="processing-overlay" id="processing-overlay">
        <div class="processing-content">
            <div class="spinner"></div>
            <h3>🛍️ Procesando tu pedido...</h3>
            <p>Por favor espera mientras confirmamos tu compra</p>
        </div>
    </div>

    <script>
        // Variables globales
        let selectedPaymentMethod = null;
        const baseSubtotal = <?php echo $subtotal; ?>;
        let currentShippingCost = 0;
        let currentAdditionalCost = 0;

        // Seleccionar método de pago
        function selectPaymentMethod(method, element) {
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            element.classList.add('selected');
            selectedPaymentMethod = method;
            
            updateAdditionalCosts();
            updateTotalAmount();
            updateSubmitButton();
        }

        // Actualizar costo de envío
        function updateShippingCost() {
            const ciudad = document.getElementById('ciudad').value;
            const shippingElement = document.getElementById('shipping-cost');
            
            let shippingCost = 0;
            
            const ciudadesGratis = [
                'Asunción', 'San Lorenzo', 'Luque', 'Capiatá', 'Fernando de la Mora',
                'Lambaré', 'Mariano Roque Alonso', 'Ñemby', 'Villa Elisa', 'San Antonio'
            ];
            
            const ciudadesInterior = [
                'Pedro Juan Caballero', 'Ciudad del Este', 'Encarnación', 
                'Coronel Oviedo', 'Caaguazú'
            ];
            
            if (ciudadesGratis.includes(ciudad)) {
                if (baseSubtotal >= 300000) {
                    shippingCost = 0;
                    shippingElement.innerHTML = '<span style="color: #28a745;">🚚 Gratis</span>';
                } else {
                    shippingCost = 15000;
                    shippingElement.textContent = `₲ ${shippingCost.toLocaleString()}`;
                }
            } else if (ciudadesInterior.includes(ciudad)) {
                shippingCost = 35000;
                shippingElement.textContent = `₲ ${shippingCost.toLocaleString()}`;
            } else if (ciudad === 'Otra') {
                shippingCost = 50000;
                shippingElement.textContent = `₲ ${shippingCost.toLocaleString()}`;
            } else {
                shippingElement.textContent = '-';
            }
            
            currentShippingCost = shippingCost;
            updateAdditionalCosts();
            updateTotalAmount();
        }

        // Actualizar costos adicionales
        function updateAdditionalCosts() {
            const additionalElement = document.getElementById('additional-cost');
            const shippingElement = document.getElementById('shipping-cost');
            
            if (selectedPaymentMethod === 'efectivo') {
                currentAdditionalCost = 15000;
                additionalElement.textContent = `₲ ${currentAdditionalCost.toLocaleString()}`;
                additionalElement.parentElement.style.display = 'flex';
            } else if (selectedPaymentMethod === 'retiro') {
                currentAdditionalCost = 0;
                currentShippingCost = 0;
                shippingElement.innerHTML = '<span style="color: #28a745;">Sin costo</span>';
                additionalElement.textContent = '₲ 0';
                additionalElement.parentElement.style.display = 'none';
            } else {
                currentAdditionalCost = 0;
                additionalElement.textContent = '₲ 0';
                additionalElement.parentElement.style.display = 'none';
            }
        }

        // Actualizar total
        function updateTotalAmount() {
            const newTotal = baseSubtotal + currentShippingCost + currentAdditionalCost;
            const finalTotalElement = document.getElementById('final-total');
            finalTotalElement.textContent = `₲ ${newTotal.toLocaleString()}`;
        }

        // Actualizar botón de envío
        function updateSubmitButton() {
            const button = document.getElementById('submit-button');
            
            switch(selectedPaymentMethod) {
                case 'transferencia':
                    button.innerHTML = '🏦 Generar Datos de Transferencia';
                    break;
                case 'giro-tigo':
                    button.innerHTML = '📞 Generar Instrucciones de Giro';
                    break;
                case 'efectivo':
                    button.innerHTML = '💵 Confirmar Contra Entrega';
                    break;
                case 'retiro':
                    button.innerHTML = '🏪 Confirmar Retiro en Tienda';
                    break;
                default:
                    button.innerHTML = '🚀 Finalizar Compra';
            }
            
            button.disabled = false;
        }

        // Formatear teléfono paraguayo
        function formatParaguayanPhone(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length >= 3) {
                if (value.startsWith('09')) {
                    value = value.replace(/(\d{4})(\d{3})(\d{3})/, '$1 $2 $3');
                } else if (value.startsWith('02')) {
                    value = value.replace(/(\d{3})(\d{3})(\d{4})/, '$1 $2 $3');
                }
            }
            
            e.target.value = value;
        }

        // Formatear cédula paraguaya
        function formatParaguayanCedula(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length > 0) {
                value = value.replace(/(\d{1})(\d{3})(\d{3})/, '$1.$2.$3');
            }
            
            e.target.value = value;
        }

        // Manejar envío del formulario
        function handleFormSubmit(event) {
            event.preventDefault();
            
            if (!validateForm()) {
                return;
            }
            
            if (!selectedPaymentMethod) {
                Swal.fire({
                    title: 'Método de pago requerido',
                    text: 'Por favor selecciona un método de pago',
                    icon: 'warning'
                });
                return;
            }
            
            processPayment();
        }

        // Procesar pago
        function processPayment() {
            showProcessing(true);
            
            const formData = getFormData();
            formData.append('metodo_pago', selectedPaymentMethod);
            
            fetch('php/procesar_checkout_paraguay.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.text();
            })
            .then(data => {
                console.log('Response data:', data);
                showProcessing(false);
                
                // Verificar si hay redirección
                if (data.includes('confirmacion_paraguay.php') || data.includes('Location:')) {
                    // Buscar URL de redirección
                    const match = data.match(/Location:\s*(.+)/);
                    if (match) {
                        window.location.href = match[1].trim();
                    } else {
                        window.location.href = 'confirmacion_paraguay.php';
                    }
                } else if (data.includes('error') || data.includes('Error')) {
                    Swal.fire({
                        title: 'Error al procesar',
                        text: 'Hubo un problema al procesar tu pedido. Por favor intenta nuevamente.',
                        icon: 'error'
                    });
                } else {
                    // Éxito - recargar para ver el resultado
                    window.location.reload();
                }
            })
            .catch(error => {
                showProcessing(false);
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error de conexión',
                    text: 'No se pudo conectar con el servidor. Por favor verifica tu conexión e intenta nuevamente.',
                    icon: 'error'
                });
            });
        }

        // Obtener datos del formulario
        function getFormData() {
            const formData = new FormData();
            const form = document.getElementById('checkout-form');
            
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                if (input.name && input.value) {
                    formData.append(input.name, input.value);
                }
            });
            
            // Agregar totales calculados
            const currentTotal = baseSubtotal + currentShippingCost + currentAdditionalCost;
            formData.append('total', currentTotal);
            formData.append('subtotal', baseSubtotal);
            formData.append('costo_envio', currentShippingCost);
            formData.append('costo_adicional', currentAdditionalCost);
            
            return formData;
        }

        // Validar formulario
        function validateForm() {
            const requiredFields = ['nombre', 'email', 'telefono', 'ciudad', 'direccion'];
            let isValid = true;
            
            requiredFields.forEach(fieldName => {
                const field = document.getElementById(fieldName);
                if (!field.value.trim()) {
                    field.style.borderColor = '#e74c3c';
                    isValid = false;
                } else {
                    field.style.borderColor = '#e8ecf0';
                }
            });
            
            // Validar email
            const email = document.getElementById('email');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email.value)) {
                email.style.borderColor = '#e74c3c';
                isValid = false;
            }
            
            // Validar teléfono paraguayo
            const telefono = document.getElementById('telefono');
            const telefonoRegex = /^[0-9+\-\s()]{8,15}$/;
            if (!telefonoRegex.test(telefono.value.replace(/\s/g, ''))) {
                telefono.style.borderColor = '#e74c3c';
                isValid = false;
            }
            
            if (!isValid) {
                Swal.fire({
                    title: 'Campos requeridos',
                    text: 'Por favor completa todos los campos requeridos correctamente',
                    icon: 'warning'
                });
            }
            
            return isValid;
        }

        // Mostrar/ocultar overlay de procesamiento
        function showProcessing(show) {
            const overlay = document.getElementById('processing-overlay');
            overlay.style.display = show ? 'flex' : 'none';
        }

        // Inicialización
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Checkout Paraguay MODESTA cargado');
            console.log('Subtotal base:', baseSubtotal);
            
            const ciudadSelect = document.getElementById('ciudad');
            ciudadSelect.addEventListener('change', updateShippingCost);
            
            updateShippingCost();
        });
    </script>
</body>
</html>

<?php
// Incluir footer si existe
if (file_exists('includes/footer.php')) {
    include 'includes/footer.php';
}
?>