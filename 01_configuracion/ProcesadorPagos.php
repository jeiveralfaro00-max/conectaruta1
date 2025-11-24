<?php
/**
 * Procesador de Pagos Seguros - ConectaRuta
 *
 * Integra múltiples métodos de pago con seguridad avanzada,
 * validación y procesamiento en tiempo real
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */

class ProcesadorPagos {

    /**
     * @var BaseDatos Instancia de base de datos
     */
    private $bd;

    /**
     * @var array Configuración de pasarelas de pago
     */
    private $pasarelas;

    /**
     * @var array Métodos de pago habilitados
     */
    private $metodosHabilitados;

    /**
     * Constructor
     */
    public function __construct() {
        $this->bd = BaseDatos::obtenerInstancia();
        $this->pasarelas = $this->cargarPasarelas();
        $this->metodosHabilitados = $this->cargarMetodosHabilitados();
    }

    /**
     * Carga configuración de pasarelas de pago
     */
    private function cargarPasarelas() {
        return [
            'wompi' => [
                'habilitado' => EnvLoader::obtener('WOMPI_HABILITADO', false),
                'public_key' => EnvLoader::obtener('WOMPI_PUBLIC_KEY'),
                'private_key' => EnvLoader::obtener('WOMPI_PRIVATE_KEY'),
                'integrity_key' => EnvLoader::obtener('WOMPI_INTEGRITY_KEY'),
                'api_url' => 'https://production.wompi.co/v1'
            ],
            'epayco' => [
                'habilitado' => EnvLoader::obtener('EPAYCO_HABILITADO', false),
                'api_key' => EnvLoader::obtener('EPAYCO_API_KEY'),
                'private_key' => EnvLoader::obtener('EPAYCO_PRIVATE_KEY'),
                'api_url' => 'https://secure.epayco.co/payment/v1'
            ],
            'place_to_pay' => [
                'habilitado' => EnvLoader::obtener('PLACETOPAY_HABILITADO', false),
                'login' => EnvLoader::obtener('PLACETOPAY_LOGIN'),
                'secret_key' => EnvLoader::obtener('PLACETOPAY_SECRET_KEY'),
                'api_url' => 'https://checkout.placetopay.com/api/session'
            ]
        ];
    }

    /**
     * Carga métodos de pago habilitados
     */
    private function cargarMetodosHabilitados() {
        return [
            'tarjeta' => [
                'nombre' => 'Tarjeta de Crédito/Débito',
                'icono' => 'fas fa-credit-card',
                'pasarelas' => ['wompi', 'epayco', 'place_to_pay'],
                'comision' => 2.5, // 2.5%
                'seguro' => true
            ],
            'nequi' => [
                'nombre' => 'Nequi',
                'icono' => 'fas fa-mobile-alt',
                'pasarelas' => ['wompi', 'epayco'],
                'comision' => 1.0, // 1.0%
                'seguro' => true
            ],
            'daviplata' => [
                'nombre' => 'Daviplata',
                'icono' => 'fas fa-wallet',
                'pasarelas' => ['wompi', 'epayco'],
                'comision' => 1.0, // 1.0%
                'seguro' => true
            ],
            'pse' => [
                'nombre' => 'PSE',
                'icono' => 'fas fa-university',
                'pasarelas' => ['wompi', 'epayco', 'place_to_pay'],
                'comision' => 0.8, // 0.8%
                'seguro' => true
            ],
            'efectivo' => [
                'nombre' => 'Efectivo',
                'icono' => 'fas fa-money-bill',
                'pasarelas' => [],
                'comision' => 0.0, // 0%
                'seguro' => false
            ]
        ];
    }

