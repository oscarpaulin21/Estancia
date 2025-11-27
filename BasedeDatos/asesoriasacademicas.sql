-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 24-11-2025 a las 04:31:50
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `asesoriasacademicas`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignaturas`
--

CREATE TABLE `asignaturas` (
  `id_asignatura` bigint(20) UNSIGNED NOT NULL,
  `clave` varchar(32) NOT NULL,
  `nombre` varchar(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `asignaturas`
--

INSERT INTO `asignaturas` (`id_asignatura`, `clave`, `nombre`) VALUES
(1, 'CALC1', 'Cálculo Diferencial'),
(2, 'PROG1', 'Programación I'),
(3, 'FIS1', 'Física I'),
(4, 'PROG2', 'Programación II'),
(5, 'BD1', 'Bases de Datos I'),
(6, '', 'Lenguajes y Automatas'),
(7, 'LAD', 'Liderazgo de Alto Desempeño');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `disponibilidades`
--

CREATE TABLE `disponibilidades` (
  `id_disponibilidad` bigint(20) UNSIGNED NOT NULL,
  `id_profesor` bigint(20) UNSIGNED NOT NULL,
  `periodo` varchar(20) NOT NULL,
  `archivo_nombre` varchar(255) NOT NULL,
  `archivo_mime` varchar(100) NOT NULL DEFAULT 'application/pdf',
  `archivo_ruta` varchar(500) NOT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `disponibilidades`
--

INSERT INTO `disponibilidades` (`id_disponibilidad`, `id_profesor`, `periodo`, `archivo_nombre`, `archivo_mime`, `archivo_ruta`, `subido_en`) VALUES
(1, 2, '2025Q1', 'disp_jlopez_2025Q1.pdf', 'application/pdf', '/files/disp/disp_jlopez_2025Q1.pdf', '2025-10-17 14:18:46'),
(2, 4, '2025Q1', 'disp_mruiz_2025Q1.pdf', 'application/pdf', '/files/disp/disp_mruiz_2025Q1.pdf', '2025-10-17 14:18:46'),
(3, 7, '2025Q1', 'disp_oscar_2025Q1.pdf', 'application/pdf', '/files/disp/2025Q1/disp_oscar.pdf', '2025-10-17 15:17:04'),
(4, 8, '2025Q1', 'disp_ana_2025Q1.pdf', 'application/pdf', '/files/disp/2025Q1/disp_ana.pdf', '2025-10-17 15:17:04'),
(10, 18, '2025Q4', 'disp_ricardominauro_2025Q4.pdf', 'application/pdf', '/files/disp/2025Q4/disp_ricardominauro_2025Q4.pdf', '2025-11-21 09:46:07'),
(11, 18, '2025Q4', 'disp_ricardominauro_2025Q4.pdf', 'application/pdf', '/files/disp/2025Q4/disp_ricardominauro_2025Q4.pdf', '2025-11-21 09:49:40');

--
-- Disparadores `disponibilidades`
--
DELIMITER $$
CREATE TRIGGER `trg_disp_profesor_role` BEFORE INSERT ON `disponibilidades` FOR EACH ROW BEGIN
  IF (SELECT rol FROM usuarios WHERE id_usuario = NEW.id_profesor) <> 'PROFESOR' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'id_profesor debe tener rol PROFESOR';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `profesor_asignatura`
--

CREATE TABLE `profesor_asignatura` (
  `id_profesor` bigint(20) UNSIGNED NOT NULL,
  `id_asignatura` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `profesor_asignatura`
--

INSERT INTO `profesor_asignatura` (`id_profesor`, `id_asignatura`) VALUES
(2, 1),
(2, 2),
(4, 3),
(7, 1),
(7, 5),
(8, 4),
(8, 5),
(18, 2),
(18, 4),
(18, 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes`
--

