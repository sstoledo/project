# CocoCars - Modelo Entidad-Relacion

**Proyecto:** tienda online de repuestos y servicios automotrices
**Base de datos:** MySQL 8 / MariaDB 10.4+
**Script:** `database/cococars.sql`
**Motor:** InnoDB, `utf8mb4_unicode_ci`

---

## 1. Alcance del modelo

El modelo cubre el negocio de CocoCars como **tienda online** con dos areas:

1. **Comercio electronico**: catalogo de repuestos, clientes, carrito de compra, pedidos, pagos y envios.
2. **Taller**: catalogo de servicios (con CRUD en el panel) y reserva de citas (modelado para una siguiente entrega).

El modelo **no** replica el ERP interno de la empresa (facturacion electronica SUNAT, ordenes de trabajo, lotes de inventario, planilla). Es una version reducida y orientada a la venta al publico, coherente con el sistema real.

---

## 2. Diagrama entidad-relacion

```mermaid
erDiagram
    USUARIOS ||--o{ DIRECCIONES : registra
    USUARIOS ||--o{ VEHICULOS : posee
    USUARIOS ||--o{ RESENAS : escribe
    USUARIOS |o--o{ PEDIDOS : realiza
    USUARIOS ||--o{ CITAS_TALLER : agenda

    CATEGORIAS ||--o{ CATEGORIAS : contiene
    CATEGORIAS ||--o{ PRODUCTOS : clasifica
    MARCAS ||--o{ PRODUCTOS : fabrica

    PRODUCTOS ||--o{ PRODUCTO_IMAGENES : muestra
    PRODUCTOS ||--o{ COMPATIBILIDADES : es_compatible
    PRODUCTOS ||--o{ RESENAS : recibe
    PRODUCTOS |o--o{ PEDIDO_DETALLE : aparece_en

    PEDIDOS ||--|{ PEDIDO_DETALLE : incluye
    PEDIDOS ||--o{ PAGOS : cobra
    PEDIDOS ||--o| ENVIOS : despacha

    SERVICIOS ||--o{ CITAS_TALLER : solicita
    VEHICULOS |o--o{ CITAS_TALLER : atiende

    USUARIOS {
        int id PK
        varchar nombres
        varchar apellidos
        varchar email UK
        varchar password_hash
        varchar telefono
        enum documento_tipo
        varchar documento_numero UK
        enum rol "cliente, almacen, admin, ventas, soporte, catalogo"
        tinyint activo
        timestamp created_at
    }

    DIRECCIONES {
        int id PK
        int usuario_id FK
        varchar alias
        varchar destinatario
        varchar telefono
        varchar departamento
        varchar provincia
        varchar distrito
        char ubigeo
        varchar direccion
        varchar referencia
        tinyint predeterminada
    }

    CATEGORIAS {
        int id PK
        int padre_id FK
        varchar nombre
        varchar slug UK
        varchar descripcion
        varchar icono
        smallint orden
        tinyint activo
    }

    MARCAS {
        int id PK
        varchar nombre
        varchar slug UK
        tinyint activo
    }

    PRODUCTOS {
        int id PK
        varchar sku UK
        varchar nombre
        varchar slug UK
        varchar descripcion_corta
        text descripcion
        decimal precio
        decimal precio_oferta
        int stock
        int categoria_id FK
        int marca_id FK
        varchar imagen
        varchar imagen_public_id
        tinyint destacado
        tinyint activo
    }

    PRODUCTO_IMAGENES {
        int id PK
        int producto_id FK
        varchar ruta
        varchar public_id
        smallint orden
    }

    COMPATIBILIDADES {
        int id PK
        int producto_id FK
        varchar marca_vehiculo
        varchar modelo_vehiculo
        smallint anio_desde
        smallint anio_hasta
    }

    VEHICULOS {
        int id PK
        int usuario_id FK
        varchar placa UK
        varchar marca
        varchar modelo
        smallint anio
        varchar color
    }

    PEDIDOS {
        int id PK
        varchar numero UK
        int usuario_id FK
        varchar cliente_nombre
        varchar cliente_email
        varchar cliente_telefono
        varchar cliente_documento
        varchar direccion_envio
        varchar distrito
        varchar referencia
        decimal subtotal
        decimal igv
        decimal costo_envio
        decimal total
        enum estado
        enum metodo_pago
        varchar notas
        timestamp created_at
    }

    PEDIDO_DETALLE {
        int id PK
        int pedido_id FK
        int producto_id FK
        varchar nombre_producto
        varchar sku
        decimal precio_unitario
        int cantidad
        decimal subtotal
    }

    PAGOS {
        int id PK
        int pedido_id FK
        enum metodo
        decimal monto
        varchar referencia
        enum estado
        datetime pagado_en
    }

    ENVIOS {
        int id PK
        int pedido_id FK
        varchar transportista
        varchar tracking
        enum estado
        date fecha_estimada
        datetime entregado_en
    }

    RESENAS {
        int id PK
        int producto_id FK
        int usuario_id FK
        tinyint calificacion
        text comentario
        enum estado
    }

    SERVICIOS {
        int id PK
        varchar codigo UK
        varchar nombre
        varchar descripcion
        decimal precio
        smallint duracion_min
        varchar icono
        tinyint activo
    }

    CITAS_TALLER {
        int id PK
        int usuario_id FK
        int vehiculo_id FK
        int servicio_id FK
        datetime fecha_hora
        enum estado
        varchar notas
    }
```

