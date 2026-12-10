<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'soporte']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('resenas.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('resenas.php');
}

$id = (int) ($_POST['id'] ?? 0);
$estado = (string) ($_POST['estado'] ?? '');

if ($id <= 0 || !in_array($estado, ['pendiente', 'aprobada', 'rechazada'], true)) {
    flash('danger', 'Resena o estado invalido.');
    redirigir('resenas.php');
}

$resena = consultar('SELECT id FROM resenas WHERE id = ?', [$id])->fetch_assoc();

if ($resena === null) {
    flash('danger', 'La resena ya no existe.');
    redirigir('resenas.php');
}

ejecutar('UPDATE resenas SET estado = ? WHERE id = ?', [$estado, $id]);

$mensajes = [
    'aprobada' => 'Resena aprobada: ya se publica en la ficha del producto.',
    'rechazada' => 'Resena rechazada: dejo de mostrarse en la tienda.',
    'pendiente' => 'Resena devuelta a pendientes.',
];

flash('success', $mensajes[$estado]);
redirigir('resenas.php?estado=' . $estado);
