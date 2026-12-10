<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Equipo: restablecer contrasena
|--------------------------------------------------------------------------
| El administrador define una nueva clave cuando un integrante la olvida.
| No se muestra ni se guarda en claro: solo el hash bcrypt.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin']);

$roles = roles_sistema();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_validar()) {
        flash('danger', 'La sesion expiro. Intenta nuevamente.');
        redirigir('usuarios.php');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $password = (string) ($_POST['password'] ?? '');
    $password2 = (string) ($_POST['password2'] ?? '');

    $usuario = $id > 0
        ? consultar('SELECT id, nombres, apellidos FROM usuarios WHERE id = ?', [$id])->fetch_assoc()
        : null;

    if ($usuario === null) {
        flash('danger', 'El usuario no existe.');
        redirigir('usuarios.php');
    }

    $errores = [];

    if (mb_strlen($password) < 8) {
        $errores[] = 'La contrasena debe tener al menos 8 caracteres.';
    }

    if ($password !== $password2) {
        $errores[] = 'Las contrasenas no coinciden.';
    }

    if ($errores !== []) {
        foreach ($errores as $error) {
            flash('danger', $error);
        }
        redirigir('usuario-password.php?id=' . $id);
    }

    ejecutar(
        'UPDATE usuarios SET password_hash = ? WHERE id = ?',
        [password_hash($password, PASSWORD_DEFAULT), $id]
    );

    flash('success', 'Contrasena actualizada para ' . $usuario['nombres'] . ' ' . $usuario['apellidos'] . '.');
    redirigir('usuarios.php');
}

$id = (int) ($_GET['id'] ?? 0);
$usuario = $id > 0
    ? consultar('SELECT id, nombres, apellidos, email, rol, activo FROM usuarios WHERE id = ?', [$id])->fetch_assoc()
    : null;

if ($usuario === null) {
    flash('danger', 'Selecciona un usuario valido para restablecer su contrasena.');
    redirigir('usuarios.php');
}

$titulo = 'Restablecer contrasena';
$adminActivo = 'usuarios';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Restablecer contrasena</h1>
        <p class="text-muted mb-0">
            <?= e($usuario['nombres'] . ' ' . $usuario['apellidos']) ?>
            · <?= e($usuario['email']) ?>
        </p>
    </div>
    <a class="btn-outline-coco" href="usuarios.php">
        <i class="fa-solid fa-arrow-left"></i> Volver
    </a>
</div>

<form action="usuario-password.php" method="POST" class="row g-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int) $usuario['id'] ?>">

    <div class="col-lg-7">
        <div class="admin-card">
            <div class="head">Nueva contrasena</div>
            <div class="p-4">
                <div class="mb-3">
                    <span class="rol-chip rol-<?= e($usuario['rol']) ?>">
                        <i class="fa-solid <?= e($roles[$usuario['rol']]['icono'] ?? 'fa-user') ?>"></i>
                        <?= e($roles[$usuario['rol']]['etiqueta'] ?? ucfirst($usuario['rol'])) ?>
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="password">Contrasena *</label>
                        <input class="form-control" type="password" id="password" name="password" minlength="8" required>
                        <div class="form-text">Minimo 8 caracteres.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="password2">Repetir contrasena *</label>
                        <input class="form-control" type="password" id="password2" name="password2" minlength="8" required>
                    </div>
                </div>

                <div class="alert alert-info small mt-4 mb-0">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Comunica la nueva clave al integrante por un canal privado. No se puede volver a ver desde el panel.
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <button class="btn-coco w-100" type="submit">
            <i class="fa-solid fa-key"></i> Guardar nueva contrasena
        </button>
    </div>
</form>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
