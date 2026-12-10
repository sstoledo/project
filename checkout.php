<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/funciones.php';

$items = carrito_detalle();

if ($items === []) {
    flash('warning', 'Tu carrito esta vacio. Agrega productos antes de continuar.');
    redirigir('carrito.php');
}

$resumen = carrito_resumen($items);
$usuario = usuario_actual();
$errores = [];

$metodosPago = [
    'yape' => ['label' => 'Yape', 'icono' => 'fa-mobile-screen'],
    'plin' => ['label' => 'Plin', 'icono' => 'fa-mobile-screen-button'],
    'transferencia' => ['label' => 'Transferencia', 'icono' => 'fa-building-columns'],
    'efectivo' => ['label' => 'Efectivo al recoger', 'icono' => 'fa-money-bill-wave'],
];

$direccionPredeterminada = null;
if ($usuario !== null) {
    $direccionPredeterminada = consultar(
        'SELECT * FROM direcciones WHERE usuario_id = ? ORDER BY predeterminada DESC, id DESC LIMIT 1',
        [(int) $usuario['id']]
    )->fetch_assoc();
}

$datos = [
    'nombre' => trim((string) ($_POST['nombre'] ?? ($usuario !== null ? $usuario['nombres'] . ' ' . $usuario['apellidos'] : ''))),
    'email' => trim((string) ($_POST['email'] ?? ($usuario['email'] ?? ''))),
    'telefono' => trim((string) ($_POST['telefono'] ?? ($usuario['telefono'] ?? ''))),
    'documento' => trim((string) ($_POST['documento'] ?? ($usuario['documento_numero'] ?? ''))),
    'direccion' => trim((string) ($_POST['direccion'] ?? ($direccionPredeterminada['direccion'] ?? ''))),
    'distrito' => trim((string) ($_POST['distrito'] ?? ($direccionPredeterminada['distrito'] ?? ''))),
    'referencia' => trim((string) ($_POST['referencia'] ?? ($direccionPredeterminada['referencia'] ?? ''))),
    'metodo_pago' => (string) ($_POST['metodo_pago'] ?? 'yape'),
    'notas' => trim((string) ($_POST['notas'] ?? '')),
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!csrf_validar()) {
        $errores['general'] = 'La sesion expiro. Recarga la pagina e intenta de nuevo.';
    }

    if (mb_strlen($datos['nombre']) < 5) {
        $errores['nombre'] = 'Ingresa tus nombres y apellidos completos.';
    }

    if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'Ingresa un correo electronico valido.';
    }

    if (mb_strlen($datos['telefono']) < 6) {
        $errores['telefono'] = 'Ingresa un telefono de contacto.';
    }

    if ($datos['documento'] !== '' && !preg_match('/^\d{8,11}$/', $datos['documento'])) {
        $errores['documento'] = 'El documento debe tener entre 8 y 11 digitos.';
    }

    if (mb_strlen($datos['direccion']) < 5) {
        $errores['direccion'] = 'Ingresa la direccion de entrega.';
    }

    if ($datos['distrito'] === '') {
        $errores['distrito'] = 'Indica el distrito de entrega.';
    }

    if (!array_key_exists($datos['metodo_pago'], $metodosPago)) {
        $errores['metodo_pago'] = 'Selecciona un metodo de pago valido.';
    }

    if ($errores === []) {
        $conexion = db();

        try {
            $conexion->begin_transaction();

            // Se bloquean las filas para evitar vender stock que ya no existe.
            $bloqueo = $conexion->prepare('SELECT id, nombre, sku, stock FROM productos WHERE id = ? FOR UPDATE');
            $lineas = [];

            foreach ($items as $item) {
                $id = (int) $item['id'];
                $bloqueo->bind_param('i', $id);
                $bloqueo->execute();
                $actual = $bloqueo->get_result()->fetch_assoc();

                if ($actual === null || (int) $actual['stock'] < (int) $item['cantidad']) {
                    throw new RuntimeException('No hay stock suficiente de "' . $item['nombre'] . '".');
                }

                $lineas[] = [
                    'id' => $id,
                    'nombre' => $actual['nombre'],
                    'sku' => $actual['sku'],
                    'cantidad' => (int) $item['cantidad'],
                    'precio' => precio_venta($item),
                ];
            }

            $subtotal = 0.0;
            foreach ($lineas as $linea) {
                $subtotal += $linea['precio'] * $linea['cantidad'];
            }
            $subtotal = round($subtotal, 2);
            $igv = round($subtotal - ($subtotal / (1 + IGV_TASA)), 2);
            $envio = ($subtotal < ENVIO_GRATIS_DESDE) ? COSTO_ENVIO : 0.0;
            $total = round($subtotal + $envio, 2);

            $usuarioId = $usuario !== null ? (int) $usuario['id'] : null;
            $numeroTemporal = 'TMP-' . bin2hex(random_bytes(8));

            $documento = $datos['documento'] !== '' ? $datos['documento'] : null;
            $referencia = $datos['referencia'] !== '' ? $datos['referencia'] : null;
            $notas = $datos['notas'] !== '' ? $datos['notas'] : null;

            ejecutar(
                "INSERT INTO pedidos (numero, usuario_id, cliente_nombre, cliente_email, cliente_telefono,
                                      cliente_documento, direccion_envio, distrito, referencia,
                                      subtotal, igv, costo_envio, total, estado, metodo_pago, notas)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', ?, ?)",
                [
                    $numeroTemporal, $usuarioId, $datos['nombre'], $datos['email'], $datos['telefono'],
                    $documento, $datos['direccion'], $datos['distrito'], $referencia,
                    $subtotal, $igv, $envio, $total, $datos['metodo_pago'], $notas,
                ]
            );

            $pedidoId = (int) $conexion->insert_id;
            $numero = 'PED-' . str_pad((string) $pedidoId, 6, '0', STR_PAD_LEFT);

            ejecutar('UPDATE pedidos SET numero = ? WHERE id = ?', [$numero, $pedidoId]);

            foreach ($lineas as $linea) {
                $lineaSubtotal = round($linea['precio'] * $linea['cantidad'], 2);

                ejecutar(
                    'INSERT INTO pedido_detalle (pedido_id, producto_id, nombre_producto, sku, precio_unitario, cantidad, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$pedidoId, $linea['id'], $linea['nombre'], $linea['sku'], $linea['precio'], $linea['cantidad'], $lineaSubtotal]
                );

                ejecutar('UPDATE productos SET stock = stock - ? WHERE id = ?', [$linea['cantidad'], $linea['id']]);
            }

            ejecutar(
                "INSERT INTO pagos (pedido_id, metodo, monto, estado) VALUES (?, ?, ?, 'pendiente')",
                [$pedidoId, $datos['metodo_pago'], $total]
            );

            ejecutar("INSERT INTO envios (pedido_id, estado) VALUES (?, 'por_enviar')", [$pedidoId]);

            $conexion->commit();

            carrito_vaciar();
            redirigir('pedido.php?numero=' . urlencode($numero) . '&nuevo=1');
        } catch (Throwable $error) {
            $conexion->rollback();
            error_log('CocoCars checkout: ' . $error->getMessage());
            $errores['general'] = $error instanceof RuntimeException
                ? $error->getMessage()
                : 'No pudimos registrar tu pedido. Intenta nuevamente.';
        }
    }
}

