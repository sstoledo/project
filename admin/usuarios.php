<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Equipo: usuarios y roles del panel
|--------------------------------------------------------------------------
| Solo el administrador puede ver esta seccion. Permite revisar que cada
| cuenta tenga el rol correcto y activar o desactivar accesos sin borrar
| el historial de pedidos del usuario.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin']);

$roles = roles_sistema();
$filtroRol = (string) ($_GET['rol'] ?? '');
$busqueda = trim((string) ($_GET['q'] ?? ''));

if ($filtroRol !== '' && !isset($roles[$filtroRol])) {
    $filtroRol = '';
}

$condiciones = [];
$parametros = [];

if ($filtroRol !== '') {
    $condiciones[] = 'u.rol = ?';
    $parametros[] = $filtroRol;
}

if ($busqueda !== '') {
    $condiciones[] = '(u.nombres LIKE ? OR u.apellidos LIKE ? OR u.email LIKE ?)';
    $like = '%' . $busqueda . '%';
    $parametros[] = $like;
    $parametros[] = $like;
    $parametros[] = $like;
}

$where = $condiciones === [] ? '1 = 1' : implode(' AND ', $condiciones);

$usuarios = consultar(
    "SELECT u.id, u.nombres, u.apellidos, u.email, u.documento_numero, u.rol, u.activo, u.created_at,
            COUNT(p.id) AS pedidos
     FROM usuarios u
     LEFT JOIN pedidos p ON p.usuario_id = u.id
     WHERE $where
     GROUP BY u.id, u.nombres, u.apellidos, u.email, u.documento_numero, u.rol, u.activo, u.created_at
     ORDER BY FIELD(u.rol, 'admin', 'almacen', 'ventas', 'soporte', 'catalogo', 'cliente'), u.nombres ASC
     LIMIT 200",
    $parametros
)->fetch_all(MYSQLI_ASSOC);

$conteoRoles = [];
foreach (consultar('SELECT rol, COUNT(*) AS total FROM usuarios GROUP BY rol')->fetch_all(MYSQLI_ASSOC) as $fila) {
    $conteoRoles[$fila['rol']] = (int) $fila['total'];
}

$usuarioSesion = usuario_actual();

