<?php
/**
 * Cabecera HTML comun a las paginas de la tienda.
 * Espera $titulo y, si la pagina vive en una subcarpeta, $raiz (ej. '../').
 */
$raiz = $raiz ?? '';
$tituloPagina = isset($titulo) ? $titulo . ' | ' . SITIO_NOMBRE : SITIO_NOMBRE . ' - ' . SITIO_LEMA;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloPagina) ?></title>
    <meta name="description" content="<?= e(SITIO_LEMA) ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="<?= e($raiz) ?>assets/css/estilos.css" rel="stylesheet">
</head>
<body>
