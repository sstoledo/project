<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('registro.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('registro.php');
}

$nombres = trim((string) ($_POST['nombres'] ?? ''));
$apellidos = trim((string) ($_POST['apellidos'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$telefono = trim((string) ($_POST['telefono'] ?? ''));
$documento = trim((string) ($_POST['documento'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$password2 = (string) ($_POST['password2'] ?? '');

$errores = [];

if ($nombres === '' || $apellidos === '') {
    $errores[] = 'Completa tus nombres y apellidos.';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'El correo electronico no es valido.';
}

if ($documento !== '' && !preg_match('/^\d{8}$/', $documento)) {
    $errores[] = 'El DNI debe tener 8 digitos.';
}

if (mb_strlen($password) < 8) {
    $errores[] = 'La contrasena debe tener al menos 8 caracteres.';
}

if ($password !== $password2) {
    $errores[] = 'Las contrasenas no coinciden.';
}

if ($errores === []) {
    $existente = consultar('SELECT id FROM usuarios WHERE email = ?', [$email])->fetch_assoc();

    if ($existente !== null) {
        $errores[] = 'Ya existe una cuenta con ese correo.';
    }
}

if ($errores !== []) {
    foreach ($errores as $error) {
        flash('danger', $error);
    }
    redirigir('registro.php');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$documentoValor = $documento !== '' ? $documento : null;
$telefonoValor = $telefono !== '' ? $telefono : null;

$conexion = db();
$stmt = $conexion->prepare(
    "INSERT INTO usuarios (nombres, apellidos, email, password_hash, telefono, documento_tipo, documento_numero, rol)
     VALUES (?, ?, ?, ?, ?, 'DNI', ?, 'cliente')"
);
$stmt->bind_param('ssssss', $nombres, $apellidos, $email, $hash, $telefonoValor, $documentoValor);

try {
    $stmt->execute();
} catch (mysqli_sql_exception $error) {
    error_log('CocoCars registro: ' . $error->getMessage());
    flash('danger', 'No pudimos crear la cuenta. Revisa tus datos e intenta de nuevo.');
    redirigir('registro.php');
}

iniciar_sesion_usuario((int) $conexion->insert_id);
flash('success', 'Tu cuenta fue creada. Bienvenido a CocoCars.');

redirigir('../index.php');
