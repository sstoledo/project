-- =====================================================================
-- 001 - Roles del equipo y usuarios de prueba
-- =====================================================================
-- Objetivo:
--   1. Ampliar el ENUM de usuarios.rol de 3 a 6 valores.
--   2. Sembrar un usuario de prueba por cada rol del equipo para poder
--      verificar el control de acceso del panel de administracion.
--
-- Clave de todas las cuentas de prueba: cococars123
-- La migracion es idempotente: el ALTER puede repetirse y los INSERT
-- usan IGNORE para no duplicar correos ni documentos.
-- =====================================================================

ALTER TABLE usuarios
    MODIFY rol ENUM('cliente','almacen','admin','ventas','soporte','catalogo')
    NOT NULL DEFAULT 'cliente';

INSERT IGNORE INTO usuarios
    (nombres, apellidos, email, password_hash, telefono, documento_tipo, documento_numero, rol)
VALUES
('Carlos', 'Quispe Rojas', 'almacen@cococars.pe',
 '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga',
 '943112244', 'DNI', '44556678', 'almacen'),
('Laura', 'Mendoza Salas', 'ventas@cococars.pe',
 '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga',
 '943112255', 'DNI', '44556679', 'ventas'),
('Miguel', 'Ruiz Paredes', 'soporte@cococars.pe',
 '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga',
 '943112266', 'DNI', '44556680', 'soporte'),
('Sofia', 'Torres Leon', 'catalogo@cococars.pe',
 '$2y$12$X8QvRHFajgA9x1/UxR/tHOqd3/QaU773TN6LPInFWDOyDL5vdLyga',
 '943112277', 'DNI', '44556681', 'catalogo');