---

## 3. Diccionario de entidades

| # | Entidad | Proposito | Relaciones principales |
|---|---------|-----------|------------------------|
| 1 | `usuarios` | Clientes de la tienda y personal del equipo (admin, almacen, ventas, soporte, catalogo). Guarda credenciales y rol. | 1:N con `direcciones`, `vehiculos`, `resenas`, `pedidos`, `citas_taller` |
| 2 | `direcciones` | Libreta de direcciones de envio del cliente. | N:1 con `usuarios` |
| 3 | `categorias` | Arbol de categorias del catalogo (auto-referencia `padre_id`). | 1:N consigo misma y con `productos` |
| 4 | `marcas` | Fabricante del repuesto (Bosch, Mobil, NGK...). | 1:N con `productos` |
| 5 | `productos` | Repuesto o accesorio a la venta. Precio de lista y precio de oferta. | N:1 con `categorias` y `marcas`; 1:N con `producto_imagenes`, `compatibilidades`, `resenas` |
| 6 | `producto_imagenes` | Galeria del producto (una imagen principal y adicionales). Guarda el `public_id` de Cloudinary; `ruta` queda como respaldo local. | N:1 con `productos` |
| 7 | `compatibilidades` | Vehiculos (marca/modelo/rango de anios) que aceptan el repuesto. | N:1 con `productos` |
| 8 | `vehiculos` | "Mi garaje": autos registrados por el cliente para filtrar repuestos y agendar citas. | N:1 con `usuarios` |
| 9 | `pedidos` | Cabecera de la orden de compra, con datos del cliente congelados. | 1:N con `pedido_detalle`, `pagos`; 1:1 con `envios` |
| 10 | `pedido_detalle` | Lineas del pedido con precio y nombre congelados al momento de la venta. | N:1 con `pedidos` y `productos` |
| 11 | `pagos` | Registro del intento o confirmacion de pago. | N:1 con `pedidos` |
| 12 | `envios` | Despacho y seguimiento del pedido. | 1:1 con `pedidos` |
| 13 | `resenas` | Calificacion y comentario del cliente sobre un producto. | N:1 con `productos` y `usuarios` |
| 14 | `servicios` | Servicios del taller con precio y duracion estimada. | 1:N con `citas_taller` |
| 15 | `citas_taller` | Reserva de un servicio para un vehiculo en una fecha. | N:1 con `usuarios`, `vehiculos` y `servicios` |

> Nota: el esquema incluye ademas dos tablas de infraestructura que no son entidades de negocio
> y por eso no entran en el diagrama ni en el diccionario:
> `migraciones` (control de scripts aplicados) e `imagenes_pendientes_borrado`
> (cola de assets de Cloudinary que no se pudieron eliminar y deben reintentarse).

---

## 4. Reglas de negocio

