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
    
    <style>
        /* Estilos básicos */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
        }
        
        /* Header */
        header {
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            padding: 1rem 0;
        }
        
        header .logo {
            text-align: center;
            margin-bottom: 1rem;
        }
        
        header .logo h1 {
            color: var(--primary-blue);
            font-size: 2rem;
            font-weight: bold;
        }
        
        /* Navegación */
        nav {
            background: var(--primary-blue);
        }
        
        nav .menu {
            list-style: none;
            display: flex;
            justify-content: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0;
        }
        
        nav .menu li {
            position: relative;
        }
        
        nav .menu li a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 1rem 1.5rem;
            transition: background-color 0.3s ease;
        }
        
        nav .menu li a:hover {
            background-color: var(--primary-gold);
        }
        
        /* Submenu */
        nav .submenu {
            position: absolute;
            top: 100%;
            left: 0;
            background: var(--primary-blue);
            min-width: 200px;
            display: none;
            z-index: 1000;
        }
        
        nav .menu li:hover .submenu {
            display: block;
        }
        
        nav .submenu li a {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        /* Footer */
        footer {
            background: var(--primary-blue);
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }
        
        footer p {
            margin: 0.5rem 0;
        }
        
        footer a {
            color: var(--primary-gold);
            text-decoration: none;
        }
        
        footer a:hover {
            text-decoration: underline;
        }
        
        /* Estilos específicos del carrito */
        .cart-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .cart-title {
            text-align: center;
            color: var(--primary-blue);
            margin-bottom: 2rem;
            font-size: 2rem;
        }
        
        .cart-item {
            background: white;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            display: grid;
            grid-template-columns: 100px 1fr auto auto auto;
            gap: 20px;
            align-items: center;
            box-shadow: var(--shadow-card);
        }
        
        .cart-item:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
            transition: all 0.3s ease;
        }
        
        .item-image img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .item-details h3 {
            color: var(--primary-blue);
            margin: 0 0 10px 0;
        }
        
        .item-details p {
            color: #666;
            margin: 5px 0;
        }
        
        .product-price {
            color: var(--accent-orange);
            font-weight: bold;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .qty-btn {
            width: 30px;
            height: 30px;
            border: 2px solid var(--primary-gold);
            background: white;
            color: var(--primary-gold);
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .qty-btn:hover {
            background: var(--primary-gold);
            color: white;
        }
        
        .qty-input {
            width: 60px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 5px;
        }
        
        .btn-remove {
            background: var(--accent-red);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .btn-remove:hover {
            background: #c0392b;
        }
        
        .cart-summary {
            background: white;
            border: 2px solid var(--primary-gold);
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: var(--shadow-card);
        }
        
        .summary-line {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
        }
        
        .summary-total {
            display: flex;
            justify-content: space-between;
            font-size: 1.3rem;
            font-weight: bold;
            border-top: 2px solid var(--primary-gold);
            padding-top: 15px;
            margin-top: 15px;
            color: var(--primary-blue);
        }
        
        .btn-checkout {
            width: 100%;
            background: var(--gradient-main);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 15px;
        }
        
        .btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-button);
        }
        
        .cart-empty {
            text-align: center;
            padding: 50px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow-card);
        }
        
        .empty-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .btn-clear {
            background: var(--accent-red);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
        }
        
        .btn-clear:hover {
            background: #c0392b;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            nav .menu {
                flex-direction: column;
            }
            
            .cart-item {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 10px;
            }
        }
</head>
<body>

<h1 class="cart-title">🛍️ Mi Carrito</h1>

<div class="cart-container">
    <?php if (empty($productos_carrito)): ?>
        <!-- CARRITO VACÍO -->
        <div class="cart-empty">
            <div class="empty-icon">🛒</div>
            <h2>Tu carrito está vacío</h2>
            <p>¡Descubre nuestra increíble colección de ropa!</p>
            <a href="catalogo.php" style="background: var(--gradient-main); color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px;">
                🛍️ Ir a Comprar
            </a>
        </div>
    <?php else: ?>
        <!-- PRODUCTOS EN EL CARRITO -->
        <h1 class="cart-title">🛒 Mi Carrito</h1>
        
        <button onclick="clearCart()" class="btn-clear">🗑️ Vaciar carrito</button>

        <?php foreach ($productos_carrito as $producto): ?>
            <div class="cart-item" id="product-<?php echo $producto['id']; ?>">
                <div class="item-image">
                    <img src="img/<?php echo htmlspecialchars($producto['imagen'] ?? 'default-product.svg'); ?>" 
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
                </div>
                
                <div class="item-details">
                    <h3><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                    <p><?php echo htmlspecialchars($producto['descripcion'] ?? ''); ?></p>
                    <p class="product-price">₲ <?php echo number_format($producto['precio'], 0, ',', '.'); ?> c/u</p>
                </div>
                
                <div class="quantity-controls">
                    <button onclick="updateQuantity(<?php echo $producto['id']; ?>, -1)" class="qty-btn">-</button>
                    <input type="number" 
                           class="qty-input"
                           value="<?php echo $producto['cantidad']; ?>" 
                           min="1" 
                           onchange="setQuantity(<?php echo $producto['id']; ?>, this.value)">
                    <button onclick="updateQuantity(<?php echo $producto['id']; ?>, 1)" class="qty-btn">+</button>
                </div>
                
                <div style="text-align: center;">
                    <p><strong>Subtotal:</strong></p>
                    <p style="font-size: 1.2rem; color: var(--primary-blue); font-weight: bold;">
                        ₲ <?php echo number_format($producto['subtotal'], 0, ',', '.'); ?>
                    </p>
                </div>
                
                <button onclick="removeProduct(<?php echo $producto['id']; ?>)" 
                        class="btn-remove" 
                        title="Eliminar producto">
                    🗑️ Eliminar
                </button>
            </div>
        <?php endforeach; ?>

        <!-- RESUMEN DEL CARRITO -->
        <div class="cart-summary">
            <h3>📄 Resumen del pedido</h3>
            <div class="summary-line">
                <span>Productos (<?php echo $total_items; ?>):</span>
                <span id="subtotal-display">₲ <?php echo number_format($total_carrito, 0, ',', '.'); ?></span>
            </div>
            <div class="summary-line">
                <span>Envío:</span>
                <span style="color: var(--accent-green); font-weight: bold;">🚚 Gratis</span>
            </div>
            <div class="summary-total">
                <span>Total:</span>
                <span id="total-display">₲ <?php echo number_format($total_carrito, 0, ',', '.'); ?></span>
            </div>
            
            <button onclick="alert('Función de checkout pendiente')" class="btn-checkout">
                💳 Proceder al Checkout
            </button>
        </div>
    <?php endif; ?>
</div>


<?php
// Incluir footer
include 'includes/footer.php';
?>

<!-- Reemplazar el script original con el nuevo cart manager sincronizado -->
<script src="assets/js/cart-manager-sync.js"></script>

<script>
// Compatibilidad con funciones existentes
if (typeof updateQuantity === 'undefined') {
    window.updateQuantity = updateQuantity;
}
if (typeof setQuantity === 'undefined') {
    window.setQuantity = setQuantity;
}
if (typeof removeProduct === 'undefined') {
    window.removeProduct = removeProduct;
}
if (typeof clearCart === 'undefined') {
    window.clearCart = clearCart;
}

// Inicializar el cart manager si no existe
if (typeof cartManagerModestaPy === 'undefined') {
    cartManagerModestaPy = new CartManagerModestaPy();
}

console.log('🎉 Carrito MODESTA_PY cargado con cart manager sincronizado');
</script>

</body>
</html>