<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Producto: galeria de imagenes
|--------------------------------------------------------------------------
| Solo se guarda el public_id de Cloudinary; la URL se deriva al mostrar.
| Si Cloudinary no esta configurado, la pantalla lo avisa y no permite subir.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'almacen', 'catalogo']);

$id = (int) ($_GET['id'] ?? 0);

$producto = $id > 0
    ? consultar('SELECT id, nombre, sku, slug FROM productos WHERE id = ?', [$id])->fetch_assoc()
    : null;

if ($producto === null) {
    flash('danger', 'El producto no existe.');
    redirigir('productos.php');
}

$imagenes = consultar(
    'SELECT * FROM producto_imagenes WHERE producto_id = ? ORDER BY orden, id',
    [$id]
)->fetch_all(MYSQLI_ASSOC);

$configurado = cloudinary_configurado();

$titulo = 'Galeria del producto';
$adminActivo = 'productos';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Galeria de imagenes</h1>
        <p class="text-muted mb-0">
            <?= e($producto['nombre']) ?> · <code><?= e($producto['sku']) ?></code>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn-outline-coco" href="producto-form.php?id=<?= (int) $producto['id'] ?>">
            <i class="fa-solid fa-pen"></i> Editar producto
        </a>
        <a class="btn-outline-coco" href="productos.php">
            <i class="fa-solid fa-arrow-left"></i> Productos
        </a>
    </div>
</div>

<?php if (!$configurado): ?>
    <div class="alert alert-warning">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        <strong>Cloudinary no esta configurado.</strong>
        Define <code>CLOUDINARY_CLOUD_NAME</code>, <code>CLOUDINARY_API_KEY</code> y
        <code>CLOUDINARY_API_SECRET</code> antes de arrancar el servidor para habilitar la subida de imagenes.
        Las imagenes ya registradas se siguen mostrando si existe el cloud name.
    </div>
<?php endif; ?>

<div class="admin-card mb-4">
    <div class="head">Subir imagen</div>
    <div class="p-4">
        <form action="producto-imagen-guardar.php" method="POST" enctype="multipart/form-data"
              class="row g-3 align-items-end">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="accion" value="subir">
            <input type="hidden" name="producto_id" value="<?= (int) $producto['id'] ?>">

            <div class="col-md-6">
                <label class="form-label" for="archivo">Archivo *</label>
                <input class="form-control" type="file" id="archivo" name="archivo"
                       accept="image/jpeg,image/png,image/webp,image/gif" <?= $configurado ? '' : 'disabled' ?> required>
            </div>

            <div class="col-md-3">
                <label class="form-label" for="orden">Orden</label>
                <input class="form-control" type="number" min="0" max="999" id="orden" name="orden" value="0">
            </div>

            <div class="col-md-3">
                <button class="btn-coco w-100" type="submit" <?= $configurado ? '' : 'disabled' ?>>
                    <i class="fa-solid fa-cloud-arrow-up"></i> Subir
                </button>
            </div>
        </form>
    </div>
</div>

<div class="admin-card">
    <div class="head"><?= count($imagenes) ?> imagen<?= count($imagenes) === 1 ? '' : 'es' ?> registrada<?= count($imagenes) === 1 ? '' : 's' ?></div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Vista</th>
                    <th>Referencia</th>
                    <th>Orden</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($imagenes === []): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">Este producto todavia no tiene imagenes de galeria.</td></tr>
                <?php endif; ?>

                <?php foreach ($imagenes as $imagen): ?>
                    <?php $url = imagen_galeria($imagen); ?>
                    <tr>
                        <td>
                            <?php if ($url !== null): ?>
                                <img src="<?= e($url) ?>" alt="Imagen del producto"
                                     style="width:80px;height:80px;object-fit:cover;border-radius:10px;">
                            <?php else: ?>
                                <span class="text-muted">Sin vista</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($imagen['public_id'])): ?>
                                <code class="small"><?= e($imagen['public_id']) ?></code>
                            <?php else: ?>
                                <span class="small text-muted"><?= e($imagen['ruta'] ?? 'Sin ruta') ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form action="producto-imagen-guardar.php" method="POST" class="d-flex gap-1 mb-0 align-items-center">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="accion" value="orden">
                                <input type="hidden" name="producto_id" value="<?= (int) $producto['id'] ?>">
                                <input type="hidden" name="imagen_id" value="<?= (int) $imagen['id'] ?>">
                                <input class="form-control form-control-sm" type="number" min="0" max="999"
                                       name="orden" value="<?= (int) $imagen['orden'] ?>" style="width:80px;"
                                       aria-label="Orden de la imagen">
                                <button class="btn-mini" type="submit" aria-label="Guardar orden">
                                    <i class="fa-solid fa-floppy-disk"></i>
                                </button>
                            </form>
                        </td>
                        <td>
                            <form action="producto-imagen-guardar.php" method="POST" class="mb-0"
                                  onsubmit="return confirm('¿Eliminar esta imagen de la galeria?');">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="producto_id" value="<?= (int) $producto['id'] ?>">
                                <input type="hidden" name="imagen_id" value="<?= (int) $imagen['id'] ?>">
                                <button class="btn-mini danger" type="submit"><i class="fa-solid fa-trash"></i> Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
