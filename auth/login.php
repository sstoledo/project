<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

if (esta_logueado()) {
    redirigir(es_personal() ? '../admin/index.php' : '../index.php');
}

$titulo = 'Iniciar sesion';
$raiz = '../';
$email = (string) ($_GET['email'] ?? '');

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
            <div class="text-center mb-3">
                <span class="brand-mark mx-auto"><i class="fa-solid fa-car-side"></i></span>
            </div>
            <h1 class="text-center">Iniciar sesion</h1>
            <p class="lead text-center">Accede a tu cuenta para seguir tus pedidos.</p>

            <?php include __DIR__ . '/../includes/flash.php'; ?>

            <form action="procesar-login.php" method="POST" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label class="form-label" for="email">Correo electronico</label>
                    <input class="form-control" type="email" id="email" name="email"
                           value="<?= e($email) ?>" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Contrasena</label>
                    <input class="form-control" type="password" id="password" name="password" required>
                </div>

                <button class="btn-coco w-100" type="submit">
                    <i class="fa-solid fa-right-to-bracket"></i> Entrar
                </button>
            </form>

            <p class="auth-alt">
                No tienes cuenta? <a href="registro.php">Registrate aqui</a>
            </p>

            <div class="alert alert-light border mt-4 mb-0 small">
                <strong>Cuenta de prueba (admin):</strong><br>
                admin@cococars.pe / cococars123
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
