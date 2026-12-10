<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Reintento de borrados pendientes en Cloudinary
|--------------------------------------------------------------------------
| Cuando el panel elimina o reemplaza una imagen y Cloudinary falla, el
| public_id queda en `imagenes_pendientes_borrado`. Este script reintenta
| esos borrados para no dejar imagenes huerfanas.
|
| Uso:
|   php database/reintentar-borrados.php
|   php database/reintentar-borrados.php --limite=50
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este script solo se ejecuta desde la terminal.\n");
}

require_once __DIR__ . '/../includes/funciones.php';

if (!cloudinary_configurado()) {
    exit("Cloudinary no esta configurado. Define las credenciales antes de reintentar.\n");
}

$limite = 20;
foreach ($argv as $argumento) {
    if (str_starts_with($argumento, '--limite=')) {
        $limite = max(1, min(500, (int) substr($argumento, 9)));
    }
}

$pendientes = consultar(
    'SELECT id, public_id, motivo, intentos FROM imagenes_pendientes_borrado ORDER BY id LIMIT ?',
    [$limite]
)->fetch_all(MYSQLI_ASSOC);

if ($pendientes === []) {
    exit("No hay imagenes pendientes de borrado.\n");
}

$borradas = 0;
$fallidas = 0;

foreach ($pendientes as $pendiente) {
    if (cloudinary_eliminar((string) $pendiente['public_id'])) {
        ejecutar('DELETE FROM imagenes_pendientes_borrado WHERE id = ?', [(int) $pendiente['id']]);
        $borradas++;
        echo "OK       " . $pendiente['public_id'] . "\n";
        continue;
    }

    ejecutar(
        'UPDATE imagenes_pendientes_borrado SET intentos = intentos + 1 WHERE id = ?',
        [(int) $pendiente['id']]
    );
    $fallidas++;
    echo "FALLO    " . $pendiente['public_id'] . " (intento " . ((int) $pendiente['intentos'] + 1) . ")\n";
}

echo "\nBorradas: {$borradas}. Fallidas: {$fallidas}. Pendientes en la cola: ";
echo (int) consultar('SELECT COUNT(*) AS total FROM imagenes_pendientes_borrado')->fetch_assoc()['total'];
echo "\n";
