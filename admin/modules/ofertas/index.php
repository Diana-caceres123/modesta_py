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
$ofertas_por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $ofertas_por_pagina;

// Obtener parámetros de filtro
$estado_filtro = isset($_GET['estado']) ? $_GET['estado'] : '';
$tipo_filtro = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$busqueda = isset($_GET['buscar']) ? $_GET['buscar'] : '';
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'id';

// Procesar eliminación de oferta
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM ofertas WHERE id = ?");
        $stmt->execute([$_GET['eliminar']]);
        $mensaje_exito = "Oferta eliminada correctamente";
    } catch(PDOException $e) {
        $mensaje_error = "Error al eliminar oferta: " . $e->getMessage();
    }
}

// Procesar cambio de estado
if (isset($_GET['toggle_estado']) && is_numeric($_GET['toggle_estado'])) {
    try {
        $stmt = $pdo->prepare("UPDATE ofertas SET activa = NOT activa WHERE id = ?");
        $stmt->execute([$_GET['toggle_estado']]);
        $mensaje_exito = "Estado de oferta actualizado correctamente";
    } catch(PDOException $e) {
        $mensaje_error = "Error al actualizar estado: " . $e->getMessage();
    }
}

// Construir consulta SQL
$sql = "SELECT o.*, p.nombre as producto_nombre, p.imagen as producto_imagen 
        FROM ofertas o 
        LEFT JOIN productos p ON o.producto_id = p.id 
        WHERE 1=1";
$params = [];

if (!empty($estado_filtro)) {
    if ($estado_filtro === 'activa') {
        $sql .= " AND o.activa = 1";
    } else if ($estado_filtro === 'inactiva') {
        $sql .= " AND o.activa = 0";
    }
}

if (!empty($tipo_filtro)) {
    $sql .= " AND o.tipo_oferta = ?";
    $params[] = $tipo_filtro;
}

if (!empty($busqueda)) {
    $sql .= " AND (o.titulo LIKE ? OR o.descripcion LIKE ? OR p.nombre LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

// Aplicar ordenamiento
$orden_sql = "o.id DESC"; // Por defecto
switch ($orden) {
    case 'titulo':
        $orden_sql = "o.titulo ASC";
        break;
    case 'descuento':
        $orden_sql = "o.descuento_porcentaje DESC";
        break;
    case 'fecha_inicio':
        $orden_sql = "o.fecha_inicio DESC";
        break;
    case 'fecha_fin':
        $orden_sql = "o.fecha_fin ASC";
        break;
    case 'tipo':
        $orden_sql = "o.tipo_oferta ASC, o.titulo ASC";
        break;
}

$sql .= " ORDER BY " . $orden_sql;

try {
    // Contar total de ofertas
    $sql_count = str_replace("SELECT o.*, p.nombre as producto_nombre, p.imagen as producto_imagen", "SELECT COUNT(*) as total", $sql);
    $sql_count = preg_replace('/ORDER BY.*$/', '', $sql_count);
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute($params);
    $total_ofertas = $stmt_count->fetchColumn();
    $total_paginas = ceil($total_ofertas / $ofertas_por_pagina);
    
    // Obtener ofertas de la página actual
    $sql .= " LIMIT $ofertas_por_pagina OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ofertas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener tipos de ofertas para filtros
    $stmt_tipos = $pdo->prepare("SELECT DISTINCT tipo_oferta FROM ofertas WHERE tipo_oferta IS NOT NULL ORDER BY tipo_oferta");
    $stmt_tipos->execute();
    $tipos_ofertas = $stmt_tipos->fetchAll(PDO::FETCH_COLUMN);
    
    // Estadísticas
    $stmt_stats = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN activa = 1 THEN 1 ELSE 0 END) as activas,
            AVG(descuento_porcentaje) as descuento_promedio,
            COUNT(DISTINCT tipo_oferta) as tipos_diferentes
        FROM ofertas
    ");
    $stmt_stats->execute();
    $estadisticas = $stmt_stats->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $ofertas = [];
    $total_ofertas = 0;
    $total_paginas = 0;
    $tipos_ofertas = [];
    $estadisticas = ['total' => 0, 'activas' => 0, 'descuento_promedio' => 0, 'tipos_diferentes' => 0];
    $mensaje_error = "Error al cargar ofertas: " . $e->getMessage();
}

// Función para formatear fechas
function formatearFecha($fecha) {
    return date('d/m/Y', strtotime($fecha));
}

