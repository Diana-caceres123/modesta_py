<?php
// Configuración de la página
$page_title = "MODESTA - Inspiraciones";

// Incluir conexión a base de datos
include 'config/database.php';
include 'includes/header.php';

// Obtener parámetros de filtro
$temporada = $_GET['temporada'] ?? '';
$categoria = $_GET['categoria'] ?? '';
$pagina = max(1, intval($_GET['pagina'] ?? 1));
$items_por_pagina = 12;
$offset = ($pagina - 1) * $items_por_pagina;

// Construir consulta con filtros
$where_conditions = ["activo = 1"];
$params = [];

if ($temporada) {
    $where_conditions[] = "temporada = ?";
    $params[] = $temporada;
}

if ($categoria) {
    $where_conditions[] = "categoria = ?";
    $params[] = $categoria;
}

$where_clause = implode(" AND ", $where_conditions);

// Obtener inspiraciones
try {
    // Contar total para paginación
    $count_sql = "SELECT COUNT(*) FROM inspiraciones WHERE $where_clause";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_items = $count_stmt->fetchColumn();
    $total_paginas = ceil($total_items / $items_por_pagina);
    
    // Obtener inspiraciones de la página actual
    $sql = "SELECT * FROM inspiraciones WHERE $where_clause ORDER BY destacado DESC, orden_mostrar ASC, fecha_creacion DESC LIMIT $items_por_pagina OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $inspiraciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener inspiraciones destacadas para el hero
    $hero_sql = "SELECT * FROM inspiraciones WHERE activo = 1 AND destacado = 1 ORDER BY orden_mostrar ASC LIMIT 3";
    $hero_stmt = $pdo->query($hero_sql);
    $inspiraciones_destacadas = $hero_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $inspiraciones = [];
    $inspiraciones_destacadas = [];
    $error_message = "Error al cargar inspiraciones: " . $e->getMessage();
}
?>