$titulo = 'Equipo';
$adminActivo = 'usuarios';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Equipo y roles</h1>
        <p class="text-muted mb-0"><?= count($usuarios) ?> usuario<?= count($usuarios) === 1 ? '' : 's' ?> en la vista actual</p>
    </div>
    <a class="btn-coco" href="usuario-form.php">
        <i class="fa-solid fa-user-plus"></i> Nuevo integrante
    </a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($roles as $clave => $rol): ?>
        <div class="col-6 col-lg-2">
            <a class="role-card <?= $filtroRol === $clave ? 'active' : '' ?>" href="usuarios.php?rol=<?= e($clave) ?>">
                <span class="stat-icon"><i class="fa-solid <?= e($rol['icono']) ?>"></i></span>
                <div class="label"><?= e($rol['etiqueta']) ?></div>
                <div class="value"><?= $conteoRoles[$clave] ?? 0 ?></div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="admin-card">
    <div class="head">
        <form class="d-flex flex-wrap align-items-end gap-2" action="usuarios.php" method="GET">
            <div>
                <label class="form-label" for="q">Buscar</label>
                <input class="form-control form-control-sm" type="search" id="q" name="q"
                       value="<?= e($busqueda) ?>" placeholder="Nombre o correo">
            </div>
            <div>
                <label class="form-label" for="rol">Rol</label>
                <select class="form-select form-select-sm" id="rol" name="rol">
                    <option value="">Todos</option>
                    <?php foreach ($roles as $clave => $rol): ?>
                        <option value="<?= e($clave) ?>" <?= $filtroRol === $clave ? 'selected' : '' ?>>
                            <?= e($rol['etiqueta']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn-mini" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
            <a class="btn-mini" href="usuarios.php">Limpiar</a>
        </form>
    </div>

    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Documento</th>
                    <th>Pedidos</th>
                    <th>Rol y acceso</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($usuarios === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No hay usuarios con esos filtros.</td></tr>
                <?php endif; ?>

                <?php foreach ($usuarios as $usuario): ?>
                    <?php $esUnoMismo = (int) $usuario['id'] === (int) $usuarioSesion['id']; ?>
                    <tr>
                        <td>
                            <strong><?= e($usuario['nombres'] . ' ' . $usuario['apellidos']) ?></strong>
                            <?php if ($esUnoMismo): ?>
                                <span class="estado estado-pagado ms-1">Tu cuenta</span>
                            <?php endif; ?>
                            <br>
                            <small class="text-muted"><?= e($usuario['email']) ?></small>
                        </td>
                        <td><?= e($usuario['documento_numero'] ?? '-') ?></td>
                        <td><?= (int) $usuario['pedidos'] ?></td>
                        <td>
                            <?php if ($esUnoMismo): ?>
                                <span class="rol-chip rol-<?= e($usuario['rol']) ?>">
                                    <i class="fa-solid <?= e($roles[$usuario['rol']]['icono'] ?? 'fa-user') ?>"></i>
                                    <?= e($roles[$usuario['rol']]['etiqueta'] ?? ucfirst($usuario['rol'])) ?>
                                </span>
                                <?php if ((int) $usuario['activo'] === 1): ?>
                                    <span class="estado estado-pagado">Activo</span>
                                <?php else: ?>
                                    <span class="estado estado-cancelado">Inactivo</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <form class="d-flex flex-wrap align-items-center gap-2" action="usuario-rol.php" method="POST">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $usuario['id'] ?>">
                                    <select class="form-select form-select-sm" name="rol" style="max-width: 150px;"
                                            aria-label="Rol de <?= e($usuario['nombres']) ?>">
                                        <?php foreach ($roles as $clave => $rol): ?>
                                            <option value="<?= e($clave) ?>" <?= $usuario['rol'] === $clave ? 'selected' : '' ?>>
                                                <?= e($rol['etiqueta']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select class="form-select form-select-sm" name="activo" style="max-width: 120px;"
                                            aria-label="Acceso de <?= e($usuario['nombres']) ?>">
                                        <option value="1" <?= (int) $usuario['activo'] === 1 ? 'selected' : '' ?>>Activo</option>
                                        <option value="0" <?= (int) $usuario['activo'] === 0 ? 'selected' : '' ?>>Inactivo</option>
                                    </select>
                                    <button class="btn-mini" type="submit"><i class="fa-solid fa-floppy-disk"></i> Guardar</button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small class="text-muted d-block mb-1"><?= e(date('d/m/Y', strtotime($usuario['created_at']))) ?></small>
                            <a class="btn-mini" href="usuario-password.php?id=<?= (int) $usuario['id'] ?>">
                                <i class="fa-solid fa-key"></i> Restablecer clave
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card mt-4">
    <div class="head">Alcance de cada rol</div>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr><th>Rol</th><th>Acceso</th><th>Secciones del panel</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="rol-chip rol-admin">Administrador</span></td>
                    <td>Acceso total y gestion del equipo.</td>
                    <td>Dashboard, productos, categorias, marcas, servicios, pedidos, clientes, resenas, reportes y equipo.</td>
                </tr>
                <tr>
                    <td><span class="rol-chip rol-almacen">Almacen</span></td>
                    <td>Stock y preparacion de pedidos.</td>
                    <td>Dashboard, productos y pedidos.</td>
                </tr>
                <tr>
                    <td><span class="rol-chip rol-ventas">Ventas</span></td>
                    <td>Pedidos, clientes y reportes de venta.</td>
                    <td>Dashboard, pedidos, clientes y reportes.</td>
                </tr>
                <tr>
                    <td><span class="rol-chip rol-soporte">Soporte</span></td>
                    <td>Atencion de clientes y postventa.</td>
                    <td>Dashboard, clientes y resenas.</td>
                </tr>
                <tr>
                    <td><span class="rol-chip rol-catalogo">Catalogo</span></td>
                    <td>Alta y mantenimiento del catalogo.</td>
                    <td>Dashboard, productos, categorias y marcas.</td>
                </tr>
                <tr>
                    <td><span class="rol-chip rol-cliente">Cliente</span></td>
                    <td>Tienda publica, carrito y sus pedidos.</td>
                    <td>Sin acceso al panel.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
