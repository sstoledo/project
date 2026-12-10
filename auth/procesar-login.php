<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('login.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('login.php');
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    flash('warning', 'Ingresa tu correo y contrasena.');
    redirigir('login.php?email=' . urlencode($email));
}

$usuario = consultar(
    'SELECT id, nombres, apellidos, email, password_hash, rol, activo FROM usuarios WHERE email = ?',
    [$email]
)->fetch_assoc();

if ($usuario === null || (int) $usuario['activo'] !== 1 || !password_verify($password, $usuario['password_hash'])) {
    flash('danger', 'Correo o contrasena incorrectos.');
    redirigir('login.php?email=' . urlencode($email));
}

iniciar_sesion_usuario((int) $usuario['id']);
flash('success', 'Bienvenido de vuelta, ' . $usuario['nombres'] . '.');

redirigir($usuario['rol'] !== 'cliente' ? '../admin/index.php' : '../index.php');
