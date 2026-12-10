<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Postventa: moderacion de resenas
|--------------------------------------------------------------------------
| Solo las resenas aprobadas se publican en la ficha del producto.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'soporte']);

$estados = ['pendiente', 'aprobada', 'rechazada'];
$estado = (string) ($_GET['estado'] ?? 'pendiente');
$busqueda = trim((string) ($_GET['q'] ?? ''));

if ($estado !== 'todas' && !in_array($estado, $estados, true)) {
    $estado = 'pendiente';
}

$condiciones = [];
$parametros = [];

if ($estado !== 'todas') {
    $condiciones[] = 'r.estado = ?';
    $parametros[] = $estado;
}

if ($busqueda !== '') {
    $condiciones[] = '(p.nombre LIKE ? OR u.nombres LIKE ? OR u.apellidos LIKE ? OR r.comentario LIKE ?)';
    $like = '%' . $busqueda . '%';
    array_push($parametros, $like, $like, $like, $like);
}

$where = $condiciones === [] ? '1 = 1' : implode(' AND ', $condiciones);

$resenas = consultar(
    "SELECT r.*, p.nombre AS producto, p.slug AS producto_slug,
            u.nombres, u.apellidos, u.email
     FROM resenas r
     JOIN productos p ON p.id = r.producto_id
     JOIN usuarios u ON u.id = r.usuario_id
     WHERE $where
     ORDER BY FIELD(r.estado, 'pendiente', 'aprobada', 'rechazada'), r.created_at DESC
     LIMIT 200",
    $parametros
)->fetch_all(MYSQLI_ASSOC);

$conteo = [];
foreach (consultar('SELECT estado, COUNT(*) AS total FROM resenas GROUP BY estado')->fetch_all(MYSQLI_ASSOC) as $fila) {
    $conteo[$fila['estado']] = (int) $fila['total'];
}

$totalGeneral = array_sum($conteo);

$titulo = 'Resenas';
$adminActivo = 'resenas';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Moderacion de resenas</h1>
        <p class="text-muted mb-0">
            <?= (int) ($conteo['pendiente'] ?? 0) ?> pendiente<?= (int) ($conteo['pendiente'] ?? 0) === 1 ? '' : 's' ?>
            de <?= $totalGeneral ?> resena<?= $totalGeneral === 1 ? '' : 's' ?> en total
        </p>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php
    $tarjetas = [
        'pendiente' => ['label' => 'Pendientes', 'icono' => 'fa-hourglass-half'],
        'aprobada' => ['label' => 'Aprobadas', 'icono' => 'fa-circle-check'],
        'rechazada' => ['label' => 'Rechazadas', 'icono' => 'fa-circle-xmark'],
        'todas' => ['label' => 'Todas', 'icono' => 'fa-list'],
    ];
    ?>
    <?php foreach ($tarjetas as $clave => $tarjeta): ?>
        <div class="col-6 col-lg-3">
            <a class="role-card <?= $estado === $clave ? 'active' : '' ?>" href="resenas.php?estado=<?= e($clave) ?>">
                <span class="stat-icon"><i class="fa-solid <?= e($tarjeta['icono']) ?>"></i></span>
                <div class="label"><?= e($tarjeta['label']) ?></div>
                <div class="value"><?= $clave === 'todas' ? $totalGeneral : (int) ($conteo[$clave] ?? 0) ?></div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="admin-card">
    <div class="head">
        <form class="d-flex flex-wrap align-items-end gap-2" action="resenas.php" method="GET">
            <input type="hidden" name="estado" value="<?= e($estado) ?>">
            <div>
                <label class="form-label" for="q">Buscar</label>
                <input class="form-control form-control-sm" type="search" id="q" name="q"
                       value="<?= e($busqueda) ?>" placeholder="Producto, cliente o comentario">
            </div>
            <button class="btn-mini" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
            <a class="btn-mini" href="resenas.php?estado=<?= e($estado) ?>">Limpiar</a>
        </form>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Cliente</th>
                    <th>Calificacion</th>
                    <th>Comentario</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resenas === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No hay resenas con esos filtros.</td></tr>
                <?php endif; ?>

                <?php foreach ($resenas as $resena): ?>
                    <tr>
                        <td>
                            <a href="../producto.php?slug=<?= e($resena['producto_slug']) ?>" target="_blank" rel="noopener">
                                <?= e($resena['producto']) ?>
                            </a>
                        </td>
                        <td>
                            <strong><?= e($resena['nombres'] . ' ' . $resena['apellidos']) ?></strong>
                            <br><small class="text-muted"><?= e($resena['email']) ?></small>
                        </td>
                        <td>
                            <?php for ($estrella = 1; $estrella <= 5; $estrella++): ?>
                                <i class="fa-<?= $estrella <= (int) $resena['calificacion'] ? 'solid' : 'regular' ?> fa-star text-warning"></i>
                            <?php endfor; ?>
                            <br><small class="text-muted"><?= (int) $resena['calificacion'] ?>/5</small>
                        </td>
                        <td style="max-width: 320px;">
                            <?= e($resena['comentario'] ?? 'Sin comentario') ?>
                        </td>
                        <td>
                            <span class="estado <?= $resena['estado'] === 'aprobada' ? 'estado-pagado' : ($resena['estado'] === 'rechazada' ? 'estado-cancelado' : 'estado-pendiente') ?>">
                                <?= e($resena['estado']) ?>
                            </span>
                            <br><small class="text-muted"><?= e(date('d/m/Y', strtotime($resena['created_at']))) ?></small>
                        </td>
                        <td>
                            <div class="acciones">
                                <?php foreach ($estados as $destino): ?>
                                    <?php if ($destino === $resena['estado']) {
                                        continue;
                                    } ?>
                                    <form action="resena-estado.php" method="POST" class="mb-0">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $resena['id'] ?>">
                                        <input type="hidden" name="estado" value="<?= e($destino) ?>">
                                        <button class="btn-mini <?= $destino === 'rechazada' ? 'danger' : ($destino === 'aprobada' ? '' : '') ?>" type="submit">
                                            <i class="fa-solid <?= $destino === 'aprobada' ? 'fa-check' : ($destino === 'rechazada' ? 'fa-xmark' : 'fa-rotate-left') ?>"></i>
                                            <?= $destino === 'aprobada' ? 'Aprobar' : ($destino === 'rechazada' ? 'Rechazar' : 'A pendiente') ?>
                                        </button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
