-- =====================================================================
-- CocoCars - Tienda online de repuestos y servicios automotrices
-- Modelo de datos (MySQL 8 / MariaDB 10.4+)
-- =====================================================================
-- Importar con:  mysql -u root -p < database/cococars.sql
-- El script es idempotente: borra y vuelve a crear la base de datos.
-- =====================================================================

DROP DATABASE IF EXISTS cococars;
CREATE DATABASE cococars
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE cococars;

-- ---------------------------------------------------------------------
-- 1. usuarios: clientes de la tienda y personal de CocoCars
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombres          VARCHAR(80)  NOT NULL,
    apellidos        VARCHAR(80)  NOT NULL,
    email            VARCHAR(120) NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    telefono         VARCHAR(15)  NULL,
    documento_tipo   ENUM('DNI','RUC','CE') NOT NULL DEFAULT 'DNI',
    documento_numero VARCHAR(11)  NULL,
    rol              ENUM('cliente','almacen','admin','ventas','soporte','catalogo') NOT NULL DEFAULT 'cliente',
    activo           TINYINT(1)   NOT NULL DEFAULT 1,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_email (email),
    UNIQUE KEY uq_usuarios_documento (documento_numero)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. direcciones: libreta de direcciones de envio (1 usuario : N)
-- ---------------------------------------------------------------------
CREATE TABLE direcciones (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id     INT UNSIGNED NOT NULL,
    alias          VARCHAR(40)  NOT NULL DEFAULT 'Casa',
    destinatario   VARCHAR(120) NOT NULL,
    telefono       VARCHAR(15)  NOT NULL,
    departamento   VARCHAR(60)  NOT NULL,
    provincia      VARCHAR(60)  NOT NULL,
    distrito       VARCHAR(60)  NOT NULL,
    ubigeo         CHAR(6)      NULL,
    direccion      VARCHAR(200) NOT NULL,
    referencia     VARCHAR(200) NULL,
    predeterminada TINYINT(1)   NOT NULL DEFAULT 0,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_direcciones_usuario (usuario_id),
    CONSTRAINT fk_direcciones_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. categorias: arbol de categorias (auto-referencia padre_id)
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    padre_id    INT UNSIGNED NULL,
    nombre      VARCHAR(80) NOT NULL,
    slug        VARCHAR(90) NOT NULL,
    descripcion VARCHAR(200) NULL,
    icono       VARCHAR(50) NOT NULL DEFAULT 'fa-box',
    orden       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    activo      TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_categorias_slug (slug),
    KEY idx_categorias_padre (padre_id),
    CONSTRAINT fk_categorias_padre
        FOREIGN KEY (padre_id) REFERENCES categorias (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. marcas: fabricantes de repuestos
-- ---------------------------------------------------------------------
CREATE TABLE marcas (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL,
    slug   VARCHAR(70) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_marcas_slug (slug)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. productos: catalogo de repuestos y accesorios
-- ---------------------------------------------------------------------
CREATE TABLE productos (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku              VARCHAR(40)  NOT NULL,
    nombre           VARCHAR(160) NOT NULL,
    slug             VARCHAR(180) NOT NULL,
    descripcion_corta VARCHAR(200) NULL,
    descripcion      TEXT         NULL,
    precio           DECIMAL(10,2) NOT NULL,
    precio_oferta    DECIMAL(10,2) NULL,
    stock            INT UNSIGNED NOT NULL DEFAULT 0,
    categoria_id     INT UNSIGNED NOT NULL,
    marca_id         INT UNSIGNED NULL,
    imagen           VARCHAR(255) NULL,
    imagen_public_id VARCHAR(255) NULL,
    destacado        TINYINT(1)   NOT NULL DEFAULT 0,
    activo           TINYINT(1)   NOT NULL DEFAULT 1,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_productos_sku (sku),
    UNIQUE KEY uq_productos_slug (slug),
    KEY idx_productos_categoria (categoria_id),
    KEY idx_productos_marca (marca_id),
    KEY idx_productos_precio (precio),
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias (id),
    CONSTRAINT fk_productos_marca
        FOREIGN KEY (marca_id) REFERENCES marcas (id) ON DELETE SET NULL,
    CONSTRAINT ck_productos_precios CHECK (precio >= 0 AND (precio_oferta IS NULL OR precio_oferta >= 0))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. producto_imagenes: galeria del producto (1 producto : N imagenes)
-- ---------------------------------------------------------------------
CREATE TABLE producto_imagenes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id INT UNSIGNED NOT NULL,
    ruta        VARCHAR(255) NULL,
    public_id   VARCHAR(255) NULL,
    orden       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_imagenes_producto (producto_id),
    CONSTRAINT fk_imagenes_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. compatibilidades: que vehiculos aceptan cada repuesto
-- ---------------------------------------------------------------------
CREATE TABLE compatibilidades (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id     INT UNSIGNED NOT NULL,
    marca_vehiculo  VARCHAR(60) NOT NULL,
    modelo_vehiculo VARCHAR(60) NOT NULL,
    anio_desde      SMALLINT UNSIGNED NOT NULL,
    anio_hasta      SMALLINT UNSIGNED NOT NULL,
    KEY idx_compat_producto (producto_id),
    KEY idx_compat_vehiculo (marca_vehiculo, modelo_vehiculo),
    CONSTRAINT fk_compat_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. vehiculos: "mi garaje", autos registrados por el cliente
-- ---------------------------------------------------------------------
CREATE TABLE vehiculos (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    placa      VARCHAR(10)  NOT NULL,
    marca      VARCHAR(60)  NOT NULL,
    modelo     VARCHAR(60)  NOT NULL,
    anio       SMALLINT UNSIGNED NULL,
    color      VARCHAR(30)  NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_vehiculos_placa (placa),
    KEY idx_vehiculos_usuario (usuario_id),
    CONSTRAINT fk_vehiculos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. pedidos: cabecera de la orden de compra
-- ---------------------------------------------------------------------
CREATE TABLE pedidos (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero           VARCHAR(20)  NOT NULL,
    usuario_id       INT UNSIGNED NULL,           -- NULL = compra como invitado
    cliente_nombre   VARCHAR(160) NOT NULL,
    cliente_email    VARCHAR(120) NOT NULL,
    cliente_telefono VARCHAR(15)  NOT NULL,
    cliente_documento VARCHAR(11) NULL,
    direccion_envio  VARCHAR(200) NOT NULL,
    distrito         VARCHAR(60)  NOT NULL,
    referencia       VARCHAR(200) NULL,
    subtotal         DECIMAL(10,2) NOT NULL,
    igv              DECIMAL(10,2) NOT NULL,
    costo_envio      DECIMAL(10,2) NOT NULL DEFAULT 0,
    total            DECIMAL(10,2) NOT NULL,
    estado           ENUM('pendiente','pagado','en_preparacion','enviado','entregado','cancelado')
                     NOT NULL DEFAULT 'pendiente',
    metodo_pago      ENUM('efectivo','transferencia','yape','plin','tarjeta') NOT NULL,
    notas            VARCHAR(300) NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pedidos_numero (numero),
    KEY idx_pedidos_usuario (usuario_id),
    KEY idx_pedidos_estado (estado),
    KEY idx_pedidos_fecha (created_at),
    CONSTRAINT fk_pedidos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. pedido_detalle: lineas del pedido (precio congelado al momento)
-- ---------------------------------------------------------------------
CREATE TABLE pedido_detalle (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id       INT UNSIGNED NOT NULL,
    producto_id     INT UNSIGNED NULL,
    nombre_producto VARCHAR(160) NOT NULL,
    sku             VARCHAR(40)  NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    cantidad        INT UNSIGNED NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    KEY idx_detalle_pedido (pedido_id),
    KEY idx_detalle_producto (producto_id),
    CONSTRAINT fk_detalle_pedido
        FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE SET NULL,
    CONSTRAINT ck_detalle_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. pagos: intentos/registros de pago de un pedido
-- ---------------------------------------------------------------------
CREATE TABLE pagos (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id  INT UNSIGNED NOT NULL,
    metodo     ENUM('efectivo','transferencia','yape','plin','tarjeta') NOT NULL,
    monto      DECIMAL(10,2) NOT NULL,
    referencia VARCHAR(100) NULL,
    estado     ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
    pagado_en  DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pagos_pedido (pedido_id),
    CONSTRAINT fk_pagos_pedido
        FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. envios: despacho y seguimiento del pedido (1 pedido : 1 envio)
-- ---------------------------------------------------------------------
CREATE TABLE envios (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id      INT UNSIGNED NOT NULL,
    transportista  VARCHAR(80) NULL,
    tracking       VARCHAR(80) NULL,
    estado         ENUM('por_enviar','en_transito','entregado') NOT NULL DEFAULT 'por_enviar',
    fecha_estimada DATE NULL,
    entregado_en   DATETIME NULL,
    UNIQUE KEY uq_envios_pedido (pedido_id),
    CONSTRAINT fk_envios_pedido
        FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. resenas: opiniones de clientes sobre productos
-- ---------------------------------------------------------------------
CREATE TABLE resenas (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id   INT UNSIGNED NOT NULL,
    usuario_id    INT UNSIGNED NOT NULL,
    calificacion  TINYINT UNSIGNED NOT NULL,
    comentario    TEXT NULL,
    estado        ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_resenas_producto_usuario (producto_id, usuario_id),
    KEY idx_resenas_producto (producto_id),
    CONSTRAINT fk_resenas_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE,
    CONSTRAINT fk_resenas_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT ck_resenas_calificacion CHECK (calificacion BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 14. servicios: catalogo de servicios de taller
-- ---------------------------------------------------------------------
CREATE TABLE servicios (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo       VARCHAR(20)  NOT NULL,
    nombre       VARCHAR(120) NOT NULL,
    descripcion  VARCHAR(300) NULL,
    precio       DECIMAL(10,2) NOT NULL,
    duracion_min SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    icono        VARCHAR(50) NOT NULL DEFAULT 'fa-wrench',
    activo       TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_servicios_codigo (codigo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 15. citas_taller: reservas de servicio para un vehiculo
-- ---------------------------------------------------------------------
CREATE TABLE citas_taller (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    vehiculo_id INT UNSIGNED NULL,
    servicio_id INT UNSIGNED NOT NULL,
    fecha_hora DATETIME NOT NULL,
    estado     ENUM('pendiente','confirmada','atendida','cancelada') NOT NULL DEFAULT 'pendiente',
    notas      VARCHAR(300) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_citas_fecha (fecha_hora),
    KEY idx_citas_servicio (servicio_id),
    CONSTRAINT fk_citas_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
    CONSTRAINT fk_citas_vehiculo
        FOREIGN KEY (vehiculo_id) REFERENCES vehiculos (id) ON DELETE SET NULL,
    CONSTRAINT fk_citas_servicio
        FOREIGN KEY (servicio_id) REFERENCES servicios (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 16. migraciones: control interno de scripts aplicados (infraestructura)
-- ---------------------------------------------------------------------
CREATE TABLE migraciones (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    archivo     VARCHAR(160) NOT NULL,
    ejecutado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_migraciones_archivo (archivo)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 17. imagenes_pendientes_borrado: cola de borrados en Cloudinary
--     que fallaron y deben reintentarse (evita imagenes huerfanas)
-- ---------------------------------------------------------------------
CREATE TABLE imagenes_pendientes_borrado (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    public_id  VARCHAR(255) NOT NULL,
    motivo     VARCHAR(200) NULL,
    intentos   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pendientes_public_id (public_id)
) ENGINE=InnoDB;

-- =====================================================================
-- DATOS DE DEMOSTRACION
-- =====================================================================

-- Usuarios (clave de demostracion: cococars123)
INSERT INTO usuarios (nombres, apellidos, email, password_hash, telefono, documento_tipo, documento_numero, rol) VALUES
('Administrador', 'CocoCars', 'admin@cococars.pe', '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga', '943112233', 'DNI', '44556677', 'admin'),
('Luis', 'Ramirez Torres', 'luis.ramirez@example.com', '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga', '987654321', 'DNI', '70123456', 'cliente'),
('Maria', 'Paredes Vega', 'maria.paredes@example.com', '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga', '912345678', 'DNI', '45987612', 'cliente'),
('Carlos', 'Quispe Rojas', 'almacen@cococars.pe', '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga', '943112244', 'DNI', '44556678', 'almacen'),
('Laura', 'Mendoza Salas', 'ventas@cococars.pe', '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga', '943112255', 'DNI', '44556679', 'ventas'),
('Miguel', 'Ruiz Paredes', 'soporte@cococars.pe', '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga', '943112266', 'DNI', '44556680', 'soporte'),
('Sofia', 'Torres Leon', 'catalogo@cococars.pe', '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga', '943112277', 'DNI', '44556681', 'catalogo');

INSERT INTO direcciones (usuario_id, alias, destinatario, telefono, departamento, provincia, distrito, ubigeo, direccion, referencia, predeterminada) VALUES
(2, 'Casa', 'Luis Ramirez Torres', '987654321', 'Lima', 'Lima', 'Los Olivos', '150117', 'Av. Universitaria 2345', 'Frente al mercado', 1),
(3, 'Taller', 'Maria Paredes Vega', '912345678', 'Lima', 'Lima', 'San Martin de Porres', '150135', 'Jr. Los Alamos 128', 'Segundo piso', 1);

-- Categorias: padres
INSERT INTO categorias (id, padre_id, nombre, slug, descripcion, icono, orden) VALUES
(1, NULL, 'Lubricantes y fluidos', 'lubricantes-y-fluidos', 'Aceites, refrigerantes y aditivos para tu motor', 'fa-oil-can', 1),
(2, NULL, 'Frenos', 'frenos', 'Pastillas, discos y liquido de frenos', 'fa-circle-stop', 2),
(3, NULL, 'Filtros', 'filtros', 'Filtros de aceite, aire y combustible', 'fa-filter', 3),
(4, NULL, 'Suspension y direccion', 'suspension-y-direccion', 'Amortiguadores, rotulas y terminales', 'fa-car-side', 4),
(5, NULL, 'Electricos y baterias', 'electricos-y-baterias', 'Baterias, bujias e iluminacion', 'fa-car-battery', 5),
(6, NULL, 'Accesorios', 'accesorios', 'Plumillas, limpieza y cuidado del auto', 'fa-screwdriver-wrench', 6),
(7, NULL, 'Llantas', 'llantas', 'Neumaticos para auto y camioneta', 'fa-life-ring', 7);

-- Categorias: hijas
INSERT INTO categorias (id, padre_id, nombre, slug, descripcion, icono, orden) VALUES
(8,  1, 'Aceite de motor', 'aceite-de-motor', 'Aceites minerales y sinteticos', 'fa-oil-can', 1),
(9,  1, 'Refrigerantes y aditivos', 'refrigerantes-y-aditivos', 'Refrigerante y limpia inyectores', 'fa-flask', 2),
(10, 2, 'Pastillas y zapatas', 'pastillas-y-zapatas', 'Pastillas de freno delanteras y traseras', 'fa-circle-stop', 1),
(11, 2, 'Discos y tambores', 'discos-y-tambores', 'Discos ventilados y tambores', 'fa-compact-disc', 2),
(12, 3, 'Filtro de aceite', 'filtro-de-aceite', 'Filtros de aceite', 'fa-filter', 1),
(13, 3, 'Filtro de aire', 'filtro-de-aire', 'Filtros de aire y cabina', 'fa-wind', 2),
(14, 4, 'Amortiguadores', 'amortiguadores', 'Amortiguadores delanteros y traseros', 'fa-car-side', 1),
(15, 5, 'Baterias', 'baterias', 'Baterias de 13 y 15 placas', 'fa-car-battery', 1),
(16, 5, 'Bujias e iluminacion', 'bujias-e-iluminacion', 'Bujias, faros y focos', 'fa-lightbulb', 2);

-- Marcas
INSERT INTO marcas (id, nombre, slug) VALUES
(1, 'Bosch', 'bosch'),
(2, 'Mobil', 'mobil'),
(3, 'Fram', 'fram'),
(4, 'NGK', 'ngk'),
(5, 'Monroe', 'monroe'),
(6, 'Michelin', 'michelin'),
(7, 'Osram', 'osram'),
(8, 'Valeo', 'valeo'),
(9, '3M', '3m'),
(10, 'Wurth', 'wurth');

-- Productos (precios en soles, IGV incluido)
INSERT INTO productos (sku, nombre, slug, descripcion_corta, descripcion, precio, precio_oferta, stock, categoria_id, marca_id, destacado) VALUES
('ACE-20W50-4L', 'Aceite de motor Mobil Super 20W-50 4L', 'aceite-mobil-super-20w50-4l',
 'Aceite mineral multigrado para motores a gasolina y GLP.',
 'Aceite mineral multigrado 20W-50 con tecnologia SuperSyn. Protege el motor en arranques en frio y mantiene la presion de aceite estable en recorridos urbanos. Presentacion de 4 litros.',
 129.90, 109.90, 40, 8, 2, 1),
('ACE-5W30-4L', 'Aceite sintetico Mobil 1 5W-30 4L', 'aceite-mobil-1-5w30-4l',
 'Sintetico full con proteccion extendida hasta 10 000 km.',
 'Aceite 100% sintetico para motores modernos. Reduce el desgaste en arranques y mantiene el motor limpio gracias a sus detergentes activos. Recomendado para autos con inyeccion electronica.',
 259.90, NULL, 18, 8, 2, 1),
('FIL-ACE-P3133', 'Filtro de aceite Bosch P3133', 'filtro-de-aceite-bosch-p3133',
 'Retiene particulas metalicas y prolonga la vida del aceite.',
 'Filtro de aceite con valvula anti-retorno y medio filtrante de alta eficiencia. Compatible con motores 1.6 y 1.8 de uso urbano.',
 34.90, 29.90, 60, 12, 1, 0),
('FIL-AIR-CA10129', 'Filtro de aire Fram CA10129', 'filtro-de-aire-fram-ca10129',
 'Mayor ingreso de aire limpio, mejor respuesta del motor.',
 'Filtro de aire de panel con fibra sintetica de alta retencion de polvo. Ideal para zonas con alto nivel de particulas en suspension.',
 59.90, NULL, 25, 13, 3, 0),
('FRE-PAS-DEL', 'Pastillas de freno Bosch delanteras', 'pastillas-de-freno-bosch-delanteras',
 'Frenado firme y silencioso, juego de 4 pastillas.',
 'Juego de 4 pastillas de freno delanteras con compuesto ceramico de baja generacion de polvo. Incluye clips antivibracion.',
 149.90, 129.90, 22, 10, 1, 1),
('FRE-DIS-VEN', 'Disco de freno Bosch ventilado', 'disco-de-freno-bosch-ventilado',
 'Disco ventilado de 280 mm con alta disipacion de calor.',
 'Disco de freno ventilado fabricado en hierro fundido de alta resistencia. Las aletas internas mejoran la refrigeracion y reducen el riesgo de fade en bajadas.',
 219.90, NULL, 12, 11, 1, 0),
('SUS-AMO-DEL', 'Amortiguador Monroe delantero', 'amortiguador-monroe-delantero',
 'Control de suspension y confort en pistas irregulares.',
 'Amortiguador de gas presurizado con valvula de doble accion. Mejora la estabilidad en curvas y reduce el rebote sobre rompemuelle.',
 289.90, 259.90, 10, 14, 5, 1),
('ELE-BAT-S4', 'Bateria Bosch S4 13 placas 1J', 'bateria-bosch-s4-13-placas',
 'Arranque confiable con 18 meses de garantia.',
 'Bateria libre de mantenimiento de 13 placas, 1J. Alta capacidad de arranque en frio para autos con aire acondicionado y accesorios electricos.',
 429.90, 399.90, 8, 15, 1, 1),
('ELE-BUJ-IRID', 'Juego de bujias NGK Iridium (4)', 'juego-de-bujias-ngk-iridium',
 'Encendido estable y menor consumo de combustible.',
 'Bujias de iridio con electrodo central de 0.6 mm. Vida util superior a las bujias convencionales y mejor respuesta del motor en frio.',
 189.90, NULL, 30, 16, 4, 0),
('ELE-FAR-H4', 'Faro delantero H4 Osram Night Breaker', 'faro-delantero-h4-osram-night-breaker',
 'Hasta 130% mas de luz en la carretera.',
 'Par de faros halogeneos H4 con recubrimiento optimizado para mayor alcance de iluminacion. Luz blanca con 3500 K.',
 89.90, 79.90, 20, 16, 7, 0),
('ACC-PLU-24', 'Plumillas Valeo 24 pulgadas', 'plumillas-valeo-24-pulgadas',
 'Barrido uniforme y sin chirridos.',
 'Plumilla plana con estructura integrada de caucho natural. Se adapta al parabrisas sin dejar marcas. Medida 24 pulgadas.',
 49.90, NULL, 45, 6, 8, 0),
('ACC-REF-1G', 'Refrigerante 3M 50/50 1 galon', 'refrigerante-3m-50-50-1-galon',
 'Listo para usar, protege radiador y mangueras.',
 'Refrigerante premezclado al 50% con inhibidores de corrosion. Protege el sistema de enfriamiento y eleva el punto de ebullicion.',
 69.90, 59.90, 35, 9, 9, 0),
('LLT-175-70R13', 'Llanta Michelin 175/70 R13', 'llanta-michelin-175-70-r13',
 'Buen agarre en mojado y bajo nivel de ruido.',
 'Neumatico de verano con compuesto de silice para frenado corto en piso mojado. Indice de carga 82T. Incluye instalacion basica.',
 349.90, NULL, 16, 7, 6, 1),
('ACC-KIT-LIMP', 'Kit de limpieza y cuidado Wurth', 'kit-de-limpieza-y-cuidado-wurth',
 'Shampoo, cera y paños de microfibra para el auto.',
 'Kit completo de limpieza automotriz: shampoo concentrado, cera liquida, limpia tapiz y dos paños de microfibra.',
 99.90, NULL, 0, 6, 10, 0);

-- Compatibilidades de ejemplo
INSERT INTO compatibilidades (producto_id, marca_vehiculo, modelo_vehiculo, anio_desde, anio_hasta) VALUES
(1, 'Toyota', 'Corolla', 2003, 2013),
(1, 'Nissan', 'Sentra', 2000, 2012),
(2, 'Toyota', 'Corolla', 2014, 2022),
(2, 'Hyundai', 'Accent', 2012, 2020),
(3, 'Toyota', 'Corolla', 2003, 2013),
(3, 'Toyota', 'Yaris', 2006, 2014),
(4, 'Toyota', 'Yaris', 2006, 2018),
(4, 'Kia', 'Rio', 2012, 2019),
(5, 'Toyota', 'Corolla', 2009, 2019),
(5, 'Nissan', 'Versa', 2012, 2020),
(6, 'Toyota', 'Corolla', 2009, 2019),
(7, 'Toyota', 'Corolla', 2003, 2013),
(8, 'Toyota', 'Yaris', 2006, 2018),
(8, 'Kia', 'Rio', 2012, 2019),
(9, 'Toyota', 'Corolla', 2009, 2019),
(10, 'Toyota', 'Yaris', 2006, 2018),
(12, 'Toyota', 'Corolla', 2003, 2013),
(13, 'Toyota', 'Yaris', 2006, 2018);

-- Servicios de taller
INSERT INTO servicios (codigo, nombre, descripcion, precio, duracion_min, icono) VALUES
('SRV-001', 'Cambio de aceite y filtro', 'Cambio de aceite de motor y filtro con revision de niveles y presion de llantas.', 89.90, 45, 'fa-oil-can'),
('SRV-002', 'Alineamiento y balanceo', 'Alineamiento de las cuatro ruedas y balanceo electronico de llantas.', 120.00, 60, 'fa-gauge-high'),
('SRV-003', 'Diagnostico computarizado', 'Lectura de codigos de falla con scanner multimarca y reporte impreso.', 60.00, 30, 'fa-laptop-medical'),
('SRV-004', 'Cambio de pastillas de freno', 'Reemplazo de pastillas delanteras con limpieza de calipers y purga de liquido.', 150.00, 90, 'fa-circle-stop');

-- Vehiculos de ejemplo
INSERT INTO vehiculos (usuario_id, placa, marca, modelo, anio, color) VALUES
(2, 'ABC-123', 'Toyota', 'Corolla', 2010, 'Plata'),
(3, 'KLM-456', 'Kia', 'Rio', 2015, 'Rojo');

-- Resenas aprobadas de ejemplo
INSERT INTO resenas (producto_id, usuario_id, calificacion, comentario, estado) VALUES
(1, 2, 5, 'El aceite llego sellado y el envio fue rapido. Mi Corolla anda mas suave.', 'aprobada'),
(5, 3, 4, 'Las pastillas frenan bien, solo demoraron dos dias en llegar.', 'aprobada'),
(8, 2, 5, 'Bateria instalada sin problemas, arranca al toque en las mananas.', 'aprobada');

-- Pedido de ejemplo
INSERT INTO pedidos (numero, usuario_id, cliente_nombre, cliente_email, cliente_telefono, cliente_documento,
                     direccion_envio, distrito, referencia, subtotal, igv, costo_envio, total, estado, metodo_pago)
VALUES ('PED-000001', 2, 'Luis Ramirez Torres', 'luis.ramirez@example.com', '987654321', '70123456',
        'Av. Universitaria 2345', 'Los Olivos', 'Frente al mercado', 189.70, 28.94, 0.00, 189.70, 'pagado', 'yape');

INSERT INTO pedido_detalle (pedido_id, producto_id, nombre_producto, sku, precio_unitario, cantidad, subtotal) VALUES
(1, 1, 'Aceite de motor Mobil Super 20W-50 4L', 'ACE-20W50-4L', 109.90, 1, 109.90),
(1, 3, 'Filtro de aceite Bosch P3133', 'FIL-ACE-P3133', 29.90, 1, 29.90),
(1, 11, 'Plumillas Valeo 24 pulgadas', 'ACC-PLU-24', 49.90, 1, 49.90);

INSERT INTO pagos (pedido_id, metodo, monto, referencia, estado, pagado_en) VALUES
(1, 'yape', 189.70, 'YP-884231', 'aprobado', NOW());

INSERT INTO envios (pedido_id, transportista, tracking, estado, fecha_estimada, entregado_en) VALUES
(1, 'Olva Courier', 'OLV-772341', 'entregado', CURDATE(), NOW());

-- Control de migraciones: el esquema fresco ya incluye la migracion 001
-- (roles de 6 valores y usuarios del equipo), por eso queda registrada.
INSERT INTO migraciones (archivo) VALUES ('001_roles_y_equipo.sql');

-- El esquema fresco tambien incluye la migracion 002 (imagenes Cloudinary
-- y cola de borrados), por eso queda registrada como aplicada.
INSERT INTO migraciones (archivo) VALUES ('002_imagenes_cloudinary.sql');
