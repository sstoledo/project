<?php
/**
 * Cabecera del panel de administracion.
 * Espera $titulo y opcionalmente $adminActivo
 * ('dashboard'|'productos'|'pedidos'|'clientes'|'reportes'|'usuarios').
 * El menu se filtra segun el rol del usuario en sesion.
 */
$raiz = '../';
$adminActivo = $adminActivo ?? '';
$tituloPagina = (isset($titulo) ? $titulo . ' | ' : '') . 'Panel admin | ' . SITIO_NOMBRE;

$usuarioAdmin = usuario_actual();
$rolAdmin = (string) ($usuarioAdmin['rol'] ?? 'cliente');
$rolesCatalogo = roles_sistema();

$menuAdmin = [
    'dashboard' => ['archivo' => 'index.php', 'label' => 'Dashboard', 'icono' => 'fa-gauge-high', 'roles' => ['admin', 'almacen', 'ventas', 'soporte', 'catalogo']],
    'productos' => ['archivo' => 'productos.php', 'label' => 'Productos', 'icono' => 'fa-box', 'roles' => ['admin', 'almacen', 'catalogo']],
    'categorias' => ['archivo' => 'categorias.php', 'label' => 'Categorias', 'icono' => 'fa-diagram-project', 'roles' => ['admin', 'catalogo']],
    'marcas' => ['archivo' => 'marcas.php', 'label' => 'Marcas', 'icono' => 'fa-tags', 'roles' => ['admin', 'catalogo']],
    'servicios' => ['archivo' => 'servicios.php', 'label' => 'Servicios', 'icono' => 'fa-screwdriver-wrench', 'roles' => ['admin']],
    'pedidos' => ['archivo' => 'pedidos.php', 'label' => 'Pedidos', 'icono' => 'fa-receipt', 'roles' => ['admin', 'almacen', 'ventas']],
    'clientes' => ['archivo' => 'clientes.php', 'label' => 'Clientes', 'icono' => 'fa-users', 'roles' => ['admin', 'ventas', 'soporte']],
    'resenas' => ['archivo' => 'resenas.php', 'label' => 'Resenas', 'icono' => 'fa-star', 'roles' => ['admin', 'soporte']],
    'reportes' => ['archivo' => 'reportes.php', 'label' => 'Reportes', 'icono' => 'fa-chart-pie', 'roles' => ['admin', 'ventas']],
    'usuarios' => ['archivo' => 'usuarios.php', 'label' => 'Equipo', 'icono' => 'fa-user-gear', 'roles' => ['admin']],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloPagina) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="<?= e($raiz) ?>assets/css/estilos.css" rel="stylesheet">
</head>
<body class="admin-body">
<header class="admin-topbar">
    <a class="brand-text d-flex align-items-center gap-2" href="index.php">
        <span class="brand-mark" style="width:34px;height:34px;font-size:.9rem;"><i class="fa-solid fa-car-side"></i></span>
        Coco<span>Cars</span> <small class="text-uppercase" style="font-size:.62rem;letter-spacing:.14em;color:#8ea4ba;">Admin</small>
    </a>

    <div class="admin-user">
        <a href="../index.php" class="d-none d-md-inline"><i class="fa-solid fa-store me-1"></i>Ver tienda</a>
        <span class="rol-chip rol-<?= e($rolAdmin) ?>">
            <i class="fa-solid <?= e($rolesCatalogo[$rolAdmin]['icono'] ?? 'fa-user') ?>"></i>
            <?= e($rolesCatalogo[$rolAdmin]['etiqueta'] ?? ucfirst($rolAdmin)) ?>
        </span>
        <span><i class="fa-solid fa-user-shield me-1"></i><?= e(nombre_usuario()) ?></span>
        <a href="../auth/logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
    </div>
</header>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="sidebar-title">Gestion</div>
        <?php foreach ($menuAdmin as $clave => $item): ?>
            <?php if (!tiene_rol($item['roles'])) {
                continue;
            } ?>
            <a class="<?= $adminActivo === $clave ? 'active' : '' ?>" href="<?= e($item['archivo']) ?>">
                <i class="fa-solid <?= e($item['icono']) ?>"></i> <?= e($item['label']) ?>
            </a>
        <?php endforeach; ?>

        <div class="sidebar-title">Tienda</div>
        <a href="../index.php"><i class="fa-solid fa-store"></i> Ir a la tienda</a>
        <a href="../auth/logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Cerrar sesion</a>
    </aside>

    <main class="admin-main">
        <?php $mensajesAdmin = flash_obtener(); ?>
        <?php foreach ($mensajesAdmin as $mensaje): ?>
            <div class="alert alert-<?= e($mensaje['tipo']) ?> alert-dismissible fade show" role="alert">
                <?= e($mensaje['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endforeach; ?>
