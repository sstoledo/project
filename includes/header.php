<?php
/** Barra de navegacion y mensajes flash. */
$cantidadCarrito = carrito_cantidad_total();
$mensajesFlash = flash_obtener();
?>
<header class="site-header">
    <div class="topbar">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="fa-solid fa-truck-fast me-2"></i>Envio gratis desde <?= e(money(ENVIO_GRATIS_DESDE)) ?></span>
            <span class="d-none d-md-inline"><i class="fa-solid fa-phone me-2"></i><?= e(SITIO_TELEFONO) ?></span>
            <span><i class="fa-solid fa-clock me-2"></i><?= e(SITIO_HORARIO) ?></span>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-dark main-nav">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <span class="brand-mark"><i class="fa-solid fa-car-side"></i></span>
                <span class="brand-text">Coco<span>Cars</span></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
                    aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="tienda.php">Tienda</a></li>
                    <li class="nav-item"><a class="nav-link" href="tienda.php?orden=recientes">Novedades</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#servicios">Servicios</a></li>
                </ul>

                <form class="d-flex buscador" action="tienda.php" method="GET" role="search">
                    <input class="form-control" type="search" name="q" placeholder="Buscar repuesto o marca"
                           aria-label="Buscar producto"
                           value="<?= e($_GET['q'] ?? '') ?>">
                    <button class="btn" type="submit" aria-label="Buscar">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>

                <a class="btn-carrito" href="carrito.php" title="Ver carrito">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span>Carrito</span>
                    <span class="badge-carrito"><?= $cantidadCarrito ?></span>
                </a>
                <?php if (esta_logueado()): ?>
                    <?php if (es_personal()): ?>
                        <a class="nav-link nav-cuenta" href="admin/index.php">
                            <i class="fa-solid fa-gauge-high"></i> Panel admin
                        </a>
                    <?php endif; ?>
                    <a class="nav-link nav-cuenta" href="auth/logout.php">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i> Salir
                    </a>
                <?php else: ?>
                    <a class="nav-link nav-cuenta" href="auth/login.php">
                        <i class="fa-solid fa-right-to-bracket"></i> Iniciar sesion
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<?php if ($mensajesFlash !== []): ?>
    <div class="container mt-3">
        <?php foreach ($mensajesFlash as $mensaje): ?>
            <div class="alert alert-<?= e($mensaje['tipo']) ?> alert-dismissible fade show" role="alert">
                <?= e($mensaje['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
