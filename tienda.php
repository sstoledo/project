<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

/* ------------------------------------------------------------------ */
/* Filtros de la tienda                                                */
/* ------------------------------------------------------------------ */

$catSlug  = trim((string) ($_GET['cat'] ?? ''));
$marcaId  = (int) ($_GET['marca'] ?? 0);
$busqueda = trim((string) ($_GET['q'] ?? ''));
$orden    = (string) ($_GET['orden'] ?? 'relevancia');
$pagina   = max(1, (int) ($_GET['pagina'] ?? 1));

$ordenesValidos = [
    'relevancia' => 'p.destacado DESC, p.id DESC',
    'precio_asc' => 'precio_final ASC',
    'precio_desc' => 'precio_final DESC',
    'nombre' => 'p.nombre ASC',
    'recientes' => 'p.created_at DESC, p.id DESC',
];

if (!isset($ordenesValidos[$orden])) {
    $orden = 'relevancia';
}

$condiciones = ['p.activo = 1'];
$parametros = [];

$categoriaActual = null;
if ($catSlug !== '') {
    $categoriaActual = consultar(
        'SELECT id, nombre, slug, descripcion FROM categorias WHERE slug = ? AND activo = 1',
        [$catSlug]
    )->fetch_assoc();

    if ($categoriaActual !== null) {
        $condiciones[] = '(p.categoria_id = ? OR p.categoria_id IN (SELECT id FROM categorias WHERE padre_id = ?))';
        $parametros[] = (int) $categoriaActual['id'];
        $parametros[] = (int) $categoriaActual['id'];
    }
}

if ($marcaId > 0) {
    $condiciones[] = 'p.marca_id = ?';
    $parametros[] = $marcaId;
}

if ($busqueda !== '') {
    $condiciones[] = '(p.nombre LIKE ? OR p.descripcion_corta LIKE ? OR m.nombre LIKE ?)';
    $like = '%' . $busqueda . '%';
    $parametros[] = $like;
    $parametros[] = $like;
    $parametros[] = $like;
}

$where = implode(' AND ', $condiciones);

/* ------------------------------------------------------------------ */
/* Paginacion                                                          */
/* ------------------------------------------------------------------ */

$totalProductos = (int) consultar(
    "SELECT COUNT(*) AS total
     FROM productos p
     LEFT JOIN marcas m ON m.id = p.marca_id
     WHERE $where",
    $parametros
)->fetch_assoc()['total'];

$totalPaginas = max(1, (int) ceil($totalProductos / PRODUCTOS_POR_PAGINA));
$pagina = min($pagina, $totalPaginas);
$offset = ($pagina - 1) * PRODUCTOS_POR_PAGINA;

/* ------------------------------------------------------------------ */
/* Productos de la pagina                                              */
/* ------------------------------------------------------------------ */

$productos = consultar(
    "SELECT p.*, c.nombre AS categoria, c.icono AS icono_categoria, m.nombre AS marca,
            COALESCE(p.precio_oferta, p.precio) AS precio_final
     FROM productos p
     JOIN categorias c ON c.id = p.categoria_id
     LEFT JOIN marcas m ON m.id = p.marca_id
     WHERE $where
     ORDER BY {$ordenesValidos[$orden]}
     LIMIT " . PRODUCTOS_POR_PAGINA . " OFFSET $offset",
    $parametros
)->fetch_all(MYSQLI_ASSOC);

/* ------------------------------------------------------------------ */
/* Menu lateral: categorias y marcas                                   */
/* ------------------------------------------------------------------ */

$padres = consultar(
    "SELECT c.id, c.nombre, c.slug, c.icono,
            (SELECT COUNT(*) FROM productos p
              WHERE p.activo = 1
                AND (p.categoria_id = c.id OR p.categoria_id IN (SELECT id FROM categorias WHERE padre_id = c.id))
            ) AS total
     FROM categorias c
     WHERE c.padre_id IS NULL AND c.activo = 1
     ORDER BY c.orden"
)->fetch_all(MYSQLI_ASSOC);

$hijas = consultar(
    'SELECT id, padre_id, nombre, slug FROM categorias WHERE padre_id IS NOT NULL AND activo = 1 ORDER BY orden'
)->fetch_all(MYSQLI_ASSOC);

$hijasPorPadre = [];
foreach ($hijas as $hija) {
    $hijasPorPadre[(int) $hija['padre_id']][] = $hija;
}

$marcas = consultar(
    "SELECT m.id, m.nombre, COUNT(p.id) AS total
     FROM marcas m
     JOIN productos p ON p.marca_id = m.id AND p.activo = 1
     WHERE m.activo = 1
     GROUP BY m.id, m.nombre
     ORDER BY m.nombre"
)->fetch_all(MYSQLI_ASSOC);

/** Construye una URL de la tienda conservando los filtros activos. */
function url_tienda(array $cambios = []): string
{
    $actuales = [
        'cat' => $_GET['cat'] ?? '',
        'marca' => $_GET['marca'] ?? '',
        'q' => $_GET['q'] ?? '',
        'orden' => $_GET['orden'] ?? '',
        'pagina' => $_GET['pagina'] ?? '',
    ];

    $parametros = array_filter(
        array_merge($actuales, $cambios),
        static fn ($valor) => $valor !== '' && $valor !== null && $valor !== 0 && $valor !== '0'
    );

    return 'tienda.php' . ($parametros === [] ? '' : '?' . http_build_query($parametros));
}

