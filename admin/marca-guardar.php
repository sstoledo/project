<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'catalogo']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('marcas.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('marcas.php');
}

$accion = (string) ($_POST['accion'] ?? 'guardar');
$id = (int) ($_POST['id'] ?? 0);

/* ------------------------------------------------------------------ */
/* Publicar u ocultar una marca                                        */
/* ------------------------------------------------------------------ */

if ($accion === 'cambiar-estado') {
    $activo = (int) ($_POST['activo'] ?? 0) === 1 ? 1 : 0;

    if ($id <= 0) {
        flash('danger', 'Marca invalida.');
        redirigir('marcas.php');
    }

    ejecutar('UPDATE marcas SET activo = ? WHERE id = ?', [$activo, $id]);
    flash('success', $activo === 1 ? 'Marca visible en la tienda.' : 'Marca oculta de la tienda.');
    redirigir('marcas.php');
}

/* ------------------------------------------------------------------ */
/* Eliminar una marca                                                  */
/* ------------------------------------------------------------------ */

if ($accion === 'eliminar') {
    $marca = $id > 0
        ? consultar('SELECT id, nombre FROM marcas WHERE id = ?', [$id])->fetch_assoc()
        : null;

    if ($marca === null) {
        flash('danger', 'La marca ya no existe.');
        redirigir('marcas.php');
    }

    $productos = (int) consultar('SELECT COUNT(*) AS total FROM productos WHERE marca_id = ?', [$id])->fetch_assoc()['total'];

    if ($productos > 0) {
        flash('danger', 'No se puede eliminar "' . $marca['nombre'] . '": tiene ' . $productos . ' producto(s) asociado(s). Oculta la marca o reasigna los productos.');
        redirigir('marcas.php');
    }

    ejecutar('DELETE FROM marcas WHERE id = ?', [$id]);
    flash('success', 'Marca "' . $marca['nombre'] . '" eliminada.');
    redirigir('marcas.php');
}

/* ------------------------------------------------------------------ */
/* Crear o actualizar una marca                                        */
/* ------------------------------------------------------------------ */

$nombre = trim((string) ($_POST['nombre'] ?? ''));
$activo = isset($_POST['activo']) ? 1 : 0;

$errores = [];

if ($nombre === '' || mb_strlen($nombre) > 60) {
    $errores[] = 'El nombre es obligatorio y debe tener hasta 60 caracteres.';
}

$duplicado = consultar(
    'SELECT id FROM marcas WHERE LOWER(nombre) = LOWER(?) AND id <> ?',
    [$nombre, $id]
)->fetch_assoc();

if ($duplicado !== null) {
    $errores[] = 'Ya existe una marca con ese nombre.';
}

if ($errores !== []) {
    $_SESSION['form_marca'] = $_POST;
    foreach ($errores as $error) {
        flash('danger', $error);
    }
    redirigir('marca-form.php' . ($id > 0 ? '?id=' . $id : ''));
}

$slug = slug_unico('marcas', $nombre, $id);

if ($id > 0) {
    ejecutar('UPDATE marcas SET nombre = ?, slug = ?, activo = ? WHERE id = ?', [$nombre, $slug, $activo, $id]);
    flash('success', 'Marca actualizada correctamente.');
} else {
    ejecutar('INSERT INTO marcas (nombre, slug, activo) VALUES (?, ?, ?)', [$nombre, $slug, $activo]);
    flash('success', 'Marca creada correctamente.');
}

redirigir('marcas.php');
