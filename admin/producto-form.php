<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'almacen', 'catalogo']);

$id = (int) ($_GET['id'] ?? 0);
$producto = null;

if ($id > 0) {
    $producto = consultar('SELECT * FROM productos WHERE id = ?', [$id])->fetch_assoc();

    if ($producto === null) {
        flash('danger', 'El producto no existe.');
        redirigir('productos.php');
    }
}

// Datos enviados por un intento anterior con errores de validacion.
$repost = $_SESSION['form_producto'] ?? null;
unset($_SESSION['form_producto']);

$valores = $repost ?? $producto ?? [
    'sku' => '',
    'nombre' => '',
    'descripcion_corta' => '',
    'descripcion' => '',
    'precio' => '',
    'precio_oferta' => '',
    'stock' => 0,
    'categoria_id' => '',
    'marca_id' => '',
    'imagen' => '',
    'destacado' => 0,
    'activo' => 1,
];

$padres = consultar(
    'SELECT id, nombre FROM categorias WHERE padre_id IS NULL AND activo = 1 ORDER BY orden'
)->fetch_all(MYSQLI_ASSOC);

$hijas = consultar(
    'SELECT id, padre_id, nombre FROM categorias WHERE padre_id IS NOT NULL AND activo = 1 ORDER BY orden'
)->fetch_all(MYSQLI_ASSOC);

$hijasPorPadre = [];
foreach ($hijas as $hija) {
    $hijasPorPadre[(int) $hija['padre_id']][] = $hija;
}

$marcas = consultar('SELECT id, nombre FROM marcas WHERE activo = 1 ORDER BY nombre')->fetch_all(MYSQLI_ASSOC);

$totalGaleria = 0;
$totalCompat = 0;

if ($producto !== null) {
    $totalGaleria = (int) consultar(
        'SELECT COUNT(*) AS total FROM producto_imagenes WHERE producto_id = ?',
        [$id]
    )->fetch_assoc()['total'];

    $totalCompat = (int) consultar(
        'SELECT COUNT(*) AS total FROM compatibilidades WHERE producto_id = ?',
        [$id]
    )->fetch_assoc()['total'];
}

$titulo = $producto === null ? 'Nuevo producto' : 'Editar producto';
$adminActivo = 'productos';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1><?= $producto === null ? 'Nuevo producto' : 'Editar producto' ?></h1>
        <p class="text-muted mb-0">
            <?= $producto === null ? 'Completa los datos del repuesto.' : 'SKU ' . e($producto['sku']) ?>
        </p>
    </div>
    <a class="btn-outline-coco" href="productos.php">
        <i class="fa-solid fa-arrow-left"></i> Volver
    </a>
</div>

