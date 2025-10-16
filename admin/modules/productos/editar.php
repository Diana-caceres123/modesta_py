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

// Obtener ID del producto
$producto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($producto_id <= 0) {
    header('Location: index.php');
    exit;
}

// Obtener datos del producto
try {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$producto_id]);
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$producto) {
        $mensaje_error = "Producto no encontrado";
        $producto = []; // Inicializar como array vacío
    }
} catch(PDOException $e) {
    $mensaje_error = "Error al cargar producto: " . $e->getMessage();
    $producto = [];
}

// Procesar formulario
if ($_POST && !empty($producto)) {
    // Validar datos
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = floatval($_POST['precio'] ?? 0);
    $categoria = trim($_POST['categoria'] ?? '');
    $categoria_nueva = trim($_POST['categoria_nueva'] ?? '');
    $talla = trim($_POST['talla'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    
    // Usar categoría nueva si se proporcionó
    if (!empty($categoria_nueva)) {
        $categoria = $categoria_nueva;
    }
    
    // Validaciones
    if (empty($nombre)) {
        $errores[] = "El nombre del producto es obligatorio";
    }
    
    if (empty($descripcion)) {
        $errores[] = "La descripción es obligatoria";
    }
    
    if ($precio <= 0) {
        $errores[] = "El precio debe ser mayor a 0";
    }
    
    if (empty($categoria)) {
        $errores[] = "Debe seleccionar o crear una categoría";
    }
    
    if ($stock < 0) {
        $errores[] = "El stock no puede ser negativo";
    }
    
    // Procesar imagen (opcional en edición)
    $imagen_nombre = $producto['imagen'] ?? 'default-product.svg'; // Mantener imagen actual por defecto
    
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $imagen = $_FILES['imagen'];
        $extension = strtolower(pathinfo($imagen['name'], PATHINFO_EXTENSION));
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($extension, $extensiones_permitidas)) {
            $errores[] = "Solo se permiten imágenes JPG, PNG, GIF o WebP";
        } elseif ($imagen['size'] > 5 * 1024 * 1024) { // 5MB
            $errores[] = "La imagen no puede ser mayor a 5MB";
        } else {
            // Generar nombre único
            $nueva_imagen = 'prod_' . uniqid() . '.' . $extension;
            $ruta_destino = '../../../assets/img/' . $nueva_imagen;
            
            if (move_uploaded_file($imagen['tmp_name'], $ruta_destino)) {
                // Eliminar imagen anterior si no es la por defecto
                if (isset($producto['imagen']) && $producto['imagen'] && $producto['imagen'] !== 'default-product.svg') {
                    $imagen_anterior = '../../../assets/img/' . $producto['imagen'];
                    if (file_exists($imagen_anterior)) {
                        unlink($imagen_anterior);
                    }
                }
                $imagen_nombre = $nueva_imagen;
            } else {
                $errores[] = "Error al subir la nueva imagen";
            }
        }
    }
    
    // Si no hay errores, actualizar en base de datos
    if (empty($errores)) {
        try {
            $sql = "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, categoria = ?, talla = ?, stock = ?, imagen = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $descripcion, $precio, $categoria, $talla, $stock, $imagen_nombre, $producto_id]);
            
            $mensaje_exito = "Producto actualizado exitosamente";
            
            // Actualizar datos del producto para mostrar en el formulario
            $producto['nombre'] = $nombre;
            $producto['descripcion'] = $descripcion;
            $producto['precio'] = $precio;
            $producto['categoria'] = $categoria;
            $producto['talla'] = $talla;
            $producto['stock'] = $stock;
            $producto['imagen'] = $imagen_nombre;
            
        } catch(PDOException $e) {
            $mensaje_error = "Error al actualizar producto: " . $e->getMessage();
        }
    } else {
        $mensaje_error = "Por favor corrige los siguientes errores:";
    }
}

