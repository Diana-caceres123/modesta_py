<?php
// Configuración de la página
$page_title = "MODESTA - Catálogo";

// Incluir conexión a base de datos
include 'config/database.php';

// Incluir header
include 'includes/header.php';

// Obtener parámetros de filtro
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$busqueda = isset($_GET['buscar']) ? $_GET['buscar'] : '';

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

$sql .= " ORDER BY nombre ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $productos = [];
    echo "Error al cargar productos: " . $e->getMessage();
}

// Obtener categorías únicas para el filtro
try {
    $stmt_cat = $pdo->prepare("SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL ORDER BY categoria");
    $stmt_cat->execute();
    $categorias_db = $stmt_cat->fetchAll(PDO::FETCH_COLUMN);
    
    // Asegurar que tenemos todas las categorías disponibles
    $categorias = array_merge($categorias_db, ['vestidos', 'blusas', 'pantalones', 'faldas', 'trajes de baño']);
    $categorias = array_unique($categorias);
    sort($categorias);
} catch(PDOException $e) {
    $categorias = ['vestidos', 'blusas', 'pantalones', 'faldas', 'trajes de baño'];
}
?>

<!-- CSS adicional para catálogo -->
<link rel="stylesheet" href="assets/css/categories.css">

<style>
/* Estilos específicos para el catálogo */
.catalog-hero {
    background: linear-gradient(135deg, #00304E 0%, #2C5F7F 100%);
    color: white;
    text-align: center;
    padding: 4rem 0 2rem;
}

.catalog-title {
    font-size: 3rem;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 4px;
    margin-bottom: 1rem;
}

.catalog-subtitle {
    font-size: 1.2rem;
    opacity: 0.9;
    max-width: 600px;
    margin: 0 auto;
}

.filters-section {
    background: #F5F5F5;
    padding: 2rem 0;
    border-bottom: 3px solid #FFD700;
}

.filters-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
}

.filters-grid {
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
    outline: none;
    transition: all 0.3s ease;
}

.search-input:focus {
    border-color: #FFD700;
    box-shadow: 0 0 10px rgba(255, 215, 0, 0.3);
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
    text-transform: uppercase;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.filter-btn:hover, .filter-btn.active {
    background: #FFD700;
    color: #00304E;
    transform: translateY(-2px);
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 2rem;
    padding: 3rem 2rem;
    max-width: 1200px;
    margin: 0 auto;
}

.product-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0, 48, 78, 0.1);
    transition: all 0.3s ease;
    cursor: pointer;
}

.product-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 40px rgba(0, 48, 78, 0.2);
}