// Función para verificar si la oferta está vigente
function estaVigente($fecha_inicio, $fecha_fin) {
    $hoy = date('Y-m-d');
    return $fecha_inicio <= $hoy && $fecha_fin >= $hoy;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Ofertas - MODESTA Admin</title>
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
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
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
        
        .ofertas-table {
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
        
        .oferta-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .oferta-titulo {
            font-weight: bold;
            color: #00304E;
        }
        
        .oferta-descuento {
            color: #FF6B6B;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .tipo-badge {
            background: #4ECDC4;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .estado-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .estado-activa {
            background: #4ECDC4;
            color: white;
        }
        
        .estado-inactiva {
            background: #FF6B6B;
            color: white;
        }
        
        .estado-expirada {
            background: #6C757D;
            color: white;
        }
        
        .fecha-info {
            font-size: 0.9rem;
            color: #666;
        }
        
        .fecha-vigente {
            color: #28A745;
            font-weight: bold;
        }
        
        .fecha-expirada {
            color: #DC3545;
            font-weight: bold;
        }
        
        .actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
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
        
        .btn-toggle {
            background: #FFD93D;
            color: #333;
        }
        
        .btn-toggle:hover {
            background: #FFC107;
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
                <a href="../../">🛍️ Admin</a> › 🏷️ Ofertas
            </div>
            <nav class="admin-nav">
                <a href="../../" class="nav-link">Dashboard</a>
                <a href="../productos/" class="nav-link">Productos</a>
                <a href="../pedidos/" class="nav-link">Pedidos</a>
                <a href="../../../index.php" class="nav-link">Ver Tienda</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <!-- Título y botón agregar -->
        <div class="page-title">
            <h1>🏷️ Gestión de Ofertas</h1>
            <a href="crear.php" class="add-btn">+ Crear Oferta</a>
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
                <div class="stat-number"><?php echo $estadisticas['total']; ?></div>
                <div class="stat-label">Total Ofertas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $estadisticas['activas']; ?></div>
                <div class="stat-label">Ofertas Activas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo round($estadisticas['descuento_promedio']); ?>%</div>
                <div class="stat-label">Descuento Promedio</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $estadisticas['tipos_diferentes']; ?></div>
                <div class="stat-label">Tipos de Ofertas</div>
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
                               placeholder="Buscar ofertas por título, descripción o producto..."
                               value="<?php echo htmlspecialchars($busqueda); ?>">
                    </div>
                    
                    <select name="estado" class="filter-select">
                        <option value="">Todos los estados</option>
                        <option value="activa" <?php echo $estado_filtro === 'activa' ? 'selected' : ''; ?>>Activas</option>
                        <option value="inactiva" <?php echo $estado_filtro === 'inactiva' ? 'selected' : ''; ?>>Inactivas</option>
                    </select>
                    
                    <select name="tipo" class="filter-select">
                        <option value="">Todos los tipos</option>
                        <?php foreach ($tipos_ofertas as $tipo): ?>
                            <option value="<?php echo htmlspecialchars($tipo); ?>" 
                                    <?php echo $tipo_filtro === $tipo ? 'selected' : ''; ?>>
                                <?php echo ucfirst(htmlspecialchars($tipo)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="orden" class="filter-select">
                        <option value="id" <?php echo $orden === 'id' ? 'selected' : ''; ?>>Más recientes</option>
                        <option value="titulo" <?php echo $orden === 'titulo' ? 'selected' : ''; ?>>Por título</option>
                        <option value="descuento" <?php echo $orden === 'descuento' ? 'selected' : ''; ?>>Por descuento</option>
                        <option value="fecha_inicio" <?php echo $orden === 'fecha_inicio' ? 'selected' : ''; ?>>Por fecha inicio</option>
                        <option value="fecha_fin" <?php echo $orden === 'fecha_fin' ? 'selected' : ''; ?>>Por fecha fin</option>
                        <option value="tipo" <?php echo $orden === 'tipo' ? 'selected' : ''; ?>>Por tipo</option>
                    </select>
                    
                    <button type="submit" class="search-btn">Filtrar</button>
                </div>
            </form>
        </div>

        <!-- Tabla de ofertas -->
        <div class="ofertas-table">
            <div class="table-header">
                Lista de Ofertas (<?php echo $total_ofertas; ?> total)
            </div>
            <div class="table-content">
                <?php if (!empty($ofertas)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Título de Oferta</th>
                                <th>Descuento</th>
                                <th>Tipo</th>
                                <th>Vigencia</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ofertas as $oferta): ?>
                                <?php 
                                $vigente = estaVigente($oferta['fecha_inicio'], $oferta['fecha_fin']);
                                $activa = $oferta['activa'] == 1;
                                ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($oferta['producto_imagen'])): ?>
                                            <img src="../../../assets/img/<?php echo htmlspecialchars($oferta['producto_imagen']); ?>" 
                                                 alt="<?php echo htmlspecialchars($oferta['producto_nombre']); ?>" 
                                                 class="oferta-image"
                                                 onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=100&h=100&fit=crop'">
                                        <?php else: ?>
                                            <div style="width: 60px; height: 60px; background: #E9ECEF; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #666;">
                                                🏷️
                                            </div>
                                        <?php endif; ?>
                                        <div style="font-size: 0.8rem; color: #666; margin-top: 0.5rem;">
                                            <?php echo htmlspecialchars($oferta['producto_nombre'] ?? 'Sin producto'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="oferta-titulo"><?php echo htmlspecialchars($oferta['titulo']); ?></div>
                                        <div style="color: #666; font-size: 0.9rem;">
                                            <?php echo htmlspecialchars(substr($oferta['descripcion'], 0, 50)); ?>...
                                        </div>
                                    </td>
                                    <td>
                                        <span class="oferta-descuento">
                                            <?php echo $oferta['descuento_porcentaje']; ?>% OFF
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($oferta['tipo_oferta'])): ?>
                                            <span class="tipo-badge">
                                                <?php echo ucfirst(htmlspecialchars($oferta['tipo_oferta'])); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #999;">Sin tipo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fecha-info">
                                            <strong>Inicio:</strong> <?php echo formatearFecha($oferta['fecha_inicio']); ?><br>
                                            <strong>Fin:</strong> <?php echo formatearFecha($oferta['fecha_fin']); ?>
                                        </div>
                                        <div class="<?php echo $vigente ? 'fecha-vigente' : 'fecha-expirada'; ?>">
                                            <?php echo $vigente ? '✓ Vigente' : '✗ Expirada'; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php 
                                        if (!$vigente) {
                                            $estado_class = 'estado-expirada';
                                            $estado_texto = 'Expirada';
                                        } else if ($activa) {
                                            $estado_class = 'estado-activa';
                                            $estado_texto = 'Activa';
                                        } else {
                                            $estado_class = 'estado-inactiva';
                                            $estado_texto = 'Inactiva';
                                        }
                                        ?>
                                        <span class="estado-badge <?php echo $estado_class; ?>">
                                            <?php echo $estado_texto; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <a href="editar.php?id=<?php echo $oferta['id']; ?>" class="btn btn-edit">
                                                Editar
                                            </a>
                                            <?php if ($vigente): ?>
                                                <a href="?toggle_estado=<?php echo $oferta['id']; ?>" 
                                                   class="btn btn-toggle"
                                                   onclick="return confirm('¿Cambiar estado de esta oferta?')">
                                                    <?php echo $activa ? 'Desactivar' : 'Activar'; ?>
                                                </a>
                                            <?php endif; ?>
                                            <a href="?eliminar=<?php echo $oferta['id']; ?>" 
                                               class="btn btn-delete"
                                               onclick="return confirm('¿Estás seguro de eliminar esta oferta?')">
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
                        <h3>No se encontraron ofertas</h3>
                        <p>
                            <?php if (!empty($busqueda) || !empty($estado_filtro) || !empty($tipo_filtro)): ?>
                                No hay ofertas que coincidan con los filtros aplicados.
                            <?php else: ?>
                                Aún no tienes ofertas registradas.
                            <?php endif; ?>
                        </p>
                        <a href="crear.php" class="add-btn" style="margin-top: 1rem; display: inline-block;">
                            Crear primera oferta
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
                if (!confirm('¿Estás seguro de que quieres eliminar esta oferta? Esta acción no se puede deshacer.')) {
                    e.preventDefault();
                }
            });
        });
        
        // Confirmar cambio de estado
        document.querySelectorAll('.btn-toggle').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const action = this.textContent.trim() === 'Activar' ? 'activar' : 'desactivar';
                if (!confirm(`¿Estás seguro de que quieres ${action} esta oferta?`)) {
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
        
        // Resaltar ofertas que expiran pronto
        document.addEventListener('DOMContentLoaded', function() {
            const hoy = new Date();
            const proximaSemana = new Date();
            proximaSemana.setDate(hoy.getDate() + 7);
            
            document.querySelectorAll('tr').forEach(row => {
                const fechaFinElement = row.querySelector('.fecha-info');
                if (fechaFinElement) {
                    const fechaText = fechaFinElement.textContent;
                    const fechaMatch = fechaText.match(/Fin:\s*(\d{2}\/\d{2}\/\d{4})/);
                    if (fechaMatch) {
                        const [day, month, year] = fechaMatch[1].split('/');
                        const fechaFin = new Date(year, month - 1, day);
                        
                        if (fechaFin > hoy && fechaFin <= proximaSemana) {
                            row.style.background = '#FFF3CD';
                            row.style.borderLeft = '4px solid #FFC107';
                        }
                    }
                }
            });
        });
        
        console.log('🏷️ Módulo de Ofertas cargado');
    </script>
</body>
</html>