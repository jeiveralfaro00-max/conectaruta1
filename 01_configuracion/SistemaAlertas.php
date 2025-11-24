<?php
/**
 * Sistema de Alertas y Notificaciones - ConectaRuta
 *
 * Sistema completo para gestión de alertas, notificaciones
 * push, emails y mensajes en tiempo real
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */

class SistemaAlertas {

    /**
     * @var BaseDatos Instancia de base de datos
     */
    private $bd;

    /**
     * @var array Configuración de notificaciones
     */
    private $config;

    /**
     * Constructor
     */
    public function __construct() {
        $this->bd = BaseDatos::obtenerInstancia();
        $this->config = $this->cargarConfiguracion();
    }

    /**
     * Carga configuración del sistema
     */
    private function cargarConfiguracion() {
        return [
            'email' => [
                'habilitado' => true,
                'smtp_host' => EnvLoader::obtener('SMTP_HOST', 'smtp.gmail.com'),
                'smtp_port' => EnvLoader::obtener('SMTP_PORT', 587),
                'smtp_user' => EnvLoader::obtener('SMTP_USER'),
                'smtp_pass' => EnvLoader::obtener('SMTP_PASSWORD'),
                'from_email' => EnvLoader::obtener('FROM_EMAIL', 'noreply@conectaruta.com'),
                'from_name' => 'ConectaRuta'
            ],
            'push' => [
                'habilitado' => true,
                'firebase_key' => EnvLoader::obtener('FIREBASE_SERVER_KEY'),
                'api_key' => EnvLoader::obtener('PUSH_API_KEY')
            ],
            'sms' => [
                'habilitado' => false,
                'twilio_sid' => EnvLoader::obtener('TWILIO_SID'),
                'twilio_token' => EnvLoader::obtener('TWILIO_TOKEN'),
                'twilio_number' => EnvLoader::obtener('TWILIO_NUMBER')
            ]
        ];
    }

    /**
     * Crea una nueva alerta
     *
     * @param array $datos Datos de la alerta
     * @return int|false ID de alerta creada o false
     */
    public function crearAlerta($datos) {
        try {
            $camposRequeridos = ['usuario_id', 'tipo', 'titulo', 'mensaje'];
            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    registrarLog("Campo requerido faltante: $campo", 'error');
                    return false;
                }
            }

