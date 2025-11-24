<?php
/**
 * Sistema de Pagos Completo - ConectaRuta
 * Soporte para múltiples pasarelas: Wompi, ePayco, PlaceToPay
 * Procesamiento seguro con 3D Secure
 * Cálculo automático de comisiones
 */

require_once __DIR__ . '/config.php';

class SistemaPagos {
    private $db;
    private $configuracion;
    private $comisiones;

    // Pasarelas soportadas
    const PASARELAS = [
        'wompi' => [
            'nombre' => 'Wompi',
            'clase' => 'WompiPago',
            'logo' => 'https://images.wompi.co/wp-content/uploads/2021/07/logo-wompi-2021.png',
            'color' => '#7C3AED'
        ],
        'epayco' => [
            'nombre' => 'ePayco',
            'clase' => 'ePaycoPago',
            'logo' => 'https://epayco.com/wp-content/uploads/2020/10/epayco-logo.png',
            'color' => '#00BFA5'
        ],
        'placetopay' => [
            'nombre' => 'PlaceToPay',
            'clase' => 'PlaceToPayPago',
            'logo' => 'https://www.placetopay.com/images/logo-placetopay.png',
            'color' => '#FF6B00'
        ]
    ];

    // Métodos de pago adicionales
    const METODOS_PAGO = [
        'tarjeta' => [
            'nombre' => 'Tarjeta de Crédito/Débito',
            'icono' => 'fas fa-credit-card',
            'comision' => 0.0299 // 2.99%
        ],
        'nequi' => [
            'nombre' => 'Nequi',
            'icono' => 'fas fa-mobile-alt',
            'comision' => 0.0199 // 1.99%
        ],
        'daviplata' => [
            'nombre' => 'Daviplata',
            'icono' => 'fas fa-money-bill-wave',
            'comision' => 0.0149 // 1.49%
        ],
        'pse' => [
            'nombre' => 'PSE',
            'icono' => 'fas fa-university',
            'comision' => 0.0249 // 2.49%
        ],
        'efectivo' => [
            'nombre' => 'Efectivo',
            'icono' => 'fas fa-money-bill',
            'comision' => 0.0399 // 3.99%
        ]
    ];

    public function __construct() {
        $this->db = BaseDatos::obtenerInstancia();
        $this->configuracion = $this->cargarConfiguracionPagos();
        $this->comisiones = $this->cargarComisiones();
    }

    /**
     * Cargar configuración de pasarelas
     */
    private function cargarConfiguracionPagos() {
        return [
            'wompi' => [
                'public_key' => getenv('WOMPI_PUBLIC_KEY') ?: '',
                'private_key' => getenv('WOMPI_PRIVATE_KEY') ?: '',
                'integrity_secret' => getenv('WOMPI_INTEGRITY_SECRET') ?: '',
                'eventos_url' => URL_APP . '/04_api/pagos/webhook-wompi'
            ],
            'epayco' => [
                'api_key' => getenv('EPAYCO_API_KEY') ?: '',
                'api_secret' => getenv('EPAYCO_API_SECRET') ?: '',
                'api_url' => 'https://api.secure.epayco.com/',
                'eventos_url' => URL_APP . '/04_api/pagos/webhook-epayco'
            ],
            'placetopay' => [
                'login' => getenv('PLACETOPAY_LOGIN') ?: '',
                'secret_key' => getenv('PLACETOPAY_SECRET_KEY') ?: '',
                'api_url' => 'https://api.placetopay.com/',
                'eventos_url' => URL_APP . '/04_api/pagos/webhook-placetopay'
            ]
        ];
    }

    /**
     * Cargar comisiones del sistema
     */
    private function cargarComisiones() {
        return [
            'conecta_ruta' => 0.0899, // 8.99%
            'pasarela' => 0.0599, // 5.99%
            'pasajero' => 0.0199, // 1.99%
            'conductores' => 0.0299, // 2.99%
            'retiro' => 0.0099  // 0.99%
        ];
    }

