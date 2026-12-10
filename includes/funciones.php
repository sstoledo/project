<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Funciones comunes de la tienda
|--------------------------------------------------------------------------
| Este archivo es el punto de entrada de todas las paginas: carga la
| configuracion, abre la conexion, inicia la sesion y define los helpers
| de formato, carrito y seguridad.
*/

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/cloudinary.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const CARRITO_CLAVE = 'carrito';

/* ------------------------------------------------------------------ */
/* Formato y utilidades de vista                                       */
/* ------------------------------------------------------------------ */

/** Escapa texto para imprimirlo seguro en HTML. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Formatea un monto en soles: S/ 1,234.50 */
function money(float|int|string|null $monto): string
{
    return MONEDA . ' ' . number_format((float) $monto, 2);
}

/** Precio final del producto (oferta si existe, si no el precio de lista). */
function precio_venta(array $producto): float
{
    return tiene_oferta($producto)
        ? (float) $producto['precio_oferta']
        : (float) $producto['precio'];
}

function tiene_oferta(array $producto): bool
{
    return $producto['precio_oferta'] !== null
        && (float) $producto['precio_oferta'] > 0
        && (float) $producto['precio_oferta'] < (float) $producto['precio'];
}

/** Porcentaje de descuento redondeado, por ejemplo 15. */
function descuento_porcentaje(array $producto): int
{
    if (!tiene_oferta($producto)) {
        return 0;
    }

    $precio = (float) $producto['precio'];

    return $precio > 0 ? (int) round((1 - ((float) $producto['precio_oferta'] / $precio)) * 100) : 0;
}

function esta_agotado(array $producto): bool
{
    return (int) $producto['stock'] <= 0;
}

/**
 * Ruta o URL de la imagen principal del producto, o null si no tiene.
 * Si hay un public_id de Cloudinary se deriva la URL; si no, se usa la
 * ruta manual guardada en `productos.imagen`.
 */
function imagen_producto(array $producto): ?string
{
    $publicId = trim((string) ($producto['imagen_public_id'] ?? ''));

    if ($publicId !== '' && CLOUDINARY_CLOUD_NAME !== '') {
        return cloudinary_url($publicId);
    }

    $imagen = trim((string) ($producto['imagen'] ?? ''));

    return $imagen !== '' ? $imagen : null;
}

/** Ruta o URL de una imagen de galeria (fila de producto_imagenes). */
function imagen_galeria(array $imagen): ?string
{
    $publicId = trim((string) ($imagen['public_id'] ?? ''));

    if ($publicId !== '' && CLOUDINARY_CLOUD_NAME !== '') {
        return cloudinary_url($publicId);
    }

    $ruta = trim((string) ($imagen['ruta'] ?? ''));

    return $ruta !== '' ? $ruta : null;
}

/**
 * Convierte un texto en slug: "Aceite 20W-50" -> "aceite-20w-50".
 * Se usa para categorias, marcas y productos.
 */
function generar_slug(string $texto): string
{
    $texto = mb_strtolower(trim($texto));
    $texto = strtr($texto, [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
        'ñ' => 'n', 'ü' => 'u',
    ]);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto) ?? '';

    return trim($texto, '-');
}

/**
 * Genera un slug unico en la tabla indicada a partir de un texto.
 * Si el slug base ya existe (en otro registro) agrega un sufijo -2, -3...
 *
 * @param string $tabla Tabla permitida: productos, categorias o marcas.
 */
function slug_unico(string $tabla, string $texto, int $idExcluir = 0): string
{
    $tablasPermitidas = ['productos', 'categorias', 'marcas'];

    if (!in_array($tabla, $tablasPermitidas, true)) {
        throw new InvalidArgumentException('Tabla no permitida para slug: ' . $tabla);
    }

    $base = generar_slug($texto) !== '' ? generar_slug($texto) : 'item';
    $slug = $base;
    $contador = 2;

    while (consultar(
        "SELECT id FROM $tabla WHERE slug = ? AND id <> ?",
        [$slug, $idExcluir]
    )->fetch_assoc() !== null) {
        $slug = $base . '-' . $contador;
        $contador++;
    }

    return $slug;
}

