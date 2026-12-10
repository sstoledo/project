<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'catalogo']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('categorias.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('categorias.php');
}

$accion = (string) ($_POST['accion'] ?? 'guardar');
$id = (int) ($_POST['id'] ?? 0);

/* ------------------------------------------------------------------ */
/* Publicar u ocultar una categoria                                    */
/* ------------------------------------------------------------------ */

if ($accion === 'cambiar-estado') {
    $activo = (int) ($_POST['activo'] ?? 0) === 1 ? 1 : 0;

    if ($id <= 0) {
        flash('danger', 'Categoria invalida.');
        redirigir('categorias.php');
    }

    ejecutar('UPDATE categorias SET activo = ? WHERE id = ?', [$activo, $id]);
    flash('success', $activo === 1 ? 'Categoria visible en la tienda.' : 'Categoria oculta de la tienda.');
    redirigir('categorias.php');
}

/* ------------------------------------------------------------------ */
/* Eliminar una categoria                                              */
/* ------------------------------------------------------------------ */

if ($accion === 'eliminar') {
    $categoria = $id > 0
        ? consultar('SELECT id, nombre FROM categorias WHERE id = ?', [$id])->fetch_assoc()
        : null;

    if ($categoria === null) {
        flash('danger', 'La categoria ya no existe.');
        redirigir('categorias.php');
    }

    $hijas = (int) consultar('SELECT COUNT(*) AS total FROM categorias WHERE padre_id = ?', [$id])->fetch_assoc()['total'];
    $productos = (int) consultar('SELECT COUNT(*) AS total FROM productos WHERE categoria_id = ?', [$id])->fetch_assoc()['total'];

    if ($hijas > 0) {
        flash('danger', 'No se puede eliminar "' . $categoria['nombre'] . '": tiene ' . $hijas . ' subcategoria(s). Eliminalas o muevelas primero.');
        redirigir('categorias.php');
    }

    if ($productos > 0) {
        flash('danger', 'No se puede eliminar "' . $categoria['nombre'] . '": tiene ' . $productos . ' producto(s) asignado(s). Reclasificalos u oculta la categoria.');
        redirigir('categorias.php');
    }

    ejecutar('DELETE FROM categorias WHERE id = ?', [$id]);
    flash('success', 'Categoria "' . $categoria['nombre'] . '" eliminada.');
    redirigir('categorias.php');
}

/* ------------------------------------------------------------------ */
/* Crear o actualizar una categoria                                    */
/* ------------------------------------------------------------------ */

$nombre = trim((string) ($_POST['nombre'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
$icono = trim((string) ($_POST['icono'] ?? ''));
$orden = max(0, min(999, (int) ($_POST['orden'] ?? 0)));
$padreId = (int) ($_POST['padre_id'] ?? 0);
$activo = isset($_POST['activo']) ? 1 : 0;

$errores = [];

if ($nombre === '' || mb_strlen($nombre) > 80) {
    $errores[] = 'El nombre es obligatorio y debe tener hasta 80 caracteres.';
}

if ($icono === '') {
    $icono = 'fa-box';
}

if (!preg_match('/^fa-[a-z0-9-]+$/', $icono)) {
    $errores[] = 'El icono debe tener el formato de Font Awesome, por ejemplo fa-box.';
}

if ($padreId > 0) {
    $padre = consultar('SELECT id, padre_id FROM categorias WHERE id = ?', [$padreId])->fetch_assoc();

    if ($padre === null || $padre['padre_id'] !== null) {
        $errores[] = 'Selecciona una categoria padre valida (solo de primer nivel).';
    }

    if ($padreId === $id) {
        $errores[] = 'Una categoria no puede ser su propio padre.';
    }

    if ($id > 0) {
        $hijas = (int) consultar('SELECT COUNT(*) AS total FROM categorias WHERE padre_id = ?', [$id])->fetch_assoc()['total'];

        if ($hijas > 0) {
            $errores[] = 'Una categoria con subcategorias no puede convertirse en subcategoria.';
        }
    }
}

$duplicado = consultar(
    'SELECT id FROM categorias WHERE LOWER(nombre) = LOWER(?) AND IFNULL(padre_id, 0) = ? AND id <> ?',
    [$nombre, $padreId, $id]
)->fetch_assoc();

if ($duplicado !== null) {
    $errores[] = 'Ya existe una categoria con ese nombre en la misma ubicacion.';
}

if ($errores !== []) {
    $_SESSION['form_categoria'] = $_POST;
    foreach ($errores as $error) {
        flash('danger', $error);
    }
    redirigir('categoria-form.php' . ($id > 0 ? '?id=' . $id : ''));
}

$slug = slug_unico('categorias', $nombre, $id);
$padreValor = $padreId > 0 ? $padreId : null;
$descripcionValor = $descripcion !== '' ? $descripcion : null;

if ($id > 0) {
    ejecutar(
        'UPDATE categorias
         SET padre_id = ?, nombre = ?, slug = ?, descripcion = ?, icono = ?, orden = ?, activo = ?
         WHERE id = ?',
        [$padreValor, $nombre, $slug, $descripcionValor, $icono, $orden, $activo, $id]
    );
    flash('success', 'Categoria actualizada correctamente.');
} else {
    ejecutar(
        'INSERT INTO categorias (padre_id, nombre, slug, descripcion, icono, orden, activo)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$padreValor, $nombre, $slug, $descripcionValor, $icono, $orden, $activo]
    );
    flash('success', 'Categoria creada correctamente.');
}

redirigir('categorias.php');