CREATE TABLE `solicitudes` (
  `id_solicitud` bigint(20) UNSIGNED NOT NULL,
  `id_alumno` bigint(20) UNSIGNED NOT NULL,
  `id_profesor` bigint(20) UNSIGNED NOT NULL,
  `id_asignatura` bigint(20) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `comentarios` text DEFAULT NULL,
  `estatus` enum('PENDIENTE','ACEPTADA','RECHAZADA') NOT NULL DEFAULT 'PENDIENTE',
  `creada_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizada_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `solicitudes`
--

INSERT INTO `solicitudes` (`id_solicitud`, `id_alumno`, `id_profesor`, `id_asignatura`, `fecha`, `hora`, `comentarios`, `estatus`, `creada_en`, `actualizada_en`) VALUES
(1, 3, 2, 1, '2025-03-10', '10:00:00', NULL, 'ACEPTADA', '2025-10-17 14:18:46', '2025-10-17 14:18:46'),
(2, 3, 2, 2, '2025-03-12', '12:00:00', NULL, 'PENDIENTE', '2025-10-17 14:18:46', '2025-10-17 14:18:46'),
(3, 5, 4, 3, '2025-03-11', '09:30:00', NULL, 'RECHAZADA', '2025-10-17 14:18:46', '2025-10-17 14:18:46'),
(4, 5, 2, 1, '2025-03-15', '08:00:00', NULL, 'ACEPTADA', '2025-10-17 14:18:46', '2025-10-17 14:18:46'),
(5, 17, 18, 4, '2025-11-30', '17:33:00', NULL, '', '2025-11-04 11:58:03', '2025-11-14 22:41:50'),
(14, 17, 18, 4, '2025-11-10', '17:00:00', 'ola', '', '2025-11-10 17:37:39', '2025-11-14 22:42:04'),
(15, 17, 18, 4, '2025-11-25', '13:00:00', 'No me quedo claro un tema', '', '2025-11-10 18:41:36', '2025-11-14 22:41:36'),
(16, 17, 2, 2, '2025-11-15', '17:00:00', 'no me quedó claro el primer tema', 'PENDIENTE', '2025-11-14 23:07:59', '2025-11-14 23:07:59'),
(17, 17, 18, 4, '2025-11-15', '17:00:00', NULL, 'ACEPTADA', '2025-11-14 23:34:37', '2025-11-15 10:35:15'),
(18, 17, 18, 4, '2025-11-18', '17:00:00', 'hola, buenas tardes', 'ACEPTADA', '2025-11-17 15:21:04', '2025-11-17 16:03:33'),
(19, 17, 18, 2, '2025-11-18', '16:00:00', 'nO ME QUEDO CLARO UN TEMA DEL PRIMER PARCIAL', 'RECHAZADA', '2025-11-18 11:48:08', '2025-11-18 11:48:55'),
(20, 17, 18, 4, '2025-11-19', '14:30:00', 'hola buenas tardes', 'ACEPTADA', '2025-11-18 11:50:24', '2025-11-18 11:50:45'),
(21, 32, 18, 4, '2025-11-21', '17:00:00', 'dwadagfdsgsw', 'PENDIENTE', '2025-11-19 21:37:42', '2025-11-19 21:37:42'),
(22, 17, 18, 4, '2025-11-21', '17:00:00', 'Solicito asesoría', 'ACEPTADA', '2025-11-21 09:54:43', '2025-11-21 09:55:58');

--
-- Disparadores `solicitudes`
--
DELIMITER $$
CREATE TRIGGER `trg_sol_roles_ins` BEFORE INSERT ON `solicitudes` FOR EACH ROW BEGIN
  IF (SELECT rol FROM usuarios WHERE id_usuario = NEW.id_alumno) <> 'ALUMNO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'id_alumno debe tener rol ALUMNO';
  END IF;
  IF (SELECT rol FROM usuarios WHERE id_usuario = NEW.id_profesor) <> 'PROFESOR' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'id_profesor debe tener rol PROFESOR';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_sol_roles_upd` BEFORE UPDATE ON `solicitudes` FOR EACH ROW BEGIN
  IF (SELECT rol FROM usuarios WHERE id_usuario = NEW.id_alumno) <> 'ALUMNO' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'id_alumno debe tener rol ALUMNO';
  END IF;
  IF (SELECT rol FROM usuarios WHERE id_usuario = NEW.id_profesor) <> 'PROFESOR' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'id_profesor debe tener rol PROFESOR';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_detalle`
--

CREATE TABLE `solicitudes_detalle` (
  `id_solicitud` bigint(20) UNSIGNED NOT NULL,
  `cuatrimestre` varchar(10) DEFAULT NULL,
  `anio` year(4) DEFAULT NULL,
  `hora_entrada` time DEFAULT NULL,
  `hora_salida` time DEFAULT NULL,
  `total_horas` decimal(4,2) DEFAULT NULL,
  `calificacion_p1` decimal(5,2) DEFAULT NULL,
  `recomendaciones` text DEFAULT NULL,
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `solicitudes_detalle`
--

INSERT INTO `solicitudes_detalle` (`id_solicitud`, `cuatrimestre`, `anio`, `hora_entrada`, `hora_salida`, `total_horas`, `calificacion_p1`, `recomendaciones`, `actualizado_en`) VALUES
(1, '3', '2025', '10:05:00', '11:35:00', 1.50, 95.00, 'Repasar límites y regla de la cadena.', '2025-10-17 14:18:46'),
(4, '3', '2025', '08:00:00', '09:10:00', 1.17, 90.00, 'Resolver ejercicios extra de derivadas.', '2025-10-17 14:18:46'),
(5, '7', '2025', '17:37:00', '18:37:00', 1.00, 6.00, 'Estudiar mas sobre el tema MVC', '2025-11-17 15:38:47'),
(17, '7', '2025', '17:00:00', '18:00:00', 1.00, 6.00, 'Repasar el temario MVC', '2025-11-20 11:42:06'),
(20, '7', '2025', '14:30:00', '15:30:00', 1.00, 6.00, NULL, '2025-11-18 12:04:16'),
(22, '7', '2025', '17:00:00', '18:00:00', 1.00, 5.00, 'Realizar mas practicas sobre el', '2025-11-21 09:59:28');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `matricula` varchar(32) DEFAULT NULL,
  `sexo` enum('M','F','O') DEFAULT 'O',
  `cuatrimestre` varchar(10) DEFAULT NULL,
  `grupo` varchar(10) DEFAULT NULL,
  `area_academica` varchar(120) DEFAULT NULL,
  `rol` enum('ADMIN','PROFESOR','ALUMNO') NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `username`, `password_hash`, `nombre`, `matricula`, `sexo`, `cuatrimestre`, `grupo`, `area_academica`, `rol`, `activo`, `creado_en`, `actualizado_en`) VALUES
(1, 'admin', '$2y$10$abcdefghijklmnopqrstuvwx1234567890ABCDEabcde/FGHIJK', 'Administrador General', NULL, 'O', NULL, NULL, NULL, 'ADMIN', 1, '2025-10-17 14:18:45', '2025-10-17 14:18:45'),
(2, 'jlopez', '$2y$10$1234567890ABCDEFGHIJKLMNOPQRSTUVabcdefghiJKLMNOpqrs', 'Juan López', 'PROF001', 'M', NULL, NULL, 'Matemáticas', 'PROFESOR', 1, '2025-10-17 14:18:45', '2025-10-17 14:18:45'),
(3, 'mgarcia', '$2y$10$ZYXWVUTSRQPONMLKJIHGFEdcba9876543210zyxwvut/QRSTU', 'María García', 'ALU001', 'F', '3', '3A', NULL, 'ALUMNO', 1, '2025-10-17 14:18:45', '2025-10-17 14:18:45'),
(4, 'mruiz', '$2y$10$AbCdEfGhIjKlMnOpQrStUvWxYz00112233445566778899aa', 'Miguel Ruiz', 'PROF002', 'M', NULL, NULL, 'Física', 'PROFESOR', 1, '2025-10-17 14:18:45', '2025-10-17 14:18:45'),
(5, 'pcortez', '$2y$10$aa11bb22cc33dd44ee55ff66gg77hh88ii99jj00kkllmmnn', 'Paola Cortez', 'ALU002', 'F', '5', '5B', NULL, 'ALUMNO', 1, '2025-10-17 14:18:45', '2025-10-17 14:18:45'),
(6, 'admin.mar', '$2y$demoHashAdmin', 'María Ríos', NULL, 'O', NULL, NULL, NULL, 'ADMIN', 1, '2025-10-17 15:17:03', '2025-10-17 15:17:03'),
(7, 'profe.oscar', '$2y$demoHashProfe', 'Óscar Luna', NULL, 'M', NULL, NULL, 'Matemáticas', 'PROFESOR', 1, '2025-10-17 15:17:03', '2025-10-17 15:17:03'),
(8, 'profe.ana', '$2y$demoHashProfe', 'Ana Peña', NULL, 'F', NULL, NULL, 'Informática', 'PROFESOR', 1, '2025-10-17 15:17:03', '2025-10-17 15:17:03'),
(9, 'alumno.marco', '$2y$demoHashAlum', 'Marco Vázquez', 'MAT0001', 'M', '3', 'A1', NULL, 'ALUMNO', 1, '2025-10-17 15:17:03', '2025-10-17 15:17:03'),
(10, 'alumno.carla', '$2y$demoHashAlum', 'Carla Duarte', 'MAT0002', 'F', '3', 'A1', NULL, 'ALUMNO', 1, '2025-10-17 15:17:03', '2025-10-17 15:17:03'),
(11, 'alumno.pedro', '$2y$demoHashAlum', 'Pedro Zamora', 'MAT0003', 'M', '3', 'A2', NULL, 'ALUMNO', 1, '2025-10-17 15:17:03', '2025-10-17 15:17:03'),
(13, 'Ferrara', '$2y$10$XXe9IaecWSm2CLckwhDQJuYz8G7xMAL9w5NDniJfzLSuS8MddxpSe', 'JOSE EMILIANO FERRARA RODRIGUEZ', NULL, 'O', NULL, NULL, NULL, 'ALUMNO', 1, '2025-10-30 12:08:41', '2025-10-30 12:08:41'),
(15, 'Axa', '$2y$10$Mxjfwv99fZ85VIWM5STug.XWKrYEgLX/gSOx5Zr4aSklagK6GljKS', 'Axa Nagai Lamadrid Avila', NULL, 'O', NULL, NULL, NULL, 'ADMIN', 1, '2025-10-30 12:14:08', '2025-10-30 12:14:08'),
(16, 'Axa Lamadrid', '$2y$10$fe.Xk8/qtFFI/tI/jwiSAOC10Bx/uTo69Kp1Pyyw9ojo3OX3KprNm', 'Axa Nagai Lamadrid Avila', NULL, 'O', NULL, NULL, NULL, 'ALUMNO', 1, '2025-11-04 10:37:39', '2025-11-04 10:37:39'),
(17, 'Oscar Paulin', '$2y$10$7tUcrn2Twf0.0Xi9wS7Wruty1vN0hBvXD69LW2ooXQsS9RhgmBA.O', 'Oscar Fernando Paulin Ramírez', 'PROO220931', 'M', '7', 'A', '', 'ALUMNO', 1, '2025-11-04 10:46:16', '2025-11-18 11:22:25'),
(18, 'RicardoMinauro', '$2y$10$oFu4frWQOSw76nfs4D16D.1A.2P0CaL81jlznUxgXg/V2hDy73Nwi', 'Cesar Ricardo Minauro', 'CROO220931', 'M', NULL, NULL, 'ITI', 'PROFESOR', 1, '2025-11-04 10:47:45', '2025-11-18 11:25:37'),
(19, 'adminsito', '$2y$10$AGB.EDfyFJFO6VtgwJQj5eEN/C9D/9kBkpONdtm/bLCZtgUkXOjOi', 'Administrador General', NULL, 'O', NULL, NULL, NULL, 'ADMIN', 1, '2025-11-04 12:50:45', '2025-11-04 12:50:45'),
(21, 'Axel Dimas', '$2y$10$tfYT3fQh/.sivIw.8i3c2.YtpRJU6.XRUnx1b/lfoKKNr3o61U2uW', 'Axel Dimas', 'DSAO220000', 'M', '7', 'D', NULL, 'ALUMNO', 1, '2025-11-05 23:15:22', '2025-11-05 23:28:19'),
(23, 'AxaLamadrid', '$2y$10$7OvalWMcOpF.RpRjcCKQQemMiO0w4VHm1FD6ByZjoCXW1OAqvVdhm', 'AxaLamadrid', 'Axa123', 'F', '7', 'D', NULL, 'ALUMNO', 1, '2025-11-06 12:01:46', '2025-11-06 12:01:46'),
(26, 'MarcoRomero', '$2y$10$Um3UJ2sQ.HRMExVnckzSK.S9kayrbhVm.Q0CTY8p2fl0iXH7qss9K', 'Marco Antonio Romero Vazquez', 'MARV123', 'M', '7', 'D', NULL, 'ALUMNO', 1, '2025-11-11 16:05:21', '2025-11-13 11:46:29'),
(27, 'Hyunjin', '$2y$10$diEfPFMsdPzwIo5EllujX.dVD8ydmDBWyiBQO8wfzEjPUoyMrGche', 'Hyunjin Lamadrid Paulin', NULL, 'M', NULL, NULL, NULL, 'ADMIN', 1, '2025-11-12 15:25:54', '2025-11-13 11:57:01'),
(28, 'adonisPL', '$2y$10$qo4ze8QoJ6o52XEJjLDuk.faKsWvBFDx8ABJW1/mP0ez6diJj.OSK', 'Adonis Paulin Lamadrid', 'APLO220', 'M', '7', 'D', NULL, 'ALUMNO', 1, '2025-11-13 12:00:30', '2025-11-13 12:00:30'),
(29, 'LucaPaulin', '$2y$10$MRcqr.RDswAml.dlyXc9aeCEpm916L4AOQtjWgv/e3s3/01QTTY2O', 'Luca Paulin Lamadrid', 'LPL123', 'M', '7', 'D', NULL, 'ALUMNO', 1, '2025-11-13 12:12:35', '2025-11-14 15:50:27'),
(30, 'MarissaRamírez', '$2y$10$PJmrSrk27CIaiedfV6OAbeg3X1wKMnKUTpKYbmt/q.7wJyKYLqgSa', 'Marissa Ramírez Cabrera', NULL, 'O', NULL, NULL, NULL, 'ALUMNO', 1, '2025-11-14 16:11:04', '2025-11-14 16:11:04'),
(31, 'FernandoOrtega', '$2y$10$Ydlhcj2zhn8WRBxiP9qtGeAKJG..Mtwb4TrHpmfOLcI.0VQb6pGlm', 'Fernando Alonso Ortega Muñoz', NULL, 'M', NULL, NULL, NULL, 'ADMIN', 1, '2025-11-14 22:27:55', '2025-11-14 22:27:55'),
(32, 'Dimas', '$2y$10$qUyZtGaCWYljkPLHyfImCOKa06Sg7V4HJM.Ykbe5ecSPmAvV2ELba', 'Axal Gadiel Dimas Salgado', 'DSAO22123', 'O', '7', 'D', '', 'ALUMNO', 1, '2025-11-19 21:36:05', '2025-11-19 21:38:32');

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_estadisticas_profesor`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_estadisticas_profesor` (
`id_profesor` bigint(20) unsigned
,`profesor` varchar(120)
,`anio` year(4)
,`cuatrimestre` varchar(10)
,`total_recibidas` bigint(21)
,`pendientes` decimal(23,0)
,`aceptadas` decimal(23,0)
,`rechazadas` decimal(23,0)
,`pct_aceptacion` decimal(29,2)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_resumen_cuatrimestre`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_resumen_cuatrimestre` (
`anio` year(4)
,`cuatrimestre` varchar(10)
,`alumnos_con_solicitud` bigint(21)
,`total_aceptadas` decimal(23,0)
,`total_rechazadas` decimal(23,0)
,`total_pendientes` decimal(23,0)
,`sesiones_con_asistencia` decimal(22,0)
,`pct_alumnos_asistieron` decimal(28,2)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vw_solicitudes_por_asignatura`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vw_solicitudes_por_asignatura` (
`anio` year(4)
,`cuatrimestre` varchar(10)
,`id_asignatura` bigint(20) unsigned
,`clave` varchar(32)
,`asignatura` varchar(160)
,`total_solicitudes` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_estadisticas_profesor`
--
DROP TABLE IF EXISTS `vw_estadisticas_profesor`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_estadisticas_profesor`  AS SELECT `s`.`id_profesor` AS `id_profesor`, `u`.`nombre` AS `profesor`, `sd`.`anio` AS `anio`, `sd`.`cuatrimestre` AS `cuatrimestre`, count(0) AS `total_recibidas`, sum(`s`.`estatus` = 'PENDIENTE') AS `pendientes`, sum(`s`.`estatus` = 'ACEPTADA') AS `aceptadas`, sum(`s`.`estatus` = 'RECHAZADA') AS `rechazadas`, CASE WHEN count(0) = 0 THEN 0 ELSE round(sum(`s`.`estatus` = 'ACEPTADA') / count(0) * 100,2) END AS `pct_aceptacion` FROM ((`solicitudes` `s` join `usuarios` `u` on(`u`.`id_usuario` = `s`.`id_profesor`)) left join `solicitudes_detalle` `sd` on(`sd`.`id_solicitud` = `s`.`id_solicitud`)) GROUP BY `s`.`id_profesor`, `u`.`nombre`, `sd`.`anio`, `sd`.`cuatrimestre` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_resumen_cuatrimestre`
--
DROP TABLE IF EXISTS `vw_resumen_cuatrimestre`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_resumen_cuatrimestre`  AS SELECT `sd`.`anio` AS `anio`, `sd`.`cuatrimestre` AS `cuatrimestre`, count(distinct `s`.`id_alumno`) AS `alumnos_con_solicitud`, sum(`s`.`estatus` = 'ACEPTADA') AS `total_aceptadas`, sum(`s`.`estatus` = 'RECHAZADA') AS `total_rechazadas`, sum(`s`.`estatus` = 'PENDIENTE') AS `total_pendientes`, sum(case when `s`.`estatus` = 'ACEPTADA' and coalesce(`sd`.`total_horas`,0) > 0 then 1 else 0 end) AS `sesiones_con_asistencia`, CASE WHEN count(distinct `s`.`id_alumno`) = 0 THEN 0 ELSE round(sum(case when `s`.`estatus` = 'ACEPTADA' and coalesce(`sd`.`total_horas`,0) > 0 then 1 else 0 end) / count(distinct `s`.`id_alumno`) * 100,2) END AS `pct_alumnos_asistieron` FROM (`solicitudes` `s` left join `solicitudes_detalle` `sd` on(`sd`.`id_solicitud` = `s`.`id_solicitud`)) GROUP BY `sd`.`anio`, `sd`.`cuatrimestre` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vw_solicitudes_por_asignatura`
--
DROP TABLE IF EXISTS `vw_solicitudes_por_asignatura`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_solicitudes_por_asignatura`  AS SELECT `sd`.`anio` AS `anio`, `sd`.`cuatrimestre` AS `cuatrimestre`, `a`.`id_asignatura` AS `id_asignatura`, `a`.`clave` AS `clave`, `a`.`nombre` AS `asignatura`, count(0) AS `total_solicitudes` FROM ((`solicitudes` `s` join `asignaturas` `a` on(`a`.`id_asignatura` = `s`.`id_asignatura`)) left join `solicitudes_detalle` `sd` on(`sd`.`id_solicitud` = `s`.`id_solicitud`)) GROUP BY `sd`.`anio`, `sd`.`cuatrimestre`, `a`.`id_asignatura`, `a`.`clave`, `a`.`nombre` ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `asignaturas`
--
ALTER TABLE `asignaturas`
  ADD PRIMARY KEY (`id_asignatura`),
  ADD UNIQUE KEY `clave` (`clave`);

--
-- Indices de la tabla `disponibilidades`
--
ALTER TABLE `disponibilidades`
  ADD PRIMARY KEY (`id_disponibilidad`),
  ADD KEY `idx_disp_profesor_periodo` (`id_profesor`,`periodo`),
  ADD KEY `idx_disp_prof_fecha` (`id_profesor`,`subido_en`),
  ADD KEY `idx_disp_prof_periodo` (`id_profesor`,`periodo`,`subido_en`);

--
-- Indices de la tabla `profesor_asignatura`
--
ALTER TABLE `profesor_asignatura`
  ADD PRIMARY KEY (`id_profesor`,`id_asignatura`),
  ADD KEY `fk_pa_asignatura` (`id_asignatura`);

--
-- Indices de la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD KEY `fk_sol_asignatura` (`id_asignatura`),
  ADD KEY `idx_sol_profesor` (`id_profesor`,`estatus`,`fecha`),
  ADD KEY `idx_sol_alumno` (`id_alumno`,`estatus`,`fecha`);

--
-- Indices de la tabla `solicitudes_detalle`
--
ALTER TABLE `solicitudes_detalle`
  ADD PRIMARY KEY (`id_solicitud`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_usuarios_rol` (`rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `asignaturas`
--
ALTER TABLE `asignaturas`
  MODIFY `id_asignatura` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `disponibilidades`
--
ALTER TABLE `disponibilidades`
  MODIFY `id_disponibilidad` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  MODIFY `id_solicitud` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `disponibilidades`
--
ALTER TABLE `disponibilidades`
  ADD CONSTRAINT `fk_disp_profesor` FOREIGN KEY (`id_profesor`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `profesor_asignatura`
--
ALTER TABLE `profesor_asignatura`
  ADD CONSTRAINT `fk_pa_asignatura` FOREIGN KEY (`id_asignatura`) REFERENCES `asignaturas` (`id_asignatura`),
  ADD CONSTRAINT `fk_pa_profesor` FOREIGN KEY (`id_profesor`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  ADD CONSTRAINT `fk_sol_alumno` FOREIGN KEY (`id_alumno`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `fk_sol_asignatura` FOREIGN KEY (`id_asignatura`) REFERENCES `asignaturas` (`id_asignatura`),
  ADD CONSTRAINT `fk_sol_profesor` FOREIGN KEY (`id_profesor`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `solicitudes_detalle`
--
ALTER TABLE `solicitudes_detalle`
  ADD CONSTRAINT `fk_det_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes` (`id_solicitud`),
  ADD CONSTRAINT `fk_sol_det` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes` (`id_solicitud`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
