<?php
/**
 * Servidor WebSocket para ConectaRuta
 *
 * Servidor WebSocket en tiempo real para seguimiento de viajes,
 * notificaciones y actualizaciones del sistema
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */

class WebSocketServer {

    /**
     * @var array Clientes conectados
     */
    private $clientes = [];

    /**
     * @var array Salas de chat por viaje
     */
    private $salasViaje = [];

    /**
     * @var resource Socket del servidor
     */
    private $servidor;

    /**
     * @var int Puerto del servidor
     */
    private $puerto = 8080;

    /**
     * @var string Host del servidor
     */
    private $host = '0.0.0.0';

    /**
     * @var BaseDatos Instancia de base de datos
     */
    private $bd;

    /**
     * Constructor
     */
    public function __construct() {
        $this->bd = BaseDatos::obtenerInstancia();
        $this->iniciarServidor();
    }

    /**
     * Inicia el servidor WebSocket
     */
    private function iniciarServidor() {
        try {
            // Crear socket TCP
            $this->servidor = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);

            if ($this->servidor === false) {
                throw new Exception("Error al crear socket: " . socket_strerror(socket_last_error()));
            }

            // Reusar dirección
            socket_set_option($this->servidor, SOL_SOCKET, SO_REUSEADDR, 1);

            // Bindear al puerto
            if (socket_bind($this->servidor, $this->host, $this->puerto) === false) {
                throw new Exception("Error al bindear socket: " . socket_strerror(socket_last_error($this->servidor)));
            }

            // Escuchar conexiones
            if (socket_listen($this->servidor, 5) === false) {
                throw new Exception("Error al escuchar: " . socket_strerror(socket_last_error($this->servidor)));
            }

            registrarLog("Servidor WebSocket iniciado en {$this->host}:{$this->puerto}", 'info');

            // Bucle principal
            $this->buclePrincipal();

        } catch (Exception $e) {
            registrarLog("Error en servidor WebSocket: " . $e->getMessage(), 'error');
            $this->detenerServidor();
        }
    }

    /**
     * Bucle principal del servidor
     */
    private function buclePrincipal() {
        $lectura = [];
        $escritura = [];
        $excepciones = [];

        while (true) {
            // Preparar array de sockets para select
            $lectura = array_merge([$this->servidor], array_keys($this->clientes));

            // Esperar actividad en sockets
            if (socket_select($lectura, $escritura, $excepciones, null) === false) {
                break;
            }

            // Procesar nueva conexión
            if (in_array($this->servidor, $lectura)) {
                $this->aceptarNuevaConexion();
            }

            // Procesar mensajes de clientes existentes
            foreach ($lectura as $clienteSocket) {
                if ($clienteSocket !== $this->servidor) {
                    $this->procesarMensajeCliente($clienteSocket);
                }
            }

            // Limpiar clientes desconectados
            $this->limpiarClientesDesconectados();
        }
    }

    /**
     * Acepta una nueva conexión
     */
    private function aceptarNuevaConexion() {
        try {
            $clienteSocket = socket_accept($this->servidor);

            if ($clienteSocket === false) {
                return;
            }

            // Realizar handshake WebSocket
            if ($this->realizarHandshake($clienteSocket)) {
                $clienteId = uniqid();
                $this->clientes[$clienteSocket] = [
                    'id' => $clienteId,
                    'socket' => $clienteSocket,
                    'usuario_id' => null,
                    'tipo_usuario' => null,
                    'sala_actual' => null,
                    'conectado_en' => time(),
                    'ultimo_heartbeat' => time()
                ];

                registrarLog("Nuevo cliente conectado: $clienteId", 'info');

                // Enviar mensaje de bienvenida
                $this->enviarMensaje($clienteSocket, [
                    'tipo' => 'conexion',
                    'mensaje' => 'Conectado exitosamente',
                    'cliente_id' => $clienteId,
                    'timestamp' => time()
                ]);
            }

        } catch (Exception $e) {
            registrarLog("Error aceptando conexión: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Realiza el handshake WebSocket
     */
    private function realizarHandshake($socket) {
        try {
            // Leer headers del cliente
            $headers = '';
            while (($linea = socket_read($socket, 2048, PHP_NORMAL_READ)) !== false) {
                $headers .= trim($linea) . "\n";
                if (trim($linea) === '') {
                    break;
                }
            }

            if (!$headers) {
                return false;
            }

            // Extraer clave WebSocket
            if (!preg_match('/Sec-WebSocket-Key: (.*)/', $headers, $matches)) {
                return false;
            }

            $key = trim($matches[1]);
            $acceptKey = base64_encode(pack('H*', sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11')));

            // Enviar respuesta de handshake
            $respuesta = "HTTP/1.1 101 Switching Protocols\r\n" .
                         "Upgrade: websocket\r\n" .
                         "Connection: Upgrade\r\n" .
                         "Sec-WebSocket-Accept: $acceptKey\r\n\r\n";

            socket_write($socket, $respuesta, strlen($respuesta));
            return true;

        } catch (Exception $e) {
            registrarLog("Error en handshake: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Procesa mensaje de cliente
     */
    private function procesarMensajeCliente($socket) {
        try {
            $datos = $this->lederarMensaje($socket);

            if ($datos === false) {
                return;
            }

            $mensaje = json_decode($datos, true);

            if (!$mensaje || !isset($mensaje['tipo'])) {
                return;
            }

            $clienteId = $this->clientes[$socket]['id'] ?? null;

            switch ($mensaje['tipo']) {
                case 'autenticar':
                    $this->autenticarCliente($socket, $mensaje);
                    break;

                case 'unirse_viaje':
                    $this->unirseViaje($socket, $mensaje);
                    break;

                case 'abandonar_viaje':
                    $this->abandonarViaje($socket, $mensaje);
                    break;

                case 'actualizar_ubicacion':
                    $this->actualizarUbicacion($socket, $mensaje);
                    break;

                case 'mensaje_chat':
                    $this->procesarMensajeChat($socket, $mensaje);
                    break;

                case 'heartbeat':
                    $this->actualizarHeartbeat($socket);
                    break;

                case 'emergencia':
                    $this->procesarEmergencia($socket, $mensaje);
                    break;

                case 'notificacion_viaje':
                    $this->procesarNotificacionViaje($socket, $mensaje);
                    break;

                case 'actualizar_estado_viaje':
                    $this->procesarActualizacionEstadoViaje($socket, $mensaje);
                    break;

                default:
                    registrarLog("Tipo de mensaje desconocido: {$mensaje['tipo']}", 'warning');
            }

        } catch (Exception $e) {
            registrarLog("Error procesando mensaje: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Autentica un cliente
     */
    private function autenticarCliente($socket, $mensaje) {
        try {
            $token = $mensaje['token'] ?? '';
            $usuarioId = $this->validarToken($token);

            if ($usuarioId) {
                // Obtener datos del usuario
                $sql = "SELECT id, nombre, email, tipo_usuario FROM usuarios WHERE id = ? AND estado = 'activo'";
                $usuario = $this->bd->obtenerUno($sql, [$usuarioId]);

                if ($usuario) {
                    $this->clientes[$socket]['usuario_id'] = $usuario['id'];
                    $this->clientes[$socket]['tipo_usuario'] = $usuario['tipo_usuario'];

                    $this->enviarMensaje($socket, [
                        'tipo' => 'autenticacion_exitosa',
                        'usuario' => $usuario,
                        'timestamp' => time()
                    ]);

                    registrarLog("Cliente autenticado: {$usuario['id']} - {$usuario['nombre']}", 'info');
                } else {
                    $this->enviarError($socket, 'Usuario no encontrado');
                }
            } else {
                $this->enviarError($socket, 'Token inválido');
            }

        } catch (Exception $e) {
            registrarLog("Error autenticando cliente: " . $e->getMessage(), 'error');
            $this->enviarError($socket, 'Error de autenticación');
        }
    }

    /**
     * Une cliente a una sala de viaje
     */
    private function unirseViaje($socket, $mensaje) {
        try {
            $viajeId = $mensaje['viaje_id'] ?? null;
            $usuarioId = $this->clientes[$socket]['usuario_id'] ?? null;

            if (!$viajeId || !$usuarioId) {
                $this->enviarError($socket, 'Datos incompletos');
                return;
            }

            // Verificar que el usuario tiene acceso al viaje
            if (!$this->verificarAccesoViaje($usuarioId, $viajeId)) {
                $this->enviarError($socket, 'Acceso denegado al viaje');
                return;
            }

            // Abandonar sala anterior si existe
            $salaAnterior = $this->clientes[$socket]['sala_actual'];
            if ($salaAnterior) {
                $this->abandonarViaje($socket, ['viaje_id' => $salaAnterior]);
            }

            // Unirse a nueva sala
            $this->clientes[$socket]['sala_actual'] = $viajeId;

            if (!isset($this->salasViaje[$viajeId])) {
                $this->salasViaje[$viajeId] = [];
            }

            $this->salasViaje[$viajeId][$socket] = $this->clientes[$socket];

            // Notificar a otros en la sala
            $this->broadcastSala($viajeId, [
                'tipo' => 'usuario_unido',
                'usuario' => [
                    'id' => $usuarioId,
                    'nombre' => $this->clientes[$socket]['nombre'] ?? 'Usuario'
                ],
                'viaje_id' => $viajeId,
                'timestamp' => time()
            ], $socket);

            // Enviar estado actual del viaje
            $this->enviarEstadoViaje($socket, $viajeId);

            registrarLog("Usuario {$usuarioId} se unió al viaje {$viajeId}", 'info');

        } catch (Exception $e) {
            registrarLog("Error uniéndose a viaje: " . $e->getMessage(), 'error');
            $this->enviarError($socket, 'Error al unirse al viaje');
        }
    }

    /**
     * Abandona una sala de viaje
     */
    private function abandonarViaje($socket, $mensaje) {
        try {
            $viajeId = $mensaje['viaje_id'] ?? null;
            $salaActual = $this->clientes[$socket]['sala_actual'];

            if ($viajeId && isset($this->salasViaje[$viajeId][$socket])) {
                $usuarioId = $this->clientes[$socket]['usuario_id'];

                unset($this->salasViaje[$viajeId][$socket]);

                // Eliminar sala si está vacía
                if (empty($this->salasViaje[$viajeId])) {
                    unset($this->salasViaje[$viajeId]);
                }

                // Notificar a otros
                $this->broadcastSala($viajeId, [
                    'tipo' => 'usuario_abandono',
                    'usuario_id' => $usuarioId,
                    'viaje_id' => $viajeId,
                    'timestamp' => time()
                ], $socket);

                if ($salaActual == $viajeId) {
                    $this->clientes[$socket]['sala_actual'] = null;
                }

                registrarLog("Usuario {$usuarioId} abandonó el viaje {$viajeId}", 'info');
            }

        } catch (Exception $e) {
            registrarLog("Error abandonando viaje: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Actualiza ubicación de conductor
     */
    private function actualizarUbicacion($socket, $mensaje) {
        try {
            $viajeId = $mensaje['viaje_id'] ?? null;
            $latitud = $mensaje['latitud'] ?? null;
            $longitud = $mensaje['longitud'] ?? null;
            $usuarioId = $this->clientes[$socket]['usuario_id'] ?? null;
            $precision = $mensaje['precision'] ?? null;
            $velocidad = $mensaje['velocidad'] ?? null;

            if (!$viajeId || !$latitud || !$longitud || !$usuarioId) {
                return;
            }

            // Verificar que es conductor del viaje
            $sql = "SELECT id FROM viajes WHERE id = ? AND conductor_id = ? AND estado IN ('en_curso', 'pendiente')";
            $viaje = $this->bd->obtenerUno($sql, [$viajeId, $usuarioId]);

            if (!$viaje) {
                $this->enviarError($socket, 'No eres conductor de este viaje');
                return;
            }

            // Actualizar en base de datos con información completa
            $sql = "UPDATE viajes SET
                        latitud_actual = ?,
                        longitud_actual = ?,
                        precision_gps = ?,
                        velocidad = ?,
                        ultima_actualizacion_ubicacion = NOW()
                     WHERE id = ?";
            $this->bd->ejecutar($sql, [$latitud, $longitud, $precision, $velocidad, $viajeId]);

            // Guardar historial de ubicaciones
            $sql = "INSERT INTO historial_ubicaciones
                     (viaje_id, conductor_id, latitud, longitud, precision, velocidad, fecha_registro)
                     VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $this->bd->ejecutar($sql, [$viajeId, $usuarioId, $latitud, $longitud, $precision, $velocidad]);

            // Broadcast a pasajeros del viaje con información completa
            $this->broadcastSala($viajeId, [
                'tipo' => 'ubicacion_actualizada',
                'viaje_id' => $viajeId,
                'conductor_id' => $usuarioId,
                'latitud' => $latitud,
                'longitud' => $longitud,
                'precision' => $precision,
                'velocidad' => $velocidad,
                'timestamp' => time(),
                'eta' => $this->calcularETA($viajeId, $latitud, $longitud)
            ]);

            registrarLog("Ubicación actualizada - Viaje: $viajeId, Conductor: $usuarioId", 'info');

        } catch (Exception $e) {
            registrarLog("Error actualizando ubicación: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Procesa mensaje de chat
     */
    private function procesarMensajeChat($socket, $mensaje) {
        try {
            $viajeId = $mensaje['viaje_id'] ?? null;
            $contenido = $mensaje['mensaje'] ?? '';
            $usuarioId = $this->clientes[$socket]['usuario_id'] ?? null;

            if (!$viajeId || !$contenido || !$usuarioId) {
                return;
            }

            // Guardar mensaje en base de datos
            $sql = "INSERT INTO mensajes_chat (viaje_id, usuario_id, contenido, fecha_envio)
                    VALUES (?, ?, ?, NOW())";
            $this->bd->ejecutar($sql, [$viajeId, $usuarioId, $contenido]);

            // Obtener datos del usuario
            $sql = "SELECT nombre, tipo_usuario FROM usuarios WHERE id = ?";
            $usuario = $this->bd->obtenerUno($sql, [$usuarioId]);

            // Broadcast del mensaje
            $this->broadcastSala($viajeId, [
                'tipo' => 'mensaje_chat',
                'viaje_id' => $viajeId,
                'usuario' => [
                    'id' => $usuarioId,
                    'nombre' => $usuario['nombre'],
                    'tipo_usuario' => $usuario['tipo_usuario']
                ],
                'contenido' => $contenido,
                'timestamp' => time()
            ]);

        } catch (Exception $e) {
            registrarLog("Error en mensaje chat: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Envía mensaje a socket
     */
    private function enviarMensaje($socket, $data) {
        try {
            $mensaje = json_encode($data, JSON_UNESCAPED_UNICODE);
            $frame = $this->crearFrame($mensaje);
            socket_write($socket, $frame, strlen($frame));
        } catch (Exception $e) {
            registrarLog("Error enviando mensaje: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Envía mensaje de error
     */
    private function enviarError($socket, $error) {
        $this->enviarMensaje($socket, [
            'tipo' => 'error',
            'mensaje' => $error,
            'timestamp' => time()
        ]);
    }

    /**
     * Realiza broadcast a sala
     */
    private function broadcastSala($viajeId, $data, $exceptoSocket = null) {
        if (!isset($this->salasViaje[$viajeId])) {
            return;
        }

        foreach ($this->salasViaje[$viajeId] as $socket => $cliente) {
            if ($socket !== $exceptoSocket) {
                $this->enviarMensaje($socket, $data);
            }
        }
    }

    /**
     * Envía estado actual del viaje
     */
    private function enviarEstadoViaje($socket, $viajeId) {
        try {
            $sql = "SELECT v.*, o.nombre as origen, d.nombre as destino,
                           c.nombre as conductor_nombre, c.foto_perfil as conductor_foto
                    FROM viajes v
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    INNER JOIN usuarios c ON v.conductor_id = c.id
                    WHERE v.id = ?";

            $viaje = $this->bd->obtenerUno($sql, [$viajeId]);

            if ($viaje) {
                // Obtener pasajeros
                $sql = "SELECT u.nombre, u.foto_perfil, r.estado as reserva_estado
                        FROM reservas r
                        INNER JOIN usuarios u ON r.pasajero_id = u.id
                        WHERE r.viaje_id = ? AND r.estado != 'cancelada'";
                $pasajeros = $this->bd->obtenerTodos($sql, [$viajeId]);

                $this->enviarMensaje($socket, [
                    'tipo' => 'estado_viaje',
                    'viaje' => $viaje,
                    'pasajeros' => $pasajeros,
                    'timestamp' => time()
                ]);
            }

        } catch (Exception $e) {
            registrarLog("Error enviando estado viaje: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Crea frame WebSocket
     */
    private function crearFrame($payload) {
        $length = strlen($payload);
        $head = "";

        if ($length <= 125) {
            $head = chr(0x81) . chr($length);
        } elseif ($length <= 65535) {
            $head = chr(0x81) . chr(126) . pack('n', $length);
        } else {
            $head = chr(0x81) . chr(127) . pack('N', $length);
        }

        return $head . $payload;
    }

    /**
     * Lee mensaje decodificando frame WebSocket
     */
    private function liderarMensaje($socket) {
        try {
            $header = socket_read($socket, 2);

            if (strlen($header) < 2) {
                return false;
            }

            $opcode = ord($header[0]) & 0x0F;
            $length = ord($header[1]) & 0x7F;

            if ($length == 126) {
                $length_bytes = socket_read($socket, 2);
                $length = unpack('n', $length_bytes)[1];
            } elseif ($length == 127) {
                $length_bytes = socket_read($socket, 8);
                $length = unpack('J', $length_bytes)[1];
            }

            $mask = socket_read($socket, 4);
            $payload = socket_read($socket, $length);

            $data = '';
            for ($i = 0; $i < $length; $i++) {
                $data .= $payload[$i] ^ $mask[$i % 4];
            }

            return $data;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Valida token de autenticación
     */
    private function validarToken($token) {
        try {
            $sql = "SELECT usuario_id FROM tokens_recordar
                    WHERE token = ? AND fecha_expiracion > NOW()";
            $resultado = $this->bd->obtenerUno($sql, [hash('sha256', $token)]);

            return $resultado ? $resultado['usuario_id'] : false;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Verifica acceso a viaje
     */
    private function verificarAccesoViaje($usuarioId, $viajeId) {
        try {
            // Verificar si es conductor
            $sql = "SELECT id FROM viajes WHERE id = ? AND conductor_id = ?";
            $viaje = $this->bd->obtenerUno($sql, [$viajeId, $usuarioId]);

            if ($viaje) {
                return true;
            }

            // Verificar si es pasajero con reserva
            $sql = "SELECT id FROM reservas WHERE viaje_id = ? AND pasajero_id = ? AND estado != 'cancelada'";
            $reserva = $this->bd->obtenerUno($sql, [$viajeId, $usuarioId]);

            return $reserva ? true : false;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Actualiza heartbeat
     */
    private function actualizarHeartbeat($socket) {
        if (isset($this->clientes[$socket])) {
            $this->clientes[$socket]['ultimo_heartbeat'] = time();
        }
    }

    /**
     * Limpia clientes desconectados
     */
    private function limpiarClientesDesconectados() {
        $ahora = time();
        $timeout = 60; // 60 segundos de timeout

        foreach ($this->clientes as $socket => $cliente) {
            if ($ahora - $cliente['ultimo_heartbeat'] > $timeout) {
                $this->desconectarCliente($socket);
            }
        }
    }

    /**
     * Desconecta cliente
     */
    private function desconectarCliente($socket) {
        try {
            $clienteId = $this->clientes[$socket]['id'] ?? 'desconocido';
            $salaActual = $this->clientes[$socket]['sala_actual'] ?? null;

            // Abandonar sala si está en una
            if ($salaActual) {
                $this->abandonarViaje($socket, ['viaje_id' => $salaActual]);
            }

            // Cerrar socket
            socket_close($socket);

            // Eliminar cliente
            unset($this->clientes[$socket]);

            registrarLog("Cliente desconectado: $clienteId", 'info');

        } catch (Exception $e) {
            registrarLog("Error desconectando cliente: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Calcula tiempo estimado de llegada (ETA)
     */
    private function calcularETA($viajeId, $latitud, $longitud) {
        try {
            // Obtener destino del viaje
            $sql = "SELECT m.latitud, m.longitud FROM viajes v
                     INNER JOIN municipios m ON v.destino_id = m.id
                     WHERE v.id = ?";
            $destino = $this->bd->obtenerUno($sql, [$viajeId]);

            if (!$destino) {
                return null;
            }

            // Calcular distancia y tiempo estimado
            $distancia = $this->calcularDistancia($latitud, $longitud, $destino['latitud'], $destino['longitud']);
            $velocidadPromedio = 40; // km/h assumption
            $tiempoHoras = $distancia / $velocidadPromedio;
            $etaMinutos = $tiempoHoras * 60;

            return [
                'minutos' => round($etaMinutos),
                'distancia_km' => round($distancia, 2),
                'texto' => $this->formatearTiempoLlegada($etaMinutos)
            ];

        } catch (Exception $e) {
            registrarLog("Error calculando ETA: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Calcula distancia entre dos puntos
     */
    private function calcularDistancia($lat1, $lng1, $lat2, $lng2) {
        $earthRadius = 6371; // km

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lng1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lng2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $a = sin($latDelta/2) * sin($latDelta/2) +
             cos($latFrom) * cos($latTo) * sin($lonDelta/2) * sin($lonDelta/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    /**
     * Formatea tiempo de llegada
     */
    private function formatearTiempoLlegada($minutos) {
        if ($minutos < 60) {
            return "$minutos minutos";
        } elseif ($minutos < 1440) {
            $horas = floor($minutos / 60);
            $mins = $minutos % 60;
            return "$horas horas $mins minutos";
        } else {
            $dias = floor($minutos / 1440);
            $horas = floor(($minutos % 1440) / 60);
            $mins = $minutos % 60;
            return "$dias días $horas horas $mins minutos";
        }
    }

    /**
     * Envía notificación push
     */
    private function enviarNotificacionPush($usuarioId, $titulo, $mensaje, $datos = []) {
        try {
            // Obtener tokens FCM del usuario
            $sql = "SELECT token_push FROM dispositivos_usuario WHERE usuario_id = ? AND activo = 1";
            $tokens = $this->bd->obtenerTodos($sql, [$usuarioId]);

            foreach ($tokens as $tokenData) {
                $this->enviarFCM($tokenData['token_push'], $titulo, $mensaje, $datos);
            }

        } catch (Exception $e) {
            registrarLog("Error enviando notificación push: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Envía notificación FCM
     */
    private function enviarFCM($token, $titulo, $mensaje, $datos = []) {
        // Implementación con Firebase Cloud Messaging
        $payload = [
            'to' => $token,
            'notification' => [
                'title' => $titulo,
                'body' => $mensaje,
                'sound' => 'default',
                'badge' => '1'
            ],
            'data' => $datos,
            'priority' => 'high'
        ];

        $headers = [
            'Authorization: key=' . getenv('FCM_SERVER_KEY'),
            'Content-Type: application/json'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            registrarLog("Error FCM: HTTP $httpCode - $result", 'error');
        }

        return $httpCode === 200;
    }

    /**
     * Procesa notificación de viaje
     */
    private function procesarNotificacionViaje($socket, $mensaje) {
        try {
            $viajeId = $mensaje['viaje_id'] ?? null;
            $tipoNotificacion = $mensaje['tipo_notificacion'] ?? 'info';
            $titulo = $mensaje['titulo'] ?? '';
            $contenido = $mensaje['contenido'] ?? '';
            $usuarioId = $this->clientes[$socket]['usuario_id'] ?? null;

            if (!$viajeId || !$usuarioId) {
                return;
            }

            // Guardar notificación
            $sql = "INSERT INTO notificaciones_viaje
                     (viaje_id, usuario_id, tipo, titulo, contenido, fecha_envio)
                     VALUES (?, ?, ?, ?, ?, NOW())";
            $this->bd->ejecutar($sql, [$viajeId, $usuarioId, $tipoNotificacion, $titulo, $contenido]);

            // Broadcast a todos en el viaje
            $this->broadcastSala($viajeId, [
                'tipo' => 'notificacion_viaje',
                'viaje_id' => $viajeId,
                'usuario_id' => $usuarioId,
                'tipo_notificacion' => $tipoNotificacion,
                'titulo' => $titulo,
                'contenido' => $contenido,
                'timestamp' => time()
            ]);

            registrarLog("Notificación de viaje - Viaje: $viajeId, Usuario: $usuarioId", 'info');

        } catch (Exception $e) {
            registrarLog("Error procesando notificación: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Procesa actualización de estado de viaje
     */
    private function procesarActualizacionEstadoViaje($socket, $mensaje) {
        try {
            $viajeId = $mensaje['viaje_id'] ?? null;
            $nuevoEstado = $mensaje['estado'] ?? null;
            $motivo = $mensaje['motivo'] ?? '';
            $usuarioId = $this->clientes[$socket]['usuario_id'] ?? null;

            if (!$viajeId || !$nuevoEstado || !$usuarioId) {
                return;
            }

            // Actualizar estado en base de datos
            $sql = "UPDATE viajes SET
                        estado = ?,
                        motivo_cambio_estado = ?,
                        fecha_ultima_actualizacion = NOW()
                     WHERE id = ? AND (conductor_id = ? OR pasajero_id = ?)";
            $this->bd->ejecutar($sql, [$nuevoEstado, $motivo, $viajeId, $usuarioId, $usuarioId]);

            // Broadcast a todos en el viaje
            $this->broadcastSala($viajeId, [
                'tipo' => 'estado_viaje_actualizado',
                'viaje_id' => $viajeId,
                'estado_anterior' => $mensaje['estado_anterior'] ?? null,
                'estado_nuevo' => $nuevoEstado,
                'motivo' => $motivo,
                'usuario_id' => $usuarioId,
                'timestamp' => time()
            ]);

            registrarLog("Estado de viaje actualizado - Viaje: $viajeId, Estado: $nuevoEstado", 'info');

        } catch (Exception $e) {
            registrarLog("Error actualizando estado viaje: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Procesa solicitud de emergencia
     */
    private function procesarEmergencia($socket, $mensaje) {
        try {
            $viajeId = $mensaje['viaje_id'] ?? null;
            $tipoEmergencia = $mensaje['tipo'] ?? 'peligro';
            $usuarioId = $this->clientes[$socket]['usuario_id'] ?? null;
            $descripcion = $mensaje['descripcion'] ?? '';

            if (!$viajeId || !$usuarioId) {
                return;
            }

            // Guardar emergencia
            $sql = "INSERT INTO emergencias_viaje
                     (viaje_id, usuario_id, tipo, descripcion, fecha_reporte)
                     VALUES (?, ?, ?, ?, NOW())";
            $this->bd->ejecutar($sql, [$viajeId, $usuarioId, $tipoEmergencia, $descripcion]);

            // Notificar a todos en el viaje
            $this->broadcastSala($viajeId, [
                'tipo' => 'emergencia',
                'viaje_id' => $viajeId,
                'usuario_id' => $usuarioId,
                'tipo_emergencia' => $tipoEmergencia,
                'descripcion' => $descripcion,
                'timestamp' => time()
            ]);

            // Enviar notificaciones push
            $this->broadcastSala($viajeId, [
                'tipo' => 'notificacion_urgente',
                'titulo' => '⚠️ Emergencia en viaje',
                'mensaje' => "Se ha reportado una emergencia en tu viaje",
                'viaje_id' => $viajeId
            ]);

            registrarLog("Emergencia reportada - Viaje: $viajeId, Usuario: $usuarioId, Tipo: $tipoEmergencia", 'alert');

        } catch (Exception $e) {
            registrarLog("Error procesando emergencia: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Detiene el servidor
     */
    private function detenerServidor() {
        try {
            // Desconectar todos los clientes
            foreach ($this->clientes as $socket => $cliente) {
                socket_close($socket);
            }

            // Cerrar servidor
            if ($this->servidor) {
                socket_close($this->servidor);
            }

            registrarLog("Servidor WebSocket detenido", 'info');

        } catch (Exception $e) {
            registrarLog("Error deteniendo servidor: " . $e->getMessage(), 'error');
        }
    }
}

// Iniciar servidor si se ejecuta directamente
if (php_sapi_name() === 'cli') {
    require_once __DIR__ . '/config.php';
    $servidor = new WebSocketServer();
}