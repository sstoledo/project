<?php
/**
 * Mensajes flash pendientes en formato Bootstrap.
 * Lo usan las pantallas que no incluyen la barra de navegacion de la tienda
 * (login, registro), para no perder el aviso de error.
 *
 * Espera que las funciones comunes ya esten cargadas.
 */
$mensajesPendientes = flash_obtener();

foreach ($mensajesPendientes as $mensajePendiente): ?>
    <div class="alert alert-<?= e($mensajePendiente['tipo']) ?> alert-dismissible fade show" role="alert">
        <?= e($mensajePendiente['mensaje']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endforeach; ?>
