<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Reportes de negocio con graficas listas (Chart.js)
|--------------------------------------------------------------------------
| El PHP consulta MySQL y entrega los datos ya serializados a JavaScript.
| El usuario entra y ve las graficas dibujadas: no hay tablas ni pasos
| manuales de exportacion.
*/

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'ventas']);

/** Devuelve la fecha si el texto es una fecha Y-m-d valida. */
function fecha_iso(string $texto): ?DateTimeImmutable
{
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);

    return ($fecha !== false && $fecha->format('Y-m-d') === $texto) ? $fecha : null;
}

function nombre_mes(int $numero): string
{
    $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];

    return $meses[$numero - 1] ?? (string) $numero;
}

$hoy = new DateTimeImmutable('today');
$desdePredeterminado = $hoy->modify('first day of -5 months');

$desde = fecha_iso(trim((string) ($_GET['desde'] ?? ''))) ?? $desdePredeterminado;
$hasta = fecha_iso(trim((string) ($_GET['hasta'] ?? ''))) ?? $hoy;

if ($desde > $hasta) {
    $desde = $desdePredeterminado;
    $hasta = $hoy;
}

$desdeTexto = $desde->format('Y-m-d');
$hastaTexto = $hasta->format('Y-m-d');
$parametrosFiltro = [$desdeTexto, $hastaTexto];

/* ------------------------------------------------------------------ */
/* 1. Ventas por mes (serie continua, con meses en cero)               */
/* ------------------------------------------------------------------ */

$ventasMes = [];
foreach (consultar(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS periodo,
            COUNT(*) AS pedidos,
            COALESCE(SUM(total), 0) AS monto
     FROM pedidos
     WHERE estado <> 'cancelado' AND DATE(created_at) BETWEEN ? AND ?
     GROUP BY periodo
     ORDER BY periodo",
    $parametrosFiltro
)->fetch_all(MYSQLI_ASSOC) as $fila) {
    $ventasMes[$fila['periodo']] = [
        'pedidos' => (int) $fila['pedidos'],
        'monto' => (float) $fila['monto'],
    ];
}

$etiquetasMeses = [];
$montoMeses = [];
$pedidosMeses = [];
$cursor = $desde->modify('first day of this month');
$limite = $hasta->modify('first day of this month');

while ($cursor <= $limite) {
    $clave = $cursor->format('Y-m');
    $etiquetasMeses[] = nombre_mes((int) $cursor->format('n')) . ' ' . $cursor->format('y');
    $montoMeses[] = $ventasMes[$clave]['monto'] ?? 0.0;
    $pedidosMeses[] = $ventasMes[$clave]['pedidos'] ?? 0;
    $cursor = $cursor->modify('+1 month');
}

/* ------------------------------------------------------------------ */
/* 2. Ventas por metodo de pago                                        */
/* ------------------------------------------------------------------ */

$metodos = consultar(
    "SELECT metodo_pago AS metodo, COUNT(*) AS pedidos, COALESCE(SUM(total), 0) AS monto
     FROM pedidos
     WHERE estado <> 'cancelado' AND DATE(created_at) BETWEEN ? AND ?
     GROUP BY metodo_pago
     ORDER BY monto DESC",
    $parametrosFiltro
)->fetch_all(MYSQLI_ASSOC);

$etiquetasMetodos = [];
$montosMetodos = [];
foreach ($metodos as $metodo) {
    $etiquetasMetodos[] = ucfirst((string) $metodo['metodo']);
    $montosMetodos[] = (float) $metodo['monto'];
}

/* ------------------------------------------------------------------ */
/* 3. Pedidos por estado                                               */
/* ------------------------------------------------------------------ */

$etiquetasEstados = [];
$totalesEstados = [];
foreach (consultar(
    'SELECT estado, COUNT(*) AS total
     FROM pedidos
     WHERE DATE(created_at) BETWEEN ? AND ?
     GROUP BY estado
     ORDER BY total DESC',
    $parametrosFiltro
)->fetch_all(MYSQLI_ASSOC) as $estado) {
    $etiquetasEstados[] = ucfirst(str_replace('_', ' ', (string) $estado['estado']));
    $totalesEstados[] = (int) $estado['total'];
}

