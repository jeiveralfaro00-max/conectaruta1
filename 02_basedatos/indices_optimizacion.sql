-- ConectaRuta - Índices de Optimización y Consultas Mejoradas
-- Este archivo contiene los índices necesarios para optimizar el rendimiento
-- y las consultas mejoradas que reemplazan a las ineficientes

-- ========================================
-- ÍNDICES DE RENDIMIENTO
-- ========================================

-- Índices para tabla usuarios
CREATE INDEX IF NOT EXISTS idx_usuarios_email ON usuarios(email);
CREATE INDEX IF NOT EXISTS idx_usuarios_tipo_estado ON usuarios(tipo_usuario, estado);
CREATE INDEX IF NOT EXISTS idx_usuarios_fecha_creacion ON usuarios(fecha_creacion);

-- Índices para tabla viajes
CREATE INDEX IF NOT EXISTS idx_viajes_conductor_estado ON viajes(conductor_id, estado);
CREATE INDEX IF NOT EXISTS idx_viajes_fecha_estado ON viajes(fecha_salida, estado);
CREATE INDEX IF NOT EXISTS idx_viajes_ruta ON viajes(origen_id, destino_id);
CREATE INDEX IF NOT EXISTS idx_viajes_busqueda ON viajes(estado, fecha_salida, origen_id, destino_id);

-- Índices para tabla reservas
CREATE INDEX IF NOT EXISTS idx_reservas_pasajero ON reservas(pasajero_id);
CREATE INDEX IF NOT EXISTS idx_reservas_viaje ON reservas(viaje_id);
CREATE INDEX IF NOT EXISTS idx_reservas_estado ON reservas(estado);
CREATE INDEX IF NOT EXISTS idx_reservas_pasajero_estado ON reservas(pasajero_id, estado);

-- Índices para tabla pagos
CREATE INDEX IF NOT EXISTS idx_pagos_reserva ON pagos(reserva_id);
CREATE INDEX IF NOT EXISTS idx_pagos_estado ON pagos(estado);
CREATE INDEX IF NOT EXISTS idx_pagos_fecha ON pagos(fecha_pago);

-- Índices para tabla valoraciones
CREATE INDEX IF NOT EXISTS idx_valoraciones_conductor ON valoraciones(conductor_id);
CREATE INDEX IF NOT EXISTS idx_valoraciones_pasajero ON valoraciones(pasajero_id);
CREATE INDEX IF NOT EXISTS idx_valoraciones_viaje ON valoraciones(viaje_id);

-- Índices para tabla favoritos
CREATE INDEX IF NOT EXISTS idx_favoritos_pasajero ON favoritos(pasajero_id);
CREATE INDEX IF NOT EXISTS idx_favoritos_ruta ON favoritos(pasajero_id, origen_id, destino_id);

-- Índices para tabla notificaciones
CREATE INDEX IF NOT EXISTS idx_notificaciones_usuario ON notificaciones(usuario_id);
CREATE INDEX IF NOT EXISTS idx_notificaciones_leida ON notificaciones(leida, fecha_creacion);

-- Índices para tabla penalizaciones
CREATE INDEX IF NOT EXISTS idx_penalizaciones_usuario ON penalizaciones(usuario_id);
CREATE INDEX IF NOT EXISTS idx_penalizaciones_activas ON penalizaciones(usuario_id, estado);

-- Índices para tabla tokens_recordar
CREATE INDEX IF NOT EXISTS idx_tokens_usuario ON tokens_recordar(usuario_id);
CREATE INDEX IF NOT EXISTS idx_tokens_expiracion ON tokens_recordar(fecha_expiracion);

-- Índices para tabla municipios
CREATE INDEX IF NOT EXISTS idx_municipios_departamento ON municipios(departamento_id);
CREATE INDEX IF NOT EXISTS idx_municipios_nombre ON municipios(nombre);

-- ========================================
-- VISTAS OPTIMIZADAS
-- ========================================

