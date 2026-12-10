<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Catalogo: categorias de productos
|--------------------------------------------------------------------------
| Categorias de dos niveles (padre / hija). Una categoria con subcategorias
| o con productos asociados no se puede eliminar; solo ocultar.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'catalogo']);

$categorias = consultar(
    'SELECT c.*,
            p.nombre AS padre,
            (SELECT COUNT(*) FROM productos pr WHERE pr.categoria_id = c.id) AS productos,
            (SELECT COUNT(*) FROM categorias h WHERE h.padre_id = c.id) AS hijas
     FROM categorias c
     LEFT JOIN categorias p ON p.id = c.padre_id
     ORDER BY c.orden, c.nombre'
)->fetch_all(MYSQLI_ASSOC);

$raices = [];
$porPadre = [];

foreach ($categorias as $categoria) {
    if ($categoria['padre_id'] === null) {
        $raices[] = $categoria;
    } else {
        $porPadre[(int) $categoria['padre_id']][] = $categoria;
    }
}

$totalProductos = array_sum(array_column($categorias, 'productos'));

$titulo = 'Categorias';
$adminActivo = 'categorias';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Categorias</h1>
        <p class="text-muted mb-0">
            <?= count($raices) ?> categoria<?= count($raices) === 1 ? '' : 's' ?> principal<?= count($raices) === 1 ? '' : 'es' ?>
            y <?= count($categorias) - count($raices) ?> subcategoria<?= count($categorias) - count($raices) === 1 ? '' : 's' ?>
            · <?= (int) $totalProductos ?> producto<?= (int) $totalProductos === 1 ? '' : 's' ?> clasificado<?= (int) $totalProductos === 1 ? '' : 's' ?>
        </p>
    </div>
    <a class="btn-coco" href="categoria-form.php">
        <i class="fa-solid fa-plus"></i> Nueva categoria
    </a>
</div>

<?php foreach ($raices as $raiz): ?>
    <div class="admin-card mb-4">
        <div class="head d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <span>
                <i class="fa-solid <?= e($raiz['icono']) ?> me-1"></i>
                <?= e($raiz['nombre']) ?>
                <small class="text-muted">/<?= e($raiz['slug']) ?></small>
            </span>
            <div class="acciones">
                <a class="btn-mini" href="categoria-form.php?padre=<?= (int) $raiz['id'] ?>">
                    <i class="fa-solid fa-plus"></i> Subcategoria
                </a>
                <a class="btn-mini" href="categoria-form.php?id=<?= (int) $raiz['id'] ?>">
                    <i class="fa-solid fa-pen"></i> Editar
                </a>
                <form action="categoria-guardar.php" method="POST" class="mb-0">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="cambiar-estado">
                    <input type="hidden" name="id" value="<?= (int) $raiz['id'] ?>">
                    <input type="hidden" name="activo" value="<?= (int) $raiz['activo'] === 1 ? 0 : 1 ?>">
                    <button class="btn-mini <?= (int) $raiz['activo'] === 1 ? 'danger' : '' ?>" type="submit">
                        <i class="fa-solid <?= (int) $raiz['activo'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                        <?= (int) $raiz['activo'] === 1 ? 'Ocultar' : 'Publicar' ?>
                    </button>
                </form>
                <form action="categoria-guardar.php" method="POST" class="mb-0"
                      onsubmit="return confirm('¿Eliminar la categoria <?= e(addslashes($raiz['nombre'])) ?>?');">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id" value="<?= (int) $raiz['id'] ?>">
                    <button class="btn-mini danger" type="submit"><i class="fa-solid fa-trash"></i> Eliminar</button>
                </form>
            </div>
        </div>

        <div class="table-scroll">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Categoria</th>
                        <th>Orden</th>
                        <th>Productos</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong><?= e($raiz['nombre']) ?></strong>
                            <?php if ($raiz['padre'] !== null): ?>
                                <br><small class="text-muted">Padre: <?= e($raiz['padre']) ?></small>
                            <?php endif; ?>
                            <br><small class="text-muted"><?= e($raiz['descripcion'] ?? 'Sin descripcion') ?></small>
                        </td>
                        <td><?= (int) $raiz['orden'] ?></td>
                        <td><?= (int) $raiz['productos'] ?></td>
                        <td>
                            <span class="estado <?= (int) $raiz['activo'] === 1 ? 'estado-pagado' : 'estado-cancelado' ?>">
                                <?= (int) $raiz['activo'] === 1 ? 'activa' : 'oculta' ?>
                            </span>
                        </td>
                        <td>
                            <small class="text-muted"><?= (int) $raiz['hijas'] ?> subcategoria<?= (int) $raiz['hijas'] === 1 ? '' : 's' ?></small>
                        </td>
                    </tr>

                    <?php foreach ($porPadre[(int) $raiz['id']] ?? [] as $hija): ?>
                        <tr>
                            <td class="ps-4">
                                <i class="fa-solid fa-turn-up fa-rotate-90 text-muted me-1"></i>
                                <strong><?= e($hija['nombre']) ?></strong>
                                <br><small class="text-muted">/<?= e($hija['slug']) ?></small>
                            </td>
                            <td><?= (int) $hija['orden'] ?></td>
                            <td><?= (int) $hija['productos'] ?></td>
                            <td>
                                <span class="estado <?= (int) $hija['activo'] === 1 ? 'estado-pagado' : 'estado-cancelado' ?>">
                                    <?= (int) $hija['activo'] === 1 ? 'activa' : 'oculta' ?>
                                </span>
                            </td>
                            <td>
                                <div class="acciones">
                                    <a class="btn-mini" href="categoria-form.php?id=<?= (int) $hija['id'] ?>">
                                        <i class="fa-solid fa-pen"></i> Editar
                                    </a>
                                    <form action="categoria-guardar.php" method="POST" class="mb-0">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="accion" value="cambiar-estado">
                                        <input type="hidden" name="id" value="<?= (int) $hija['id'] ?>">
                                        <input type="hidden" name="activo" value="<?= (int) $hija['activo'] === 1 ? 0 : 1 ?>">
                                        <button class="btn-mini <?= (int) $hija['activo'] === 1 ? 'danger' : '' ?>" type="submit">
                                            <i class="fa-solid <?= (int) $hija['activo'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                            <?= (int) $hija['activo'] === 1 ? 'Ocultar' : 'Publicar' ?>
                                        </button>
                                    </form>
                                    <form action="categoria-guardar.php" method="POST" class="mb-0"
                                          onsubmit="return confirm('¿Eliminar la subcategoria <?= e(addslashes($hija['nombre'])) ?>?');">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int) $hija['id'] ?>">
                                        <button class="btn-mini danger" type="submit"><i class="fa-solid fa-trash"></i> Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (($porPadre[(int) $raiz['id']] ?? []) === []): ?>
                        <tr>
                            <td class="ps-4 text-muted" colspan="5">
                                Sin subcategorias. Puedes crear una o clasificar productos directamente en esta categoria.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($raices === []): ?>
    <div class="admin-card">
        <div class="p-4 text-center text-muted">
            Todavia no hay categorias. Crea la primera para clasificar los productos.
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
