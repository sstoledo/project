<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('servicios.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('servicios.php');
}

$accion = (string) ($_POST['accion'] ?? 'guardar');
$id = (int) ($_POST['id'] ?? 0);

/* ------------------------------------------------------------------ */
/* Activar o desactivar un servicio                                    */
/* ------------------------------------------------------------------ */

if ($accion === 'cambiar-estado') {
    $activo = (int) ($_POST['activo'] ?? 0) === 1 ? 1 : 0;

    if ($id <= 0) {
        flash('danger', 'Servicio invalido.');
        redirigir('servicios.php');
    }

    ejecutar('UPDATE servicios SET activo = ? WHERE id = ?', [$activo, $id]);
    flash('success', $activo === 1 ? 'Servicio activado en la tienda.' : 'Servicio desactivado de la tienda.');
    redirigir('servicios.php');
}

/* ------------------------------------------------------------------ */
/* Eliminar un servicio                                                */
/* ------------------------------------------------------------------ */

if ($accion === 'eliminar') {
    $servicio = $id > 0
        ? consultar('SELECT id, nombre FROM servicios WHERE id = ?', [$id])->fetch_assoc()
        : null;

    if ($servicio === null) {
        flash('danger', 'El servicio ya no existe.');
        redirigir('servicios.php');
    }

    $citas = (int) consultar('SELECT COUNT(*) AS total FROM citas_taller WHERE servicio_id = ?', [$id])->fetch_assoc()['total'];

    if ($citas > 0) {
        flash('danger', 'No se puede eliminar "' . $servicio['nombre'] . '": tiene ' . $citas . ' cita(s) registrada(s). Desactivalo en su lugar.');
        redirigir('servicios.php');
    }

    ejecutar('DELETE FROM servicios WHERE id = ?', [$id]);
    flash('success', 'Servicio "' . $servicio['nombre'] . '" eliminado.');
    redirigir('servicios.php');
}

/* ------------------------------------------------------------------ */
/* Crear o actualizar un servicio                                      */
/* ------------------------------------------------------------------ */

$codigo = strtoupper(trim((string) ($_POST['codigo'] ?? '')));
$nombre = trim((string) ($_POST['nombre'] ?? ''));
$descripcion = trim((string) ($_POST['descripcion'] ?? ''));
$precio = (float) str_replace(',', '.', (string) ($_POST['precio'] ?? '0'));
$duracion = max(5, min(600, (int) ($_POST['duracion_min'] ?? 60)));
$icono = trim((string) ($_POST['icono'] ?? ''));
$activo = isset($_POST['activo']) ? 1 : 0;

$errores = [];

if ($nombre === '' || mb_strlen($nombre) > 120) {
    $errores[] = 'El nombre es obligatorio y debe tener hasta 120 caracteres.';
}

if ($precio <= 0) {
    $errores[] = 'El precio debe ser mayor a cero.';
}

if ($icono === '') {
    $icono = 'fa-wrench';
}

if (!preg_match('/^fa-[a-z0-9-]+$/', $icono)) {
    $errores[] = 'El icono debe tener el formato de Font Awesome, por ejemplo fa-wrench.';
}

if ($codigo !== '' && mb_strlen($codigo) > 20) {
    $errores[] = 'El codigo debe tener hasta 20 caracteres.';
}

// Codigo automatico cuando se deja vacio.
if ($codigo === '') {
    $numero = 1;
    do {
        $codigo = 'SRV-' . str_pad((string) $numero, 3, '0', STR_PAD_LEFT);
        $numero++;
    } while (consultar('SELECT id FROM servicios WHERE codigo = ? AND id <> ?', [$codigo, $id])->fetch_assoc() !== null);
}

$duplicado = consultar(
    'SELECT id FROM servicios WHERE codigo = ? AND id <> ?',
    [$codigo, $id]
)->fetch_assoc();

if ($duplicado !== null) {
    $errores[] = 'Ya existe un servicio con ese codigo.';
}

if ($errores !== []) {
    $_SESSION['form_servicio'] = $_POST;
    foreach ($errores as $error) {
        flash('danger', $error);
    }
    redirigir('servicio-form.php' . ($id > 0 ? '?id=' . $id : ''));
}

$descripcionValor = $descripcion !== '' ? $descripcion : null;

if ($id > 0) {
    ejecutar(
        'UPDATE servicios
         SET codigo = ?, nombre = ?, descripcion = ?, precio = ?, duracion_min = ?, icono = ?, activo = ?
         WHERE id = ?',
        [$codigo, $nombre, $descripcionValor, $precio, $duracion, $icono, $activo, $id]
    );
    flash('success', 'Servicio actualizado correctamente.');
} else {
    ejecutar(
        'INSERT INTO servicios (codigo, nombre, descripcion, precio, duracion_min, icono, activo)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$codigo, $nombre, $descripcionValor, $precio, $duracion, $icono, $activo]
    );
    flash('success', 'Servicio creado correctamente.');
}

redirigir('servicios.php');
