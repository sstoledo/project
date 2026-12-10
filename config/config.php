<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuracion general de la tienda
|--------------------------------------------------------------------------
| Valores que se usan en toda la aplicacion. Cambiar aqui y no en las vistas.
|
| Primero se cargan las variables del archivo `.env` (si existe), para que
| conexion.php y cloudinary.php encuentren credenciales sin exportarlas en
| la terminal.
*/

require_once __DIR__ . '/env.php';

const SITIO_NOMBRE       = 'CocoCars';
const SITIO_LEMA         = 'Repuestos originales y servicio de taller para tu auto';
const SITIO_TELEFONO     = '(01) 555-1234';
const SITIO_WHATSAPP     = '51943112233';
const SITIO_EMAIL        = 'ventas@cococars.pe';
const SITIO_DIRECCION    = 'Av. Centenario 1450, Huacho - Lima';
const SITIO_HORARIO      = 'Lun a Sab de 8:00 a 18:00';

const MONEDA             = 'S/';
const IGV_TASA           = 0.18;      // 18% en Peru
const COSTO_ENVIO        = 12.00;     // soles
const ENVIO_GRATIS_DESDE = 150.00;    // soles

const PRODUCTOS_POR_PAGINA = 9;
