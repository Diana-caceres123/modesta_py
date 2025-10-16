<?php
session_start();

// Verificar autenticación
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: ../../index.php');
    exit;
}

// Incluir conexión a base de datos
include '../../../config/database.php';

$mensaje_exito = '';
$mensaje_error = '';
$errores = [];

// Verificar que se proporcione un ID
$oferta_id = intval($_GET['id'] ?? 0);
if ($oferta_id <= 0) {
    header('Location: ./');
    exit;
}

// Procesar eliminación si se solicita
if (isset($_GET['eliminar']) && $_GET['eliminar'] == $oferta_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM ofertas WHERE id = ?");
        $stmt->execute([$oferta_id]);
        header('Location: ./?mensaje=eliminada');
        exit;
    } catch(PDOException $e) {
        $mensaje_error = "Error al eliminar oferta: " . $e->getMessage();
    }
}

// Obtener datos de la oferta
try {
    $stmt_oferta = $pdo->prepare("
        SELECT o.*, p.nombre as producto_nombre, p.precio as producto_precio, p.imagen as producto_imagen
        FROM ofertas o 
        LEFT JOIN productos p ON o.producto_id = p.id 
        WHERE o.id = ?
    ");
    $stmt_oferta->execute([$oferta_id]);
    $oferta = $stmt_oferta->fetch(PDO::FETCH_ASSOC);
    
    if (!$oferta) {
        header('Location: ./');
        exit;
    }
} catch(PDOException $e) {
    $mensaje_error = "Error al cargar la oferta: " . $e->getMessage();
    $oferta = null;
}

// Obtener lista de productos para el select
try {
    $stmt_productos = $pdo->prepare("SELECT id, nombre, precio, imagen FROM productos ORDER BY nombre ASC");
    $stmt_productos->execute();
    $productos = $stmt_productos->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $productos = [];
    $mensaje_error = "Error al cargar productos: " . $e->getMessage();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $oferta) {
    // Validaciones
    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $producto_id = intval($_POST['producto_id'] ?? 0);
    $descuento_porcentaje = floatval($_POST['descuento_porcentaje'] ?? 0);
    $tipo_oferta = trim($_POST['tipo_oferta'] ?? '');
    $fecha_inicio = $_POST['fecha_inicio'] ?? '';
    $fecha_fin = $_POST['fecha_fin'] ?? '';
    $activa = isset($_POST['activa']) ? 1 : 0;
    
    // Validar campos obligatorios
    if (empty($titulo)) {
        $errores[] = "El título es obligatorio";
    }
    
    if (empty($descripcion)) {
        $errores[] = "La descripción es obligatoria";
    }
    
    if ($producto_id <= 0) {
        $errores[] = "Debe seleccionar un producto";
    }
    
    if ($descuento_porcentaje <= 0 || $descuento_porcentaje > 100) {
        $errores[] = "El descuento debe ser entre 1% y 100%";
    }
    
    if (empty($fecha_inicio)) {
        $errores[] = "La fecha de inicio es obligatoria";
    }
    
    if (empty($fecha_fin)) {
        $errores[] = "La fecha de fin es obligatoria";
    }
    
    // Validar fechas
    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        $inicio = new DateTime($fecha_inicio);
        $fin = new DateTime($fecha_fin);
        
        if ($inicio > $fin) {
            $errores[] = "La fecha de inicio no puede ser posterior a la fecha de fin";
        }
    }
    
    // Verificar que el producto existe
    if ($producto_id > 0) {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM productos WHERE id = ?");
            $stmt_check->execute([$producto_id]);
            if (!$stmt_check->fetch()) {
                $errores[] = "El producto seleccionado no existe";
            }
        } catch(PDOException $e) {
            $errores[] = "Error al verificar el producto";
        }
    }
    
    // Si no hay errores, actualizar la oferta
    if (empty($errores)) {
        try {
            $sql = "UPDATE ofertas SET 
                    titulo = ?, 
                    descripcion = ?, 
                    producto_id = ?, 
                    descuento_porcentaje = ?, 
                    tipo_oferta = ?, 
                    fecha_inicio = ?, 
                    fecha_fin = ?, 
                    activa = ?
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $resultado = $stmt->execute([
                $titulo,
                $descripcion,
                $producto_id,
                $descuento_porcentaje,
                $tipo_oferta,
                $fecha_inicio,
                $fecha_fin,
                $activa,
                $oferta_id
            ]);
            
            if ($resultado) {
                $mensaje_exito = "Oferta actualizada exitosamente";
                
                // Recargar datos de la oferta actualizada
                $stmt_oferta->execute([$oferta_id]);
                $oferta = $stmt_oferta->fetch(PDO::FETCH_ASSOC);
            } else {
                $mensaje_error = "Error al actualizar la oferta";
            }
            
        } catch(PDOException $e) {
            $mensaje_error = "Error de base de datos: " . $e->getMessage();
        }
    }
}

