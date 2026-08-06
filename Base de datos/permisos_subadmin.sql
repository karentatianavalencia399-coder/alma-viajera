-- Paso 1: Agregar rol sub-admin al enum de usuarios
ALTER TABLE `usuarios` MODIFY COLUMN `rol` enum('usuario','admin','sub-admin') COLLATE utf8mb4_unicode_ci DEFAULT 'usuario';

-- Paso 2: Crear tabla de permisos para sub-administradores
CREATE TABLE IF NOT EXISTS `usuario_permisos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usuario_id` int NOT NULL,
  `permiso` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_permiso` (`usuario_id`, `permiso`),
  CONSTRAINT `fk_permiso_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