<link rel="stylesheet" href="assets/css/colors.css">
<style>
    :root {
        --border-radius: 15px;
        --shadow: 0 10px 30px rgba(0, 48, 78, 0.1);
        --shadow-hover: 0 20px 40px rgba(0, 48, 78, 0.2);
        --transition: all 0.3s ease;
    }

    body {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        font-family: 'Arial', sans-serif;
    }

    /* Hero Section */
    .inspirations-hero {
        background: linear-gradient(135deg, var(--azul-marino) 0%, #004066 100%);
        color: var(--blanco);
        padding: 80px 0;
        position: relative;
        overflow: hidden;
    }

    .inspirations-hero::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="%23FFD700" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="%23FFD700" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="%23FFD700" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
    }

    .hero-content {
        text-align: center;
        position: relative;
        z-index: 2;
        max-width: 800px;
        margin: 0 auto;
        padding: 0 20px;
    }

    .hero-title {
        font-size: 3.5rem;
        font-weight: bold;
        margin-bottom: 20px;
        text-transform: uppercase;
        letter-spacing: 3px;
    }

    .hero-subtitle {
        font-size: 1.3rem;
        opacity: 0.9;
        margin-bottom: 40px;
        line-height: 1.6;
    }

    .hero-featured {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 50px;
    }

    .featured-item {
        background: var(--blanco);
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: var(--shadow);
        transition: var(--transition);
        cursor: pointer;
    }

    .featured-item:hover {
        transform: translateY(-10px);
        box-shadow: var(--shadow-hover);
    }

    .featured-image {
        width: 100%;
        height: 200px;
        object-fit: cover;
        transition: var(--transition);
    }

    .featured-item:hover .featured-image {
        transform: scale(1.1);
    }

    .featured-content {
        padding: 20px;
        color: var(--azul-marino);
    }

    .featured-title {
        font-weight: bold;
        margin-bottom: 8px;
        font-size: 1.1rem;
    }

    .featured-category {
        background: var(--dorado);
        color: var(--azul-marino);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: bold;
        display: inline-block;
    }

    /* Filtros */
    .filters-section {
        background: var(--blanco);
        padding: 30px 0;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .filters-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    .filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        align-items: center;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .filter-label {
        color: var(--azul-marino);
        font-weight: bold;
        font-size: 0.9rem;
    }

    .filter-select {
        padding: 12px 15px;
        border: 2px solid var(--gris-medio);
        border-radius: 10px;
        background: var(--blanco);
        color: var(--azul-marino);
        font-size: 1rem;
        transition: var(--transition);
    }

    .filter-select:focus {
        outline: none;
        border-color: var(--dorado);
        box-shadow: 0 0 0 3px rgba(243, 215, 57, 0.2);
    }

    .filter-btn {
        background: var(--azul-marino);
        color: var(--blanco);
        border: none;
        padding: 12px 25px;
        border-radius: 10px;
        font-weight: bold;
        cursor: pointer;
        transition: var(--transition);
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .filter-btn:hover {
        background: var(--azul-marino-hover);
        transform: translateY(-2px);
    }

    /* Grid de Inspiraciones */
    .inspirations-grid {
        max-width: 1200px;
        margin: 50px auto;
        padding: 0 20px;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 30px;
    }

    .inspiration-card {
        background: var(--blanco);
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: var(--shadow);
        transition: var(--transition);
        cursor: pointer;
        position: relative;
    }

    .inspiration-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--shadow-hover);
    }

    .inspiration-image {
        width: 100%;
        height: 300px;
        object-fit: cover;
        transition: var(--transition);
    }

    .inspiration-card:hover .inspiration-image {
        transform: scale(1.05);
    }

    .inspiration-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(
            180deg,
            transparent 0%,
            transparent 50%,
            rgba(0, 48, 78, 0.8) 100%
        );
        opacity: 0;
        transition: var(--transition);
        display: flex;
        align-items: flex-end;
        padding: 20px;
    }

    .inspiration-card:hover .inspiration-overlay {
        opacity: 1;
    }

    .overlay-content {
        color: var(--blanco);
        text-align: center;
        width: 100%;
    }

    .overlay-title {
        font-weight: bold;
        margin-bottom: 8px;
        font-size: 1.2rem;
    }

    .overlay-tags {
        font-size: 0.9rem;
        opacity: 0.9;
    }

    .inspiration-content {
        padding: 25px;
    }

    .inspiration-title {
        color: var(--azul-marino);
        font-weight: bold;
        font-size: 1.3rem;
        margin-bottom: 10px;
        line-height: 1.4;
    }

    .inspiration-description {
        color: var(--azul-marino);
        opacity: 0.8;
        line-height: 1.6;
        margin-bottom: 15px;
    }

    .inspiration-meta {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .meta-tag {
        background: var(--gris-claro);
        color: var(--azul-marino);
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .meta-tag.temporada {
        background: var(--dorado);
        color: var(--azul-marino);
    }

    /* Paginación */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin: 50px 0;
        padding: 0 20px;
    }

    .pagination a,
    .pagination span {
        padding: 12px 18px;
        border-radius: 10px;
        text-decoration: none;
        font-weight: bold;
        transition: var(--transition);
    }

    .pagination a {
        background: var(--blanco);
        color: var(--azul-marino);
        border: 2px solid var(--gris-medio);
    }

    .pagination a:hover {
        background: var(--dorado);
        border-color: var(--dorado);
        transform: translateY(-2px);
    }

    .pagination .current {
        background: var(--azul-marino);
        color: var(--blanco);
        border: 2px solid var(--azul-marino);
    }

    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.9);
        z-index: 1000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .modal-content {
        background: var(--blanco);
        border-radius: var(--border-radius);
        max-width: 800px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        position: relative;
    }

    .modal-close {
        position: absolute;
        top: 15px;
        right: 20px;
        background: none;
        border: none;
        font-size: 2rem;
        cursor: pointer;
        color: var(--azul-marino);
        z-index: 1001;
    }

    .modal-image {
        width: 100%;
        height: 400px;
        object-fit: cover;
    }

    .modal-details {
        padding: 30px;
    }

    .modal-title {
        color: var(--azul-marino);
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 15px;
    }

    .modal-description {
        color: var(--azul-marino);
        line-height: 1.7;
        margin-bottom: 20px;
        font-size: 1.1rem;
    }

    .modal-meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 25px;
    }

    .meta-item {
        padding: 15px;
        background: var(--gris-claro);
        border-radius: 10px;
        border-left: 4px solid var(--dorado);
    }

    .meta-label {
        font-weight: bold;
        color: var(--azul-marino);
        margin-bottom: 5px;
    }

    .meta-value {
        color: var(--azul-marino);
        opacity: 0.8;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .hero-title {
            font-size: 2.5rem;
        }

        .hero-subtitle {
            font-size: 1.1rem;
        }

        .hero-featured {
            grid-template-columns: 1fr;
        }

        .filters-grid {
            grid-template-columns: 1fr;
        }

        .inspirations-grid {
            grid-template-columns: 1fr;
            gap: 20px;
        }

        .modal-content {
            margin: 10px;
            max-height: 95vh;
        }

        .modal-title {
            font-size: 1.5rem;
        }
    }
