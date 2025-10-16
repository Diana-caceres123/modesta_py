<?php
/**
 * Procesador de Checkout para Paraguay - MODESTA
 * Actualizado para tu estructura de base de datos
 */

// Debugging temporal - REMOVER después de que funcione
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', '../logs/php_errors.log');

session_start();

try {
    // Verificar método POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }

    // Incluir configuración de base de datos
    require_once '../config/database.php';
    
    // Verificar que hay productos en el carrito
    if (empty($_SESSION['carrito'])) {
        throw new Exception('El carrito está vacío');
    }

    // Obtener y validar datos del formulario
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $ciudad = trim($_POST['ciudad'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $barrio = trim($_POST['barrio'] ?? '');
    $notas = trim($_POST['notas'] ?? '');
    $cedula = trim($_POST['cedula'] ?? '');
    $metodo_pago = $_POST['metodo_pago'] ?? '';
    $total = floatval($_POST['total'] ?? 0);

    // Validaciones
    $errores = [];
    
    if (empty($nombre)) $errores[] = "Nombre requerido";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errores[] = "Email válido requerido";
    if (empty($telefono)) $errores[] = "Teléfono requerido";
    if (empty($ciudad)) $errores[] = "Ciudad requerida";
    if (empty($direccion)) $errores[] = "Dirección requerida";
    if ($total <= 0) $errores[] = "Total inválido";
    
    $metodos_validos = ['transferencia', 'giro-tigo', 'efectivo', 'retiro'];
    if (!in_array($metodo_pago, $metodos_validos)) {
        $errores[] = "Método de pago inválido";
    }

    if (!empty($errores)) {
        throw new Exception(implode(", ", $errores));
    }

    // Calcular subtotal y costos
    $subtotal = 0;
    foreach ($_SESSION['carrito'] as $producto_id => $cantidad) {
        $stmt = $pdo->prepare("SELECT precio FROM productos WHERE id = ?");
        $stmt->execute([$producto_id]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($producto) {
            $subtotal += $producto['precio'] * $cantidad;
        }
    }

    // Calcular costo de envío
    $costo_envio = 0;
    $ciudades_gratis_con_minimo = [
        'Asunción', 'San Lorenzo', 'Luque', 'Capiatá', 'Fernando de la Mora', 
        'Lambaré', 'Mariano Roque Alonso', 'Ñemby', 'Villa Elisa', 'San Antonio'
    ];
    $ciudades_interior = ['Pedro Juan Caballero', 'Ciudad del Este', 'Encarnación', 'Coronel Oviedo', 'Caaguazú'];
    
    if (in_array($ciudad, $ciudades_gratis_con_minimo)) {
        if ($subtotal >= 300000) {
            $costo_envio = 0;
        } else {
            $costo_envio = 15000;
        }
    } elseif (in_array($ciudad, $ciudades_interior)) {
        $costo_envio = 35000;
    } elseif ($ciudad === 'Otra') {
        $costo_envio = 50000;
    }
    
    // Costo adicional por contra entrega
    $costo_adicional = 0;
    if ($metodo_pago === 'efectivo') {
        $costo_adicional = 15000;
    }
    
    // Retiro en tienda = sin costos
    if ($metodo_pago === 'retiro') {
        $costo_envio = 0;
        $costo_adicional = 0;
    }
    
    $total_final = $subtotal + $costo_envio + $costo_adicional;

    // Generar número de pedido único
    $numero_pedido = 'MOD-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));

    // Iniciar transacción
    $pdo->beginTransaction();

    // Insertar pedido principal - ACTUALIZADO para tu estructura
    $sql_pedido = "INSERT INTO pedidos (
        numero_pedido, nombre_cliente, email, telefono, cedula, ciudad, barrio,
        direccion, notas, subtotal, costo_envio, total, fecha, 
        estado, metodo_pago, estado_pago, estado_pedido, ip_cliente
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'pendiente', ?, 'pendiente', 'pendiente', ?)";

    $ip_cliente = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';

    $stmt_pedido = $pdo->prepare($sql_pedido);
    $stmt_pedido->execute([
        $numero_pedido, $nombre, $email, $telefono, $cedula, $ciudad, $barrio,
        $direccion, $notas, $subtotal, $costo_envio, $total_final, 
        $metodo_pago, $ip_cliente
    ]);

    $pedido_id = $pdo->lastInsertId();

    // Insertar detalles del pedido
    $sql_detalle = "INSERT INTO detalle_pedidos (pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)";
    $stmt_detalle = $pdo->prepare($sql_detalle);

    foreach ($_SESSION['carrito'] as $producto_id => $cantidad) {
        // Obtener datos del producto
        $stmt_producto = $pdo->prepare("SELECT precio, stock FROM productos WHERE id = ? AND activo = 1");
        $stmt_producto->execute([$producto_id]);
        $producto = $stmt_producto->fetch(PDO::FETCH_ASSOC);

        if ($producto) {
            // Verificar stock suficiente
            if ($producto['stock'] < $cantidad) {
                throw new Exception("Stock insuficiente para el producto ID: $producto_id");
            }

            $precio_unitario = $producto['precio'];
            $subtotal_item = $precio_unitario * $cantidad;

            $stmt_detalle->execute([$pedido_id, $producto_id, $cantidad, $precio_unitario, $subtotal_item]);

            // Actualizar stock del producto
            $stmt_update_stock = $pdo->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
            $stmt_update_stock->execute([$cantidad, $producto_id]);
        }
    }

    // Log de transacción
    try {
        $sql_log = "INSERT INTO log_transacciones (pedido_id, tipo_transaccion, accion, monto, referencia_externa, ip_origen, user_agent, fecha_evento) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt_log = $pdo->prepare($sql_log);
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'desconocido';
        
        $stmt_log->execute([$pedido_id, $metodo_pago, 'creado', $total_final, $numero_pedido, $ip, $user_agent]);
    } catch (Exception $e) {
        // Si falla el log, no es crítico, continuamos
        error_log("Error logging transaction: " . $e->getMessage());
    }

    // Confirmar transacción
    $pdo->commit();

    // Limpiar carrito
    $_SESSION['carrito'] = array();

    // Redireccionar a página de confirmación
    $url_params = http_build_query([
        'pedido' => $numero_pedido,
        'total' => $total_final,
        'nombre' => $nombre,
        'telefono' => $telefono,
        'email' => $email,
        'ciudad' => $ciudad,
        'direccion' => $direccion,
        'metodo' => $metodo_pago
    ]);
    
    header("Location: ../confirmacion_paraguay.php?" . $url_params);
    exit;

} catch (Exception $e) {
    // Rollback en caso de error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollback();
    }

    // Log del error
    error_log("Error en procesar_checkout_paraguay.php: " . $e->getMessage());

    // Redireccionar con error
    $_SESSION['error_checkout'] = "Error: " . $e->getMessage();
    header("Location: ../checkout_paraguay.php");
    exit;
}
?>