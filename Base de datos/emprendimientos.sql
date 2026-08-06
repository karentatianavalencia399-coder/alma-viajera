CREATE TABLE IF NOT EXISTS `emprendimientos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `categoria` enum('artesanias','gastronomia','eco_turismo','cultural','tecnologia','servicios','moda','agricultura') NOT NULL DEFAULT 'artesanias',
  `ciudad` varchar(100) DEFAULT 'Girardot',
  `direccion` varchar(200) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `sitio_web` varchar(200) DEFAULT NULL,
  `imagen` varchar(200) DEFAULT NULL,
  `precio_desde` decimal(10,2) DEFAULT 0,
  `mejor_valorado` tinyint(1) DEFAULT 0,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `emprendimientos` (`nombre`,`categoria`,`ciudad`,`descripcion`,`precio_desde`,`mejor_valorado`,`estado`) VALUES
('Artesanías El Río','artesanias','Girardot','Artesanías hechas a mano con materiales del Magdalena, tejidos y cerámica tradicional',15000,0,'activo'),
('Sabores del Magdalena','gastronomia','Girardot','Restaurante familiar con recetas ancestrales, pescado fresco y postres típicos de la región',20000,1,'activo'),
('Eco Ruta Girardot','eco_turismo','Girardot','Tours ecológicos por el Magdalena, avistamiento de aves y senderismo con guías locales',35000,0,'activo');
