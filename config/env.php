<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Lector de variables de entorno (.env)
|--------------------------------------------------------------------------
| PHP puro no trae lector de `.env` (eso viene con Composer). Este archivo
| hace lo minimo necesario: lee `KEY=VALOR` del archivo `.env` de la raiz y
| las deja disponibles con getenv(). No agrega dependencias ni usa putenv
| para nada mas.
|
| Reglas:
|  - Las lineas vacias y las que empiezan con `#` se ignoran.
|  - Se aceptan valores entre comillas simples o dobles.
|  - Si la variable ya existe en el entorno real, esa gana (util en Docker
|    o CI, donde se define fuera del archivo).
|
| El archivo `.env` NO debe servirse por HTTP: ver `router.php` y `.htaccess`.
*/

/**
 * Carga el archivo `.env` una sola vez por peticion.
 */
function cargar_env(string $archivo): void
{
    static $cargado = false;

    if ($cargado) {
        return;
    }

    $cargado = true;

    if (!is_file($archivo) || !is_readable($archivo)) {
        return;
    }

    $lineas = file($archivo, FILE_IGNORE_NEW_LINES);
    if ($lineas === false) {
        return;
    }

    foreach ($lineas as $linea) {
        $linea = trim($linea);

        if ($linea === '' || str_starts_with($linea, '#')) {
            continue;
        }

        $separador = strpos($linea, '=');
        if ($separador === false) {
            continue;
        }

        $clave = trim(substr($linea, 0, $separador));
        $valor = trim(substr($linea, $separador + 1));

        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $clave) !== 1) {
            continue;
        }

        $largo = strlen($valor);
        if ($largo >= 2) {
            $comilla = $valor[0];
            if (($comilla === '"' || $comilla === "'") && $valor[$largo - 1] === $comilla) {
                $valor = substr($valor, 1, -1);
            }
        }

        // El entorno real siempre tiene prioridad sobre el archivo.
        if (getenv($clave) !== false) {
            continue;
        }

        putenv($clave . '=' . $valor);
        $_ENV[$clave] = $valor;
    }
}

cargar_env(dirname(__DIR__) . '/.env');
