<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Producto: compatibilidades con vehiculos
|--------------------------------------------------------------------------
| Indica para que marca, modelo y rango de anios sirve el repuesto.
| Se muestran en la ficha del producto en la tienda.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'almacen', 'catalogo']);

$id = (int) ($_GET['id'] ?? 0);

$producto = $id > 0
    ? consultar('SELECT id, nombre, sku FROM productos WHERE id = ?', [$id])->fetch_assoc()
    : null;

if ($producto === null) {
    flash('danger', 'El producto no existe.');
    redirigir('productos.php');
}

$compatibilidades = consultar(
    'SELECT * FROM compatibilidades WHERE producto_id = ? ORDER BY marca_vehiculo, modelo_vehiculo, anio_desde',
    [$id]
)->fetch_all(MYSQLI_ASSOC);

$titulo = 'Compatibilidades';
$adminActivo = 'productos';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Compatibilidades</h1>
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

<div class="admin-card mb-4">
    <div class="head">Agregar vehiculo compatible</div>
    <div class="p-4">
        <form action="producto-compatibilidad-guardar.php" method="POST" class="row g-3 align-items-end">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="accion" value="crear">
            <input type="hidden" name="producto_id" value="<?= (int) $producto['id'] ?>">

            <div class="col-md-4">
                <label class="form-label" for="marca_vehiculo">Marca del vehiculo *</label>
                <input class="form-control" type="text" id="marca_vehiculo" name="marca_vehiculo"
                       maxlength="60" placeholder="Toyota" required>
            </div>

            <div class="col-md-3">
                <label class="form-label" for="modelo_vehiculo">Modelo *</label>
                <input class="form-control" type="text" id="modelo_vehiculo" name="modelo_vehiculo"
                       maxlength="60" placeholder="Corolla" required>
            </div>

            <div class="col-md-2">
                <label class="form-label" for="anio_desde">Desde *</label>
                <input class="form-control" type="number" id="anio_desde" name="anio_desde"
                       min="1900" max="2100" value="<?= (int) date('Y') - 10 ?>" required>
            </div>

            <div class="col-md-2">
                <label class="form-label" for="anio_hasta">Hasta *</label>
                <input class="form-control" type="number" id="anio_hasta" name="anio_hasta"
                       min="1900" max="2100" value="<?= (int) date('Y') ?>" required>
            </div>

            <div class="col-md-1">
                <button class="btn-coco w-100" type="submit" aria-label="Agregar compatibilidad">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="admin-card">
    <div class="head"><?= count($compatibilidades) ?> vehiculo<?= count($compatibilidades) === 1 ? '' : 's' ?> compatible<?= count($compatibilidades) === 1 ? '' : 's' ?></div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Marca</th>
                    <th>Modelo</th>
                    <th>Rango de anios</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($compatibilidades === []): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">Sin compatibilidades registradas.</td></tr>
                <?php endif; ?>

                <?php foreach ($compatibilidades as $compat): ?>
                    <tr>
                        <td><strong><?= e($compat['marca_vehiculo']) ?></strong></td>
                        <td><?= e($compat['modelo_vehiculo']) ?></td>
                        <td><?= (int) $compat['anio_desde'] ?> – <?= (int) $compat['anio_hasta'] ?></td>
                        <td>
                            <form action="producto-compatibilidad-guardar.php" method="POST" class="mb-0"
                                  onsubmit="return confirm('¿Eliminar esta compatibilidad?');">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="producto_id" value="<?= (int) $producto['id'] ?>">
                                <input type="hidden" name="compatibilidad_id" value="<?= (int) $compat['id'] ?>">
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
