<?php
session_start();

// Verificar si está logueado como admin
$is_admin = isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true;

// Procesar login
if ($_POST['action'] ?? '' === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($username === 'admin' && $password === 'modesta2024') {
        $_SESSION['admin_logged'] = true;
        $is_admin = true;
        $login_success = true;
    } else {
        $login_error = "Credenciales incorrectas";
    }
}

// Procesar logout
if ($_GET['action'] ?? '' === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Si no está logueado, mostrar formulario de login
if (!$is_admin) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Panel de Administración - MODESTA</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Arial', sans-serif;
                background: linear-gradient(135deg, #00304E 0%, #2C5F7F 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .login-container {
                background: white;
                padding: 3rem;
                border-radius: 20px;
                box-shadow: 0 20px 40px rgba(0,0,0,0.1);
                max-width: 400px;
                width: 100%;
                text-align: center;
            }
            
            .logo {
                font-size: 2.5rem;
                font-weight: 900;
                color: #00304E;
                margin-bottom: 0.5rem;
            }
            
            .subtitle {
                color: #666;
                margin-bottom: 2rem;
                font-size: 1.1rem;
            }
            
            .form-group {
                margin-bottom: 1.5rem;
                text-align: left;
            }
            
            .form-group label {
                display: block;
                margin-bottom: 0.5rem;
                color: #00304E;
                font-weight: bold;
            }
            
            .form-group input {
                width: 100%;
                padding: 1rem;
                border: 2px solid #E9ECEF;
                border-radius: 10px;
                font-size: 1rem;
                transition: all 0.3s ease;
            }
            
            .form-group input:focus {
                outline: none;
                border-color: #FFD700;
                box-shadow: 0 0 10px rgba(255, 215, 0, 0.3);
            }
            
            .login-btn {
                background: #00304E;
                color: #FFD700;
                border: none;
                padding: 1rem 2rem;
                border-radius: 10px;
                font-size: 1.1rem;
                font-weight: bold;
                cursor: pointer;
                transition: all 0.3s ease;
                width: 100%;
                margin-top: 1rem;
            }
            
            .login-btn:hover {
                background: #FFD700;
                color: #00304E;
                transform: translateY(-2px);
            }
            
            .error {
                background: #ff6b6b;
                color: white;
                padding: 1rem;
                border-radius: 10px;
                margin-bottom: 1rem;
            }
            
            .success {
                background: #4ecdc4;
                color: white;
                padding: 1rem;
                border-radius: 10px;
                margin-bottom: 1rem;
            }
            
            .back-link {
                position: absolute;
                top: 20px;
                left: 20px;
                color: white;
                text-decoration: none;
                font-weight: bold;
                padding: 0.5rem 1rem;
                background: rgba(255,255,255,0.2);
                border-radius: 5px;
                transition: all 0.3s ease;
            }
            
            .back-link:hover {
                background: rgba(255,255,255,0.3);
            }
        </style>
    </head>
    <body>
        <a href="../index.php" class="back-link">← Volver a la tienda</a>
        
        <div class="login-container">
            <div class="logo">MODESTA</div>
            <div class="subtitle">Panel de Administración</div>
            
            <?php if (isset($login_error)): ?>
                <div class="error"><?php echo $login_error; ?></div>
            <?php endif; ?>
            
            <?php if (isset($login_success)): ?>
                <div class="success">¡Bienvenido administrador!</div>
                <script>
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                </script>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="action" value="login">
                
                <div class="form-group">
                    <label for="username">Usuario:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="login-btn">Iniciar Sesión</button>
            </form>
            
            <div style="margin-top: 2rem; font-size: 0.9rem; color: #666;">
                <strong>Credenciales por defecto:</strong><br>
                Usuario: admin<br>
                Contraseña: modesta2024
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Incluir conexión a base de datos
include '../config/database.php';

// Obtener estadísticas básicas
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM productos");
    $total_productos = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM pedidos");
    $total_pedidos = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT * FROM productos ORDER BY RAND() LIMIT 5");
    $productos_populares = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $total_productos = 0;
    $total_pedidos = 0;
    $productos_populares = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - MODESTA</title>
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
        
        .admin-logo {
            font-size: 1.8rem;
            font-weight: 900;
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
        
        .logout-btn {
            background: #ff6b6b;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .logout-btn:hover {
            background: #ff5252;
        }
        
        .admin-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .stat-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #00304E;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 1.1rem;
        }
        
        .admin-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .admin-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .section-header {
            background: #00304E;
            color: #FFD700;
            padding: 1.5rem;
            font-size: 1.3rem;
            font-weight: bold;
        }
        
        .section-content {
            padding: 2rem;
        }
        
        .action-btn {
            background: #4ecdc4;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 0.5rem 0.5rem 0.5rem 0;
            transition: all 0.3s ease;
        }
        
        .action-btn:hover {
            background: #45b7d1;
            transform: translateY(-2px);
        }
        
        .action-btn.danger {
            background: #ff6b6b;
        }
        
        .action-btn.danger:hover {
            background: #ff5252;
        }
        
        .action-btn.warning {
            background: #ffd93d;
            color: #333;
        }
        
        .action-btn.warning:hover {
            background: #ffcd02;
        }
        
        .action-btn.excel {
            background: #217346;
            color: white;
        }
        
        .action-btn.excel:hover {
            background: #1a5c37;
        }
        
        .quick-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .quick-stat {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
        }
        
        .product-list {
            list-style: none;
        }
        
        .product-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .product-name {
            font-weight: bold;
            color: #00304E;
        }
        
        .product-price {
            color: #4ecdc4;
            font-weight: bold;
        }
        
        .export-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .export-title {
            font-size: 1.5rem;
            color: #00304E;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .export-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .export-btn {
            background: white;
            border: 2px solid #217346;
            color: #217346;
            padding: 1.5rem;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }
        
        .export-btn:hover {
            background: #217346;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(33, 115, 70, 0.3);
        }
        
        .export-icon {
            font-size: 2rem;
        }
        
        @media (max-width: 768px) {
            .admin-sections {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            .admin-nav {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .export-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header del admin -->
    <header class="admin-header">
        <div class="header-content">
            <div class="admin-logo">🛍️ MODESTA Admin</div>
            <nav class="admin-nav">
                <a href="#dashboard" class="nav-link">Dashboard</a>
                <a href="modules/productos/" class="nav-link">Productos</a>
                <a href="modules/ofertas/" class="nav-link">Ofertas</a>
                <a href="modules/pedidos/" class="nav-link">Pedidos</a>
                <a href="modules/inspiraciones/" class="nav-link">Inspiraciones</a>
                <a href="../index.php" class="nav-link">Ver Tienda</a>
                <a href="?action=logout" class="logout-btn">Cerrar Sesión</a>
            </nav>
        </div>
    </header>

    <!-- Contenido principal -->
    <div class="admin-container">
        <!-- Dashboard con estadísticas -->
        <section id="dashboard">
            <h2 style="margin-bottom: 2rem; color: #00304E; font-size: 2rem;">📊 Dashboard</h2>
            
            <div class="dashboard-grid">
                <div class="stat-card">
                    <div class="stat-icon">📦</div>
                    <div class="stat-number"><?php echo $total_productos; ?></div>
                    <div class="stat-label">Productos</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">🛒</div>
                    <div class="stat-number"><?php echo $total_pedidos; ?></div>
                    <div class="stat-label">Pedidos</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-number">₲2.5M</div>
                    <div class="stat-label">Ventas del Mes</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number">150</div>
                    <div class="stat-label">Clientes</div>
                </div>
            </div>
        </section>

        <!-- Sección de Exportación a Excel/CSV -->
        <div class="export-section">
            <div class="export-title">
                📊 Exportar Datos a Excel
            </div>
            <p style="color: #666; margin-bottom: 1.5rem;">
                Descarga toda la información de tu tienda en formato Excel con un solo clic.
            </p>
            <div class="export-grid">
                <a href="exportar.php?tipo=productos" class="export-btn">
                    <span class="export-icon">📦</span>
                    <span>Productos</span>
                </a>
                <a href="exportar.php?tipo=pedidos" class="export-btn">
                    <span class="export-icon">🛒</span>
                    <span>Pedidos</span>
                </a>
                <a href="exportar.php?tipo=ofertas" class="export-btn">
                    <span class="export-icon">🔥</span>
                    <span>Ofertas</span>
                </a>
                <a href="exportar.php?tipo=clientes" class="export-btn">
                    <span class="export-icon">👥</span>
                    <span>Clientes</span>
                </a>
                <a href="exportar.php?tipo=detalle_pedidos" class="export-btn">
                    <span class="export-icon">📋</span>
                    <span>Detalle Pedidos</span>
                </a>
                <a href="exportar.php?tipo=inspiraciones" class="export-btn">
                    <span class="export-icon">✨</span>
                    <span>Inspiraciones</span>
                </a>
            </div>
        </div>

        <!-- Secciones principales -->
        <div class="admin-sections">
            <!-- Gestión de Productos -->
            <div class="admin-section">
                <div class="section-header">
                    📦 Gestión de Productos
                </div>
                <div class="section-content">
                    <div class="quick-stats">
                        <div class="quick-stat">
                            <strong>En Stock</strong><br>
                            <?php echo $total_productos; ?> productos
                        </div>
                        <div class="quick-stat">
                            <strong>Categorías</strong><br>
                            5 activas
                        </div>
                    </div>
                    
                    <a href="modules/productos/" class="action-btn">Ver Todos los Productos</a>
                    <a href="modules/productos/crear.php" class="action-btn warning">Agregar Producto</a>
                    <a href="modules/productos/stock.php" class="action-btn">Gestionar Stock</a>
                    <a href="exportar.php?tipo=productos" class="action-btn excel">📊 Exportar CSV</a>
                    
                    <h4 style="margin-top: 2rem; margin-bottom: 1rem; color: #00304E;">Productos Populares</h4>
                    <ul class="product-list">
                        <?php foreach ($productos_populares as $producto): ?>
                        <li class="product-item">
                            <span class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></span>
                            <span class="product-price">₲ <?php echo number_format($producto['precio'], 0, ',', '.'); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <!-- Gestión de Ofertas -->
            <div class="admin-section">
                <div class="section-header">
                    🔥 Gestión de Ofertas
                </div>
                <div class="section-content">
                    <div class="quick-stats">
                        <div class="quick-stat">
                            <strong>Ofertas Activas</strong><br>
                            3 promociones
                        </div>
                        <div class="quick-stat">
                            <strong>Descuento Promedio</strong><br>
                            25%
                        </div>
                    </div>
                    
                    <a href="modules/ofertas/" class="action-btn">Ver Ofertas</a>
                    <a href="modules/ofertas/crear.php" class="action-btn warning">Crear Oferta</a>
                    <a href="modules/ofertas/codigos.php" class="action-btn">Códigos Promocionales</a>
                    <a href="exportar.php?tipo=ofertas" class="action-btn excel">📊 Exportar CSV</a>
                </div>
            </div>

            <!-- Gestión de Pedidos -->
            <div class="admin-section">
                <div class="section-header">
                    📋 Gestión de Pedidos
                </div>
                <div class="section-content">
                    <div class="quick-stats">
                        <div class="quick-stat">
                            <strong>Pendientes</strong><br>
                            8 pedidos
                        </div>
                        <div class="quick-stat">
                            <strong>Completados Hoy</strong><br>
                            12 pedidos
                        </div>
                    </div>
                    
                    <a href="modules/pedidos/" class="action-btn">Ver Pedidos</a>
                    <a href="modules/pedidos/?status=pending" class="action-btn warning">Pendientes</a>
                    <a href="modules/pedidos/reportes.php" class="action-btn">Reportes</a>
                    <a href="exportar.php?tipo=pedidos" class="action-btn excel">📊 Exportar CSV</a>
                </div>
            </div>

            <!-- Configuración del Sistema -->
            <div class="admin-section">
                <div class="section-header">
                    ⚙️ Configuración
                </div>
                <div class="section-content">
                    <a href="modules/configuracion/general.php" class="action-btn">Configuración General</a>
                    <a href="modules/configuracion/backup.php" class="action-btn warning">Respaldo de Datos</a>
                    <a href="modules/usuarios/" class="action-btn">Usuarios Admin</a>
                    <a href="modules/configuracion/logs.php" class="action-btn danger">Ver Logs</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Script para navegación suave -->
    <script>
        // Navegación suave entre secciones
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Animaciones al cargar
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card, .admin-section');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
        
        // Atajos de teclado
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.location.href = 'modules/productos/';
            }
            if (e.ctrlKey && e.key === 'o') {
                e.preventDefault();
                window.location.href = 'modules/ofertas/';
            }
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                window.location.href = 'modules/pedidos/';
            }
        });
        
        console.log('🛍️ Panel de Admin MODESTA cargado');
        console.log('📋 Atajos disponibles:');
        console.log('   Ctrl+P: Productos');
        console.log('   Ctrl+O: Ofertas');
        console.log('   Ctrl+R: Pedidos');
    </script>
</body>
</html>