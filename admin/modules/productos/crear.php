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

// Procesar formulario
if ($_POST) {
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
    
    // Procesar imagen
    $imagen_nombre = '';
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
            $imagen_nombre = 'prod_' . uniqid() . '.' . $extension;
            $ruta_destino = '../../../assets/img/' . $imagen_nombre;
            
            if (!move_uploaded_file($imagen['tmp_name'], $ruta_destino)) {
                $errores[] = "Error al subir la imagen";
            }
        }
    } else {
        // Imagen por defecto
        $imagen_nombre = 'default-product.svg';
    }
    
    // Si no hay errores, insertar en base de datos
    if (empty($errores)) {
        try {
            $sql = "INSERT INTO productos (nombre, descripcion, precio, categoria, talla, stock, imagen) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $descripcion, $precio, $categoria, $talla, $stock, $imagen_nombre]);
            
            $mensaje_exito = "Producto creado exitosamente";
            
            // Limpiar formulario
            $nombre = $descripcion = $categoria = $talla = '';
            $precio = $stock = 0;
            
        } catch(PDOException $e) {
            $mensaje_error = "Error al crear producto: " . $e->getMessage();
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
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Producto - MODESTA Admin</title>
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
        }
        
        .back-btn:hover {
            background: #5A6268;
            transform: translateY(-2px);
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
                ➕ Crear Producto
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
            <h1>➕ Crear Nuevo Producto</h1>
            <a href="index.php" class="back-btn">← Volver a Lista</a>
        </div>

        <!-- Mensajes -->
        <?php if ($mensaje_exito): ?>
            <div class="message message-success">
                ✅ <?php echo $mensaje_exito; ?>
                <div style="margin-top: 1rem;">
                    <a href="index.php" class="btn btn-secondary">Ver Lista de Productos</a>
                    <a href="crear.php" class="btn btn-primary">Crear Otro Producto</a>
                </div>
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

        <!-- Formulario -->
        <div class="form-container">
            <div class="form-header">
                📝 Información del Producto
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
                                   value="<?php echo htmlspecialchars($nombre ?? ''); ?>" 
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
                                   value="<?php echo $precio ?? ''; ?>" 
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
                                      required><?php echo htmlspecialchars($descripcion ?? ''); ?></textarea>
                            <div class="help-text">Descripción detallada que ayude a los clientes a conocer el producto</div>
                        </div>

                        <!-- Categoría -->
                        <div class="form-group">
                            <label for="categoria">Categoría <span class="required">*</span></label>
                            <div class="category-input-group">
                                <select id="categoria" name="categoria">
                                    <option value="">Seleccionar categoría existente...</option>
                                    <?php foreach ($categorias_existentes as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat); ?>" 
                                                <?php echo (isset($categoria) && $categoria === $cat) ? 'selected' : ''; ?>>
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
                                       placeholder="Nombre de nueva categoría"
                                       value="<?php echo htmlspecialchars($categoria_nueva ?? ''); ?>">
                            </div>
                            <div class="help-text">Selecciona una existente o crea una nueva</div>
                        </div>

                        <!-- Stock -->
                        <div class="form-group">
                            <label for="stock">Stock Inicial</label>
                            <input type="number" 
                                   id="stock" 
                                   name="stock" 
                                   value="<?php echo $stock ?? '0'; ?>" 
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
                                   value="<?php echo htmlspecialchars($talla ?? ''); ?>" 
                                   placeholder="Ej: XS, S, M, L, XL">
                            <div class="help-text">Separar con comas. Ej: XS, S, M, L, XL</div>
                        </div>

                        <!-- Imagen -->
                        <div class="form-group full-width">
                            <label for="imagen">Imagen del Producto</label>
                            <div class="file-input-container">
                                <input type="file" 
                                       id="imagen" 
                                       name="imagen" 
                                       class="file-input"
                                       accept="image/*"
                                       onchange="previewImage(this)">
                                <label for="imagen" class="file-input-label">
                                    📷 Haz clic para seleccionar imagen<br>
                                    <small>JPG, PNG, GIF o WebP (máx. 5MB)</small>
                                </label>
                            </div>
                            <div id="image-preview" class="image-preview" style="display: none;">
                                <img id="preview-img" src="" alt="Vista previa">
                            </div>
                            <div class="help-text">Opcional. Si no seleccionas, se usará una imagen por defecto</div>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="form-actions">
                        <a href="index.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">💾 Guardar Producto</button>
                    </div>
                </form>
            </div>
        </div>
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
                    label.innerHTML = `📷 Imagen seleccionada: ${input.files[0].name}<br><small>Haz clic para cambiar</small>`;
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
        
        // Auto-focus en primer campo
        document.getElementById('nombre').focus();
        
        console.log('➕ Formulario de crear producto cargado');
    </script>
</body>
</html>