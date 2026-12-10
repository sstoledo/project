# CocoCars - Tienda online (PHP puro)

Proyecto de curso: tienda online de repuestos y servicios automotrices para **CocoCars**,
empresa de taller mecanico en Huacho. Hecho con **PHP 8 puro**, **MySQL** y **Bootstrap 5**,
sin frameworks ni Composer.

---

## 1. Que incluye esta entrega

| Area | Estado |
|------|--------|
| Modelo entidad-relacion (15 tablas de negocio + 2 de infraestructura) + script SQL con datos demo | Listo |
| Catalogo: inicio, tienda con filtros, detalle de producto | Listo |
| Carrito de compras en sesion | Listo |
| Checkout con transaccion, descuento de stock y numero de pedido | Listo |
| Login, registro de clientes y cierre de sesion | Listo |
| Panel admin: dashboard con KPIs, productos (CRUD), pedidos (estado) y clientes | Listo |
| Panel admin: CRUD de categorias, marcas y servicios del taller | Listo |
| Panel admin: moderacion de resenas (aprobar, rechazar, volver a pendiente) | Listo |
| Panel admin: equipo (alta de personal, cambio de rol y restablecer contrasena) | Listo |
| Productos: imagen principal en Cloudinary, galeria y compatibilidades | Listo (requiere credenciales de Cloudinary) |
| Reportes de negocio con graficas listas (Chart.js) y filtros por fecha | Listo |
| Citas de taller desde la web y area del cliente (libreta, garaje) | Pendiente (lado cliente) |
| PDF y facturacion electronica | Fuera de alcance |

---

## 2. Requisitos

- PHP 8.1 o superior con las extensiones `mysqli` y `mbstring`
- MySQL 8 / MariaDB 10.4 o superior (XAMPP, Laragon o servidor propio)
- Navegador moderno (Chrome, Firefox, Edge)

---

## 3. Instalacion

### 3.1 Con XAMPP / Laragon

1. Copia la carpeta del proyecto dentro de `htdocs` (XAMPP) o `www` (Laragon).
2. Enciende **Apache** y **MySQL**.
3. Copia la plantilla de configuracion y ajusta tus datos:

   ```bash
   cp .env.example .env
   ```

   El `.env` trae la conexion a MySQL y, si las tienes, las credenciales de
   Cloudinary. Con XAMPP lo habitual es `DB_PORT=3306` y `DB_PASS=` vacio.
4. Importa la base de datos:

   ```bash
   mysql -u root -p < database/cococars.sql
   ```

   O desde phpMyAdmin: *Importar* -> `database/cococars.sql`.

5. Abre `http://localhost/<carpeta-del-proyecto>/index.php`.

### 3.2 Con el servidor embebido de PHP

```bash
# 1. Crear el archivo de configuracion local
cp .env.example .env

# 2. Importar la base
mysql -u root -p < database/cococars.sql

# 3. Levantar el servidor
php -S localhost:8000 router.php

# 4. Abrir http://localhost:8000
```

El tercer argumento (`router.php`) es obligatorio: el servidor embebido sirve
cualquier archivo del disco, incluido `.env`; el router bloquea las peticiones
a `.env`, `.git` y a las carpetas `config/`, `database/`, `docs/`, `odd/` e
`includes/`. Con Apache esa proteccion la aplica `.htaccess`.

La conexion se toma de `.env`, asi que no hace falta exportar nada en la
terminal. Si defines `DB_PORT`, `DB_PASS` o las credenciales de Cloudinary como
variables de entorno reales, esas tienen prioridad sobre el archivo.

### 3.3 Migraciones

El esquema inicial ya viene completo en `database/cococars.sql`. Para una base **existente**
(por ejemplo la de una entrega anterior) los cambios se aplican con el ejecutor de migraciones,
que no necesita Composer:

```bash
# Ver que falta aplicar y que ya esta aplicado
php database/migrar.php --estado

# Aplicar las migraciones pendientes en orden
php database/migrar.php
```

El runner crea la tabla `migraciones`, ejecuta cada archivo `.sql` de `database/migraciones/`
sentencia por sentencia y lo registra solo cuando todas terminaron bien. Una base creada
desde cero con `cococars.sql` ya trae esas migraciones marcadas como aplicadas.

### 3.4 Imagenes en Cloudinary (opcional)

La imagen principal del producto y la galeria se guardan en **Cloudinary**: en la base de datos
solo se persiste el `public_id` y la URL se deriva con el cloud name. Para habilitarlo completa
estas tres variables en el archivo `.env`:

```dotenv
CLOUDINARY_CLOUD_NAME="tu-cloud"
CLOUDINARY_API_KEY="tu-api-key"
CLOUDINARY_API_SECRET="tu-api-secret"
```

Se obtienen en la consola de Cloudinary (*Settings* -> *API Keys*). Tambien se aceptan como
variables de entorno reales (`export ...`), que tienen prioridad sobre el archivo.