// Valores para el formulario (usar datos POST si hay errores, sino datos de la BD)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errores)) {
    $form_data = [
        'titulo' => $_POST['titulo'] ?? '',
        'descripcion' => $_POST['descripcion'] ?? '',
        'producto_id' => $_POST['producto_id'] ?? '',
        'descuento_porcentaje' => $_POST['descuento_porcentaje'] ?? '',
        'tipo_oferta' => $_POST['tipo_oferta'] ?? '',
        'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
        'fecha_fin' => $_POST['fecha_fin'] ?? '',
        'activa' => isset($_POST['activa'])
    ];
} else {
    $form_data = [
        'titulo' => $oferta['titulo'] ?? '',
        'descripcion' => $oferta['descripcion'] ?? '',
        'producto_id' => $oferta['producto_id'] ?? '',
        'descuento_porcentaje' => $oferta['descuento_porcentaje'] ?? '',
        'tipo_oferta' => $oferta['tipo_oferta'] ?? 'descuento',
        'fecha_inicio' => $oferta['fecha_inicio'] ?? '',
        'fecha_fin' => $oferta['fecha_fin'] ?? '',
        'activa' => $oferta['activa'] == 1
    ];
}

// Función para verificar si la oferta está vigente
function estaVigente($fecha_inicio, $fecha_fin) {
    $hoy = date('Y-m-d');
    return $fecha_inicio <= $hoy && $fecha_fin >= $hoy;
}

