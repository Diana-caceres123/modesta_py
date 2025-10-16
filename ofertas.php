<?php
// Configuración de la página
$page_title = "MODESTA - Ofertas Especiales";

// Incluir conexión a base de datos
include 'config/database.php';

// Incluir header
include 'includes/header.php';

// Configuración de paginación
$productos_por_pagina = 12;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $productos_por_pagina;

// Obtener parámetros de filtro
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$busqueda = isset($_GET['buscar']) ? $_GET['buscar'] : '';

// Por ahora vamos a simular ofertas usando los productos existentes
// Aplicando un descuento del 20% a todos los productos
try {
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

    // Contar total de productos
    $sql_count = str_replace("SELECT *", "SELECT COUNT(*) as total", $sql);
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute($params);
    $total_productos = $stmt_count->fetchColumn();
    $total_paginas = ceil($total_productos / $productos_por_pagina);

    // Obtener productos con paginación
    $sql .= " ORDER BY nombre ASC LIMIT $productos_por_pagina OFFSET $offset";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Aplicar descuentos simulados
    foreach ($productos as &$producto) {
        $producto['precio_original'] = $producto['precio'];
        $producto['descuento_porcentaje'] = 20; // 20% de descuento
        $producto['precio_oferta'] = $producto['precio'] * 0.8; // 20% menos
        $producto['ahorro'] = $producto['precio'] - $producto['precio_oferta'];
    }

} catch(PDOException $e) {
    $productos = [];
    $total_productos = 0;
    $total_paginas = 0;
    echo "Error al cargar productos: " . $e->getMessage();
}

// Obtener categorías para filtros
try {
    $stmt_cat = $pdo->prepare("SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL ORDER BY categoria");
    $stmt_cat->execute();
    $categorias = $stmt_cat->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $categorias = [];
}
?>

<style>
/* Estilos para la página de ofertas */
.offers-hero {
    background: linear-gradient(135deg, #FF6B6B 0%, #4ECDC4 100%);
    color: white;
    text-align: center;
    padding: 4rem 0;
    margin-bottom: 2rem;
}

.offers-title {
    font-size: 3rem;
    font-weight: 900;
    margin-bottom: 1rem;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
}

.offers-subtitle {
    font-size: 1.2rem;
    opacity: 0.9;
}

.filters-section {
    background: #f8f9fa;
    padding: 2rem 0;
    margin-bottom: 2rem;
}

.filters-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 2rem;
    align-items: center;
}

.search-box {
    position: relative;
}

.search-input {
    width: 100%;
    padding: 1rem;
    border: 2px solid #00304E;
    border-radius: 8px;
    font-size: 1rem;
}

.search-btn {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: #00304E;
    color: #FFD700;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    cursor: pointer;
}

.category-filters {
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.filter-btn {
    background: #00304E;
    color: #FFD700;
    border: none;
    padding: 0.8rem 1.5rem;
    border-radius: 25px;
    text-decoration: none;
    font-weight: bold;
    transition: all 0.3s ease;
}

.filter-btn:hover,
.filter-btn.active {
    background: #FFD700;
    color: #00304E;
    transform: translateY(-2px);
}

.results-info {
    max-width: 1200px;
    margin: 0 auto 2rem;
    padding: 0 2rem;
    color: #666;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 2rem;
    padding: 0 2rem;
    max-width: 1200px;
    margin: 0 auto 3rem;
}

.product-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0, 48, 78, 0.1);
    transition: all 0.3s ease;
    cursor: pointer;
    position: relative;
}

.product-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(0, 48, 78, 0.2);
}

.offer-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: #FF6B6B;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: bold;
    font-size: 0.9rem;
    z-index: 10;
}

.product-image {
    width: 100%;
    height: 250px;
    object-fit: cover;
}

.product-info {
    padding: 1.5rem;
}

.product-name {
    font-size: 1.3rem;
    font-weight: bold;
    color: #00304E;
    margin-bottom: 0.5rem;
}

.product-category {
    background: #FFD700;
    color: #00304E;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: bold;
    display: inline-block;
    margin-bottom: 1rem;
}

.price-container {
    margin: 1rem 0;
}

.original-price {
    text-decoration: line-through;
    color: #999;
    font-size: 1rem;
    margin-right: 0.5rem;
}

.offer-price {
    font-size: 1.4rem;
    font-weight: bold;
    color: #FF6B6B;
}

.savings {
    background: #4ECDC4;
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.9rem;
    font-weight: bold;
    margin-top: 0.5rem;
    display: inline-block;
}

.add-to-cart-btn {
    background: #00304E;
    color: #FFD700;
    border: none;
    padding: 0.8rem 2rem;
    border-radius: 25px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 100%;
    margin-top: 1rem;
}

.add-to-cart-btn:hover {
    background: #FFD700;
    color: #00304E;
    transform: translateY(-2px);
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 0.5rem;
    padding: 2rem 0;
}

