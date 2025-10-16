<?php
session_start();

// Verificar autenticación
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    die('Acceso denegado');
}

// Incluir conexión a base de datos
require_once '../config/database.php';

// Obtener tipo de exportación
$tipo = $_GET['tipo'] ?? '';

if (empty($tipo)) {
    die('Tipo de exportación no especificado');
}

// Configurar headers para Excel
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=" . $tipo . "_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Iniciar tabla HTML (Excel lo interpreta perfectamente)
echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
echo '<head>';
echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
echo '<style>
    table { border-collapse: collapse; width: 100%; }
    th { background-color: #00304E; color: #FFD700; font-weight: bold; padding: 10px; border: 1px solid #ddd; }
    td { padding: 8px; border: 1px solid #ddd; }
    tr:nth-child(even) { background-color: #f2f2f2; }
</style>';
echo '</head>';
echo '<body>';

// Exportar según el tipo
switch ($tipo) {
    case 'productos':
        echo '<h2>Listado de Productos</h2>';
        echo '<table border="1">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Categoría</th>
                    <th>Fecha Creación</th>
                </tr>
              </thead>';
        echo '<tbody>';
        
        $stmt = $pdo->query("
            SELECT p.*, c.nombre as categoria_nombre 
            FROM productos p
            LEFT JOIN categorias c ON p.categoria_id = c.id
            ORDER BY p.id DESC
        ");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . htmlspecialchars($row['nombre']) . '</td>';
            echo '<td>' . htmlspecialchars($row['descripcion']) . '</td>';
            echo '<td>₲ ' . number_format($row['precio'], 0, ',', '.') . '</td>';
            echo '<td>' . $row['stock'] . '</td>';
            echo '<td>' . ($row['categoria_nombre'] ?? 'Sin categoría') . '</td>';
            echo '<td>' . $row['fecha_creacion'] . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        break;
        
    case 'pedidos':
        echo '<h2>Listado de Pedidos</h2>';
        echo '<table border="1">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Dirección</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                </tr>
              </thead>';
        echo '<tbody>';
        
        $stmt = $pdo->query("SELECT * FROM pedidos ORDER BY fecha_pedido DESC");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . htmlspecialchars($row['nombre_cliente']) . '</td>';
            echo '<td>' . htmlspecialchars($row['email_cliente']) . '</td>';
            echo '<td>' . htmlspecialchars($row['telefono_cliente']) . '</td>';
            echo '<td>' . htmlspecialchars($row['direccion_cliente']) . '</td>';
            echo '<td>₲ ' . number_format($row['total'], 0, ',', '.') . '</td>';
            echo '<td>' . ucfirst($row['estado']) . '</td>';
            echo '<td>' . $row['fecha_pedido'] . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        break;
        
    case 'ofertas':
        echo '<h2>Listado de Ofertas</h2>';
        echo '<table border="1">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Producto</th>
                    <th>Precio Original</th>
                    <th>Precio Oferta</th>
                    <th>Descuento %</th>
                    <th>Fecha Inicio</th>
                    <th>Fecha Fin</th>
                    <th>Activo</th>
                </tr>
              </thead>';
        echo '<tbody>';
        
        $stmt = $pdo->query("
            SELECT o.*, p.nombre as producto_nombre, p.precio as precio_original
            FROM ofertas o
            LEFT JOIN productos p ON o.producto_id = p.id
            ORDER BY o.fecha_inicio DESC
        ");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $descuento = (($row['precio_original'] - $row['precio_oferta']) / $row['precio_original']) * 100;
            
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . htmlspecialchars($row['producto_nombre']) . '</td>';
            echo '<td>₲ ' . number_format($row['precio_original'], 0, ',', '.') . '</td>';
            echo '<td>₲ ' . number_format($row['precio_oferta'], 0, ',', '.') . '</td>';
            echo '<td>' . round($descuento, 2) . '%</td>';
            echo '<td>' . $row['fecha_inicio'] . '</td>';
            echo '<td>' . $row['fecha_fin'] . '</td>';
            echo '<td>' . ($row['activo'] ? 'Sí' : 'No') . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        break;
        
    case 'clientes':
        echo '<h2>Listado de Clientes</h2>';
        echo '<table border="1">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Total Pedidos</th>
                    <th>Total Gastado</th>
                    <th>Última Compra</th>
                </tr>
              </thead>';
        echo '<tbody>';
        
        $stmt = $pdo->query("
            SELECT 
                email_cliente as email,
                nombre_cliente as nombre,
                telefono_cliente as telefono,
                COUNT(*) as total_pedidos,
                SUM(total) as total_gastado,
                MAX(fecha_pedido) as ultima_compra
            FROM pedidos
            GROUP BY email_cliente, nombre_cliente, telefono_cliente
            ORDER BY total_gastado DESC
        ");
        
        $id = 1;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<tr>';
            echo '<td>' . $id . '</td>';
            echo '<td>' . htmlspecialchars($row['nombre']) . '</td>';
            echo '<td>' . htmlspecialchars($row['email']) . '</td>';
            echo '<td>' . htmlspecialchars($row['telefono']) . '</td>';
            echo '<td>' . $row['total_pedidos'] . '</td>';
            echo '<td>₲ ' . number_format($row['total_gastado'], 0, ',', '.') . '</td>';
            echo '<td>' . $row['ultima_compra'] . '</td>';
            echo '</tr>';
            $id++;
        }
        
        echo '</tbody></table>';
        break;
        
    case 'detalle_pedidos':
        echo '<h2>Detalle de Pedidos</h2>';
        echo '<table border="1">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Pedido ID</th>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio Unitario</th>
                    <th>Subtotal</th>
                    <th>Fecha</th>
                </tr>
              </thead>';
        echo '<tbody>';
        
        $stmt = $pdo->query("
            SELECT 
                dp.*,
                p.nombre as producto_nombre,
                ped.fecha_pedido
            FROM pedido_detalles dp
            LEFT JOIN productos p ON dp.producto_id = p.id
            LEFT JOIN pedidos ped ON dp.pedido_id = ped.id
            ORDER BY dp.pedido_id DESC
        ");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . $row['pedido_id'] . '</td>';
            echo '<td>' . htmlspecialchars($row['producto_nombre']) . '</td>';
            echo '<td>' . $row['cantidad'] . '</td>';
            echo '<td>₲ ' . number_format($row['precio_unitario'], 0, ',', '.') . '</td>';
            echo '<td>₲ ' . number_format($row['subtotal'], 0, ',', '.') . '</td>';
            echo '<td>' . $row['fecha_pedido'] . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        break;
        
    case 'inspiraciones':
        echo '<h2>Listado de Inspiraciones</h2>';
        echo '<table border="1">';
        echo '<thead>
                <tr>
                    <th>ID</th>
                    <th>Título</th>
                    <th>Descripción</th>
                    <th>Imagen</th>
                    <th>Activo</th>
                    <th>Fecha Creación</th>
                </tr>
              </thead>';
        echo '<tbody>';
        
        $stmt = $pdo->query("SELECT * FROM inspiraciones ORDER BY id DESC");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<tr>';
            echo '<td>' . $row['id'] . '</td>';
            echo '<td>' . htmlspecialchars($row['titulo']) . '</td>';
            echo '<td>' . htmlspecialchars($row['descripcion']) . '</td>';
            echo '<td>' . htmlspecialchars($row['imagen']) . '</td>';
            echo '<td>' . ($row['activo'] ? 'Sí' : 'No') . '</td>';
            echo '<td>' . $row['fecha_creacion'] . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        break;
        
    default:
        echo '<p>Tipo de exportación no válido</p>';
}

echo '</body></html>';
?>