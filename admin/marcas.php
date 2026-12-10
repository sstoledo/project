<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Catalogo: marcas de repuestos
|--------------------------------------------------------------------------
| Una marca con productos asociados no se elimina; solo se oculta.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'catalogo']);

$marcas = consultar(
    'SELECT m.*, (SELECT COUNT(*) FROM productos p WHERE p.marca_id = m.id) AS productos
     FROM marcas m
     ORDER BY m.nombre'
)->fetch_all(MYSQLI_ASSOC);

$activas = count(array_filter($marcas, static fn (array $m): bool => (int) $m['activo'] === 1));

$titulo = 'Marcas';
$adminActivo = 'marcas';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Marcas</h1>
        <p class="text-muted mb-0">
            <?= count($marcas) ?> marca<?= count($marcas) === 1 ? '' : 's' ?>,
            <?= $activas ?> activa<?= $activas === 1 ? '' : 's' ?>
        </p>
    </div>
    <a class="btn-coco" href="marca-form.php">
        <i class="fa-solid fa-plus"></i> Nueva marca
    </a>
</div>

<div class="admin-card">
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Marca</th>
                    <th>Slug</th>
                    <th>Productos</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($marcas === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Todavia no hay marcas registradas.</td></tr>
                <?php endif; ?>

                <?php foreach ($marcas as $marca): ?>
                    <tr>
                        <td><strong><?= e($marca['nombre']) ?></strong></td>
                        <td><code><?= e($marca['slug']) ?></code></td>
                        <td><?= (int) $marca['productos'] ?></td>
                        <td>
                            <span class="estado <?= (int) $marca['activo'] === 1 ? 'estado-pagado' : 'estado-cancelado' ?>">
                                <?= (int) $marca['activo'] === 1 ? 'activa' : 'oculta' ?>
                            </span>
                        </td>
                        <td>
                            <div class="acciones">
                                <a class="btn-mini" href="marca-form.php?id=<?= (int) $marca['id'] ?>">
                                    <i class="fa-solid fa-pen"></i> Editar
                                </a>
                                <form action="marca-guardar.php" method="POST" class="mb-0">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="accion" value="cambiar-estado">
                                    <input type="hidden" name="id" value="<?= (int) $marca['id'] ?>">
                                    <input type="hidden" name="activo" value="<?= (int) $marca['activo'] === 1 ? 0 : 1 ?>">
                                    <button class="btn-mini <?= (int) $marca['activo'] === 1 ? 'danger' : '' ?>" type="submit">
                                        <i class="fa-solid <?= (int) $marca['activo'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                        <?= (int) $marca['activo'] === 1 ? 'Ocultar' : 'Publicar' ?>
                                    </button>
                                </form>
                                <form action="marca-guardar.php" method="POST" class="mb-0"
                                      onsubmit="return confirm('¿Eliminar la marca <?= e(addslashes($marca['nombre'])) ?>?');">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?= (int) $marca['id'] ?>">
                                    <button class="btn-mini danger" type="submit"><i class="fa-solid fa-trash"></i> Eliminar</button>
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