.pagination a,
.pagination span {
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

@media (max-width: 768px) {
    .filters-container {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .category-filters {
        justify-content: center;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
        padding: 0 1rem;
    }
    
    .offers-title {
        font-size: 2rem;
    }
}
</style>

<main>
    <!-- Hero de ofertas -->
    <section class="offers-hero">
        <h1 class="offers-title">🔥 OFERTAS ESPECIALES 🔥</h1>
        <p class="offers-subtitle">Descuentos increíbles por tiempo limitado</p>
    </section>

    <!-- Filtros -->
    <section class="filters-section">
        <div class="filters-container">
            <!-- Búsqueda -->
            <form method="GET" class="search-box">
                <input type="hidden" name="categoria" value="<?php echo htmlspecialchars($categoria_filtro); ?>">
                <input type="text" 
                       name="buscar" 
                       class="search-input" 
                       placeholder="Buscar productos en oferta..."
                       value="<?php echo htmlspecialchars($busqueda); ?>">
                <button type="submit" class="search-btn">🔍</button>
            </form>

            <!-- Filtros de categoría -->
            <div class="category-filters">
                <a href="ofertas.php" class="filter-btn <?php echo empty($categoria_filtro) ? 'active' : ''; ?>">
                    Todas
                </a>
                <?php foreach ($categorias as $categoria): ?>
                    <a href="ofertas.php?categoria=<?php echo urlencode($categoria); ?>" 
                       class="filter-btn <?php echo $categoria_filtro === $categoria ? 'active' : ''; ?>">
                        <?php echo ucfirst(htmlspecialchars($categoria)); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Información de resultados -->
    <div class="results-info">
        <?php if ($total_productos > 0): ?>
            Mostrando <?php echo (($pagina_actual - 1) * $productos_por_pagina) + 1; ?>-<?php echo min($pagina_actual * $productos_por_pagina, $total_productos); ?> 
            de <?php echo $total_productos; ?> productos en oferta
        <?php else: ?>
            No se encontraron productos en oferta
        <?php endif; ?>
    </div>

    <!-- Grid de productos -->
    <?php if (!empty($productos)): ?>
        <div class="products-grid">
            <?php foreach ($productos as $producto): ?>
                <div class="product-card" onclick="viewProduct(<?php echo $producto['id']; ?>)">
                    <!-- Badge de descuento -->
                    <div class="offer-badge">
                        -<?php echo $producto['descuento_porcentaje']; ?>%
                    </div>
                    
                    <img src="assets/img/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                         alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                         class="product-image"
                         onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=400&h=300&fit=crop'">
                    
                    <div class="product-info">
                        <!-- Categoría -->
                        <?php if (!empty($producto['categoria'])): ?>
                            <div class="product-category">
                                <?php echo ucfirst(htmlspecialchars($producto['categoria'])); ?>
                            </div>
                        <?php endif; ?>
                        
                        <h3 class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                        
                        <p><?php echo htmlspecialchars(substr($producto['descripcion'], 0, 100)); ?>...</p>
                        
                        <!-- Precios -->
                        <div class="price-container">
                            <span class="original-price">
                                ₲ <?php echo number_format($producto['precio_original'], 0, ',', '.'); ?>
                            </span>
                            <span class="offer-price">
                                ₲ <?php echo number_format($producto['precio_oferta'], 0, ',', '.'); ?>
                            </span>
                        </div>
                        
                        <div class="savings">
                            Ahorras ₲ <?php echo number_format($producto['ahorro'], 0, ',', '.'); ?>
                        </div>
                        
                        <button onclick="event.stopPropagation(); agregarAlCarrito(<?php echo $producto['id']; ?>)" 
                                class="add-to-cart-btn">
                            Agregar al Carrito
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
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

    <?php else: ?>
        <div style="text-align: center; padding: 4rem 2rem; color: #666;">
            <h3>No se encontraron productos en oferta</h3>
            <p>
                <?php if (!empty($busqueda)): ?>
                    No hay ofertas que coincidan con "<?php echo htmlspecialchars($busqueda); ?>"
                <?php elseif (!empty($categoria_filtro)): ?>
                    No hay ofertas en la categoría "<?php echo htmlspecialchars($categoria_filtro); ?>"
                <?php else: ?>
                    Intenta con otros filtros o vuelve más tarde
                <?php endif; ?>
            </p>
            <a href="ofertas.php" class="filter-btn">Ver todas las ofertas</a>
        </div>
    <?php endif; ?>
</main>

<script>
function viewProduct(productId) {
    console.log('Ver producto:', productId);
    // Aquí puedes agregar la lógica para mostrar el producto
    alert('Vista de producto en desarrollo. ID: ' + productId);
}

function agregarAlCarrito(productId) {
    const button = event.target;
    const originalText = button.textContent;
    
    button.textContent = 'Agregando...';
    button.disabled = true;
    
    // Usar el CartManager si está disponible
    if (typeof cartManagerModestaPy !== 'undefined') {
        cartManagerModestaPy.addToCart(productId, 1, button);
        
        // Restaurar botón después de un tiempo
        setTimeout(() => {
            button.textContent = originalText;
            button.disabled = false;
        }, 2000);
    } else {
        // Fallback: simulación básica
        setTimeout(() => {
            button.textContent = '¡Agregado!';
            button.style.background = '#27AE60';
            
            setTimeout(() => {
                button.textContent = originalText;
                button.disabled = false;
                button.style.background = '';
            }, 2000);
            
            // Mostrar notificación especial para ofertas
            showOfferNotification('¡Producto agregado con descuento especial!');
        }, 1000);
    }
}

// Notificación especial para ofertas
function showOfferNotification(message) {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(45deg, #FF6B6B, #4ECDC4);
        color: white;
        padding: 1rem 2rem;
        border-radius: 10px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        z-index: 10000;
        font-weight: bold;
        animation: slideIn 0.5s ease;
    `;
    notification.innerHTML = `🔥 ${message}`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.5s ease';
        setTimeout(() => {
            if (document.body.contains(notification)) {
                document.body.removeChild(notification);
            }
        }, 500);
    }, 3000);
}

// Animaciones al cargar
document.addEventListener('DOMContentLoaded', function() {
    // Animar las tarjetas al aparecer
    const cards = document.querySelectorAll('.product-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Agregar estilos de animación para las notificaciones
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
});
</script>

<?php include 'includes/footer.php'; ?>