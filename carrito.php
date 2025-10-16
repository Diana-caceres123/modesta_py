<?php
// Configuración de la página
$page_title = "MODESTA - Carrito";

session_start();
include("config/database.php");

// Incluir header
include 'includes/header.php';

// Inicializar carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = array();
}

// PROCESAMIENTO DE PETICIONES AJAX
if (isset($_POST['action']) && $_POST['action'] === 'ajax') {
    if (ob_get_level()) {
        ob_clean();
    }
    
    header('Content-Type: application/json');
    
    $operation = $_POST['operation'] ?? '';
    $response = array('success' => false, 'message' => '');
    
    try {
        switch ($operation) {
            case 'add':
                $producto_id = intval($_POST['producto_id'] ?? 0);
                $cantidad = intval($_POST['cantidad'] ?? 1);
                
                if ($producto_id > 0 && $cantidad > 0) {
                    $sql = "SELECT id, nombre, precio FROM productos WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$producto_id]);
                    $producto = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($producto) {
                        if (isset($_SESSION['carrito'][$producto_id])) {
                            $_SESSION['carrito'][$producto_id] += $cantidad;
                        } else {
                            $_SESSION['carrito'][$producto_id] = $cantidad;
                        }
                        
                        $response['success'] = true;
                        $response['message'] = $producto['nombre'] . ' agregado al carrito';
                        $response['cart_count'] = array_sum($_SESSION['carrito']);
                    } else {
                        $response['message'] = 'Producto no encontrado';
                    }
                } else {
                    $response['message'] = 'Datos inválidos';
                }
                break;
                
            case 'update':
                $producto_id = intval($_POST['producto_id'] ?? 0);
                $cantidad = intval($_POST['cantidad'] ?? 0);
                
                if ($producto_id > 0 && $cantidad > 0) {
                    $_SESSION['carrito'][$producto_id] = $cantidad;
                    $response['success'] = true;
                    $response['message'] = 'Cantidad actualizada';
                    $response['cart_count'] = array_sum($_SESSION['carrito']);
                } else {
                    $response['message'] = 'Cantidad inválida';
                }
                break;
                
            case 'remove':
                $producto_id = intval($_POST['producto_id'] ?? 0);
                
                if (isset($_SESSION['carrito'][$producto_id])) {
                    unset($_SESSION['carrito'][$producto_id]);
                    $response['success'] = true;
                    $response['message'] = 'Producto eliminado';
                    $response['cart_count'] = array_sum($_SESSION['carrito']);
                } else {
                    $response['message'] = 'Producto no encontrado en el carrito';
                }
                break;
                
            case 'clear':
                $_SESSION['carrito'] = array();
                $response['success'] = true;
                $response['message'] = 'Carrito vaciado';
                $response['cart_count'] = 0;
                break;
                
            case 'get_totals':
                $total = 0;
                $items = 0;
                
                if (!empty($_SESSION['carrito'])) {
                    $productos_ids = array_keys($_SESSION['carrito']);
                    $placeholders = str_repeat('?,', count($productos_ids) - 1) . '?';
                    
                    $sql = "SELECT id, precio FROM productos WHERE id IN ($placeholders)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($productos_ids);
                    
                    while ($producto = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $cantidad = $_SESSION['carrito'][$producto['id']];
                        $total += $producto['precio'] * $cantidad;
                        $items += $cantidad;
                    }
                }
                
                $response['success'] = true;
                $response['total'] = $total;
                $response['total_formatted'] = '₲ ' . number_format($total, 0, ',', '.');
                $response['items'] = $items;
                break;
                
            default:
                $response['message'] = 'Operación no válida';
        }
        
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = 'Error: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

// PROCESAMIENTO DE FORMULARIOS NORMALES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    if (isset($_POST['agregar'])) {
        $producto_id = intval($_POST['producto_id'] ?? 0);
        $cantidad = intval($_POST['cantidad'] ?? 1);
        
        if ($producto_id > 0 && $cantidad > 0) {
            if (isset($_SESSION['carrito'][$producto_id])) {
                $_SESSION['carrito'][$producto_id] += $cantidad;
            } else {
                $_SESSION['carrito'][$producto_id] = $cantidad;
            }
        }
    }
    
    header("Location: carrito.php");
    exit;
}

// OBTENER PRODUCTOS DEL CARRITO
$productos_carrito = array();
$total_carrito = 0;
$total_items = 0;