/** Redirige y termina la ejecucion. */
function redirigir(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/* ------------------------------------------------------------------ */
/* Acceso a datos                                                      */
/* ------------------------------------------------------------------ */

/**
 * Ejecuta una consulta preparada y devuelve el resultado.
 *
 * @param array<int, int|float|string> $parametros
 */
function consultar(string $sql, array $parametros = []): mysqli_result|bool
{
    $stmt = db()->prepare($sql);

    if ($parametros !== []) {
        $tipos = '';
        foreach ($parametros as $valor) {
            $tipos .= is_int($valor) ? 'i' : (is_float($valor) ? 'd' : 's');
        }

        // mysqli exige referencias: se construyen explicitamente.
        $referencias = [];
        foreach ($parametros as $indice => $valor) {
            $referencias[$indice] = &$parametros[$indice];
        }

        $stmt->bind_param($tipos, ...$referencias);
    }

    $stmt->execute();

    return $stmt->get_result();
}

/**
 * Ejecuta una sentencia de escritura (INSERT/UPDATE/DELETE).
 * Devuelve las filas afectadas; el ultimo id insertado queda en db()->insert_id.
 *
 * @param array<int, int|float|string|null> $parametros
 */
function ejecutar(string $sql, array $parametros = []): int
{
    $stmt = db()->prepare($sql);

    if ($parametros !== []) {
        $tipos = '';
        foreach ($parametros as $valor) {
            $tipos .= is_int($valor) ? 'i' : (is_float($valor) ? 'd' : 's');
        }

        $referencias = [];
        foreach ($parametros as $indice => $valor) {
            $referencias[$indice] = &$parametros[$indice];
        }

        $stmt->bind_param($tipos, ...$referencias);
    }

    $stmt->execute();

    return $stmt->affected_rows;
}

/* ------------------------------------------------------------------ */
/* Mensajes flash                                                      */
/* ------------------------------------------------------------------ */

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/** @return array<int, array{tipo: string, mensaje: string}> */
function flash_obtener(): array
{
    $mensajes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $mensajes;
}

/* ------------------------------------------------------------------ */
/* Proteccion CSRF                                                     */
/* ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_validar(): bool
{
    $enviado = (string) ($_POST['csrf'] ?? '');
    $guardado = (string) ($_SESSION['csrf'] ?? '');

    return $enviado !== '' && $guardado !== '' && hash_equals($guardado, $enviado);
}

/* ------------------------------------------------------------------ */
/* Carrito en sesion                                                   */
/* ------------------------------------------------------------------ */

/** @return array<int, int> producto_id => cantidad */
function carrito(): array
{
    $carrito = $_SESSION[CARRITO_CLAVE] ?? [];

    return is_array($carrito) ? $carrito : [];
}

function carrito_agregar(int $productoId, int $cantidad): void
{
    if ($productoId <= 0 || $cantidad <= 0) {
        return;
    }

    $carrito = carrito();
    $carrito[$productoId] = ($carrito[$productoId] ?? 0) + $cantidad;
    $_SESSION[CARRITO_CLAVE] = $carrito;
}

function carrito_actualizar(int $productoId, int $cantidad): void
{
    $carrito = carrito();

    if (!isset($carrito[$productoId])) {
        return;
    }

    if ($cantidad <= 0) {
        unset($carrito[$productoId]);
    } else {
        $carrito[$productoId] = $cantidad;
    }

    $_SESSION[CARRITO_CLAVE] = $carrito;
}

function carrito_quitar(int $productoId): void
{
    $carrito = carrito();
    unset($carrito[$productoId]);
    $_SESSION[CARRITO_CLAVE] = $carrito;
}

function carrito_vaciar(): void
{
    unset($_SESSION[CARRITO_CLAVE]);
}

/** Cantidad total de unidades en el carrito (para el badge del menu). */
function carrito_cantidad_total(): int
{
    return array_sum(carrito());
}

/**
 * Devuelve los productos del carrito con su cantidad y subtotal.
 * Mantiene el orden en que se agregaron.
 *
 * @return array<int, array<string, mixed>>
 */
function carrito_detalle(): array
{
    $carrito = carrito();
    if ($carrito === []) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT p.*, c.nombre AS categoria, c.icono AS icono_categoria, m.nombre AS marca
         FROM productos p
         JOIN categorias c ON c.id = p.categoria_id
         LEFT JOIN marcas m ON m.id = p.marca_id
         WHERE p.id = ? AND p.activo = 1'
    );

    $items = [];
    foreach ($carrito as $productoId => $cantidad) {
        $id = (int) $productoId;
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $producto = $stmt->get_result()->fetch_assoc();

        if ($producto === null) {
            continue;
        }

        $cantidad = max(1, (int) $cantidad);
        $producto['cantidad'] = $cantidad;
        $producto['subtotal'] = precio_venta($producto) * $cantidad;
        $items[] = $producto;
    }

    return $items;
}

/**
 * Resumen economico del carrito. Los precios de la tienda ya incluyen IGV.
 *
 * @param array<int, array<string, mixed>> $items
 * @return array{subtotal: float, igv: float, envio: float, total: float, unidades: int}
 */
function carrito_resumen(array $items): array
{
    $subtotal = 0.0;
    $unidades = 0;

    foreach ($items as $item) {
        $subtotal += (float) $item['subtotal'];
        $unidades += (int) $item['cantidad'];
    }

    $envio = ($subtotal > 0 && $subtotal < ENVIO_GRATIS_DESDE) ? COSTO_ENVIO : 0.0;
    $igv = $subtotal - ($subtotal / (1 + IGV_TASA));

    return [
        'subtotal' => round($subtotal, 2),
        'igv' => round($igv, 2),
        'envio' => $envio,
        'total' => round($subtotal + $envio, 2),
        'unidades' => $unidades,
    ];
}

