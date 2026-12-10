<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'almacen', 'catalogo']);

$busqueda = trim((string) ($_GET['q'] ?? ''));
$estado = (string) ($_GET['estado'] ?? 'activos');

$condiciones = [];
$parametros = [];

if ($busqueda !== '') {
    $condiciones[] = '(p.nombre LIKE ? OR p.sku LIKE ?)';
    $like = '%' . $busqueda . '%';
    $parametros[] = $like;
    $parametros[] = $like;
}

if ($estado === 'activos') {
    $condiciones[] = 'p.activo = 1';
} elseif ($estado === 'inactivos') {
    $condiciones[] = 'p.activo = 0';
}

$where = $condiciones === [] ? '1 = 1' : implode(' AND ', $condiciones);

$productos = consultar(
    "SELECT p.*, c.nombre AS categoria, m.nombre AS marca
     FROM productos p
     JOIN categorias c ON c.id = p.categoria_id
     LEFT JOIN marcas m ON m.id = p.marca_id
     WHERE $where
     ORDER BY p.id DESC
     LIMIT 100",
    $parametros
)->fetch_all(MYSQLI_ASSOC);

$titulo = 'Productos';
$adminActivo = 'productos';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Productos</h1>
        <p class="text-muted mb-0"><?= count($productos) ?> producto<?= count($productos) === 1 ? '' : 's' ?> en la lista</p>
    </div>
    <a class="btn-coco" href="producto-form.php">
        <i class="fa-solid fa-plus"></i> Nuevo producto
    </a>
</div>

<div class="admin-card mb-4">
    <div class="head">
        <form class="d-flex flex-wrap align-items-end gap-2" action="productos.php" method="GET">
            <div>
                <label class="form-label" for="q">Buscar</label>
                <input class="form-control form-control-sm" type="search" id="q" name="q"
                       value="<?= e($busqueda) ?>" placeholder="Nombre o SKU">
            </div>
            <div>
                <label class="form-label" for="estado">Estado</label>
                <select class="form-select form-select-sm" id="estado" name="estado">
                    <option value="activos" <?= $estado === 'activos' ? 'selected' : '' ?>>Activos</option>
                    <option value="inactivos" <?= $estado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
                    <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
                </select>
            </div>
            <button class="btn-mini" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
            <a class="btn-mini" href="productos.php">Limpiar</a>
        </form>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Producto</th>
                    <th>Categoria</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($productos === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No hay productos con esos filtros.</td></tr>
                <?php endif; ?>

                <?php foreach ($productos as $producto): ?>
                    <tr>
                        <td><code><?= e($producto['sku']) ?></code></td>
                        <td>
                            <?= e($producto['nombre']) ?><br>
                            <small class="text-muted"><?= e($producto['marca'] ?? 'Sin marca') ?></small>
                        </td>
                        <td><?= e($producto['categoria']) ?></td>
                        <td>
                            <?php if (tiene_oferta($producto)): ?>
                                <?= e(money($producto['precio_oferta'])) ?><br>
                                <small class="text-muted text-decoration-line-through"><?= e(money($producto['precio'])) ?></small>
                            <?php else: ?>
                                <?= e(money($producto['precio'])) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="estado <?= (int) $producto['stock'] === 0 ? 'estado-cancelado' : ((int) $producto['stock'] <= 5 ? 'estado-pendiente' : 'estado-pagado') ?>">
                                <?= (int) $producto['stock'] ?>
                            </span>
                        </td>
                        <td>
                            <span class="estado <?= (int) $producto['activo'] === 1 ? 'estado-pagado' : 'estado-cancelado' ?>">
                                <?= (int) $producto['activo'] === 1 ? 'activo' : 'inactivo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="acciones">
                                <a class="btn-mini" href="producto-form.php?id=<?= (int) $producto['id'] ?>">
                                    <i class="fa-solid fa-pen"></i> Editar
                                </a>
                                <a class="btn-mini" href="producto-imagenes.php?id=<?= (int) $producto['id'] ?>">
                                    <i class="fa-solid fa-images"></i> Galeria
                                </a>
                                <a class="btn-mini" href="producto-compatibilidades.php?id=<?= (int) $producto['id'] ?>">
                                    <i class="fa-solid fa-car-side"></i> Compat.
                                </a>
                                <form action="producto-guardar.php" method="POST" class="mb-0">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="accion" value="cambiar-estado">
                                    <input type="hidden" name="id" value="<?= (int) $producto['id'] ?>">
                                    <input type="hidden" name="activo" value="<?= (int) $producto['activo'] === 1 ? 0 : 1 ?>">
                                    <button class="btn-mini <?= (int) $producto['activo'] === 1 ? 'danger' : '' ?>" type="submit">
                                        <i class="fa-solid <?= (int) $producto['activo'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                        <?= (int) $producto['activo'] === 1 ? 'Ocultar' : 'Publicar' ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