if (!empty($_SESSION['carrito'])) {
    $productos_ids = array_keys($_SESSION['carrito']);
    $placeholders = str_repeat('?,', count($productos_ids) - 1) . '?';
    
    $sql = "SELECT * FROM productos WHERE id IN ($placeholders)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($productos_ids);
    
    while ($producto = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $cantidad = $_SESSION['carrito'][$producto['id']];
        $subtotal = $producto['precio'] * $cantidad;
        
        $producto['cantidad'] = $cantidad;
        $producto['subtotal'] = $subtotal;
        $productos_carrito[] = $producto;
        
        $total_carrito += $subtotal;
        $total_items += $cantidad;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MODESTA - Mi Carrito</title>
    <link rel="stylesheet" href="assets/css/colors.css">
    <link rel="stylesheet" href="assets/css/cart-improved.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Fuente Inter para diseño moderno -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>

<h1 class="cart-title">🛍️ Mi Carrito</h1>

<div class="cart-container">
    <?php if (empty($productos_carrito)): ?>
        <!-- CARRITO VACÍO -->
        <div class="cart-empty">
            <div class="empty-icon">🛒</div>
            <h2 class="empty-title">Tu carrito está vacío</h2>
            <p class="empty-subtitle">¡Descubre nuestra increíble colección de ropa!</p>
            <a href="catalogo.php" class="shop-now-btn">
                🛍️ Ir a Comprar
            </a>
        </div>
    <?php else: ?>
        <!-- PRODUCTOS EN EL CARRITO -->
        <div class="cart-items-section">
            <div class="cart-items-header">
                <h2 class="items-title">📋 Productos en tu carrito</h2>
                <button onclick="clearCart()" class="btn-clear">
                    🗑️ Vaciar carrito
                </button>
            </div>

            <?php foreach ($productos_carrito as $producto): ?>
                <div class="cart-item" id="product-<?php echo $producto['id']; ?>">
                    <div class="item-image">
                        <img src="assets/img/<?php echo htmlspecialchars($producto['imagen'] ?? 'default-product.svg'); ?>" 
                             alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                             onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=80&h=80&fit=crop'">
                    </div>
                    
                    <div class="item-details">
                        <h3><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                        <p><?php echo htmlspecialchars($producto['descripcion'] ?? ''); ?></p>
                        <div class="product-price">₲ <?php echo number_format($producto['precio'], 0, ',', '.'); ?> c/u</div>
                    </div>
                    
                    <div class="quantity-section">
                        <div class="quantity-label">Cantidad</div>
                        <div class="quantity-controls">
                            <button onclick="updateQuantity(<?php echo $producto['id']; ?>, -1)" class="qty-btn">−</button>
                            <input type="number" 
                                   class="qty-input"
                                   value="<?php echo $producto['cantidad']; ?>" 
                                   min="1" 
                                   onchange="setQuantity(<?php echo $producto['id']; ?>, this.value)">
                            <button onclick="updateQuantity(<?php echo $producto['id']; ?>, 1)" class="qty-btn">+</button>
                        </div>
                    </div>
                    
                    <div class="subtotal-section">
                        <div class="subtotal-label">Subtotal</div>
                        <div class="subtotal-amount" id="subtotal-<?php echo $producto['id']; ?>">
                            ₲ <?php echo number_format($producto['subtotal'], 0, ',', '.'); ?>
                        </div>
                    </div>
                    
                    <button onclick="removeProduct(<?php echo $producto['id']; ?>)" 
                            class="btn-remove" 
                            title="Eliminar producto">
                        🗑️
                    </button>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- RESUMEN DEL CARRITO MEJORADO -->
        <div class="cart-summary">
            <div class="summary-header">
                <h3 class="summary-title">📄 Resumen del pedido</h3>
                <p class="summary-subtitle">Detalles de tu compra</p>
            </div>

            <div class="summary-line">
                <span class="label">Productos (<?php echo $total_items; ?>):</span>
                <span class="value" id="subtotal-display">₲ <?php echo number_format($total_carrito, 0, ',', '.'); ?></span>
            </div>

            <div class="summary-line">
                <span class="label">Envío:</span>
                <span class="value free-shipping">
                    🚚 Gratis
                </span>
            </div>

            <div class="summary-line">
                <span class="label">Descuentos:</span>
                <span class="value" style="color: #27ae60;">− ₲ 0</span>
            </div>

            <div class="summary-total">
                <div class="total-label">Total a pagar</div>
                <div class="total-amount" id="total-display">₲ <?php echo number_format($total_carrito, 0, ',', '.'); ?></div>
            </div>

            <button class="btn-checkout" onclick="proceedToCheckout()">
                💳 Proceder al Checkout
            </button>

            <!-- Información adicional -->
            <div style="margin-top: 2rem; padding: 1rem; background: #f8f9fa; border-radius: 10px; font-size: 0.9rem; color: #6c757d; text-align: center;">
                <strong>🔒 Compra 100% segura</strong><br>
                Tus datos están protegidos
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Scripts del carrito -->
<script src="assets/js/cart-manager-sync.js"></script>

<script>
// Funciones mejoradas del carrito
function updateQuantity(productId, change) {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    const input = document.querySelector(`#product-${productId} .qty-input`);
    if (input) {
        const currentQty = parseInt(input.value);
        const newQty = Math.max(1, currentQty + change);
        
        if (newQty !== currentQty) {
            input.value = newQty;
            setQuantity(productId, newQty);
        }
    }
}

function setQuantity(productId, quantity) {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    quantity = Math.max(1, parseInt(quantity));
    cartManagerModestaPy.updateQuantity(productId, quantity);
    
    // Actualizar subtotal visual inmediatamente
    updateSubtotalDisplay(productId, quantity);
}

function removeProduct(productId) {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    // Confirmación con SweetAlert si está disponible
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: '¿Eliminar producto?',
            text: "Se quitará del carrito",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e74c3c',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '🗑️ Eliminar',
            cancelButtonText: 'Cancelar',
            customClass: {
                popup: 'modesta-popup'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                cartManagerModestaPy.removeFromCart(productId);
                
                // Animar salida del elemento
                const item = document.getElementById(`product-${productId}`);
                if (item) {
                    item.style.animation = 'slideOutRight 0.3s ease';
                    setTimeout(() => {
                        item.remove();
                        updateTotalsDisplay();
                        
                        // Si no quedan productos, recargar
                        if (document.querySelectorAll('.cart-item').length === 0) {
                            setTimeout(() => location.reload(), 500);
                        }
                    }, 300);
                }
            }
        });
    } else {
        // Fallback para confirmación nativa
        if (confirm('¿Eliminar este producto del carrito?')) {
            cartManagerModestaPy.removeFromCart(productId);
        }
    }
}

