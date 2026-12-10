<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Conexion a la base de datos (mysqli)
|--------------------------------------------------------------------------
| En XAMPP los valores por defecto son: host 127.0.0.1, usuario root, sin
| clave y base de datos cococars. Para usar otro puerto, usuario o clave,
| edita el archivo `.env` de la raiz (ver `.env.example`). Tambien se aceptan
| las variables de entorno DB_HOST, DB_PORT, DB_USER, DB_PASS y DB_NAME
| definidas fuera del archivo, que tienen prioridad.
*/

require_once __DIR__ . '/env.php';

const DB_HOST = '127.0.0.1';
const DB_PORT = 3307;
const DB_USER = 'root';
const DB_PASS = 'root';
const DB_NAME = 'cococars';

/**
 * Devuelve una unica conexion mysqli reutilizada durante toda la peticion.
 */
function db(): mysqli
{
    static $conexion = null;

    if ($conexion instanceof mysqli) {
        return $conexion;
    }

    $host = getenv('DB_HOST') ?: DB_HOST;
    $puerto = (int) (getenv('DB_PORT') ?: DB_PORT);
    $usuario = getenv('DB_USER') ?: DB_USER;
    $clave = getenv('DB_PASS');
    $clave = $clave === false ? DB_PASS : $clave;
    $base = getenv('DB_NAME') ?: DB_NAME;

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conexion = new mysqli($host, $usuario, $clave, $base, $puerto);
        $conexion->set_charset('utf8mb4');
    } catch (mysqli_sql_exception $error) {
        http_response_code(500);
        error_log('CocoCars DB: ' . $error->getMessage());
        exit(
            '<h2>No se pudo conectar con la base de datos</h2>' .
            '<p>Verifica que MySQL este encendido y que exista la base <strong>cococars</strong>. ' .
            'Importa el archivo <code>database/cococars.sql</code> y revisa <code>config/conexion.php</code>.</p>'
        );
    }

    return $conexion;
}
