<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Taller: catalogo de servicios
|--------------------------------------------------------------------------
| Servicios que se muestran en la tienda y que se pueden agendar. Un
| servicio con citas registradas no se elimina; solo se desactiva.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin']);

$servicios = consultar(
    'SELECT s.*, (SELECT COUNT(*) FROM citas_taller c WHERE c.servicio_id = s.id) AS citas
     FROM servicios s
     ORDER BY s.activo DESC, s.codigo'
)->fetch_all(MYSQLI_ASSOC);

$totalCitas = array_sum(array_column($servicios, 'citas'));

$titulo = 'Servicios';
$adminActivo = 'servicios';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Servicios de taller</h1>
        <p class="text-muted mb-0">
            <?= count($servicios) ?> servicio<?= count($servicios) === 1 ? '' : 's' ?>
            · <?= (int) $totalCitas ?> cita<?= (int) $totalCitas === 1 ? '' : 's' ?> registrada<?= (int) $totalCitas === 1 ? '' : 's' ?>
        </p>
    </div>
    <a class="btn-coco" href="servicio-form.php">
        <i class="fa-solid fa-plus"></i> Nuevo servicio
    </a>
</div>

<div class="admin-card">
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Codigo</th>
                    <th>Servicio</th>
                    <th>Precio</th>
                    <th>Duracion</th>
                    <th>Citas</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($servicios === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Todavia no hay servicios en el catalogo.</td></tr>
                <?php endif; ?>

                <?php foreach ($servicios as $servicio): ?>
                    <tr>
                        <td><code><?= e($servicio['codigo']) ?></code></td>
                        <td>
                            <i class="fa-solid <?= e($servicio['icono']) ?> text-muted me-1"></i>
                            <strong><?= e($servicio['nombre']) ?></strong>
                            <?php if (($servicio['descripcion'] ?? '') !== ''): ?>
                                <br><small class="text-muted"><?= e($servicio['descripcion']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= e(money($servicio['precio'])) ?></td>
                        <td><?= (int) $servicio['duracion_min'] ?> min</td>
                        <td><?= (int) $servicio['citas'] ?></td>
                        <td>
                            <span class="estado <?= (int) $servicio['activo'] === 1 ? 'estado-pagado' : 'estado-cancelado' ?>">
                                <?= (int) $servicio['activo'] === 1 ? 'activo' : 'inactivo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="acciones">
                                <a class="btn-mini" href="servicio-form.php?id=<?= (int) $servicio['id'] ?>">
                                    <i class="fa-solid fa-pen"></i> Editar
                                </a>
                                <form action="servicio-guardar.php" method="POST" class="mb-0">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="accion" value="cambiar-estado">
                                    <input type="hidden" name="id" value="<?= (int) $servicio['id'] ?>">
                                    <input type="hidden" name="activo" value="<?= (int) $servicio['activo'] === 1 ? 0 : 1 ?>">
                                    <button class="btn-mini <?= (int) $servicio['activo'] === 1 ? 'danger' : '' ?>" type="submit">
                                        <i class="fa-solid <?= (int) $servicio['activo'] === 1 ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                        <?= (int) $servicio['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                    </button>
                                </form>
                                <form action="servicio-guardar.php" method="POST" class="mb-0"
                                      onsubmit="return confirm('¿Eliminar el servicio <?= e(addslashes($servicio['nombre'])) ?>?');">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id" value="<?= (int) $servicio['id'] ?>">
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
