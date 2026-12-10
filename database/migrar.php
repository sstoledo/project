<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Ejecutor de migraciones de CocoCars
|--------------------------------------------------------------------------
| Aplica en orden los archivos .sql de database/migraciones/ que todavia no
| figuren en la tabla `migraciones`. No usa Composer ni frameworks.
|
| Uso:
|   php database/migrar.php            Aplica las migraciones pendientes.
|   php database/migrar.php --estado   Solo muestra que falta por aplicar.
|
| Cada archivo se ejecuta sentencia por sentencia. MySQL no permite
| deshacer DDL (ALTER/CREATE), por eso la migracion se registra solo
| cuando todas sus sentencias terminaron bien.
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo se ejecuta desde la terminal.\n");
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexion.php';

$conexion = db();
$directorio = __DIR__ . '/migraciones';

$conexion->query(
    'CREATE TABLE IF NOT EXISTS migraciones (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        archivo     VARCHAR(160) NOT NULL,
        ejecutado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_migraciones_archivo (archivo)
    ) ENGINE=InnoDB'
);

$aplicadas = [];
$resultado = $conexion->query('SELECT archivo FROM migraciones');
while ($fila = $resultado->fetch_assoc()) {
    $aplicadas[$fila['archivo']] = true;
}

$archivos = glob($directorio . '/*.sql') ?: [];
sort($archivos);

$soloEstado = in_array('--estado', $argv, true);
$pendientes = array_values(array_filter(
    $archivos,
    static fn (string $ruta): bool => !isset($aplicadas[basename($ruta)])
));

echo "CocoCars - migraciones\n";
echo "Base de datos: " . DB_NAME . " (" . DB_HOST . ':' . DB_PORT . ")\n\n";

if ($archivos === []) {
    exit("No hay archivos en database/migraciones/.\n");
}

if ($pendientes === [] && !$soloEstado) {
    echo "No hay migraciones pendientes. Todo esta al dia.\n";
    exit(0);
}

/**
 * Separa un archivo SQL en sentencias. Ignora lineas vacias y comentarios
 * que empiezan con "--"; una sentencia termina en la linea que cierra con ";".
 *
 * @return array<int, string>
 */
function sentencias_sql(string $sql): array
{
    $lineas = preg_split('/\R/', $sql) ?: [];
    $sentencias = [];
    $buffer = '';

    foreach ($lineas as $linea) {
        $recortada = trim($linea);

        if ($recortada === '' || str_starts_with($recortada, '--')) {
            continue;
        }

        $buffer .= $linea . "\n";

        if (str_ends_with($recortada, ';')) {
            $sentencias[] = rtrim(trim($buffer), ';');
            $buffer = '';
        }
    }

    if (trim($buffer) !== '') {
        $sentencias[] = trim($buffer);
    }

    return array_values(array_filter($sentencias, static fn (string $s): bool => $s !== ''));
}

if ($soloEstado) {
    foreach ($archivos as $ruta) {
        $archivo = basename($ruta);
        $estado = isset($aplicadas[$archivo]) ? 'aplicada' : 'pendiente';
        printf("  [%-9s] %s\n", $estado, $archivo);
    }

    exit(0);
}

foreach ($pendientes as $ruta) {
    $archivo = basename($ruta);
    $sentencias = sentencias_sql((string) file_get_contents($ruta));

    echo "Aplicando {$archivo} (" . count($sentencias) . " sentencias)...\n";

    try {
        foreach ($sentencias as $indice => $sentencia) {
            $conexion->query($sentencia);
            printf("  [%d/%d] ok\n", $indice + 1, count($sentencias));
        }

        $registro = $conexion->prepare('INSERT INTO migraciones (archivo) VALUES (?)');
        $registro->bind_param('s', $archivo);
        $registro->execute();

        echo "  Registrada como aplicada.\n\n";
    } catch (mysqli_sql_exception $error) {
        fwrite(STDERR, "  Error en {$archivo}: " . $error->getMessage() . "\n");
        fwrite(STDERR, "  La migracion NO se registro. Corrige y vuelve a ejecutar.\n");
        exit(1);
    }
}

echo "Listo. " . count($pendientes) . " migracion(es) aplicada(s).\n";