// Función para verificar si la oferta ya comenzó
function yaComenzo($fecha_inicio) {
    $hoy = date('Y-m-d');
    return $fecha_inicio <= $hoy;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Oferta - MODESTA Admin</title>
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
        
        .admin-nav {
            display: flex;
            gap: 1rem;
        }
        
        .nav-link {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .page-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .page-title h1 {
            color: #00304E;
            font-size: 2.5rem;
            font-weight: bold;
        }
        
        .back-btn {
            background: #6C757D;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1.1rem;
        }
        
        .back-btn:hover {
            background: #5A6268;
            transform: translateY(-2px);
        }
        
        .status-alert {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .status-vigente {
            border-color: #28A745;
            background-color: #D4EDDA;
        }
        
        .status-futura {
            border-color: #17A2B8;
            background-color: #D1ECF1;
        }
        
        .status-expirada {
            border-color: #DC3545;
            background-color: #F8D7DA;
        }
        
        .status-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .status-text {
            font-weight: bold;
        }
        
        .status-dates {
            font-size: 0.9rem;
            color: #666;
        }
        
        .form-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .form-header {
            background: #00304E;
            color: #FFD700;
            padding: 1.5rem;
            font-size: 1.3rem;
            font-weight: bold;
        }
        
        .form-content {
            padding: 2rem;
        }
        
        .form-grid {
            display: grid;
            gap: 1.5rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        label {
            font-weight: bold;
            color: #00304E;
            margin-bottom: 0.5rem;
        }
        
        .required {
            color: #FF6B6B;
        }
        
        input, select, textarea {
            padding: 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #4ECDC4;
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .product-preview {
            display: none;
            background: #F8F9FA;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
            border: 2px solid #E9ECEF;
        }
        
        .product-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .product-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .product-details h4 {
            color: #00304E;
            margin-bottom: 0.5rem;
        }
        
        .product-price {
            color: #4ECDC4;
            font-weight: bold;
        }
        
        .discount-preview {
            background: #E8F5E8;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
            border: 2px solid #4ECDC4;
        }
        
        .price-comparison {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .original-price {
            text-decoration: line-through;
            color: #6C757D;
            font-size: 1.1rem;
        }
        
        .final-price {
            color: #FF6B6B;
            font-weight: bold;
            font-size: 1.3rem;
        }
        
        .savings {
            background: #FF6B6B;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: bold;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin: 0;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #E9ECEF;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            font-size: 1.1rem;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: #4ECDC4;
            color: white;
        }
        
        .btn-primary:hover {
            background: #45B7D1;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6C757D;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5A6268;
        }
        
        .btn-danger {
            background: #FF6B6B;
            color: white;
        }
        
        .btn-danger:hover {
            background: #FF5252;
        }
        
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: bold;
        }
        
        .message-success {
            background: #D4EDDA;
            border: 1px solid #C3E6CB;
            color: #155724;
        }
        
        .message-error {
            background: #F8D7DA;
            border: 1px solid #F5C6CB;
            color: #721C24;
        }
        
        .error-list {
            list-style: none;
            padding: 0;
        }
        
        .error-list li {
            margin-bottom: 0.5rem;
        }
        
        .error-list li:before {
            content: "❌ ";
            margin-right: 0.5rem;
        }
        
        .form-help {
            font-size: 0.9rem;
            color: #6C757D;
            margin-top: 0.25rem;
        }
        
        .warning-text {
            color: #856404;
            background: #FFF3CD;
            padding: 0.5rem;
            border-radius: 5px;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .container {
                padding: 0 1rem;
            }
            
            .status-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="admin-header">
        <div class="header-content">
            <div class="breadcrumb">
                <a href="../../">🛍️ Admin</a> › 
                <a href="./">🏷️ Ofertas</a> › 
                ✏️ Editar
            </div>
            <nav class="admin-nav">
                <a href="../../" class="nav-link">Dashboard</a>
                <a href="../productos/" class="nav-link">Productos</a>
                <a href="./" class="nav-link">Ofertas</a>
                <a href="../pedidos/" class="nav-link">Pedidos</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <!-- Título y botón volver -->
        <div class="page-title">
            <h1>✏️ Editar Oferta</h1>
            <a href="./" class="back-btn">← Volver a Ofertas</a>
        </div>

        <?php if ($oferta): ?>
            <!-- Estado de la oferta -->
            <?php
            $vigente = estaVigente($oferta['fecha_inicio'], $oferta['fecha_fin']);
            $comenzo = yaComenzo($oferta['fecha_inicio']);
            
            if ($vigente && $oferta['activa']) {
                $status_class = 'status-vigente';
                $status_text = '✅ Oferta Activa y Vigente';
                $status_icon = '🟢';
            } elseif ($comenzo && !$vigente) {
                $status_class = 'status-expirada';
                $status_text = '❌ Oferta Expirada';
                $status_icon = '🔴';
            } elseif (!$comenzo) {
                $status_class = 'status-futura';
                $status_text = '⏳ Oferta Programada';
                $status_icon = '🔵';
            } else {
                $status_class = 'status-vigente';
                $status_text = '⏸️ Oferta Pausada';
                $status_icon = '🟡';
            }
            ?>
            
            <div class="status-alert <?php echo $status_class; ?>">
                <div class="status-info">
                    <div>
                        <span class="status-text"><?php echo $status_icon; ?> <?php echo $status_text; ?></span>
                        <?php if (!$oferta['activa']): ?>
                            <small style="display: block; margin-top: 0.25rem;">La oferta está desactivada</small>
                        <?php endif; ?>
                    </div>
                    <div class="status-dates">
                        <strong>Inicio:</strong> <?php echo date('d/m/Y', strtotime($oferta['fecha_inicio'])); ?> | 
                        <strong>Fin:</strong> <?php echo date('d/m/Y', strtotime($oferta['fecha_fin'])); ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Mensajes -->
        <?php if (!empty($mensaje_exito)): ?>
            <div class="message message-success">
                ✅ <?php echo $mensaje_exito; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($mensaje_error)): ?>
            <div class="message message-error">❌ <?php echo $mensaje_error; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($errores)): ?>
            <div class="message message-error">
                <strong>Por favor corrige los siguientes errores:</strong>
                <ul class="error-list">
                    <?php foreach ($errores as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($oferta): ?>
            <!-- Formulario -->
            <div class="form-container">
                <div class="form-header">
                    ✏️ Editar Información de la Oferta
                </div>
                <div class="form-content">
                    <form method="POST" id="editarOfertaForm">
                        <div class="form-grid">
                            <!-- Título -->
                            <div class="form-group">
                                <label for="titulo">Título de la Oferta <span class="required">*</span></label>
                                <input type="text" 
                                       id="titulo" 
                                       name="titulo" 
                                       value="<?php echo htmlspecialchars($form_data['titulo']); ?>"
                                       placeholder="Ej: Super Descuento de Verano"
                                       required>
                                <div class="form-help">Un título atractivo que describe la oferta</div>
                            </div>

                            <!-- Descripción -->
                            <div class="form-group">
                                <label for="descripcion">Descripción <span class="required">*</span></label>
                                <textarea id="descripcion" 
                                          name="descripcion" 
                                          placeholder="Describe los detalles de la oferta..."
                                          required><?php echo htmlspecialchars($form_data['descripcion']); ?></textarea>
                                <div class="form-help">Explica los términos y condiciones de la oferta</div>
                            </div>

                            <!-- Producto y Descuento -->
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="producto_id">Producto <span class="required">*</span></label>
                                    <select id="producto_id" name="producto_id" required>
                                        <option value="">Seleccionar producto...</option>
                                        <?php foreach ($productos as $producto): ?>
                                            <option value="<?php echo $producto['id']; ?>"
                                                    data-precio="<?php echo $producto['precio']; ?>"
                                                    data-imagen="<?php echo htmlspecialchars($producto['imagen']); ?>"
                                                    <?php echo $form_data['producto_id'] == $producto['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($producto['nombre']); ?> - ₲<?php echo number_format($producto['precio'], 0, ',', '.'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($comenzo): ?>
                                        <div class="warning-text">
                                            ⚠️ La oferta ya comenzó. Cambiar el producto puede afectar las ventas en curso.
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="form-group">
                                    <label for="descuento_porcentaje">Descuento (%) <span class="required">*</span></label>
                                    <input type="number" 
                                           id="descuento_porcentaje" 
                                           name="descuento_porcentaje" 
                                           value="<?php echo $form_data['descuento_porcentaje']; ?>"
                                           min="1" 
                                           max="100" 
                                           step="0.01"
                                           placeholder="Ej: 25"
                                           required>
                                    <div class="form-help">Porcentaje de descuento (1-100%)</div>
                                </div>
                            </div>

                            <!-- Vista previa del producto -->
                            <div id="productPreview" class="product-preview">
                                <div class="product-info">
                                    <img id="previewImage" src="" alt="Producto" class="product-image">
                                    <div class="product-details">
                                        <h4 id="previewName">Nombre del producto</h4>
                                        <div class="product-price">₲<span id="previewPrice">0</span></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Vista previa del descuento -->
                            <div id="discountPreview" class="discount-preview" style="display: none;">
                                <h4>💰 Vista Previa del Descuento</h4>
                                <div class="price-comparison">
                                    <span class="original-price">₲<span id="originalPrice">0</span></span>
                                    <span class="final-price">₲<span id="finalPrice">0</span></span>
                                    <span class="savings"><span id="savingsAmount">0</span>% OFF</span>
                                </div>
                            </div>

                            <!-- Tipo y Estado -->
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="tipo_oferta">Tipo de Oferta</label>
                                    <select id="tipo_oferta" name="tipo_oferta">
                                        <option value="descuento" <?php echo $form_data['tipo_oferta'] === 'descuento' ? 'selected' : ''; ?>>Descuento Porcentual</option>
                                        <option value="promocion" <?php echo $form_data['tipo_oferta'] === 'promocion' ? 'selected' : ''; ?>>Promoción Especial</option>
                                        <option value="liquidacion" <?php echo $form_data['tipo_oferta'] === 'liquidacion' ? 'selected' : ''; ?>>Liquidación</option>
                                        <option value="temporada" <?php echo $form_data['tipo_oferta'] === 'temporada' ? 'selected' : ''; ?>>Oferta de Temporada</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="checkbox-group">
                                        <input type="checkbox" 
                                               name="activa" 
                                               <?php echo $form_data['activa'] ? 'checked' : ''; ?>>
                                        <span>Oferta activa</span>
                                    </label>
                                    <div class="form-help">Activa o desactiva la oferta</div>
                                </div>
                            </div>

                            <!-- Fechas -->
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="fecha_inicio">Fecha de Inicio <span class="required">*</span></label>
                                    <input type="date" 
                                           id="fecha_inicio" 
                                           name="fecha_inicio" 
                                           value="<?php echo $form_data['fecha_inicio']; ?>"
                                           required>
                                    <?php if ($comenzo): ?>
                                        <div class="warning-text">
                                            ⚠️ La oferta ya comenzó. Ten cuidado al cambiar la fecha de inicio.
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="form-group">
                                    <label for="fecha_fin">Fecha de Fin <span class="required">*</span></label>
                                    <input type="date" 
                                           id="fecha_fin" 
                                           name="fecha_fin" 
                                           value="<?php echo $form_data['fecha_fin']; ?>"
                                           min="<?php echo $form_data['fecha_inicio']; ?>"
                                           required>
                                    <div class="form-help">Fecha hasta cuando será válida la oferta</div>
                                </div>
                            </div>
                        </div>

                        <!-- Botones -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                💾 Actualizar Oferta
                            </button>
                            <a href="./" class="btn btn-secondary">
                                ❌ Cancelar
                            </a>
                            <a href="?eliminar=<?php echo $oferta_id; ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('¿Estás seguro de eliminar esta oferta? Esta acción no se puede deshacer.')">
                                🗑️ Eliminar Oferta
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="message message-error">
                ❌ No se pudo cargar la oferta. Puede que no exista o haya sido eliminada.
                <br><a href="./" style="color: #721C24; text-decoration: underline;">Volver a la lista de ofertas</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Referencias a elementos
        const productoSelect = document.getElementById('producto_id');
        const descuentoInput = document.getElementById('descuento_porcentaje');
        const productPreview = document.getElementById('productPreview');
        const discountPreview = document.getElementById('discountPreview');
        const fechaInicioInput = document.getElementById('fecha_inicio');
        const fechaFinInput = document.getElementById('fecha_fin');

        // Función para actualizar vista previa del producto
        function actualizarVistaPrevia() {
            const selectedOption = productoSelect.options[productoSelect.selectedIndex];
            
            if (selectedOption.value) {
                const precio = parseFloat(selectedOption.dataset.precio) || 0;
                const imagen = selectedOption.dataset.imagen || '';
                const nombre = selectedOption.textContent.split(' - ')[0];
                
                // Mostrar vista previa del producto
                document.getElementById('previewImage').src = `../../../assets/img/${imagen}`;
                document.getElementById('previewImage').onerror = function() {
                    this.src = 'https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=100&h=100&fit=crop';
                };
                document.getElementById('previewName').textContent = nombre;
                document.getElementById('previewPrice').textContent = precio.toLocaleString('es-PY');
                
                productPreview.style.display = 'block';
                
                // Actualizar vista previa del descuento
                actualizarDescuento();
            } else {
                productPreview.style.display = 'none';
                discountPreview.style.display = 'none';
            }
        }

        // Función para actualizar cálculo de descuento
        function actualizarDescuento() {
            const selectedOption = productoSelect.options[productoSelect.selectedIndex];
            const descuento = parseFloat(descuentoInput.value) || 0;
            
            if (selectedOption.value && descuento > 0) {
                const precioOriginal = parseFloat(selectedOption.dataset.precio) || 0;
                const descuentoMonto = (precioOriginal * descuento) / 100;
                const precioFinal = precioOriginal - descuentoMonto;
                
                document.getElementById('originalPrice').textContent = precioOriginal.toLocaleString('es-PY');
                document.getElementById('finalPrice').textContent = precioFinal.toLocaleString('es-PY');
                document.getElementById('savingsAmount').textContent = descuento;
                
                discountPreview.style.display = 'block';
            } else {
                discountPreview.style.display = 'none';
            }
        }

        // Event listeners
        productoSelect.addEventListener('change', actualizarVistaPrevia);
        descuentoInput.addEventListener('input', actualizarDescuento);

        // Validación de fechas
        fechaInicioInput.addEventListener('change', function() {
            const fechaInicio = new Date(this.value);
            const fechaFin = new Date(fechaFinInput.value);
            
            if (fechaFin <= fechaInicio) {
                const nuevaFechaFin = new Date(fechaInicio);
                nuevaFechaFin.setDate(nuevaFechaFin.getDate() + 1);
                fechaFinInput.value = nuevaFechaFin.toISOString().split('T')[0];
            }
            
            fechaFinInput.min = this.value;
        });

        fechaFinInput.addEventListener('change', function() {
            const fechaInicio = new Date(fechaInicioInput.value);
            const fechaFin = new Date(this.value);
            
            if (fechaFin <= fechaInicio) {
                alert('La fecha de fin debe ser posterior a la fecha de inicio');
                this.focus();
            }
        });

        // Validación del formulario
        document.getElementById('editarOfertaForm').addEventListener('submit', function(e) {
            const titulo = document.getElementById('titulo').value.trim();
            const descripcion = document.getElementById('descripcion').value.trim();
            const productoId = document.getElementById('producto_id').value;
            const descuento = parseFloat(document.getElementById('descuento_porcentaje').value);
            
            let errores = [];
            
            if (!titulo) errores.push('El título es obligatorio');
            if (!descripcion) errores.push('La descripción es obligatoria');
            if (!productoId) errores.push('Debe seleccionar un producto');
            if (isNaN(descuento) || descuento <= 0 || descuento > 100) {
                errores.push('El descuento debe ser entre 1% y 100%');
            }
            
            if (errores.length > 0) {
                e.preventDefault();
                alert('Errores encontrados:\n\n' + errores.join('\n'));
            }
        });

        // Inicializar vista previa con datos actuales
        if (productoSelect.value) {
            actualizarVistaPrevia();
        }

        console.log('✏️ Formulario de editar oferta cargado');
    </script>
</body>
</html>