// Obtener categorías existentes
try {
    $stmt_cat = $pdo->prepare("SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL ORDER BY categoria");
    $stmt_cat->execute();
    $categorias_existentes = $stmt_cat->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $categorias_existentes = [];
}

// Función helper para obtener valor seguro del array
function obtenerValor($array, $key, $default = '') {
    return isset($array[$key]) ? $array[$key] : $default;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto - MODESTA Admin</title>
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
            max-width: 1000px;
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
        }
        
        .back-btn:hover {
            background: #5A6268;
            transform: translateY(-2px);
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 2rem;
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
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #00304E;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4ECDC4;
            box-shadow: 0 0 10px rgba(78, 205, 196, 0.3);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .file-input-container {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }
        
        .file-input {
            position: absolute;
            left: -9999px;
        }
        
        .file-input-label {
            display: block;
            padding: 1rem;
            border: 2px dashed #E9ECEF;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #F8F9FA;
        }
        
        .file-input-label:hover {
            border-color: #4ECDC4;
            background: #E8F6F5;
        }
        
        .image-preview {
            margin-top: 1rem;
            text-align: center;
        }
        
        .image-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .category-input-group {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1rem;
            align-items: end;
        }
        
        .toggle-btn {
            background: #4ECDC4;
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .toggle-btn:hover {
            background: #45B7D1;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #E9ECEF;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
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
        
        .sidebar {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            height: fit-content;
        }
        
        .sidebar-header {
            background: #4ECDC4;
            color: white;
            padding: 1rem;
            font-weight: bold;
        }
        
        .sidebar-content {
            padding: 1.5rem;
        }
        
        .current-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .product-info {
            margin-bottom: 1rem;
        }
        
        .product-info label {
            font-weight: bold;
            color: #00304E;
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .product-info span {
            color: #666;
        }
        
        .quick-actions {
            margin-top: 1.5rem;
        }
        
        .quick-actions .btn {
            width: 100%;
            margin-bottom: 0.5rem;
        }
        
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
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
            margin-top: 0.5rem;
            margin-left: 1rem;
        }
        
        .help-text {
            font-size: 0.9rem;
            color: #6C757D;
            margin-top: 0.5rem;
        }
        
        .required {
            color: #DC3545;
        }
        
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .category-input-group {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .page-title {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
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
                <a href="index.php">📦 Productos</a> › 
                ✏️ Editar Producto
            </div>
            <nav class="admin-nav">
                <a href="../../" class="nav-link">Dashboard</a>
                <a href="index.php" class="nav-link">Lista Productos</a>
                <a href="../ofertas/" class="nav-link">Ofertas</a>
                <a href="../../../index.php" class="nav-link">Ver Tienda</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <!-- Título -->
        <div class="page-title">
            <h1>✏️ Editar Producto</h1>
            <a href="index.php" class="back-btn">← Volver a Lista</a>
        </div>

        <!-- Mensajes -->
        <?php if ($mensaje_exito): ?>
            <div class="message message-success">
                ✅ <?php echo $mensaje_exito; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($mensaje_error): ?>
            <div class="message message-error">
                ❌ <?php echo $mensaje_error; ?>
                <?php if (!empty($errores)): ?>
                    <ul class="error-list">
                        <?php foreach ($errores as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($producto)): ?>
        <div class="content-grid">
            <!-- Formulario Principal -->
            <div class="form-container">
                <div class="form-header">
                    📝 Editar: <?php echo htmlspecialchars(obtenerValor($producto, 'nombre', 'Producto sin nombre')); ?>
                </div>
                <div class="form-content">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-grid">
                            <!-- Nombre -->
                            <div class="form-group">
                                <label for="nombre">Nombre del Producto <span class="required">*</span></label>
                                <input type="text" 
                                       id="nombre" 
                                       name="nombre" 
                                       value="<?php echo htmlspecialchars(obtenerValor($producto, 'nombre')); ?>" 
                                       placeholder="Ej: Vestido Elegante Azul"
                                       required>
                                <div class="help-text">Nombre descriptivo y atractivo del producto</div>
                            </div>

                            <!-- Precio -->
                            <div class="form-group">
                                <label for="precio">Precio (₲) <span class="required">*</span></label>
                                <input type="number" 
                                       id="precio" 
                                       name="precio" 
                                       value="<?php echo obtenerValor($producto, 'precio', 0); ?>" 
                                       placeholder="Ej: 150000"
                                       min="0" 
                                       step="1000"
                                       required>
                                <div class="help-text">Precio en guaraníes (sin puntos ni comas)</div>
                            </div>

                            <!-- Descripción -->
                            <div class="form-group full-width">
                                <label for="descripcion">Descripción <span class="required">*</span></label>
                                <textarea id="descripcion" 
                                          name="descripcion" 
                                          placeholder="Describe las características, materiales, cuidados, etc."
                                          required><?php echo htmlspecialchars(obtenerValor($producto, 'descripcion')); ?></textarea>
                                <div class="help-text">Descripción detallada que ayude a los clientes a conocer el producto</div>
                            </div>

                            <!-- Categoría -->
                            <div class="form-group">
                                <label for="categoria">Categoría <span class="required">*</span></label>
                                <div class="category-input-group">
                                    <select id="categoria" name="categoria">
                                        <option value="">Seleccionar categoría...</option>
                                        <?php foreach ($categorias_existentes as $cat): ?>
                                            <option value="<?php echo htmlspecialchars($cat); ?>" 
                                                    <?php echo (obtenerValor($producto, 'categoria') === $cat) ? 'selected' : ''; ?>>
                                                <?php echo ucfirst(htmlspecialchars($cat)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="toggle-btn" onclick="toggleNuevaCategoria()">
                                        Nueva
                                    </button>
                                </div>
                                <div id="nueva-categoria-input" style="display: none; margin-top: 1rem;">
                                    <input type="text" 
                                           name="categoria_nueva" 
                                           placeholder="Nombre de nueva categoría">
                                </div>
                                <div class="help-text">Categoría actual: <strong><?php echo htmlspecialchars(obtenerValor($producto, 'categoria', 'Sin categoría')); ?></strong></div>
                            </div>

                            <!-- Stock -->
                            <div class="form-group">
                                <label for="stock">Stock Actual</label>
                                <input type="number" 
                                       id="stock" 
                                       name="stock" 
                                       value="<?php echo obtenerValor($producto, 'stock', 0); ?>" 
                                       placeholder="Ej: 10"
                                       min="0">
                                <div class="help-text">Cantidad disponible en inventario</div>
                            </div>

                            <!-- Tallas -->
                            <div class="form-group full-width">
                                <label for="talla">Tallas Disponibles</label>
                                <input type="text" 
                                       id="talla" 
                                       name="talla" 
                                       value="<?php echo htmlspecialchars(obtenerValor($producto, 'talla')); ?>" 
                                       placeholder="Ej: XS, S, M, L, XL">
                                <div class="help-text">Separar con comas. Ej: XS, S, M, L, XL</div>
                            </div>

                            <!-- Nueva Imagen -->
                            <div class="form-group full-width">
                                <label for="imagen">Cambiar Imagen del Producto</label>
                                <div class="file-input-container">
                                    <input type="file" 
                                           id="imagen" 
                                           name="imagen" 
                                           class="file-input"
                                           accept="image/*"
                                           onchange="previewImage(this)">
                                    <label for="imagen" class="file-input-label">
                                        📷 Haz clic para cambiar imagen<br>
                                        <small>JPG, PNG, GIF o WebP (máx. 5MB)</small>
                                    </label>
                                </div>
                                <div id="image-preview" class="image-preview" style="display: none;">
                                    <img id="preview-img" src="" alt="Vista previa">
                                </div>
                                <div class="help-text">Opcional. Si no seleccionas, se mantendrá la imagen actual</div>
                            </div>
                        </div>

                        <!-- Botones -->
                        <div class="form-actions">
                            <a href="index.php" class="btn btn-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">💾 Actualizar Producto</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Sidebar con información actual -->
            <div class="sidebar">
                <div class="sidebar-header">
                    📊 Información Actual
                </div>
                <div class="sidebar-content">
                    <!-- Imagen actual -->
                    <img src="../../../assets/img/<?php echo htmlspecialchars(obtenerValor($producto, 'imagen', 'default-product.svg')); ?>" 
                         alt="<?php echo htmlspecialchars(obtenerValor($producto, 'nombre', 'Producto')); ?>" 
                         class="current-image"
                         onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=300&h=200&fit=crop'">
                    
                    <!-- Datos actuales -->
                    <div class="product-info">
                        <label>ID del Producto:</label>
                        <span>#<?php echo obtenerValor($producto, 'id', 'N/A'); ?></span>
                    </div>
                    
                    <div class="product-info">
                        <label>Precio Actual:</label>
                        <span>₲ <?php echo number_format(obtenerValor($producto, 'precio', 0), 0, ',', '.'); ?></span>
                    </div>
                    
                    <div class="product-info">
                        <label>Stock Actual:</label>
                        <span><?php echo obtenerValor($producto, 'stock', 0); ?> unidades</span>
                    </div>
                    
                    <div class="product-info">
                        <label>Categoría:</label>
                        <span><?php echo ucfirst(htmlspecialchars(obtenerValor($producto, 'categoria', 'Sin categoría'))); ?></span>
                    </div>
                    
                    <?php if (obtenerValor($producto, 'talla')): ?>
                    <div class="product-info">
                        <label>Tallas:</label>
                        <span><?php echo htmlspecialchars(obtenerValor($producto, 'talla')); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Acciones rápidas -->
                    <div class="quick-actions">
                        <a href="../../../ofertas.php?producto=<?php echo obtenerValor($producto, 'id'); ?>" 
                           class="btn btn-primary">
                            🔥 Ver en Ofertas
                        </a>
                        <a href="../../../catalogo.php" 
                           class="btn btn-secondary">
                            👁️ Ver en Tienda
                        </a>
                        <a href="index.php?eliminar=<?php echo obtenerValor($producto, 'id'); ?>" 
                           class="btn btn-danger"
                           onclick="return confirm('¿Estás seguro de eliminar este producto?')">
                            🗑️ Eliminar
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Preview de imagen
        function previewImage(input) {
            const preview = document.getElementById('image-preview');
            const previewImg = document.getElementById('preview-img');
            const label = document.querySelector('.file-input-label');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                    label.innerHTML = `📷 Nueva imagen seleccionada: ${input.files[0].name}<br><small>Haz clic para cambiar</small>`;
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Toggle nueva categoría
        function toggleNuevaCategoria() {
            const select = document.getElementById('categoria');
            const nuevaInput = document.getElementById('nueva-categoria-input');
            const btn = event.target;
            
            if (nuevaInput.style.display === 'none') {
                nuevaInput.style.display = 'block';
                select.value = '';
                select.disabled = true;
                btn.textContent = 'Existente';
                btn.style.background = '#6C757D';
                nuevaInput.querySelector('input').focus();
            } else {
                nuevaInput.style.display = 'none';
                select.disabled = false;
                btn.textContent = 'Nueva';
                btn.style.background = '#4ECDC4';
                nuevaInput.querySelector('input').value = '';
            }
        }
        
        // Validación en tiempo real
        document.getElementById('precio').addEventListener('input', function() {
            if (this.value < 0) {
                this.value = 0;
            }
        });
        
        document.getElementById('stock').addEventListener('input', function() {
            if (this.value < 0) {
                this.value = 0;
            }
        });
        
        console.log('✏️ Formulario de editar producto cargado - VERSIÓN CORREGIDA');
    </script>
</body>
</html>