/* ------------------------------------------------------------------ */
/* 4. Top 5 productos vendidos y resumen del periodo                   */
/* ------------------------------------------------------------------ */

$topProductos = consultar(
    "SELECT d.nombre_producto, SUM(d.cantidad) AS unidades, COALESCE(SUM(d.subtotal), 0) AS monto
     FROM pedido_detalle d
     JOIN pedidos p ON p.id = d.pedido_id
     WHERE p.estado <> 'cancelado' AND DATE(p.created_at) BETWEEN ? AND ?
     GROUP BY d.nombre_producto
     ORDER BY unidades DESC
     LIMIT 5",
    $parametrosFiltro
)->fetch_all(MYSQLI_ASSOC);

$etiquetasTop = [];
$unidadesTop = [];
foreach ($topProductos as $producto) {
    $etiquetasTop[] = $producto['nombre_producto'];
    $unidadesTop[] = (int) $producto['unidades'];
}

$resumen = consultar(
    "SELECT COUNT(*) AS pedidos, COALESCE(SUM(total), 0) AS monto
     FROM pedidos
     WHERE estado <> 'cancelado' AND DATE(created_at) BETWEEN ? AND ?",
    $parametrosFiltro
)->fetch_assoc();

$unidadesVendidas = (int) consultar(
    'SELECT COALESCE(SUM(d.cantidad), 0) AS unidades
     FROM pedido_detalle d
     JOIN pedidos p ON p.id = d.pedido_id
     WHERE p.estado <> \'cancelado\' AND DATE(p.created_at) BETWEEN ? AND ?',
    $parametrosFiltro
)->fetch_assoc()['unidades'];

$totalPeriodo = (float) $resumen['monto'];
$pedidosPeriodo = (int) $resumen['pedidos'];
$ticketPeriodo = $pedidosPeriodo > 0 ? $totalPeriodo / $pedidosPeriodo : 0.0;

$json = static fn (mixed $valor): string => (string) json_encode(
    $valor,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);

$titulo = 'Reportes';
$adminActivo = 'reportes';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1>Reportes</h1>
        <p class="text-muted mb-0">Del <?= e($desde->format('d/m/Y')) ?> al <?= e($hasta->format('d/m/Y')) ?></p>
    </div>
    <a class="btn-coco" href="index.php"><i class="fa-solid fa-gauge-high"></i> Volver al dashboard</a>
</div>

<div class="admin-card mb-4">
    <div class="head">
        <form class="filtros-reporte" action="reportes.php" method="GET">
            <div>
                <label class="form-label" for="desde">Desde</label>
                <input class="form-control form-control-sm" type="date" id="desde" name="desde"
                       value="<?= e($desdeTexto) ?>" required>
            </div>
            <div>
                <label class="form-label" for="hasta">Hasta</label>
                <input class="form-control form-control-sm" type="date" id="hasta" name="hasta"
                       value="<?= e($hastaTexto) ?>" required>
            </div>
            <button class="btn-mini" type="submit"><i class="fa-solid fa-arrows-rotate"></i> Actualizar</button>
            <a class="btn-mini" href="reportes.php">Ultimos 6 meses</a>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <span class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></span>
            <div class="label">Ventas del periodo</div>
            <div class="value"><?= e(money($totalPeriodo)) ?></div>
            <div class="hint">Pedidos no cancelados</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <span class="stat-icon"><i class="fa-solid fa-receipt"></i></span>
            <div class="label">Pedidos</div>
            <div class="value"><?= $pedidosPeriodo ?></div>
            <div class="hint">Ordenes registradas en el rango</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <span class="stat-icon"><i class="fa-solid fa-money-bill-trend-up"></i></span>
            <div class="label">Ticket promedio</div>
            <div class="value"><?= e(money($ticketPeriodo)) ?></div>
            <div class="hint">Venta media por pedido</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <span class="stat-icon"><i class="fa-solid fa-boxes-packing"></i></span>
            <div class="label">Unidades vendidas</div>
            <div class="value"><?= $unidadesVendidas ?></div>
            <div class="hint">Suma de cantidades del detalle</div>
        </div>
    </div>
</div>

