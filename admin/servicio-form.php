<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin']);

$id = (int) ($_GET['id'] ?? 0);
$servicio = null;

if ($id > 0) {
    $servicio = consultar('SELECT * FROM servicios WHERE id = ?', [$id])->fetch_assoc();

    if ($servicio === null) {
        flash('danger', 'El servicio no existe.');
        redirigir('servicios.php');
    }
}

$repost = $_SESSION['form_servicio'] ?? null;
unset($_SESSION['form_servicio']);

$valores = $repost ?? $servicio ?? [
    'codigo' => '',
    'nombre' => '',
    'descripcion' => '',
    'precio' => '',
    'duracion_min' => 60,
    'icono' => 'fa-wrench',
    'activo' => 1,
];

$iconosSugeridos = [
    'fa-wrench', 'fa-oil-can', 'fa-gauge-high', 'fa-laptop-medical',
    'fa-circle-stop', 'fa-car-side', 'fa-car-battery', 'fa-spray-can-sparkles',
    'fa-snowflake', 'fa-tachometer-alt', 'fa-tools', 'fa-gears',
];

$titulo = $servicio === null ? 'Nuevo servicio' : 'Editar servicio';
$adminActivo = 'servicios';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1><?= $servicio === null ? 'Nuevo servicio' : 'Editar servicio' ?></h1>
        <p class="text-muted mb-0">
            <?= $servicio === null ? 'Agrega un servicio al catalogo del taller.' : 'Codigo ' . e($servicio['codigo']) ?>
        </p>
    </div>
    <a class="btn-outline-coco" href="servicios.php">
        <i class="fa-solid fa-arrow-left"></i> Volver
    </a>
</div>

<form action="servicio-guardar.php" method="POST" class="row g-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int) ($servicio['id'] ?? 0) ?>">

    <div class="col-lg-8">
        <div class="admin-card mb-4">
            <div class="head">Datos del servicio</div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="codigo">Codigo</label>
                        <input class="form-control" type="text" id="codigo" name="codigo" maxlength="20"
                               value="<?= e($valores['codigo']) ?>" placeholder="SRV-005">
                        <div class="form-text">Si queda vacio se genera SRV-00N.</div>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label" for="nombre">Nombre *</label>
                        <input class="form-control" type="text" id="nombre" name="nombre" maxlength="120"
                               value="<?= e($valores['nombre']) ?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="descripcion">Descripcion</label>
                        <input class="form-control" type="text" id="descripcion" name="descripcion" maxlength="300"
                               value="<?= e($valores['descripcion'] ?? '') ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="head">Precio y duracion</div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="precio">Precio (S/) *</label>
                        <input class="form-control" type="number" step="0.01" min="0" id="precio" name="precio"
                               value="<?= e($valores['precio']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="duracion_min">Duracion (minutos) *</label>
                        <input class="form-control" type="number" min="5" max="600" step="5" id="duracion_min"
                               name="duracion_min" value="<?= e((string) $valores['duracion_min']) ?>" required>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card mb-4">
            <div class="head">Presentacion</div>
            <div class="p-4">
                <div class="mb-3">
                    <label class="form-label" for="icono">Icono (Font Awesome)</label>
                    <input class="form-control" type="text" id="icono" name="icono" maxlength="50"
                           list="iconos-sugeridos" value="<?= e($valores['icono']) ?>" placeholder="fa-wrench">
                    <datalist id="iconos-sugeridos">
                        <?php foreach ($iconosSugeridos as $icono): ?>
                            <option value="<?= e($icono) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"
                        <?= (int) $valores['activo'] === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="activo">Visible en la tienda</label>
                </div>
            </div>
        </div>

        <button class="btn-coco w-100" type="submit">
            <i class="fa-solid fa-floppy-disk"></i> Guardar servicio
        </button>
    </div>
</form>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
