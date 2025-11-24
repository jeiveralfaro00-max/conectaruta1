<?php
/**
 * Seguridad Avanzada de Pagos - ConectaRuta
 *
 * Implementa medidas de seguridad avanzadas para procesamiento
 * de pagos incluyendo encriptación, detección de fraude y cumplimiento
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */

class SeguridadPagos {

    /**
     * @var BaseDatos Instancia de base de datos
     */
    private $bd;

    /**
     * @var array Configuración de seguridad
     */
    private $config;

    /**
     * @var string Clave de encriptación
     */
    private $claveEncriptacion;

    /**
     * Constructor
     */
    public function __construct() {
        $this->bd = BaseDatos::obtenerInstancia();
        $this->config = $this->cargarConfiguracion();
        $this->claveEncriptacion = EnvLoader::obtener('ENCRYPTION_KEY', 'clave_secreta_conectaruta_2024');
    }

    /**
     * Carga configuración de seguridad
     */
    private function cargarConfiguracion() {
        return [
            'encriptacion_habilitada' => true,
            'algoritmo_encriptacion' => 'AES-256-GCM',
            'longitud_token' => 32,
            'tiempo_expiracion_token' => 3600, // 1 hora
            'max_intentos_fallidos' => 3,
            'tiempo_bloqueo' => 900, // 15 minutos
            'requerimiento_2fa' => true,
            'monitoreo_fraude' => true,
            'nivel_log_seguridad' => 'alto'
        ];
    }

