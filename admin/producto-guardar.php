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

$accion = (string) ($_POST['accion'] ?? 'guardar');
$id = (int) ($_POST['id'] ?? 0);

/* ------------------------------------------------------------------ */
/* Publicar u ocultar un producto                                      */
/* ------------------------------------------------------------------ */

if ($accion === 'cambiar-estado') {
    $activo = (int) ($_POST['activo'] ?? 0) === 1 ? 1 : 0;

    if ($id <= 0) {
        flash('danger', 'Producto invalido.');
        redirigir('productos.php');
    }

    ejecutar('UPDATE productos SET activo = ? WHERE id = ?', [$activo, $id]);
    flash('success', $activo === 1 ? 'Producto publicado en la tienda.' : 'Producto oculto de la tienda.');
    redirigir('productos.php');
}

/* ------------------------------------------------------------------ */
/* Crear o actualizar un producto                                      */
/* ------------------------------------------------------------------ */

$sku = strtoupper(trim((string) ($_POST['sku'] ?? '')));
$nombre = trim((string) ($_POST['nombre'] ?? ''));
$descripcionCorta = trim((string) ($_POST['descripcion_corta'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
$precio = (float) str_replace(',', '.', (string) ($_POST['precio'] ?? '0'));
$precioOfertaTexto = trim((string) ($_POST['precio_oferta'] ?? ''));
$precioOferta = $precioOfertaTexto === '' ? null : (float) str_replace(',', '.', $precioOfertaTexto);
$stock = max(0, (int) ($_POST['stock'] ?? 0));
$categoriaId = (int) ($_POST['categoria_id'] ?? 0);
$marcaId = (int) ($_POST['marca_id'] ?? 0);
$imagen = trim((string) ($_POST['imagen'] ?? ''));
$quitarImagen = (string) ($_POST['quitar_imagen'] ?? '') === '1';
$archivoImagen = $_FILES['imagen_archivo'] ?? null;
$destacado = isset($_POST['destacado']) ? 1 : 0;
$activo = isset($_POST['activo']) ? 1 : 0;

$productoActual = $id > 0
    ? consultar('SELECT imagen, imagen_public_id FROM productos WHERE id = ?', [$id])->fetch_assoc()
    : null;
$publicIdActual = trim((string) ($productoActual['imagen_public_id'] ?? ''));

$errores = [];

if ($sku === '' || mb_strlen($sku) > 40) {
    $errores[] = 'El SKU es obligatorio y debe tener hasta 40 caracteres.';
}

if ($nombre === '') {
    $errores[] = 'El nombre del producto es obligatorio.';
}

if ($precio <= 0) {
    $errores[] = 'El precio debe ser mayor a cero.';
}

if ($precioOferta !== null && $precioOferta >= $precio) {
    $errores[] = 'El precio de oferta debe ser menor al precio normal.';
}

$categoriaExiste = $categoriaId > 0
    ? consultar('SELECT id FROM categorias WHERE id = ?', [$categoriaId])->fetch_assoc()
    : null;

if ($categoriaExiste === null) {
    $errores[] = 'Selecciona una categoria valida.';
}

$skuDuplicado = consultar(
    'SELECT id FROM productos WHERE sku = ? AND id <> ?',
    [$sku, $id]
)->fetch_assoc();

if ($skuDuplicado !== null) {
    $errores[] = 'Ya existe un producto con ese SKU.';
}

$problemaImagen = imagen_archivo_presente($archivoImagen)
    ? imagen_archivo_problema($archivoImagen)
    : null;

if ($problemaImagen !== null) {
    $errores[] = $problemaImagen;
}

if (imagen_archivo_presente($archivoImagen) && $problemaImagen === null && !cloudinary_configurado()) {
    $errores[] = 'Cloudinary no esta configurado: no se pueden subir imagenes todavia.';
}

if ($errores !== []) {
    $_SESSION['form_producto'] = $_POST;
    foreach ($errores as $error) {
        flash('danger', $error);
    }
    redirigir('producto-form.php' . ($id > 0 ? '?id=' . $id : ''));
}

// Slug unico a partir del nombre.
$slug = slug_unico('productos', $nombre, $id);

// Imagen principal: se sube primero a Cloudinary y se guarda solo el public_id.
$nuevoPublicId = null;

if (imagen_archivo_presente($archivoImagen)) {
    $subida = cloudinary_subir((string) $archivoImagen['tmp_name']);

    if (!$subida['ok']) {
        $_SESSION['form_producto'] = $_POST;
        flash('danger', 'No se pudo subir la imagen: ' . $subida['error']);
        redirigir('producto-form.php' . ($id > 0 ? '?id=' . $id : ''));
    }

    $nuevoPublicId = $subida['public_id'];
}

$marcaValor = $marcaId > 0 ? $marcaId : null;
$imagenValor = $imagen !== '' ? $imagen : null;
$publicIdValor = $publicIdActual !== '' ? $publicIdActual : null;

if ($nuevoPublicId !== null) {
    $imagenValor = null;
    $publicIdValor = $nuevoPublicId;
} elseif ($quitarImagen) {
    $imagenValor = null;
    $publicIdValor = null;
}

$descripcionCortaValor = $descripcionCorta !== '' ? $descripcionCorta : null;
$descripcionValor = $descripcion !== '' ? $descripcion : null;

try {
    if ($id > 0) {
        ejecutar(
            'UPDATE productos
             SET sku = ?, nombre = ?, slug = ?, descripcion_corta = ?, descripcion = ?,
                 precio = ?, precio_oferta = ?, stock = ?, categoria_id = ?, marca_id = ?,
                 imagen = ?, imagen_public_id = ?, destacado = ?, activo = ?
             WHERE id = ?',
            [
                $sku, $nombre, $slug, $descripcionCortaValor, $descripcionValor,
                $precio, $precioOferta, $stock, $categoriaId, $marcaValor,
                $imagenValor, $publicIdValor, $destacado, $activo, $id,
            ]
        );
        flash('success', 'Producto actualizado correctamente.');
    } else {
        ejecutar(
            'INSERT INTO productos
                (sku, nombre, slug, descripcion_corta, descripcion, precio, precio_oferta,
                 stock, categoria_id, marca_id, imagen, imagen_public_id, destacado, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $sku, $nombre, $slug, $descripcionCortaValor, $descripcionValor,
                $precio, $precioOferta, $stock, $categoriaId, $marcaValor,
                $imagenValor, $publicIdValor, $destacado, $activo,
            ]
        );
        flash('success', 'Producto creado correctamente.');
    }
} catch (mysqli_sql_exception $error) {
    // Compensacion: si la imagen ya se subio y la base fallo, no dejarla huerfana.
    if ($nuevoPublicId !== null) {
        cloudinary_eliminar_o_encolar($nuevoPublicId, 'Producto no guardado');
    }

    error_log('CocoCars producto: ' . $error->getMessage());
    $_SESSION['form_producto'] = $_POST;
    flash('danger', 'No se pudo guardar el producto. Intenta nuevamente.');
    redirigir('producto-form.php' . ($id > 0 ? '?id=' . $id : ''));
}

// La base ya quedo consistente: recien ahora se borra la imagen anterior.
if ($publicIdActual !== '' && $publicIdActual !== (string) $publicIdValor) {
    cloudinary_eliminar_o_encolar($publicIdActual, 'Producto #' . ($id > 0 ? $id : 'nuevo'));
}

redirigir('productos.php');