-- Vista para estadísticas de conductores (reemplaza subconsultas)
CREATE OR REPLACE VIEW vista_conductores_estadisticas AS
SELECT
    u.id,
    u.nombre,
    u.email,
    u.telefono,
    u.estado,
    u.fecha_creacion,
    COALESCE(v.total_viajes, 0) as total_viajes,
    COALESCE(v.viajes_activos, 0) as viajes_activos,
    COALESCE(val.calificacion_promedio, 0) as calificacion_promedio,
    COALESCE(val.total_valoraciones, 0) as total_valoraciones,
    COALESCE(r.total_reservas, 0) as total_reservas
FROM usuarios u
LEFT JOIN (
    SELECT
        conductor_id,
        COUNT(*) as total_viajes,
        SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) as viajes_activos
    FROM viajes
    GROUP BY conductor_id
) v ON u.id = v.conductor_id
LEFT JOIN (
    SELECT
        conductor_id,
        AVG(calificacion) as calificacion_promedio,
        COUNT(*) as total_valoraciones
    FROM valoraciones
    GROUP BY conductor_id
) val ON u.id = val.conductor_id
LEFT JOIN (
    SELECT
        v.conductor_id,
        COUNT(r.id) as total_reservas
    FROM reservas r
    INNER JOIN viajes v ON r.viaje_id = v.id
    GROUP BY v.conductor_id
) r ON u.id = r.conductor_id
WHERE u.tipo_usuario = 'conductor';

-- Vista para viajes disponibles
CREATE OR REPLACE VIEW vista_viajes_disponibles AS
SELECT
    v.*,
    o.nombre as origen_nombre,
    d.nombre as destino_nombre,
    u.nombre as conductor_nombre,
    u.telefono as conductor_telefono,
    ver.foto_perfil as conductor_foto,
    ver.calificacion_promedio as conductor_calificacion
FROM viajes v
INNER JOIN municipios o ON v.origen_id = o.id
INNER JOIN municipios d ON v.destino_id = d.id
INNER JOIN usuarios u ON v.conductor_id = u.id
LEFT JOIN vista_conductores_estadisticas ver ON u.id = ver.id
WHERE v.estado = 'activo'
    AND v.fecha_salida > NOW()
    AND v.plazas_disponibles > 0;

-- Vista para reservas de pasajeros
CREATE OR REPLACE VIEW vista_reservas_pasajero AS
SELECT
    r.*,
    v.fecha_salida,
    v.precio,
    o.nombre as origen_nombre,
    d.nombre as destino_nombre,
    u.nombre as conductor_nombre,
    u.telefono as conductor_telefono
FROM reservas r
INNER JOIN viajes v ON r.viaje_id = v.id
INNER JOIN municipios o ON v.origen_id = o.id
INNER JOIN municipios d ON v.destino_id = d.id
INNER JOIN usuarios u ON v.conductor_id = u.id
WHERE r.estado != 'cancelada'
ORDER BY v.fecha_salida DESC;

-- Vista para ingresos de conductores
CREATE OR REPLACE VIEW vista_ingresos_conductor AS
SELECT
    v.conductor_id,
    COUNT(r.id) as total_reservas,
    SUM(CASE WHEN p.estado = 'completado' THEN p.monto ELSE 0 END) as total_ingresos,
    AVG(p.monto) as ingreso_promedio,
    MAX(p.fecha_pago) as ultima_fecha_pago
FROM viajes v
LEFT JOIN reservas r ON v.id = r.viaje_id
LEFT JOIN pagos p ON r.id = p.reserva_id
WHERE v.estado = 'completado'
    AND r.estado = 'confirmada'
GROUP BY v.conductor_id;

-- ========================================
-- CONSULTAS OPTIMIZADAS DE EJEMPLO
-- ========================================

-- Consulta optimizada para obtener conductores con estadísticas (reemplaza la original con subconsultas)
-- ORIGINAL: SELECT u.*, (SELECT COUNT(*) FROM viajes WHERE conductor_id = u.id) as total_viajes, ...
-- OPTIMIZADA:
-- SELECT * FROM vista_conductores_estadisticas WHERE estado = 'activo';

