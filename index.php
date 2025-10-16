<?php
// Configuración de la página
$page_title = "MODESTA - Inicio";

// Incluir conexión a base de datos
include 'config/database.php';

// Incluir header
include 'includes/header.php';

// Obtener productos destacados de la base de datos
try {
    $stmt = $pdo->prepare("SELECT * FROM productos ORDER BY RAND() LIMIT 4");
    $stmt->execute();
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $productos = [];
    echo "Error al cargar productos: " . $e->getMessage();
}
?>

<!-- CSS adicional -->
<link rel="stylesheet" href="assets/css/hero-products.css">
<link rel="stylesheet" href="assets/css/categories.css">

<!-- Contenido principal -->
<main>
    <?php if (!empty($productos)): ?>
        <!-- Primer producto como hero principal -->
        <?php $producto_principal = $productos[0]; ?>
        <section class="hero-products-section">
            <div class="hero-grid">
                <div class="hero-product-card" onclick="viewProduct(<?php echo $producto_principal['id']; ?>)">
                    <?php 
                    $imagen_path = "assets/img/" . $producto_principal['imagen'];
                    if (!file_exists($imagen_path)) {
                        // Usar imagen de placeholder más realista
                        $imagen_path = "https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=1200&h=800&fit=crop&crop=faces";
                    }
                    ?>
                    <img src="<?php echo $imagen_path; ?>" 
                         alt="<?php echo htmlspecialchars($producto_principal['nombre']); ?>" 
                         class="hero-product-image">
                    
                    <div class="hero-overlay"></div>
                    
                    <div class="hero-content">
                        <h1 class="hero-title">BIENVENIDO</h1>
                        <div class="hero-subtitle">Estilo Único</div>
                        <p class="hero-description">
                            <?php echo htmlspecialchars($producto_principal['descripcion']); ?>
                        </p>
                        <button class="hero-cta">Ver Colección</button>
                    </div>
                </div>
            </div>
        </section>

    <?php else: ?>
        <!-- Hero placeholder si no hay productos -->
        <section class="hero-products-section">
            <div class="hero-grid">
                <div class="hero-product-card">
                    <img src="https://images.unsplash.com/photo-1445205170230-053b83016050?w=1200&h=800&fit=crop&crop=faces" 
                         alt="MODESTA Fashion" 
                         class="hero-product-image">
                    
                    <div class="hero-overlay"></div>
                    
                    <div class="hero-content">
                        <h1 class="hero-title">BIENVENIDO</h1>
                        <p class="hero-description">
                            Estamos preparando una increíble colección de moda para ti
                        </p>
                        <button class="hero-cta">Ver Colección</button>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>
    
    <!-- Sección de categorías rápidas -->
    <section class="categories-section" style="padding: 0; background: transparent; border-top: 3px solid #FFD700;">
        <div class="categories-container" style="max-width: 1200px; margin: 0 auto; padding: 1rem 2rem;">
            <h2 class="categories-title" style="text-align: center; font-size: 2rem; color: #00304E; margin-bottom: 1rem; font-weight: bold; text-transform: uppercase; letter-spacing: 2px;">Explora por Categorías</h2>
            <div class="categories-grid" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; max-width: 1200px; margin: 0 auto;">
                <a href="productos.php?categoria=vestidos" class="category-btn" style="background: #00304E; color: #FFD700; border: none; padding: 1.5rem 2rem; font-size: 1.1rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.3s ease; border-radius: 8px; text-decoration: none; display: flex; align-items: center; justify-content: center; min-height: 60px;">
                    <span class="category-icon" style="margin-right: 0.5rem; font-size: 1.2em;">👗</span>
                    Vestidos
                </a>
                <a href="productos.php?categoria=blusas" class="category-btn" style="background: #00304E; color: #FFD700; border: none; padding: 1.5rem 2rem; font-size: 1.1rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.3s ease; border-radius: 8px; text-decoration: none; display: flex; align-items: center; justify-content: center; min-height: 60px;">
                    <span class="category-icon" style="margin-right: 0.5rem; font-size: 1.2em;">👚</span>
                    Blusas
                </a>
                <a href="productos.php?categoria=pantalones" class="category-btn" style="background: #00304E; color: #FFD700; border: none; padding: 1.5rem 2rem; font-size: 1.1rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.3s ease; border-radius: 8px; text-decoration: none; display: flex; align-items: center; justify-content: center; min-height: 60px;">
                    <span class="category-icon" style="margin-right: 0.5rem; font-size: 1.2em;">👖</span>
                    Pantalones
                </a>
                <a href="productos.php?categoria=faldas" class="category-btn" style="background: #00304E; color: #FFD700; border: none; padding: 1.5rem 2rem; font-size: 1.1rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.3s ease; border-radius: 8px; text-decoration: none; display: flex; align-items: center; justify-content: center; min-height: 60px;">
                    <span class="category-icon" style="margin-right: 0.5rem; font-size: 1.2em;">👙</span>
                    Faldas
                </a>
                <a href="catalogo.php?categoria=trajes de baño" class="category-btn" style="background: #00304E; color: #FFD700; border: none; padding: 1.5rem 2rem; font-size: 1.1rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; transition: all 0.3s ease; border-radius: 8px; text-decoration: none; display: flex; align-items: center; justify-content: center; min-height: 60px;">
                    <span class="category-icon" style="margin-right: 0.5rem; font-size: 1.2em;">👙</span>
                    Trajes de Baño
                </a>
            </div>
        </div>
    </section>

    <?php if (!empty($productos) && count($productos) > 1): ?>
        <!-- Grilla de productos adicionales -->
        <section class="hero-products-section">
            <div class="multi-hero-grid">
                <?php for ($i = 1; $i < min(3, count($productos)); $i++): ?>
                    <?php $producto = $productos[$i]; ?>
                    <div class="hero-product-card" onclick="viewProduct(<?php echo $producto['id']; ?>)">
                        <?php 
                        $imagen_path = "assets/img/" . $producto['imagen'];
                        if (!file_exists($imagen_path)) {
                            // Usar imágenes de moda diferentes
                            $placeholder_images = [
                                "https://images.unsplash.com/photo-1469334031218-e382a71b716b?w=1200&h=800&fit=crop&crop=faces",
                                "https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=1200&h=800&fit=crop&crop=faces"
                            ];
                            $imagen_path = $placeholder_images[($i-1) % 2];
                        }
                        ?>
                        <img src="<?php echo $imagen_path; ?>" 
                             alt="<?php echo htmlspecialchars($producto['nombre']); ?>" 
                             class="hero-product-image">
                        
                        <div class="hero-overlay"></div>
                        
                        <div class="hero-content">
                            <div class="hero-category">OFERTAS ESPECIALES</div>
                            <h2 class="hero-title"><?php echo strtoupper(htmlspecialchars($producto['nombre'])); ?></h2>
                            <div class="hero-subtitle">₲ <?php echo number_format($producto['precio'], 0, ',', '.'); ?></div>
                            <button class="hero-cta">Ver Detalles</button>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </section>
    <?php endif; ?>
    
    <!-- Mensaje inspiracional hero -->
    <section class="inspiration-hero" style="padding: 4rem 0; background: transparent; display: flex; align-items: center; justify-content: center;">
        <div class="inspiration-oval" style="
            background: rgba(0, 48, 78, 0.9);
            border: 2px solid #FFD700;
            border-radius: 50%;
            width: 70%;
            max-width: 700px;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
        ">
            <div class="inspiration-hero-text" style="
                font-size: 2.5rem;
                font-weight: 900;
                color: white;
                text-align: center;
                text-transform: uppercase;
                letter-spacing: 3px;
                line-height: 1.1;
                text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            ">
                Olvida las reglas<br>
                <span class="highlight" style="color: #FFD700; display: block; font-size: 1.1em;">Si te gusta úsalo</span>
            </div>
        </div>
    </section>
    
    <style>
        @media (max-width: 768px) {
            .inspiration-oval {
                width: 85% !important;
                height: 100px !important;
            }
            .inspiration-hero-text {
                font-size: 1.8rem !important;
                letter-spacing: 2px !important;
            }
        }
        @media (max-width: 480px) {
            .inspiration-oval {
                width: 95% !important;
                height: 80px !important;
            }
            .inspiration-hero-text {
                font-size: 1.3rem !important;
                letter-spacing: 1px !important;
            }
        }
    </style>
    
    <!-- Sección adicional con información -->
    <section class="section" style="background: var(--gris-claro); padding: 4rem 0;">
        <div class="container">
            <h2 class="section-title">¿Por qué elegir MODESTA?</h2>
                <div style="text-align: center; padding: 2rem;">
                    <div style="font-size: 4rem; margin-bottom: 1.5rem;">🚚</div>
                    <h3 style="color: var(--azul-marino); margin-bottom: 1rem; font-size: 1.5rem;">Envíos a Todo PY</h3>
                    <p style="color: var(--azul-marino); opacity: 0.8; line-height: 1.6;">estamos en Caacupe, pero llegamos a cualquier rincón del país con nuestro servicio de envio</p>
                </div>
                <div style="text-align: center; padding: 2rem;">
                    <div style="font-size: 4rem; margin-bottom: 1.5rem;">💫</div>
                    <h3 style="color: var(--azul-marino); margin-bottom: 1rem; font-size: 1.5rem;">Estilo Único</h3>
                    <p style="color: var(--azul-marino); opacity: 0.8; line-height: 1.6;">Diseños unicos para cada cliente que te hacen brillar en cada ocasión</p>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
// Función para ver producto
function viewProduct(productId) {
    console.log('Viewing product:', productId);
    alert('Función de vista de producto en desarrollo. ID: ' + productId);
}

// Efectos adicionales al cargar
document.addEventListener('DOMContentLoaded', function() {
    // Parallax effect en scroll
    window.addEventListener('scroll', function() {
        const scrolled = window.pageYOffset;
        const parallax = document.querySelectorAll('.hero-product-image');
        
        parallax.forEach(img => {
            const speed = 0.5;
            img.style.transform = `translateY(${scrolled * speed}px)`;
        });
    });
    
    // Smooth scroll para CTAs
    document.querySelectorAll('.hero-cta').forEach(button => {
        button.addEventListener('click', function(e) {
            e.stopPropagation();
            
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
    
    // Efectos para botones de categorías
    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            // Efecto visual al hacer click
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
});
</script>

<?php
// Incluir footer
include 'includes/footer.php';
?>