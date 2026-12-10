-- =====================================================================
-- 002 - Imagenes de producto en Cloudinary
-- =====================================================================
-- Objetivo:
--   1. Guardar solo el public_id de Cloudinary en productos y galeria.
--   2. Permitir imagenes de galeria sin ruta local (ruta nullable).
--   3. Registrar una cola de borrados pendientes para no dejar imagenes
--      huerfanas cuando Cloudinary falla al eliminar.
--
-- La URL publica se deriva con el cloud name, por eso no se persiste.
-- =====================================================================

ALTER TABLE productos
    ADD COLUMN imagen_public_id VARCHAR(255) NULL AFTER imagen;

ALTER TABLE producto_imagenes
    MODIFY ruta VARCHAR(255) NULL,
    ADD COLUMN public_id VARCHAR(255) NULL AFTER ruta;

CREATE TABLE imagenes_pendientes_borrado (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    public_id  VARCHAR(255) NOT NULL,
    motivo     VARCHAR(200) NULL,
    intentos   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_pendientes_public_id (public_id)
) ENGINE=InnoDB;