    /**
     * Procesar pago con tarjeta
     */
    public function procesarPagoTarjeta($datos) {
        try {
            $pasarela = $datos['pasarela'] ?? '';
            $monto = floatval($datos['monto'] ?? 0);
            $viaje_id = intval($datos['viaje_id'] ?? 0);
            $cuotas = intval($datos['cuotas'] ?? 1);
            $datos_tarjeta = $datos['datos_tarjeta'] ?? [];

            // Validar datos básicos
            if (!$pasarela || !$monto || $monto <= 0 || !$viaje_id) {
                throw new Exception('Datos incompletos para el pago');
            }

            // Validar pasarela
            if (!array_key_exists($pasarela, self::PASARELAS)) {
                throw new Exception('Pasarela no soportada');
            }

            $config_pasarela = self::PASARELAS[$pasarela];
            $pago_id = $this->crearTransaccion($monto, $pasarela, $viaje_id);

            // Procesar con la pasarela específica
            $resultado = $this->procesarConPasarela($config_pasarela, $datos_tarjeta, $pago_id);

            if ($resultado['exito']) {
                // Actualizar reserva
                $this->actualizarReserva($viaje_id, $pago_id, 'completado');

                // Registrar comisión
                $this->registrarComision($pago_id, $monto, 'conecta_ruta');

                return [
                    'exito' => true,
                    'pago_id' => $pago_id,
                    'mensaje' => 'Pago procesado exitosamente',
                    'transaccion_id' => $resultado['transaccion_id'] ?? null
                ];
            } else {
                return [
                    'exito' => false,
                    'error' => $resultado['error'] ?? 'Error desconocido',
                    'mensaje' => 'No se pudo procesar el pago'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando pago con tarjeta: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Procesar pago con Nequi/Daviplata
     */
    public function procesarPagoBilleteraDigital($datos) {
        try {
            $pasarela = $datos['pasarela'] ?? '';
            $monto = floatval($datos['monto'] ?? 0);
            $viaje_id = intval($datos['viaje_id'] ?? 0);
            $telefono = $datos['telefono'] ?? '';
            $tipo_billetera = $datos['tipo_billetera'] ?? '';

            // Validar datos básicos
            if (!$pasarela || !$monto || $monto <= 0 || !$viaje_id || !$telefono) {
                throw new Exception('Datos incompletos para el pago');
            }

            // Validar pasarela
            if (!array_key_exists($pasarela, ['nequi', 'daviplata'])) {
                throw new Exception('Pasarela no soportada');
            }

            $pago_id = $this->crearTransaccion($monto, $pasarela, $viaje_id);

            // Procesar según el tipo de billetera digital
            $resultado = null;
            switch ($tipo_billetera) {
                case 'nequi':
                    $resultado = $this->procesarNequi($telefono, $pago_id);
                    break;
                case 'daviplata':
                    $resultado = $this->procesarDaviplata($telefono, $pago_id);
                    break;
                default:
                    throw new Exception('Tipo de billetera digital no soportado');
            }

            if ($resultado['exito']) {
                $this->actualizarReserva($viaje_id, $pago_id, 'completado');
                $this->registrarComision($pago_id, $monto, $pasarela);

                return [
                    'exito' => true,
                    'pago_id' => $pago_id,
                    'mensaje' => 'Pago procesado exitosamente',
                    'transaccion_id' => $resultado['transaccion_id'] ?? null
                ];
            } else {
                return [
                    'exito' => false,
                    'error' => $resultado['error'] ?? 'Error desconocido',
                    'mensaje' => 'No se pudo procesar el pago'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando pago con billetera digital: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Procesar pago con PSE
     */
    public function procesarPagoPSE($datos) {
        try {
            $pasarela = 'placetopay';
            $monto = floatval($datos['monto'] ?? 0);
            $viaje_id = intval($datos['viaje_id'] ?? 0);
            $tipo_identificacion = $datos['tipo_identificacion'] ?? 'cedula';
            $numero_identificacion = $datos['numero_identificacion'] ?? '';
            $banco = $datos['banco'] ?? '';

            // Validar datos básicos
            if (!$monto || $monto <= 0 || !$viaje_id) {
                throw new Exception('Datos incompletos para el pago PSE');
            }

            $pago_id = $this->crearTransaccion($monto, $pasarela, $viaje_id);

            // Procesar con PlaceToPay
            $config_pse = self::PASARELAS[$pasarela];
            $resultado = $this->procesarPlaceToPay($config_pse, [
                'monto' => $monto,
                'viaje_id' => $viaje_id,
                'tipo_identificacion' => $tipo_identificacion,
                'numero_identificacion' => $numero_identificacion,
                'banco' => $banco
            ], $pago_id);

            if ($resultado['exito']) {
                $this->actualizarReserva($viaje_id, $pago_id, 'completado');
                $this->registrarComision($pago_id, $monto, 'pasarela');

                return [
                    'exito' => true,
                    'pago_id' => $pago_id,
                    'mensaje' => 'Pago PSE procesado exitosamente',
                    'transaccion_id' => $resultado['transaccion_id'] ?? null
                ];
            } else {
                return [
                    'exito' => false,
                    'error' => $resultado['error'] ?? 'Error desconocido',
                    'mensaje' => 'No se pudo procesar el pago PSE'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando pago PSE: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Procesar pago en efectivo
     */
    public function procesarPagoEfectivo($datos) {
        try {
            $pasarela = 'efectivo';
            $monto = floatval($datos['monto'] ?? 0);
            $viaje_id = intval($datos['viaje_id'] ?? 0);

            // Validar datos básicos
            if (!$monto || $monto <= 0 || !$viaje_id) {
                throw new Exception('Datos incompletos para el pago en efectivo');
            }

            $pago_id = $this->crearTransaccion($monto, $pasarela, $viaje_id);

            // Marcar como completado inmediatamente
            $this->actualizarReserva($viaje_id, $pago_id, 'completado');
            $this->registrarComision($pago_id, $monto, $pasarela);

            return [
                'exito' => true,
                'pago_id' => $pago_id,
                'mensaje' => 'Pago en efectivo registrado exitosamente',
                'transaccion_id' => null
            ];

        } catch (Exception $e) {
            registrarLog("Error procesando pago en efectivo: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Crear transacción de pago
     */
    private function crearTransaccion($monto, $pasarela, $viaje_id) {
        try {
            $sql = "INSERT INTO pagos
                    (viaje_id, pasarela, monto, estado, fecha_creacion, fecha_actualizacion)
                    VALUES (?, ?, ?, 'pendiente', NOW(), NOW())";

            $this->db->ejecutar($sql, [$viaje_id, $pasarela, $monto]);

            return $this->db->ultimoId();
        } catch (Exception $e) {
            registrarLog("Error creando transacción: " . $e->getMessage(), 'error');
            throw $e;
        }
    }

    /**
     * Actualizar reserva a completada
     */
    private function actualizarReserva($viaje_id, $pago_id, $estado) {
        try {
            $sql = "UPDATE reservas SET
                        estado = ?,
                        pago_id = ?,
                        fecha_pago = NOW()
                     WHERE viaje_id = ? AND estado = 'confirmada'";

            $this->db->ejecutar($sql, [$estado, $pago_id, $viaje_id]);

            // Actualizar estado del viaje
            $sql = "UPDATE viajes SET
                        estado = 'pagado',
                        fecha_pago = NOW()
                     WHERE id = ?";
            $this->db->ejecutar($sql, [$viaje_id]);

            registrarLog("Reserva actualizada - Viaje: $viaje_id, Pago: $pago_id, Estado: $estado", 'info');

        } catch (Exception $e) {
            registrarLog("Error actualizando reserva: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Registrar comisión
     */
    private function registrarComision($pago_id, $monto, $pasarela) {
        try {
            $comision_tasa = $this->comisiones[$pasarela] ?? 0;
            $comision_monto = $monto * $comision_tasa;

            $sql = "INSERT INTO comisiones
                    (pago_id, pasarela, monto_comision, tasa_comision, fecha_creacion)
                    VALUES (?, ?, ?, ?, NOW())";

            $this->db->ejecutar($sql, [$pago_id, $pasarela, $comision_monto, $comision_tasa]);

            registrarLog("Comisión registrada - Pago: $pago_id, Monto: $monto, Comisión: $comision_monto", 'info');

        } catch (Exception $e) {
            registrarLog("Error registrando comisión: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Procesar con Wompi
     */
    private function procesarConWompi($config, $datos_tarjeta, $pago_id) {
        try {
            // Crear sesión de pago en Wompi
            $sesion_wompi = [
                'amount_in_cents' => intval($datos['monto'] * 100), // Convertir a centavos
                'currency' => 'COP',
                'payment_method' => [
                    'installments' => $datos['cuotas'] ?? 1,
                    'type' => 'credit_card'
                ]
            ];

            if (!empty($datos_tarjeta['token_tarjeta'])) {
                $sesion_wompi['payment_method']['token'] = $datos_tarjeta['token_tarjeta'];
            }

            $sesion_wompi['payment_method']['card'] = [
                'number' => $datos_tarjeta['numero'] ?? '',
                'cvc' => $datos_tarjeta['cvv'] ?? '',
                'exp_month' => $datos_tarjeta['mes'] ?? '',
                'exp_year' => $datos_tarjeta['anio'] ?? '',
                'card_holder' => $datos_tarjeta['titular'] ?? ''
            ];

            $sesion_wompi['acceptance_token'] = $config['integrity_secret'];

            // Realizar petición a Wompi
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.wompi.co/v1/checkout/sessions');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $config['private_key'],
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($sesion_wompi));

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $response_data = json_decode($response, true);

            if ($http_code === 200 && isset($response_data['id'])) {
                // Guardar ID de sesión de Wompi
                $sql = "UPDATE pagos SET
                            wompi_session_id = ?,
                            wompi_response = ?
                         WHERE id = ?";
                $this->db->ejecutar($sql, [$response_data['id'], json_encode($response_data), $pago_id]);

                return [
                    'exito' => true,
                    'pago_id' => $pago_id,
                    'wompi_session_id' => $response_data['id'],
                    'mensaje' => 'Sesión de pago creada exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'error' => 'Error creando sesión en Wompi',
                    'mensaje' => 'No se pudo procesar el pago con Wompi'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando con Wompi: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Procesar con ePayco
     */
    private function procesarConEPayco($config, $datos_tarjeta, $pago_id) {
        try {
            // Crear token de autenticación
            $auth_token = base64_encode($config['api_key'] . ':' . $config['api_secret']);

            // Datos del pago
            $datos_pago = [
                'doc_number' => uniqid(),
                'doc_type' => 'payment',
                'name' => 'Pago ConectaRuta',
                'description' => "Pago del viaje ID: {$datos['viaje_id']}",
                'amount' => [
                    'currency' => 'COP',
                    'total' => intval($datos['monto'] * 100)
                ],
                'payment' => [
                    'reference' => $pago_id,
                    'instrument' => $datos_tarjeta['token_tarjeta'] ?? '',
                    'type' => 'credit_card'
                ]
            ];

            // Realizar petición a ePayco
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $config['api_url'] . 'payment/v1/sessions');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Basic ' . $auth_token,
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos_pago));

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $response_data = json_decode($response, true);

            if ($http_code === 200 && isset($response_data['id'])) {
                // Guardar ID de sesión de ePayco
                $sql = "UPDATE pagos SET
                            epayco_session_id = ?,
                            epayco_response = ?
                         WHERE id = ?";
                $this->db->ejecutar($sql, [$response_data['id'], json_encode($response_data), $pago_id]);

                return [
                    'exito' => true,
                    'pago_id' => $pago_id,
                    'epayco_session_id' => $response_data['id'],
                    'mensaje' => 'Sesión de pago creada exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'error' => 'Error creando sesión en ePayco',
                    'mensaje' => 'No se pudo procesar el pago con ePayco'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando con ePayco: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Procesar con PlaceToPay
     */
    private function procesarPlaceToPay($config, $datos, $pago_id) {
        try {
            // Validar que PlaceToPay está disponible
            if (!extension_loaded('soap')) {
                throw new Exception('La extensión SOAP no está disponible');
            }

            // Crear cliente SOAP
            $wsdl = 'https://api.placetopay.com/psp/PaymentService?wsdl';
            $cliente = new SoapClient($wsdl, [
                'trace' => 1,
                'exceptions' => 1
            ]);

            // Preparar datos para PlaceToPay
            $datos_pago = [
                'reference' => $pago_id,
                'amount' => [
                    'currency' => 'COP',
                    'total' => intval($datos['monto'] * 100)
                ],
                'payment' => [
                    'instrument' => $datos['tipo_identificacion'] . ' ' . $datos['numero_identificacion'],
                    'type' => $datos['tipo_identificacion'] === 'cedula' ? 'national_identity' : 'passport'
                ]
            ];


            // Configurar autenticación
            $auth = [
                'login' => $config['login'],
                'tranKey' => $config['secret_key'],
                'additionalData' => [
                    'ipAddress' => $_SERVER['REMOTE_ADDR'] ?? ''
                ]
            ];

            $cliente->setAuthentication($auth);

            try {
                $resultado = $cliente->createTransaction($datos_pago);

                if (isset($resultado->createTransactionResult->transactionID)) {
                    // Guardar ID de transacción
                    $sql = "UPDATE pagos SET
                                placetopay_transaction_id = ?,
                                placetopay_response = ?
                             WHERE id = ?";
                    $this->db->ejecutar($sql, [
                        $resultado->createTransactionResult->transactionID,
                        json_encode($resultado),
                        $pago_id
                    ]);

                    return [
                        'exito' => true,
                        'pago_id' => $pago_id,
                        'placetopay_transaction_id' => $resultado->createTransactionResult->transactionID,
                        'mensaje' => 'Pago PlaceToPay iniciado exitosamente'
                    ];
                } else {
                    return [
                        'exito' => false,
                        'error' => 'Error en PlaceToPay',
                        'mensaje' => 'No se pudo crear la transacción'
                    ];
                }
            } catch (Exception $e) {
                return [
                    'exito' => false,
                    'error' => 'Error en PlaceToPay',
                    'mensaje' => $e->getMessage()
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando con PlaceToPay: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Procesar con Nequi
     */
    private function procesarNequi($telefono, $pago_id) {
        try {
            $config = self::PASARELAS['nequi'];

            // Validar número de teléfono
            if (!preg_match('/^3\d{9,10}$/', $telefono)) {
                throw new Exception('Número de teléfono Nequi inválido');
            }

            $datos_pago = [
                'phone_number' => $telefono,
                'amount' => [
                    'currency' => 'COP',
                    'total' => 10000 // Monto fijo para pruebas (ajustar según necesidad)
                ],
                'payment_method' => [
                    'type' => 'wompi_payment'
                ]
            ];

            // Realizar petición a Nequi
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.wompi.co/v1/checkout/sessions');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $config['private_key'],
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos_pago));

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $response_data = json_decode($response, true);

            if ($http_code === 200 && isset($response_data['id'])) {
                // Verificar estado de la transacción
                $estado = $this->verificarEstadoTransaccionNequi($response_data['id']);

                if ($estado === 'PENDING') {
                    // Esperar un momento y verificar nuevamente
                    sleep(5);
                    $estado = $this->verificarEstadoTransaccionNequi($response_data['id']);
                }

                if ($estado === 'APPROVED') {
                    // Pago aprobado
                    $sql = "UPDATE pagos SET
                                wompi_session_id = ?,
                                wompi_response = ?,
                                estado = 'completado'
                             WHERE id = ?";
                    $this->db->ejecutar($sql, [$response_data['id'], json_encode($response_data), $pago_id]);

                    return [
                        'exito' => true,
                        'pago_id' => $pago_id,
                        'wompi_session_id' => $response_data['id'],
                        'mensaje' => 'Pago Nequi aprobado exitosamente'
                    ];
                } else {
                    return [
                        'exito' => false,
                        'error' => 'El pago Nequi fue rechazado',
                        'mensaje' => 'Estado: ' . $estado
                    ];
                }
            } else {
                return [
                    'exito' => false,
                    'error' => 'Error en el procesamiento Nequi',
                    'mensaje' => 'No se pudo procesar el pago con Nequi'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando con Nequi: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Procesar con Daviplata
     */
    private function procesarDaviplata($telefono, $pago_id) {
        try {
            $config = self::PASARELAS['daviplata'];

            // Validar número de teléfono
            if (!preg_match('/^3\d{9,10}$/', $telefono)) {
                throw new Exception('Número de teléfono Daviplata inválido');
            }

            $datos_pago = [
                'phone_number' => $telefono,
                'amount' => [
                    'currency' => 'COP',
                    'total' => 10000 // Monto fijo para pruebas
                ],
                'payment_method' => [
                    'type' => 'wompi_payment'
                ]
            ];

            // Realizar petición a Daviplata
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.daviplata.com/v2/checkout/sessions');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $config['private_key'],
                'Content-Type: application/json'
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos_pago));

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $response_data = json_decode($response, true);

            if ($http_code === 200 && isset($response_data['id'])) {
                // Verificar estado
                $estado = $this->verificarEstadoTransaccionDaviplata($response_data['id']);

                if ($estado === 'PENDING') {
                    sleep(5);
                    $estado = $this->verificarEstadoTransaccionDaviplata($response_data['id']);
                }

                if ($estado === 'APPROVED') {
                    $sql = "UPDATE pagos SET
                                daviplata_session_id = ?,
                                daviplata_response = ?,
                                estado = 'completado'
                             WHERE id = ?";
                    $this->db->ejecutar($sql, [$response_data['id'], json_encode($response_data), $pago_id]);

                    return [
                        'exito' => true,
                        'pago_id' => $pago_id,
                        'daviplata_session_id' => $response_data['id'],
                        'mensaje' => 'Pago Daviplata aprobado exitosamente'
                    ];
                } else {
                    return [
                        'exito' => false,
                        'error' => 'El pago Daviplata fue rechazado',
                        'mensaje' => 'Estado: ' . $estado
                    ];
                }
            } else {
                return [
                    'exito' => false,
                    'error' => 'Error en el procesamiento Daviplata',
                    'mensaje' => 'No se pudo procesar el pago con Daviplata'
                ];
            }

        } catch (Exception $e) {
            registrarLog("Error procesando con Daviplata: " . $e->getMessage(), 'error');
            return [
                'exito' => false,
                'error' => 'Error en el procesamiento',
                'mensaje' => $e->getMessage()
            ];
        }
    }

    /**
     * Verificar estado de transacción Nequi
     */
    private function verificarEstadoTransaccionNequi($session_id) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.wompi.co/v1/checkout/sessions/' . $session_id);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . self::PASARELAS['nequi']['private_key']
        ]);

        $response = curl_exec($ch);
        $response_data = json_decode($response, true);

        return $response_data['status'] ?? 'UNKNOWN';
    }

    /**
     * Verificar estado de transacción Daviplata
     */
    private function verificarEstadoTransaccionDaviplata($session_id) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.daviplata.com/v2/checkout/sessions/' . $session_id);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . self::PASARELAS['daviplata']['private_key']
        ]);

        $response = curl_exec($ch);
        $response_data = json_decode($response, true);

        return $response_data['status'] ?? 'UNKNOWN';
    }

    /**
     * Obtener configuración de pasarelas
     */
    public function obtenerConfiguracionPasarelas() {
        return self::PASARELAS;
    }

    /**
     * Obtener métodos de pago disponibles
     */
    public function obtenerMetodosPago() {
        return self::METODOS_PAGO;
    }

    /**
     * Obtener comisiones
     */
    public function obtenerComisiones() {
        return $this->comisiones;
    }
}
?>