<div class="report-grid">
    <div class="admin-card">
        <div class="head"><span>Ventas por mes</span><span class="text-muted small">Monto en soles</span></div>
        <?php if (array_sum($montoMeses) <= 0): ?>
            <p class="report-vacio">No hay ventas registradas en el rango seleccionado.</p>
        <?php endif; ?>
        <div class="chart-box"><canvas id="graficoVentas"></canvas></div>
    </div>

    <div class="admin-card">
        <div class="head"><span>Metodos de pago</span><span class="text-muted small">Participacion en soles</span></div>
        <?php if ($montosMetodos === []): ?>
            <p class="report-vacio">No hay pagos registrados en el rango seleccionado.</p>
        <?php endif; ?>
        <div class="chart-box"><canvas id="graficoPagos"></canvas></div>
    </div>

    <div class="admin-card">
        <div class="head"><span>Top 5 productos</span><span class="text-muted small">Unidades vendidas</span></div>
        <?php if ($etiquetasTop === []): ?>
            <p class="report-vacio">No hay productos vendidos en el rango seleccionado.</p>
        <?php endif; ?>
        <div class="chart-box"><canvas id="graficoTop"></canvas></div>
    </div>

    <div class="admin-card">
        <div class="head"><span>Pedidos por estado</span><span class="text-muted small">Cantidad de ordenes</span></div>
        <?php if ($totalesEstados === []): ?>
            <p class="report-vacio">No hay pedidos registrados en el rango seleccionado.</p>
        <?php endif; ?>
        <div class="chart-box"><canvas id="graficoEstados"></canvas></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const paleta = ['#ff4d2e', '#0c1a2b', '#ffb703', '#12805c', '#2b5fd9', '#5b3bd6', '#6b7a8d'];
    const soles = new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
        maximumFractionDigits: 0
    });
    const numeros = new Intl.NumberFormat('es-PE');

    Chart.defaults.font.family = "'Segoe UI', 'Inter', system-ui, sans-serif";
    Chart.defaults.color = '#6b7a8d';

    const opcionesBase = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        }
    };

    new Chart(document.getElementById('graficoVentas'), {
        type: 'bar',
        data: {
            labels: <?= $json($etiquetasMeses) ?>,
            datasets: [{
                label: 'Ventas',
                data: <?= $json($montoMeses) ?>,
                backgroundColor: 'rgba(255, 77, 46, .78)',
                borderRadius: 8,
                maxBarThickness: 46
            }]
        },
        options: {
            ...opcionesBase,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (valor) => soles.format(valor) },
                    grid: { color: '#eef1f5' }
                },
                x: { grid: { display: false } }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (contexto) => 'Ventas: ' + soles.format(contexto.parsed.y)
                    }
                }
            }
        }
    });

    new Chart(document.getElementById('graficoPagos'), {
        type: 'doughnut',
        data: {
            labels: <?= $json($etiquetasMetodos) ?>,
            datasets: [{
                data: <?= $json($montosMetodos) ?>,
                backgroundColor: paleta,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '58%',
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10 } },
                tooltip: {
                    callbacks: {
                        label: (contexto) => contexto.label + ': ' + soles.format(contexto.parsed)
                    }
                }
            }
        }
    });

    new Chart(document.getElementById('graficoTop'), {
        type: 'bar',
        data: {
            labels: <?= $json($etiquetasTop) ?>,
            datasets: [{
                label: 'Unidades',
                data: <?= $json($unidadesTop) ?>,
                backgroundColor: 'rgba(12, 26, 43, .82)',
                borderRadius: 8,
                maxBarThickness: 26
            }]
        },
        options: {
            ...opcionesBase,
            indexAxis: 'y',
            scales: {
                x: { beginAtZero: true, grid: { color: '#eef1f5' }, ticks: { precision: 0 } },
                y: { grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('graficoEstados'), {
        type: 'pie',
        data: {
            labels: <?= $json($etiquetasEstados) ?>,
            datasets: [{
                data: <?= $json($totalesEstados) ?>,
                backgroundColor: ['#ffb703', '#12805c', '#2b5fd9', '#5b3bd6', '#0f6b4c', '#b42a2a'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10 } },
                tooltip: {
                    callbacks: {
                        label: (contexto) => contexto.label + ': ' + numeros.format(contexto.parsed)
                    }
                }
            }
        }
    });
})();
</script>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