-- Consulta optimizada para buscar viajes disponibles
-- ORIGINAL: SELECT * FROM viajes WHERE estado = 'activo' AND fecha_salida > NOW()
-- OPTIMIZADA:
-- SELECT * FROM vista_viajes_disponibles
-- WHERE origen_id = ? AND destino_id = ?
-- ORDER BY fecha_salida ASC;

-- Consulta optimizada para historial de reservas de pasajero
-- ORIGINAL: Múltiples consultas con JOINs en el código
-- OPTIMIZADA:
-- SELECT * FROM vista_reservas_pasajero WHERE pasajero_id = ?;

-- ========================================
-- TRIGGERS PARA MANTENIMIENTO AUTOMÁTICO
-- ========================================

-- Trigger para actualizar plazas disponibles cuando se crea una reserva
DELIMITER //
CREATE TRIGGER IF NOT EXISTS tr_actualizar_plazas_reserva_crear
AFTER INSERT ON reservas
FOR EACH ROW
BEGIN
    UPDATE viajes
    SET plazas_disponibles = plazas_disponibles - NEW.plazas_reservadas
    WHERE id = NEW.viaje_id;
END//
DELIMITER ;

-- Trigger para actualizar plazas disponibles cuando se cancela una reserva
DELIMITER //
CREATE TRIGGER IF NOT EXISTS tr_actualizar_plazas_reserva_cancelar
AFTER UPDATE ON reservas
FOR EACH ROW
BEGIN
    IF OLD.estado != 'cancelada' AND NEW.estado = 'cancelada' THEN
        UPDATE viajes
        SET plazas_disponibles = plazas_disponibles + OLD.plazas_reservadas
        WHERE id = NEW.viaje_id;
    END IF;
END//
DELIMITER ;

-- ========================================
-- PROCEDIMIENTOS ALMACENADOS
-- ========================================

-- Procedimiento para obtener dashboard de administrador
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS sp_dashboard_admin()
BEGIN
    SELECT
        'usuarios_total' as metrica,
        COUNT(*) as valor
    FROM usuarios
    WHERE estado != 'eliminado'

    UNION ALL

    SELECT
        'viajes_activos' as metrica,
        COUNT(*) as valor
    FROM viajes
    WHERE estado = 'activo'

    UNION ALL

    SELECT
        'reservas_pendientes' as metrica,
        COUNT(*) as valor
    FROM reservas
    WHERE estado = 'pendiente'

    UNION ALL

    SELECT
        'ingresos_mes' as metrica,
        COALESCE(SUM(monto), 0) as valor
    FROM pagos
    WHERE estado = 'completado'
        AND MONTH(fecha_pago) = MONTH(CURRENT_DATE())
        AND YEAR(fecha_pago) = YEAR(CURRENT_DATE());
END//
DELIMITER ;

-- Procedimiento para obtener dashboard de conductor
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS sp_dashboard_conductor(IN p_conductor_id INT)
BEGIN
    SELECT
        'viajes_activos' as metrica,
        COUNT(*) as valor
    FROM viajes
    WHERE conductor_id = p_conductor_id AND estado = 'activo'

    UNION ALL

    SELECT
        'reservas_hoy' as metrica,
        COUNT(*) as valor
    FROM reservas r
    INNER JOIN viajes v ON r.viaje_id = v.id
    WHERE v.conductor_id = p_conductor_id
        AND DATE(v.fecha_salida) = CURDATE()
        AND r.estado = 'confirmada'

    UNION ALL

    SELECT
        'calificacion_promedio' as metrica,
        COALESCE(AVG(calificacion), 0) as valor
    FROM valoraciones
    WHERE conductor_id = p_conductor_id

    UNION ALL

    SELECT
        'ingresos_mes' as metrica,
        COALESCE(SUM(p.monto), 0) as valor
    FROM viajes v
    INNER JOIN reservas r ON v.id = r.viaje_id
    INNER JOIN pagos p ON r.id = p.reserva_id
    WHERE v.conductor_id = p_conductor_id
        AND p.estado = 'completado'
        AND MONTH(p.fecha_pago) = MONTH(CURRENT_DATE())
        AND YEAR(p.fecha_pago) = YEAR(CURRENT_DATE());
END//
DELIMITER ;