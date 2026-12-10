<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$items = carrito_detalle();
$resumen = carrito_resumen($items);

$titulo = 'Carrito';

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="section-head">
        <div>
            <span class="eyebrow">Tu compra</span>
            <h1 class="h3 mb-0">Carrito de compras</h1>
        </div>
        <a class="btn-outline-coco" href="tienda.php">
            <i class="fa-solid fa-arrow-left"></i> Seguir comprando
        </a>
    </div>

    <?php if ($items === []): ?>
        <div class="panel empty-state">
            <i class="fa-solid fa-cart-shopping"></i>
            <h5>Tu carrito esta vacio</h5>
            <p>Agrega repuestos desde el catalogo para continuar con tu compra.</p>
            <a class="btn-coco" href="tienda.php">Ir a la tienda</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="panel">
                    <div class="panel-head d-flex justify-content-between align-items-center">
                        <span><?= (int) $resumen['unidades'] ?> unidad<?= $resumen['unidades'] === 1 ? '' : 'es' ?></span>
                        <form action="acciones/carrito.php" method="POST" class="mb-0">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="accion" value="vaciar">
                            <button class="btn-mini danger" type="submit">
                                <i class="fa-solid fa-trash-can"></i> Vaciar carrito
                            </button>
                        </form>
                    </div>

                    <div class="panel-body">
                        <?php foreach ($items as $item): ?>
                            <div class="cart-row">
                                <span class="cart-thumb">
                                    <?php $imagenItem = imagen_producto($item); ?>
                                    <?php if ($imagenItem !== null): ?>
                                        <img src="<?= e($imagenItem) ?>" alt="<?= e($item['nombre']) ?>"
                                             style="width:100%;height:100%;object-fit:cover;border-radius:10px;">
                                    <?php else: ?>
                                        <i class="fa-solid <?= e($item['icono_categoria']) ?>"></i>
                                    <?php endif; ?>
                                </span>

                                <div class="flex-grow-1">
                                    <a class="cart-name" href="producto.php?slug=<?= e($item['slug']) ?>">
                                        <?= e($item['nombre']) ?>
                                    </a>
                                    <div class="cart-sub">
                                        <?= e($item['sku']) ?>
                                        <?php if ($item['marca'] !== null): ?> &middot; <?= e($item['marca']) ?><?php endif; ?>
                                    </div>
                                    <div class="cart-sub mt-1"><?= e(money(precio_venta($item))) ?> c/u</div>
                                </div>

                                <form action="acciones/carrito.php" method="POST" class="d-flex align-items-center gap-2">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="accion" value="actualizar">
                                    <input type="hidden" name="producto_id" value="<?= (int) $item['id'] ?>">
                                    <input class="qty-input" type="number" name="cantidad"
                                           value="<?= (int) $item['cantidad'] ?>" min="1"
                                           max="<?= max(1, (int) $item['stock']) ?>"
                                           aria-label="Cantidad de <?= e($item['nombre']) ?>">
                                    <button class="btn-mini" type="submit" title="Actualizar cantidad">
                                        <i class="fa-solid fa-rotate"></i>
                                    </button>
                                </form>

                                <div class="text-end" style="min-width: 96px;">
                                    <div class="fw-bold"><?= e(money($item['subtotal'])) ?></div>
                                </div>

                                <form action="acciones/carrito.php" method="POST" class="mb-0">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="accion" value="quitar">
                                    <input type="hidden" name="producto_id" value="<?= (int) $item['id'] ?>">
                                    <button class="btn-mini danger" type="submit" title="Quitar del carrito">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="panel">
                    <div class="panel-head">Resumen del pedido</div>
                    <div class="panel-body">
                        <div class="summary-line">
                            <span>Subtotal</span>
                            <span><?= e(money($resumen['subtotal'])) ?></span>
                        </div>
                        <div class="summary-line">
                            <span>Envio</span>
                            <span><?= $resumen['envio'] > 0 ? e(money($resumen['envio'])) : 'Gratis' ?></span>
                        </div>
                        <div class="summary-line">
                            <span>IGV incluido (18%)</span>
                            <span><?= e(money($resumen['igv'])) ?></span>
                        </div>

                        <div class="summary-line total">
                            <span>Total</span>
                            <span><?= e(money($resumen['total'])) ?></span>
                        </div>

                        <?php if ($resumen['envio'] > 0): ?>
                            <p class="small text-muted mt-3 mb-0">
                                Te faltan <?= e(money(ENVIO_GRATIS_DESDE - $resumen['subtotal'])) ?> para tener envio gratis.
                            </p>
                        <?php endif; ?>

                        <a class="btn-coco w-100 mt-3" href="checkout.php">
                            <i class="fa-solid fa-lock"></i> Continuar con el pedido
                        </a>

                        <p class="small text-muted text-center mt-3 mb-0">
                            Pago con Yape, Plin, transferencia o efectivo al recoger.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
