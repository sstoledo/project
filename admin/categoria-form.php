<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'catalogo']);

$id = (int) ($_GET['id'] ?? 0);
$padreSugerido = (int) ($_GET['padre'] ?? 0);
$categoria = null;

if ($id > 0) {
    $categoria = consultar('SELECT * FROM categorias WHERE id = ?', [$id])->fetch_assoc();

    if ($categoria === null) {
        flash('danger', 'La categoria no existe.');
        redirigir('categorias.php');
    }
}

// Datos de un intento anterior con errores de validacion.
$repost = $_SESSION['form_categoria'] ?? null;
unset($_SESSION['form_categoria']);

$valores = $repost ?? $categoria ?? [
    'nombre' => '',
    'padre_id' => $padreSugerido > 0 ? $padreSugerido : '',
    'descripcion' => '',
    'icono' => 'fa-box',
    'orden' => 0,
    'activo' => 1,
];

// Categorias que pueden ser padre: solo raices (dos niveles) y nunca ella misma.
$padres = consultar(
    'SELECT id, nombre FROM categorias WHERE padre_id IS NULL AND id <> ? ORDER BY orden, nombre',
    [$id]
)->fetch_all(MYSQLI_ASSOC);

$hijas = $id > 0
    ? (int) consultar('SELECT COUNT(*) AS total FROM categorias WHERE padre_id = ?', [$id])->fetch_assoc()['total']
    : 0;

$iconosSugeridos = [
    'fa-box', 'fa-oil-can', 'fa-circle-stop', 'fa-filter', 'fa-car-side',
    'fa-car-battery', 'fa-screwdriver-wrench', 'fa-life-ring', 'fa-flask',
    'fa-compact-disc', 'fa-wind', 'fa-lightbulb', 'fa-tools', 'fa-gears',
];

$titulo = $categoria === null ? 'Nueva categoria' : 'Editar categoria';
$adminActivo = 'categorias';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1><?= $categoria === null ? 'Nueva categoria' : 'Editar categoria' ?></h1>
        <p class="text-muted mb-0">
            <?= $categoria === null ? 'Define si es principal o subcategoria de otra.' : 'Slug actual: ' . e($categoria['slug']) ?>
        </p>
    </div>
    <a class="btn-outline-coco" href="categorias.php">
        <i class="fa-solid fa-arrow-left"></i> Volver
    </a>
</div>

<form action="categoria-guardar.php" method="POST" class="row g-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int) ($categoria['id'] ?? 0) ?>">

    <div class="col-lg-8">
        <div class="admin-card">
            <div class="head">Datos de la categoria</div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="nombre">Nombre *</label>
                        <input class="form-control" type="text" id="nombre" name="nombre" maxlength="80"
                               value="<?= e($valores['nombre']) ?>" required>
                        <div class="form-text">El slug de la URL se genera solo a partir del nombre.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="orden">Orden</label>
                        <input class="form-control" type="number" min="0" max="999" id="orden" name="orden"
                               value="<?= e((string) $valores['orden']) ?>">
                        <div class="form-text">Menor numero aparece primero.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="descripcion">Descripcion</label>
                        <input class="form-control" type="text" id="descripcion" name="descripcion" maxlength="200"
                               value="<?= e($valores['descripcion'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="icono">Icono (Font Awesome)</label>
                        <input class="form-control" type="text" id="icono" name="icono" maxlength="50"
                               list="iconos-sugeridos" value="<?= e($valores['icono']) ?>"
                               placeholder="fa-box">
                        <datalist id="iconos-sugeridos">
                            <?php foreach ($iconosSugeridos as $icono): ?>
                                <option value="<?= e($icono) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                        <div class="form-text">Se muestra en la tienda junto al nombre.</div>
                    </div>

                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"
                                <?= (int) $valores['activo'] === 1 ? 'checked' : '' ?>>
                            <label class="form-check-label" for="activo">Visible en la tienda</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="admin-card mb-4">
            <div class="head">Ubicacion en el arbol</div>
            <div class="p-4">
                <?php if ($hijas > 0): ?>
                    <div class="alert alert-warning small mb-3">
                        Esta categoria tiene <?= $hijas ?> subcategoria<?= $hijas === 1 ? '' : 's' ?>.
                        No puede convertirse en subcategoria de otra.
                    </div>
                    <input type="hidden" name="padre_id" value="">
                    <p class="mb-0 text-muted small">Se mantiene como categoria principal.</p>
                <?php else: ?>
                    <label class="form-label" for="padre_id">Categoria padre</label>
                    <select class="form-select" id="padre_id" name="padre_id">
                        <option value="">Sin padre (categoria principal)</option>
                        <?php foreach ($padres as $padre): ?>
                            <option value="<?= (int) $padre['id'] ?>"
                                <?= (int) ($valores['padre_id'] ?? 0) === (int) $padre['id'] ? 'selected' : '' ?>>
                                <?= e($padre['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Solo hay dos niveles: una subcategoria no puede tener hijas.</div>
                <?php endif; ?>
            </div>
        </div>

        <button class="btn-coco w-100" type="submit">
            <i class="fa-solid fa-floppy-disk"></i> Guardar categoria
        </button>
    </div>
</form>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
