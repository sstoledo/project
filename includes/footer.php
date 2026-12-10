<?php
/** Pie de pagina de la tienda. Espera $raiz cuando se usa en subcarpetas. */
$raiz = $raiz ?? '';
?>
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="footer-brand">
                    <span class="brand-mark"><i class="fa-solid fa-car-side"></i></span>
                    <span class="brand-text">Coco<span>Cars</span></span>
                </div>
                <p class="mt-3 mb-0">
                    Repuestos originales, accesorios y servicio de taller para tu auto.
                    Atendemos en Huacho y enviamos a todo el Peru.
                </p>
            </div>

            <div class="col-6 col-lg-2">
                <h6>Tienda</h6>
                <ul class="footer-links">
                    <li><a href="<?= e($raiz) ?>tienda.php">Todos los repuestos</a></li>
                    <li><a href="<?= e($raiz) ?>tienda.php?orden=recientes">Novedades</a></li>
                    <li><a href="<?= e($raiz) ?>tienda.php?orden=precio_asc">Ofertas</a></li>
                    <li><a href="<?= e($raiz) ?>carrito.php">Mi carrito</a></li>
                </ul>
            </div>



            <div class="col-lg-4">
                <h6>Contacto</h6>
                <ul class="footer-links">
                    <li><i class="fa-solid fa-location-dot me-2"></i><?= e(SITIO_DIRECCION) ?></li>
                    <li><i class="fa-solid fa-phone me-2"></i><?= e(SITIO_TELEFONO) ?></li>
                    <li><i class="fa-solid fa-envelope me-2"></i><?= e(SITIO_EMAIL) ?></li>
                    <li><i class="fa-solid fa-clock me-2"></i><?= e(SITIO_HORARIO) ?></li>
                </ul>
            </div>
        </div>

        <hr class="footer-line">

        <div class="d-flex flex-wrap justify-content-between gap-2 footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= e(SITIO_NOMBRE) ?>. Todos los derechos reservados.</span>
            <span>Precios en soles e IGV incluido.</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
