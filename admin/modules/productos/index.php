<?php
session_start();

// Verificar autenticación
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header('Location: ../../index.php');
    exit;
}

// Incluir conexión a base de datos
include '../../../config/database.php';

// Configuración de paginación
$productos_por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $productos_por_pagina;

// Obtener parámetros de filtro
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$busqueda = isset($_GET['buscar']) ? $_GET['buscar'] : '';
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'id';

// Procesar eliminación de producto
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje_exito = "Producto eliminado correctamente";
    } catch(PDOException $e) {
        $mensaje_error = "Error al eliminar producto: " . $e->getMessage();
    }
}

// Construir consulta SQL
$sql = "SELECT * FROM productos WHERE 1=1";
$params = [];

if (!empty($categoria_filtro)) {
    $sql .= " AND categoria = ?";
    $params[] = $categoria_filtro;
}

if (!empty($busqueda)) {
    $sql .= " AND (nombre LIKE ? OR descripcion LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

// Aplicar ordenamiento
$orden_sql = "id DESC"; // Por defecto
switch ($orden) {
    case 'nombre':
        $orden_sql = "nombre ASC";
        break;
    case 'precio':
        $orden_sql = "precio ASC";
        break;
    case 'categoria':
        $orden_sql = "categoria ASC, nombre ASC";
        break;
    case 'stock':
        $orden_sql = "stock ASC";
        break;
}

$sql .= " ORDER BY " . $orden_sql;

try {
    // Contar total de productos
    $sql_count = str_replace("SELECT *", "SELECT COUNT(*) as total", $sql);
    $sql_count = preg_replace('/ORDER BY.*$/', '', $sql_count);
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute($params);
    $total_productos = $stmt_count->fetchColumn();
    $total_paginas = ceil($total_productos / $productos_por_pagina);
    
    // Obtener productos de la página actual
    $sql .= " LIMIT $productos_por_pagina OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener categorías para filtros
    $stmt_cat = $pdo->prepare("SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL ORDER BY categoria");
    $stmt_cat->execute();
    $categorias = $stmt_cat->fetchAll(PDO::FETCH_COLUMN);
    
} catch(PDOException $e) {
    $productos = [];
    $total_productos = 0;
    $total_paginas = 0;
    $categorias = [];
    $mensaje_error = "Error al cargar productos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Productos - MODESTA Admin</title>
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
        }
        
        .search-box {
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #4ECDC4;
        }
        
        .filter-select {
            padding: 1rem;
            border: 2px solid #E9ECEF;
            border-radius: 8px;
            font-size: 1rem;
            background: white;
        }
        
        .search-btn {
            background: #00304E;
            color: #FFD700;
            border: none;
            padding: 1rem 2rem;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .search-btn:hover {
            background: #FFD700;
            color: #00304E;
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
            font-size: 1.3rem;
            font-weight: bold;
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
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .product-name {
            font-weight: bold;
            color: #00304E;
        }
        
        .product-price {
            color: #4ECDC4;
            font-weight: bold;
        }
        
        .category-badge {
            background: #FFD700;
            color: #00304E;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .stock-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .stock-high {
            background: #4ECDC4;
            color: white;
        }
        
        .stock-medium {
            background: #FFD93D;
            color: #333;
        }
        
        .stock-low {
            background: #FF6B6B;
            color: white;
        }
        
        .actions {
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
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .pagination a, .pagination span {
            padding: 0.8rem 1.2rem;
            border: 2px solid #00304E;
            border-radius: 8px;
            text-decoration: none;
            color: #00304E;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .pagination a:hover {
            background: #00304E;
            color: #FFD700;
        }
        
        .pagination .current {
            background: #FFD700;
            color: #00304E;
            border-color: #FFD700;
        }
        
        .pagination .disabled {
            opacity: 0.5;
            cursor: not-allowed;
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
        
        @media (max-width: 768px) {
            .filters-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .page-title {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="admin-header">
        <div class="header-content">
            <div class="breadcrumb">
                <a href="../../">🛍️ Admin</a> › 📦 Productos
            </div>
            <nav class="admin-nav">
                <a href="../../" class="nav-link">Dashboard</a>
                <a href="../ofertas/" class="nav-link">Ofertas</a>
                <a href="../pedidos/" class="nav-link">Pedidos</a>
                <a href="../../../index.php" class="nav-link">Ver Tienda</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <!-- Título y botón agregar -->
        <div class="page-title">
            <h1>📦 Gestión de Productos</h1>
            <a href="crear.php" class="add-btn">+ Agregar Producto</a>
        </div>

        <!-- Mensajes -->
        <?php if (isset($mensaje_exito)): ?>
            <div class="message message-success"><?php echo $mensaje_exito; ?></div>
        <?php endif; ?>
        
        <?php if (isset($mensaje_error)): ?>
            <div class="message message-error"><?php echo $mensaje_error; ?></div>
        <?php endif; ?>

        <!-- Estadísticas rápidas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_productos; ?></div>
                <div class="stat-label">Total Productos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count($categorias); ?></div>
                <div class="stat-label">Categorías</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₲<?php echo number_format(array_sum(array_column($productos, 'precio')) / max(count($productos), 1), 0, ',', '.'); ?></div>
                <div class="stat-label">Precio Promedio</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo array_sum(array_column($productos, 'stock')); ?></div>
                <div class="stat-label">Stock Total</div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filters-section">
            <form method="GET">
                <div class="filters-grid">
                    <div class="search-box">
                        <input type="text" 
                               name="buscar" 
                               class="search-input" 
                               placeholder="Buscar productos por nombre o descripción..."
                               value="<?php echo htmlspecialchars($busqueda); ?>">
                    </div>
                    
                    <select name="categoria" class="filter-select">
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?php echo htmlspecialchars($categoria); ?>" 
                                    <?php echo $categoria_filtro === $categoria ? 'selected' : ''; ?>>
                                <?php echo ucfirst(htmlspecialchars($categoria)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="orden" class="filter-select">
                        <option value="id" <?php echo $orden === 'id' ? 'selected' : ''; ?>>Más recientes</option>
                        <option value="nombre" <?php echo $orden === 'nombre' ? 'selected' : ''; ?>>Por nombre</option>
                        <option value="precio" <?php echo $orden === 'precio' ? 'selected' : ''; ?>>Por precio</option>
                        <option value="categoria" <?php echo $orden === 'categoria' ? 'selected' : ''; ?>>Por categoría</option>
                        <option value="stock" <?php echo $orden === 'stock' ? 'selected' : ''; ?>>Por stock</option>
                    </select>
                    
                    <button type="submit" class="search-btn">Filtrar</button>
                </div>
            </form>
        </div>

        <!-- Tabla de productos -->
        <div class="products-table">
            <div class="table-header">
                Lista de Productos (<?php echo $total_productos; ?> total)
            </div>
            <div class="table-content">
                <?php if (!empty($productos)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Imagen</th>
                                <th>Producto</th>
                                <th>Categoría</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos as $producto): ?>
                                <tr>
                                    <td>
                                        <img src="../../../assets/img/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                                             alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                                             class="product-image"
                                             onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=100&h=100&fit=crop'">
                                    </td>
                                    <td>
                                        <div class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></div>
                                        <div style="color: #666; font-size: 0.9rem;">
                                            <?php echo htmlspecialchars(substr($producto['descripcion'], 0, 50)); ?>...
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($producto['categoria'])): ?>
                                            <span class="category-badge">
                                                <?php echo ucfirst(htmlspecialchars($producto['categoria'])); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #999;">Sin categoría</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="product-price">
                                            ₲ <?php echo number_format($producto['precio'], 0, ',', '.'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $stock = intval($producto['stock']);
                                        $stock_class = $stock > 10 ? 'stock-high' : ($stock > 0 ? 'stock-medium' : 'stock-low');
                                        ?>
                                        <span class="stock-badge <?php echo $stock_class; ?>">
                                            <?php echo $stock; ?> unidades
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <a href="editar.php?id=<?php echo $producto['id']; ?>" class="btn btn-edit">
                                                Editar
                                            </a>
                                            <a href="?eliminar=<?php echo $producto['id']; ?>" 
                                               class="btn btn-delete"
                                               onclick="return confirm('¿Estás seguro de eliminar este producto?')">
                                                Eliminar
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 3rem; color: #666;">
                        <h3>No se encontraron productos</h3>
                        <p>
                            <?php if (!empty($busqueda) || !empty($categoria_filtro)): ?>
                                No hay productos que coincidan con los filtros aplicados.
                            <?php else: ?>
                                Aún no tienes productos registrados.
                            <?php endif; ?>
                        </p>
                        <a href="crear.php" class="add-btn" style="margin-top: 1rem; display: inline-block;">
                            Agregar primer producto
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Paginación -->
        <?php if ($total_paginas > 1): ?>
            <nav class="pagination">
                <!-- Botón anterior -->
                <?php if ($pagina_actual > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $pagina_actual - 1])); ?>">
                        ‹ Anterior
                    </a>
                <?php else: ?>
                    <span class="disabled">‹ Anterior</span>
                <?php endif; ?>
                
                <!-- Números de página -->
                <?php
                $inicio = max(1, $pagina_actual - 2);
                $fin = min($total_paginas, $pagina_actual + 2);
                
                for ($i = $inicio; $i <= $fin; $i++):
                ?>
                    <?php if ($i == $pagina_actual): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $i])); ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <!-- Botón siguiente -->
                <?php if ($pagina_actual < $total_paginas): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $pagina_actual + 1])); ?>">
                        Siguiente ›
                    </a>
                <?php else: ?>
                    <span class="disabled">Siguiente ›</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>

    <script>
        // Confirmar eliminación
        document.querySelectorAll('.btn-delete').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('¿Estás seguro de que quieres eliminar este producto? Esta acción no se puede deshacer.')) {
                    e.preventDefault();
                }
            });
        });
        
        // Auto-submit del formulario al cambiar filtros
        document.querySelectorAll('.filter-select').forEach(select => {
            select.addEventListener('change', function() {
                this.closest('form').submit();
            });
        });
        
        console.log('📦 Módulo de Productos cargado');
    </script>
</body>
</html>