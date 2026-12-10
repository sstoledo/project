<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$slug = trim((string) ($_GET['slug'] ?? ''));

$detalle = $slug === '' ? null : consultar(
    'SELECT p.*, c.nombre AS categoria, c.slug AS categoria_slug, c.icono AS icono_categoria, m.nombre AS marca
     FROM productos p
     JOIN categorias c ON c.id = p.categoria_id
     LEFT JOIN marcas m ON m.id = p.marca_id
     WHERE p.slug = ? AND p.activo = 1',
    [$slug]
)->fetch_assoc();

if ($detalle === null) {
    http_response_code(404);
    $titulo = 'Producto no encontrado';
    include __DIR__ . '/includes/head.php';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="container py-5">
        <div class="panel empty-state">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <h5>No encontramos ese producto</h5>
            <p>Puede que ya no este disponible en el catalogo.</p>
            <a class="btn-coco" href="tienda.php">Volver a la tienda</a>
        </div>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$compatibilidades = consultar(
    'SELECT marca_vehiculo, modelo_vehiculo, anio_desde, anio_hasta
     FROM compatibilidades WHERE producto_id = ? ORDER BY marca_vehiculo, modelo_vehiculo',
    [(int) $detalle['id']]
)->fetch_all(MYSQLI_ASSOC);

$galeria = consultar(
    'SELECT * FROM producto_imagenes WHERE producto_id = ? ORDER BY orden, id LIMIT 8',
    [(int) $detalle['id']]
)->fetch_all(MYSQLI_ASSOC);

$resumenResenas = consultar(
    "SELECT COUNT(*) AS total, COALESCE(AVG(calificacion), 0) AS promedio
     FROM resenas WHERE producto_id = ? AND estado = 'aprobada'",
    [(int) $detalle['id']]
)->fetch_assoc();

$resenas = consultar(
    "SELECT r.calificacion, r.comentario, r.created_at, u.nombres, u.apellidos
     FROM resenas r
     JOIN usuarios u ON u.id = r.usuario_id
     WHERE r.producto_id = ? AND r.estado = 'aprobada'
     ORDER BY r.created_at DESC
     LIMIT 6",
    [(int) $detalle['id']]
)->fetch_all(MYSQLI_ASSOC);

$relacionados = consultar(
    'SELECT p.*, c.nombre AS categoria, c.icono AS icono_categoria, m.nombre AS marca
     FROM productos p
     JOIN categorias c ON c.id = p.categoria_id
     LEFT JOIN marcas m ON m.id = p.marca_id
     WHERE p.activo = 1 AND p.categoria_id = ? AND p.id <> ?
     ORDER BY p.destacado DESC, p.id DESC
     LIMIT 4',
    [(int) $detalle['categoria_id'], (int) $detalle['id']]
)->fetch_all(MYSQLI_ASSOC);

$enOferta = tiene_oferta($detalle);
$agotado = esta_agotado($detalle);
$stock = (int) $detalle['stock'];
$promedio = round((float) $resumenResenas['promedio'], 1);

$titulo = $detalle['nombre'];

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <nav class="breadcrumb-coco">
        <a href="index.php">Inicio</a> <i class="fa-solid fa-chevron-right mx-1"></i>
        <a href="tienda.php">Tienda</a> <i class="fa-solid fa-chevron-right mx-1"></i>
        <a href="tienda.php?cat=<?= e($detalle['categoria_slug']) ?>"><?= e($detalle['categoria']) ?></a>
        <i class="fa-solid fa-chevron-right mx-1"></i> <span><?= e($detalle['nombre']) ?></span>
    </nav>

    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <?php $imagenDetalle = imagen_producto($detalle); ?>
            <div class="detail-gallery">
                <?php if ($imagenDetalle !== null): ?>
                    <img src="<?= e($imagenDetalle) ?>" alt="<?= e($detalle['nombre']) ?>"
                         class="img-fluid rounded">
                <?php else: ?>
                    <i class="fa-solid <?= e($detalle['icono_categoria']) ?>"></i>
                <?php endif; ?>
            </div>

            <?php $galeriaUrls = array_values(array_filter(array_map('imagen_galeria', $galeria))); ?>
            <?php if ($galeriaUrls !== []): ?>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <?php foreach ($galeriaUrls as $urlGaleria): ?>
                        <img src="<?= e($urlGaleria) ?>" alt="Vista adicional de <?= e($detalle['nombre']) ?>"
                             style="width:72px;height:72px;object-fit:cover;border-radius:10px;border:1px solid #e5e9f0;">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-6">
            <span class="product-brand"><?= e($detalle['marca'] ?? 'CocoCars') ?></span>
            <h1 class="mt-2 mb-2" style="font-size: clamp(1.5rem, 3vw, 2rem);"><?= e($detalle['nombre']) ?></h1>
            <p class="text-muted"><?= e($detalle['descripcion_corta']) ?></p>

            <?php if ((int) $resumenResenas['total'] > 0): ?>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fa-<?= $i <= round($promedio) ? 'solid' : 'regular' ?> fa-star"></i>
                        <?php endfor; ?>
                    </span>
                    <small class="text-muted"><?= e((string) $promedio) ?> de 5 (<?= (int) $resumenResenas['total'] ?> resenas)</small>
                </div>
            <?php endif; ?>

            <div class="detail-price">
                <span class="price-now"><?= e(money(precio_venta($detalle))) ?></span>
                <?php if ($enOferta): ?>
                    <span class="price-old"><?= e(money($detalle['precio'])) ?></span>
                    <span class="badge-oferta position-static">-<?= descuento_porcentaje($detalle) ?>%</span>
                <?php endif; ?>
            </div>
            <small class="text-muted">Precio con IGV incluido</small>

            <div class="detail-meta">
                <span class="chip"><i class="fa-solid fa-barcode"></i> SKU <?= e($detalle['sku']) ?></span>
                <span class="chip"><i class="fa-solid fa-layer-group"></i> <?= e($detalle['categoria']) ?></span>
                <?php if ($agotado): ?>
                    <span class="chip chip-warn"><i class="fa-solid fa-circle-exclamation"></i> Agotado</span>
                <?php else: ?>
                    <span class="chip chip-ok"><i class="fa-solid fa-circle-check"></i> <?= $stock ?> en stock</span>
                <?php endif; ?>
            </div>

            <?php if (!$agotado): ?>
                <form action="acciones/carrito.php" method="POST" class="d-flex flex-wrap align-items-end gap-3 mb-4">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="agregar">
                    <input type="hidden" name="producto_id" value="<?= (int) $detalle['id'] ?>">

                    <div>
                        <label class="form-label" for="cantidad">Cantidad</label>
                        <input class="qty-input" type="number" id="cantidad" name="cantidad"
                               value="1" min="1" max="<?= $stock ?>">
                    </div>

                    <button class="btn-coco" type="submit">
                        <i class="fa-solid fa-cart-plus"></i> Agregar al carrito
                    </button>
                    <a class="btn-outline-coco" href="carrito.php">
                        <i class="fa-solid fa-bag-shopping"></i> Ver carrito
                    </a>
                </form>
            <?php else: ?>
                <div class="alert alert-warning">
                    Este repuesto esta agotado. Escribenos a <?= e(SITIO_EMAIL) ?> y te avisamos cuando llegue.
                </div>
            <?php endif; ?>

            <div class="panel">
                <div class="panel-head">Descripcion</div>
                <div class="panel-body">
                    <p class="mb-0"><?= nl2br(e($detalle['descripcion'])) ?></p>
                </div>
            </div>
        </div>
    </div>

    <?php if ($compatibilidades !== []): ?>
        <div class="mt-5">
            <h2 class="h5 mb-3"><i class="fa-solid fa-car me-2"></i>Compatibilidad</h2>
            <div class="admin-card">
                <div class="table-scroll">
                    <table class="table tabla-compat mb-0">
                        <thead>
                            <tr>
                                <th>Marca</th>
                                <th>Modelo</th>
                                <th>Anios</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($compatibilidades as $compat): ?>
                                <tr>
                                    <td><?= e($compat['marca_vehiculo']) ?></td>
                                    <td><?= e($compat['modelo_vehiculo']) ?></td>
                                    <td><?= (int) $compat['anio_desde'] ?> - <?= (int) $compat['anio_hasta'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="text-muted mt-2 mb-0">
                <i class="fa-solid fa-circle-info me-2"></i>
                Verifica el anio de tu vehiculo antes de comprar. Si tienes dudas, escribenos por WhatsApp.
            </p>
        </div>
    <?php endif; ?>

    <?php if ($resenas !== []): ?>
        <div class="mt-5">
            <h2 class="h5 mb-3"><i class="fa-solid fa-comments me-2"></i>Opiniones de clientes</h2>
            <div class="panel">
                <div class="panel-body">
                    <?php foreach ($resenas as $resena): ?>
                        <div class="review-item">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong><?= e($resena['nombres'] . ' ' . $resena['apellidos']) ?></strong>
                                <span class="stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa-<?= $i <= (int) $resena['calificacion'] ? 'solid' : 'regular' ?> fa-star"></i>
                                    <?php endfor; ?>
                                </span>
                            </div>
                            <p class="mb-1"><?= e($resena['comentario']) ?></p>
                            <small class="text-muted"><?= e(date('d/m/Y', strtotime($resena['created_at']))) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($relacionados !== []): ?>
        <div class="mt-5">
            <h2 class="h5 mb-3">Tambien te puede interesar</h2>
            <div class="row g-4">
                <?php foreach ($relacionados as $producto): ?>
                    <div class="col-6 col-md-3">
                        <?php include __DIR__ . '/includes/producto-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
