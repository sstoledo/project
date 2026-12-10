<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

if (esta_logueado()) {
    redirigir('../index.php');
}

$titulo = 'Crear cuenta';
$raiz = '../';

include __DIR__ . '/../includes/head.php';
?>
<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="brand-text" href="../index.php" style="font-size:1rem;">
            <i class="fa-solid fa-arrow-left me-2"></i>Volver a la tienda
        </a>
        <span class="d-none d-sm-inline"><?= e(SITIO_NOMBRE) ?> &middot; <?= e(SITIO_TELEFONO) ?></span>
    </div>
</div>

<div class="auth-wrap">
    <div class="container">
        <div class="auth-card">
            <h1 class="text-center">Crear cuenta</h1>
            <p class="lead text-center">Registrate para guardar tus datos de envio.</p>

            <?php include __DIR__ . '/../includes/flash.php'; ?>

            <form action="procesar-registro.php" method="POST" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="nombres">Nombres</label>
                        <input class="form-control" type="text" id="nombres" name="nombres" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="apellidos">Apellidos</label>
                        <input class="form-control" type="text" id="apellidos" name="apellidos" required>
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="email">Correo electronico</label>
                    <input class="form-control" type="email" id="email" name="email" required>
                </div>

                <div class="row g-3 mt-0">
                    <div class="col-6">
                        <label class="form-label" for="telefono">Telefono</label>
                        <input class="form-control" type="tel" id="telefono" name="telefono">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="documento">DNI</label>
                        <input class="form-control" type="text" id="documento" name="documento" maxlength="8">
                    </div>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="password">Contrasena</label>
                    <input class="form-control" type="password" id="password" name="password"
                           minlength="8" required>
                </div>

                <div class="mt-3">
                    <label class="form-label" for="password2">Repite la contrasena</label>
                    <input class="form-control" type="password" id="password2" name="password2"
                           minlength="8" required>
                </div>

                <button class="btn-coco w-100 mt-4" type="submit">
                    <i class="fa-solid fa-user-plus"></i> Crear mi cuenta
                </button>
            </form>

            <p class="auth-alt">
                Ya tienes cuenta? <a href="login.php">Inicia sesion</a>
            </p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
