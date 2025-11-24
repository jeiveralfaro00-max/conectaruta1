<?php
/**
 * API: Obtener Alertas del Sistema en Tiempo Real
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'mensaje' => 'No autorizado']);
    exit;
}

try {
    $bd = BaseDatos::obtenerInstancia();
    
    // Obtener alertas recientes (últimas 24 horas)
    $sql = "SELECT 
                a.id,
                a.tipo,
                a.mensaje,
                a.prioridad,
                a.fecha_creacion,
                u.nombre as usuario_nombre,
                u.tipo_usuario,
                v.id as viaje_id,
                v.origen,
                v.destino,
                TIMESTAMPDIFF(MINUTE, a.fecha_creacion, NOW()) as minutos_transcurridos
            FROM alertas a
            LEFT JOIN usuarios u ON a.usuario_id = u.id
            LEFT JOIN viajes v ON a.viaje_id = v.id
            WHERE a.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            AND a.leida = 0
            ORDER BY 
                CASE a.prioridad
                    WHEN 'alta' THEN 1
                    WHEN 'media' THEN 2
                    WHEN 'baja' THEN 3
                END,
                a.fecha_creacion DESC
            LIMIT 50";
    
    $alertas = $bd->obtenerTodos($sql);
    
    // Formatear alertas
    $alertasFormateadas = [];
    foreach ($alertas as $alerta) {
        $alertasFormateadas[] = [
            'id' => $alerta['id'],
            'tipo' => $alerta['tipo'],
            'titulo' => $this->getTituloAlerta($alerta['tipo']),
            'mensaje' => $alerta['mensaje'],
            'prioridad' => $alerta['prioridad'],
            'usuario' => [
                'nombre' => $alerta['usuario_nombre'] ?? 'Sistema',
                'tipo' => $alerta['tipo_usuario'] ?? 'sistema'
            ],
            'viaje' => $alerta['viaje_id'] ? [
                'id' => $alerta['viaje_id'],
                'ruta' => ($alerta['origen'] ?? '') . ' → ' . ($alerta['destino'] ?? '')
            ] : null,
            'fecha_hora' => $alerta['fecha_creacion'],
            'tiempo_relativo' => $this->formatearTiempoRelativo($alerta['minutos_transcurridos']),
            'icono' => $this->getIconoAlerta($alerta['tipo']),
            'color' => $this->getColorAlerta($alerta['prioridad'])
        ];
    }
    
    echo json_encode([
        'success' => true,
        'alertas' => $alertasFormateadas,
        'total' => count($alertasFormateadas),
        'timestamp' => time()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    registrarLog("Error en obtener-alertas-sistema.php: " . $e->getMessage(), 'error');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'mensaje' => 'Error al obtener alertas'
    ]);
}

// Funciones auxiliares
function getTituloAlerta($tipo) {
    $titulos = [
        'ubicacion_anomala' => '📍 Ubicación Anómala',
        'velocidad_excesiva' => '⚠️ Velocidad Excesiva',
        'posible_retraso' => '⏱️ Posible Retraso',
        'desviacion_ruta' => '🗺️ Desviación de Ruta',
        'conductor_inactivo' => '😴 Conductor Inactivo',
        'emergencia' => '🚨 Emergencia',
        'documento_vencido' => '📄 Documento Vencido',
        'mantenimiento_vehiculo' => '🔧 Mantenimiento Pendiente',
        'default' => '🔔 Alerta del Sistema'
    ];
    return $titulos[$tipo] ?? $titulos['default'];
}

function formatearTiempoRelativo($minutos) {
    if ($minutos < 1) return 'Justo ahora';
    if ($minutos < 60) return "$minutos min";
    if ($minutos < 1440) return floor($minutos / 60) . ' h';
    return floor($minutos / 1440) . ' días';
}

function getIconoAlerta($tipo) {
    $iconos = [
        'ubicacion_anomala' => 'fa-map-marker-alt',
        'velocidad_excesiva' => 'fa-tachometer-alt',
        'posible_retraso' => 'fa-clock',
        'desviacion_ruta' => 'fa-route',
        'conductor_inactivo' => 'fa-user-clock',
        'emergencia' => 'fa-exclamation-triangle',
        'documento_vencido' => 'fa-file-contract',
        'mantenimiento_vehiculo' => 'fa-wrench',
        'default' => 'fa-bell'
    ];
    return $iconos[$tipo] ?? $iconos['default'];
}

function getColorAlerta($prioridad) {
    $colores = [
        'alta' => 'danger',
        'media' => 'warning',
        'baja' => 'info'
    ];
    return $colores[$prioridad] ?? 'secondary';
}