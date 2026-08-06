-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 24-03-2026 a las 11:48:20
-- Versión del servidor: 8.0.42
-- Versión de PHP: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `alma_viajera`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `id` int NOT NULL,
  `clave` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` text COLLATE utf8mb4_unicode_ci,
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'string',
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `grupo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'general',
  `creado_en` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `actualizado_en` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `configuracion`
--

INSERT INTO `configuracion` (`id`, `clave`, `valor`, `tipo`, `descripcion`, `grupo`, `creado_en`, `actualizado_en`) VALUES
(1, 'nombre_sistema', 'Alma Viajera', 'string', NULL, 'general', '2026-03-05 18:58:59', '2026-03-05 18:58:59'),
(2, 'email_contacto', 'admin@almaviajera.com', 'email', NULL, 'general', '2026-03-05 18:58:59', '2026-03-05 18:58:59'),
(3, 'telefono_contacto', '+57 321 456 7890', 'string', NULL, 'general', '2026-03-05 18:58:59', '2026-03-05 18:58:59'),
(4, 'color_principal', '#0d6efd', 'color', NULL, 'apariencia', '2026-03-05 18:58:59', '2026-03-05 18:58:59');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `eventos`
--

CREATE TABLE `eventos` (
  `id` int NOT NULL,
  `titulo` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ubicacion` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_evento` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `organizador` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sitio_web` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `costo` decimal(10,2) DEFAULT '0.00',
  `capacidad` int DEFAULT '0',
  `categoria` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `artistas` text COLLATE utf8mb4_unicode_ci,
  `patrocinadores` text COLLATE utf8mb4_unicode_ci,
  `imagen` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'evento_default.jpg',
  `estado` enum('activo','inactivo') COLLATE utf8mb4_unicode_ci DEFAULT 'activo',
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `eventos`
--

INSERT INTO `eventos` (`id`, `titulo`, `ciudad`, `ubicacion`, `fecha_evento`, `fecha_fin`, `hora_inicio`, `hora_fin`, `descripcion`, `organizador`, `telefono`, `email`, `sitio_web`, `costo`, `capacidad`, `categoria`, `artistas`, `patrocinadores`, `imagen`, `estado`, `creado_en`) VALUES
(1, 'Festival del Río', 'Girardot', 'Malecón', '2025-06-15', '2025-06-17', '10:00:00', '22:00:00', 'Festival con música y gastronomía', 'Bad bunny', '313 219 9737', 'karentatianavalencia@gmail.com', 'https://web.whatsapp.com/', 20.00, 100, 'deportivo', 'Bad bunny', 'bad bunny', '69aa1c7b3f7ad_1772756091.jpg', 'activo', '2026-03-05 13:58:59'),
(2, 'Concierto de Verano', 'Girardot', 'Estadio', '2025-07-20', '2025-07-20', '19:00:00', '23:00:00', 'Concierto con artistas locales', 'Bad bunny', '313 219 9737', 'karentatianavalencia@gmail.com', 'https://web.whatsapp.com/', 35000.00, 100, 'festival', 'Bad bunny', 'bad bunny', '69aa1c582bac5_1772756056.jpg', 'activo', '2026-03-05 13:58:59');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `hoteles`
--

CREATE TABLE `hoteles` (
  `id` int NOT NULL,
  `nombre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `precio_noche` decimal(10,2) DEFAULT '0.00',
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sitio_web` text COLLATE utf8mb4_unicode_ci,
  `categoria` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `habitaciones` int DEFAULT '0',
  `servicios` text COLLATE utf8mb4_unicode_ci,
  `horario_checkin` time DEFAULT '15:00:00',
  `horario_checkout` time DEFAULT '12:00:00',
  `imagen` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'hotel_default.jpg',
  `latitud` decimal(10,8) DEFAULT NULL,
  `longitud` decimal(11,8) DEFAULT NULL,
  `estado` enum('activo','inactivo') COLLATE utf8mb4_unicode_ci DEFAULT 'activo',
  `fecha_creacion` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `hoteles`
--

INSERT INTO `hoteles` (`id`, `nombre`, `ciudad`, `direccion`, `descripcion`, `precio_noche`, `telefono`, `email`, `sitio_web`, `categoria`, `habitaciones`, `servicios`, `horario_checkin`, `horario_checkout`, `imagen`, `latitud`, `longitud`, `estado`, `fecha_creacion`) VALUES
(10, 'Hotel Bachue', 'Girardot Cundinamarca', 'Carrera 8 # 18-04 Centro', 'Hotel Bachue Girardot está en Girardot, a 22 km de Piscilago, y dispone de alojamiento con piscina al aire libre, parking privado gratis, jardín y salón de uso común. Este alojamiento ofrece restaurante, servicio de habitaciones y recepción 24 horas, además de wifi gratis. El alojamiento ofrece karaoke y mostrador de información turística.', 156000.00, '3112942860', '', '', '4 estrellas', 0, 'WIFI, PISCINA, RESTAURANTE', '15:00:00', '13:30:00', '69b094f1aa2ed_1773180145.png', NULL, NULL, 'activo', '2026-03-10 17:02:25'),
(11, 'Hotel tocarema', 'Girardot Cundinamarca', 'Carrera 5 No. 19-41.', 'El Hotel Tocarema ofrece un jardín grande, centro de fitness, piscina, spa y habitaciones con WiFi gratuita y TV por cable. Se encuentra a solo 5 minutos en coche del centro de Girardot. El hotel alberga 2 bares y una sala de eventos.\r\n\r\nLas habitaciones del Hotel Tocarema están decoradas en tonos cálidos y disponen de aire acondicionado, escritorio y minibar. Algunas tienen terraza privada y vistas al jardín.', 320000.00, '3212146820', '', '', '4 estrellas', 0, 'WIFI, PISCINA, RESTAURANTE, ZONA DE ESTAR, INTERNET,GIMNACIO,BAR', '15:00:00', '12:00:00', '69b098cd22c9b_1773181133.png', NULL, NULL, 'activo', '2026-03-10 17:18:53'),
(12, 'Hotel Los Puentes Comfacundi', 'Girardot Cundinamarca', 'Cr 12 15-03', 'El Hotel los Puentes Comfacundi se encuentra en Girardot, a 500 metros del río Magdalena. Tiene una piscina exterior grande con toboganes y un spa y centro de bienestar.\r\n\r\nLas habitaciones están decoradas en tonos vivos y cuentan con TV de pantalla plana por cable, aire acondicionado y minibar. El baño privado está equipado con ducha.\r\n\r\nEn el Hotel los Puentes Comfacundi hay un restaurante y un gimnasio. También dispone de sala de juegos, servicio de lavandería y jardín.\r\n\r\nEl aeropuerto Santiago Vila se halla a 3 km. El distrito financiero está situado a 500 metros.', 170000.00, '3106988120', '', '', '4 estrellas', 0, 'WIFI, PISCINA, RESTAURANTE, ZONA DE ESTAR, INTERNET,GIMNACIO,BAR', '15:00:00', '12:00:00', '69b09c0f72f80_1773181967.png', NULL, NULL, 'activo', '2026-03-10 17:32:47'),
(13, 'Hotel Lagomar El Peñon', 'Girardot Cundinamarca', 'Girardot, a 4.7 km de: Centro de la ciudad', 'Es un complejo turístico ubicado en el Peñón Girardot a sólo dos horas de Bogotá, que atrapa con el esplendor de su arquitectura moderna y la sencillez de su decoración minimalista.\r\nCuenta con 169 cómodas habitaciones dotadas con aire acondicionado, televisión por cable, terraza, nevera y cajilla de seguridad Ofrecemos alimentación tipo buffet con planes todo incluido y bebidas suaves ilimitadas. Nuestros huéspedes podrán disfrutar de variadas alternativas en recreación y deporte. Las tarifas no incluyen bebidas alcoholicas.', 170000.00, '3005668059', '', '', '4 estrellas', 0, 'WIFI, PISCINA, RESTAURANTE', '14:00:00', '12:00:00', '69b09ed9c475f_1773182681.png', NULL, NULL, 'activo', '2026-03-10 17:44:41'),
(14, 'Hotel union', 'Girardot Cundinamarca', 'Cr 12 # 17- 03', 'El Hotel Union está situado en Girardot, a solo 200 metros de la plaza principal de la localidad, y alberga una piscina al aire libre y un centro de fitness. También hay WiFi gratuita.\r\n\r\nLas habitaciones de este hotel, de estilo colonial, son elegantes y disponen de aire acondicionado y TV de pantalla plana con canales por cable y transmisión en tiempo real de un número ilimitado de programas. Algunas habitaciones ofrecen vistas a la piscina del hotel.\r\n\r\nA menos de 5 minutos a pie del Hotel Union hay una amplia variedad de sitios para comer. También se ofrece servicio de habitaciones, por un suplemento. El hotel sirve un desayuno americano.', 379000.00, '3214907777', '', '', '4 estrellas', 0, 'WIFI, PISCINA, RESTAURANTE, ZONA DE ESTAR, INTERNET,GIMNACIO,BAR', '15:00:00', '13:00:00', '69b0a06641a67_1773183078.png', NULL, NULL, 'activo', '2026-03-10 17:51:18'),
(15, 'Hotel la palma', 'Girardot Cundinamarca', 'Carrera 11 19-29', 'Un lugar muy tranquilo para desconectarse del mundo', 0.00, '3105777205', '', '', '3 estrellas', 0, '', '15:00:00', '12:00:00', '69b0a2ef9bd1c_1773183727.png', NULL, NULL, 'activo', '2026-03-10 18:02:07'),
(16, 'Hotel Vikelu', 'Girardot Cundinamarca', 'Calle 35 23-17', '', 0.00, '3206821531', '', '', '3 estrellas', 0, 'WIFI,RESTAURANTE', '15:00:00', '12:00:00', '69b0a4f3a972f_1773184243.png', NULL, NULL, 'activo', '2026-03-10 18:10:43'),
(17, 'Hotel La Fortuna Jk', 'Girardot Cundinamarca', 'se encuentra a 5 km del centro de Girardot', 'Este hotel se encuentra a 5 km del centro de Girardot y a 70 km del aeropuerto Ibagué. Los huéspedes pueden encontrar Penalisa Plaza a poco más de 10 minutos en coche del La Fortuna Jk Girardot. Situado a una distancia de 7 km del Parque de la Locomotora, este lugar pone la ciudad al alcance de la mano.', 0.00, '3124391713', '', '', '3 estrellas', 0, 'WIFI, PISCINA, RESTAURANTE', '15:00:00', '13:00:00', '69b0a6e892415_1773184744.png', NULL, NULL, 'activo', '2026-03-10 18:19:04'),
(18, 'Hotel casanova', 'Girardot Cundinamarca', 'Calle34#12-31 Barrio Miraflores', 'Hotel Casa Girardot se encuentra en el área de La Candelaria en Medellín, cerca de una estación de metro y cerca de parques temáticos. Aquellos que deseen ir de compras pueden visitar Centro comercial El Tesoro y Centro comercial Santafé, mientras que quienes quieran apreciar la belleza natural de la zona pueden ir a Parque del Poblado y Parque Lleras. Asiste a un evento o partido en Estadio Atanasio Giradot, y haz algo de tiempo para conocer Pueblito Paisa, una de las atracciones imperdibles del lugar.', 0.00, '3170145928', '', '', '3 estrellas', 0, 'WIFI, PISCINA, RESTAURANTE, ZONA DE ESTAR, INTERNET,GIMNACIO,BAR', '15:00:00', '23:30:00', '69b0a9a8ca5ec_1773185448.png', NULL, NULL, 'activo', '2026-03-10 18:30:48'),
(19, 'Hotel suit La Esmeralda', 'Girardot Cundinamarca', 'Calle 21 Calle 21 No 12-58', 'Hotel Suit Esmeralda se encuentra en Girardot, a 22 km de Piscilago, y ofrece alojamiento con piscina al aire libre, parking privado gratis, salón de uso común y terraza. Este hotel de 4 estrellas ofrece bar y tiene habitaciones con aire acondicionado, wifi gratis y baño privado. El alojamiento dispone de servicio de habitaciones, recepción 24 horas y servicio de organización de tours.', 0.00, '3103212992', '', '', '4 estrellas', 0, 'WIFI, PISCINA, RESTAURANTE, ZONA DE ESTAR, INTERNET,GIMNACIO,BAR', '13:30:00', '22:00:00', '69b0ad1e23511_1773186334.png', NULL, NULL, 'activo', '2026-03-10 18:45:34'),
(20, 'Hotel El Boga', 'Girardot Cundinamarca', 'Calle 21 No 13-05', '', 0.00, '310 2205920', '', '', '', 0, '', '15:00:00', '12:00:00', '69b1887c169d7_1773242492.png', NULL, NULL, 'activo', '2026-03-11 10:18:23'),
(22, 'hotel tocarema', 'Girardot Cundinamarca', 'Calle 21 No 13-05', '', 0.00, '310 2205920', '', 'https://www.booking.com/hotel/co/ghl-club-el-puente.es.html?aid=2276248&label=msn-6lvF3*iSXxi56JO_G5RutQ-80127047503826%3Atikwd-80127193965363%3Aloc-43%3Aneo%3Amte%3Alp142141%3Adec%3Acid578255240%3Aagid1282031009823524&sid=ca2fa2b3d62614d0dd99d61b50cdb760&dest_id=-585192&dest_type=city&dist=0&group_adults=2&group_children=0&hapos=1&hpos=1&no_rooms=1&req_adults=2&req_children=0&room1=A%2CA&sb_price_type=total&sr_order=popularity&srepoch=1773179091&srpvid=5ac198c8ba6c023a&type=total&ucfs=1&activeTab=photosGallery#availability', '', 3, 'WIFI, PISCINA, RESTAURANTE, ZONA DE ESTAR, INTERNET,GIMNACIO,BAR', '15:00:00', '12:00:00', 'hotel_default.jpg', NULL, NULL, 'activo', '2026-03-13 18:16:22');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs`
--

CREATE TABLE `logs` (
  `id` int NOT NULL,
  `usuario_id` int DEFAULT NULL,
  `accion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `detalles` text COLLATE utf8mb4_unicode_ci,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `fecha` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `logs`
--

INSERT INTO `logs` (`id`, `usuario_id`, `accion`, `detalles`, `ip`, `user_agent`, `fecha`) VALUES
(1, 1, 'Inicio de sesión', 'Login exitoso', '127.0.0.1', NULL, '2026-03-05 13:58:59'),
(2, 1, 'Crear hotel', 'Hotel Girardot Plaza', '127.0.0.1', NULL, '2026-03-05 13:58:59'),
(3, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 14:06:39'),
(4, 1, 'Crear usuario: karentatianavalencia@gmail.com (admin)', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 14:08:25'),
(5, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 14:08:46'),
(6, 1, 'Editar hotel ID: 3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 16:18:55'),
(7, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 16:19:01'),
(8, 1, 'Editar hotel ID: 3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 16:29:33'),
(9, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 16:29:39'),
(10, 1, 'Editar hotel ID: 2', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 16:50:10'),
(11, 1, 'Editar hotel ID: 1', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 16:50:47'),
(12, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 16:50:50'),
(13, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 16:51:50'),
(14, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:37:34'),
(15, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:44:10'),
(16, 1, 'Editar sitio ID: 4', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:46:21'),
(17, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:46:23'),
(18, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:47:25'),
(19, 1, 'Editar sitio ID: 3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:56:09'),
(20, 1, 'Editar sitio ID: 2', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:56:34'),
(21, 1, 'Editar sitio ID: 1', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:57:04'),
(22, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 18:57:07'),
(23, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:02:18'),
(24, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:10:06'),
(25, 1, 'Editar evento ID: 2', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:14:16'),
(26, 1, 'Editar evento ID: 1', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:14:51'),
(27, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:14:52'),
(28, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:28:10'),
(29, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:30:38'),
(30, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:36:33'),
(31, 1, 'Editar transporte ID: 4', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:37:13'),
(32, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:37:15'),
(33, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:37:41'),
(34, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:38:55'),
(35, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 19:56:27'),
(36, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 20:03:05'),
(37, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 20:10:18'),
(38, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 20:14:02'),
(39, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 20:20:36'),
(40, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 20:26:41'),
(41, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 20:29:38'),
(42, NULL, 'Cerrar sesión: Jose Enoc Barreto Bermudez', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 20:30:58'),
(43, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '2026-03-05 21:17:00'),
(44, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 06:39:53'),
(45, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 06:41:41'),
(46, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 06:43:43'),
(47, 1, 'Crear hotel: casa blanca', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 08:56:55'),
(48, 1, 'Eliminar hotel ID: 4', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 08:57:37'),
(49, 1, 'Crear hotel: treas esquinas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 08:59:04'),
(50, 1, 'Eliminar hotel ID: 5', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 08:59:37'),
(51, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:07:43'),
(52, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:07:53'),
(53, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:08:08'),
(54, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:08:37'),
(55, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:09:05'),
(56, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:09:28'),
(57, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:09:40'),
(58, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:09:57'),
(59, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:10:08'),
(60, 1, 'Crear hotel: peñon', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:12:01'),
(61, 1, 'Editar hotel ID: 6', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:12:36'),
(62, 1, 'Eliminar hotel ID: 6', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:12:59'),
(63, 1, 'Crear sitio: La Esmeralda', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:19:47'),
(64, 1, 'Editar sitio ID: 5', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:20:18'),
(65, 1, 'Eliminar sitio ID: 5', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:20:34'),
(66, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:22:02'),
(67, 1, 'Crear hotel: La Esmeralda', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:26:14'),
(68, 1, 'Editar hotel ID: 7', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:26:50'),
(69, 1, 'Eliminar hotel ID: 7', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:27:11'),
(70, 1, 'Crear hotel: La Esmeralda', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:27:42'),
(71, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:27:50'),
(72, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:28:03'),
(73, 1, 'Eliminar hotel ID: 8', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:28:16'),
(74, 1, 'Crear hotel: La Esmeralda', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:30:32'),
(75, 1, 'Crear usuario: jeison@gmail.com (admin)', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:31:53'),
(76, 1, 'Crear usuario: vargas@gmail.com (admin)', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:32:56'),
(77, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:33:11'),
(78, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:36:59'),
(79, 1, 'Eliminar usuario ID: 9', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:42:14'),
(80, 1, 'Eliminar usuario ID: 8', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:42:21'),
(81, 1, 'Crear usuario: jackson@almaviajera.com (admin)', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:43:58'),
(82, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:44:17'),
(83, 10, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-06 09:44:51'),
(84, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 13:09:35'),
(85, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 14:41:24'),
(86, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 14:42:43'),
(87, 1, 'Eliminar usuario ID: 3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 16:41:43'),
(88, 1, 'Eliminar usuario ID: 4', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 16:41:50'),
(89, 1, 'Eliminar usuario ID: 7', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 16:41:57'),
(90, 1, 'Eliminar hotel ID: 9', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 16:42:24'),
(91, 1, 'Eliminar hotel ID: 3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 16:42:29'),
(92, 1, 'Eliminar hotel ID: 2', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 16:42:33'),
(93, 1, 'Eliminar hotel ID: 1', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 16:42:40'),
(94, 1, 'Crear hotel: Hotel Bachue', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:02:25'),
(95, 1, 'Editar hotel ID: 10', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:06:33'),
(96, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:08:15'),
(97, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:12:47'),
(98, 1, 'Crear hotel: tocarema', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:18:53'),
(99, 1, 'Editar hotel ID: 11', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:19:18'),
(100, 1, 'Crear hotel: Hotel Los Puentes Comfacundi', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:32:47'),
(101, 1, 'Crear hotel: Hotel Lagomar El Peñon', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:44:41'),
(102, 1, 'Crear hotel: Hotel union', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:51:18'),
(103, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:51:32'),
(104, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:52:42'),
(105, 1, 'Editar hotel ID: 12', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 17:53:32'),
(106, 1, 'Crear hotel: Hotel la palma', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:02:07'),
(107, 1, 'Crear hotel: Hotel Vikelu', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:10:43'),
(108, 1, 'Crear hotel: Hotel La Fortuna Jk', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:19:04'),
(109, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:20:23'),
(110, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:21:35'),
(111, 1, 'Crear hotel: Hotel casanova', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:30:48'),
(112, 1, 'Eliminar sitio ID: 4', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:31:47'),
(113, 1, 'Eliminar sitio ID: 1', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:31:56'),
(114, 1, 'Eliminar sitio ID: 2', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:32:02'),
(115, 1, 'Eliminar sitio ID: 3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:32:07'),
(116, 1, 'Crear hotel: Hotel suit La Esmeralda', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:45:34'),
(117, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:46:39'),
(118, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 18:53:35'),
(119, 1, 'Crear sitio: Casita roja', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 19:08:36'),
(120, 1, 'Crear sitio: AquyToy mirador de la fe', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 19:20:54'),
(121, 1, 'Editar sitio ID: 6', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 19:21:55'),
(122, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 19:22:01'),
(123, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-10 19:24:22'),
(124, 1, 'Crear sitio: Parque las olas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 09:33:17'),
(125, 1, 'Crear sitio: Glamping Girardot', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 09:40:22'),
(126, 1, 'Crear sitio: Parque La Alhambra Ecoparque', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 09:49:00'),
(127, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 10:03:51'),
(128, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 10:16:41'),
(129, 1, 'Crear hotel: Hotel El Boga', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 10:18:23'),
(130, 1, 'Editar hotel ID: 20', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 10:21:32'),
(131, 11, 'Cerrar sesión: kaleth', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 15:32:34'),
(132, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 15:36:49'),
(133, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 15:55:30'),
(134, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 16:09:06'),
(135, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 16:09:15'),
(136, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 16:29:25'),
(137, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 16:31:11'),
(138, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 16:35:50'),
(139, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-11 16:47:01'),
(140, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 06:35:22'),
(141, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 06:53:38'),
(142, 1, 'Crear hotel: hotel tocarema', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 07:33:13'),
(143, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 07:34:49'),
(144, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 07:47:48'),
(145, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 08:19:13'),
(146, 1, 'Eliminar hotel ID: 21', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 08:19:48'),
(147, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 08:38:11'),
(148, 1, 'Crear hotel: hotel tocarema', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:16:22'),
(149, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:17:14'),
(150, 1, 'Crear sitio: Parque La Alhambra Ecoparque', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:22:03'),
(151, 1, 'Eliminar sitio ID: 11', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:22:27'),
(152, 1, 'Crear sitio: Parque La Alhambra Ecoparque', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:22:36'),
(153, 1, 'Editar sitio ID: 12', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:23:08'),
(154, 1, 'Editar sitio ID: 12', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:30:04'),
(155, 1, 'Editar sitio ID: 12', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:30:15'),
(156, 1, 'Eliminar sitio ID: 12', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:30:32'),
(157, 1, 'Crear sitio: Parque La Alhambra Ecoparque', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:30:39'),
(158, 1, 'Crear sitio: Parque La Alhambra Ecoparque', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:36:51'),
(159, 1, 'Editar sitio ID: 14', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:37:06'),
(160, 1, 'Editar sitio ID: 14', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:38:48'),
(161, 1, 'Editar sitio ID: 14', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36 Edg/145.0.0.0', '2026-03-13 18:39:53'),
(162, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-16 15:26:05'),
(163, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-16 15:27:42'),
(164, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-16 15:59:48'),
(165, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-17 09:15:24'),
(166, 6, 'Cerrar sesión: Karen Tatiana Valencia Vargas', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-17 09:15:37'),
(167, 1, 'Cerrar sesión', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36 Edg/146.0.0.0', '2026-03-17 10:36:05');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `recuperacion_password`
--

CREATE TABLE `recuperacion_password` (
  `id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiracion` datetime NOT NULL,
  `usado` tinyint DEFAULT '0',
  `ip_solicitud` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `ip_uso` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_uso` datetime DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resenas`
--

CREATE TABLE `resenas` (
  `id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `tipo` enum('hotel','sitio','transporte','evento') COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia_id` int NOT NULL,
  `calificacion` int DEFAULT NULL,
  `comentario` text COLLATE utf8mb4_unicode_ci,
  `fecha` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` datetime DEFAULT NULL,
  `aprobada` tinyint DEFAULT '0',
  `motivo_rechazo` text COLLATE utf8mb4_unicode_ci,
  `respuesta_admin` json DEFAULT NULL
) ;

--
-- Volcado de datos para la tabla `resenas`
--

INSERT INTO `resenas` (`id`, `usuario_id`, `tipo`, `referencia_id`, `calificacion`, `comentario`, `fecha`, `fecha_actualizacion`, `aprobada`, `motivo_rechazo`, `respuesta_admin`) VALUES
(1, 2, 'hotel', 1, 5, 'Excelente hotel, muy buena atención.', '2026-03-05 13:58:59', NULL, 1, NULL, NULL),
(2, 2, 'hotel', 2, 4, 'Buena piscina, el desayuno podría mejorar.', '2026-03-05 13:58:59', NULL, 1, NULL, NULL),
(4, 6, 'hotel', 3, 5, 'Muy buen servicio', '2026-03-05 21:16:45', NULL, 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sitios_turisticos`
--

CREATE TABLE `sitios_turisticos` (
  `id` int NOT NULL,
  `nombre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `horario` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `costo_entrada` decimal(10,2) DEFAULT '0.00',
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sitio_web` text COLLATE utf8mb4_unicode_ci,
  `tipo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duracion_visita` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mejor_epoca` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accesibilidad` text COLLATE utf8mb4_unicode_ci,
  `servicios` text COLLATE utf8mb4_unicode_ci,
  `imagen` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'sitio_default.jpg',
  `estado` enum('activo','inactivo') COLLATE utf8mb4_unicode_ci DEFAULT 'activo',
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `sitios_turisticos`
--

INSERT INTO `sitios_turisticos` (`id`, `nombre`, `ciudad`, `descripcion`, `horario`, `costo_entrada`, `telefono`, `email`, `sitio_web`, `tipo`, `duracion_visita`, `mejor_epoca`, `accesibilidad`, `servicios`, `imagen`, `estado`, `creado_en`) VALUES
(6, 'Casita roja', 'Girardot Cundinamarca', 'Relajación total, tranquilidad, aire puro, panorámica espectacular y buena atención y actividades extremas', 'Sabados y Domingos 11:00 am a 6:00 pm', 25000.00, '3112415030', '', '', 'montaña', '', 'verano', 'Guias', '', '69b0b284636cf_1773187716.png', 'activo', '2026-03-10 19:08:36'),
(7, 'AquyToy mirador de la fe', 'guabinal-cerro girador cundinamarca', 'Niño que mida más de 99cm acompañado de su grupo familiar paga entrada', 'Sabados, Domingos y Festivos 9:00 Am - 6:00 Pm', 15000.00, '320 3019492', '', '', 'montaña', '', 'verano', 'Guias', 'WIFI, RESTAURANTE, MIRADOR, SENDEROS, MONUMENTOS', '69b0b56612c85_1773188454.png', 'activo', '2026-03-10 19:20:54'),
(8, 'Parque las olas', 'Girardot Cundinamarca', 'En Girardot @parquelasolasgirardot el lugar para compartir con la familia y amigos, con actividades para todas las edades .', 'Jueves a Domingos  9:00 AM a 5:00 PM', 30000.00, '3204841377', '', '', 'parque', '', 'verano', '', 'WIFI, RESTAURANTE, MIRADOR, SENDEROS,TOBOGANES,PISCINA , PISCINA DE OLAS', '69b17d2d43b0b_1773239597.png', 'activo', '2026-03-11 09:33:17'),
(9, 'Glamping Girardot', 'Girardot Cundinamarca', '✨ Disfruta de piscina tipo playa, naturaleza y un ambiente único para compartir en familia o con amigos.', '10:30 AM a 6:00 PM', 55000.00, '310 886 0859', '', '', 'montaña', '', 'Todo el año', '', 'WIFI, RESTAURANTE, SENDEROS', '69b17ed69fba0_1773240022.png', 'activo', '2026-03-11 09:40:22'),
(10, 'Parque La Alhambra Ecoparque', 'Kilómetro 25 vía Bogotá-Girardot', 'Es Hora de Vivir la Magia de cada rincón del Ecoparque La Alhambra, Un espacio lleno de naturaleza, amor y respeto por los animales 🐎🌳', 'Sabados y Domingos 9:00 Am - 5:00 Pm', 38000.00, '3160548562', '', '', 'parque', '', 'Todo el año', '', 'WIFI, RESTAURANTE, SENDEROS,SHOWS , GRANJA', '69b180dcc2b8d_1773240540.png', 'activo', '2026-03-11 09:49:00'),
(13, 'Parque La Alhambra Ecoparque', 'Kilómetro 25 vía Bogotá-Girardot', 'dfghnjmk', 'Sabados y Domingos 9:00 Am - 5:00 Pm', 38000.00, '3160548562', '', 'https://www.booking.com/hotel/co/ghl-club-el-puente.es.html?aid=2276248&label=msn-6lvF3*iSXxi56JO_G5RutQ-80127047503826%3Atikwd-80127193965363%3Aloc-43%3Aneo%3Amte%3Alp142141%3Adec%3Acid578255240%3Aagid1282031009823524&sid=ca2fa2b3d62614d0dd99d61b50cdb760&dest_id=-585192&dest_type=city&dist=0&group_adults=2&group_children=0&hapos=1&hpos=1&no_rooms=1&req_adults=2&req_children=0&room1=A%2CA&sb_price_type=total&sr_order=popularity&srepoch=1773179091&srpvid=5ac198c8ba6c023a&type=total&ucfs=1&activeTab=photosGallery#availability', '', '', 'Todo el año', '', 'WIFI, RESTAURANTE, SENDEROS,SHOWS , GRANJA', 'sitio_default.jpg', 'activo', '2026-03-13 18:30:39'),
(14, 'Parque La Alhambra Ecoparque', 'Kilómetro 25 vía Bogotá-Girardot', 'dfghnjmk', 'Sabados y Domingos 9:00 Am - 5:00 Pm', 38000.00, '3160548562', '', 'https://www.booking.com/hotel/co/ghl-club-el-puente.es.html?aid=2276248&label=msn-6lvF3*iSXxi56JO_G5RutQ-80127047503826%3Atikwd-80127193965363%3Aloc-43%3Aneo%3Amte%3Alp142141%3Adec%3Acid578255240%3Aagid1282031009823524&sid=ca2fa2b3d62614d0dd99d61b50cdb760&dest_id=-585192&dest_type=city&dist=0&group_adults=2&group_children=0&hapos=1&hpos=1&no_rooms=1&req_adults=2&req_children=0&room1=A%2CA&sb_price_type=total&sr_order=popularity&srepoch=1773179091&srpvid=5ac198c8ba6c023a&type=total&ucfs=1&activeTab=photosGallery#availability', '', '', 'Todo el año', '', 'WIFI, PISCINA, RESTAURANTE, ZONA DE ESTAR, INTERNET,GIMNACIO,BAR', 'sitio_default.jpg', 'activo', '2026-03-13 18:36:51');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `transportes`
--

CREATE TABLE `transportes` (
  `id` int NOT NULL,
  `tipo` enum('bus','taxi','tour','alquiler','tren','avion','barco','moto') COLLATE utf8mb4_unicode_ci NOT NULL,
  `empresa` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sitio_web` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `precio_aproximado` decimal(10,2) DEFAULT '0.00',
  `origen` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `destino` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duracion` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `frecuencia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacidad` int DEFAULT '0',
  `servicios` text COLLATE utf8mb4_unicode_ci,
  `horario_salida` time DEFAULT NULL,
  `horario_llegada` time DEFAULT NULL,
  `estado` enum('activo','inactivo') COLLATE utf8mb4_unicode_ci DEFAULT 'activo',
  `creado_en` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `transportes`
--

INSERT INTO `transportes` (`id`, `tipo`, `empresa`, `telefono`, `email`, `sitio_web`, `descripcion`, `precio_aproximado`, `origen`, `destino`, `duracion`, `frecuencia`, `capacidad`, `servicios`, `horario_salida`, `horario_llegada`, `estado`, `creado_en`) VALUES
(1, 'bus', 'Transportes Rápido', '3113334455', NULL, NULL, 'Servicio de buses urbanos', 5000.00, 'Girardot', 'Varios', '30 minutos', 'Cada 20 minutos', 0, NULL, NULL, NULL, 'activo', '2026-03-05 13:58:59'),
(2, 'taxi', 'Taxi Girardot', '3214567890', NULL, NULL, 'Servicio 24 horas', 15000.00, 'Cualquier punto', 'Cualquier punto', 'Variable', '24/7', 0, NULL, NULL, NULL, 'activo', '2026-03-05 13:58:59'),
(3, 'tour', 'Girardot Tours', '3155555555', NULL, NULL, 'Tours guiados', 80000.00, 'Punto de encuentro', 'Varios', '4 horas', 'Diario 9 AM', 0, NULL, NULL, NULL, 'activo', '2026-03-05 13:58:59'),
(4, 'bus', 'Alquiler Express', '313 219 9737', 'karentatianavalencia@gmail.com', 'https://web.whatsapp.com/', 'Buen servicio', 120000.00, 'Oficina', 'Todo destino', '24 horas', 'Diario', 4, 'WiFi,Estacionamiento', '19:37:00', '20:37:00', 'activo', '2026-03-05 13:58:59');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` text COLLATE utf8mb4_unicode_ci,
  `fecha_nacimiento` date DEFAULT NULL,
  `genero` enum('M','F','Otro') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  `ultimo_acceso` datetime DEFAULT NULL,
  `rol` enum('usuario','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'usuario',
  `estado` enum('activo','inactivo','suspendido','baneado') COLLATE utf8mb4_unicode_ci DEFAULT 'activo',
  `email_verificado` tinyint DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `telefono`, `direccion`, `fecha_nacimiento`, `genero`, `fecha_registro`, `ultimo_acceso`, `rol`, `estado`, `email_verificado`) VALUES
(1, 'Administrador', 'admin@almaviajera.com', 'admin123', NULL, NULL, NULL, NULL, '2026-03-05 13:58:59', '2026-03-17 10:27:19', 'admin', 'activo', 1),
(2, 'Usuario Demo', 'usuario@demo.com', 'usuario123', NULL, NULL, NULL, NULL, '2026-03-05 13:58:59', NULL, 'usuario', 'activo', 1),
(5, 'karen Tatiana Valencia Vargas', 'karentatianavalencia@gmail.com', 'Karen123', '313 219 9737', NULL, NULL, NULL, '2026-03-05 14:08:25', NULL, 'admin', 'activo', 1),
(6, 'Karen Tatiana Valencia Vargas', 'karentatianavalencia399@gmail.com', 'karen123', NULL, NULL, NULL, NULL, '2026-03-05 18:33:18', '2026-03-17 10:37:45', 'usuario', 'activo', 0),
(10, 'Jackson cantor', 'jackson@almaviajera.com', '12345678', '3219432953', NULL, NULL, NULL, '2026-03-06 09:43:58', '2026-03-06 09:44:31', 'admin', 'activo', 1),
(11, 'kaleth', 'osoriokaleth@gmail.com', '654321', NULL, NULL, NULL, NULL, '2026-03-11 15:27:28', '2026-03-11 15:27:45', 'usuario', 'activo', 0);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `clave` (`clave`);

--
-- Indices de la tabla `eventos`
--
ALTER TABLE `eventos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `hoteles`
--
ALTER TABLE `hoteles`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario` (`usuario_id`);

--
-- Indices de la tabla `recuperacion_password`
--
ALTER TABLE `recuperacion_password`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_usuario` (`usuario_id`);

--
-- Indices de la tabla `resenas`
--
ALTER TABLE `resenas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario` (`usuario_id`),
  ADD KEY `idx_referencia` (`tipo`,`referencia_id`);

--
-- Indices de la tabla `sitios_turisticos`
--
ALTER TABLE `sitios_turisticos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `transportes`
--
ALTER TABLE `transportes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `eventos`
--
ALTER TABLE `eventos`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `hoteles`
--
ALTER TABLE `hoteles`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=168;

--
-- AUTO_INCREMENT de la tabla `recuperacion_password`
--
ALTER TABLE `recuperacion_password`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `resenas`
--
ALTER TABLE `resenas`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sitios_turisticos`
--
ALTER TABLE `sitios_turisticos`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de la tabla `transportes`
--
ALTER TABLE `transportes`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `recuperacion_password`
--
ALTER TABLE `recuperacion_password`
  ADD CONSTRAINT `recuperacion_password_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `resenas`
--
ALTER TABLE `resenas`
  ADD CONSTRAINT `resenas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
