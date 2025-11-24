<?php
/**
 * Sistema de Monitoreo en Tiempo Real - ConectaRuta
 *
 * Proporciona funcionalidades para monitorear viajes, conductores y pasajeros
 * en tiempo real utilizando WebSocket y actualizaciones de base de datos
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
class Monitoreo {

    /**
     * @var BaseDatos Instancia de la base de datos
     */
    private $bd;

    /**
     * @var array Cola de eventos para enviar a clientes WebSocket
     */
    private $eventosCola;

    /**
     * @var int Número máximo de eventos en cola
     */
    private $maxEventosCola = 1000;

    /**
     * Constructor
     */
    public function __construct() {
        $this->bd = BaseDatos::obtenerInstancia();
        $this->eventosCola = [];
    }

    /**
     * Inicia el monitoreo de un viaje específico
     *
     * @param int $viajeId ID del viaje a monitorear
     * @return array Datos del viaje con estado en tiempo real
     */
    public function monitorearViaje($viajeId) {
        try {
            // Obtener datos completos del viaje
            $sql = "SELECT v.*,
                           o.nombre as origen_nombre, o.latitud as origen_lat, o.longitud as origen_lng,
                           d.nombre as destino_nombre, d.latitud as destino_lat, d.longitud as destino_lng,
                           u.nombre as conductor_nombre, u.telefono as conductor_telefono,
                           u.foto_perfil as conductor_foto,
                           (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = v.conductor_id) as calificacion_conductor,
                           (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as reservas_activas
                    FROM viajes v
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    INNER JOIN usuarios u ON v.conductor_id = u.id
                    WHERE v.id = ? AND v.estado = 'activo'";

            $viaje = $this->bd->obtenerUno($sql, [$viajeId]);

            if (!$viaje) {
                return [
                    'exito' => false,
                    'mensaje' => 'Viaje no encontrado o no está activo'
                ];
            }

            // Obtener ubicaciones activas del conductor
            $ubicaciones = $this->obtenerUbicacionesConductor($viaje['conductor_id']);

            // Agregar datos de monitoreo
            $viaje['monitoreo'] = [
                'estado_actual' => $this->determinarEstadoViaje($viaje),
                'progreso_trayecto' => $this->calcularProgresoTrayecto($viaje, $ubicaciones),
                'ubicacion_actual' => end($ubicaciones) ?: $this->obtenerUltimaUbicacion($viaje['conductor_id']),
                'velocidad_promedio' => $this->calcularVelocidadPromedio($ubicaciones),
                'retraso_estimado' => $this->calcularRetrasoEstimado($viaje),
                'ultima_actualizacion' => date('Y-m-d H:i:s')
            ];

            // Generar evento de monitoreo
            $this->generarEvento('viaje_actualizado', [
                'viaje_id' => $viajeId,
                'datos' => $viaje
            ]);

            // Registrar en log de monitoreo
            registrarLog("Monitoreo iniciado - Viaje ID: $viajeId, Conductor: {$viaje['conductor_id']}", 'monitoreo');

            return [
                'exito' => true,
                'viaje' => $viaje
            ];

        } catch (Exception $e) {
            registrarLog("Error en monitorearViaje: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'mensaje' => 'Error al iniciar monitoreo del viaje'
            ];
        }
    }

    /**
     * Actualiza la ubicación de un conductor
     *
     * @param int $conductorId ID del conductor
     * @param float $latitud Latitud actual
     * @param float $longitud Longitud actual
     * @param float $velocidad Velocidad actual (km/h)
     * @param float $direccion Dirección en grados (0-360)
     * @return bool True si se actualizó correctamente
     */
    public function actualizarUbicacionConductor($conductorId, $latitud, $longitud, $velocidad = 0, $direccion = 0) {
        try {
            // Validar coordenadas
            if (!$this->validarCoordenadas($latitud, $longitud)) {
                return false;
            }

            // Insertar nueva ubicación
            $sql = "INSERT INTO ubicaciones_conductores
                    (conductor_id, latitud, longitud, velocidad, direccion, timestamp_creacion)
                    VALUES (?, ?, ?, ?, ?, NOW())";

            $this->bd->ejecutar($sql, [
                $conductorId,
                $latitud,
                $longitud,
                $velocidad,
                $direccion
            ]);

            // Eliminar ubicaciones antiguas (mantener solo las últimas 1000 por conductor)
            $sqlDelete = "DELETE FROM ubicaciones_conductores
                         WHERE conductor_id = ? AND id NOT IN (
                             SELECT id FROM (
                                 SELECT id FROM ubicaciones_conductores
                                 WHERE conductor_id = ?
                                 ORDER BY timestamp_creacion DESC
                                 LIMIT 1000
                             ) as ubicaciones_recientes
                         )";

            $this->bd->ejecutar($sqlDelete, [$conductorId, $conductorId]);

            // Generar evento de actualización
            $this->generarEvento('ubicacion_actualizada', [
                'conductor_id' => $conductorId,
                'latitud' => $latitud,
                'longitud' => $longitud,
                'velocidad' => $velocidad,
                'direccion' => $direccion,
                'timestamp' => date('Y-m-d H:i:s')
            ]);

            // Verificar alertas necesarias
            $this->verificarAlertasUbicacion($conductorId, $latitud, $longitud);

            return true;

        } catch (Exception $e) {
            registrarLog("Error en actualizarUbicacionConductor: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Obtiene las ubicaciones recientes de un conductor
     *
     * @param int $conductorId ID del conductor
     * @param int $limite Número máximo de ubicaciones
     * @return array Lista de ubicaciones
     */
    public function obtenerUbicacionesConductor($conductorId, $limite = 100) {
        try {
            $sql = "SELECT latitud, longitud, velocidad, direccion, timestamp_creacion
                    FROM ubicaciones_conductores
                    WHERE conductor_id = ?
                    ORDER BY timestamp_creacion DESC
                    LIMIT ?";

            return $this->bd->obtenerTodos($sql, [$conductorId, $limite]);

        } catch (Exception $e) {
            registrarLog("Error en obtenerUbicacionesConductor: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Verifica y genera alertas de ubicación
     *
     * @param int $conductorId ID del conductor
     * @param float $latitud Latitud actual
     * @param float $longitud Longitud actual
     * @return void
     */
    private function verificarAlertasUbicacion($conductorId, $latitud, $longitud) {
        try {
            // Verificar si está fuera de la ruta esperada
            $viajeActivo = $this->obtenerViajeActivoConductor($conductorId);
            if (!$viajeActivo) {
                return;
            }

            $origenLat = $viajeActivo['origen_lat'];
            $origenLng = $viajeActivo['origen_lng'];
            $destinoLat = $viajeActivo['destino_lat'];
            $destinoLng = $viajeActivo['destino_lng'];

            // Calcular distancia desde origen
            $distanciaOrigen = $this->calcularDistancia($origenLat, $origenLng, $latitud, $longitud);

            // Calcular distancia hacia destino
            $distanciaDestino = $this->calcularDistancia($latitud, $longitud, $destinoLat, $destinoLng);

            // Alerta: si está muy lejos del origen (posiblemente falsa ubicación)
            if ($distanciaOrigen > 0.05) { // ~5km de desviación
                $this->generarAlerta('ubicacion_anomala', [
                    'conductor_id' => $conductorId,
                    'viaje_id' => $viajeActivo['id'],
                    'latitud' => $latitud,
                    'longitud' => $longitud,
                    'tipo' => 'desviacion_ruta',
                    'mensaje' => 'Ubicación anómala detectada: posible sensor GPS manipulado'
                ], 'alta');
            }

            // Alerta: velocidad excesiva
            $ubicacionesRecientes = $this->obtenerUbicacionesConductor($conductorId, 5);
            if (count($ubicacionesRecientes) >= 2) {
                $velocidadPromedio = $this->calcularVelocidadPromedio($ubicacionesRecientes);
                if ($velocidadPromedio > 120) { // >120 km/h
                    $this->generarAlerta('velocidad_excesiva', [
                        'conductor_id' => $conductorId,
                        'viaje_id' => $viajeActivo['id'],
                        'velocidad' => $velocidadPromedio,
                        'tipo' => 'exceso_velocidad',
                        'mensaje' => 'Velocidad excesiva detectada: ' . round($velocidadPromedio, 1) . ' km/h'
                    ], 'media');
                }
            }

            // Alerta: posible retraso en el viaje
            $tiempoEstimado = $this->calcularTiempoEstimadoViaje($viajeActivo);
            if ($tiempoEstimado && $distanciaDestino < 0.01) { // Cercano al destino pero aún en viaje
                $this->generarAlerta('posible_retraso', [
                    'conductor_id' => $conductorId,
                    'viaje_id' => $viajeActivo['id'],
                    'latitud' => $latitud,
                    'longitud' => $longitud,
                    'tipo' => 'retraso_viaje',
                    'mensaje' => 'Posible retraso en el viaje: cercano al destino pero sin finalizar'
                ], 'baja');
            }

        } catch (Exception $e) {
            registrarLog("Error en verificarAlertasUbicacion: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Obtiene el viaje activo de un conductor
     *
     * @param int $conductorId ID del conductor
     * @return array|null Datos del viaje activo
     */
    private function obtenerViajeActivoConductor($conductorId) {
        try {
            $sql = "SELECT v.*, o.latitud as origen_lat, o.longitud as origen_lng,
                           d.latitud as destino_lat, d.longitud as destino_lng
                    FROM viajes v
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    WHERE v.conductor_id = ? AND v.estado = 'activo'
                    ORDER BY v.fecha_salida ASC
                    LIMIT 1";

            return $this->bd->obtenerUno($sql, [$conductorId]);

        } catch (Exception $e) {
            registrarLog("Error en obtenerViajeActivoConductor: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Calcula la distancia entre dos puntos geográficos
     *
     * @param float $lat1 Latitud punto 1
     * @param float $lng1 Longitud punto 1
     * @param float $lat2 Latitud punto 2
     * @param float $lng2 Longitud punto 2
     * @return float Distancia en grados
     */
    private function calcularDistancia($lat1, $lng1, $lat2, $lng2) {
        $earthRadius = 6371; // Radio de la Tierra en km

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
              cos($lat1) * cos($lat2) * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    /**
     * Valida coordenadas geográficas
     *
     * @param float $latitud Latitud a validar
     * @param float $longitud Longitud a validar
     * @return bool True si son válidas
     */
    private function validarCoordenadas($latitud, $longitud) {
        return is_numeric($latitud) &&
               is_numeric($longitud) &&
               $latitud >= -90 && $latitud <= 90 &&
               $longitud >= -180 && $longitud <= 180;
    }

    /**
     * Determina el estado actual de un viaje
     *
     * @param array $viaje Datos del viaje
     * @return string Estado del viaje
     */
    private function determinarEstadoViaje($viaje) {
        $ahora = time();
        $fechaSalida = strtotime($viaje['fecha_salida']);

        if ($fechaSalida > $ahora) {
            return 'programado';
        } elseif ($ahora - $fechaSalida < 300) { // Menos de 5 minutos
            return 'iniciando';
        } else {
            return 'en_progreso';
        }
    }

    /**
     * Calcula el progreso actual del trayecto
     *
     * @param array $viaje Datos del viaje
     * @param array $ubicaciones Lista de ubicaciones
     * @return array Progreso del trayecto
     */
    private function calcularProgresoTrayecto($viaje, $ubicaciones) {
        if (empty($ubicaciones)) {
            return [
                'porcentaje' => 0,
                'distancia_recorrida' => 0,
                'tiempo_transcurrido' => 0
            ];
        }

        $distanciaTotal = $this->calcularDistancia(
            $viaje['origen_lat'], $viaje['origen_lng'],
            $viaje['destino_lat'], $viaje['destino_lng']
        );

        $ubicacionActual = end($ubicaciones);
        $distanciaRecorrida = $this->calcularDistancia(
            $viaje['origen_lat'], $viaje['origen_lng'],
            $ubicacionActual['latitud'], $ubicacionActual['longitud']
        );

        $porcentaje = ($distanciaTotal > 0) ? min(($distanciaRecorrida / $distanciaTotal) * 100, 100) : 0;
        $tiempoTranscurrido = time() - strtotime($viaje['fecha_salida']);

        return [
            'porcentaje' => round($porcentaje, 2),
            'distancia_recorrida' => round($distanciaRecorrida, 2),
            'distancia_total' => round($distanciaTotal, 2),
            'tiempo_transcurrido' => $tiempoTranscurrido
        ];
    }

    /**
     * Calcula el promedio de velocidad
     *
     * @param array $ubicaciones Lista de ubicaciones
     * @return float Velocidad promedio en km/h
     */
    private function calcularVelocidadPromedio($ubicaciones) {
        if (count($ubicaciones) < 2) {
            return 0;
        }

        $velocidades = array_filter(array_column($ubicaciones, 'velocidad'));
        return count($velocidades) > 0 ? array_sum($velocidades) / count($velocidades) : 0;
    }

    /**
     * Calcula el retraso estimado del viaje
     *
     * @param array $viaje Datos del viaje
     * @return string|null Descripción del retraso
     */
    private function calcularRetrasoEstimado($viaje) {
        // Lógica simplificada - en implementación completa se usaría API de tráfico
        return null;
    }

    /**
     * Genera un evento para enviar a clientes WebSocket
     *
     * @param string $tipo Tipo de evento
     * @param array $datos Datos del evento
     * @return void
     */
    private function generarEvento($tipo, $datos) {
        $evento = [
            'id' => uniqid(),
            'tipo' => $tipo,
            'datos' => $datos,
            'timestamp' => microtime(true),
            'fecha' => date('Y-m-d H:i:s')
        ];

        // Agregar a la cola manteniendo el límite
        $this->eventosCola[] = $evento;
        if (count($this->eventosCola) > $this->maxEventosCola) {
            array_shift($this->eventosCola);
        }

        // En implementación completa, aquí se enviaría a través de WebSocket
        registrarLog("Evento de monitoreo generado: $tipo", 'monitoreo');
    }

    /**
     * Genera una alerta y notifica a los usuarios correspondientes
     *
     * @param string $tipo Tipo de alerta
     * @param array $datos Datos de la alerta
     * @param string $prioridad Prioridad de la alerta (baja, media, alta)
     * @return void
     */
    private function generarAlerta($tipo, $datos, $prioridad = 'media') {
        try {
            // Insertar alerta en base de datos
            $sql = "INSERT INTO alertas (tipo, datos, prioridad, conductor_id, viaje_id, timestamp_creacion, leida)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $this->bd->ejecutar($sql, [
                $tipo,
                json_encode($datos),
                $prioridad,
                $datos['conductor_id'],
                $datos['viaje_id'] ?? null,
                date('Y-m-d H:i:s'),
                0
            ]);

            // Obtener usuarios a notificar
            $usuariosNotificar = $this->obtenerUsuariosParaAlerta($datos, $prioridad);

            // Generar notificaciones
            foreach ($usuariosNotificar as $usuario) {
                $this->generarNotificacion($usuario['id'], [
                    'tipo' => 'alerta_monitoreo',
                    'titulo' => 'Alerta de Monitoreo - ConectaRuta',
                    'mensaje' => $datos['mensaje'],
                    'datos' => $datos,
                    'prioridad' => $prioridad
                ]);
            }

            registrarLog("Alerta generada: $tipo - Prioridad: $prioridad", 'alerta');

        } catch (Exception $e) {
            registrarLog("Error en generarAlerta: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Obtiene los usuarios que deben recibir una alerta
     *
     * @param array $datos Datos de la alerta
     * @param string $prioridad Prioridad de la alerta
     * @return array Lista de usuarios a notificar
     */
    private function obtenerUsuariosParaAlerta($datos, $prioridad) {
        try {
            // Implementar lógica para determinar qué usuarios notificar
            // - Administradores siempre reciben alertas altas
            // - Conductor recibe sus propias alertas
            // - Pasajeros afectados reciben alertas relacionadas a sus viajes

            switch ($prioridad) {
                case 'alta':
                    // Todos los administradores
                    $sql = "SELECT id FROM usuarios WHERE tipo_usuario = 'admin' AND estado = 'activo'";
                    break;

                case 'media':
                    // Administradores y conductor implicado
                    $sql = "SELECT id FROM usuarios
                            WHERE (tipo_usuario = 'admin' OR id = ?) AND estado = 'activo'";
                    break;

                case 'baja':
                    // Solo usuarios directos involucrados
                    $sql = "SELECT id FROM usuarios WHERE id = ? AND estado = 'activo'";
                    break;

                default:
                    return [];
            }

            return $this->bd->obtenerTodos($sql, [$datos['conductor_id']]);

        } catch (Exception $e) {
            registrarLog("Error en obtenerUsuariosParaAlerta: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Genera una notificación para un usuario
     *
     * @param int $usuarioId ID del usuario
     * @param array $datos Datos de la notificación
     * @return bool True si se generó correctamente
     */
    private function generarNotificacion($usuarioId, $datos) {
        try {
            $sql = "INSERT INTO notificaciones (usuario_id, tipo, titulo, mensaje, datos, timestamp_creacion, leida)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $resultado = $this->bd->ejecutar($sql, [
                $usuarioId,
                $datos['tipo'],
                $datos['titulo'],
                $datos['mensaje'],
                json_encode($datos['datos']),
                date('Y-m-d H:i:s'),
                0
            ]);

            if ($resultado) {
                // Generar evento para WebSocket
                $this->generarEvento('notificacion_creada', [
                    'usuario_id' => $usuarioId,
                    'notificacion' => $datos
                ]);
            }

            return (bool) $resultado;

        } catch (Exception $e) {
            registrarLog("Error en generarNotificacion: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Obtiene los eventos pendientes para enviar por WebSocket
     *
     * @return array Lista de eventos
     */
    public function obtenerEventosPendientes() {
        $eventos = $this->eventosCola;
        $this->eventosCola = [];
        return $eventos;
    }

    /**
     * Obtiene estadísticas de monitoreo en tiempo real
     *
     * @param array $filtros Filtros para las estadísticas
     * @return array Estadísticas de monitoreo
     */
    public function obtenerEstadisticasMonitoreo($filtros = []) {
        try {
            $estadisticas = [
                'viajes_activos' => 0,
                'conductores_conectados' => 0,
                'alertas_recientes' => 0,
                'ubicaciones_actualizadas' => 0,
                'notificaciones_pendientes' => 0
            ];

            // Viajes activos
            $sql = "SELECT COUNT(*) as total FROM viajes WHERE estado = 'activo'";
            $resultado = $this->bd->obtenerUno($sql);
            $estadisticas['viajes_activos'] = $resultado['total'];

            // Conductores con ubicación reciente (últimos 5 minutos)
            $sql = "SELECT COUNT(DISTINCT conductor_id) as total
                    FROM ubicaciones_conductores
                    WHERE timestamp_creacion >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)";
            $resultado = $this->bd->obtenerUno($sql);
            $estadisticas['conductores_conectados'] = $resultado['total'];

            // Alertas recientes (última hora)
            $sql = "SELECT COUNT(*) as total FROM alertas
                    WHERE timestamp_creacion >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";
            $resultado = $this->bd->obtenerUno($sql);
            $estadisticas['alertas_recientes'] = $resultado['total'];

            // Ubicaciones actualizadas (última hora)
            $sql = "SELECT COUNT(*) as total FROM ubicaciones_conductores
                    WHERE timestamp_creacion >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";
            $resultado = $this->bd->obtenerUno($sql);
            $estadisticas['ubicaciones_actualizadas'] = $resultado['total'];

            // Notificaciones no leídas
            $sql = "SELECT COUNT(*) as total FROM notificaciones WHERE leida = 0";
            $resultado = $this->bd->obtenerUno($sql);
            $estadisticas['notificaciones_pendientes'] = $resultado['total'];

            return [
                'exito' => true,
                'estadisticas' => $estadisticas,
                'ultima_actualizacion' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            registrarLog("Error en obtenerEstadisticasMonitoreo: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener estadísticas de monitoreo'
            ];
        }
    }
}