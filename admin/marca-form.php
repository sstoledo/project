<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';
requiere_roles(['admin', 'catalogo']);

$id = (int) ($_GET['id'] ?? 0);
$marca = null;

if ($id > 0) {
    $marca = consultar('SELECT * FROM marcas WHERE id = ?', [$id])->fetch_assoc();

    if ($marca === null) {
        flash('danger', 'La marca no existe.');
        redirigir('marcas.php');
    }
}

$repost = $_SESSION['form_marca'] ?? null;
unset($_SESSION['form_marca']);

$valores = $repost ?? $marca ?? ['nombre' => '', 'activo' => 1];

$titulo = $marca === null ? 'Nueva marca' : 'Editar marca';
$adminActivo = 'marcas';

include __DIR__ . '/../includes/admin-head.php';
?>

<div class="admin-title">
    <div>
        <h1><?= $marca === null ? 'Nueva marca' : 'Editar marca' ?></h1>
        <p class="text-muted mb-0">
            <?= $marca === null ? 'Agrega un fabricante al catalogo.' : 'Slug actual: ' . e($marca['slug']) ?>
        </p>
    </div>
    <a class="btn-outline-coco" href="marcas.php">
        <i class="fa-solid fa-arrow-left"></i> Volver
    </a>
</div>

<form action="marca-guardar.php" method="POST" class="row g-4">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int) ($marca['id'] ?? 0) ?>">

    <div class="col-lg-8">
        <div class="admin-card">
            <div class="head">Datos de la marca</div>
            <div class="p-4">
                <div class="mb-3">
                    <label class="form-label" for="nombre">Nombre *</label>
                    <input class="form-control" type="text" id="nombre" name="nombre" maxlength="60"
                           value="<?= e($valores['nombre']) ?>" required>
                    <div class="form-text">El slug se genera solo a partir del nombre.</div>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1"
                        <?= (int) $valores['activo'] === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label" for="activo">Visible en la tienda</label>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <button class="btn-coco w-100" type="submit">
            <i class="fa-solid fa-floppy-disk"></i> Guardar marca
        </button>
    </div>
</form>

<?php include __DIR__ . '/../includes/admin-foot.php'; ?>