La subida y el borrado usan la API REST de Cloudinary con `cURL` y firma del lado del servidor,
sin SDK ni Composer. Si las credenciales no estan definidas, la tienda y el panel siguen
funcionando: las pantallas de imagenes muestran un aviso y el formulario de producto permite
indicar una ruta local como respaldo. Cuando Cloudinary falla al borrar una imagen (por ejemplo
al reemplazarla), el `public_id` queda en la cola `imagenes_pendientes_borrado` y se puede
reintentar desde la terminal:

```bash
php database/reintentar-borrados.php
php database/reintentar-borrados.php --limite=50
```

Se aceptan imagenes JPG, PNG, WEBP o GIF de hasta 5 MB y al menos 100 x 100 pixeles.

---

## 4. Cuentas de prueba

Todas usan la contrasena `cococars123`.

| Rol | Correo | Acceso |
|-----|--------|--------|
| Administrador | `admin@cococars.pe` | Panel completo: dashboard, catalogo, pedidos, clientes, resenas, reportes y equipo |
| Almacen | `almacen@cococars.pe` | Dashboard, productos y pedidos |
| Ventas | `ventas@cococars.pe` | Dashboard, pedidos, clientes y reportes |
| Soporte | `soporte@cococars.pe` | Dashboard, clientes y resenas |
| Catalogo | `catalogo@cococars.pe` | Dashboard, productos, categorias y marcas |
| Cliente | `luis.ramirez@example.com` | Tienda, carrito y pedidos propios |
| Cliente | `maria.paredes@example.com` | Tienda, carrito y pedidos propios |

El personal entra directo al panel (`admin/index.php`); el cliente vuelve a la tienda.
El menu del panel se arma segun el rol y cada pagina valida el permiso en el servidor.

---

## 5. Estructura del proyecto

```
project/
├── .env.example               # plantilla de configuracion (copiar como .env)
├── .htaccess                  # bloquea .env y carpetas internas en Apache
├── router.php                 # hace lo mismo con el servidor embebido de PHP
├── acciones/
│   └── carrito.php            # agregar / actualizar / quitar / vaciar
├── admin/
│   ├── index.php              # dashboard con KPIs y paneles por rol
│   ├── productos.php          # listado y publicacion de productos
│   ├── producto-form.php      # formulario crear / editar (imagen, galeria, compat.)
│   ├── producto-guardar.php   # validacion, subida a Cloudinary y escritura
│   ├── producto-imagenes.php  # galeria del producto
│   ├── producto-imagen-guardar.php # subir, ordenar y eliminar imagenes
│   ├── producto-compatibilidades.php # vehiculos compatibles
│   ├── producto-compatibilidad-guardar.php
│   ├── categorias.php         # arbol de categorias (padre / hija)
│   ├── categoria-form.php
│   ├── categoria-guardar.php
│   ├── marcas.php             # marcas del catalogo
│   ├── marca-form.php
│   ├── marca-guardar.php
│   ├── servicios.php          # servicios del taller
│   ├── servicio-form.php
│   ├── servicio-guardar.php
│   ├── resenas.php            # moderacion de resenas
│   ├── resena-estado.php
│   ├── pedidos.php            # listado de pedidos
│   ├── pedido-detalle.php     # detalle y cambio de estado
│   ├── pedido-estado.php      # actualiza pedido, pago, envio y stock
│   ├── clientes.php           # clientes registrados y su historial
│   ├── reportes.php           # graficas de venta con Chart.js
│   ├── usuarios.php           # equipo: usuarios y roles
│   ├── usuario-form.php       # alta de personal
│   ├── usuario-guardar.php
│   ├── usuario-password.php   # restablecer contrasena
│   └── usuario-rol.php        # cambia rol y acceso (solo admin)
├── assets/
│   └── css/estilos.css        # identidad visual de la tienda
├── auth/
│   ├── login.php
│   ├── procesar-login.php
│   ├── registro.php
│   ├── procesar-registro.php
│   └── logout.php
├── config/
│   ├── config.php             # constantes del sitio (IGV, envio, contacto)
│   ├── env.php                # lector del archivo .env (sin dependencias)
│   ├── conexion.php           # conexion mysqli
│   └── cloudinary.php         # subida y borrado de imagenes (API REST + cURL)
├── database/
│   ├── cococars.sql           # modelo completo + datos demo
│   ├── migrar.php             # ejecutor de migraciones (CLI)
│   ├── reintentar-borrados.php # reintenta borrados pendientes en Cloudinary
│   └── migraciones/
│       ├── 001_roles_y_equipo.sql        # roles del equipo + usuarios de prueba
│       └── 002_imagenes_cloudinary.sql   # public_id y cola de borrados
├── docs/
│   └── modelo-entidad-relacion.md
├── includes/
│   ├── funciones.php          # helpers: formato, carrito, CSRF, sesion
│   ├── head.php               # <head> comun
│   ├── header.php             # barra de navegacion
│   ├── footer.php             # pie de pagina
│   ├── producto-card.php      # tarjeta de producto reutilizable
│   ├── admin-head.php         # layout del panel
│   └── admin-foot.php
├── index.php                  # inicio
├── tienda.php                 # catalogo con filtros y paginacion
├── producto.php               # detalle, compatibilidad y resenas
├── carrito.php                # carrito
├── checkout.php               # datos de entrega y confirmacion
└── pedido.php                 # comprobante del pedido
```