/* ------------------------------------------------------------------ */
/* Sesion de usuario y permisos                                        */
/* ------------------------------------------------------------------ */

/** Datos del usuario autenticado o null si no hay sesion. */
function usuario_actual(): ?array
{
    static $usuario = false;

    if ($usuario !== false) {
        return $usuario;
    }

    if (empty($_SESSION['usuario_id'])) {
        $usuario = null;

        return null;
    }

    $id = (int) $_SESSION['usuario_id'];
    $resultado = consultar(
        'SELECT id, nombres, apellidos, email, telefono, documento_tipo, documento_numero, rol
         FROM usuarios WHERE id = ? AND activo = 1',
        [$id]
    );
    $fila = $resultado->fetch_assoc();

    if ($fila === null) {
        unset($_SESSION['usuario_id']);
        $usuario = null;

        return null;
    }

    $usuario = $fila;

    return $usuario;
}

function esta_logueado(): bool
{
    return usuario_actual() !== null;
}

function es_admin(): bool
{
    $usuario = usuario_actual();

    return $usuario !== null && $usuario['rol'] === 'admin';
}

/**
 * Catalogo de roles del sistema con su etiqueta, icono y ambito.
 *
 * @return array<string, array{etiqueta: string, icono: string, ambito: string}>
 */
function roles_sistema(): array
{
    return [
        'admin'    => ['etiqueta' => 'Administrador', 'icono' => 'fa-user-shield', 'ambito' => 'Acceso total al panel y a la configuracion.'],
        'almacen'  => ['etiqueta' => 'Almacen', 'icono' => 'fa-boxes-stacked', 'ambito' => 'Stock, productos y preparacion de pedidos.'],
        'ventas'   => ['etiqueta' => 'Ventas', 'icono' => 'fa-cash-register', 'ambito' => 'Pedidos, clientes y reportes de venta.'],
        'soporte'  => ['etiqueta' => 'Soporte', 'icono' => 'fa-headset', 'ambito' => 'Clientes y atencion postventa.'],
        'catalogo' => ['etiqueta' => 'Catalogo', 'icono' => 'fa-tags', 'ambito' => 'Alta y mantenimiento del catalogo.'],
        'cliente'  => ['etiqueta' => 'Cliente', 'icono' => 'fa-user', 'ambito' => 'Solo tienda: carrito, checkout y sus pedidos.'],
    ];
}

/** Etiqueta legible de un rol; si no existe devuelve el valor tal cual. */
function rol_etiqueta(string $rol): string
{
    $roles = roles_sistema();

    return $roles[$rol]['etiqueta'] ?? ucfirst($rol);
}

/**
 * Indica si el usuario en sesion tiene alguno de los roles indicados.
 *
 * @param array<int, string> $roles
 */
function tiene_rol(array $roles): bool
{
    $usuario = usuario_actual();

    return $usuario !== null && in_array($usuario['rol'], $roles, true);
}

/** True para cualquier cuenta que pueda entrar al panel (no es cliente). */
function es_personal(): bool
{
    $usuario = usuario_actual();

    return $usuario !== null && $usuario['rol'] !== 'cliente';
}

/**
 * Exige sesion iniciada y un rol de equipo para entrar al panel.
 * Un cliente autenticado vuelve a la tienda con un aviso.
 */
function requiere_personal(string $destino = '../auth/login.php'): void
{
    if (!esta_logueado()) {
        flash('warning', 'Inicia sesion para continuar.');
        redirigir($destino);
    }

    if (!es_personal()) {
        flash('danger', 'Tu cuenta de cliente no tiene acceso al panel de administracion.');
        redirigir('../index.php');
    }
}

/**
 * Exige que el usuario en sesion tenga uno de los roles permitidos.
 * Sin sesion redirige al login; cliente vuelve a la tienda; un rol del
 * equipo sin permiso vuelve al dashboard con un aviso.
 *
 * @param array<int, string> $roles
 */
function requiere_roles(array $roles, string $destino = '../auth/login.php', string $rechazo = 'index.php'): void
{
    if (!esta_logueado()) {
        flash('warning', 'Inicia sesion para continuar.');
        redirigir($destino);
    }

    if (tiene_rol($roles)) {
        return;
    }

    if (!es_personal()) {
        flash('danger', 'Tu cuenta de cliente no tiene acceso al panel de administracion.');
        redirigir('../index.php');
    }

    $usuario = usuario_actual();
    flash('danger', 'El rol ' . rol_etiqueta((string) $usuario['rol']) . ' no tiene permiso para esta seccion.');
    redirigir($rechazo);
}

function nombre_usuario(): string
{
    $usuario = usuario_actual();

    return $usuario === null ? '' : $usuario['nombres'] . ' ' . $usuario['apellidos'];
}

function requiere_login(string $destino = 'auth/login.php'): void
{
    if (!esta_logueado()) {
        flash('warning', 'Inicia sesion para continuar.');
        redirigir($destino);
    }
}

function iniciar_sesion_usuario(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $id;
}