</style>

<main>
    <!-- Hero Section -->
    <section class="inspirations-hero">
        <div class="hero-content">
            <h1 class="hero-title">Inspírate con MODESTA</h1>
            <p class="hero-subtitle">Descubre looks únicos para cada ocasión y temporada. Deja que tu estilo hable por ti.</p>
            
            <?php if (!empty($inspiraciones_destacadas)): ?>
            <div class="hero-featured">
                <?php foreach ($inspiraciones_destacadas as $destacada): ?>
                <div class="featured-item" onclick="openModal(<?php echo $destacada['id']; ?>)">
                    <img src="assets/img/inspiraciones/<?php echo htmlspecialchars($destacada['imagen']); ?>" 
                         alt="<?php echo htmlspecialchars($destacada['titulo']); ?>" 
                         class="featured-image"
                         onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=400&h=300&fit=crop'">
                    <div class="featured-content">
                        <div class="featured-title"><?php echo htmlspecialchars($destacada['titulo']); ?></div>
                        <span class="featured-category"><?php echo ucfirst($destacada['categoria']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Filtros -->
    <section class="filters-section">
        <div class="filters-container">
            <form method="GET" action="" class="filters-grid">
                <div class="filter-group">
                    <label class="filter-label">Temporada</label>
                    <select name="temporada" class="filter-select">
                        <option value="">Todas las temporadas</option>
                        <option value="primavera" <?php echo $temporada === 'primavera' ? 'selected' : ''; ?>>Primavera</option>
                        <option value="verano" <?php echo $temporada === 'verano' ? 'selected' : ''; ?>>Verano</option>
                        <option value="otono" <?php echo $temporada === 'otono' ? 'selected' : ''; ?>>Otoño</option>
                        <option value="invierno" <?php echo $temporada === 'invierno' ? 'selected' : ''; ?>>Invierno</option>
                        <option value="todo-el-ano" <?php echo $temporada === 'todo-el-ano' ? 'selected' : ''; ?>>Todo el año</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="filter-label">Categoría</label>
                    <select name="categoria" class="filter-select">
                        <option value="">Todas las categorías</option>
                        <option value="casual" <?php echo $categoria === 'casual' ? 'selected' : ''; ?>>Casual</option>
                        <option value="formal" <?php echo $categoria === 'formal' ? 'selected' : ''; ?>>Formal</option>
                        <option value="fiesta" <?php echo $categoria === 'fiesta' ? 'selected' : ''; ?>>Fiesta</option>
                        <option value="trabajo" <?php echo $categoria === 'trabajo' ? 'selected' : ''; ?>>Trabajo</option>
                        <option value="playa" <?php echo $categoria === 'playa' ? 'selected' : ''; ?>>Playa</option>
                        <option value="deportivo" <?php echo $categoria === 'deportivo' ? 'selected' : ''; ?>>Deportivo</option>
                        <option value="bohemio" <?php echo $categoria === 'bohemio' ? 'selected' : ''; ?>>Bohemio</option>
                        <option value="elegante" <?php echo $categoria === 'elegante' ? 'selected' : ''; ?>>Elegante</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="filter-btn">Filtrar</button>
                </div>
            </form>
        </div>
    </section>

    <!-- Grid de Inspiraciones -->
    <?php if (!empty($inspiraciones)): ?>
    <section class="inspirations-grid">
        <?php foreach ($inspiraciones as $inspiracion): ?>
        <div class="inspiration-card" onclick="openModal(<?php echo $inspiracion['id']; ?>)">
            <div style="position: relative; overflow: hidden;">
                <img src="assets/img/inspiraciones/<?php echo htmlspecialchars($inspiracion['imagen']); ?>" 
                     alt="<?php echo htmlspecialchars($inspiracion['titulo']); ?>" 
                     class="inspiration-image"
                     onerror="this.src='https://images.unsplash.com/photo-1515372039744-b8f02a3ae446?w=400&h=300&fit=crop'">
                
                <div class="inspiration-overlay">
                    <div class="overlay-content">
                        <div class="overlay-title"><?php echo htmlspecialchars($inspiracion['titulo']); ?></div>
                        <div class="overlay-tags"><?php echo htmlspecialchars($inspiracion['tags']); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="inspiration-content">
                <h3 class="inspiration-title"><?php echo htmlspecialchars($inspiracion['titulo']); ?></h3>
                <p class="inspiration-description"><?php echo htmlspecialchars(substr($inspiracion['descripcion'], 0, 120)) . '...'; ?></p>
                
                <div class="inspiration-meta">
                    <span class="meta-tag temporada"><?php echo ucfirst($inspiracion['temporada']); ?></span>
                    <span class="meta-tag"><?php echo ucfirst($inspiracion['categoria']); ?></span>
                    <?php if ($inspiracion['estilo']): ?>
                        <span class="meta-tag"><?php echo htmlspecialchars($inspiracion['estilo']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- Paginación -->
    <?php if ($total_paginas > 1): ?>
    <div class="pagination">
        <?php if ($pagina > 1): ?>
            <a href="?pagina=<?php echo $pagina - 1; ?>&temporada=<?php echo $temporada; ?>&categoria=<?php echo $categoria; ?>">« Anterior</a>
        <?php endif; ?>
        
        <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
            <?php if ($i == $pagina): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="?pagina=<?php echo $i; ?>&temporada=<?php echo $temporada; ?>&categoria=<?php echo $categoria; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        
        <?php if ($pagina < $total_paginas): ?>
            <a href="?pagina=<?php echo $pagina + 1; ?>&temporada=<?php echo $temporada; ?>&categoria=<?php echo $categoria; ?>">Siguiente »</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <div style="text-align: center; padding: 100px 20px; color: var(--azul-marino);">
        <h2>No se encontraron inspiraciones</h2>
        <p>Intenta ajustar los filtros o explora otras categorías.</p>
        <a href="inspiraciones.php" style="background: var(--azul-marino); color: var(--blanco); padding: 15px 30px; border-radius: 10px; text-decoration: none; display: inline-block; margin-top: 20px;">Ver todas las inspiraciones</a>
    </div>
    <?php endif; ?>
</main>

<!-- Modal para detalles -->
<div id="modal" class="modal" onclick="closeModal(event)">
    <div class="modal-content" onclick="event.stopPropagation()">
        <button class="modal-close" onclick="closeModal()">×</button>
        <div id="modal