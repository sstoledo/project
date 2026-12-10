<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$numero = trim((string) ($_GET['numero'] ?? ''));
$esNuevo = isset($_GET['nuevo']);

$pedido = $numero === '' ? null : consultar(
    'SELECT * FROM pedidos WHERE numero = ?',
    [$numero]
)->fetch_assoc();

if ($pedido === null) {
    http_response_code(404);
    $titulo = 'Pedido no encontrado';
    include __DIR__ . '/includes/head.php';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="container py-5">
        <div class="panel empty-state">
            <i class="fa-solid fa-receipt"></i>
            <h5>No encontramos ese pedido</h5>
            <p>Revisa el numero de pedido que te enviamos por correo.</p>
            <a class="btn-coco" href="tienda.php">Volver a la tienda</a>
        </div>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$lineas = consultar(
    'SELECT * FROM pedido_detalle WHERE pedido_id = ? ORDER BY id',
    [(int) $pedido['id']]
)->fetch_all(MYSQLI_ASSOC);

$pago = consultar(
    'SELECT * FROM pagos WHERE pedido_id = ? ORDER BY id DESC LIMIT 1',
    [(int) $pedido['id']]
)->fetch_assoc();

$envio = consultar(
    'SELECT * FROM envios WHERE pedido_id = ? LIMIT 1',
    [(int) $pedido['id']]
)->fetch_assoc();

$etiquetasPago = [
    'yape' => 'Yape',
    'plin' => 'Plin',
    'transferencia' => 'Transferencia bancaria',
    'efectivo' => 'Efectivo al recoger',
    'tarjeta' => 'Tarjeta',
];

$titulo = 'Pedido ' . $pedido['numero'];

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <?php if ($esNuevo): ?>
        <div class="success-hero mb-4">
            <div class="check"><i class="fa-solid fa-check"></i></div>
            <h1>Pedido registrado</h1>
            <p>Gracias por tu compra. Te contactaremos para coordinar el pago y la entrega.</p>
        </div>
    <?php endif; ?>

    <div class="section-head">
        <div>
            <span class="eyebrow">Pedido <?= e($pedido['numero']) ?></span>
            <h1 class="h3 mb-0">Resumen de tu compra</h1>
        </div>
        <span class="estado estado-<?= e($pedido['estado']) ?>"><?= e(str_replace('_', ' ', $pedido['estado'])) ?></span>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="panel mb-4">
                <div class="panel-head">Productos</div>
                <div class="panel-body">
                    <?php foreach ($lineas as $linea): ?>
                        <div class="cart-row">
                            <div class="flex-grow-1">
                                <div class="cart-name"><?= e($linea['nombre_producto']) ?></div>
                                <div class="cart-sub"><?= e($linea['sku']) ?> &middot; <?= (int) $linea['cantidad'] ?> x <?= e(money($linea['precio_unitario'])) ?></div>
                            </div>
                            <div class="fw-bold"><?= e(money($linea['subtotal'])) ?></div>
                        </div>
                    <?php endforeach; ?>

                    <div class="summary-line mt-3">
                        <span>Subtotal</span>
                        <span><?= e(money($pedido['subtotal'])) ?></span>
                    </div>
                    <div class="summary-line">
                        <span>Envio</span>
                        <span><?= (float) $pedido['costo_envio'] > 0 ? e(money($pedido['costo_envio'])) : 'Gratis' ?></span>
                    </div>
                    <div class="summary-line">
                        <span>IGV incluido (18%)</span>
                        <span><?= e(money($pedido['igv'])) ?></span>
                    </div>
                    <div class="summary-line total">
                        <span>Total</span>
                        <span><?= e(money($pedido['total'])) ?></span>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">Entrega</div>
                <div class="panel-body">
                    <p class="mb-1"><strong><?= e($pedido['cliente_nombre']) ?></strong></p>
                    <p class="mb-1"><?= e($pedido['direccion_envio']) ?>, <?= e($pedido['distrito']) ?></p>
                    <?php if ($pedido['referencia'] !== null): ?>
                        <p class="mb-1 text-muted">Ref: <?= e($pedido['referencia']) ?></p>
                    <?php endif; ?>
                    <p class="mb-0 text-muted">
                        <?= e($pedido['cliente_telefono']) ?> &middot; <?= e($pedido['cliente_email']) ?>
                    </p>

                    <?php if ($envio !== null): ?>
                        <hr>
                        <p class="mb-0 small text-muted">
                            <i class="fa-solid fa-truck me-2"></i>
                            Estado del envio: <strong><?= e(str_replace('_', ' ', $envio['estado'])) ?></strong>
                            <?php if ($envio['tracking'] !== null): ?>
                                &middot; Tracking <?= e($envio['tracking']) ?>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="panel mb-4">
                <div class="panel-head">Pago</div>
                <div class="panel-body">
                    <p class="mb-1">
                        Metodo: <strong><?= e($etiquetasPago[$pedido['metodo_pago']] ?? $pedido['metodo_pago']) ?></strong>
                    </p>
                    <?php if ($pago !== null): ?>
                        <p class="mb-0">
                            Estado: <span class="estado estado-<?= $pago['estado'] === 'aprobado' ? 'pagado' : 'pendiente' ?>">
                                <?= e($pago['estado']) ?>
                            </span>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">Fecha del pedido</div>
                <div class="panel-body">
                    <p class="mb-0"><?= e(date('d/m/Y H:i', strtotime($pedido['created_at']))) ?></p>
                </div>
            </div>

            <a class="btn-coco w-100 mt-3" href="tienda.php">
                <i class="fa-solid fa-store"></i> Seguir comprando
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
