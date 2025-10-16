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
$pedidos_por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $pedidos_por_pagina;

// Obtener parámetros de filtro
$estado_filtro = isset($_GET['estado']) ? $_GET['estado'] : '';
$busqueda = isset($_GET['buscar']) ? $_GET['buscar'] : '';
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'id';

// Procesar cambio de estado
if (isset($_GET['cambiar_estado']) && is_numeric($_GET['cambiar_estado']) && isset($_GET['nuevo_estado'])) {
    try {
        $stmt = $pdo->prepare("UPDATE pedidos SET estado_pedido = ? WHERE id = ?");
        $stmt->execute([$_GET['nuevo_estado'], $_GET['cambiar_estado']]);
        $mensaje_exito = "Estado del pedido actualizado correctamente";
    } catch(PDOException $e) {
        $mensaje_error = "Error al actualizar estado: " . $e->getMessage();
    }
}

// Construir consulta SQL - usando la estructura real de la tabla
$sql = "SELECT * FROM pedidos WHERE 1=1";
$params = [];

if (!empty($estado_filtro)) {
    $sql .= " AND estado_pedido = ?";
    $params[] = $estado_filtro;
}

if (!empty($busqueda)) {
    $sql .= " AND (numero_pedido LIKE ? OR nombre_cliente LIKE ? OR email LIKE ?)";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

// Aplicar ordenamiento
$orden_sql = "id DESC"; // Por defecto
switch ($orden) {
    case 'fecha':
        $orden_sql = "fecha DESC";
        break;
    case 'total':
        $orden_sql = "total DESC";
        break;
    case 'estado':
        $orden_sql = "estado_pedido ASC, fecha DESC";
        break;
    case 'cliente':
        $orden_sql = "nombre_cliente ASC";
        break;
}

try {
    // Debug: Verificar la consulta
    $total_paginas = 0; // Inicializar para evitar el warning
    error_log("SQL Base: " . $sql);
    error_log("Params: " . print_r($params, true));
    
    // Contar total de pedidos (sin ORDER BY)
    $sql_count = str_replace("SELECT *", "SELECT COUNT(*) as total", $sql);
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute($params);
    $total_pedidos = $stmt_count->fetchColumn();
   // Obtener pedidos de la página actual
    $sql_pedidos = $sql . " ORDER BY " . $orden_sql . " LIMIT " . intval($pedidos_por_pagina) . " OFFSET " . intval($offset);
    error_log("SQL Final: " . $sql_pedidos);
    $stmt = $pdo->prepare($sql_pedidos);
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener estadísticas
    $stmt_stats = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado_pedido = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
            SUM(CASE WHEN estado_pedido = 'confirmado' THEN 1 ELSE 0 END) as confirmados,
            COALESCE(SUM(total), 0) as ventas_totales,
            COALESCE(AVG(total), 0) as venta_promedio
        FROM pedidos
    ");
    $stmt_stats->execute();
    $estadisticas = $stmt_stats->fetch(PDO::FETCH_ASSOC);
    
    // Asegurar valores por defecto
    if (!$estadisticas) {
        $estadisticas = ['total' => 0, 'pendientes' => 0, 'confirmados' => 0, 'ventas_totales' => 0, 'venta_promedio' => 0];
    }
    
} catch(PDOException $e) {
    $pedidos = [];
    $total_pedidos = 0;
    $total_paginas = 0;
    $estadisticas = ['total' => 0, 'pendientes' => 0, 'confirmados' => 0, 'ventas_totales' => 0, 'venta_promedio' => 0];
    $mensaje_error = "Error al cargar pedidos: " . $e->getMessage();
}

// Función para formatear fechas
function formatearFecha($fecha) {
    return date('d/m/Y H:i', strtotime($fecha));
}

// Función para obtener clase de estado
function getEstadoClase($estado) {
    switch($estado) {
        case 'pendiente':
            return 'estado-pendiente';
        case 'procesando':
            return 'estado-procesando';
        case 'enviado':
            return 'estado-enviado';
        case 'completado':
            return 'estado-completado';
        case 'cancelado':
            return 'estado-cancelado';
        default:
            return 'estado-pendiente';
    }
}

// Función para obtener texto de estado
function getEstadoTexto($estado) {
    switch($estado) {
        case 'pendiente':
            return 'Pendiente';
        case 'procesando':
            return 'Procesando';
        case 'enviado':
            return 'Enviado';
        case 'completado':
            return 'Completado';
        case 'cancelado':
            return 'Cancelado';
        default:
            return ucfirst($estado);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pedidos - MODESTA Admin</title>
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
        
        .pedidos-table {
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
        
        .pedido-id {
            font-weight: bold;
            color: #00304E;
            font-size: 1.1rem;
        }
        
        .pedido-total {
            color: #4ECDC4;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .estado-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            display: inline-block;
        }
        
        .estado-pendiente {
            background: #FFF3CD;
            color: #856404;
        }
        
        .estado-procesando {
            background: #D1ECF1;
            color: #0C5460;
        }
        
        .estado-enviado {
            background: #CCE5FF;
            color: #004085;
        }
        
        .estado-completado {
            background: #D4EDDA;
            color: #155724;
        }
        
        .estado-cancelado {
            background: #F8D7DA;
            color: #721C24;
        }
        
        .cliente-info {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .cliente-nombre {
            font-weight: bold;
            color: #00304E;
        }
        
        .cliente-contacto {
            font-size: 0.9rem;
            color: #666;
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
        
        .btn-view {
            background: #4ECDC4;
            color: white;
        }
        
        .btn-view:hover {
            background: #45B7D1;
        }
        
        .btn-status {
            background: #FFD93D;
            color: #333;
        }
        
        .btn-status:hover {
            background: #FFC107;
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
                <a href="../../">🛍️ Admin</a> › 📦 Pedidos
            </div>
            <nav class="admin-nav">
                <a href="../../" class="nav-link">Dashboard</a>
                <a href="../productos/" class="nav-link">Productos</a>
                <a href="../ofertas/" class="nav-link">Ofertas</a>
                <a href="../../../index.php" class="nav-link">Ver Tienda</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <!-- Título -->
        <div class="page-title">
            <h1>📦 Gestión de Pedidos</h1>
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
                <div class="stat-label">Total Pedidos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $estadisticas['pendientes']; ?></div>
                <div class="stat-label">Pendientes</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $estadisticas['confirmados']; ?></div>
                <div class="stat-label">Confirmados</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₲<?php echo number_format($estadisticas['ventas_totales'], 0, ',', '.'); ?></div>
                <div class="stat-label">Ventas Totales</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₲<?php echo number_format($estadisticas['venta_promedio'], 0, ',', '.'); ?></div>
                <div class="stat-label">Venta Promedio</div>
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
                               placeholder="Buscar por ID, cliente o email..."
                               value="<?php echo htmlspecialchars($busqueda); ?>">
                    </div>
                    
                    <select name="estado" class="filter-select">
                        <option value="">Todos los estados</option>
                        <option value="pendiente" <?php echo $estado_filtro === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                        <option value="confirmado" <?php echo $estado_filtro === 'confirmado' ? 'selected' : ''; ?>>Confirmado</option>
                        <option value="preparando" <?php echo $estado_filtro === 'preparando' ? 'selected' : ''; ?>>Preparando</option>
                        <option value="enviado" <?php echo $estado_filtro === 'enviado' ? 'selected' : ''; ?>>Enviado</option>
                    </select>
                    
                    <select name="orden" class="filter-select">
                        <option value="id" <?php echo $orden === 'id' ? 'selected' : ''; ?>>Más recientes</option>
                        <option value="fecha" <?php echo $orden === 'fecha' ? 'selected' : ''; ?>>Por fecha</option>
                        <option value="total" <?php echo $orden === 'total' ? 'selected' : ''; ?>>Por total</option>
                        <option value="estado" <?php echo $orden === 'estado' ? 'selected' : ''; ?>>Por estado</option>
                        <option value="cliente" <?php echo $orden === 'cliente' ? 'selected' : ''; ?>>Por cliente</option>
                    </select>
                    
                    <button type="submit" class="search-btn">Filtrar</button>
                </div>
            </form>
        </div>

        <!-- Tabla de pedidos -->
        <div class="pedidos-table">
            <div class="table-header">
                Lista de Pedidos (<?php echo $total_pedidos; ?> total)
            </div>
            <div class="table-content">
                <?php if (!empty($pedidos)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cliente</th>
                                <th>Fecha</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pedidos as $pedido): ?>
                                <tr>
                                    <td>
                                        <span class="pedido-id"><?php echo htmlspecialchars($pedido['numero_pedido']); ?></span>
                                    </td>
                                    <td>
                                        <div class="cliente-info">
                                            <span class="cliente-nombre"><?php echo htmlspecialchars($pedido['nombre_cliente'] ?? 'Cliente sin nombre'); ?></span>
                                            <span class="cliente-contacto"><?php echo htmlspecialchars($pedido['email'] ?? 'Sin email'); ?></span>
                                            <?php if (!empty($pedido['telefono'])): ?>
                                                <span class="cliente-contacto">📱 <?php echo htmlspecialchars($pedido['telefono']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php echo formatearFecha($pedido['fecha']); ?>
                                    </td>
                                    <td>
                                        <span class="pedido-total">
                                            ₲ <?php echo number_format($pedido['total'], 0, ',', '.'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="estado-badge <?php echo getEstadoClase($pedido['estado_pedido']); ?>">
                                            <?php echo getEstadoTexto($pedido['estado_pedido']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <a href="ver.php?id=<?php echo $pedido['id']; ?>" class="btn btn-view">
                                                Ver Detalle
                                            </a>
                                            <?php if ($pedido['estado_pedido'] !== 'enviado'): ?>
                                                <select onchange="if(this.value && confirm('¿Cambiar estado del pedido?')) window.location.href='?cambiar_estado=<?php echo $pedido['id']; ?>&nuevo_estado=' + this.value" class="filter-select" style="padding: 0.5rem; font-size: 0.9rem;">
                                                    <option value="">Cambiar estado</option>
                                                    <?php if ($pedido['estado_pedido'] !== 'confirmado'): ?>
                                                        <option value="confirmado">Confirmado</option>
                                                    <?php endif; ?>
                                                    <?php if ($pedido['estado_pedido'] !== 'preparando'): ?>
                                                        <option value="preparando">Preparando</option>
                                                    <?php endif; ?>
                                                    <?php if ($pedido['estado_pedido'] !== 'enviado'): ?>
                                                        <option value="enviado">Enviado</option>
                                                    <?php endif; ?>
                                                </select>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 3rem; color: #666;">
                        <h3>No se encontraron pedidos</h3>
                        <p>
                            <?php if (!empty($busqueda) || !empty($estado_filtro)): ?>
                                No hay pedidos que coincidan con los filtros aplicados.
                            <?php else: ?>
                                Aún no tienes pedidos registrados.
                            <?php endif; ?>
                        </p>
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
        // Auto-submit del formulario al cambiar filtros
        document.querySelectorAll('.filter-select').forEach(select => {
            if (select.onchange === null) {
                select.addEventListener('change', function() {
                    this.closest('form').submit();
                });
            }
        });
        
        console.log('📦 Módulo de Pedidos cargado');
    </script>
</body>
</html>