<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'ventas', 'soporte']);

$busqueda = trim((string) ($_GET['q'] ?? ''));

$condiciones = ["u.rol = 'cliente'"];
$parametros = [];

if ($busqueda !== '') {
    $condiciones[] = '(u.nombres LIKE ? OR u.apellidos LIKE ? OR u.email LIKE ? OR u.documento_numero LIKE ?)';
    $like = '%' . $busqueda . '%';
    $parametros = [$like, $like, $like, $like];
}

$where = implode(' AND ', $condiciones);

$clientes = consultar(
    "SELECT u.id, u.nombres, u.apellidos, u.email, u.telefono, u.documento_numero, u.created_at,
            COUNT(p.id) AS pedidos,
            COALESCE(SUM(CASE WHEN p.estado <> 'cancelado' THEN p.total ELSE 0 END), 0) AS gastado
     FROM usuarios u
     LEFT JOIN pedidos p ON p.usuario_id = u.id
     WHERE $where
     GROUP BY u.id, u.nombres, u.apellidos, u.email, u.telefono, u.documento_numero, u.created_at
     ORDER BY u.created_at DESC
     LIMIT 100",
    $parametros
)->fetch_all(MYSQLI_ASSOC);

$totalClientes = (int) consultar("SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'cliente'")
    ->fetch_assoc()['total'];

$titulo = 'Clientes';
$adminActivo = 'clientes';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Clientes</h1>
        <p class="text-muted mb-0"><?= $totalClientes ?> cliente<?= $totalClientes === 1 ? '' : 's' ?> registrado<?= $totalClientes === 1 ? '' : 's' ?></p>
    </div>
</div>

<div class="admin-card">
    <div class="head">
        <form class="d-flex flex-wrap align-items-end gap-2" action="clientes.php" method="GET">
            <div>
                <label class="form-label" for="q">Buscar</label>
                <input class="form-control form-control-sm" type="search" id="q" name="q"
                       value="<?= e($busqueda) ?>" placeholder="Nombre, correo o DNI">
            </div>
            <button class="btn-mini" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
            <a class="btn-mini" href="clientes.php">Limpiar</a>
        </form>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Contacto</th>
                    <th>DNI</th>
                    <th>Pedidos</th>
                    <th>Total comprado</th>
                    <th>Registro</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($clientes === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No hay clientes con esos filtros.</td></tr>
                <?php endif; ?>

                <?php foreach ($clientes as $cliente): ?>
                    <tr>
                        <td><strong><?= e($cliente['nombres'] . ' ' . $cliente['apellidos']) ?></strong></td>
                        <td>
                            <?= e($cliente['email']) ?><br>
                            <small class="text-muted"><?= e($cliente['telefono'] ?? 'Sin telefono') ?></small>
                        </td>
                        <td><?= e($cliente['documento_numero'] ?? '-') ?></td>
                        <td><?= (int) $cliente['pedidos'] ?></td>
                        <td><?= e(money($cliente['gastado'])) ?></td>
                        <td><?= e(date('d/m/Y', strtotime($cliente['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