.product-image {
    width: 100%;
    height: 250px;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.product-card:hover .product-image {
    transform: scale(1.05);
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

.product-description {
    color: #666;
    margin-bottom: 1rem;
    line-height: 1.4;
}

.product-price {
    font-size: 1.4rem;
    font-weight: bold;
    color: #FFD700;
    margin-bottom: 1rem;
}

.product-category {
    background: #FFD700;
    color: #00304E;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: bold;
    text-transform: uppercase;
    display: inline-block;
    margin-bottom: 0.5rem;
}

.product-sizes {
    margin-bottom: 1rem;
}

.sizes-label {
    font-size: 0.9rem;
    color: #666;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.size-tags {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.size-tag {
    background: #00304E;
    color: #FFD700;
    padding: 0.2rem 0.6rem;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: bold;
    border: 2px solid #00304E;
    cursor: pointer;
    transition: all 0.3s ease;
}

.size-tag:hover {
    background: #FFD700;
    color: #00304E;
}

.product-stock {
    font-size: 0.9rem;
    margin-bottom: 1rem;
}

.stock-available {
    color: #27AE60;
    font-weight: 600;
}

.stock-low {
    color: #F39C12;
    font-weight: 600;
}

.stock-out {
    color: #E74C3C;
    font-weight: 600;
}

.add-to-cart-btn {
    background: #00304E;
    color: #FFD700;
    border: none;
    padding: 0.8rem 2rem;
    border-radius: 25px;
    font-weight: bold;
    text-transform: uppercase;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 100%;
}

.add-to-cart-btn:hover {
    background: #FFD700;
    color: #00304E;
    transform: translateY(-2px);
}

.add-to-cart-btn:disabled {
    background: #ccc;
    color: #666;
    cursor: not-allowed;
    transform: none;
}

.no-products {
    text-align: center;
    padding: 4rem 2rem;
    color: #00304E;
}

@media (max-width: 768px) {
    .filters-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .category-filters {
        justify-content: center;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
        padding: 2rem 1rem;
    }
    
    .catalog-title {
        font-size: 2rem;
    }
}
</style>

<!-- Contenido principal -->
<main>
    <!-- Hero del catálogo -->
    <section class="catalog-hero">
        <div class="container">
            <h1 class="catalog-title">Nuestro Catálogo</h1>
            <p class="catalog-subtitle">Descubre toda nuestra colección de moda moderna y elegante</p>
        </div>
    </section>

    <!-- Sección de filtros -->
    <section class="filters-section">
        <div class="filters-container">
            <div class="filters-grid">
                <!-- Barra de búsqueda -->
                <form method="GET" class="search-box">
                    <input type="hidden" name="categoria" value="<?php echo htmlspecialchars($categoria_filtro); ?>">
                    <input type="text" 
                           name="buscar" 
                           class="search-input" 
                           placeholder="Buscar productos..."
                           value="<?php echo htmlspecialchars($busqueda); ?>">
                    <button type="submit" class="search-btn">🔍</button>
                </form>

                <!-- Filtros de categoría -->
                <div class="category-filters">
                    <a href="catalogo.php" class="filter-btn <?php echo empty($categoria_filtro) ? 'active' : ''; ?>">
                        Todos
                    </a>
                    <?php foreach ($categorias as $categoria): ?>
                        <a href="catalogo.php?categoria=<?php echo urlencode($categoria); ?>" 
                           class="filter-btn <?php echo $categoria_filtro === $categoria ? 'active' : ''; ?>">
                            <?php echo ucfirst(htmlspecialchars($categoria)); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Grid de productos -->
    <section class="products-section">
        <?php if (!empty($productos)): ?>
            <div class="products-grid">
                <?php foreach ($productos as $producto): ?>
                    <div class="product-card" onclick="viewProduct(<?php echo $producto['id']; ?>)">
                        <img src="assets/img/<?php echo htmlspecialchars($producto['imagen']); ?>" 
                             alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                             class="product-image"
                             loading="lazy"
                             onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=400&h=300&fit=crop'">
                        
                        <div class="product-info">
                            <?php if (!empty($producto['categoria'])): ?>
                                <div class="product-category">
                                    <?php echo ucfirst(htmlspecialchars($producto['categoria'])); ?>
                                </div>
                            <?php endif; ?>
                            
                            <h3 class="product-name"><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($producto['descripcion'], 0, 100)); ?>...
                            </p>
                            
                            <div class="product-price">
                                ₲ <?php echo number_format($producto['precio'], 0, ',', '.'); ?>
                            </div>
                            
                            <?php 
                            // Mostrar tamaños si existen
                            $tallas = isset($producto['tallas']) ? $producto['tallas'] : '';
                            if (empty($tallas) && isset($producto['talla'])) {
                                $tallas = $producto['talla'];
                            }
                            if (!empty($tallas)): 
                                $tallas_array = explode(',', $tallas);
                            ?>
                                <div class="product-sizes">
                                    <div class="sizes-label">Tallas disponibles:</div>
                                    <div class="size-tags">
                                        <?php foreach ($tallas_array as $talla): ?>
                                            <span class="size-tag"><?php echo trim(htmlspecialchars($talla)); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php 
                            // Mostrar stock si existe
                            if (isset($producto['stock'])): 
                                $stock = intval($producto['stock']);
                            ?>
                                <div class="product-stock">
                                    <?php if ($stock > 10): ?>
                                        <span class="stock-available">En stock (₲<?php echo $stock; ?> disponibles)</span>
                                    <?php elseif ($stock > 0): ?>
                                        <span class="stock-low">¡Últimas <?php echo $stock; ?> unidades!</span>
                                    <?php else: ?>
                                        <span class="stock-out">Agotado</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <button onclick="event.stopPropagation(); agregarAlCarrito(<?php echo $producto['id']; ?>)" 
                                    class="add-to-cart-btn"
                                    <?php if (isset($producto['stock']) && intval($producto['stock']) <= 0): ?>disabled<?php endif; ?>>
                                <?php if (isset($producto['stock']) && intval($producto['stock']) <= 0): ?>
                                    Agotado
                                <?php else: ?>
                                    Agregar al Carrito
                                <?php endif; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-products">
                <h3>No se encontraron productos</h3>
                <p>
                    <?php if (!empty($busqueda)): ?>
                        No hay productos que coincidan con "<?php echo htmlspecialchars($busqueda); ?>"
                    <?php elseif (!empty($categoria_filtro)): ?>
                        No hay productos en la categoría "<?php echo htmlspecialchars($categoria_filtro); ?>"
                    <?php else: ?>
                        Aún no tenemos productos disponibles
                    <?php endif; ?>
                </p>
                <a href="catalogo.php" class="filter-btn">Ver todos los productos</a>
            </div>
        <?php endif; ?>
    </section>
</main>

<script>
function viewProduct(productId) {
    // Aquí puedes agregar la lógica para ver el producto
    console.log('Ver producto:', productId);
    alert('Vista de producto en desarrollo. ID: ' + productId);
}

function agregarAlCarrito(productId) {
    // Usar el CartManager sincronizado global
    if (typeof cartManagerModestaPy !== 'undefined') {
        const button = event.target;
        cartManagerModestaPy.addToCart(productId, 1, button);
    } else {
        // Fallback al método original
        const button = event.target;
        const originalText = button.textContent;
        
        button.textContent = 'Agregando...';
        button.disabled = true;
        
        // Llamada AJAX directa
        fetch('carrito.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=ajax&operation=add&producto_id=${productId}&cantidad=1`
        })
        .then(response => response.text())
        .then(text => {
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    button.textContent = '¡Agregado!';
                    button.style.background = '#27AE60';
                    alert(data.message);
                } else {
                    button.textContent = 'Error';
                    button.style.background = '#E74C3C';
                    alert(data.message);
                }
            } catch (e) {
                console.error('Error parsing JSON:', e);
                button.textContent = 'Error';
                button.style.background = '#E74C3C';
                alert('Error al agregar producto');
            }
            
            setTimeout(() => {
                button.textContent = originalText;
                button.disabled = false;
                button.style.background = '';
            }, 2000);
        })
        .catch(error => {
            console.error('Error:', error);
            button.textContent = 'Error';
            button.style.background = '#E74C3C';
            alert('Error de conexión');
            
            setTimeout(() => {
                button.textContent = originalText;
                button.disabled = false;
                button.style.background = '';
            }, 2000);
        });
    }
}

// Efectos de carga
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
});
</script>

<?php
// Incluir footer
include 'includes/footer.php';
?>