<form action="producto-guardar.php" method="POST" enctype="multipart/form-data" class="row g-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int) ($producto['id'] ?? 0) ?>">

    <div class="col-lg-8">
        <div class="admin-card mb-4">
            <div class="head">Informacion del producto</div>
            <div class="table-scroll">
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="sku">SKU *</label>
                            <input class="form-control" type="text" id="sku" name="sku"
                                   value="<?= e($valores['sku']) ?>" required>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label" for="nombre">Nombre *</label>
                            <input class="form-control" type="text" id="nombre" name="nombre"
                                   value="<?= e($valores['nombre']) ?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="descripcion_corta">Descripcion corta</label>
                            <input class="form-control" type="text" id="descripcion_corta" name="descripcion_corta"
                                   maxlength="200" value="<?= e($valores['descripcion_corta']) ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="descripcion">Descripcion completa</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="5"><?= e($valores['descripcion']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="head">Precios e inventario</div>
            <div class="table-scroll">
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="precio">Precio (S/) *</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="precio" name="precio"
                                   value="<?= e($valores['precio']) ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="precio_oferta">Precio de oferta (S/)</label>
                            <input class="form-control" type="number" step="0.01" min="0" id="precio_oferta"
                                   name="precio_oferta" value="<?= e($valores['precio_oferta']) ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="stock">Stock *</label>
                            <input class="form-control" type="number" min="0" id="stock" name="stock"
                                   value="<?= e((string) $valores['stock']) ?>" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card mb-4">
            <div class="head">Clasificacion</div>
            <div class="p-4">
                <div class="mb-3">
                    <label class="form-label" for="categoria_id">Categoria *</label>
                    <select class="form-select" id="categoria_id" name="categoria_id" required>
                        <option value="">Selecciona una categoria</option>
                        <?php foreach ($padres as $padre): ?>
                            <option value="<?= (int) $padre['id'] ?>"
                                <?= (int) $valores['categoria_id'] === (int) $padre['id'] ? 'selected' : '' ?>>
                                <?= e($padre['nombre']) ?>
                            </option>

                            <?php foreach ($hijasPorPadre[(int) $padre['id']] ?? [] as $hija): ?>
                                <option value="<?= (int) $hija['id'] ?>"
                                    <?= (int) $valores['categoria_id'] === (int) $hija['id'] ? 'selected' : '' ?>>
                                    &nbsp;&nbsp;— <?= e($hija['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="marca_id">Marca</label>
                    <select class="form-select" id="marca_id" name="marca_id">
                        <option value="">Sin marca</option>
                        <?php foreach ($marcas as $marca): ?>
                            <option value="<?= (int) $marca['id'] ?>"
                                <?= (int) $valores['marca_id'] === (int) $marca['id'] ? 'selected' : '' ?>>
                                <?= e($marca['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="imagen_archivo">Imagen principal</label>
                    <?php $imagenActual = $producto !== null ? imagen_producto($producto) : null; ?>
                    <?php if ($imagenActual !== null): ?>
                        <div class="mb-2">
                            <img src="<?= e($imagenActual) ?>" alt="<?= e($valores['nombre']) ?>"
                                 style="max-width:100%;max-height:140px;border-radius:10px;object-fit:cover;">
                        </div>
                    <?php endif; ?>

                    <?php if (cloudinary_configurado()): ?>
                        <input class="form-control" type="file" id="imagen_archivo" name="imagen_archivo"
                               accept="image/jpeg,image/png,image/webp,image/gif">
                        <div class="form-text">JPG, PNG, WEBP o GIF hasta 5 MB. Se guarda en Cloudinary.</div>

                        <?php if ($producto !== null && !empty($producto['imagen_public_id'])): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="quitar_imagen"
                                       name="quitar_imagen" value="1">
                                <label class="form-check-label" for="quitar_imagen">Quitar imagen actual</label>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="alert alert-warning small py-2 mb-2">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                            Cloudinary no esta configurado. Puedes indicar una ruta local por ahora.
                        </div>
                        <input class="form-control" type="text" id="imagen" name="imagen"
                               value="<?= e($valores['imagen']) ?>" placeholder="assets/img/productos/aceite.jpg">
                        <div class="form-text">Opcional. Si queda vacio se usa el icono de la categoria.</div>
                    <?php endif; ?>
                </div>

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="destacado" name="destacado" value="1"
                        <?= (int) $valores['destacado'] === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="destacado">Mostrar en destacados</label>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"
                        <?= (int) $valores['activo'] === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="activo">Publicado en la tienda</label>
                </div>
            </div>
        </div>

        <?php if ($producto !== null): ?>
            <div class="admin-card mb-4">
                <div class="head">Contenido adicional</div>
                <div class="p-4 d-grid gap-2">
                    <a class="btn-outline-coco" href="producto-imagenes.php?id=<?= (int) $producto['id'] ?>">
                        <i class="fa-solid fa-images"></i> Galeria (<?= $totalGaleria ?>)
                    </a>
                    <a class="btn-outline-coco" href="producto-compatibilidades.php?id=<?= (int) $producto['id'] ?>">
                        <i class="fa-solid fa-car-side"></i> Compatibilidades (<?= $totalCompat ?>)
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <button class="btn-coco w-100" type="submit">
            <i class="fa-solid fa-floppy-disk"></i> Guardar producto
        </button>
    </div>
</form>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