$titulo = 'Finalizar compra';

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="section-head">
        <div>
            <span class="eyebrow">Paso final</span>
            <h1 class="h3 mb-0">Datos de entrega</h1>
        </div>
        <a class="btn-outline-coco" href="carrito.php">
            <i class="fa-solid fa-arrow-left"></i> Volver al carrito
        </a>
    </div>

    <?php if (isset($errores['general'])): ?>
        <div class="alert alert-danger"><?= e($errores['general']) ?></div>
    <?php endif; ?>

    <form action="checkout.php" method="POST" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="panel mb-4">
                    <div class="panel-head">Datos del cliente</div>
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="nombre">Nombres y apellidos *</label>
                                <input class="form-control <?= isset($errores['nombre']) ? 'is-invalid' : '' ?>"
                                       type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>" required>
                                <?php if (isset($errores['nombre'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['nombre']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="email">Correo electronico *</label>
                                <input class="form-control <?= isset($errores['email']) ? 'is-invalid' : '' ?>"
                                       type="email" id="email" name="email" value="<?= e($datos['email']) ?>" required>
                                <?php if (isset($errores['email'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['email']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="telefono">Telefono / WhatsApp *</label>
                                <input class="form-control <?= isset($errores['telefono']) ? 'is-invalid' : '' ?>"
                                       type="tel" id="telefono" name="telefono" value="<?= e($datos['telefono']) ?>" required>
                                <?php if (isset($errores['telefono'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['telefono']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="documento">DNI o RUC (para la boleta)</label>
                                <input class="form-control <?= isset($errores['documento']) ? 'is-invalid' : '' ?>"
                                       type="text" id="documento" name="documento" value="<?= e($datos['documento']) ?>">
                                <?php if (isset($errores['documento'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['documento']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel mb-4">
                    <div class="panel-head">Direccion de entrega</div>
                    <div class="panel-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="direccion">Direccion *</label>
                                <input class="form-control <?= isset($errores['direccion']) ? 'is-invalid' : '' ?>"
                                       type="text" id="direccion" name="direccion" value="<?= e($datos['direccion']) ?>" required>
                                <?php if (isset($errores['direccion'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['direccion']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="distrito">Distrito *</label>
                                <input class="form-control <?= isset($errores['distrito']) ? 'is-invalid' : '' ?>"
                                       type="text" id="distrito" name="distrito" value="<?= e($datos['distrito']) ?>" required>
                                <?php if (isset($errores['distrito'])): ?>
                                    <div class="invalid-feedback"><?= e($errores['distrito']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="referencia">Referencia</label>
                                <input class="form-control" type="text" id="referencia" name="referencia"
                                       value="<?= e($datos['referencia']) ?>" placeholder="Frente al parque, porton negro...">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">Metodo de pago</div>
                    <div class="panel-body">
                        <div class="metodo-pago">
                            <?php foreach ($metodosPago as $clave => $metodo): ?>
                                <label>
                                    <input type="radio" name="metodo_pago" value="<?= e($clave) ?>"
                                        <?= $datos['metodo_pago'] === $clave ? 'checked' : '' ?>>
                                    <i class="fa-solid <?= e($metodo['icono']) ?>"></i>
                                    <?= e($metodo['label']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="mt-3">
                            <label class="form-label" for="notas">Notas para el pedido</label>
                            <textarea class="form-control" id="notas" name="notas" rows="3"
                                      placeholder="Horario de entrega, indicaciones..."><?= e($datos['notas']) ?></textarea>
                        </div>

                        <p class="small text-muted mt-3 mb-0">
                            <i class="fa-solid fa-circle-info me-2"></i>
                            Este proyecto registra el pedido y deja el pago como pendiente de coordinacion.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="panel">
                    <div class="panel-head">Tu pedido</div>
                    <div class="panel-body">
                        <?php foreach ($items as $item): ?>
                            <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                                <div>
                                    <div class="cart-name"><?= e($item['nombre']) ?></div>
                                    <div class="cart-sub"><?= (int) $item['cantidad'] ?> x <?= e(money(precio_venta($item))) ?></div>
                                </div>
                                <div class="fw-bold"><?= e(money($item['subtotal'])) ?></div>
                            </div>
                        <?php endforeach; ?>

                        <div class="summary-line mt-3">
                            <span>Subtotal</span>
                            <span><?= e(money($resumen['subtotal'])) ?></span>
                        </div>
                        <div class="summary-line">
                            <span>Envio</span>
                            <span><?= $resumen['envio'] > 0 ? e(money($resumen['envio'])) : 'Gratis' ?></span>
                        </div>
                        <div class="summary-line">
                            <span>IGV incluido (18%)</span>
                            <span><?= e(money($resumen['igv'])) ?></span>
                        </div>
                        <div class="summary-line total">
                            <span>Total</span>
                            <span><?= e(money($resumen['total'])) ?></span>
                        </div>

                        <button class="btn-coco w-100 mt-3" type="submit">
                            <i class="fa-solid fa-check"></i> Confirmar pedido
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