$titulo = $categoriaActual !== null ? $categoriaActual['nombre'] : ($busqueda !== '' ? 'Busqueda: ' . $busqueda : 'Tienda');

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <nav class="breadcrumb-coco">
        <a href="index.php">Inicio</a> <i class="fa-solid fa-chevron-right mx-1"></i>
        <a href="tienda.php">Tienda</a>
        <?php if ($categoriaActual !== null): ?>
            <i class="fa-solid fa-chevron-right mx-1"></i> <span><?= e($categoriaActual['nombre']) ?></span>
        <?php endif; ?>
    </nav>

    <div class="row g-4">
        <aside class="col-lg-3">
            <div class="filters-card mb-4">
                <h6>Categorias</h6>
                <a class="filter-link <?= $catSlug === '' && $marcaId === 0 ? 'active' : '' ?>" href="tienda.php">
                    <span>Todos los productos</span>
                    <span class="count"><?= (int) $totalProductos ?></span>
                </a>

                <?php foreach ($padres as $padre): ?>
                    <a class="filter-link <?= $catSlug === $padre['slug'] ? 'active' : '' ?>"
                       href="<?= e(url_tienda(['cat' => $padre['slug'], 'pagina' => null])) ?>">
                        <span><i class="fa-solid <?= e($padre['icono']) ?> me-2"></i><?= e($padre['nombre']) ?></span>
                        <span class="count"><?= (int) $padre['total'] ?></span>
                    </a>

                    <?php if (!empty($hijasPorPadre[(int) $padre['id']])): ?>
                        <div class="ps-3">
                            <?php foreach ($hijasPorPadre[(int) $padre['id']] as $hija): ?>
                                <a class="filter-link small <?= $catSlug === $hija['slug'] ? 'active' : '' ?>"
                                   href="<?= e(url_tienda(['cat' => $hija['slug'], 'pagina' => null])) ?>">
                                    <span><?= e($hija['nombre']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($marcas !== []): ?>
                <div class="filters-card">
                    <h6>Marcas</h6>
                    <?php foreach ($marcas as $marca): ?>
                        <a class="filter-link <?= $marcaId === (int) $marca['id'] ? 'active' : '' ?>"
                           href="<?= e(url_tienda(['marca' => (int) $marca['id'], 'pagina' => null])) ?>">
                            <span><?= e($marca['nombre']) ?></span>
                            <span class="count"><?= (int) $marca['total'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>

        <div class="col-lg-9">
            <div class="results-bar">
                <span>
                    <?= (int) $totalProductos ?> producto<?= $totalProductos === 1 ? '' : 's' ?>
                    <?php if ($categoriaActual !== null): ?> en <strong><?= e($categoriaActual['nombre']) ?></strong><?php endif; ?>
                    <?php if ($busqueda !== ''): ?> para <strong>"<?= e($busqueda) ?>"</strong><?php endif; ?>
                </span>

                <form class="d-flex align-items-center gap-2" action="tienda.php" method="GET">
                    <?php if ($catSlug !== ''): ?><input type="hidden" name="cat" value="<?= e($catSlug) ?>"><?php endif; ?>
                    <?php if ($marcaId > 0): ?><input type="hidden" name="marca" value="<?= $marcaId ?>"><?php endif; ?>
                    <?php if ($busqueda !== ''): ?><input type="hidden" name="q" value="<?= e($busqueda) ?>"><?php endif; ?>
                    <label class="form-label mb-0 text-nowrap" for="orden">Ordenar por</label>
                    <select class="form-select form-select-sm" id="orden" name="orden" onchange="this.form.submit()">
                        <option value="relevancia" <?= $orden === 'relevancia' ? 'selected' : '' ?>>Relevancia</option>
                        <option value="precio_asc" <?= $orden === 'precio_asc' ? 'selected' : '' ?>>Menor precio</option>
                        <option value="precio_desc" <?= $orden === 'precio_desc' ? 'selected' : '' ?>>Mayor precio</option>
                        <option value="nombre" <?= $orden === 'nombre' ? 'selected' : '' ?>>Nombre A-Z</option>
                        <option value="recientes" <?= $orden === 'recientes' ? 'selected' : '' ?>>Mas recientes</option>
                    </select>
                </form>
            </div>

            <?php if ($productos === []): ?>
                <div class="panel empty-state">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <h5>No encontramos repuestos con esos filtros</h5>
                    <p>Prueba con otra marca o vuelve al catalogo completo.</p>
                    <a class="btn-coco" href="tienda.php">Ver todo el catalogo</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($productos as $producto): ?>
                        <div class="col-6 col-md-4">
                            <?php include __DIR__ . '/includes/producto-card.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPaginas > 1): ?>
                    <nav class="mt-5" aria-label="Paginacion">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e(url_tienda(['pagina' => $pagina - 1])) ?>">Anterior</a>
                            </li>

                            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                                <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= e(url_tienda(['pagina' => $i])) ?>"><?= $i ?></a>
                                </li>
                            <?php endfor; ?>

                            <li class="page-item <?= $pagina >= $totalPaginas ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e(url_tienda(['pagina' => $pagina + 1])) ?>">Siguiente</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
