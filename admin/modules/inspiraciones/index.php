<?php
session_start();

// Verificar autenticación
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: ../../index.php');
    exit;
}

// Incluir conexión a base de datos
include '../../../config/database.php';

// Procesar eliminación de inspiración
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    try {
        // Obtener datos de la imagen para eliminarla del servidor
        $stmt = $pdo->prepare("SELECT imagen FROM inspiraciones WHERE id = ?");
        $stmt->execute([$_GET['eliminar']]);
        $inspiracion = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($inspiracion && !empty($inspiracion['imagen'])) {
            $ruta_imagen = '../../../assets/img/inspiraciones/' . $inspiracion['imagen'];
            if (file_exists($ruta_imagen)) {
                unlink($ruta_imagen);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM inspiraciones WHERE id = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje_exito = "Inspiración eliminada correctamente";
    } catch(PDOException $e) {
        $mensaje_error = "Error al eliminar inspiración: " . $e->getMessage();
    }
}

// Obtener todas las inspiraciones
try {
    $stmt = $pdo->prepare("SELECT * FROM inspiraciones ORDER BY orden_mostrar ASC, id DESC");
    $stmt->execute();
    $inspiraciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener estadísticas
    $total_inspiraciones = count($inspiraciones);
    $activas = count(array_filter($inspiraciones, function($i) { return $i['activo'] == 1; }));
    
} catch(PDOException $e) {
    $inspiraciones = [];
    $total_inspiraciones = 0;
    $activas = 0;
    $mensaje_error = "Error al cargar inspiraciones: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Inspiraciones - MODESTA Admin</title>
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
            max-width: 1400px;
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
        
        .add-btn {
            background: #4ECDC4;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-weight: bold;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 1.1rem;
        }
        
        .add-btn:hover {
            background: #45B7D1;
            transform: translateY(-2px);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #00304E;
        }
        
        .stat-label {
            color: #666;
            margin-top: 0.5rem;
        }
        
        .inspiraciones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .inspiracion-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .inspiracion-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .inspiracion-imagen {
            width: 100%;
            height: 300px;
            object-fit: cover;
        }
        
        .inspiracion-content {
            padding: 1.5rem;
        }
        
        .inspiracion-titulo {
            font-size: 1.2rem;
            font-weight: bold;
            color: #00304E;
            margin-bottom: 0.5rem;
        }
        
        .inspiracion-descripcion {
            color: #666;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .inspiracion-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #E9ECEF;
        }
        
        .meta-item {
            font-size: 0.9rem;
            color: #666;
        }
        
        .estado-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .estado-activa {
            background: #D4EDDA;
            color: #155724;
        }
        
        .estado-inactiva {
            background: #F8D7DA;
            color: #721C24;
        }
        
        .inspiracion-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            font-size: 0.9rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            flex: 1;
            text-align: center;
        }
        
        .btn-edit {
            background: #4ECDC4;
            color: white;
        }
        
        .btn-edit:hover {
            background: #45B7D1;
        }
        
        .btn-delete {
            background: #FF6B6B;
            color: white;
        }
        
        .btn-delete:hover {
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
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .empty-icon {
            font-size: 5rem;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .inspiraciones-grid {
                grid-template-columns: 1fr;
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
    <header class="admin-header">
        <div class="header-content">
            <div class="breadcrumb">
                <a href="../../">🛍️ Admin</a> › ✨ Inspiraciones
            </div>
            <nav class="admin-nav">
                <a href="../../" class="nav-link">Dashboard</a>
                <a href="../productos/" class="nav-link">Productos</a>
                <a href="../ofertas/" class="nav-link">Ofertas</a>
                <a href="../pedidos/" class="nav-link">Pedidos</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="page-title">
            <h1>✨ Gestión de Inspiraciones</h1>
            <a href="crear.php" class="add-btn">+ Agregar Inspiración</a>
        </div>

        <?php if (isset($mensaje_exito)): ?>
            <div class="message message-success"><?php echo $mensaje_exito; ?></div>
        <?php endif; ?>
        
        <?php if (isset($mensaje_error)): ?>
            <div class="message message-error"><?php echo $mensaje_error; ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_inspiraciones; ?></div>
                <div class="stat-label">Total Inspiraciones</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $activas; ?></div>
                <div class="stat-label">Activas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_inspiraciones - $activas; ?></div>
                <div class="stat-label">Inactivas</div>
            </div>
        </div>

        <?php if (!empty($inspiraciones)): ?>
            <div class="inspiraciones-grid">
                <?php foreach ($inspiraciones as $inspiracion): ?>
                    <div class="inspiracion-card">
                        <img src="../../../assets/img/inspiraciones/<?php echo htmlspecialchars($inspiracion['imagen']); ?>" 
                             alt="<?php echo htmlspecialchars($inspiracion['titulo']); ?>" 
                             class="inspiracion-imagen"
                             onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=400&h=300&fit=crop'">
                        
                        <div class="inspiracion-content">
                            <h3 class="inspiracion-titulo"><?php echo htmlspecialchars($inspiracion['titulo']); ?></h3>
                            
                            <?php if (!empty($inspiracion['descripcion'])): ?>
                                <p class="inspiracion-descripcion"><?php echo htmlspecialchars($inspiracion['descripcion']); ?></p>
                            <?php endif; ?>
                            
                            <div class="inspiracion-meta">
                                <span class="meta-item">Orden: <?php echo $inspiracion['orden_mostrar']; ?></span>
                                <span class="estado-badge <?php echo $inspiracion['activo'] ? 'estado-activa' : 'estado-inactiva'; ?>">
                                    <?php echo $inspiracion['activo'] ? 'Activa' : 'Inactiva'; ?>
                                </span>
                            </div>
                            
                            <div class="inspiracion-actions">
                                <a href="editar.php?id=<?php echo $inspiracion['id']; ?>" class="btn btn-edit">
                                    Editar
                                </a>
                                <a href="?eliminar=<?php echo $inspiracion['id']; ?>" 
                                   class="btn btn-delete"
                                   onclick="return confirm('¿Eliminar esta inspiración?\n\nLa imagen también será eliminada del servidor.')">
                                    Eliminar
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">✨</div>
                <h2>No hay inspiraciones todavía</h2>
                <p style="color: #666; margin: 1rem 0;">Comienza agregando imágenes inspiradoras para tus clientes</p>
                <a href="crear.php" class="add-btn" style="display: inline-block; margin-top: 1rem;">
                    + Agregar Primera Inspiración
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        console.log('✨ Módulo de Inspiraciones cargado');
    </script>
</body>
</html>