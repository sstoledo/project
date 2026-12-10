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

$volver = 'producto-compatibilidades.php?id=' . $productoId;

/* ------------------------------------------------------------------ */
/* Eliminar una compatibilidad                                         */
/* ------------------------------------------------------------------ */

if ($accion === 'eliminar') {
    $compatibilidadId = (int) ($_POST['compatibilidad_id'] ?? 0);

    $compat = consultar(
        'SELECT id FROM compatibilidades WHERE id = ? AND producto_id = ?',
        [$compatibilidadId, $productoId]
    )->fetch_assoc();

    if ($compat === null) {
        flash('danger', 'La compatibilidad ya no existe.');
        redirigir($volver);
    }

    ejecutar('DELETE FROM compatibilidades WHERE id = ?', [$compatibilidadId]);
    flash('success', 'Compatibilidad eliminada.');
    redirigir($volver);
}

/* ------------------------------------------------------------------ */
/* Agregar una compatibilidad                                          */
/* ------------------------------------------------------------------ */

$marca = trim((string) ($_POST['marca_vehiculo'] ?? ''));
$modelo = trim((string) ($_POST['modelo_vehiculo'] ?? ''));
$anioDesde = (int) ($_POST['anio_desde'] ?? 0);
$anioHasta = (int) ($_POST['anio_hasta'] ?? 0);

$errores = [];

if ($marca === '' || mb_strlen($marca) > 60) {
    $errores[] = 'La marca del vehiculo es obligatoria y debe tener hasta 60 caracteres.';
}

if ($modelo === '' || mb_strlen($modelo) > 60) {
    $errores[] = 'El modelo del vehiculo es obligatorio y debe tener hasta 60 caracteres.';
}

if ($anioDesde < 1900 || $anioDesde > 2100 || $anioHasta < 1900 || $anioHasta > 2100) {
    $errores[] = 'Los anios deben estar entre 1900 y 2100.';
} elseif ($anioDesde > $anioHasta) {
    $errores[] = 'El anio inicial no puede ser mayor que el anio final.';
}

$duplicado = consultar(
    'SELECT id FROM compatibilidades
     WHERE producto_id = ? AND marca_vehiculo = ? AND modelo_vehiculo = ?
       AND anio_desde = ? AND anio_hasta = ?',
    [$productoId, $marca, $modelo, $anioDesde, $anioHasta]
)->fetch_assoc();

if ($duplicado !== null) {
    $errores[] = 'Esa compatibilidad ya esta registrada para el producto.';
}

if ($errores !== []) {
    foreach ($errores as $error) {
        flash('danger', $error);
    }
    redirigir($volver);
}

ejecutar(
    'INSERT INTO compatibilidades (producto_id, marca_vehiculo, modelo_vehiculo, anio_desde, anio_hasta)
     VALUES (?, ?, ?, ?, ?)',
    [$productoId, $marca, $modelo, $anioDesde, $anioHasta]
);

flash('success', 'Compatibilidad agregada: ' . $marca . ' ' . $modelo . '.');
redirigir($volver);