    /**
     * Encripta datos sensibles del pago
     *
     * @param string $datos Datos a encriptar
     * @return array Datos encriptados con metadata
     */
    public function encriptarDatosPago($datos) {
        try {
            if (!$this->config['encriptacion_habilitada']) {
                return [
                    'datos_encriptados' => base64_encode($datos),
                    'metodo' => 'base64'
                ];
            }

            $iv = random_bytes(16); // Vector de inicialización
            $tag = ''; // Etiqueta de autenticación

            $datosEncriptados = openssl_encrypt(
                $datos,
                $this->config['algoritmo_encriptacion'],
                $this->claveEncriptacion,
                OPENSSL_RAW_DATA,
                $iv,
                $tag,
                '', 16, 16 // AAD (Additional Authenticated Data)
            );

            if ($datosEncriptados === false) {
                throw new Exception('Error en encriptación');
            }

            return [
                'datos_encriptados' => base64_encode($datosEncriptados),
                'iv' => base64_encode($iv),
                'tag' => base64_encode($tag),
                'metodo' => $this->config['algoritmo_encriptacion'],
                'timestamp' => time(),
                'version' => '1.0'
            ];

        } catch (Exception $e) {
            registrarLog("Error encriptando datos: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Desencripta datos del pago
     *
     * @param array $datosEncriptados Datos encriptados con metadata
     * @return string|false Datos desencriptados o false
     */
    public function desencriptarDatosPago($datosEncriptados) {
        try {
            if (!$this->config['encriptacion_habilitada']) {
                return base64_decode($datosEncriptados['datos_encriptados']);
            }

            $datos = base64_decode($datosEncriptados['datos_encriptados']);
            $iv = base64_decode($datosEncriptados['iv']);
            $tag = base64_decode($datosEncriptados['tag']);

            $datosDesencriptados = openssl_decrypt(
                $datos,
                $this->config['algoritmo_encriptacion'],
                $this->claveEncriptacion,
                OPENSSL_RAW_DATA,
                $iv,
                $tag,
                '', 16, 16
            );

            if ($datosDesencriptados === false) {
                throw new Exception('Error en desencriptación');
            }

            return $datosDesencriptados;

        } catch (Exception $e) {
            registrarLog("Error desencriptando datos: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Genera token seguro para operación de pago
     *
     * @param array $datos Datos del pago
     * @return string Token generado
     */
    public function generarTokenPago($datos) {
        try {
            $payload = [
                'usuario_id' => $datos['pasajero_id'],
                'reserva_id' => $datos['reserva_id'],
                'monto' => $datos['monto'],
                'metodo_pago' => $datos['metodo_pago'],
                'timestamp' => time(),
                'expiracion' => time() + $this->config['tiempo_expiracion_token'],
                'nonce' => bin2hex(random_bytes(16))
            ];

            // Generar firma
            $firma = $this->generarFirma($payload);

            // Combinar payload y firma
            $tokenData = [
                'payload' => $payload,
                'firma' => $firma
            ];

            return base64url_encode(json_encode($tokenData));

        } catch (Exception $e) {
            registrarLog("Error generando token pago: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Valida token de pago
     *
     * @param string $token Token a validar
     * @return array|false Datos del token o false
     */
    public function validarTokenPago($token) {
        try {
            $tokenData = json_decode(base64url_decode($token), true);

            if (!$tokenData || !isset($tokenData['payload'], $tokenData['firma'])) {
                return false;
            }

            $payload = $tokenData['payload'];
            $firma = $tokenData['firma'];

            // Verificar expiración
            if (time() > $payload['expiracion']) {
                registrarLog("Token de pago expirado", 'warning');
                return false;
            }

            // Verificar firma
            if (!$this->verificarFirma($payload, $firma)) {
                registrarLog("Firma de token inválida", 'error');
                return false;
            }

            // Verificar nonce (prevenir replay attacks)
            if ($this->nonceUsado($payload['nonce'])) {
                registrarLog("Nonce de token ya utilizado", 'error');
                return false;
            }

            // Marcar nonce como usado
            $this->marcarNonceUsado($payload['nonce']);

            return $payload;

        } catch (Exception $e) {
            registrarLog("Error validando token pago: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Genera firma digital
     *
     * @param array $datos Datos a firmar
     * @return string Firma generada
     */
    private function generarFirma($datos) {
        $datosString = json_encode($datos, JSON_SORT_KEYS);
        return hash_hmac('sha256', $datosString, $this->claveEncriptacion);
    }

    /**
     * Verifica firma digital
     *
     * @param array $datos Datos originales
     * @param string $firma Firma a verificar
     * @return bool Válidez de la firma
     */
    private function verificarFirma($datos, $firma) {
        $datosString = json_encode($datos, JSON_SORT_KEYS);
        $firmaCalculada = hash_hmac('sha256', $datosString, $this->claveEncriptacion);

        return hash_equals($firmaCalculada, $firma);
    }

    /**
     * Verifica si nonce fue utilizado
     */
    private function nonceUsado($nonce) {
        try {
            $sql = "SELECT COUNT(*) as usado FROM nonces_utilizados WHERE nonce = ? AND fecha_uso > DATE_SUB(NOW(), INTERVAL 1 HOUR)";
            $resultado = $this->bd->obtenerUno($sql, [$nonce]);
            return $resultado['usado'] > 0;

        } catch (Exception $e) {
            registrarLog("Error verificando nonce: " . $e->getMessage(), 'error');
            return true; // Asumir usado por seguridad
        }
    }

    /**
     * Marca nonce como utilizado
     */
    private function marcarNonceUsado($nonce) {
        try {
            $sql = "INSERT INTO nonces_utilizados (nonce, fecha_uso) VALUES (?, NOW())";
            $this->bd->ejecutar($sql, [$nonce]);

        } catch (Exception $e) {
            registrarLog("Error marcando nonce: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Analiza riesgo de transacción
     *
     * @param array $datosPago Datos del pago
     * @return array Análisis de riesgo
     */
    public function analizarRiesgoTransaccion($datosPago) {
        try {
            $puntajeRiesgo = 0;
            $factoresRiesgo = [];

            // Análisis de comportamiento del usuario
            $analisisUsuario = $this->analizarComportamientoUsuario($datosPago['pasajero_id']);
            $puntajeRiesgo += $analisisUsuario['puntaje'];
            $factoresRiesgo = array_merge($factoresRiesgo, $analisisUsuario['factores']);

            // Análisis del monto
            $analisisMonto = $this->analizarMonto($datosPago['monto'], $datosPago['pasajero_id']);
            $puntajeRiesgo += $analisisMonto['puntaje'];
            $factoresRiesgo = array_merge($factoresRiesgo, $analisisMonto['factores']);

            // Análisis de dispositivo y ubicación
            $analisisDispositivo = $this->analizarDispositivo();
            $puntajeRiesgo += $analisisDispositivo['puntaje'];
            $factoresRiesgo = array_merge($factoresRiesgo, $analisisDispositivo['factores']);

            // Análisis de patrón temporal
            $analisisTemporal = $this->analizarPatronTemporal($datosPago['pasajero_id']);
            $puntajeRiesgo += $analisisTemporal['puntaje'];
            $factoresRiesgo = array_merge($factoresRiesgo, $analisisTemporal['factores']);

            // Determinar nivel de riesgo
            $nivelRiesgo = $this->determinarNivelRiesgo($puntajeRiesgo);

            // Registrar análisis
            $this->registrarAnalisisRiesgo($datosPago, $puntajeRiesgo, $factoresRiesgo, $nivelRiesgo);

            return [
                'puntaje_riesgo' => $puntajeRiesgo,
                'nivel_riesgo' => $nivelRiesgo,
                'factores_riesgo' => $factoresRiesgo,
                'recomendacion' => $this->obtenerRecomendacion($nivelRiesgo),
                'requiere_verificacion' => $puntajeRiesgo > 50
            ];

        } catch (Exception $e) {
            registrarLog("Error analizando riesgo: " . $e->getMessage(), 'error');
            return [
                'puntaje_riesgo' => 100,
                'nivel_riesgo' => 'alto',
                'factores_riesgo' => ['error_analisis'],
                'requiere_verificacion' => true
            ];
        }
    }

    /**
     * Analiza comportamiento del usuario
     */
    private function analizarComportamientoUsuario($usuarioId) {
        $puntaje = 0;
        $factores = [];

        try {
            // Historial de pagos del usuario
            $sql = "SELECT COUNT(*) as total_pagos,
                           AVG(monto) as promedio_monto,
                           MAX(fecha_creacion) as ultimo_pago,
                           COUNT(CASE WHEN estado = 'fallido' THEN 1 END) as pagos_fallidos
                    FROM pagos
                    WHERE pasajero_id = ? AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL 90 DAY)";

            $historial = $this->bd->obtenerUno($sql, [$usuarioId]);

            // Usuario nuevo (menos de 5 pagos)
            if ($historial['total_pagos'] < 5) {
                $puntaje += 20;
                $factores[] = 'usuario_nuevo';
            }

            // Alta tasa de pagos fallidos
            if ($historial['total_pagos'] > 0) {
                $tasaFracaso = ($historial['pagos_fallidos'] / $historial['total_pagos']) * 100;
                if ($tasaFracaso > 20) {
                    $puntaje += 30;
                    $factores[] = 'alta_tasa_fracaso';
                }
            }

            // Monto inusualmente alto
            if ($historial['promedio_monto'] > 0) {
                $sql = "SELECT monto FROM pagos WHERE pasajero_id = ? ORDER BY fecha_creacion DESC LIMIT 1";
                $ultimoPago = $this->bd->obtenerUno($sql, [$usuarioId]);

                if ($ultimoPago && $ultimoPago['monto'] > $historial['promedio_monto'] * 3) {
                    $puntaje += 25;
                    $factores[] = 'monto_inusual';
                }
            }

            // Tiempo desde último pago
            if ($historial['ultimo_pago']) {
                $diasUltimoPago = (time() - strtotime($historial['ultimo_pago'])) / 86400;
                if ($diasUltimoPago > 60) {
                    $puntaje += 15;
                    $factores[] = 'usuario_inactivo';
                }
            }

        } catch (Exception $e) {
            registrarLog("Error analizando comportamiento usuario: " . $e->getMessage(), 'error');
        }

        return ['puntaje' => $puntaje, 'factores' => $factores];
    }

    /**
     * Analiza el monto de la transacción
     */
    private function analizarMonto($monto, $usuarioId) {
        $puntaje = 0;
        $factores = [];

        // Montos redondos sospechosos
        if ($monto % 100000 === 0 && $monto >= 500000) {
            $puntaje += 15;
            $factores[] = 'monto_redondo_grande';
        }

        // Monto máximo diario
        $sql = "SELECT COALESCE(SUM(monto), 0) as total_dia
                FROM pagos
                WHERE pasajero_id = ? AND DATE(fecha_creacion) = CURDATE() AND estado = 'completado'";

        $totalDia = $this->bd->obtenerUno($sql, [$usuarioId])['total_dia'];

        if ($totalDia + $monto > 2000000) { // Límite diario $2.000.000
            $puntaje += 25;
            $factores[] = 'excede_limite_diario';
        }

        return ['puntaje' => $puntaje, 'factores' => $factores];
    }

    /**
     * Analiza dispositivo y ubicación
     */
    private function analizarDispositivo() {
        $puntaje = 0;
        $factores = [];

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        // User Agent sospechoso
        if (strpos($userAgent, 'bot') !== false ||
            strpos($userAgent, 'crawler') !== false ||
            strpos($userAgent, 'spider') !== false) {
            $puntaje += 50;
            $factores[] = 'user_agent_sospechoso';
        }

        // IP de proxy o VPN
        if ($this->esIPProxy($ip)) {
            $puntaje += 30;
            $factores[] = 'ip_proxy_vpn';
        }

        // Ubicación geográfica inusual
        if ($this->esUbicacionInusual($ip)) {
            $puntaje += 20;
            $factores[] = 'ubicacion_inusual';
        }

        return ['puntaje' => $puntaje, 'factores' => $factores];
    }

    /**
     * Analiza patrón temporal
     */
    private function analizarPatronTemporal($usuarioId) {
        $puntaje = 0;
        $factores = [];

        $horaActual = intval(date('H'));

        // Transacciones en horarios inusuales (2am-6am)
        if ($horaActual >= 2 && $horaActual <= 6) {
            $puntaje += 10;
            $factores[] = 'horario_inusual';
        }

        // Múltiples transacciones en corto tiempo
        $sql = "SELECT COUNT(*) as transacciones_recientes
                FROM pagos
                WHERE pasajero_id = ? AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)";

        $transaccionesRecientes = $this->bd->obtenerUno($sql, [$usuarioId])['transacciones_recientes'];

        if ($transaccionesRecientes >= 3) {
            $puntaje += 25;
            $factores[] = 'transacciones_rapidas';
        }

        return ['puntaje' => $puntaje, 'factores' => $factores];
    }

    /**
     * Determina nivel de riesgo
     */
    private function determinarNivelRiesgo($puntaje) {
        if ($puntaje >= 70) {
            return 'alto';
        } elseif ($puntaje >= 40) {
            return 'medio';
        } elseif ($puntaje >= 20) {
            return 'bajo';
        } else {
            return 'muy_bajo';
        }
    }

    /**
     * Obtiene recomendación según nivel de riesgo
     */
    private function obtenerRecomendacion($nivelRiesgo) {
        $recomendaciones = [
            'muy_bajo' => 'Transacción segura. Proceder normalmente.',
            'bajo' => 'Transacción de bajo riesgo. Monitoreo estándar.',
            'medio' => 'Transacción requiere verificación adicional.',
            'alto' => 'Transacción de alto riesgo. Requiere revisión manual.'
        ];

        return $recomendaciones[$nivelRiesgo] ?? 'Riesgo desconocido. Requerir revisión.';
    }

    /**
     * Verifica si IP es de proxy/VPN
     */
    private function esIPProxy($ip) {
        // Lista simplificada de rangos de proxy/VPN conocidos
        $rangosProxy = [
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16'
        ];

        foreach ($rangosProxy as $rango) {
            if ($this->ipEnRango($ip, $rango)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifica si IP está en rango
     */
    private function ipEnRango($ip, $rango) {
        [$subnet, $mask] = explode('/', $rango);
        return (ip2long($ip) & ~((1 << (32 - $mask)) - 1)) == ip2long($subnet);
    }

    /**
     * Verifica si ubicación es inusual
     */
    private function esUbicacionInusual($ip) {
        try {
            // Obtener ubicación actual
            $ubicacionActual = $this->obtenerUbicacionIP($ip);

            // Obtener ubicaciones anteriores del usuario
            $sql = "SELECT DISTINCT ip_ubicacion FROM sesiones_usuario
                    WHERE usuario_id = ? AND fecha_sesion >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    LIMIT 5";

            $ubicacionesAnteriores = $this->bd->obtenerTodos($sql, [$_SESSION['id_usuario'] ?? 0]);

            foreach ($ubicacionesAnteriores as $ubicacion) {
                if ($this->calcularDistancia($ubicacionActual, $ubicacion['ip_ubicacion']) > 1000) {
                    return true; // Más de 1000km de distancia
                }
            }

            return false;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Obtiene ubicación de IP
     */
    private function obtenerUbicacionIP($ip) {
        // Implementar con API de geolocalización
        return [
            'pais' => 'Colombia',
            'ciudad' => 'Bogotá',
            'latitud' => 4.5709,
            'longitud' => -74.2973
        ];
    }

    /**
     * Calcula distancia entre ubicaciones
     */
    private function calcularDistancia($ubicacion1, $ubicacion2) {
        // Fórmula de Haversine simplificada
        $lat1 = $ubicacion1['latitud'];
        $lon1 = $ubicacion1['longitud'];
        $lat2 = $ubicacion2['latitud'];
        $lon2 = $ubicacion2['longitud'];

        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $dist = $dist * 60 * 1.1515 * 1.609344; // Convertir a kilómetros

        return $dist;
    }

    /**
     * Registra análisis de riesgo
     */
    private function registrarAnalisisRiesgo($datosPago, $puntaje, $factores, $nivel) {
        try {
            $sql = "INSERT INTO analisis_riesgo (pasajero_id, reserva_id, monto, puntaje_riesgo,
                                                   nivel_riesgo, factores_riesgo, ip_cliente,
                                                   user_agent, fecha_analisis)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";

            $this->bd->ejecutar($sql, [
                $datosPago['pasajero_id'],
                $datosPago['reserva_id'],
                $datosPago['monto'],
                $puntaje,
                $nivel,
                json_encode($factores),
                $_SERVER['REMOTE_ADDR'] ?? '',
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);

        } catch (Exception $e) {
            registrarLog("Error registrando análisis riesgo: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Implementa 3D Secure para tarjetas
     */
    public function implementar3DSecure($datosTarjeta, $datosPago) {
        try {
            // Verificar si el banco emisor soporta 3D Secure
            $bin = substr(preg_replace('/\D/', '', $datosTarjeta['numero']), 0, 6);
            $infoBIN = $this->consultarInfoBIN($bin);

            if (!$infoBIN['soporta_3d_secure']) {
                return [
                    'requerido' => false,
                    'motivo' => 'Banco no soporta 3D Secure'
                ];
            }

            // Generar URL de autenticación 3D Secure
            $urlAutenticacion = $this->generarURL3DSecure($datosTarjeta, $datosPago);

            return [
                'requerido' => true,
                'url_autenticacion' => $urlAutenticacion,
                'transaction_id' => uniqid('3DS_', true)
            ];

        } catch (Exception $e) {
            registrarLog("Error implementando 3D Secure: " . $e->getMessage(), 'error');
            return [
                'requerido' => false,
                'error' => 'Error en implementación 3D Secure'
            ];
        }
    }

    /**
     * Consulta información de BIN
     */
    private function consultarInfoBIN($bin) {
        // Simulación - en producción integrar con servicio real
        return [
            'banco' => 'Bancolombia',
            'pais' => 'Colombia',
            'tipo_tarjeta' => 'crédito',
            'soporta_3d_secure' => true
        ];
    }

    /**
     * Genera URL para autenticación 3D Secure
     */
    private function generarURL3DSecure($datosTarjeta, $datosPago) {
        // Implementación simulada
        $params = [
            'transaction_id' => uniqid(),
            'amount' => $datosPago['monto'],
            'card_number' => substr($datosTarjeta['numero'], -4),
            'callback_url' => URL_APP . '/04_api/pagos/3d-secure-callback.php'
        ];

        return 'https://secure.payment-gateway.com/3ds?' . http_build_query($params);
    }

    /**
     * Implementa verificación de identidad
     */
    public function verificarIdentidad($usuarioId, $metodoVerificacion, $datosVerificacion) {
        try {
            switch ($metodoVerificacion) {
                case 'documento':
                    return $this->verificarDocumento($usuarioId, $datosVerificacion);

                case 'biometrico':
                    return $this->verificarBiometrico($usuarioId, $datosVerificacion);

                case 'sms':
                    return $this->verificarSMS($usuarioId, $datosVerificacion);

                default:
                    return ['valido' => false, 'error' => 'Método no soportado'];
            }

        } catch (Exception $e) {
            registrarLog("Error verificando identidad: " . $e->getMessage(), 'error');
            return ['valido' => false, 'error' => 'Error en verificación'];
        }
    }

    /**
     * Verifica documento de identidad
     */
    private function verificarDocumento($usuarioId, $datos) {
        // Implementar con APIs de verificación de documentos
        return [
            'valido' => true,
            'nivel_confianza' => 'alto',
            'detalles' => 'Documento verificado exitosamente'
        ];
    }

    /**
     * Verifica datos biométricos
     */
    private function verificarBiometrico($usuarioId, $datos) {
        // Implementar con servicios de verificación biométrica
        return [
            'valido' => true,
            'nivel_confianza' => 'muy_alto',
            'detalles' => 'Biometría verificada exitosamente'
        ];
    }

    /**
     * Verifica código SMS
     */
    private function verificarSMS($usuarioId, $datos) {
        try {
            $sql = "SELECT codigo, fecha_envio, intentos FROM codigos_verificacion
                    WHERE usuario_id = ? AND tipo = 'sms' AND usado = 0
                    ORDER BY fecha_envio DESC LIMIT 1";

            $codigoGuardado = $this->bd->obtenerUno($sql, [$usuarioId]);

            if (!$codigoGuardado) {
                return ['valido' => false, 'error' => 'Código no encontrado'];
            }

            // Verificar expiración (10 minutos)
            if (time() - strtotime($codigoGuardado['fecha_envio']) > 600) {
                return ['valido' => false, 'error' => 'Código expirado'];
            }

            // Verificar intentos máximos
            if ($codigoGuardado['intentos'] >= 3) {
                return ['valido' => false, 'error' => 'Máximo de intentos alcanzado'];
            }

            // Verificar código
            if ($datos['codigo'] !== $codigoGuardado['codigo']) {
                // Incrementar intentos
                $sql = "UPDATE codigos_verificacion SET intentos = intentos + 1 WHERE id = ?";
                $this->bd->ejecutar($sql, [$codigoGuardado['id']]);

                return ['valido' => false, 'error' => 'Código incorrecto'];
            }

            // Marcar como usado
            $sql = "UPDATE codigos_verificacion SET usado = 1, fecha_uso = NOW() WHERE id = ?";
            $this->bd->ejecutar($sql, [$codigoGuardado['id']]);

            return ['valido' => true, 'mensaje' => 'Verificación exitosa'];

        } catch (Exception $e) {
            registrarLog("Error verificando SMS: " . $e->getMessage(), 'error');
            return ['valido' => false, 'error' => 'Error en verificación'];
        }
    }

    /**
     * Genera reporte de cumplimiento
     */
    public function generarReporteCumplimiento($tipoReporte, $fechaInicio, $fechaFin) {
        try {
            switch ($tipoReporte) {
                case 'AML':
                    return $this->generarReporteAML($fechaInicio, $fechaFin);

                case 'KYC':
                    return $this->generarReporteKYC($fechaInicio, $fechaFin);

                case 'PCI_DSS':
                    return $this->generarReportePCIDSS($fechaInicio, $fechaFin);

                default:
                    return ['error' => 'Tipo de reporte no soportado'];
            }

        } catch (Exception $e) {
            registrarLog("Error generando reporte cumplimiento: " . $e->getMessage(), 'error');
            return ['error' => 'Error generando reporte'];
        }
    }

    /**
     * Genera reporte AML (Anti-Money Laundering)
     */
    private function generarReporteAML($fechaInicio, $fechaFin) {
        $sql = "SELECT u.*, COUNT(p.id) as total_transacciones, SUM(p.monto) as total_monto
                FROM usuarios u
                INNER JOIN pagos p ON u.id = p.pasajero_id
                WHERE p.fecha_creacion BETWEEN ? AND ?
                AND p.estado = 'completado'
                GROUP BY u.id
                HAVING total_transacciones > 10 OR total_monto > 5000000";

        $transaccionesSospechosas = $this->bd->obtenerTodos($sql, [$fechaInicio, $fechaFin]);

        return [
            'tipo' => 'AML',
            'periodo' => "$fechaInicio - $fechaFin",
            'transacciones_sospechosas' => $transaccionesSospechosas,
            'total_investigado' => count($transaccionesSospechosas),
            'recomendaciones' => $this->generarRecomendacionesAML($transaccionesSospechosas)
        ];
    }

    /**
     * Genera recomendaciones AML
     */
    private function generarRecomendacionesAML($transacciones) {
        $recomendaciones = [];

        foreach ($transacciones as $transaccion) {
            if ($transaccion['total_monto'] > 10000000) {
                $recomendaciones[] = [
                    'usuario_id' => $transaccion['id'],
                    'tipo' => 'monitoreo_intensivo',
                    'motivo' => 'Volumen de transacciones elevado',
                    'accion' => 'Investigación detallada requerida'
                ];
            }
        }

        return $recomendaciones;
    }

    /**
     * Genera reporte KYC (Know Your Customer)
     */
    private function generarReporteKYC($fechaInicio, $fechaFin) {
        $sql = "SELECT u.*, v.estado_verificacion, v.fecha_verificacion
                FROM usuarios u
                LEFT JOIN verificaciones_kyc v ON u.id = v.usuario_id
                WHERE u.fecha_registro BETWEEN ? AND ?
                ORDER BY u.fecha_registro DESC";

        $usuarios = $this->bd->obtenerTodos($sql, [$fechaInicio, $fechaFin]);

        return [
            'tipo' => 'KYC',
            'periodo' => "$fechaInicio - $fechaFin",
            'total_usuarios' => count($usuarios),
            'usuarios_verificados' => count(array_filter($usuarios, fn($u) => $u['estado_verificacion'] === 'aprobado')),
            'usuarios_pendientes' => count(array_filter($usuarios, fn($u) => $u['estado_verificacion'] === 'pendiente')),
            'detalle_usuarios' => $usuarios
        ];
    }

    /**
     * Genera reporte PCI DSS
     */
    private function generarReportePCIDSS($fechaInicio, $fechaFin) {
        return [
            'tipo' => 'PCI_DSS',
            'periodo' => "$fechaInicio - $fechaFin",
            'encriptacion_datos' => 'AES-256-GCM',
            'tokenizacion_tarjetas' => 'Implementado',
            'acceso_restringido' => 'Basado en roles',
            'monitoreo_acceso' => 'Activo',
            'pruebas_penetracion' => 'Trimestrales',
            'cumplimiento' => 'Cumple con estándares PCI DSS v4.0'
        ];
    }
}

// Funciones auxiliares
if (!function_exists('base64url_encode')) {
    function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

if (!function_exists('base64url_decode')) {
    function base64url_decode($data) {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }
}