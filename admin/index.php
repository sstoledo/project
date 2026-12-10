<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

// DEBUG obtener rol
$usuario = usuario_actual();
$rol_debug = $usuario !== null ? $usuario['rol'] : 'null';

// Redireccion por rol al intentar acceder al area admin
if ($usuario === null) {
    // Sin sesion: ir al login
    redirigir('../auth/login.php');
}


// Si llego acá, es admin: cargar dashboard
// Ocultar debug antes de output
$ventasMes = consultar(
    "SELECT COALESCE(SUM(total), 0) AS monto, COUNT(*) AS pedidos
     FROM pedidos
     WHERE estado IN ('pagado','en_preparacion','enviado','entregado')
       AND YEAR(created_at) = YEAR(CURDATE())
       AND MONTH(created_at) = MONTH(CURDATE())"
)->fetch_assoc();

$pendientes = (int) consultar(
    "SELECT COUNT(*) AS total FROM pedidos WHERE estado = 'pendiente'"
)->fetch_assoc()['total'];

$productosActivos = (int) consultar(
    'SELECT COUNT(*) AS total FROM productos WHERE activo = 1'
)->fetch_assoc()['total'];

$stockBajo = (int) consultar(
    'SELECT COUNT(*) AS total FROM productos WHERE activo = 1 AND stock <= 5'
)->fetch_assoc()['total'];

$stockCritico = (int) consultar(
    'SELECT COUNT(*) AS total FROM productos WHERE activo = 1 AND stock = 0'
)->fetch_assoc()['total'];
