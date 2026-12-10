<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Cloudinary - configuracion y cliente minimo
|--------------------------------------------------------------------------
| Sin SDK ni Composer: se usa cURL contra la API REST de Cloudinary.
| En la base de datos solo se guarda el `public_id`; la URL se deriva.
|
| Las credenciales se leen de variables de entorno, que se cargan desde el
| archivo `.env` de la raiz (plantilla en `.env.example`):
|   CLOUDINARY_CLOUD_NAME
|   CLOUDINARY_API_KEY
|   CLOUDINARY_API_SECRET
|
| Si no estan definidas, `cloudinary_configurado()` devuelve false y las
| pantallas de imagenes muestran un aviso en lugar de intentar subir nada.
*/

require_once __DIR__ . '/env.php';

define('CLOUDINARY_CLOUD_NAME', (string) (getenv('CLOUDINARY_CLOUD_NAME') ?: ''));
define('CLOUDINARY_API_KEY', (string) (getenv('CLOUDINARY_API_KEY') ?: ''));
define('CLOUDINARY_API_SECRET', (string) (getenv('CLOUDINARY_API_SECRET') ?: ''));
define('CLOUDINARY_CARPETA', 'cococars/productos');

/** True cuando hay cloud name, API key, API secret y cURL disponibles. */
function cloudinary_configurado(): bool
{
    return function_exists('curl_init')
        && CLOUDINARY_CLOUD_NAME !== ''
        && CLOUDINARY_API_KEY !== ''
        && CLOUDINARY_API_SECRET !== '';
}

/**
 * Valida un archivo subido por el navegador ($_FILES[...]).
 * Devuelve null si no hay archivo o si es valido; el mensaje de error si no.
 */
function imagen_archivo_problema(array $archivo): ?string
{
    $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($error !== UPLOAD_ERR_OK) {
        return 'No se pudo recibir la imagen. Intenta de nuevo.';
    }

    if (!is_uploaded_file((string) $archivo['tmp_name'])) {
        return 'El archivo de imagen no es valido.';
    }

    if ((int) $archivo['size'] > 5 * 1024 * 1024) {
        return 'La imagen no puede superar los 5 MB.';
    }

    $info = @getimagesize((string) $archivo['tmp_name']);

    if ($info === false) {
        return 'El archivo no es una imagen valida.';
    }

    if (!in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
        return 'Solo se aceptan imagenes JPG, PNG, WEBP o GIF.';
    }

    if ($info[0] < 100 || $info[1] < 100) {
        return 'La imagen debe medir al menos 100 x 100 pixeles.';
    }

    return null;
}

/** True cuando el navegador envio un archivo de imagen real en ese campo. */
function imagen_archivo_presente(?array $archivo): bool
{
    return is_array($archivo) && (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

/**
 * URL publica de una imagen a partir de su public_id.
 * Acepta opcionalmente una transformacion, por ejemplo "w_600,c_fill".
 */
function cloudinary_url(string $publicId, string $transformacion = ''): string
{
    $publicId = ltrim(trim($publicId), '/');
    $tramo = $transformacion !== '' ? $transformacion . '/' : '';

    return 'https://res.cloudinary.com/' . CLOUDINARY_CLOUD_NAME
        . '/image/upload/' . $tramo . $publicId;
}

/**
 * Sube un archivo temporal a Cloudinary con firma del lado del servidor.
 *
 * @return array{ok: bool, public_id: string, error: string}
 */
function cloudinary_subir(string $archivoTemporal, string $carpeta = CLOUDINARY_CARPETA): array
{
    $resultado = ['ok' => false, 'public_id' => '', 'error' => ''];

    if (!cloudinary_configurado()) {
        $resultado['error'] = 'Cloudinary no esta configurado.';

        return $resultado;
    }

    if (!is_file($archivoTemporal) || !is_readable($archivoTemporal)) {
        $resultado['error'] = 'No se pudo leer el archivo temporal.';

        return $resultado;
    }

    $timestamp = time();
    $firma = sha1('folder=' . $carpeta . '&timestamp=' . $timestamp . CLOUDINARY_API_SECRET);

    $campos = [
        'file' => new CURLFile($archivoTemporal),
        'api_key' => CLOUDINARY_API_KEY,
        'timestamp' => (string) $timestamp,
        'folder' => $carpeta,
        'signature' => $firma,
    ];

    $curl = curl_init('https://api.cloudinary.com/v1_1/' . CLOUDINARY_CLOUD_NAME . '/image/upload');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $campos,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);

    $respuesta = curl_exec($curl);
    $codigo = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $errorCurl = curl_error($curl);
    curl_close($curl);

    if ($respuesta === false) {
        $resultado['error'] = 'Fallo la conexion con Cloudinary: ' . $errorCurl;

        return $resultado;
    }

    $datos = json_decode((string) $respuesta, true);

    if ($codigo < 200 || $codigo >= 300 || !is_array($datos) || !isset($datos['public_id'])) {
        $detalle = is_array($datos) && isset($datos['error']['message'])
            ? (string) $datos['error']['message']
            : 'HTTP ' . $codigo;

        $resultado['error'] = 'Cloudinary rechazo la subida: ' . $detalle;

        return $resultado;
    }

    $resultado['ok'] = true;
    $resultado['public_id'] = (string) $datos['public_id'];

    return $resultado;
}

/**
 * Elimina una imagen de Cloudinary por su public_id.
 * Devuelve true solo si Cloudinary confirma `ok` o si la imagen ya no existia.
 */
function cloudinary_eliminar(string $publicId): bool
{
    $publicId = trim($publicId);

    if ($publicId === '' || !cloudinary_configurado()) {
        return false;
    }

    $timestamp = time();
    $firma = sha1('public_id=' . $publicId . '&timestamp=' . $timestamp . CLOUDINARY_API_SECRET);

    $curl = curl_init('https://api.cloudinary.com/v1_1/' . CLOUDINARY_CLOUD_NAME . '/image/destroy');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'public_id' => $publicId,
            'api_key' => CLOUDINARY_API_KEY,
            'timestamp' => (string) $timestamp,
            'signature' => $firma,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
    ]);

    $respuesta = curl_exec($curl);
    $codigo = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($respuesta === false || $codigo < 200 || $codigo >= 300) {
        return false;
    }

    $datos = json_decode((string) $respuesta, true);

    return is_array($datos)
        && (($datos['result'] ?? '') === 'ok' || ($datos['result'] ?? '') === 'not found');
}

/**
 * Intenta eliminar y, si falla, deja el public_id en la cola de pendientes
 * para reintentarlo despues. La cola evita imagenes huerfanas silenciosas.
 */
function cloudinary_eliminar_o_encolar(string $publicId, string $motivo = ''): bool
{
    $publicId = trim($publicId);

    if ($publicId === '') {
        return true;
    }

    if (cloudinary_eliminar($publicId)) {
        return true;
    }

    ejecutar(
        'INSERT INTO imagenes_pendientes_borrado (public_id, motivo) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE motivo = VALUES(motivo)',
        [$publicId, $motivo !== '' ? $motivo : null]
    );

    return false;
}