1. **Un usuario tiene un solo rol**: `cliente`, `almacen`, `admin`, `ventas`, `soporte` o `catalogo`. El rol define el acceso al panel de administracion: cada pagina valida el permiso en el servidor y el menu se filtra con el mismo criterio.
2. **El correo y el documento son unicos** por usuario. La contrasena se guarda siempre con `password_hash()` (bcrypt), nunca en texto plano.
3. **Un pedido puede ser de invitado**: `pedidos.usuario_id` acepta `NULL` y los datos del comprador se copian en la cabecera (`cliente_nombre`, `cliente_email`, etc.).
4. **El precio de la linea se congela**: `pedido_detalle.precio_unitario` guarda el precio cobrado. Si el catalogo cambia despues, el pedido historico no se altera.
5. **Los precios incluyen IGV (18%)**: `pedidos.subtotal` es la suma de las lineas con IGV incluido, `pedidos.igv` es la porcion de impuesto contenida y `pedidos.total = subtotal + costo_envio`.
6. **El envio es gratis desde S/ 150.00**; por debajo se cobra una tarifa fija de S/ 12.00.
7. **El stock se descuenta al confirmar el pedido** y se devuelve si el pedido se cancela. La validacion de stock se hace dentro de una transaccion con `SELECT ... FOR UPDATE` para evitar sobreventa.
8. **Un producto puede ocultarse sin borrarse** (`activo = 0`). Nunca se elimina fisicamente porque aparece en pedidos historicos.
9. **Un pedido cancelado es terminal**: no puede volver a otro estado y su pago pendiente pasa a `rechazado`.
10. **Una resena por cliente y producto** (`UNIQUE producto_id, usuario_id`) y requiere aprobacion del administrador (`estado = 'aprobada'`) antes de publicarse.
11. **Un producto puede tener varias compatibilidades** de vehiculo; el cliente verifica marca, modelo y rango de anios antes de comprar.
12. **Una categoria puede tener subcategorias** (`padre_id`); filtrar por una categoria padre incluye sus hijas.
13. **El slug es unico** por producto y por categoria, y se usa en las URLs amigables (`producto.php?slug=...`).
14. **Cada pedido genera un registro de pago y uno de envio**, incluso si el pago queda pendiente de coordinacion.
15. **Las imagenes de producto viven en Cloudinary**: la base solo guarda el `public_id` y la URL se deriva con el cloud name. Al reemplazar o borrar una imagen se actualiza la base primero y recien despues se destruye el asset; si Cloudinary falla, el `public_id` queda en `imagenes_pendientes_borrado` para reintentar.
16. **No se borra un dato en uso**: una categoria con subcategorias o productos, una marca con productos o un servicio con citas no se elimina; se oculta o desactiva.
17. **El equipo se administra con roles de personal**: el alta desde el panel nunca crea un `cliente`, y ningun integrante puede cambiar su propio rol ni desactivar su propia cuenta.
18. **El arbol de categorias es de dos niveles**: una categoria con hijas no puede convertirse en subcategoria y un padre no puede ser su propio padre.

---

## 5. Decisiones de diseno

| Decision | Alternativa descartada | Motivo |
|----------|------------------------|--------|
| Datos del cliente copiados en `pedidos` | Solo `usuario_id` | Un pedido debe conservar los datos usados aunque el cliente edite su perfil o elimine su cuenta. |
| Precio y nombre congelados en `pedido_detalle` | Solo `producto_id` | Es la practica correcta en ventas: el historico no cambia si el catalogo cambia. |
| `pagos` y `envios` como tablas separadas | Campos dentro de `pedidos` | Permiten reintentos de pago y seguimiento de envio sin ensuciar la cabecera. |
| Carrito en `$_SESSION` | Tablas `carritos` / `carrito_detalle` | Menos tablas para un proyecto de curso; el pedido final si queda persistido. Se puede migrar a carrito persistente despues. |
| Soft delete (`activo = 0`) | `DELETE` fisico | Los pedidos historicos deben seguir mostrando los productos vendidos. |
| `compatibilidades` con texto libre | FK a una tabla de modelos de vehiculo | El catalogo de modelos es enorme; para el curso basta marca + modelo + rango de anios. |
| `citas_taller` modelada pero no implementada | Incluirla en esta entrega | El alcance acordado es tienda + login + panel admin. |
| Rol como `ENUM` en `usuarios` | Tabla `roles` + tabla puente | Son seis roles fijos por decision del curso; el `ENUM` evita dos tablas y un JOIN que no aportan nada aqui. |
| Migraciones en SQL + runner propio | Composer / herramienta externa | El proyecto es PHP puro; un runner de ~100 lineas registra lo aplicado sin agregar dependencias. |
| Imagenes en Cloudinary con solo `public_id` | Guardar la URL completa o los archivos en el servidor | La URL se deriva del cloud name y sobrevive a cambios de dominio o transformaciones; no se llena el disco del servidor y no hay SDK ni Composer. |
| Cola `imagenes_pendientes_borrado` | Ignorar el fallo o borrar antes de la base | Evita imagenes huerfanas cuando Cloudinary falla; el reintento es un script CLI y nunca deja el registro de la base apuntando a un asset ya borrado. |
| Staff solo con roles de personal | Permitir cualquier rol en el alta | Un `cliente` se registra desde la tienda con su propio flujo; mezclarlo con el alta de equipo confundiria permisos y validaciones. |
| Moderacion de resenas con tres estados | Publicar todo o solo eliminar | Aprobar/rechazar/volver a pendiente permite retirar una resena sin perder el registro y reincorporarla si se reconsidera. |

