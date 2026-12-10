<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Acciones del carrito (POST)
|--------------------------------------------------------------------------
| acciones: agregar | actualizar | quitar | vaciar
| Todas validan el token CSRF y vuelven a la pagina de origen.
*/

require_once __DIR__ . '/../includes/funciones.php';

/** Devuelve una pagina de retorno segura (mismo sitio) o el carrito. */
function destino_volver(string $porDefecto = 'carrito.php'): string
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer === '') {
        return $porDefecto;
    }

    $host = parse_url($referer, PHP_URL_HOST);
    if ($host !== null && $host !== ($_SERVER['HTTP_HOST'] ?? '')) {
        return $porDefecto;
    }

    $ruta = basename((string) parse_url($referer, PHP_URL_PATH));
    $permitidas = ['index.php', 'tienda.php', 'producto.php', 'carrito.php'];
    if (!in_array($ruta, $permitidas, true)) {
        return $porDefecto;
    }

    $consulta = parse_url($referer, PHP_URL_QUERY);

    return $ruta . ($consulta ? '?' . $consulta : '');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirigir('../carrito.php');
}

if (!csrf_validar()) {
    flash('danger', 'La sesion expiro. Intenta nuevamente.');
    redirigir('../carrito.php');
}

$accion = (string) ($_POST['accion'] ?? '');
$productoId = (int) ($_POST['producto_id'] ?? 0);
$cantidad = (int) ($_POST['cantidad'] ?? 1);
$volver = '../' . destino_volver();

switch ($accion) {
    case 'agregar':
        if ($productoId <= 0) {
            flash('danger', 'Producto invalido.');
            redirigir($volver);
        }

        $producto = consultar(
            'SELECT id, nombre, stock, activo FROM productos WHERE id = ?',
            [$productoId]
        )->fetch_assoc();

        if ($producto === null || (int) $producto['activo'] !== 1) {
            flash('danger', 'Ese producto ya no esta disponible.');
            redirigir($volver);
        }

        $stock = (int) $producto['stock'];
        if ($stock <= 0) {
            flash('warning', 'Ese producto esta agotado.');
            redirigir($volver);
        }

        $cantidad = max(1, $cantidad);
        $enCarrito = (int) (carrito()[$productoId] ?? 0);

        if ($enCarrito + $cantidad > $stock) {
            $cantidad = max(1, $stock - $enCarrito);
            if ($cantidad <= 0) {
                flash('warning', 'Ya tienes todo el stock disponible en el carrito.');
                redirigir($volver);
            }
            flash('warning', 'Ajustamos la cantidad al stock disponible.');
        }

        carrito_agregar($productoId, $cantidad);
        flash('success', 'Agregaste "' . $producto['nombre'] . '" al carrito.');
        break;

    case 'actualizar':
        $cantidad = max(0, $cantidad);
        carrito_actualizar($productoId, $cantidad);
        flash('success', 'Carrito actualizado.');
        break;

    case 'quitar':
        carrito_quitar($productoId);
        flash('success', 'Producto eliminado del carrito.');
        break;

    case 'vaciar':
        carrito_vaciar();
        flash('success', 'Carrito vaciado.');
        $volver = '../carrito.php';
        break;

    default:
        flash('danger', 'Accion no reconocida.');
        break;
}

redirigir($volver);