            $sql = "INSERT INTO alertas (usuario_id, tipo, titulo, mensaje, datos_adicionales,
                                      prioridad, categoria, fecha_creacion, leida)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 0)";

            $parametros = [
                $datos['usuario_id'],
                $datos['tipo'],
                $datos['titulo'],
                $datos['mensaje'],
                json_encode($datos['datos_adicionales'] ?? []),
                $datos['prioridad'] ?? 'normal',
                $datos['categoria'] ?? 'general'
            ];

            $this->bd->ejecutar($sql, $parametros);
            $alertaId = $this->bd->ultimoId();

            if ($alertaId) {
                // Enviar notificaciones según configuración del usuario
                $this->procesarNotificaciones($alertaId, $datos);

                registrarLog("Alerta creada: ID $alertaId, Usuario: {$datos['usuario_id']}, Tipo: {$datos['tipo']}", 'info');
            }

            return $alertaId;

        } catch (Exception $e) {
            registrarLog("Error creando alerta: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Envía notificación por email
     *
     * @param int $usuarioId ID del usuario
     * @param string $asunto Asunto del email
     * @param string $contenido Contenido HTML del email
     * @param array $datos Datos adicionales
     * @return bool Resultado del envío
     */
    public function enviarEmail($usuarioId, $asunto, $contenido, $datos = []) {
        try {
            if (!$this->config['email']['habilitado']) {
                return false;
            }

            // Obtener datos del usuario
            $sql = "SELECT email, nombre, preferencias_notificaciones FROM usuarios WHERE id = ?";
            $usuario = $this->bd->obtenerUno($sql, [$usuarioId]);

            if (!$usuario) {
                return false;
            }

            // Verificar preferencias del usuario
            $preferencias = json_decode($usuario['preferencias_notificaciones'] ?? '{}', true);
            if (isset($preferencias['email']) && !$preferencias['email']) {
                registrarLog("Usuario {$usuarioId} tiene notificaciones email deshabilitadas", 'info');
                return false;
            }

            // Configurar email
            $para = $usuario['email'];
            $de = $this->config['email']['from_email'];
            $nombreDe = $this->config['email']['from_name'];

            // Headers
            $headers = [
                'From' => "$nombreDe <$de>",
                'Reply-To' => $de,
                'MIME-Version' => '1.0',
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-Mailer' => 'ConectaRuta/' . NOMBRE_APP
            ];

            // Personalizar contenido
            $contenidoPersonalizado = str_replace(
                ['{{nombre}}', '{{email}}'],
                [$usuario['nombre'], $usuario['email']],
                $contenido
            );

            // Enviar email
            $resultado = mail($para, $asunto, $contenidoPersonalizado, $headers);

            if ($resultado) {
                // Registrar envío
                $this->registrarEnvioNotificacion($usuarioId, 'email', $asunto, $datos);
                registrarLog("Email enviado a {$usuario['email']}: $asunto", 'info');
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error enviando email: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Envía notificación push
     *
     * @param int $usuarioId ID del usuario
     * @param string $titulo Título de la notificación
     * @param string $mensaje Mensaje de la notificación
     * @param array $datos Datos adicionales
     * @return bool Resultado del envío
     */
    public function enviarNotificacionPush($usuarioId, $titulo, $mensaje, $datos = []) {
        try {
            if (!$this->config['push']['habilitado']) {
                return false;
            }

            // Obtener tokens push del usuario
            $sql = "SELECT token FROM dispositivos_push WHERE usuario_id = ? AND activo = 1";
            $tokens = $this->bd->obtenerTodos($sql, [$usuarioId]);

            if (empty($tokens)) {
                registrarLog("No hay tokens push para usuario {$usuarioId}", 'info');
                return false;
            }

            // Preparar payload
            $payload = [
                'notification' => [
                    'title' => $titulo,
                    'body' => $mensaje,
                    'sound' => 'default',
                    'badge' => 1,
                    'icon' => URL_APP . '/08_publico/img/icon-192x192.png'
                ],
                'data' => array_merge($datos, [
                    'alerta_id' => $datos['alerta_id'] ?? null,
                    'tipo' => $datos['tipo'] ?? 'general'
                ])
            ];

            // Enviar a cada token
            $enviosExitosos = 0;
            foreach ($tokens as $tokenData) {
                $resultado = $this->enviarPushFirebase($tokenData['token'], $payload);
                if ($resultado) {
                    $enviosExitosos++;
                }
            }

            if ($enviosExitosos > 0) {
                $this->registrarEnvioNotificacion($usuarioId, 'push', $titulo, $datos);
                registrarLog("Notificación push enviada a usuario {$usuarioId}: $titulo", 'info');
            }

            return $enviosExitosos > 0;

        } catch (Exception $e) {
            registrarLog("Error enviando notificación push: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Envía notificación a través de Firebase
     */
    private function enviarPushFirebase($token, $payload) {
        try {
            if (!$this->config['push']['firebase_key']) {
                return false;
            }

            $url = 'https://fcm.googleapis.com/fcm/send';
            $serverKey = $this->config['push']['firebase_key'];

            $data = [
                'to' => $token,
                'priority' => 'high',
                'mutable_content' => true,
                'content_available' => true
            ];

            $data = array_merge($data, $payload);

            $headers = [
                'Authorization: key=' . $serverKey,
                'Content-Type: application/json'
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $resultado = json_decode($response, true);

            if ($httpCode === 200 && isset($resultado['success']) && $resultado['success'] === 1) {
                return true;
            } else {
                // Si el token es inválido, desactivarlo
                if (isset($resultado['results'][0]['error']) &&
                    in_array($resultado['results'][0]['error'], ['NotRegistered', 'InvalidRegistration'])) {
                    $this->desactivarTokenPush($token);
                }
                return false;
            }

        } catch (Exception $e) {
            registrarLog("Error Firebase push: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Desactiva token push inválido
     */
    private function desactivarTokenPush($token) {
        try {
            $sql = "UPDATE dispositivos_push SET activo = 0, fecha_desactivacion = NOW() WHERE token = ?";
            $this->bd->ejecutar($sql, [$token]);
            registrarLog("Token push desactivado: $token", 'info');
        } catch (Exception $e) {
            registrarLog("Error desactivando token: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Registra dispositivo push
     *
     * @param int $usuarioId ID del usuario
     * @param string $token Token del dispositivo
     * @param string $plataforma Plataforma (android/ios)
     * @return bool Resultado del registro
     */
    public function registrarDispositivoPush($usuarioId, $token, $plataforma = 'android') {
        try {
            // Verificar si el token ya existe
            $sql = "SELECT id FROM dispositivos_push WHERE token = ?";
            $existente = $this->bd->obtenerUno($sql, [$token]);

            if ($existente) {
                // Actualizar usuario y reactivar
                $sql = "UPDATE dispositivos_push
                        SET usuario_id = ?, plataforma = ?, activo = 1, fecha_actualizacion = NOW()
                        WHERE token = ?";
                $this->bd->ejecutar($sql, [$usuarioId, $plataforma, $token]);
            } else {
                // Insertar nuevo
                $sql = "INSERT INTO dispositivos_push (usuario_id, token, plataforma, activo, fecha_registro)
                        VALUES (?, ?, ?, 1, NOW())";
                $this->bd->ejecutar($sql, [$usuarioId, $token, $plataforma]);
            }

            registrarLog("Dispositivo push registrado: Usuario $usuarioId, Token: $token", 'info');
            return true;

        } catch (Exception $e) {
            registrarLog("Error registrando dispositivo push: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Procesa notificaciones para una alerta
     */
    private function procesarNotificaciones($alertaId, $datosAlerta) {
        try {
            // Obtener preferencias del usuario
            $sql = "SELECT preferencias_notificaciones FROM usuarios WHERE id = ?";
            $usuario = $this->bd->obtenerUno($sql, [$datosAlerta['usuario_id']]);

            if (!$usuario) {
                return;
            }

            $preferencias = json_decode($usuario['preferencias_notificaciones'] ?? '{}', true);

            // Preparar datos para notificaciones
            $datosNotificacion = array_merge($datosAlerta['datos_adicionales'] ?? [], [
                'alerta_id' => $alertaId,
                'tipo' => $datosAlerta['tipo']
            ]);

            // Email
            if ($this->config['email']['habilitado'] &&
                (!isset($preferencias['email']) || $preferencias['email'])) {
                $asunto = $datosAlerta['titulo'];
                $contenido = $this->generarPlantillaEmail($datosAlerta);
                $this->enviarEmail($datosAlerta['usuario_id'], $asunto, $contenido, $datosNotificacion);
            }

            // Push
            if ($this->config['push']['habilitado'] &&
                (!isset($preferencias['push']) || $preferencias['push'])) {
                $this->enviarNotificacionPush(
                    $datosAlerta['usuario_id'],
                    $datosAlerta['titulo'],
                    $datosAlerta['mensaje'],
                    $datosNotificacion
                );
            }

            // SMS (solo para alertas críticas)
            if ($this->config['sms']['habilitado'] &&
                $datosAlerta['prioridad'] === 'critica' &&
                (!isset($preferencias['sms']) || $preferencias['sms'])) {
                $this->enviarSMS($datosAlerta['usuario_id'], $datosAlerta['mensaje']);
            }

        } catch (Exception $e) {
            registrarLog("Error procesando notificaciones: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Genera plantilla HTML para email
     */
    private function generarPlantillaEmail($datos) {
        $tipo = $datos['tipo'];
        $titulo = $datos['titulo'];
        $mensaje = $datos['mensaje'];

        $plantilla = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>' . htmlspecialchars($titulo) . '</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #007bff; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background: #f9f9f9; }
                .footer { padding: 20px; text-align: center; color: #666; font-size: 12px; }
                .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>ConectaRuta</h1>
                    <p>' . htmlspecialchars($titulo) . '</p>
                </div>
                <div class="content">
                    <p>Hola {{nombre}},</p>
                    <p>' . nl2br(htmlspecialchars($mensaje)) . '</p>';

        // Agregar botones según tipo
        if (in_array($tipo, ['nueva_reserva', 'viaje_confirmado', 'pago_realizado'])) {
            $plantilla .= '<p><a href="' . URL_APP . '/pasajero/mis-reservas" class="btn">Ver Reservas</a></p>';
        }

        $plantilla .= '
                </div>
                <div class="footer">
                    <p>Este es un mensaje automático de ConectaRuta.</p>
                    <p>Si no solicitaste esta notificación, por favor ignora este mensaje.</p>
                </div>
            </div>
        </body>
        </html>';

        return $plantilla;
    }

    /**
     * Envía SMS
     */
    private function enviarSMS($usuarioId, $mensaje) {
        try {
            if (!$this->config['sms']['habilitado']) {
                return false;
            }

            // Implementar envío SMS con Twilio u otro servicio
            registrarLog("SMS enviado a usuario {$usuarioId}: $mensaje", 'info');
            return true;

        } catch (Exception $e) {
            registrarLog("Error enviando SMS: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Registra envío de notificación
     */
    private function registrarEnvioNotificacion($usuarioId, $tipo, $contenido, $datos) {
        try {
            $sql = "INSERT INTO notificaciones_enviadas (usuario_id, tipo, contenido, datos_adicionales, fecha_envio)
                    VALUES (?, ?, ?, ?, NOW())";

            $this->bd->ejecutar($sql, [
                $usuarioId,
                $tipo,
                $contenido,
                json_encode($datos)
            ]);

        } catch (Exception $e) {
            registrarLog("Error registrando notificación: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Obtiene alertas no leídas de un usuario
     */
    public function obtenerAlertasNoLeidas($usuarioId, $limite = 50) {
        try {
            $sql = "SELECT * FROM alertas
                    WHERE usuario_id = ? AND leida = 0
                    ORDER BY fecha_creacion DESC
                    LIMIT ?";

            return $this->bd->obtenerTodos($sql, [$usuarioId, $limite]);

        } catch (Exception $e) {
            registrarLog("Error obteniendo alertas no leídas: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Marca alerta como leída
     */
    public function marcarAlertaLeida($alertaId, $usuarioId) {
        try {
            $sql = "UPDATE alertas
                    SET leida = 1, fecha_lectura = NOW()
                    WHERE id = ? AND usuario_id = ?";

            $resultado = $this->bd->ejecutar($sql, [$alertaId, $usuarioId]);

            if ($resultado) {
                registrarLog("Alerta marcada como leída: ID $alertaId, Usuario $usuarioId", 'info');
            }

            return (bool) $resultado;

        } catch (Exception $e) {
            registrarLog("Error marcando alerta como leída: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Marca todas las alertas de un usuario como leídas
     */
    public function marcarTodasLeidas($usuarioId) {
        try {
            $sql = "UPDATE alertas
                    SET leida = 1, fecha_lectura = NOW()
                    WHERE usuario_id = ? AND leida = 0";

            $resultado = $this->bd->ejecutar($sql, [$usuarioId]);
            $filasAfectadas = $resultado->rowCount();

            if ($filasAfectadas > 0) {
                registrarLog("Marcadas $filasAfectadas alertas como leídas para usuario $usuarioId", 'info');
            }

            return $filasAfectadas;

        } catch (Exception $e) {
            registrarLog("Error marcando todas las alertas como leídas: " . $e->getMessage(), 'error');
            return 0;
        }
    }

    /**
     * Crea alertas específicas del sistema
     */

    public function alertaNuevaReserva($reservaId) {
        try {
            // Obtener datos de la reserva
            $sql = "SELECT r.*, u.nombre as pasajero_nombre, u.email as pasajero_email,
                           v.origen, v.destino, v.fecha_salida, c.nombre as conductor_nombre
                    FROM reservas r
                    INNER JOIN usuarios u ON r.pasajero_id = u.id
                    INNER JOIN viajes v ON r.viaje_id = v.id
                    INNER JOIN usuarios c ON v.conductor_id = c.id
                    WHERE r.id = ?";

            $reserva = $this->bd->obtenerUno($sql, [$reservaId]);

            if (!$reserva) {
                return false;
            }

            // Alerta para el pasajero
            $this->crearAlerta([
                'usuario_id' => $reserva['pasajero_id'],
                'tipo' => 'nueva_reserva',
                'titulo' => '¡Reserva Confirmada!',
                'mensaje' => "Tu viaje de {$reserva['origen']} a {$reserva['destino']} ha sido confirmado para el " . date('d/m/Y H:i', strtotime($reserva['fecha_salida'])),
                'categoria' => 'reservas',
                'prioridad' => 'normal',
                'datos_adicionales' => [
                    'reserva_id' => $reservaId,
                    'viaje_id' => $reserva['viaje_id'],
                    'codigo_reserva' => $reserva['codigo_reserva']
                ]
            ]);

            // Alerta para el conductor
            $this->crearAlerta([
                'usuario_id' => $reserva['conductor_id'],
                'tipo' => 'nueva_reserva_pasajero',
                'titulo' => 'Nuevo Pasajero',
                'mensaje' => "{$reserva['pasajero_nombre']} ha reservado un asiento en tu viaje a {$reserva['destino']}",
                'categoria' => 'viajes',
                'prioridad' => 'normal',
                'datos_adicionales' => [
                    'reserva_id' => $reservaId,
                    'viaje_id' => $reserva['viaje_id'],
                    'pasajero_nombre' => $reserva['pasajero_nombre']
                ]
            ]);

            return true;

        } catch (Exception $e) {
            registrarLog("Error creando alerta nueva reserva: " . $e->getMessage(), 'error');
            return false;
        }
    }

    public function alertaViajeIniciado($viajeId) {
        try {
            // Obtener datos del viaje y pasajeros
            $sql = "SELECT v.*, c.nombre as conductor_nombre, o.nombre as origen, d.nombre as destino
                    FROM viajes v
                    INNER JOIN usuarios c ON v.conductor_id = c.id
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    WHERE v.id = ?";

            $viaje = $this->bd->obtenerUno($sql, [$viajeId]);

            if (!$viaje) {
                return false;
            }

            // Obtener pasajeros
            $sql = "SELECT pasajero_id FROM reservas WHERE viaje_id = ? AND estado = 'confirmada'";
            $pasajeros = $this->bd->obtenerTodos($sql, [$viajeId]);

            // Alerta para cada pasajero
            foreach ($pasajeros as $pasajero) {
                $this->crearAlerta([
                    'usuario_id' => $pasajero['pasajero_id'],
                    'tipo' => 'viaje_iniciado',
                    'titulo' => '¡Tu Viaje ha Comenzado!',
                    'mensaje' => "Tu conductor {$viaje['conductor_nombre']} ha iniciado el viaje de {$viaje['origen']} a {$viaje['destino']}",
                    'categoria' => 'viajes',
                    'prioridad' => 'alta',
                    'datos_adicionales' => [
                        'viaje_id' => $viajeId,
                        'conductor_nombre' => $viaje['conductor_nombre']
                    ]
                ]);
            }

            return true;

        } catch (Exception $e) {
            registrarLog("Error creando alerta viaje iniciado: " . $e->getMessage(), 'error');
            return false;
        }
    }

    public function alertaPagoRecibido($pagoId) {
        try {
            // Obtener datos del pago
            $sql = "SELECT p.*, r.codigo_reserva, u.nombre as pasajero_nombre,
                           v.origen, v.destino, c.nombre as conductor_nombre
                    FROM pagos p
                    INNER JOIN reservas r ON p.reserva_id = r.id
                    INNER JOIN usuarios u ON p.pasajero_id = u.id
                    INNER JOIN viajes v ON r.viaje_id = v.id
                    INNER JOIN usuarios c ON v.conductor_id = c.id
                    WHERE p.id = ?";

            $pago = $this->bd->obtenerUno($sql, [$pagoId]);

            if (!$pago) {
                return false;
            }

            // Alerta para el pasajero
            $this->crearAlerta([
                'usuario_id' => $pago['pasajero_id'],
                'tipo' => 'pago_realizado',
                'titulo' => 'Pago Procesado',
                'mensaje' => "Tu pago de {$this->formatearPrecio($pago['monto'])} por el viaje {$pago['origen']}-{$pago['destino']} ha sido procesado exitosamente",
                'categoria' => 'pagos',
                'prioridad' => 'normal',
                'datos_adicionales' => [
                    'pago_id' => $pagoId,
                    'reserva_id' => $pago['reserva_id'],
                    'monto' => $pago['monto'],
                    'metodo_pago' => $pago['metodo_pago']
                ]
            ]);

            // Alerta para el conductor
            $this->crearAlerta([
                'usuario_id' => $pago['conductor_id'],
                'tipo' => 'pago_recibido',
                'titulo' => '¡Nuevo Pago Recibido!',
                'mensaje' => "Has recibido {$this->formatearPrecio($pago['monto'])} de {$pago['pasajero_nombre']} por el viaje a {$pago['destino']}",
                'categoria' => 'pagos',
                'prioridad' => 'alta',
                'datos_adicionales' => [
                    'pago_id' => $pagoId,
                    'reserva_id' => $pago['reserva_id'],
                    'monto' => $pago['monto'],
                    'pasajero_nombre' => $pago['pasajero_nombre']
                ]
            ]);

            return true;

        } catch (Exception $e) {
            registrarLog("Error creando alerta pago recibido: " . $e->getMessage(), 'error');
            return false;
        }
    }

    private function formatearPrecio($precio) {
        return '$' . number_format($precio, 0, ',', '.');
    }
}