<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'almacen', 'ventas']);

$estados = ['todos', 'pendiente', 'pagado', 'en_preparacion', 'enviado', 'entregado', 'cancelado'];
$estado = (string) ($_GET['estado'] ?? 'todos');
$busqueda = trim((string) ($_GET['q'] ?? ''));

if (!in_array($estado, $estados, true)) {
    $estado = 'todos';
}

$condiciones = [];
$parametros = [];

if ($estado !== 'todos') {
    $condiciones[] = 'estado = ?';
    $parametros[] = $estado;
}

if ($busqueda !== '') {
    $condiciones[] = '(numero LIKE ? OR cliente_nombre LIKE ? OR cliente_email LIKE ?)';
    $like = '%' . $busqueda . '%';
    $parametros[] = $like;
    $parametros[] = $like;
    $parametros[] = $like;
}

$where = $condiciones === [] ? '1 = 1' : implode(' AND ', $condiciones);

$pedidos = consultar(
    "SELECT * FROM pedidos WHERE $where ORDER BY created_at DESC, id DESC LIMIT 100",
    $parametros
)->fetch_all(MYSQLI_ASSOC);

$resumenEstados = [];
foreach (consultar('SELECT estado, COUNT(*) AS total FROM pedidos GROUP BY estado')->fetch_all(MYSQLI_ASSOC) as $fila) {
    $resumenEstados[$fila['estado']] = (int) $fila['total'];
}

$titulo = 'Pedidos';
$adminActivo = 'pedidos';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Pedidos</h1>
        <p class="text-muted mb-0"><?= count($pedidos) ?> pedido<?= count($pedidos) === 1 ? '' : 's' ?> en la lista</p>
    </div>
</div>

<div class="admin-card mb-4">
    <div class="head">
        <form class="d-flex flex-wrap align-items-end gap-2" action="pedidos.php" method="GET">
            <div>
                <label class="form-label" for="q">Buscar</label>
                <input class="form-control form-control-sm" type="search" id="q" name="q"
                       value="<?= e($busqueda) ?>" placeholder="Numero, cliente o correo">
            </div>
            <div>
                <label class="form-label" for="estado">Estado</label>
                <select class="form-select form-select-sm" id="estado" name="estado">
                    <?php foreach ($estados as $opcion): ?>
                        <option value="<?= e($opcion) ?>" <?= $estado === $opcion ? 'selected' : '' ?>>
                            <?= e(ucfirst(str_replace('_', ' ', $opcion))) ?>
                            <?php if ($opcion !== 'todos' && isset($resumenEstados[$opcion])): ?>
                                (<?= $resumenEstados[$opcion] ?>)
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn-mini" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
            <a class="btn-mini" href="pedidos.php">Limpiar</a>
        </form>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Pedido</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Pago</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pedidos === []): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No hay pedidos con esos filtros.</td></tr>
                <?php endif; ?>

                <?php foreach ($pedidos as $pedido): ?>
                    <tr>
                        <td><strong><?= e($pedido['numero']) ?></strong></td>
                        <td>
                            <?= e($pedido['cliente_nombre']) ?><br>
                            <small class="text-muted"><?= e($pedido['cliente_email']) ?></small>
                        </td>
                        <td><?= e(date('d/m/Y H:i', strtotime($pedido['created_at']))) ?></td>
                        <td><?= e(ucfirst($pedido['metodo_pago'])) ?></td>
                        <td><strong><?= e(money($pedido['total'])) ?></strong></td>
                        <td>
                            <span class="estado estado-<?= e($pedido['estado']) ?>">
                                <?= e(str_replace('_', ' ', $pedido['estado'])) ?>
                            </span>
                        </td>
                        <td>
                            <a class="btn-mini" href="pedido-detalle.php?id=<?= (int) $pedido['id'] ?>">
                                <i class="fa-solid fa-eye"></i> Ver
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
