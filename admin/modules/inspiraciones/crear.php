<?php
session_start();

// Verificar autenticación
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: ../../index.php');
    exit;
}

// Incluir conexión a base de datos
include '../../../config/database.php';

$mensaje_error = '';
$mensaje_exito = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $temporada = $_POST['temporada'] ?? 'todo-el-ano';
    $categoria = $_POST['categoria'] ?? 'casual';
    $estilo = trim($_POST['estilo'] ?? '');
    $colores_principales = trim($_POST['colores_principales'] ?? '');
    $ocasion = trim($_POST['ocasion'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $activo = isset($_POST['activo']) ? 1 : 0;
    $orden_mostrar = intval($_POST['orden_mostrar'] ?? 0);
    $destacado = isset($_POST['destacado']) ? 1 : 0;
    
    // Validar campos requeridos
    if (empty($titulo)) {
        $mensaje_error = "El título es obligatorio";
    } elseif (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] === UPLOAD_ERR_NO_FILE) {
        $mensaje_error = "Debes seleccionar una imagen";
    } else {
        // Procesar imagen
        $imagen = $_FILES['imagen'];
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp'];
        $extension = strtolower(pathinfo($imagen['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, $extensiones_permitidas)) {
            $mensaje_error = "Solo se permiten imágenes JPG, PNG o WEBP";
        } elseif ($imagen['size'] > 5000000) { // 5MB máximo
            $mensaje_error = "La imagen no debe superar los 5MB";
        } else {
            // Crear directorio si no existe
            $directorio_destino = '../../../assets/img/inspiraciones/';
            if (!file_exists($directorio_destino)) {
                mkdir($directorio_destino, 0755, true);
            }
            
            // Generar nombre único para la imagen
            $nombre_imagen = uniqid('inspiracion_') . '.' . $extension;
            $ruta_destino = $directorio_destino . $nombre_imagen;
            
            if (move_uploaded_file($imagen['tmp_name'], $ruta_destino)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO inspiraciones (
                        titulo, descripcion, imagen, temporada, categoria, estilo, 
                        colores_principales, ocasion, tags, activo, orden_mostrar, destacado
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    $stmt->execute([
                        $titulo, $descripcion, $nombre_imagen, $temporada, $categoria, 
                        $estilo, $colores_principales, $ocasion, $tags, $activo, 
                        $orden_mostrar, $destacado
                    ]);
                    
                    $_SESSION['mensaje_exito'] = "Inspiración creada correctamente";
                    header('Location: index.php');
                    exit;
                    
                } catch(PDOException $e) {
                    $mensaje_error = "Error al guardar en base de datos: " . $e->getMessage();
                    // Eliminar imagen si falló la inserción
                    if (file_exists($ruta_destino)) {
                        unlink($ruta_destino);
                    }
                }
            } else {
                $mensaje_error = "Error al subir la imagen";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Inspiración - MODESTA Admin</title>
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
            max-width: 1200px;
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
        
        .page-title {
            color: #00304E;
            font-size: 2rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .back-btn {
            background: #6c757d;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: #5a6268;
        }
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            font-weight: bold;
            color: #00304E;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        
        .form-group label .required {
            color: #FF6B6B;
        }
        
        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group select,
        .form-group textarea {
            padding: 0.75rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Arial', sans-serif;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4ECDC4;
            box-shadow: 0 0 0 3px rgba(78, 205, 196, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .file-upload-wrapper {
            position: relative;
            border: 2px dashed #4ECDC4;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .file-upload-wrapper:hover {
            background: #e9ecef;
            border-color: #45B7D1;
        }
        
        .file-upload-wrapper input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            cursor: pointer;
        }
        
        .file-upload-icon {
            font-size: 3rem;
            color: #4ECDC4;
            margin-bottom: 1rem;
        }
        
        .file-upload-text {
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .file-upload-hint {
            font-size: 0.85rem;
            color: #999;
        }
        
        .preview-image {
            max-width: 300px;
            max-height: 300px;
            margin-top: 1rem;
            border-radius: 8px;
            display: none;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .checkbox-group label {
            margin: 0;
            cursor: pointer;
            font-weight: normal;
        }
        
        .form-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            justify-content: flex-end;
        }
        
        .btn {
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            font-size: 1rem;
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
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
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
        
        .helper-text {
            font-size: 0.85rem;
            color: #666;
            margin-top: 0.25rem;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="header-content">
            <div class="breadcrumb">
                <a href="../../">🛍️ Admin</a> › 
                <a href="index.php">✨ Inspiraciones</a> › 
                Agregar
            </div>
        </div>
    </header>

    <div class="container">
        <div class="page-title">
            <a href="index.php" class="back-btn">← Volver</a>
            <h1>✨ Agregar Nueva Inspiración</h1>
        </div>

        <?php if ($mensaje_exito): ?>
            <div class="message message-success"><?php echo $mensaje_exito; ?></div>
        <?php endif; ?>
        
        <?php if ($mensaje_error): ?>
            <div class="message message-error"><?php echo $mensaje_error; ?></div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    
                    <!-- Título -->
                    <div class="form-group full-width">
                        <label for="titulo">
                            Título <span class="required">*</span>
                        </label>
                        <input type="text" id="titulo" name="titulo" required 
                               placeholder="Ej: Look Casual de Primavera"
                               value="<?php echo htmlspecialchars($_POST['titulo'] ?? ''); ?>">
                        <span class="helper-text">Título descriptivo de la inspiración</span>
                    </div>

                    <!-- Descripción -->
                    <div class="form-group full-width">
                        <label for="descripcion">Descripción</label>
                        <textarea id="descripcion" name="descripcion" 
                                  placeholder="Describe esta inspiración de moda..."><?php echo htmlspecialchars($_POST['descripcion'] ?? ''); ?></textarea>
                        <span class="helper-text">Descripción opcional de la inspiración</span>
                    </div>

                    <!-- Imagen -->
                    <div class="form-group full-width">
                        <label>Imagen <span class="required">*</span></label>
                        <div class="file-upload-wrapper">
                            <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp" required onchange="previewImage(this)">
                            <div class="file-upload-icon">📷</div>
                            <div class="file-upload-text">Haz clic o arrastra una imagen aquí</div>
                            <div class="file-upload-hint">JPG, PNG o WEBP (máx. 5MB)</div>
                        </div>
                        <img id="preview" class="preview-image" alt="Vista previa">
                    </div>

                    <!-- Temporada -->
                    <div class="form-group">
                        <label for="temporada">Temporada</label>
                        <select id="temporada" name="temporada">
                            <option value="todo-el-ano">Todo el año</option>
                            <option value="primavera">Primavera</option>
                            <option value="verano">Verano</option>
                            <option value="otono">Otoño</option>
                            <option value="invierno">Invierno</option>
                        </select>
                    </div>

                    <!-- Categoría -->
                    <div class="form-group">
                        <label for="categoria">Categoría</label>
                        <select id="categoria" name="categoria">
                            <option value="casual">Casual</option>
                            <option value="formal">Formal</option>
                            <option value="fiesta">Fiesta</option>
                            <option value="trabajo">Trabajo</option>
                            <option value="playa">Playa</option>
                            <option value="deportivo">Deportivo</option>
                        </select>
                    </div>

                    <!-- Estilo -->
                    <div class="form-group">
                        <label for="estilo">Estilo</label>
                        <input type="text" id="estilo" name="estilo" 
                               placeholder="Ej: Boho, Minimalista, Vintage"
                               value="<?php echo htmlspecialchars($_POST['estilo'] ?? ''); ?>">
                    </div>

                    <!-- Colores Principales -->
                    <div class="form-group">
                        <label for="colores_principales">Colores Principales</label>
                        <input type="text" id="colores_principales" name="colores_principales" 
                               placeholder="Ej: Azul, Blanco, Beige"
                               value="<?php echo htmlspecialchars($_POST['colores_principales'] ?? ''); ?>">
                    </div>

                    <!-- Ocasión -->
                    <div class="form-group">
                        <label for="ocasion">Ocasión</label>
                        <input type="text" id="ocasion" name="ocasion" 
                               placeholder="Ej: Oficina, Cena, Evento"
                               value="<?php echo htmlspecialchars($_POST['ocasion'] ?? ''); ?>">
                    </div>

                    <!-- Tags -->
                    <div class="form-group">
                        <label for="tags">Tags</label>
                        <input type="text" id="tags" name="tags" 
                               placeholder="Ej: tendencia, comodo, elegante"
                               value="<?php echo htmlspecialchars($_POST['tags'] ?? ''); ?>">
                        <span class="helper-text">Separados por comas</span>
                    </div>

                    <!-- Orden de Mostrar -->
                    <div class="form-group">
                        <label for="orden_mostrar">Orden de Visualización</label>
                        <input type="number" id="orden_mostrar" name="orden_mostrar" 
                               min="0" value="<?php echo htmlspecialchars($_POST['orden_mostrar'] ?? '0'); ?>">
                        <span class="helper-text">Número menor = aparece primero</span>
                    </div>

                    <!-- Checkboxes -->
                    <div class="form-group full-width">
                        <div class="checkbox-group">
                            <input type="checkbox" id="activo" name="activo" checked>
                            <label for="activo">Activa (visible en la galería)</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="destacado" name="destacado">
                            <label for="destacado">Destacar esta inspiración</label>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="form-actions">
                        <a href="index.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">💾 Guardar Inspiración</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('preview');
            const uploadText = input.parentElement.querySelector('.file-upload-text');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    uploadText.textContent = input.files[0].name;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Restaurar valores del formulario si hay error
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('temporada').value = '<?php echo $_POST['temporada'] ?? 'todo-el-ano'; ?>';
            document.getElementById('categoria').value = '<?php echo $_POST['categoria'] ?? 'casual'; ?>';
            
            <?php if (isset($_POST['activo'])): ?>
            document.getElementById('activo').checked = true;
            <?php endif; ?>
            
            <?php if (isset($_POST['destacado'])): ?>
            document.getElementById('destacado').checked = true;
            <?php endif; ?>
        });
        <?php endif; ?>
    </script>
</body>
</html>