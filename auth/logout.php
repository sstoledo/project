<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/funciones.php';

unset($_SESSION['usuario_id']);
session_regenerate_id(true);

flash('success', 'Cerraste sesion correctamente.');
redirigir('../index.php');
