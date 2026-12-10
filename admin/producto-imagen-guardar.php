<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'almacen', 'catalogo']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('productos.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('productos.php');
}

$accion = (string) ($_POST['accion'] ?? '');
$productoId = (int) ($_POST['producto_id'] ?? 0);

$producto = $productoId > 0
    ? consultar('SELECT id FROM productos WHERE id = ?', [$productoId])->fetch_assoc()
    : null;

if ($producto === null) {
    flash('danger', 'El producto no existe.');
    redirigir('productos.php');
}

$volver = 'producto-imagenes.php?id=' . $productoId;

/* ------------------------------------------------------------------ */
/* Subir una imagen a la galeria                                       */
/* ------------------------------------------------------------------ */

if ($accion === 'subir') {
    if (!cloudinary_configurado()) {
        flash('warning', 'Cloudinary no esta configurado: no se puede subir la imagen.');
        redirigir($volver);
    }

    $archivo = $_FILES['archivo'] ?? null;

    if (!imagen_archivo_presente($archivo)) {
        flash('danger', 'Selecciona una imagen para subir.');
        redirigir($volver);
    }

    $problema = imagen_archivo_problema($archivo);

    if ($problema !== null) {
        flash('danger', $problema);
        redirigir($volver);
    }

    $subida = cloudinary_subir((string) $archivo['tmp_name']);

    if (!$subida['ok']) {
        flash('danger', 'No se pudo subir la imagen: ' . $subida['error']);
        redirigir($volver);
    }

    $orden = max(0, min(999, (int) ($_POST['orden'] ?? 0)));

    try {
        ejecutar(
            'INSERT INTO producto_imagenes (producto_id, ruta, public_id, orden) VALUES (?, NULL, ?, ?)',
            [$productoId, $subida['public_id'], $orden]
        );
    } catch (mysqli_sql_exception $error) {
        cloudinary_eliminar_o_encolar($subida['public_id'], 'Galeria no guardada');
        error_log('CocoCars galeria: ' . $error->getMessage());
        flash('danger', 'No se pudo guardar la imagen en la galeria.');
        redirigir($volver);
    }

    flash('success', 'Imagen agregada a la galeria.');
    redirigir($volver);
}

/* ------------------------------------------------------------------ */
/* Reordenar una imagen                                                */
/* ------------------------------------------------------------------ */

if ($accion === 'orden') {
    $imagenId = (int) ($_POST['imagen_id'] ?? 0);
    $orden = max(0, min(999, (int) ($_POST['orden'] ?? 0)));

    $imagen = consultar(
        'SELECT id FROM producto_imagenes WHERE id = ? AND producto_id = ?',
        [$imagenId, $productoId]
    )->fetch_assoc();

    if ($imagen === null) {
        flash('danger', 'La imagen no pertenece a este producto.');
        redirigir($volver);
    }

    ejecutar('UPDATE producto_imagenes SET orden = ? WHERE id = ?', [$orden, $imagenId]);
    flash('success', 'Orden de la galeria actualizado.');
    redirigir($volver);
}

/* ------------------------------------------------------------------ */
/* Eliminar una imagen de la galeria                                   */
/* ------------------------------------------------------------------ */

if ($accion === 'eliminar') {
    $imagenId = (int) ($_POST['imagen_id'] ?? 0);

    $imagen = consultar(
        'SELECT id, public_id FROM producto_imagenes WHERE id = ? AND producto_id = ?',
        [$imagenId, $productoId]
    )->fetch_assoc();

    if ($imagen === null) {
        flash('danger', 'La imagen ya no existe.');
        redirigir($volver);
    }

    ejecutar('DELETE FROM producto_imagenes WHERE id = ?', [$imagenId]);

    if (!empty($imagen['public_id'])) {
        cloudinary_eliminar_o_encolar((string) $imagen['public_id'], 'Galeria del producto #' . $productoId);
    }

    flash('success', 'Imagen eliminada de la galeria.');
    redirigir($volver);
}

redirigir($volver);
