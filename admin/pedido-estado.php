<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'almacen', 'ventas']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('pedidos.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('pedidos.php');
}

$id = (int) ($_POST['id'] ?? 0);
$estado = (string) ($_POST['estado'] ?? '');

$estadosValidos = ['pendiente', 'pagado', 'en_preparacion', 'enviado', 'entregado', 'cancelado'];

if ($id <= 0 || !in_array($estado, $estadosValidos, true)) {
    flash('danger', 'Datos invalidos para actualizar el pedido.');
    redirigir('pedidos.php');
}

$pedido = consultar('SELECT id, estado, total FROM pedidos WHERE id = ?', [$id])->fetch_assoc();

if ($pedido === null) {
    flash('danger', 'El pedido no existe.');
    redirigir('pedidos.php');
}

if ($pedido['estado'] === 'cancelado') {
    flash('warning', 'Un pedido cancelado ya no puede cambiar de estado.');
    redirigir('pedido-detalle.php?id=' . $id);
}

$conexion = db();

try {
    $conexion->begin_transaction();

    ejecutar('UPDATE pedidos SET estado = ? WHERE id = ?', [$estado, $id]);

    // Sincronizacion con el pago y el envio segun el estado del pedido.
    if ($estado === 'pagado') {
        ejecutar(
            "UPDATE pagos SET estado = 'aprobado', pagado_en = NOW()
             WHERE pedido_id = ? AND estado = 'pendiente'",
            [$id]
        );
    }

    if ($estado === 'enviado') {
        ejecutar("UPDATE envios SET estado = 'en_transito' WHERE pedido_id = ?", [$id]);
    }

    if ($estado === 'entregado') {
        ejecutar(
            "UPDATE envios SET estado = 'entregado', entregado_en = NOW() WHERE pedido_id = ?",
            [$id]
        );
    }

    // Al cancelar se devuelve el stock reservado por el pedido.
    if ($estado === 'cancelado') {
        $lineas = consultar('SELECT producto_id, cantidad FROM pedido_detalle WHERE pedido_id = ?', [$id])
            ->fetch_all(MYSQLI_ASSOC);

        foreach ($lineas as $linea) {
            if ($linea['producto_id'] === null) {
                continue;
            }

            ejecutar(
                'UPDATE productos SET stock = stock + ? WHERE id = ?',
                [(int) $linea['cantidad'], (int) $linea['producto_id']]
            );
        }

        ejecutar("UPDATE pagos SET estado = 'rechazado' WHERE pedido_id = ? AND estado = 'pendiente'", [$id]);
    }

    $conexion->commit();
    flash('success', 'Pedido actualizado a "' . str_replace('_', ' ', $estado) . '".');
} catch (Throwable $error) {
    $conexion->rollback();
    error_log('CocoCars pedido-estado: ' . $error->getMessage());
    flash('danger', 'No pudimos actualizar el pedido. Intenta nuevamente.');
}

redirigir('pedido-detalle.php?id=' . $id);
