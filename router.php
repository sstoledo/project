<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Router del servidor embebido de PHP
|--------------------------------------------------------------------------
| Uso:
|   php -S localhost:8000 router.php
|
| El servidor embebido sirve cualquier archivo que exista en el disco, incluido
| `.env`. Este router corta antes esas peticiones: archivos ocultos (.env, .git),
| carpetas internas (config, database, docs, odd, includes) y rutas con `..`.
| Todo lo demas se delega al servidor con `return false`.
*/

$ruta = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$segmentos = explode('/', str_replace('\\', '/', $ruta));

$carpetas_privadas = ['config', 'database', 'docs', 'odd', 'includes'];

$bloqueada = false;

foreach ($segmentos as $indice => $segmento) {
    if ($segmento === '') {
        continue;
    }

    if ($segmento === '..' || str_starts_with($segmento, '.')) {
        $bloqueada = true;
        break;
    }

    if ($indice === 1 && in_array($segmento, $carpetas_privadas, true)) {
        $bloqueada = true;
        break;
    }
}

if ($bloqueada) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit("No encontrado\n");
}

return false;
