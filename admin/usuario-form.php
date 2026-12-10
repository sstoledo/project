<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Equipo: alta de personal
|--------------------------------------------------------------------------
| Solo el administrador crea cuentas de equipo. El rol nunca puede ser
| 'cliente' desde aqui; los clientes se registran desde la tienda.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin']);

$roles = roles_sistema();
unset($roles['cliente']);

$repost = $_SESSION['form_usuario'] ?? null;
unset($_SESSION['form_usuario']);

$valores = $repost ?? [
    'nombres' => '',
    'apellidos' => '',
    'email' => '',
    'telefono' => '',
    'documento_tipo' => 'DNI',
    'documento_numero' => '',
    'rol' => 'ventas',
    'activo' => 1,
];

$titulo = 'Nuevo integrante';
$adminActivo = 'usuarios';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Nuevo integrante del equipo</h1>
        <p class="text-muted mb-0">Crea una cuenta con el rol que necesite para operar el panel.</p>
    </div>
    <a class="btn-outline-coco" href="usuarios.php">
        <i class="fa-solid fa-arrow-left"></i> Volver
    </a>
</div>

<form action="usuario-guardar.php" method="POST" class="row g-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <div class="col-lg-8">
        <div class="admin-card mb-4">
            <div class="head">Datos personales</div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="nombres">Nombres *</label>
                        <input class="form-control" type="text" id="nombres" name="nombres" maxlength="80"
                               value="<?= e($valores['nombres']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="apellidos">Apellidos *</label>
                        <input class="form-control" type="text" id="apellidos" name="apellidos" maxlength="80"
                               value="<?= e($valores['apellidos']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="email">Correo *</label>
                        <input class="form-control" type="email" id="email" name="email" maxlength="120"
                               value="<?= e($valores['email']) ?>" required>
                        <div class="form-text">Se usa para iniciar sesion en el panel.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="telefono">Telefono</label>
                        <input class="form-control" type="text" id="telefono" name="telefono" maxlength="15"
                               value="<?= e($valores['telefono'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="documento_tipo">Tipo de documento</label>
                        <select class="form-select" id="documento_tipo" name="documento_tipo">
                            <?php foreach (['DNI', 'CE', 'RUC'] as $tipo): ?>
                                <option value="<?= e($tipo) ?>"
                                    <?= $valores['documento_tipo'] === $tipo ? 'selected' : '' ?>>
                                    <?= e($tipo) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label" for="documento_numero">Numero de documento</label>
                        <input class="form-control" type="text" id="documento_numero" name="documento_numero"
                               maxlength="11" value="<?= e($valores['documento_numero'] ?? '') ?>">
                        <div class="form-text">Opcional, pero no puede repetirse entre usuarios.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="head">Acceso y contrasena</div>
            <div class="p-4">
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
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card mb-4">
            <div class="head">Rol en el panel</div>
            <div class="p-4">
                <label class="form-label" for="rol">Rol *</label>
                <select class="form-select mb-2" id="rol" name="rol" required>
                    <?php foreach ($roles as $clave => $rol): ?>
                        <option value="<?= e($clave) ?>" data-ambito="<?= e($rol['ambito']) ?>"
                            <?= $valores['rol'] === $clave ? 'selected' : '' ?>>
                            <?= e($rol['etiqueta']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="form-text mb-3" id="rol-ambito">
                    <?= e($roles[$valores['rol']]['ambito'] ?? '') ?>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"
                        <?= (int) $valores['activo'] === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="activo">Cuenta activa</label>
                </div>
            </div>
        </div>

        <button class="btn-coco w-100" type="submit">
            <i class="fa-solid fa-user-plus"></i> Crear integrante
        </button>
    </div>
</form>

<script>
document.getElementById('rol')?.addEventListener('change', function () {
    var ambito = this.options[this.selectedIndex].dataset.ambito || '';
    document.getElementById('rol-ambito').textContent = ambito;
});
</script>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
