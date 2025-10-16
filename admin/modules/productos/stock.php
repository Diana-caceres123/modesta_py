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

// Procesar ajustes de stock
if ($_POST) {
    if (isset($_POST['ajuste_individual'])) {
        // Ajuste individual
        $producto_id = intval($_POST['producto_id']);
        $nuevo_stock = intval($_POST['nuevo_stock']);
        $motivo = trim($_POST['motivo'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE productos SET stock = ? WHERE id = ?");
            $stmt->execute([$nuevo_stock, $producto_id]);
            $mensaje_exito = "Stock actualizado correctamente";
        } catch(PDOException $e) {
            $mensaje_error = "Error al actualizar stock: " . $e->getMessage();
        }
    } elseif (isset($_POST['ajuste_masivo'])) {
        // Ajuste masivo
        $operacion = $_POST['operacion'] ?? '';
        $cantidad = intval($_POST['cantidad']);
        $productos_seleccionados = $_POST['productos'] ?? [];
        
        if (!empty($productos_seleccionados) && $cantidad > 0) {
            try {
                $pdo->beginTransaction();
                
                foreach ($productos_seleccionados as $producto_id) {
                    $producto_id = intval($producto_id);
                    
                    if ($operacion === 'agregar') {
                        $stmt = $pdo->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
                        $stmt->execute([$cantidad, $producto_id]);
                    } elseif ($operacion === 'restar') {
                        $stmt = $pdo->prepare("UPDATE productos SET stock = GREATEST(0, stock - ?) WHERE id = ?");
                        $stmt->execute([$cantidad, $producto_id]);
                    } elseif ($operacion === 'establecer') {
                        $stmt = $pdo->prepare("UPDATE productos SET stock = ? WHERE id = ?");
                        $stmt->execute([$cantidad, $producto_id]);
                    }
                }
                
                $pdo->commit();
                $mensaje_exito = "Stock actualizado masivamente para " . count($productos_seleccionados) . " productos";
            } catch(PDOException $e) {
                $pdo->rollBack();
                $mensaje_error = "Error en ajuste masivo: " . $e->getMessage();
            }
        } else {
            $mensaje_error = "Debe seleccionar productos y especificar una cantidad válida";
        }
    }
}

// Obtener filtros
$filtro_stock = $_GET['filtro'] ?? 'todos';
$categoria_filtro = $_GET['categoria'] ?? '';
$busqueda = $_GET['buscar'] ?? '';

// Construir consulta
$sql = "SELECT * FROM productos WHERE 1=1";
$params = [];

// Aplicar filtro de stock
switch ($filtro_stock) {
    case 'agotado':
        $sql .= " AND stock = 0";
        break;
    case 'bajo':
        $sql .= " AND stock > 0 AND stock <= 5";
        break;
    case 'medio':
        $sql .= " AND stock > 5 AND stock <= 20";
        break;
    case 'alto':
        $sql .= " AND stock > 20";
        break;
}

if (!empty($categoria_filtro)) {
    $sql .= " AND categoria = ?";
    $params[] = $categoria_filtro;
}

if (!empty($busqueda)) {
    $sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$sql .= " ORDER BY stock ASC, nombre ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener estadísticas
    $stmt_stats = $pdo->query("
        SELECT 
            COUNT(*) as total_productos,
            SUM(stock) as stock_total,
            SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as productos_agotados,
            SUM(CASE WHEN stock > 0 AND stock <= 5 THEN 1 ELSE 0 END) as productos_bajo_stock,
            SUM(CASE WHEN stock > 5 AND stock <= 20 THEN 1 ELSE 0 END) as productos_stock_medio,
            SUM(CASE WHEN stock > 20 THEN 1 ELSE 0 END) as productos_stock_alto,
            AVG(stock) as stock_promedio
        FROM productos
    ");
    $estadisticas = $stmt_stats->fetch(PDO::FETCH_ASSOC);
    
    // Obtener categorías
    $stmt_cat = $pdo->prepare("SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL ORDER BY categoria");
    $stmt_cat->execute();
    $categorias = $stmt_cat->fetchAll(PDO::FETCH_COLUMN);
    
} catch(PDOException $e) {
    $productos = [];
    $estadisticas = [];
    $categorias = [];
    $mensaje_error = "Error al cargar datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Stock - MODESTA Admin</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .stat-agotado { color: #FF6B6B; }
        .stat-bajo { color: #FFD93D; }
        .stat-medio { color: #4ECDC4; }
        .stat-alto { color: #96CEB4; }
        .stat-total { color: #00304E; }
        
        .filters-section {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 1rem;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .search-input, .filter-select {
            padding: 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .search-input:focus, .filter-select:focus {
            outline: none;
            border-color: #4ECDC4;
        }
        
        .filter-pills {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .filter-pill {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            text-decoration: none;
            font-weight: bold;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .filter-pill.active {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .pill-todos { background: #E9ECEF; color: #495057; }
        .pill-todos.active { background: #6C757D; color: white; }
        
        .pill-agotado { background: #FFE6E6; color: #721C24; }
        .pill-agotado.active { background: #FF6B6B; color: white; }
        
        .pill-bajo { background: #FFF4E6; color: #856404; }
        .pill-bajo.active { background: #FFD93D; color: #333; }
        
        .pill-medio { background: #E6F9F7; color: #155724; }
        .pill-medio.active { background: #4ECDC4; color: white; }
        
        .pill-alto { background: #E8F5E8; color: #155724; }
        .pill-alto.active { background: #96CEB4; color: white; }
        
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }
        
        .products-table {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table-header {
            background: #00304E;
            color: #FFD700;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-title {
            font-size: 1.3rem;
            font-weight: bold;
        }
        
        .select-all-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .select-all-container input {
            transform: scale(1.2);
        }
        
        .table-content {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #E9ECEF;
        }
        
        th {
            background: #F8F9FA;
            font-weight: bold;
            color: #00304E;
        }
        
        tr:hover {
            background: #F8F9FA;
        }
        
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }
        
        .product-name {
            font-weight: bold;
            color: #00304E;
        }
        
        .stock-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        
        .stock-agotado {
            background: #FF6B6B;
            color: white;
        }
        
        .stock-bajo {
            background: #FFD93D;
            color: #333;
        }
        
        .stock-medio {
            background: #4ECDC4;
            color: white;
        }
        
        .stock-alto {
            background: #96CEB4;
            color: white;
        }
        
        .stock-input {
            width: 80px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
        }
        
        .update-btn {
            background: #4ECDC4;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.3s ease;
        }
        
        .update-btn:hover {
            background: #45B7D1;
        }
        
        .bulk-actions {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            height: fit-content;
        }
        
        .bulk-header {
            background: #4ECDC4;
            color: white;
            padding: 1rem;
            font-weight: bold;
        }
        
        .bulk-content {
            padding: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #00304E;
        }
        
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #E9ECEF;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #4ECDC4;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }
        
        .btn-primary {
            background: #4ECDC4;
            color: white;
        }
        
        .btn-primary:hover {
            background: #45B7D1;
            transform: translateY(-2px);
        }
        
        .btn-warning {
            background: #FFD93D;
            color: #333;
        }
        
        .btn-warning:hover {
            background: #FFCD02;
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
        
        .selected-count {
            background: #FFD700;
            color: #333;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            font-weight: bold;
            margin-bottom: 1rem;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
                📊 Gestión de Stock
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
            <h1>📊 Gestión de Stock</h1>
            <a href="index.php" class="back-btn">← Volver a Productos</a>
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
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-number stat-total"><?php echo $estadisticas['total_productos'] ?? 0; ?></div>
                <div class="stat-label">Total Productos</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⚠️</div>
                <div class="stat-number stat-agotado"><?php echo $estadisticas['productos_agotados'] ?? 0; ?></div>
                <div class="stat-label">Agotados</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🔶</div>
                <div class="stat-number stat-bajo"><?php echo $estadisticas['productos_bajo_stock'] ?? 0; ?></div>
                <div class="stat-label">Stock Bajo (≤5)</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🔷</div>
                <div class="stat-number stat-medio"><?php echo $estadisticas['productos_stock_medio'] ?? 0; ?></div>
                <div class="stat-label">Stock Medio (6-20)</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🟢</div>
                <div class="stat-number stat-alto"><?php echo $estadisticas['productos_stock_alto'] ?? 0; ?></div>
                <div class="stat-label">Stock Alto (>20)</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-number stat-total"><?php echo $estadisticas['stock_total'] ?? 0; ?></div>
                <div class="stat-label">Stock Total</div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filters-section">
            <form method="GET">
                <div class="filters-grid">
                    <input type="text" 
                           name="buscar" 
                           class="search-input" 
                           placeholder="Buscar productos..."
                           value="<?php echo htmlspecialchars($busqueda); ?>">
                    
                    <select name="categoria" class="filter-select">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo htmlspecialchars($categoria); ?>" 
                                    <?php echo $categoria_filtro === $categoria ? 'selected' : ''; ?>>
                                <?php echo ucfirst(htmlspecialchars($categoria)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="filtro" class="filter-select" onchange="this.form.submit()">
                        <option value="todos" <?php echo $filtro_stock === 'todos' ? 'selected' : ''; ?>>Todos los niveles</option>
                        <option value="agotado" <?php echo $filtro_stock === 'agotado' ? 'selected' : ''; ?>>Agotados</option>
                        <option value="bajo" <?php echo $filtro_stock === 'bajo' ? 'selected' : ''; ?>>Stock Bajo</option>
                        <option value="medio" <?php echo $filtro_stock === 'medio' ? 'selected' : ''; ?>>Stock Medio</option>
                        <option value="alto" <?php echo $filtro_stock === 'alto' ? 'selected' : ''; ?>>Stock Alto</option>
                    </select>
                    
                    <button type="submit" class="update-btn">Filtrar</button>
                </div>
            </form>
            
            <!-- Pills de filtro rápido -->
            <div class="filter-pills">
                <a href="?filtro=todos" class="filter-pill pill-todos <?php echo $filtro_stock === 'todos' ? 'active' : ''; ?>">
                    📦 Todos (<?php echo $estadisticas['total_productos'] ?? 0; ?>)
                </a>
                <a href="?filtro=agotado" class="filter-pill pill-agotado <?php echo $filtro_stock === 'agotado' ? 'active' : ''; ?>">
                    ⚠️ Agotados (<?php echo $estadisticas['productos_agotados'] ?? 0; ?>)
                </a>
                <a href="?filtro=bajo" class="filter-pill pill-bajo <?php echo $filtro_stock === 'bajo' ? 'active' : ''; ?>">
                    🔶 Bajo (<?php echo $estadisticas['productos_bajo_stock'] ?? 0; ?>)
                </a>
                <a href="?filtro=medio" class="filter-pill pill-medio <?php echo $filtro_stock === 'medio' ? 'active' : ''; ?>">
                    🔷 Medio (<?php echo $estadisticas['productos_stock_medio'] ?? 0; ?>)
                </a>
                <a href="?filtro=alto" class="filter-pill pill-alto <?php echo $filtro_stock === 'alto' ? 'active' : ''; ?>">
                    🟢 Alto (<?php echo $estadisticas['productos_stock_alto'] ?? 0; ?>)
                </a>
            </div>
        </div>

        <div class="content-grid">
            <!-- Tabla de productos -->
            <div class="products-table">
                <div class="table-header">
                    <div class="table-title">
                        Stock de Productos (<?php echo count($productos); ?> productos)
                    </div>
                    <div class="select-all-container">
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                        <label for="selectAll">Seleccionar todos</label>
                    </div>
                </div>
                <div class="table-content">
                    <?php if (!empty($productos)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th width="40">☑️</th>
                                    <th width="60">Imagen</th>
                                    <th>Producto</th>
                                    <th width="100">Stock Actual</th>
                                    <th width="120">Nuevo Stock</th>
                                    <th width="80">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($productos as $producto): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="productos[]" value="<?php echo $producto['id']; ?>" class="product-checkbox">
                                        </td>
                                        <td>
                                            <img src="../../../assets/img/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                                                 alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                                                 class="product-image"
                                                 onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=100&h=100&fit=crop'">
                                        </td>
                                        <td>
                                            <div class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></div>
                                            <div style="color: #666; font-size: 0.9rem;">
                                                <?php echo ucfirst(htmlspecialchars($producto['categoria'] ?? 'Sin categoría')); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            $stock = intval($producto['stock']);
                                            $stock_class = 'stock-alto';
                                            if ($stock == 0) $stock_class = 'stock-agotado';
                                            elseif ($stock <= 5) $stock_class = 'stock-bajo';
                                            elseif ($stock <= 20) $stock_class = 'stock-medio';
                                            ?>
                                            <span class="stock-badge <?php echo $stock_class; ?>">
                                                <?php echo $stock; ?> unidades
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline-block;">
                                                <input type="hidden" name="ajuste_individual" value="1">
                                                <input type="hidden" name="producto_id" value="<?php echo $producto['id']; ?>">
                                                <input type="number" 
                                                       name="nuevo_stock" 
                                                       value="<?php echo $stock; ?>" 
                                                       min="0" 
                                                       class="stock-input">
                                        </td>
                                        <td>
                                                <button type="submit" class="update-btn">
                                                    💾 Guardar
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div style="text-align: center; padding: 3rem; color: #666;">
                            <h3>No se encontraron productos</h3>
                            <p>Intenta ajustar los filtros o agrega productos primero.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Panel de acciones masivas -->
            <div class="bulk-actions">
                <div class="bulk-header">
                    ⚡ Acciones Masivas
                </div>
                <div class="bulk-content">
                    <div id="selected-count" class="selected-count" style="display: none;">
                        0 productos seleccionados
                    </div>
                    
                    <form method="POST" id="bulk-form">
                        <input type="hidden" name="ajuste_masivo" value="1">
                        
                        <div class="form-group">
                            <label>Operación:</label>
                            <select name="operacion" required>
                                <option value="">Seleccionar operación...</option>
                                <option value="agregar">➕ Agregar al stock actual</option>
                                <option value="restar">➖ Restar del stock actual</option>
                                <option value="establecer">🎯 Establecer stock fijo</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Cantidad:</label>
                            <input type="number" name="cantidad" min="0" placeholder="Ej: 10" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" onclick="return confirmBulkAction()">
                            ⚡ Aplicar a Seleccionados
                        </button>
                    </form>
                    
                    <hr style="margin: 2rem 0; border: 1px solid #E9ECEF;">
                    
                    <!-- Acciones rápidas -->
                    <div style="text-align: center;">
                        <h4 style="color: #00304E; margin-bottom: 1rem;">🚀 Acciones Rápidas</h4>
                        
                        <button onclick="selectByFilter('agotado')" class="btn btn-warning" style="margin-bottom: 0.5rem;">
                            ⚠️ Seleccionar Agotados
                        </button>
                        
                        <button onclick="selectByFilter('bajo')" class="btn btn-warning" style="margin-bottom: 0.5rem;">
                            🔶 Seleccionar Stock Bajo
                        </button>
                        
                        <button onclick="clearSelection()" class="btn" style="background: #6C757D; color: white; margin-bottom: 0.5rem;">
                            🗑️ Limpiar Selección
                        </button>
                    </div>
                    
                    <hr style="margin: 2rem 0; border: 1px solid #E9ECEF;">
                    
                    <!-- Alertas automáticas -->
                    <div style="text-align: center;">
                        <h4 style="color: #00304E; margin-bottom: 1rem;">🔔 Alertas</h4>
                        
                        <?php if (($estadisticas['productos_agotados'] ?? 0) > 0): ?>
                        <div style="background: #FFE6E6; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <strong style="color: #721C24;">
                                ⚠️ <?php echo $estadisticas['productos_agotados']; ?> productos agotados
                            </strong>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (($estadisticas['productos_bajo_stock'] ?? 0) > 0): ?>
                        <div style="background: #FFF4E6; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                            <strong style="color: #856404;">
                                🔶 <?php echo $estadisticas['productos_bajo_stock']; ?> productos con stock bajo
                            </strong>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (($estadisticas['productos_agotados'] ?? 0) == 0 && ($estadisticas['productos_bajo_stock'] ?? 0) == 0): ?>
                        <div style="background: #E8F5E8; padding: 1rem; border-radius: 8px;">
                            <strong style="color: #155724;">
                                ✅ Todos los productos tienen stock adecuado
                            </strong>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Variables globales
        let selectedProducts = [];
        
        // Seleccionar/deseleccionar todos
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.product-checkbox');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
            
            updateSelectedCount();
        }
        
        // Actualizar contador de seleccionados
        function updateSelectedCount() {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            const count = checkboxes.length;
            const selectedCountDiv = document.getElementById('selected-count');
            const bulkForm = document.getElementById('bulk-form');
            
            if (count > 0) {
                selectedCountDiv.style.display = 'block';
                selectedCountDiv.textContent = `${count} producto${count > 1 ? 's' : ''} seleccionado${count > 1 ? 's' : ''}`;
                
                // Agregar inputs hidden con los IDs seleccionados
                const existingInputs = bulkForm.querySelectorAll('input[name="productos[]"]');
                existingInputs.forEach(input => input.remove());
                
                checkboxes.forEach(checkbox => {
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'productos[]';
                    hiddenInput.value = checkbox.value;
                    bulkForm.appendChild(hiddenInput);
                });
            } else {
                selectedCountDiv.style.display = 'none';
            }
        }
        
        // Seleccionar por filtro
        function selectByFilter(filter) {
            const checkboxes = document.querySelectorAll('.product-checkbox');
            
            checkboxes.forEach(checkbox => {
                const row = checkbox.closest('tr');
                const stockBadge = row.querySelector('.stock-badge');
                
                checkbox.checked = false; // Limpiar primero
                
                if (filter === 'agotado' && stockBadge.classList.contains('stock-agotado')) {
                    checkbox.checked = true;
                } else if (filter === 'bajo' && stockBadge.classList.contains('stock-bajo')) {
                    checkbox.checked = true;
                }
            });
            
            updateSelectedCount();
        }
        
        // Limpiar selección
        function clearSelection() {
            const checkboxes = document.querySelectorAll('.product-checkbox');
            const selectAll = document.getElementById('selectAll');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = false;
            });
            selectAll.checked = false;
            
            updateSelectedCount();
        }
        
        // Confirmar acción masiva
        function confirmBulkAction() {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            const operacion = document.querySelector('select[name="operacion"]').value;
            const cantidad = document.querySelector('input[name="cantidad"]').value;
            
            if (checkboxes.length === 0) {
                alert('Debe seleccionar al menos un producto');
                return false;
            }
            
            if (!operacion || !cantidad) {
                alert('Debe completar todos los campos');
                return false;
            }
            
            let operacionTexto = '';
            switch(operacion) {
                case 'agregar':
                    operacionTexto = `agregar ${cantidad} unidades al stock actual`;
                    break;
                case 'restar':
                    operacionTexto = `restar ${cantidad} unidades del stock actual`;
                    break;
                case 'establecer':
                    operacionTexto = `establecer el stock en ${cantidad} unidades`;
                    break;
            }
            
            return confirm(`¿Está seguro de ${operacionTexto} para ${checkboxes.length} producto${checkboxes.length > 1 ? 's' : ''}?`);
        }
        
        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Listener para checkboxes individuales
            document.querySelectorAll('.product-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', updateSelectedCount);
            });
            
            // Listener para formularios de stock individual
            document.querySelectorAll('form').forEach(form => {
                if (form.querySelector('input[name="ajuste_individual"]')) {
                    form.addEventListener('submit', function(e) {
                        const nuevoStock = this.querySelector('input[name="nuevo_stock"]').value;
                        if (nuevoStock < 0) {
                            e.preventDefault();
                            alert('El stock no puede ser negativo');
                            return false;
                        }
                        return confirm('¿Confirma el cambio de stock para este producto?');
                    });
                }
            });
            
            // Auto-submit para filtros
            document.querySelectorAll('.filter-select').forEach(select => {
                select.addEventListener('change', function() {
                    if (this.name !== 'filtro') { // filtro ya tiene onchange
                        this.closest('form').submit();
                    }
                });
            });
        });
        
        // Atajos de teclado
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'a') {
                e.preventDefault();
                document.getElementById('selectAll').click();
            }
            if (e.key === 'Escape') {
                clearSelection();
            }
        });
        
        console.log('📊 Módulo de gestión de stock cargado');
        console.log('⌨️ Atajos disponibles:');
        console.log('   Ctrl+A: Seleccionar todos');
        console.log('   ESC: Limpiar selección');
    </script>
</body>
</html>