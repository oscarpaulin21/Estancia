-- Backup generado: 2025-11-27 04:41:31
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `asignaturas`;
CREATE TABLE `asignaturas` (
  `id_asignatura` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(32) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  PRIMARY KEY (`id_asignatura`),
  UNIQUE KEY `clave` (`clave`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `asignaturas` (`id_asignatura`,`clave`,`nombre`) VALUES ('1','CALC1','Cálculo Diferencial');
INSERT INTO `asignaturas` (`id_asignatura`,`clave`,`nombre`) VALUES ('2','PROG1','Programación I');
INSERT INTO `asignaturas` (`id_asignatura`,`clave`,`nombre`) VALUES ('3','FIS1','Física I');
INSERT INTO `asignaturas` (`id_asignatura`,`clave`,`nombre`) VALUES ('4','PROG2','Programación II');
INSERT INTO `asignaturas` (`id_asignatura`,`clave`,`nombre`) VALUES ('5','BD1','Bases de Datos I');
INSERT INTO `asignaturas` (`id_asignatura`,`clave`,`nombre`) VALUES ('7','LAD','Liderazgo de Alto Desempeño');
INSERT INTO `asignaturas` (`id_asignatura`,`clave`,`nombre`) VALUES ('8','POO','Programación Orientada a Objetos');
INSERT INTO `asignaturas` (`id_asignatura`,`clave`,`nombre`) VALUES ('10','ESTII','Estancia II');

DROP TABLE IF EXISTS `disponibilidades`;
CREATE TABLE `disponibilidades` (
  `id_disponibilidad` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_profesor` bigint(20) unsigned NOT NULL,
  `periodo` varchar(20) NOT NULL,
  `archivo_nombre` varchar(255) NOT NULL,
  `archivo_mime` varchar(100) NOT NULL DEFAULT 'application/pdf',
  `archivo_ruta` varchar(500) NOT NULL,
  `subido_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_disponibilidad`),
  KEY `idx_disp_profesor_periodo` (`id_profesor`,`periodo`),
  KEY `idx_disp_prof_fecha` (`id_profesor`,`subido_en`),
  KEY `idx_disp_prof_periodo` (`id_profesor`,`periodo`,`subido_en`),
  CONSTRAINT `fk_disp_profesor` FOREIGN KEY (`id_profesor`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `disponibilidades` (`id_disponibilidad`,`id_profesor`,`periodo`,`archivo_nombre`,`archivo_mime`,`archivo_ruta`,`subido_en`) VALUES ('1','2','2025Q1','disp_jlopez_2025Q1.pdf','application/pdf','/files/disp/disp_jlopez_2025Q1.pdf','2025-10-17 14:18:46');
INSERT INTO `disponibilidades` (`id_disponibilidad`,`id_profesor`,`periodo`,`archivo_nombre`,`archivo_mime`,`archivo_ruta`,`subido_en`) VALUES ('2','4','2025Q1','disp_mruiz_2025Q1.pdf','application/pdf','/files/disp/disp_mruiz_2025Q1.pdf','2025-10-17 14:18:46');
INSERT INTO `disponibilidades` (`id_disponibilidad`,`id_profesor`,`periodo`,`archivo_nombre`,`archivo_mime`,`archivo_ruta`,`subido_en`) VALUES ('3','7','2025Q1','disp_oscar_2025Q1.pdf','application/pdf','/files/disp/2025Q1/disp_oscar.pdf','2025-10-17 15:17:04');
INSERT INTO `disponibilidades` (`id_disponibilidad`,`id_profesor`,`periodo`,`archivo_nombre`,`archivo_mime`,`archivo_ruta`,`subido_en`) VALUES ('4','8','2025Q1','disp_ana_2025Q1.pdf','application/pdf','/files/disp/2025Q1/disp_ana.pdf','2025-10-17 15:17:04');
INSERT INTO `disponibilidades` (`id_disponibilidad`,`id_profesor`,`periodo`,`archivo_nombre`,`archivo_mime`,`archivo_ruta`,`subido_en`) VALUES ('10','18','2025Q4','disp_ricardominauro_2025Q4.pdf','application/pdf','/files/disp/2025Q4/disp_ricardominauro_2025Q4.pdf','2025-11-21 09:46:07');
INSERT INTO `disponibilidades` (`id_disponibilidad`,`id_profesor`,`periodo`,`archivo_nombre`,`archivo_mime`,`archivo_ruta`,`subido_en`) VALUES ('13','18','2025Q4','disp_ricardominauro_2025Q4.pdf','application/pdf','/files/disp/2025Q4/disp_ricardominauro_2025Q4.pdf','2025-11-23 23:04:51');

DROP TABLE IF EXISTS `profesor_asignatura`;
CREATE TABLE `profesor_asignatura` (
  `id_profesor` bigint(20) unsigned NOT NULL,
  `id_asignatura` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id_profesor`,`id_asignatura`),
  KEY `fk_pa_asignatura` (`id_asignatura`),
  CONSTRAINT `fk_pa_asignatura` FOREIGN KEY (`id_asignatura`) REFERENCES `asignaturas` (`id_asignatura`),
  CONSTRAINT `fk_pa_profesor` FOREIGN KEY (`id_profesor`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('2','1');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('2','2');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('4','3');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('7','1');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('7','5');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('8','4');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('8','5');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('18','2');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('18','4');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('18','5');
INSERT INTO `profesor_asignatura` (`id_profesor`,`id_asignatura`) VALUES ('18','8');

DROP TABLE IF EXISTS `solicitudes`;
CREATE TABLE `solicitudes` (
  `id_solicitud` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_alumno` bigint(20) unsigned NOT NULL,
  `id_profesor` bigint(20) unsigned NOT NULL,
  `id_asignatura` bigint(20) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `comentarios` text DEFAULT NULL,
  `estatus` enum('PENDIENTE','ACEPTADA','RECHAZADA') NOT NULL DEFAULT 'PENDIENTE',
  `creada_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizada_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_solicitud`),
  KEY `fk_sol_asignatura` (`id_asignatura`),
  KEY `idx_sol_profesor` (`id_profesor`,`estatus`,`fecha`),
  KEY `idx_sol_alumno` (`id_alumno`,`estatus`,`fecha`),
  CONSTRAINT `fk_sol_alumno` FOREIGN KEY (`id_alumno`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `fk_sol_asignatura` FOREIGN KEY (`id_asignatura`) REFERENCES `asignaturas` (`id_asignatura`),
  CONSTRAINT `fk_sol_profesor` FOREIGN KEY (`id_profesor`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('1','3','2','1','2025-03-10','10:00:00',NULL,'ACEPTADA','2025-10-17 14:18:46','2025-10-17 14:18:46');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('2','3','2','2','2025-03-12','12:00:00',NULL,'PENDIENTE','2025-10-17 14:18:46','2025-10-17 14:18:46');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('3','5','4','3','2025-03-11','09:30:00',NULL,'RECHAZADA','2025-10-17 14:18:46','2025-10-17 14:18:46');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('4','5','2','1','2025-03-15','08:00:00',NULL,'ACEPTADA','2025-10-17 14:18:46','2025-10-17 14:18:46');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('5','17','18','4','2025-11-30','17:33:00',NULL,'','2025-11-04 11:58:03','2025-11-14 22:41:50');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('14','17','18','4','2025-11-10','17:00:00','ola','','2025-11-10 17:37:39','2025-11-14 22:42:04');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('15','17','18','4','2025-11-25','13:00:00','No me quedo claro un tema','','2025-11-10 18:41:36','2025-11-14 22:41:36');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('16','17','2','2','2025-11-15','17:00:00','no me quedó claro el primer tema','PENDIENTE','2025-11-14 23:07:59','2025-11-14 23:07:59');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('17','17','18','4','2025-11-15','17:00:00',NULL,'ACEPTADA','2025-11-14 23:34:37','2025-11-15 10:35:15');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('18','17','18','4','2025-11-18','17:00:00','hola, buenas tardes','ACEPTADA','2025-11-17 15:21:04','2025-11-17 16:03:33');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('19','17','18','2','2025-11-18','16:00:00','nO ME QUEDO CLARO UN TEMA DEL PRIMER PARCIAL','RECHAZADA','2025-11-18 11:48:08','2025-11-18 11:48:55');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('20','17','18','4','2025-11-19','14:30:00','hola buenas tardes','ACEPTADA','2025-11-18 11:50:24','2025-11-18 11:50:45');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('21','32','18','4','2025-11-21','17:00:00','dwadagfdsgsw','PENDIENTE','2025-11-19 21:37:42','2025-11-19 21:37:42');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('22','17','18','4','2025-11-21','17:00:00','Solicito asesoría','ACEPTADA','2025-11-21 09:54:43','2025-11-21 09:55:58');
INSERT INTO `solicitudes` (`id_solicitud`,`id_alumno`,`id_profesor`,`id_asignatura`,`fecha`,`hora`,`comentarios`,`estatus`,`creada_en`,`actualizada_en`) VALUES ('23','17','18','8','2025-11-24','13:30:00','Tengo duda','PENDIENTE','2025-11-23 23:52:28','2025-11-23 23:52:28');

DROP TABLE IF EXISTS `solicitudes_detalle`;
CREATE TABLE `solicitudes_detalle` (
  `id_solicitud` bigint(20) unsigned NOT NULL,
  `cuatrimestre` varchar(10) DEFAULT NULL,
  `anio` year(4) DEFAULT NULL,
  `hora_entrada` time DEFAULT NULL,
  `hora_salida` time DEFAULT NULL,
  `total_horas` decimal(4,2) DEFAULT NULL,
  `calificacion_p1` decimal(5,2) DEFAULT NULL,
  `recomendaciones` text DEFAULT NULL,
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_solicitud`),
  CONSTRAINT `fk_det_solicitud` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes` (`id_solicitud`),
  CONSTRAINT `fk_sol_det` FOREIGN KEY (`id_solicitud`) REFERENCES `solicitudes` (`id_solicitud`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `solicitudes_detalle` (`id_solicitud`,`cuatrimestre`,`anio`,`hora_entrada`,`hora_salida`,`total_horas`,`calificacion_p1`,`recomendaciones`,`actualizado_en`) VALUES ('1','3','2025','10:05:00','11:35:00','1.50','95.00','Repasar límites y regla de la cadena.','2025-10-17 14:18:46');
INSERT INTO `solicitudes_detalle` (`id_solicitud`,`cuatrimestre`,`anio`,`hora_entrada`,`hora_salida`,`total_horas`,`calificacion_p1`,`recomendaciones`,`actualizado_en`) VALUES ('4','3','2025','08:00:00','09:10:00','1.17','90.00','Resolver ejercicios extra de derivadas.','2025-10-17 14:18:46');
INSERT INTO `solicitudes_detalle` (`id_solicitud`,`cuatrimestre`,`anio`,`hora_entrada`,`hora_salida`,`total_horas`,`calificacion_p1`,`recomendaciones`,`actualizado_en`) VALUES ('5','7','2025','17:37:00','18:37:00','1.00','6.00','Estudiar mas sobre el tema MVC','2025-11-17 15:38:47');
INSERT INTO `solicitudes_detalle` (`id_solicitud`,`cuatrimestre`,`anio`,`hora_entrada`,`hora_salida`,`total_horas`,`calificacion_p1`,`recomendaciones`,`actualizado_en`) VALUES ('17','7','2025','17:00:00','18:00:00','1.00','6.00','Repasar el temario MVC','2025-11-20 11:42:06');
INSERT INTO `solicitudes_detalle` (`id_solicitud`,`cuatrimestre`,`anio`,`hora_entrada`,`hora_salida`,`total_horas`,`calificacion_p1`,`recomendaciones`,`actualizado_en`) VALUES ('20','7','2025','13:30:00','14:30:00','1.00','6.00','Reforzar tema de grafos','2025-11-23 23:50:05');
INSERT INTO `solicitudes_detalle` (`id_solicitud`,`cuatrimestre`,`anio`,`hora_entrada`,`hora_salida`,`total_horas`,`calificacion_p1`,`recomendaciones`,`actualizado_en`) VALUES ('22','7','2025','17:00:00','18:00:00','1.00','5.00','Realizar mas practicas sobre el','2025-11-26 20:57:32');
INSERT INTO `solicitudes_detalle` (`id_solicitud`,`cuatrimestre`,`anio`,`hora_entrada`,`hora_salida`,`total_horas`,`calificacion_p1`,`recomendaciones`,`actualizado_en`) VALUES ('23','7','2025','13:30:00','14:30:00','1.00','6.00','Reforzar tema de Grafos','2025-11-26 04:12:06');

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id_usuario` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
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
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `username` (`username`),
  KEY `idx_usuarios_rol` (`rol`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('1','admin','$2y$10$abcdefghijklmnopqrstuvwx1234567890ABCDEabcde/FGHIJK','Administrador General',NULL,'O',NULL,NULL,NULL,'ADMIN','1','2025-10-17 14:18:45','2025-10-17 14:18:45');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('2','jlopez','$2y$10$1234567890ABCDEFGHIJKLMNOPQRSTUVabcdefghiJKLMNOpqrs','Juan López','PROF001','M',NULL,NULL,'Matemáticas','PROFESOR','1','2025-10-17 14:18:45','2025-10-17 14:18:45');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('3','mgarcia','$2y$10$ZYXWVUTSRQPONMLKJIHGFEdcba9876543210zyxwvut/QRSTU','María García','ALU001','F','3','3A',NULL,'ALUMNO','1','2025-10-17 14:18:45','2025-10-17 14:18:45');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('4','mruiz','$2y$10$AbCdEfGhIjKlMnOpQrStUvWxYz00112233445566778899aa','Miguel Ruiz','PROF002','M',NULL,NULL,'Física','PROFESOR','1','2025-10-17 14:18:45','2025-10-17 14:18:45');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('5','pcortez','$2y$10$aa11bb22cc33dd44ee55ff66gg77hh88ii99jj00kkllmmnn','Paola Cortez','ALU002','F','5','5B',NULL,'ALUMNO','1','2025-10-17 14:18:45','2025-10-17 14:18:45');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('6','admin.mar','$2y$demoHashAdmin','María Ríos',NULL,'O',NULL,NULL,NULL,'ADMIN','1','2025-10-17 15:17:03','2025-10-17 15:17:03');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('7','profe.oscar','$2y$demoHashProfe','Óscar Luna',NULL,'M',NULL,NULL,'Matemáticas','PROFESOR','1','2025-10-17 15:17:03','2025-10-17 15:17:03');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('8','profe.ana','$2y$demoHashProfe','Ana Peña',NULL,'F',NULL,NULL,'Informática','PROFESOR','1','2025-10-17 15:17:03','2025-10-17 15:17:03');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('9','alumno.marco','$2y$demoHashAlum','Marco Vázquez','MAT0001','M','3','A1',NULL,'ALUMNO','1','2025-10-17 15:17:03','2025-10-17 15:17:03');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('10','alumno.carla','$2y$demoHashAlum','Carla Duarte','MAT0002','F','3','A1',NULL,'ALUMNO','1','2025-10-17 15:17:03','2025-10-17 15:17:03');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('11','alumno.pedro','$2y$demoHashAlum','Pedro Zamora','MAT0003','M','3','A2',NULL,'ALUMNO','1','2025-10-17 15:17:03','2025-10-17 15:17:03');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('13','Ferrara','$2y$10$XXe9IaecWSm2CLckwhDQJuYz8G7xMAL9w5NDniJfzLSuS8MddxpSe','JOSE EMILIANO FERRARA RODRIGUEZ',NULL,'O',NULL,NULL,NULL,'ALUMNO','1','2025-10-30 12:08:41','2025-10-30 12:08:41');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('15','Axa','$2y$10$Mxjfwv99fZ85VIWM5STug.XWKrYEgLX/gSOx5Zr4aSklagK6GljKS','Axa Nagai Lamadrid Avila',NULL,'O',NULL,NULL,NULL,'ADMIN','1','2025-10-30 12:14:08','2025-10-30 12:14:08');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('16','Axa Lamadrid','$2y$10$fe.Xk8/qtFFI/tI/jwiSAOC10Bx/uTo69Kp1Pyyw9ojo3OX3KprNm','Axa Nagai Lamadrid Avila',NULL,'O',NULL,NULL,NULL,'ALUMNO','1','2025-11-04 10:37:39','2025-11-04 10:37:39');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('17','Oscar Paulin','$2y$10$7tUcrn2Twf0.0Xi9wS7Wruty1vN0hBvXD69LW2ooXQsS9RhgmBA.O','Oscar Fernando Paulin Ramírez','PROO220931','M','7','A','','ALUMNO','1','2025-11-04 10:46:16','2025-11-18 11:22:25');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('18','RicardoMinauro','$2y$10$oFu4frWQOSw76nfs4D16D.1A.2P0CaL81jlznUxgXg/V2hDy73Nwi','Cesar Ricardo Minauro','CROO220931','M',NULL,NULL,'ITI','PROFESOR','1','2025-11-04 10:47:45','2025-11-18 11:25:37');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('19','adminsito','$2y$10$AGB.EDfyFJFO6VtgwJQj5eEN/C9D/9kBkpONdtm/bLCZtgUkXOjOi','Administrador General',NULL,'O',NULL,NULL,NULL,'ADMIN','1','2025-11-04 12:50:45','2025-11-04 12:50:45');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('23','AxaLamadrid','$2y$10$7OvalWMcOpF.RpRjcCKQQemMiO0w4VHm1FD6ByZjoCXW1OAqvVdhm','AxaLamadrid','Axa123','F','7','D',NULL,'ALUMNO','1','2025-11-06 12:01:46','2025-11-06 12:01:46');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('26','MarcoRomero','$2y$10$Um3UJ2sQ.HRMExVnckzSK.S9kayrbhVm.Q0CTY8p2fl0iXH7qss9K','Marco Antonio Romero Vazquez','MARV123','M','7','D',NULL,'ALUMNO','1','2025-11-11 16:05:21','2025-11-13 11:46:29');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('27','Hyunjin','$2y$10$diEfPFMsdPzwIo5EllujX.dVD8ydmDBWyiBQO8wfzEjPUoyMrGche','Hyunjin Lamadrid Paulin',NULL,'M',NULL,NULL,NULL,'ADMIN','1','2025-11-12 15:25:54','2025-11-13 11:57:01');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('28','adonisPL','$2y$10$qo4ze8QoJ6o52XEJjLDuk.faKsWvBFDx8ABJW1/mP0ez6diJj.OSK','Adonis Paulin Lamadrid','APLO220','M','7','D',NULL,'ALUMNO','1','2025-11-13 12:00:30','2025-11-13 12:00:30');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('29','LucaPaulin','$2y$10$MRcqr.RDswAml.dlyXc9aeCEpm916L4AOQtjWgv/e3s3/01QTTY2O','Luca Paulin Lamadrid','LPL123','M','7','D',NULL,'ALUMNO','1','2025-11-13 12:12:35','2025-11-14 15:50:27');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('32','Dimas','$2y$10$qUyZtGaCWYljkPLHyfImCOKa06Sg7V4HJM.Ykbe5ecSPmAvV2ELba','Axal Gadiel Dimas Salgado','DSAO22123','O','7','D','','ALUMNO','1','2025-11-19 21:36:05','2025-11-19 21:38:32');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('33','Karel Solis','$2y$10$e7Dr53MEz9glv29q/PK57.b9jFOPJhs42VZ3FXlFF5hf1Abco6rvq','Karel Solis Barrera','SBKO231295','M','7','D',NULL,'ALUMNO','1','2025-11-23 23:06:55','2025-11-23 23:11:15');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('34','CesarIvan','$2y$10$e7SIsrTMOT0RGjbsxJhAr.69ztt1aQd/zsik8vR9baovDTj2oNmVO','César Iván Ponciano','PVC229876','M',NULL,NULL,'ITI','PROFESOR','1','2025-11-23 23:12:57','2025-11-26 21:38:34');
INSERT INTO `usuarios` (`id_usuario`,`username`,`password_hash`,`nombre`,`matricula`,`sexo`,`cuatrimestre`,`grupo`,`area_academica`,`rol`,`activo`,`creado_en`,`actualizado_en`) VALUES ('35','FernandoPaulin','$2y$10$MWfiPk8fw/hBQpwxE8f/5ejNkhmk1kMQl7ZF/CobI0H.j5fNV19v2','Fernando Javier Paulin Cardenas',NULL,'M',NULL,NULL,NULL,'ADMIN','1','2025-11-26 21:40:11','2025-11-26 21:40:11');

DROP TABLE IF EXISTS `vw_estadisticas_profesor`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_estadisticas_profesor` AS select `s`.`id_profesor` AS `id_profesor`,`u`.`nombre` AS `profesor`,`sd`.`anio` AS `anio`,`sd`.`cuatrimestre` AS `cuatrimestre`,count(0) AS `total_recibidas`,sum(`s`.`estatus` = 'PENDIENTE') AS `pendientes`,sum(`s`.`estatus` = 'ACEPTADA') AS `aceptadas`,sum(`s`.`estatus` = 'RECHAZADA') AS `rechazadas`,case when count(0) = 0 then 0 else round(sum(`s`.`estatus` = 'ACEPTADA') / count(0) * 100,2) end AS `pct_aceptacion` from ((`solicitudes` `s` join `usuarios` `u` on(`u`.`id_usuario` = `s`.`id_profesor`)) left join `solicitudes_detalle` `sd` on(`sd`.`id_solicitud` = `s`.`id_solicitud`)) group by `s`.`id_profesor`,`u`.`nombre`,`sd`.`anio`,`sd`.`cuatrimestre`;

INSERT INTO `vw_estadisticas_profesor` (`id_profesor`,`profesor`,`anio`,`cuatrimestre`,`total_recibidas`,`pendientes`,`aceptadas`,`rechazadas`,`pct_aceptacion`) VALUES ('2','Juan López',NULL,NULL,'2','2','0','0','0.00');
INSERT INTO `vw_estadisticas_profesor` (`id_profesor`,`profesor`,`anio`,`cuatrimestre`,`total_recibidas`,`pendientes`,`aceptadas`,`rechazadas`,`pct_aceptacion`) VALUES ('2','Juan López','2025','3','2','0','2','0','100.00');
INSERT INTO `vw_estadisticas_profesor` (`id_profesor`,`profesor`,`anio`,`cuatrimestre`,`total_recibidas`,`pendientes`,`aceptadas`,`rechazadas`,`pct_aceptacion`) VALUES ('4','Miguel Ruiz',NULL,NULL,'1','0','0','1','0.00');
INSERT INTO `vw_estadisticas_profesor` (`id_profesor`,`profesor`,`anio`,`cuatrimestre`,`total_recibidas`,`pendientes`,`aceptadas`,`rechazadas`,`pct_aceptacion`) VALUES ('18','Cesar Ricardo Minauro',NULL,NULL,'5','1','1','1','20.00');
INSERT INTO `vw_estadisticas_profesor` (`id_profesor`,`profesor`,`anio`,`cuatrimestre`,`total_recibidas`,`pendientes`,`aceptadas`,`rechazadas`,`pct_aceptacion`) VALUES ('18','Cesar Ricardo Minauro','2025','7','5','1','3','0','60.00');

DROP TABLE IF EXISTS `vw_resumen_cuatrimestre`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_resumen_cuatrimestre` AS select `sd`.`anio` AS `anio`,`sd`.`cuatrimestre` AS `cuatrimestre`,count(distinct `s`.`id_alumno`) AS `alumnos_con_solicitud`,sum(`s`.`estatus` = 'ACEPTADA') AS `total_aceptadas`,sum(`s`.`estatus` = 'RECHAZADA') AS `total_rechazadas`,sum(`s`.`estatus` = 'PENDIENTE') AS `total_pendientes`,sum(case when `s`.`estatus` = 'ACEPTADA' and coalesce(`sd`.`total_horas`,0) > 0 then 1 else 0 end) AS `sesiones_con_asistencia`,case when count(distinct `s`.`id_alumno`) = 0 then 0 else round(sum(case when `s`.`estatus` = 'ACEPTADA' and coalesce(`sd`.`total_horas`,0) > 0 then 1 else 0 end) / count(distinct `s`.`id_alumno`) * 100,2) end AS `pct_alumnos_asistieron` from (`solicitudes` `s` left join `solicitudes_detalle` `sd` on(`sd`.`id_solicitud` = `s`.`id_solicitud`)) group by `sd`.`anio`,`sd`.`cuatrimestre`;

INSERT INTO `vw_resumen_cuatrimestre` (`anio`,`cuatrimestre`,`alumnos_con_solicitud`,`total_aceptadas`,`total_rechazadas`,`total_pendientes`,`sesiones_con_asistencia`,`pct_alumnos_asistieron`) VALUES (NULL,NULL,'4','1','2','3','0','0.00');
INSERT INTO `vw_resumen_cuatrimestre` (`anio`,`cuatrimestre`,`alumnos_con_solicitud`,`total_aceptadas`,`total_rechazadas`,`total_pendientes`,`sesiones_con_asistencia`,`pct_alumnos_asistieron`) VALUES ('2025','3','2','2','0','0','2','100.00');
INSERT INTO `vw_resumen_cuatrimestre` (`anio`,`cuatrimestre`,`alumnos_con_solicitud`,`total_aceptadas`,`total_rechazadas`,`total_pendientes`,`sesiones_con_asistencia`,`pct_alumnos_asistieron`) VALUES ('2025','7','1','3','0','1','3','300.00');

DROP TABLE IF EXISTS `vw_solicitudes_por_asignatura`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_solicitudes_por_asignatura` AS select `sd`.`anio` AS `anio`,`sd`.`cuatrimestre` AS `cuatrimestre`,`a`.`id_asignatura` AS `id_asignatura`,`a`.`clave` AS `clave`,`a`.`nombre` AS `asignatura`,count(0) AS `total_solicitudes` from ((`solicitudes` `s` join `asignaturas` `a` on(`a`.`id_asignatura` = `s`.`id_asignatura`)) left join `solicitudes_detalle` `sd` on(`sd`.`id_solicitud` = `s`.`id_solicitud`)) group by `sd`.`anio`,`sd`.`cuatrimestre`,`a`.`id_asignatura`,`a`.`clave`,`a`.`nombre`;

INSERT INTO `vw_solicitudes_por_asignatura` (`anio`,`cuatrimestre`,`id_asignatura`,`clave`,`asignatura`,`total_solicitudes`) VALUES (NULL,NULL,'2','PROG1','Programación I','3');
INSERT INTO `vw_solicitudes_por_asignatura` (`anio`,`cuatrimestre`,`id_asignatura`,`clave`,`asignatura`,`total_solicitudes`) VALUES (NULL,NULL,'3','FIS1','Física I','1');
INSERT INTO `vw_solicitudes_por_asignatura` (`anio`,`cuatrimestre`,`id_asignatura`,`clave`,`asignatura`,`total_solicitudes`) VALUES (NULL,NULL,'4','PROG2','Programación II','4');
INSERT INTO `vw_solicitudes_por_asignatura` (`anio`,`cuatrimestre`,`id_asignatura`,`clave`,`asignatura`,`total_solicitudes`) VALUES ('2025','3','1','CALC1','Cálculo Diferencial','2');
INSERT INTO `vw_solicitudes_por_asignatura` (`anio`,`cuatrimestre`,`id_asignatura`,`clave`,`asignatura`,`total_solicitudes`) VALUES ('2025','7','4','PROG2','Programación II','4');
INSERT INTO `vw_solicitudes_por_asignatura` (`anio`,`cuatrimestre`,`id_asignatura`,`clave`,`asignatura`,`total_solicitudes`) VALUES ('2025','7','8','POO','Programación Orientada a Objetos','1');

SET FOREIGN_KEY_CHECKS=1;
