-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 09-11-2025 a las 22:21:52
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `conectaruta`
--

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `conductores`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `conductores` (
`id_usuario` int(11)
,`id` int(11)
,`nombre` varchar(100)
,`apellido` varchar(100)
,`email` varchar(150)
,`telefono` varchar(15)
,`foto` varchar(255)
,`marca_vehiculo` varchar(50)
,`modelo_vehiculo` varchar(50)
,`placa_vehiculo` varchar(10)
,`color` varchar(30)
,`asientos_totales` int(11)
,`estado_vehiculo` enum('activo','inactivo','mantenimiento')
);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `favoritos`
--

CREATE TABLE `favoritos` (
  `id` int(11) NOT NULL,
  `pasajero_id` int(11) NOT NULL,
  `viaje_id` int(11) NOT NULL,
  `fecha_agregado` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(255) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `municipios`
--

CREATE TABLE `municipios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `departamento` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

CREATE TABLE `notificaciones` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `mensaje` text NOT NULL,
  `tipo` enum('info','alerta','viaje','pago','sistema') DEFAULT 'info',
  `leida` tinyint(1) DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `notificaciones`
--

INSERT INTO `notificaciones` (`id`, `usuario_id`, `titulo`, `mensaje`, `tipo`, `leida`, `fecha_creacion`) VALUES
(1, 3, '¡Reserva Confirmada!', 'Tu reserva #F65F00AA ha sido confirmada. San Estanislao → Sabanalarga el 12/11/2025', 'viaje', 0, '2025-11-06 03:00:53');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id` int(11) NOT NULL,
  `reserva_id` int(11) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `metodo_pago` enum('efectivo','nequi','daviplata','tarjeta') NOT NULL,
  `estado` enum('pendiente','completado','fallido','reembolsado') DEFAULT 'pendiente',
  `referencia_transaccion` varchar(100) DEFAULT NULL,
  `fecha_pago` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `penalizaciones`
--

CREATE TABLE `penalizaciones` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `fecha_penalizacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` enum('activa','levantada') DEFAULT 'activa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservas`
--

CREATE TABLE `reservas` (
  `id` int(11) NOT NULL,
  `viaje_id` int(11) NOT NULL,
  `pasajero_id` int(11) NOT NULL,
  `cantidad_asientos` int(11) DEFAULT 1,
  `precio_total` decimal(10,2) NOT NULL,
  `codigo_reserva` varchar(20) NOT NULL,
  `metodo_pago` enum('efectivo','nequi','daviplata','tarjeta') DEFAULT 'efectivo',
  `punto_recogida` varchar(200) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `estado` enum('pendiente','confirmada','cancelada','completada') DEFAULT 'confirmada',
  `fecha_reserva` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_cancelacion` timestamp NULL DEFAULT NULL,
  `id_usuario` int(11) GENERATED ALWAYS AS (`pasajero_id`) STORED,
  `id_viaje` int(11) GENERATED ALWAYS AS (`viaje_id`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reservas`
--

INSERT INTO `reservas` (`id`, `viaje_id`, `pasajero_id`, `cantidad_asientos`, `precio_total`, `codigo_reserva`, `metodo_pago`, `punto_recogida`, `notas`, `estado`, `fecha_reserva`, `fecha_cancelacion`) VALUES
(1, 3, 3, 1, 0.00, 'CR-E45BAAB1', 'efectivo', '', '', 'cancelada', '2025-11-06 02:56:05', NULL),
(2, 4, 3, 1, 12000.00, 'F65F00AA', 'efectivo', NULL, NULL, 'cancelada', '2025-11-06 03:00:53', NULL),
(3, 4, 3, 1, 12000.00, 'CR-480054B8', 'efectivo', NULL, NULL, 'cancelada', '2025-11-06 07:52:22', NULL),
(4, 3, 3, 1, 30000.00, 'CR-856F2A02', 'efectivo', NULL, NULL, 'cancelada', '2025-11-06 07:55:40', NULL),
(5, 1, 3, 1, 15000.00, 'CR-E78F5F1A', 'efectivo', NULL, NULL, 'cancelada', '2025-11-06 17:11:54', NULL),
(6, 4, 3, 4, 48000.00, 'CR-DFFBB116', 'efectivo', NULL, NULL, 'confirmada', '2025-11-09 05:30:56', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tokens_recordar`
--

CREATE TABLE `tokens_recordar` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `codigo_verificacion` varchar(6) DEFAULT NULL COMMENT 'Código de 6 dígitos enviado por email o SMS',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_expiracion` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `contrasena_hash` varchar(255) NOT NULL,
  `tipo_usuario` enum('pasajero','conductor','admin','administrador') DEFAULT 'pasajero',
  `foto_perfil` varchar(255) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `verificado` tinyint(1) DEFAULT 0,
  `estado` enum('activo','suspendido','inactivo') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `ultima_conexion` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellido`, `email`, `foto`, `telefono`, `contrasena_hash`, `tipo_usuario`, `foto_perfil`, `fecha_nacimiento`, `verificado`, `estado`, `fecha_registro`, `ultima_conexion`) VALUES
(1, 'Administrador Jeiver', '', 'admin@conectaruta.com', NULL, '3001111111', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'perfiles/690d82c43dc37_1762493124.jpg', NULL, 1, 'activo', '2025-11-03 04:02:41', '2025-11-09 20:32:24'),
(2, 'Manolo Cabezaeguevo', '', 'conductor@test.com', NULL, '3012345678', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'conductor', 'perfiles/690e90eeb554e_1762562286.png', '0000-00-00', 1, 'activo', '2025-11-03 04:02:41', '2025-11-09 05:31:42'),
(3, 'María García', '', 'pasajero@test.com', NULL, '3109876543', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pasajero', 'perfiles/69095a6a78103_1762220650.png', '0000-00-00', 1, 'activo', '2025-11-03 04:02:41', '2025-11-09 05:30:02'),
(4, 'chaleiner', 'bolaño', 'chaleiner@gmail.com', NULL, '3009957344', '$2y$10$Cjou6qscbB8RDVi/KV7HMOVDyGzwngeEAFziwBFmw80fym5wbzCL6', 'conductor', 'perfiles/69082aefe9b53_1762142959.jpg', NULL, 1, 'activo', '2025-11-03 04:08:53', '2025-11-03 04:08:59');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `valoraciones`
--

CREATE TABLE `valoraciones` (
  `id` int(11) NOT NULL,
  `viaje_id` int(11) NOT NULL,
  `conductor_id` int(11) NOT NULL,
  `pasajero_id` int(11) NOT NULL,
  `calificacion` int(11) NOT NULL CHECK (`calificacion` between 1 and 5),
  `comentario` text DEFAULT NULL,
  `fecha_valoracion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vehiculos`
--

CREATE TABLE `vehiculos` (
  `id` int(11) NOT NULL,
  `conductor_id` int(11) NOT NULL,
  `placa` varchar(10) NOT NULL,
  `marca` varchar(50) NOT NULL,
  `modelo` varchar(50) NOT NULL,
  `año` int(11) NOT NULL,
  `color` varchar(30) NOT NULL,
  `asientos_totales` int(11) DEFAULT 4,
  `foto_vehiculo` varchar(255) DEFAULT NULL,
  `soat_vencimiento` date DEFAULT NULL,
  `tecnomecanica_vencimiento` date DEFAULT NULL,
  `estado` enum('activo','inactivo','mantenimiento') DEFAULT 'activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `vehiculos`
--

INSERT INTO `vehiculos` (`id`, `conductor_id`, `placa`, `marca`, `modelo`, `año`, `color`, `asientos_totales`, `foto_vehiculo`, `soat_vencimiento`, `tecnomecanica_vencimiento`, `estado`, `fecha_registro`) VALUES
(1, 2, 'ABC123', 'Toyota', 'Corolla', 2019, 'Gris', 4, NULL, NULL, NULL, 'activo', '2025-11-03 04:02:42');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `viajes`
--

CREATE TABLE `viajes` (
  `id` int(11) NOT NULL,
  `conductor_id` int(11) NOT NULL,
  `vehiculo_id` int(11) DEFAULT NULL,
  `origen` varchar(100) NOT NULL,
  `destino` varchar(100) NOT NULL,
  `fecha_viaje` date NOT NULL,
  `hora_salida` time NOT NULL,
  `precio_por_asiento` decimal(10,2) NOT NULL,
  `asientos_totales` int(11) NOT NULL DEFAULT 4,
  `asientos_disponibles` int(11) NOT NULL DEFAULT 4,
  `descripcion` text DEFAULT NULL,
  `estado` enum('activo','completado','cancelado','en_curso') DEFAULT 'activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_hora_salida` datetime GENERATED ALWAYS AS (timestamp(`fecha_viaje`,`hora_salida`)) STORED,
  `precio_persona` decimal(10,2) GENERATED ALWAYS AS (`precio_por_asiento`) STORED,
  `id_origen` int(11) DEFAULT NULL,
  `id_destino` int(11) DEFAULT NULL,
  `id_conductor` int(11) GENERATED ALWAYS AS (`conductor_id`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `viajes`
--

INSERT INTO `viajes` (`id`, `conductor_id`, `vehiculo_id`, `origen`, `destino`, `fecha_viaje`, `hora_salida`, `precio_por_asiento`, `asientos_totales`, `asientos_disponibles`, `descripcion`, `estado`, `fecha_creacion`, `id_origen`, `id_destino`) VALUES
(1, 2, 1, 'San Estanislao', 'Cartagena', '2025-11-10', '08:00:00', 15000.00, 4, 2, NULL, 'cancelado', '2025-11-03 04:02:42', NULL, NULL),
(2, 2, 1, 'Cartagena', 'Barranquilla', '2025-11-15', '09:00:00', 25000.00, 4, 4, 'Viaje directo por autopista, salida puntual', 'activo', '2025-11-05 21:19:11', NULL, NULL),
(3, 2, 1, 'Barranquilla', 'Santa Marta', '2025-11-18', '14:30:00', 30000.00, 4, 3, 'Viaje con aire acondicionado', 'activo', '2025-11-05 21:19:11', NULL, NULL),
(4, 2, 1, 'San Estanislao', 'Sabanalarga', '2025-11-12', '07:00:00', 12000.00, 4, 0, NULL, 'activo', '2025-11-05 21:19:11', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_reservas_pasajeros`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_reservas_pasajeros` (
`id` int(11)
,`viaje_id` int(11)
,`pasajero_id` int(11)
,`cantidad_asientos` int(11)
,`precio_total` decimal(10,2)
,`codigo_reserva` varchar(20)
,`metodo_pago` enum('efectivo','nequi','daviplata','tarjeta')
,`estado` enum('pendiente','confirmada','cancelada','completada')
,`fecha_reserva` timestamp
,`punto_recogida` varchar(200)
,`notas` text
,`origen` varchar(100)
,`destino` varchar(100)
,`fecha_viaje` date
,`hora_salida` time
,`precio` decimal(10,2)
,`estado_viaje` enum('activo','completado','cancelado','en_curso')
,`conductor_nombre` varchar(100)
,`conductor_telefono` varchar(15)
,`conductor_foto` varchar(255)
,`marca` varchar(50)
,`modelo` varchar(50)
,`placa` varchar(10)
,`color` varchar(30)
,`calificacion_conductor` decimal(14,4)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `conductores`
--
DROP TABLE IF EXISTS `conductores`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `conductores`  AS SELECT `u`.`id` AS `id_usuario`, `u`.`id` AS `id`, `u`.`nombre` AS `nombre`, `u`.`apellido` AS `apellido`, `u`.`email` AS `email`, `u`.`telefono` AS `telefono`, `u`.`foto_perfil` AS `foto`, `v`.`marca` AS `marca_vehiculo`, `v`.`modelo` AS `modelo_vehiculo`, `v`.`placa` AS `placa_vehiculo`, `v`.`color` AS `color`, `v`.`asientos_totales` AS `asientos_totales`, `v`.`estado` AS `estado_vehiculo` FROM (`usuarios` `u` left join `vehiculos` `v` on(`u`.`id` = `v`.`conductor_id`)) WHERE `u`.`tipo_usuario` = 'conductor' ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_reservas_pasajeros`
--
DROP TABLE IF EXISTS `vista_reservas_pasajeros`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_reservas_pasajeros`  AS SELECT `r`.`id` AS `id`, `r`.`viaje_id` AS `viaje_id`, `r`.`pasajero_id` AS `pasajero_id`, `r`.`cantidad_asientos` AS `cantidad_asientos`, `r`.`precio_total` AS `precio_total`, `r`.`codigo_reserva` AS `codigo_reserva`, `r`.`metodo_pago` AS `metodo_pago`, `r`.`estado` AS `estado`, `r`.`fecha_reserva` AS `fecha_reserva`, `r`.`punto_recogida` AS `punto_recogida`, `r`.`notas` AS `notas`, `v`.`origen` AS `origen`, `v`.`destino` AS `destino`, `v`.`fecha_viaje` AS `fecha_viaje`, `v`.`hora_salida` AS `hora_salida`, `v`.`precio_por_asiento` AS `precio`, `v`.`estado` AS `estado_viaje`, `u`.`nombre` AS `conductor_nombre`, `u`.`telefono` AS `conductor_telefono`, `u`.`foto_perfil` AS `conductor_foto`, `ve`.`marca` AS `marca`, `ve`.`modelo` AS `modelo`, `ve`.`placa` AS `placa`, `ve`.`color` AS `color`, (select avg(`valoraciones`.`calificacion`) from `valoraciones` where `valoraciones`.`conductor_id` = `v`.`conductor_id`) AS `calificacion_conductor` FROM (((`reservas` `r` join `viajes` `v` on(`r`.`viaje_id` = `v`.`id`)) join `usuarios` `u` on(`v`.`conductor_id` = `u`.`id`)) left join `vehiculos` `ve` on(`v`.`vehiculo_id` = `ve`.`id`)) ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `favoritos`
--
ALTER TABLE `favoritos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pasajero_id` (`pasajero_id`),
  ADD KEY `viaje_id` (`viaje_id`);

--
-- Indices de la tabla `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `municipios`
--
ALTER TABLE `municipios`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usuario_leida` (`usuario_id`,`leida`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reserva_id` (`reserva_id`),
  ADD KEY `idx_estado` (`estado`);

--
-- Indices de la tabla `penalizaciones`
--
ALTER TABLE `penalizaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo_reserva` (`codigo_reserva`),
  ADD KEY `viaje_id` (`viaje_id`),
  ADD KEY `pasajero_id` (`pasajero_id`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_pasajero_estado` (`pasajero_id`,`estado`);

--
-- Indices de la tabla `tokens_recordar`
--
ALTER TABLE `tokens_recordar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_usuario` (`usuario_id`),
  ADD KEY `idx_codigo_verificacion` (`codigo_verificacion`),
  ADD KEY `idx_usuario_expiracion` (`usuario_id`,`fecha_expiracion`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `telefono` (`telefono`);

--
-- Indices de la tabla `valoraciones`
--
ALTER TABLE `valoraciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_valoracion` (`viaje_id`,`pasajero_id`),
  ADD KEY `conductor_id` (`conductor_id`),
  ADD KEY `pasajero_id` (`pasajero_id`),
  ADD KEY `idx_calificacion` (`calificacion`);

--
-- Indices de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `placa` (`placa`),
  ADD KEY `conductor_id` (`conductor_id`);

--
-- Indices de la tabla `viajes`
--
ALTER TABLE `viajes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conductor_id` (`conductor_id`),
  ADD KEY `vehiculo_id` (`vehiculo_id`),
  ADD KEY `idx_fecha` (`fecha_viaje`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_fecha_estado` (`fecha_viaje`,`estado`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `favoritos`
--
ALTER TABLE `favoritos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `municipios`
--
ALTER TABLE `municipios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `penalizaciones`
--
ALTER TABLE `penalizaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `tokens_recordar`
--
ALTER TABLE `tokens_recordar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `valoraciones`
--
ALTER TABLE `valoraciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `viajes`
--
ALTER TABLE `viajes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `favoritos`
--
ALTER TABLE `favoritos`
  ADD CONSTRAINT `favoritos_ibfk_1` FOREIGN KEY (`pasajero_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favoritos_ibfk_2` FOREIGN KEY (`viaje_id`) REFERENCES `viajes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notificaciones_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `pagos_ibfk_1` FOREIGN KEY (`reserva_id`) REFERENCES `reservas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `penalizaciones`
--
ALTER TABLE `penalizaciones`
  ADD CONSTRAINT `penalizaciones_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD CONSTRAINT `reservas_ibfk_1` FOREIGN KEY (`viaje_id`) REFERENCES `viajes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservas_ibfk_2` FOREIGN KEY (`pasajero_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `tokens_recordar`
--
ALTER TABLE `tokens_recordar`
  ADD CONSTRAINT `tokens_recordar_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `valoraciones`
--
ALTER TABLE `valoraciones`
  ADD CONSTRAINT `valoraciones_ibfk_1` FOREIGN KEY (`viaje_id`) REFERENCES `viajes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `valoraciones_ibfk_2` FOREIGN KEY (`conductor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `valoraciones_ibfk_3` FOREIGN KEY (`pasajero_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD CONSTRAINT `vehiculos_ibfk_1` FOREIGN KEY (`conductor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `viajes`
--
ALTER TABLE `viajes`
  ADD CONSTRAINT `viajes_ibfk_1` FOREIGN KEY (`conductor_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `viajes_ibfk_2` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
