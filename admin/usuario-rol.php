<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Cambio de rol y estado de un usuario
|--------------------------------------------------------------------------
| Solo el administrador lo puede ejecutar. Protege tres casos:
|   1. Nunca se puede modificar la propia cuenta desde aqui.
|   2. El rol enviado debe existir en el catalogo del sistema.
|   3. No se puede dejar el sistema sin ningun administrador activo.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('usuarios.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('usuarios.php');
}

$id = (int) ($_POST['id'] ?? 0);
$rol = (string) ($_POST['rol'] ?? '');
$activo = (int) ($_POST['activo'] ?? 0) === 1 ? 1 : 0;
$roles = roles_sistema();

if ($id <= 0 || !isset($roles[$rol])) {
    flash('danger', 'Rol o usuario invalido.');
    redirigir('usuarios.php');
}

$usuarioSesion = usuario_actual();

if ((int) $usuarioSesion['id'] === $id) {
    flash('danger', 'No puedes cambiar tu propio rol ni desactivar tu cuenta.');
    redirigir('usuarios.php');
}

$objetivo = consultar('SELECT id, nombres, apellidos, rol FROM usuarios WHERE id = ?', [$id])->fetch_assoc();

if ($objetivo === null) {
    flash('danger', 'El usuario ya no existe.');
    redirigir('usuarios.php');
}

$dejaDeSerAdmin = $objetivo['rol'] === 'admin' && ($rol !== 'admin' || $activo === 0);

if ($dejaDeSerAdmin) {
    $otrosAdmins = (int) consultar(
        "SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'admin' AND activo = 1 AND id <> ?",
        [$id]
    )->fetch_assoc()['total'];

    if ($otrosAdmins === 0) {
        flash('danger', 'Debe quedar al menos un administrador activo en el sistema.');
        redirigir('usuarios.php');
    }
}

ejecutar('UPDATE usuarios SET rol = ?, activo = ? WHERE id = ?', [$rol, $activo, $id]);

$nombre = $objetivo['nombres'] . ' ' . $objetivo['apellidos'];
flash(
    'success',
    'Usuario ' . $nombre . ' actualizado: rol ' . $roles[$rol]['etiqueta'] . ' y acceso ' . ($activo === 1 ? 'activo.' : 'inactivo.')
);

redirigir('usuarios.php');