function clearCart() {
    if (!cartManagerModestaPy) {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    // Confirmación con SweetAlert
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: '¿Vaciar carrito?',
            text: "Se eliminarán todos los productos",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e74c3c',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '🗑️ Vaciar',
            cancelButtonText: 'Cancelar',
            customClass: {
                popup: 'modesta-popup'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                cartManagerModestaPy.clearCart().then(() => {
                    setTimeout(() => location.reload(), 1000);
                });
            }
        });
    } else {
        if (confirm('¿Vaciar todo el carrito?')) {
            cartManagerModestaPy.clearCart();
        }
    }
}

function proceedToCheckout() {
    const btn = document.querySelector('.btn-checkout');
    btn.classList.add('btn-loading');
    btn.innerHTML = '⏳ Procesando...';
    
    // Verificar que hay productos en el carrito
    const cartItems = document.querySelectorAll('.cart-item');
    if (cartItems.length === 0) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '🛒 Carrito vacío',
                text: 'Agrega algunos productos antes de proceder',
                icon: 'info',
                confirmButtonText: 'Entendido'
            });
        } else {
            alert('El carrito está vacío');
        }
        btn.classList.remove('btn-loading');
        btn.innerHTML = '💳 Proceder al Checkout';
        return;
    }
    
    // Redirigir al checkout paraguayo
    setTimeout(() => {
        window.location.href = 'checkout_paraguay.php';
    }, 1000);
}

// Función para actualizar subtotal individual
function updateSubtotalDisplay(productId, quantity) {
    // Esta función se llamará cuando se actualice la cantidad
    // El subtotal se actualizará automáticamente por el CartManager
}

// Función para actualizar totales del resumen
function updateTotalsDisplay() {
    if (cartManagerModestaPy) {
        cartManagerModestaPy.updateCartDisplay();
    }
}

// Inicialización cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Asegurar que el CartManager esté inicializado
    if (typeof cartManagerModestaPy === 'undefined') {
        cartManagerModestaPy = new CartManagerModestaPy();
    }
    
    // Animar los elementos al cargar
    const cartItems = document.querySelectorAll('.cart-item');
    cartItems.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.1}s`;
    });
    
    console.log('🛍️ Carrito MODESTA_PY con diseño mejorado cargado');
});

// Agregar animación para slideOutRight
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOutRight {
        to {
            opacity: 0;
            transform: translateX(100%);
        }
    }
    
    .modesta-popup {
        font-family: 'Inter', sans-serif !important;
    }
`;
document.head.appendChild(style);
</script>

<?php
// Incluir footer
include 'includes/footer.php';
?>

</body>
</html>