---

## 6. Relacion con el ERP Cocos

El ERP real de CocoCars (`cocos-back` / `cocos-web`) ya maneja los mismos conceptos con mas detalle. Este modelo los simplifica:

| ERP Cocos | Tienda CocoCars | Simplificacion |
|-----------|-----------------|----------------|
| `Client` + `Vehicle` | `usuarios` + `vehiculos` | El cliente de tienda es tambien usuario web. |
| `Product` + `Lot` + `StockMovement` | `productos.stock` | Se guarda solo la cantidad disponible, sin lotes ni kardex. |
| `Service` | `servicios` | Mismos campos basicos, sin ordenes de trabajo. |
| `WorkOrder` | `citas_taller` | La cita reemplaza la orden de trabajo completa. |
| Proforma / Boleta / CPE SUNAT | `pedidos` + `pagos` | Sin comprobante electronico; queda como pendiente para otra entrega. |
| Roles Admin/Reception/Mechanic/Warehouse | `cliente` / `almacen` / `admin` / `ventas` / `soporte` / `catalogo` | Seis roles, cada uno con un alcance acotado dentro del panel. |

---

## 7. Flujo de estados

**Pedido:** `pendiente` -> `pagado` -> `en_preparacion` -> `enviado` -> `entregado`
(`cancelado` es terminal y devuelve el stock).

**Pago:** `pendiente` -> `aprobado` | `rechazado`

**Envio:** `por_enviar` -> `en_transito` -> `entregado`

**Cita de taller:** `pendiente` -> `confirmada` -> `atendida` (`cancelada` en cualquier momento previo).

---

## 8. Como importar el modelo

```bash
mysql -u root -p < database/cococars.sql
```

El script elimina y recrea la base `cococars`, crea las 15 tablas de negocio mas las dos de
infraestructura (`migraciones` e `imagenes_pendientes_borrado`), y carga datos de demostracion
(7 usuarios: 1 administrador, 4 del equipo con un rol cada uno y 2 clientes; 14 productos,
16 categorias en dos niveles, 10 marcas, 4 servicios, compatibilidades, resenas y un pedido de
ejemplo). Las imagenes de producto usan Cloudinary: sin credenciales configuradas se muestran
los iconos de respaldo.

### 8.1 Migraciones sobre una base existente

`cococars.sql` es el esquema autoritativo para una base nueva. Para actualizar una base que ya
tiene datos se usa el runner, que aplica solo lo pendiente y lo registra en `migraciones`:

```bash
php database/migrar.php --estado   # ver aplicadas y pendientes
php database/migrar.php            # aplicar
```

La migracion `001_roles_y_equipo.sql` amplia el `ENUM` de `usuarios.rol` a los seis valores y
siembra un usuario de prueba por rol del equipo.

La migracion `002_imagenes_cloudinary.sql` agrega `productos.imagen_public_id`, agrega
`producto_imagenes.public_id`, vuelve nullable `producto_imagenes.ruta` y crea la cola
`imagenes_pendientes_borrado`.
