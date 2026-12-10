<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'almacen', 'ventas']);

$id = (int) ($_GET['id'] ?? 0);

$pedido = $id > 0 ? consultar('SELECT * FROM pedidos WHERE id = ?', [$id])->fetch_assoc() : null;

if ($pedido === null) {
    flash('danger', 'El pedido no existe.');
    redirigir('pedidos.php');
}

$lineas = consultar(
    'SELECT * FROM pedido_detalle WHERE pedido_id = ? ORDER BY id',
    [$id]
)->fetch_all(MYSQLI_ASSOC);

$pago = consultar('SELECT * FROM pagos WHERE pedido_id = ? ORDER BY id DESC LIMIT 1', [$id])->fetch_assoc();
$envio = consultar('SELECT * FROM envios WHERE pedido_id = ? LIMIT 1', [$id])->fetch_assoc();

$estadosPosibles = [
    'pendiente' => 'Pendiente',
    'pagado' => 'Pagado',
    'en_preparacion' => 'En preparacion',
    'enviado' => 'Enviado',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado',
];

$etiquetasPago = [
    'yape' => 'Yape',
    'plin' => 'Plin',
    'transferencia' => 'Transferencia bancaria',
    'efectivo' => 'Efectivo al recoger',
    'tarjeta' => 'Tarjeta',
];

$titulo = 'Pedido ' . $pedido['numero'];
$adminActivo = 'pedidos';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Pedido <?= e($pedido['numero']) ?></h1>
        <p class="text-muted mb-0">
            <?= e(date('d/m/Y H:i', strtotime($pedido['created_at']))) ?>
            &middot;
            <span class="estado estado-<?= e($pedido['estado']) ?>"><?= e(str_replace('_', ' ', $pedido['estado'])) ?></span>
        </p>
    </div>
    <a class="btn-outline-coco" href="pedidos.php">
        <i class="fa-solid fa-arrow-left"></i> Volver
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-card mb-4">
            <div class="head">Productos</div>
            <div class="table-scroll">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>SKU</th>
                            <th>Precio</th>
                            <th>Cant.</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lineas as $linea): ?>
                            <tr>
                                <td><?= e($linea['nombre_producto']) ?></td>
                                <td><code><?= e($linea['sku']) ?></code></td>
                                <td><?= e(money($linea['precio_unitario'])) ?></td>
                                <td><?= (int) $linea['cantidad'] ?></td>
                                <td><?= e(money($linea['subtotal'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="p-4">
                <div class="summary-line"><span>Subtotal</span><span><?= e(money($pedido['subtotal'])) ?></span></div>
                <div class="summary-line"><span>Envio</span><span><?= e(money($pedido['costo_envio'])) ?></span></div>
                <div class="summary-line"><span>IGV incluido (18%)</span><span><?= e(money($pedido['igv'])) ?></span></div>
                <div class="summary-line total"><span>Total</span><span><?= e(money($pedido['total'])) ?></span></div>
            </div>
        </div>

        <div class="admin-card">
            <div class="head">Datos de entrega</div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="label text-muted small">Cliente</div>
                        <div><?= e($pedido['cliente_nombre']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="label text-muted small">Documento</div>
                        <div><?= e($pedido['cliente_documento'] ?? 'No registrado') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="label text-muted small">Telefono</div>
                        <div><?= e($pedido['cliente_telefono']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="label text-muted small">Correo</div>
                        <div><?= e($pedido['cliente_email']) ?></div>
                    </div>
                    <div class="col-12">
                        <div class="label text-muted small">Direccion</div>
                        <div>
                            <?= e($pedido['direccion_envio']) ?>, <?= e($pedido['distrito']) ?>
                            <?php if ($pedido['referencia'] !== null): ?>
                                <span class="text-muted">(<?= e($pedido['referencia']) ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($pedido['notas'] !== null): ?>
                        <div class="col-12">
                            <div class="label text-muted small">Notas del cliente</div>
                            <div><?= e($pedido['notas']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card mb-4">
            <div class="head">Cambiar estado</div>
            <div class="p-4">
                <?php if ($pedido['estado'] === 'cancelado'): ?>
                    <p class="text-muted mb-0">
                        Este pedido esta cancelado y el stock ya fue devuelto al inventario.
                    </p>
                <?php else: ?>
                    <form action="pedido-estado.php" method="POST">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $pedido['id'] ?>">

                        <label class="form-label" for="estado">Nuevo estado</label>
                        <select class="form-select mb-3" id="estado" name="estado">
                            <?php foreach ($estadosPosibles as $clave => $etiqueta): ?>
                                <option value="<?= e($clave) ?>" <?= $pedido['estado'] === $clave ? 'selected' : '' ?>>
                                    <?= e($etiqueta) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button class="btn-coco w-100" type="submit">
                            <i class="fa-solid fa-check"></i> Actualizar estado
                        </button>
                    </form>

                    <p class="small text-muted mt-3 mb-0">
                        Al marcar como pagado se aprueba el pago. Al cancelar se devuelve el stock.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card mb-4">
            <div class="head">Pago</div>
            <div class="p-4">
                <p class="mb-1">Metodo: <strong><?= e($etiquetasPago[$pedido['metodo_pago']] ?? $pedido['metodo_pago']) ?></strong></p>
                <?php if ($pago !== null): ?>
                    <p class="mb-1">Monto: <strong><?= e(money($pago['monto'])) ?></strong></p>
                    <p class="mb-0">
                        Estado:
                        <span class="estado estado-<?= $pago['estado'] === 'aprobado' ? 'pagado' : ($pago['estado'] === 'rechazado' ? 'cancelado' : 'pendiente') ?>">
                            <?= e($pago['estado']) ?>
                        </span>
                    </p>
                <?php else: ?>
                    <p class="mb-0 text-muted">Sin registro de pago.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card">
            <div class="head">Envio</div>
            <div class="p-4">
                <?php if ($envio !== null): ?>
                    <p class="mb-1">
                        Estado:
                        <span class="estado estado-<?= $envio['estado'] === 'entregado' ? 'entregado' : ($envio['estado'] === 'en_transito' ? 'enviado' : 'pendiente') ?>">
                            <?= e(str_replace('_', ' ', $envio['estado'])) ?>
                        </span>
                    </p>
                    <p class="mb-0 text-muted small">
                        <?= $envio['transportista'] !== null ? e($envio['transportista']) : 'Transportista por definir' ?>
                        <?php if ($envio['tracking'] !== null): ?>
                            &middot; <?= e($envio['tracking']) ?>
                        <?php endif; ?>
                    </p>
                <?php else: ?>
                    <p class="mb-0 text-muted">Sin registro de envio.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
