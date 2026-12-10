<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$titulo = 'Inicio';

$categorias = consultar(
    "SELECT c.id, c.nombre, c.slug, c.icono, COUNT(p.id) AS total
     FROM categorias c
     LEFT JOIN categorias h ON h.padre_id = c.id
     LEFT JOIN productos p ON (p.categoria_id = c.id OR p.categoria_id = h.id) AND p.activo = 1
     WHERE c.padre_id IS NULL AND c.activo = 1
     GROUP BY c.id, c.nombre, c.slug, c.icono, c.orden
     ORDER BY c.orden"
)->fetch_all(MYSQLI_ASSOC);

$destacados = consultar(
    "SELECT p.*, c.nombre AS categoria, c.icono AS icono_categoria, m.nombre AS marca
     FROM productos p
     JOIN categorias c ON c.id = p.categoria_id
     LEFT JOIN marcas m ON m.id = p.marca_id
     WHERE p.activo = 1 AND p.destacado = 1
     ORDER BY p.id DESC
     LIMIT 8"
)->fetch_all(MYSQLI_ASSOC);

$servicios = consultar(
    'SELECT * FROM servicios WHERE activo = 1 ORDER BY id LIMIT 4'
)->fetch_all(MYSQLI_ASSOC);

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="eyebrow"><i class="fa-solid fa-bolt"></i> CocoCars Tienda</span>
                <h1>Repuestos que rinden<br>y un taller que responde.</h1>
                <p>
                    Compra aceites, frenos, filtros y baterias para tu auto con envio a todo el Peru.
                    Si prefieres que lo instalemos nosotros, agenda el servicio en nuestro taller de Huacho.
                </p>

                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a class="btn-coco" href="tienda.php">
                        <i class="fa-solid fa-store"></i> Ver catalogo
                    </a>
                    <a class="btn-ghost" href="#servicios">
                        <i class="fa-solid fa-wrench"></i> Servicios de taller
                    </a>
                </div>

                <div class="hero-badges">
                    <span class="hero-badge"><i class="fa-solid fa-truck-fast"></i> Envio gratis desde <?= e(money(ENVIO_GRATIS_DESDE)) ?></span>
                    <span class="hero-badge"><i class="fa-solid fa-shield-halved"></i> Garantia de fabricante</span>
                    <span class="hero-badge"><i class="fa-solid fa-mobile-screen"></i> Paga con Yape o Plin</span>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="hero-card">
                    <h5 class="mb-3"><i class="fa-solid fa-list-check me-2"></i>Por que comprar aqui</h5>
                    <ul>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>Stock real: el catalogo se actualiza con cada venta del taller.</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>Compatibilidad verificada por marca, modelo y anio.</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>Atencion de lunes a sabado, con recojo en tienda disponible.</span>
                        </li>
                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>Boleta o factura electronica en cada compra.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Categorias</span>
                <h2>Encuentra el repuesto por sistema</h2>
                <p>Desde el cambio de aceite hasta la suspension completa.</p>
            </div>
            <a class="btn-outline-coco" href="tienda.php">Ver todo <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <div class="row g-3">
            <?php foreach ($categorias as $categoria): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a class="cat-card" href="tienda.php?cat=<?= e($categoria['slug']) ?>">
                        <span class="cat-icon"><i class="fa-solid <?= e($categoria['icono']) ?>"></i></span>
                        <span>
                            <h6><?= e($categoria['nombre']) ?></h6>
                            <small><?= (int) $categoria['total'] ?> productos</small>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Los mas pedidos</span>
                <h2>Repuestos destacados</h2>
                <p>Lo que mas buscan los clientes del taller esta semana.</p>
            </div>
            <a class="btn-outline-coco" href="tienda.php?orden=recientes">Novedades <i class="fa-solid fa-arrow-right"></i></a>
        </div>

        <?php if ($destacados === []): ?>
            <div class="empty-state">
                <i class="fa-solid fa-box-open"></i>
                <p class="mb-0">Todavia no hay productos destacados.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($destacados as $producto): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <?php include __DIR__ . '/includes/producto-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="benefits">
    <div class="container">
        <div class="row g-4">
            <div class="col-6 col-lg-3">
                <div class="benefit">
                    <i class="fa-solid fa-truck-fast"></i>
                    <div>
                        <strong>Envio a todo el Peru</strong>
                        <span>Gratis desde <?= e(money(ENVIO_GRATIS_DESDE)) ?> de compra</span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="benefit">
                    <i class="fa-solid fa-mobile-screen-button"></i>
                    <div>
                        <strong>Yape, Plin y transferencia</strong>
                        <span>Coordina el pago al confirmar tu pedido</span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="benefit">
                    <i class="fa-solid fa-store"></i>
                    <div>
                        <strong>Recojo en tienda</strong>
                        <span><?= e(SITIO_DIRECCION) ?></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="benefit">
                    <i class="fa-solid fa-headset"></i>
                    <div>
                        <strong>Asesoria tecnica</strong>
                        <span>Te ayudamos a elegir la pieza correcta</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="servicios">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Taller CocoCars</span>
                <h2>Servicios con repuestos incluidos</h2>
                <p>Reserva tu cita y deja tu auto en manos del equipo de Huacho.</p>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($servicios as $servicio): ?>
                <div class="col-6 col-lg-3">
                    <div class="service-card">
                        <span class="cat-icon"><i class="fa-solid <?= e($servicio['icono']) ?>"></i></span>
                        <h6><?= e($servicio['nombre']) ?></h6>
                        <p><?= e($servicio['descripcion']) ?></p>
                        <div class="service-meta">
                            <span><i class="fa-regular fa-clock me-1"></i><?= (int) $servicio['duracion_min'] ?> min</span>
                            <span class="service-price"><?= e(money($servicio['precio'])) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="text-muted mt-4 mb-0">
            <i class="fa-solid fa-circle-info me-2"></i>
            La reserva de citas desde la web estara disponible en la siguiente entrega del proyecto.
        </p>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
