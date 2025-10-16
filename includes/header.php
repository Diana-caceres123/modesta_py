<?php
// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'MODESTA - Moda Moderna'; ?></title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/colors.css">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/navigation.css">
    <link rel="stylesheet" href="assets/css/hero-products.css">
    <link rel="stylesheet" href="assets/css/categories.css">
    
    <!-- Meta tags -->
    <meta name="description" content="MODESTA - Tienda de moda moderna para mujeres jóvenes">
    <meta name="keywords" content="moda, ropa, tienda, mujeres, Paraguay">
    
    <!-- Cart Manager Script -->
    <script src="assets/js/cart-manager-sync.js" defer></script>
    <!-- Agrega esta línea antes de </head> -->
   <script src="assets/js/admin-access.js"></script>  
</head>
<body>
    <!-- Header superior -->
    <div class="top-header">
        ENVIOS A TODO PY
    </div>
    
    <!-- Navegación principal -->
    <nav class="navbar">
        <div class="nav-container">
            <!-- Navegación izquierda -->
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                        INICIO
                    </a>
                </li>
                <li class="nav-item">
                    <a href="catalogo.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'catalogo.php' ? 'active' : ''; ?>">
                        CATÁLOGO
                    </a>
                </li>
            </ul>
            
            <!-- Logo centrado -->
            <div class="logo-container">
                <a href="index.php" class="logo">
                    <img src="assets/img/modesta_logo.png" alt="MODESTA" class="logo-img">
                   <!-- <span class="logo-text">MODESTA</span>-->
                </a>
            </div>
            
            <!-- Navegación derecha -->
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="carrito.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'carrito.php' ? 'active' : ''; ?>">
                        CARRITO
                        <?php
                        // Mostrar contador del carrito
                        $cart_count = 0;
                        if (isset($_SESSION['carrito']) && !empty($_SESSION['carrito'])) {
                            $cart_count = array_sum($_SESSION['carrito']);
                        }
                        if ($cart_count > 0) {
                            echo '<span class="cart-badge">' . $cart_count . '</span>';
                        }
                        ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="inspiraciones.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'inspiraciones.php' ? 'active' : ''; ?>">
                        INSPIRACIONES
                    </a>
                </li>
                <li class="nav-item">
                    <a href="ofertas.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'ofertas.php' ? 'active' : ''; ?>">
                        OFERTAS
                    </a>
                </li>
            </ul>
        </div>
    </nav>