    /**
     * Procesa pago con método específico
     *
     * @param array $datos Datos del pago
     * @return array Resultado del procesamiento
     */
    public function procesarPago($datos) {
        try {
            // Validar datos básicos
            if (!$this->validarDatosPago($datos)) {
                return [
                    'success' => false,
                    'error' => 'Datos de pago inválidos',
                    'code' => 'INVALID_DATA'
                ];
            }

            // Verificar método de pago
            $metodo = $datos['metodo_pago'];
            if (!isset($this->metodosHabilitados[$metodo])) {
                return [
                    'success' => false,
                    'error' => 'Método de pago no habilitado',
                    'code' => 'METHOD_NOT_ENABLED'
                ];
            }

            // Aplicar validaciones de seguridad
            $resultadoSeguridad = $this->validarSeguridad($datos);
            if (!$resultadoSeguridad['valido']) {
                return [
                    'success' => false,
                    'error' => $resultadoSeguridad['error'],
                    'code' => 'SECURITY_VALIDATION_FAILED'
                ];
            }

            // Procesar según método
            switch ($metodo) {
                case 'tarjeta':
                    return $this->procesarPagoTarjeta($datos);

                case 'nequi':
                    return $this->procesarPagoNequi($datos);

                case 'daviplata':
                    return $this->procesarPagoDaviplata($datos);

                case 'pse':
                    return $this->procesarPagoPSE($datos);

                case 'efectivo':
                    return $this->procesarPagoEfectivo($datos);

                default:
                    return [
                        'success' => false,
                        'error' => 'Método de pago no implementado',
                        'code' => 'METHOD_NOT_IMPLEMENTED'
                    ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando pago: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => 'Error interno del procesador',
                'code' => 'INTERNAL_ERROR'
            ];
        }
    }

    /**
     * Valida datos básicos del pago
     */
    private function validarDatosPago($datos) {
        $camposRequeridos = ['reserva_id', 'monto', 'metodo_pago', 'pasajero_id', 'conductor_id'];

        foreach ($camposRequeridos as $campo) {
            if (empty($datos[$campo])) {
                registrarLog("Campo requerido faltante: $campo", 'error');
                return false;
            }
        }

        // Validar monto
        if ($datos['monto'] <= 0 || $datos['monto'] > 5000000) { // Máximo $5.000.000
            registrarLog("Monto inválido: {$datos['monto']}", 'error');
            return false;
        }

        // Validar que la reserva existe y está activa
        $sql = "SELECT id, estado, precio FROM reservas WHERE id = ? AND pasajero_id = ?";
        $reserva = $this->bd->obtenerUno($sql, [$datos['reserva_id'], $datos['pasajero_id']]);

        if (!$reserva || $reserva['estado'] !== 'confirmada') {
            registrarLog("Reserva inválida: {$datos['reserva_id']}", 'error');
            return false;
        }

        // Validar que el monto coincida con el de la reserva
        if (abs($reserva['precio'] - $datos['monto']) > 100) { // Diferencia máxima $100
            registrarLog("Discrepancia de monto: Reserva {$reserva['precio']}, Pago {$datos['monto']}", 'error');
            return false;
        }

        return true;
    }

    /**
     * Aplica validaciones de seguridad
     */
    private function validarSeguridad($datos) {
        try {
            // Verificar límite de pagos por usuario
            $limiteDiario = $this->verificarLimiteDiario($datos['pasajero_id'], $datos['monto']);
            if (!$limiteDiario['permitido']) {
                return [
                    'valido' => false,
                    'error' => 'Límite diario de pagos excedido'
                ];
            }

            // Verificar pagos sospechosos
            $sospechoso = $this->detectarPagoSospechoso($datos);
            if ($sospechoso) {
                registrarLog("Pago sospechoso detectado: " . json_encode($datos), 'warning');
                return [
                    'valido' => false,
                    'error' => 'Pago requiere verificación manual'
                ];
            }

            // Verificar lista negra
            if ($this->estaEnListaNegra($datos['pasajero_id'])) {
                return [
                    'valido' => false,
                    'error' => 'Usuario no autorizado para realizar pagos'
                ];
            }

            return ['valido' => true];

        } catch (Exception $e) {
            registrarLog("Error en validación de seguridad: " . $e->getMessage(), 'error');
            return [
                'valido' => false,
                'error' => 'Error en validación de seguridad'
            ];
        }
    }

    /**
     * Verifica límite diario de pagos
     */
    private function verificarLimiteDiario($pasajeroId, $montoActual) {
        try {
            $sql = "SELECT COUNT(*) as cantidad, SUM(monto) as total
                    FROM pagos
                    WHERE pasajero_id = ? AND estado = 'completado'
                    AND DATE(fecha_creacion) = CURDATE()";

            $resultado = $this->bd->obtenerUno($sql, [$pasajeroId]);

            $limiteCantidad = 10; // Máximo 10 pagos por día
            $limiteMonto = 2000000; // Máximo $2.000.000 por día

            $cantidadActual = $resultado['cantidad'] + 1;
            $montoTotal = $resultado['total'] + $montoActual;

            return [
                'permitido' => $cantidadActual <= $limiteCantidad && $montoTotal <= $limiteMonto,
                'cantidad_actual' => $cantidadActual,
                'monto_total' => $montoTotal,
                'limite_cantidad' => $limiteCantidad,
                'limite_monto' => $limiteMonto
            ];

        } catch (Exception $e) {
            registrarLog("Error verificando límite diario: " . $e->getMessage(), 'error');
            return ['permitido' => false];
        }
    }

    /**
     * Detecta patrones sospechosos en pagos
     */
    private function detectarPagoSospechoso($datos) {
        try {
            // Verificar múltiples pagos a la misma reserva
            $sql = "SELECT COUNT(*) as cantidad
                    FROM pagos
                    WHERE reserva_id = ? AND estado != 'fallido'
                    AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)";

            $resultado = $this->bd->obtenerUno($sql, [$datos['reserva_id']]);

            if ($resultado['cantidad'] >= 3) {
                return true; // Múltiples intentos en 1 hora
            }

            // Verificar monto redondo sospechoso
            if ($datos['monto'] % 100000 === 0 && $datos['monto'] >= 500000) {
                return true; // Montos redondos grandes
            }

            // Verificar IP sospechosa (si está disponible)
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            if ($this->esIPSospechosa($ip)) {
                return true;
            }

            return false;

        } catch (Exception $e) {
            registrarLog("Error detectando pago sospechoso: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Verifica si IP está en lista sospechosa
     */
    private function esIPSospechosa($ip) {
        // Lista de IPs sospechosas (ejemplo)
        $ipsSospechosas = [
            '192.168.1.100', // Ejemplo de IP bloqueada
            '10.0.0.50'
        ];

        return in_array($ip, $ipsSospechosas);
    }

    /**
     * Verifica si usuario está en lista negra
     */
    private function estaEnListaNegra($pasajeroId) {
        try {
            $sql = "SELECT COUNT(*) as cantidad FROM lista_negra WHERE usuario_id = ? AND activa = 1";
            $resultado = $this->bd->obtenerUno($sql, [$pasajeroId]);
            return $resultado['cantidad'] > 0;

        } catch (Exception $e) {
            registrarLog("Error verificando lista negra: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Procesa pago con tarjeta
     */
    private function procesarPagoTarjeta($datos) {
        try {
            // Validar datos de tarjeta
            $datosTarjeta = $datos['datos_tarjeta'] ?? [];
            if (!$this->validarDatosTarjeta($datosTarjeta)) {
                return [
                    'success' => false,
                    'error' => 'Datos de tarjeta inválidos',
                    'code' => 'INVALID_CARD_DATA'
                ];
            }

            // Seleccionar pasarela disponible
            $pasarela = $this->seleccionarPasarela('tarjeta');
            if (!$pasarela) {
                return [
                    'success' => false,
                    'error' => 'No hay pasarelas de pago disponibles',
                    'code' => 'NO_GATEWAY_AVAILABLE'
                ];
            }

            // Procesar con pasarela seleccionada
            $resultado = $this->procesarConPasarela($pasarela, 'tarjeta', $datos);

            if ($resultado['success']) {
                // Registrar pago en base de datos
                $this->registrarPago($datos, $resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error procesando pago tarjeta: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => 'Error procesando pago con tarjeta',
                'code' => 'CARD_PROCESSING_ERROR'
            ];
        }
    }

    /**
     * Procesa pago con Nequi
     */
    private function procesarPagoNequi($datos) {
        try {
            // Validar datos Nequi
            $datosNequi = $datos['datos_nequi'] ?? [];
            if (!$this->validarDatosNequi($datosNequi)) {
                return [
                    'success' => false,
                    'error' => 'Datos de Nequi inválidos',
                    'code' => 'INVALID_NEQUI_DATA'
                ];
            }

            // Seleccionar pasarela
            $pasarela = $this->seleccionarPasarela('nequi');
            if (!$pasarela) {
                return [
                    'success' => false,
                    'error' => 'No hay pasarelas Nequi disponibles',
                    'code' => 'NO_NEQUI_GATEWAY'
                ];
            }

            // Procesar con pasarela
            $resultado = $this->procesarConPasarela($pasarela, 'nequi', $datos);

            if ($resultado['success']) {
                $this->registrarPago($datos, $resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error procesando pago Nequi: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => 'Error procesando pago Nequi',
                'code' => 'NEQUI_PROCESSING_ERROR'
            ];
        }
    }

    /**
     * Procesa pago con Daviplata
     */
    private function procesarPagoDaviplata($datos) {
        try {
            // Validar datos Daviplata
            $datosDaviplata = $datos['datos_daviplata'] ?? [];
            if (!$this->validarDatosDaviplata($datosDaviplata)) {
                return [
                    'success' => false,
                    'error' => 'Datos de Daviplata inválidos',
                    'code' => 'INVALID_DAVIPLATA_DATA'
                ];
            }

            // Seleccionar pasarela
            $pasarela = $this->seleccionarPasarela('daviplata');
            if (!$pasarela) {
                return [
                    'success' => false,
                    'error' => 'No hay pasarelas Daviplata disponibles',
                    'code' => 'NO_DAVIPLATA_GATEWAY'
                ];
            }

            // Procesar con pasarela
            $resultado = $this->procesarConPasarela($pasarela, 'daviplata', $datos);

            if ($resultado['success']) {
                $this->registrarPago($datos, $resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error procesando pago Daviplata: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => 'Error procesando pago Daviplata',
                'code' => 'DAVIPLATA_PROCESSING_ERROR'
            ];
        }
    }

    /**
     * Procesa pago con PSE
     */
    private function procesarPagoPSE($datos) {
        try {
            // Validar datos PSE
            $datosPSE = $datos['datos_pse'] ?? [];
            if (!$this->validarDatosPSE($datosPSE)) {
                return [
                    'success' => false,
                    'error' => 'Datos PSE inválidos',
                    'code' => 'INVALID_PSE_DATA'
                ];
            }

            // Seleccionar pasarela
            $pasarela = $this->seleccionarPasarela('pse');
            if (!$pasarela) {
                return [
                    'success' => false,
                    'error' => 'No hay pasarelas PSE disponibles',
                    'code' => 'NO_PSE_GATEWAY'
                ];
            }

            // PSE requiere redirección del usuario
            $resultado = $this->procesarConPasarela($pasarela, 'pse', $datos);

            if ($resultado['success'] && isset($resultado['redirect_url'])) {
                // Guardar pago como pendiente
                $this->registrarPagoPendiente($datos, $resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error procesando pago PSE: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => 'Error procesando pago PSE',
                'code' => 'PSE_PROCESSING_ERROR'
            ];
        }
    }

    /**
     * Procesa pago en efectivo
     */
    private function procesarPagoEfectivo($datos) {
        try {
            // Para efectivo, se registra como pendiente de confirmación
            $resultado = [
                'success' => true,
                'transaction_id' => 'EFECTIVO_' . uniqid() . '_' . time(),
                'status' => 'pending_confirmation',
                'message' => 'Pago en efectivo registrado. Esperando confirmación del conductor.',
                'confirmation_required' => true
            ];

            // Registrar como pendiente
            $this->registrarPago($datos, $resultado);

            // Notificar al conductor para confirmación
            $this->notificarConductorConfirmacion($datos);

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error procesando pago efectivo: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => 'Error procesando pago en efectivo',
                'code' => 'CASH_PROCESSING_ERROR'
            ];
        }
    }

    /**
     * Selecciona pasarela de pago disponible
     */
    private function seleccionarPasarela($metodo) {
        $pasarelasDisponibles = $this->metodosHabilitados[$metodo]['pasarelas'] ?? [];

        foreach ($pasarelasDisponibles as $pasarelaNombre) {
            if (isset($this->pasarelas[$pasarelaNombre]) &&
                $this->pasarelas[$pasarelaNombre]['habilitado']) {
                return $pasarelaNombre;
            }
        }

        return null;
    }

    /**
     * Procesa pago con pasarela específica
     */
    private function procesarConPasarela($pasarelaNombre, $metodo, $datos) {
        try {
            $pasarela = $this->pasarelas[$pasarelaNombre];

            switch ($pasarelaNombre) {
                case 'wompi':
                    return $this->procesarConWompi($pasarela, $metodo, $datos);

                case 'epayco':
                    return $this->procesarConEpayco($pasarela, $metodo, $datos);

                case 'place_to_pay':
                    return $this->procesarConPlaceToPay($pasarela, $metodo, $datos);

                default:
                    return [
                        'success' => false,
                        'error' => 'Pasarela no implementada',
                        'code' => 'GATEWAY_NOT_IMPLEMENTED'
                    ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando con pasarela $pasarelaNombre: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => 'Error procesando con pasarela de pago',
                'code' => 'GATEWAY_ERROR'
            ];
        }
    }

    /**
     * Procesa pago con Wompi
     */
    private function procesarConWompi($pasarela, $metodo, $datos) {
        try {
            // Preparar datos para Wompi
            $datosWompi = [
                'amount_in_cents' => intval($datos['monto'] * 100),
                'currency' => 'COP',
                'customer_email' => $datos['email_pasajero'] ?? '',
                'reference' => 'CR_' . uniqid(),
                'payment_method' => $this->mapearMetodoWompi($metodo)
            ];

            // Agregar datos específicos del método
            if ($metodo === 'tarjeta') {
                $datosWompi['payment_method_type'] = 'CARD';
                $datosWompi['card_number'] = $datos['datos_tarjeta']['numero'];
                $datosWompi['card_holder'] = $datos['datos_tarjeta']['titular'];
                $datosWompi['exp_month'] = $datos['datos_tarjeta']['mes'];
                $datosWompi['exp_year'] = $datos['datos_tarjeta']['año'];
                $datosWompi['cvc'] = $datos['datos_tarjeta']['cvv'];
            }

            // Realizar petición a Wompi API
            $respuesta = $this->hacerPeticionWompi($pasarela, 'transactions', $datosWompi);

            if ($respuesta && isset($respuesta['data'])) {
                $transaccion = $respuesta['data'];

                if ($transaccion['status'] === 'APPROVED') {
                    return [
                        'success' => true,
                        'transaction_id' => $transaccion['id'],
                        'status' => 'completed',
                        'authorization_code' => $transaccion['authorization_code'] ?? null,
                        'message' => 'Pago aprobado exitosamente'
                    ];
                } else {
                    return [
                        'success' => false,
                        'error' => $transaccion['status_message'] ?? 'Pago rechazado',
                        'code' => $transaccion['status'],
                        'status' => 'failed'
                    ];
                }
            }

            return [
                'success' => false,
                'error' => 'Error comunicándose con Wompi',
                'code' => 'GATEWAY_COMMUNICATION_ERROR'
            ];

        } catch (Exception $e) {
            registrarLog("Error procesando con Wompi: " . $e->getMessage(), 'error');
            return [
                'success' => false,
                'error' => 'Error procesando con Wompi',
                'code' => 'WOMPI_PROCESSING_ERROR'
            ];
        }
    }

    /**
     * Realiza petición a API de Wompi
     */
    private function hacerPeticionWompi($pasarela, $endpoint, $datos) {
        $url = $pasarela['api_url'] . '/' . $endpoint;

        $cabeceras = [
            'Authorization: Bearer ' . $pasarela['private_key'],
            'Content-Type: application/json'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $cabeceras);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $respuesta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            return json_decode($respuesta, true);
        }

        return false;
    }

    /**
     * Mapea método de pago a formato Wompi
     */
    private function mapearMetodoWompi($metodo) {
        $mapeo = [
            'tarjeta' => 'CARD',
            'nequi' => 'NEQUI',
            'daviplata' => 'DAVIPLATA',
            'pse' => 'PSE'
        ];

        return $mapeo[$metodo] ?? 'CARD';
    }

    /**
     * Valida datos de tarjeta
     */
    private function validarDatosTarjeta($datos) {
        $camposRequeridos = ['numero', 'titular', 'mes', 'año', 'cvv'];

        foreach ($camposRequeridos as $campo) {
            if (empty($datos[$campo])) {
                return false;
            }
        }

        // Validar número de tarjeta (algoritmo Luhn)
        if (!$this->validarNumeroTarjeta($datos['numero'])) {
            return false;
        }

        // Validar fecha de expiración
        if (!$this->validarFechaExpiracion($datos['mes'], $datos['año'])) {
            return false;
        }

        // Validar CVV
        if (!preg_match('/^\d{3,4}$/', $datos['cvv'])) {
            return false;
        }

        return true;
    }

    /**
     * Valida número de tarjeta con algoritmo Luhn
     */
    private function validarNumeroTarjeta($numero) {
        $numero = preg_replace('/\D/', '', $numero);

        if (strlen($numero) < 13 || strlen($numero) > 19) {
            return false;
        }

        $suma = 0;
        $doble = false;

        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $digito = intval($numero[$i]);

            if ($doble) {
                $digito *= 2;
                if ($digito > 9) {
                    $digito -= 9;
                }
            }

            $suma += $digito;
            $doble = !$doble;
        }

        return $suma % 10 === 0;
    }

    /**
     * Valida fecha de expiración de tarjeta
     */
    private function validarFechaExpiracion($mes, $año) {
        $mes = intval($mes);
        $año = intval($año);

        if ($mes < 1 || $mes > 12) {
            return false;
        }

        $añoActual = date('Y');
        $mesActual = date('m');

        if ($año < $añoActual || ($año == $añoActual && $mes < $mesActual)) {
            return false;
        }

        return true;
    }

    /**
     * Valida datos Nequi
     */
    private function validarDatosNequi($datos) {
        $celular = $datos['celular'] ?? '';

        if (empty($celular)) {
            return false;
        }

        // Validar formato de número celular colombiano
        if (!preg_match('/^3\d{9}$/', $celular)) {
            return false;
        }

        return true;
    }

    /**
     * Valida datos Daviplata
     */
    private function validarDatosDaviplata($datos) {
        $celular = $datos['celular'] ?? '';

        if (empty($celular)) {
            return false;
        }

        if (!preg_match('/^3\d{9}$/', $celular)) {
            return false;
        }

        return true;
    }

    /**
     * Valida datos PSE
     */
    private function validarDatosPSE($datos) {
        $camposRequeridos = ['banco', 'tipo_persona', 'tipo_cuenta', 'numero_documento'];

        foreach ($camposRequeridos as $campo) {
            if (empty($datos[$campo])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Registra pago en base de datos
     */
    private function registrarPago($datos, $resultado) {
        try {
            $sql = "INSERT INTO pagos (reserva_id, pasajero_id, conductor_id, monto,
                                       metodo_pago, estado, referencia_externa, id_transaccion,
                                       codigo_autorizacion, datos_respuesta,
                                       fecha_creacion, fecha_actualizacion)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

            $parametros = [
                $datos['reserva_id'],
                $datos['pasajero_id'],
                $datos['conductor_id'],
                $datos['monto'],
                $datos['metodo_pago'],
                $resultado['status'] === 'completed' ? 'completado' : 'pendiente',
                $resultado['transaction_id'] ?? null,
                $resultado['transaction_id'] ?? null,
                $resultado['authorization_code'] ?? null,
                json_encode($resultado)
            ];

            $this->bd->ejecutar($sql, $parametros);
            $pagoId = $this->bd->ultimoId();

            if ($pagoId && $resultado['status'] === 'completed') {
                // Crear comisión para el conductor
                $comision = new Comision();
                $comision->calcularYCrearComision($pagoId, $datos['conductor_id'], $datos['monto']);

                // Actualizar estado de la reserva
                $sql = "UPDATE reservas SET estado = 'pagada', fecha_pago = NOW() WHERE id = ?";
                $this->bd->ejecutar($sql, [$datos['reserva_id']]);

                // Crear alertas
                $sistemaAlertas = new SistemaAlertas();
                $sistemaAlertas->alertaPagoRecibido($pagoId);
            }

            return $pagoId;

        } catch (Exception $e) {
            registrarLog("Error registrando pago: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Notifica al conductor para confirmación de pago en efectivo
     */
    private function notificarConductorConfirmacion($datos) {
        try {
            $sistemaAlertas = new SistemaAlertas();

            $sistemaAlertas->crearAlerta([
                'usuario_id' => $datos['conductor_id'],
                'tipo' => 'pago_efectivo_pendiente',
                'titulo' => 'Pago en Efectivo Pendiente',
                'mensaje' => "Un pasajero ha registrado un pago en efectivo de {$this->formatearPrecio($datos['monto'])}. Por favor confirma cuando lo hayas recibido.",
                'categoria' => 'pagos',
                'prioridad' => 'alta',
                'datos_adicionales' => [
                    'reserva_id' => $datos['reserva_id'],
                    'monto' => $datos['monto'],
                    'pasajero_id' => $datos['pasajero_id']
                ]
            ]);

        } catch (Exception $e) {
            registrarLog("Error notificando conductor: " . $e->getMessage(), 'error');
        }
    }

    private function formatearPrecio($precio) {
        return '$' . number_format($precio, 0, ',', '.');
    }

    // Métodos placeholder para otras pasarelas
    private function procesarConEpayco($pasarela, $metodo, $datos) {
        // Implementación similar a Wompi pero para ePayco
        return [
            'success' => false,
            'error' => 'Pasarela ePayco en desarrollo',
            'code' => 'EPAYCO_IN_DEVELOPMENT'
        ];
    }

    private function procesarConPlaceToPay($pasarela, $metodo, $datos) {
        // Implementación similar a Wompi pero para PlaceToPay
        return [
            'success' => false,
            'error' => 'Pasarela PlaceToPay en desarrollo',
            'code' => 'PLACETOPAY_IN_DEVELOPMENT'
        ];
    }
}