---

## 6. Flujo de compra

1. El cliente navega el catalogo (`tienda.php`) y agrega productos al carrito.
2. En `carrito.php` ajusta cantidades; el carrito vive en `$_SESSION`.
3. En `checkout.php` completa sus datos de entrega y elige metodo de pago.
4. Al confirmar, se ejecuta una **transaccion** que:
   - bloquea los productos con `SELECT ... FOR UPDATE`,
   - valida stock,
   - registra `pedidos` + `pedido_detalle`,
   - descuenta stock,
   - crea `pagos` (pendiente) y `envios` (por enviar),
   - genera el numero `PED-000001`.
5. El cliente ve la confirmacion en `pedido.php`.

---

## 7. Seguridad implementada

- **Sentencias preparadas** en todas las consultas con datos del usuario.
- **Escape de salida** con `htmlspecialchars()` en cada variable impresa.
- **Token CSRF** en todos los formularios POST.
- **Contrasenas** con `password_hash()` / `password_verify()` (bcrypt).
- **Control de acceso por rol** con `requiere_personal()` y `requiere_roles()`: cada pagina del panel valida en el servidor el rol antes de mostrar datos. **Dashboard principal (`admin/index.php`): ahora exige rol `admin` exclusivo**, por lo que solo el administrador ve el dashboard; los otros roles son redirigidos a la tienda con un aviso. Los demas paneles (productos, categorias, marcas, etc.) tienen su propria validacion segun la matriz de permisos 26/26.
- **Subida de imagenes validada** antes de enviarla: tamano (5 MB), tipo real con `getimagesize()` (JPG/PNG/WEBP/GIF) y medidas minimas de 100 x 100 pixeles; la firma de Cloudinary se calcula en el servidor y el API secret nunca llega al navegador; **adicionalmente, el formulario de producto debe tener el atributo `enctype="multipart/form-data"` para que los archivos sean enviados al servidor** (este atributo estaba ausente y causaba que el upload quedara silenciosamente sin guardar la imagen).
- **Borrado de imagenes sin huerfanos**: el registro se actualiza en la base primero y recien despues se destruye el asset anterior; si la base falla se elimina la imagen recien subida, y si Cloudinary falla el `public_id` queda en una cola de reintento.
- **Reglas de borrado que protegen el historico**: no se puede eliminar una categoria con subcategorias o productos, una marca con productos, ni un servicio con citas; en su lugar se ocultan o desactivan.
- **Alta de equipo restringida**: el administrador solo crea roles de personal (nunca `cliente`), y nadie puede cambiar su propio rol ni desactivar su propia cuenta desde el panel.
- **Regeneracion de ID de sesion** al iniciar y cerrar sesion.
- **Credenciales fuera del codigo**: la conexion y las claves de Cloudinary viven en `.env`, que no se entrega; `.htaccess` lo bloquea con Apache y `router.php` con el servidor embebido, junto con las carpetas `config/`, `database/`, `docs/`, `odd/` e `includes/`.
- Cookies de sesion con `HttpOnly` y `SameSite=Lax`.

---

## 8. Notas para la sustentacion

- Los precios se guardan **con IGV incluido**; el IGV se desglosa solo para mostrarlo.
- El carrito esta en sesion, por eso no aparece como tabla en el modelo.
- Los reportes (`admin/reportes.php`) dibujan las graficas al abrir la pagina con **Chart.js** desde CDN: no hay que exportar nada ni preparar tablas. Esa pagina necesita conexion a internet para cargar la libreria.
- El control de acceso es **por rol en el servidor**, no solo visual: aunque alguien escriba la URL de una seccion a la que no tiene permiso, la pagina lo devuelve al dashboard.
- La contrasena de todas las cuentas de prueba es `cococars123`; las cuentas del equipo existen para probar los permisos de cada rol.
- Un pedido cancelado devuelve el stock automaticamente.
- Un producto nunca se borra: se oculta (`activo = 0`) para no romper el historico.
- La imagen principal y la galeria viven en **Cloudinary**; la base solo guarda el `public_id`. Sin credenciales configuradas todo funciona igual salvo la subida de imagenes.
- Categorias, marcas y servicios se administran desde el panel con reglas que impiden borrar datos en uso; las resenas se publican solo tras aprobarlas en **Resenas**.
- La moderacion de resenas arranca en la pestana **Pendientes**; las resenas demo ya vienen aprobadas, por eso esa vista puede aparecer vacia.
- El modelo es una version reducida del ERP real de la empresa (`cocos-back` / `cocos-web`),
  que maneja lotes, ordenes de trabajo y facturacion electronica SUNAT.
