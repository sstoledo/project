<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('usuario-form.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('usuario-form.php');
}

$nombres = trim((string) ($_POST['nombres'] ?? ''));
$apellidos = trim((string) ($_POST['apellidos'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$telefono = trim((string) ($_POST['telefono'] ?? ''));
$documentoTipo = (string) ($_POST['documento_tipo'] ?? 'DNI');
$documento = trim((string) ($_POST['documento_numero'] ?? ''));
$rol = (string) ($_POST['rol'] ?? '');
$password = (string) ($_POST['password'] ?? '');
$password2 = (string) ($_POST['password2'] ?? '');
$activo = isset($_POST['activo']) ? 1 : 0;

$roles = roles_sistema();
unset($roles['cliente']);

$errores = [];

if ($nombres === '' || mb_strlen($nombres) > 80) {
    $errores[] = 'Los nombres son obligatorios y deben tener hasta 80 caracteres.';
}

if ($apellidos === '' || mb_strlen($apellidos) > 80) {
    $errores[] = 'Los apellidos son obligatorios y deben tener hasta 80 caracteres.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
    $errores[] = 'El correo electronico no es valido.';
}

if (!isset($roles[$rol])) {
    $errores[] = 'Selecciona un rol de equipo valido.';
}

if (!in_array($documentoTipo, ['DNI', 'CE', 'RUC'], true)) {
    $documentoTipo = 'DNI';
}

if ($documento !== '') {
    $valido = match ($documentoTipo) {
        'DNI' => preg_match('/^\d{8}$/', $documento) === 1,
        'RUC' => preg_match('/^\d{11}$/', $documento) === 1,
        default => preg_match('/^[A-Za-z0-9]{6,11}$/', $documento) === 1,
    };

    if (!$valido) {
        $errores[] = 'El numero de documento no coincide con el tipo seleccionado.';
    }
}

if (mb_strlen($password) < 8) {
    $errores[] = 'La contrasena debe tener al menos 8 caracteres.';
}

if ($password !== $password2) {
    $errores[] = 'Las contrasenas no coinciden.';
}

if (filter_var($email, FILTER_VALIDATE_EMAIL)
    && consultar('SELECT id FROM usuarios WHERE email = ?', [$email])->fetch_assoc() !== null) {
    $errores[] = 'Ya existe un usuario con ese correo.';
}

if ($documento !== ''
    && consultar('SELECT id FROM usuarios WHERE documento_numero = ?', [$documento])->fetch_assoc() !== null) {
    $errores[] = 'Ya existe un usuario con ese numero de documento.';
}

if ($errores !== []) {
    $_SESSION['form_usuario'] = $_POST;
    foreach ($errores as $error) {
        flash('danger', $error);
    }
    redirigir('usuario-form.php');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$telefonoValor = $telefono !== '' ? $telefono : null;
$documentoValor = $documento !== '' ? $documento : null;

try {
    ejecutar(
        'INSERT INTO usuarios
            (nombres, apellidos, email, password_hash, telefono, documento_tipo, documento_numero, rol, activo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$nombres, $apellidos, $email, $hash, $telefonoValor, $documentoTipo, $documentoValor, $rol, $activo]
    );
} catch (mysqli_sql_exception $error) {
    error_log('CocoCars alta de equipo: ' . $error->getMessage());
    flash('danger', 'No se pudo crear la cuenta. Revisa el correo y el documento.');
    redirigir('usuario-form.php');
}

flash(
    'success',
    'Integrante ' . $nombres . ' ' . $apellidos . ' creado con el rol ' . $roles[$rol]['etiqueta'] . '.'
);

redirigir('usuarios.php');
