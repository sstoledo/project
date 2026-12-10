<?php
/**
 * Tarjeta de producto reutilizable.
 * Espera $producto con: slug, nombre, marca, precio, precio_oferta, stock, icono_categoria, imagen.
 */
$enOferta = tiene_oferta($producto);
$agotado = esta_agotado($producto);
$icono = $producto['icono_categoria'] ?? 'fa-box';
?>
<article class="product-card">
    <a class="product-thumb" href="producto.php?slug=<?= e($producto['slug']) ?>"
       aria-label="Ver <?= e($producto['nombre']) ?>">
        <?php if ($enOferta): ?>
            <span class="badge-oferta">-<?= descuento_porcentaje($producto) ?>%</span>
        <?php endif; ?>
        <?php if ($agotado): ?>
            <span class="badge-agotado">Agotado</span>
        <?php endif; ?>
        <?php $imagenProducto = imagen_producto($producto); ?>
        <?php if ($imagenProducto !== null): ?>
            <img src="<?= e($imagenProducto) ?>" alt="<?= e($producto['nombre']) ?>">
        <?php else: ?>
            <i class="fa-solid <?= e($icono) ?>"></i>
        <?php endif; ?>
    </a>

    <div class="product-body">
        <span class="product-brand"><?= e($producto['marca'] ?? 'CocoCars') ?></span>

        <h3 class="product-title">
            <a href="producto.php?slug=<?= e($producto['slug']) ?>"><?= e($producto['nombre']) ?></a>
        </h3>

        <div class="product-price">
            <span class="price-now"><?= e(money(precio_venta($producto))) ?></span>
            <?php if ($enOferta): ?>
                <span class="price-old"><?= e(money($producto['precio'])) ?></span>
            <?php endif; ?>
        </div>

        <div class="product-actions">
            <a class="btn-outline-coco" href="producto.php?slug=<?= e($producto['slug']) ?>">Ver</a>

            <?php if ($agotado): ?>
                <button class="btn-coco disabled" type="button" disabled>Agotado</button>
            <?php else: ?>
                <form action="acciones/carrito.php" method="POST" class="flex-grow-1">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="agregar">
                    <input type="hidden" name="producto_id" value="<?= (int) $producto['id'] ?>">
                    <input type="hidden" name="cantidad" value="1">
                    <button class="btn-coco w-100" type="submit">
                        <i class="fa-solid fa-cart-plus"></i> Agregar
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="stock-hint">
            <?php if ($agotado): ?>
                Sin stock por ahora
            <?php elseif ((int) $producto['stock'] <= 5): ?>
                Ultimas <?= (int) $producto['stock'] ?> unidades
            <?php else: ?>
                Disponible para envio inmediato
            <?php endif; ?>
        </div>
    </div>
</article>
