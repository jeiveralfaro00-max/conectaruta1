<?php
/**
 * Modelo de Comisiones - ConectaRuta
 *
 * Gestiona el sistema de comisiones, retiro de ganancias
 * y procesamiento financiero para conductores
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */

class Comision {

    /**
     * @var int ID único de la comisión
     */
    private $id;

    /**
     * @var int ID del pago asociado
     */
    private $pagoId;

    /**
     * @var int ID del conductor
     */
    private $conductorId;

    /**
     * @var float Monto total del pago
     */
    private $montoTotal;

    /**
     * @var float Porcentaje de comisión
     */
    private $porcentajeComision;

    /**
     * @var float Monto de la comisión
     */
    private $montoComision;

    /**
     * @var float Monto neto para el conductor
     */
    private $montoNeto;

    /**
     * @var string Tipo de comisión
     */
    private $tipoComision;

    /**
     * @var string Estado de la comisión
     */
    private $estado;

    /**
     * @var int ID del retiro asociado (si aplica)
     */
    private $retiroId;

    /**
     * @var datetime Fecha de creación
     */
    private $fechaCreacion;

    /**
     * @var datetime Fecha de liquidación
     */
    private $fechaLiquidacion;

    /**
     * @var BaseDatos Instancia de base de datos
     */
    private $bd;

    /**
     * Configuración de comisiones
     */
    private $configuracion;

    /**
     * Constructor
     */
    public function __construct() {
        $this->bd = BaseDatos::obtenerInstancia();
        $this->configuracion = $this->cargarConfiguracion();
        $this->fechaCreacion = date('Y-m-d H:i:s');
        $this->estado = 'pendiente';
    }

    /**
     * Carga configuración del sistema
     */
    private function cargarConfiguracion() {
        return [
            'comision_base' => EnvLoader::obtener('COMISION_BASE', 15), // 15%
            'comision_premium' => EnvLoader::obtener('COMISION_PREMIUM', 10), // 10%
            'umbral_retiro' => EnvLoader::obtener('UMBRAL_RETIRO', 50000), // $50.000
            'tiempo_retiro' => EnvLoader::obtener('TIEMPO_RETIRO', 48), // 48 horas
            'metodos_retiro' => ['banco', 'nequi', 'daviplata'],
            'comision_retiro' => EnvLoader::obtener('COMISION_RETIRO', 0.5) // 0.5%
        ];
    }

    /**
     * Calcula y crea comisión para un pago
     *
     * @param int $pagoId ID del pago
     * @param int $conductorId ID del conductor
     * @param float $montoTotal Monto total del pago
     * @return int|false ID de comisión creada o false
     */
    public function calcularYCrearComision($pagoId, $conductorId, $montoTotal) {
        try {
            // Obtener datos del conductor para determinar tipo de comisión
            $sql = "SELECT tipo_plan, fecha_registro FROM usuarios WHERE id = ?";
            $conductor = $this->bd->obtenerUno($sql, [$conductorId]);

            if (!$conductor) {
                return false;
            }

            // Determinar porcentaje de comisión
            $porcentajeComision = $this->determinarPorcentajeComision($conductor);
            $montoComision = $montoTotal * ($porcentajeComision / 100);
            $montoNeto = $montoTotal - $montoComision;

            // Determinar tipo de comisión
            $tipoComision = $this->determinarTipoComision($conductor);

            // Crear registro de comisión
            $sql = "INSERT INTO comisiones (pago_id, conductor_id, monto_total, porcentaje_comision,
                                          monto_comision, monto_neto, tipo_comision, estado,
                                          fecha_creacion)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $parametros = [
                $pagoId,
                $conductorId,
                $montoTotal,
                $porcentajeComision,
                $montoComision,
                $montoNeto,
                $tipoComision,
                'pendiente',
                $this->fechaCreacion
            ];

            $this->bd->ejecutar($sql, $parametros);
            $comisionId = $this->bd->ultimoId();

            if ($comisionId) {
                // Actualizar saldo del conductor
                $this->actualizarSaldoConductor($conductorId, $montoNeto);

                // Crear alerta para el conductor
                $this->crearAlertaComision($conductorId, $comisionId, $montoNeto);

                registrarLog("Comisión creada: ID $comisionId, Conductor: $conductorId, Monto: $montoNeto", 'info');
            }

            return $comisionId;

        } catch (Exception $e) {
            registrarLog("Error creando comisión: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Determina porcentaje de comisión según tipo de conductor
     */
    private function determinarPorcentajeComision($conductor) {
        // Conductores premium tienen comisión reducida
        if ($conductor['tipo_plan'] === 'premium') {
            return $this->configuracion['comision_premium'];
        }

        // Conductores con más de 6 meses tienen descuento
        $mesesAntiguedad = $this->calcularMesesAntiguedad($conductor['fecha_registro']);
        if ($mesesAntiguedad >= 6) {
            return $this->configuracion['comision_base'] - 2; // 2% de descuento
        }

        return $this->configuracion['comision_base'];
    }

    /**
     * Determina tipo de comisión
     */
    private function determinarTipoComision($conductor) {
        if ($conductor['tipo_plan'] === 'premium') {
            return 'premium';
        }

        $mesesAntiguedad = $this->calcularMesesAntiguedad($conductor['fecha_registro']);
        if ($mesesAntiguedad >= 6) {
            return 'antiguedad';
        }

        return 'base';
    }

    /**
     * Calcula meses de antigüedad
     */
    private function calcularMesesAntiguedad($fechaRegistro) {
        $fecha1 = new DateTime($fechaRegistro);
        $fecha2 = new DateTime();
        $intervalo = $fecha1->diff($fecha2);
        return $intervalo->m + ($intervalo->y * 12);
    }

    /**
     * Actualiza saldo del conductor
     */
    private function actualizarSaldoConductor($conductorId, $monto) {
        try {
            $sql = "INSERT INTO saldos_conductores (conductor_id, saldo_disponible, saldo_retenido,
                                                  ultima_actualizacion)
                    VALUES (?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE
                    saldo_disponible = saldo_disponible + ?,
                    ultima_actualizacion = NOW()";

            $this->bd->ejecutar($sql, [$conductorId, $monto, 0, $monto]);

        } catch (Exception $e) {
            registrarLog("Error actualizando saldo conductor: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Solicita retiro de ganancias
     *
     * @param array $datos Datos del retiro
     * @return int|false ID del retiro o false
     */
    public function solicitarRetiro($datos) {
        try {
            $camposRequeridos = ['conductor_id', 'monto', 'metodo_retiro', 'datos_cuenta'];
            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    return false;
                }
            }

            // Verificar saldo disponible
            $saldo = $this->obtenerSaldoDisponible($datos['conductor_id']);
            if ($saldo < $datos['monto']) {
                registrarLog("Saldo insuficiente para retiro: Conductor {$datos['conductor_id']}, Saldo: $saldo, Monto: {$datos['monto']}", 'warning');
                return false;
            }

            // Verificar umbral mínimo
            if ($datos['monto'] < $this->configuracion['umbral_retiro']) {
                registrarLog("Monto por debajo del umbral: Conductor {$datos['conductor_id']}, Monto: {$datos['monto']}, Umbral: {$this->configuracion['umbral_retiro']}", 'warning');
                return false;
            }

            // Calcular comisión de retiro
            $comisionRetiro = $datos['monto'] * ($this->configuracion['comision_retiro'] / 100);
            $montoNeto = $datos['monto'] - $comisionRetiro;

            // Crear solicitud de retiro
            $sql = "INSERT INTO retiros (conductor_id, monto_solicitado, comision_retiro, monto_neto,
                                        metodo_retiro, datos_cuenta, estado, fecha_solicitud)
                    VALUES (?, ?, ?, ?, ?, ?, 'pendiente', NOW())";

            $parametros = [
                $datos['conductor_id'],
                $datos['monto'],
                $comisionRetiro,
                $montoNeto,
                $datos['metodo_retiro'],
                json_encode($datos['datos_cuenta'])
            ];

            $this->bd->ejecutar($sql, $parametros);
            $retiroId = $this->bd->ultimoId();

            if ($retiroId) {
                // Retener monto del saldo disponible
                $this->retenerSaldo($datos['conductor_id'], $datos['monto']);

                // Crear alerta para el conductor
                $this->crearAlertaRetiro($datos['conductor_id'], $retiroId, $montoNeto);

                registrarLog("Retiro solicitado: ID $retiroId, Conductor: {$datos['conductor_id']}, Monto: {$datos['monto']}", 'info');
            }

            return $retiroId;

        } catch (Exception $e) {
            registrarLog("Error solicitando retiro: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Obtiene saldo disponible del conductor
     */
    public function obtenerSaldoDisponible($conductorId) {
        try {
            $sql = "SELECT saldo_disponible FROM saldos_conductores WHERE conductor_id = ?";
            $resultado = $this->bd->obtenerUno($sql, [$conductorId]);
            return $resultado ? $resultado['saldo_disponible'] : 0;

        } catch (Exception $e) {
            registrarLog("Error obteniendo saldo disponible: " . $e->getMessage(), 'error');
            return 0;
        }
    }

    /**
     * Obtiene saldo retenido del conductor
     */
    public function obtenerSaldoRetenido($conductorId) {
        try {
            $sql = "SELECT saldo_retenido FROM saldos_conductores WHERE conductor_id = ?";
            $resultado = $this->bd->obtenerUno($sql, [$conductorId]);
            return $resultado ? $resultado['saldo_retenido'] : 0;

        } catch (Exception $e) {
            registrarLog("Error obteniendo saldo retenido: " . $e->getMessage(), 'error');
            return 0;
        }
    }

    /**
     * Retiene monto del saldo disponible
     */
    private function retenerSaldo($conductorId, $monto) {
        try {
            $sql = "UPDATE saldos_conductores
                    SET saldo_disponible = saldo_disponible - ?,
                        saldo_retenido = saldo_retenido + ?,
                        ultima_actualizacion = NOW()
                    WHERE conductor_id = ?";

            $this->bd->ejecutar($sql, [$monto, $monto, $conductorId]);

        } catch (Exception $e) {
            registrarLog("Error reteniendo saldo: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Procesa retiro (aprobado/rechazado)
     */
    public function procesarRetiro($retiroId, $estado, $observaciones = '') {
        try {
            $estadosPermitidos = ['aprobado', 'rechazado'];
            if (!in_array($estado, $estadosPermitidos)) {
                return false;
            }

            // Obtener datos del retiro
            $sql = "SELECT * FROM retiros WHERE id = ? AND estado = 'pendiente'";
            $retiro = $this->bd->obtenerUno($sql, [$retiroId]);

            if (!$retiro) {
                return false;
            }

            // Actualizar estado del retiro
            $sql = "UPDATE retiros
                    SET estado = ?, observaciones = ?, fecha_procesamiento = NOW(),
                        procesado_por = ?
                    WHERE id = ?";

            $usuarioProcesamiento = $_SESSION['id_usuario'] ?? null;
            $this->bd->ejecutar($sql, [$estado, $observaciones, $usuarioProcesamiento, $retiroId]);

            if ($estado === 'aprobado') {
                // Liberar saldo retenido
                $this->liberarSaldoRetenido($retiro['conductor_id'], $retiro['monto_solicitado']);

                // Actualizar comisiones asociadas
                $this->actualizarComisionesRetiro($retiroId, $retiro['conductor_id']);

                // Crear alerta de aprobación
                $this->crearAlertaRetiroProcesado($retiro['conductor_id'], $retiroId, 'aprobado');

            } else {
                // Rechazado: devolver monto al saldo disponible
                $this->devolverSaldoRetenido($retiro['conductor_id'], $retiro['monto_solicitado']);

                // Crear alerta de rechazo
                $this->crearAlertaRetiroProcesado($retiro['conductor_id'], $retiroId, 'rechazado', $observaciones);
            }

            registrarLog("Retiro procesado: ID $retiroId, Estado: $estado", 'info');
            return true;

        } catch (Exception $e) {
            registrarLog("Error procesando retiro: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Libera saldo retenido
     */
    private function liberarSaldoRetenido($conductorId, $monto) {
        try {
            $sql = "UPDATE saldos_conductores
                    SET saldo_retenido = saldo_retenido - ?,
                        ultima_actualizacion = NOW()
                    WHERE conductor_id = ?";

            $this->bd->ejecutar($sql, [$monto, $conductorId]);

        } catch (Exception $e) {
            registrarLog("Error liberando saldo retenido: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Devuelve saldo retenido a disponible
     */
    private function devolverSaldoRetenido($conductorId, $monto) {
        try {
            $sql = "UPDATE saldos_conductores
                    SET saldo_retenido = saldo_retenido - ?,
                        saldo_disponible = saldo_disponible + ?,
                        ultima_actualizacion = NOW()
                    WHERE conductor_id = ?";

            $this->bd->ejecutar($sql, [$monto, $monto, $conductorId]);

        } catch (Exception $e) {
            registrarLog("Error devolviendo saldo retenido: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Actualiza comisiones asociadas a un retiro
     */
    private function actualizarComisionesRetiro($retiroId, $conductorId) {
        try {
            $sql = "UPDATE comisiones
                    SET retiro_id = ?, estado = 'liquidada', fecha_liquidacion = NOW()
                    WHERE conductor_id = ? AND estado = 'pendiente'
                    ORDER BY fecha_creacion ASC
                    LIMIT 10"; // Limitar a 10 comisiones por retiro

            $this->bd->ejecutar($sql, [$retiroId, $conductorId]);

        } catch (Exception $e) {
            registrarLog("Error actualizando comisiones retiro: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Obtiene historial de comisiones
     */
    public function obtenerHistorialComisiones($conductorId, $filtros = [], $limite = 50, $offset = 0) {
        try {
            $sql = "SELECT c.*, p.codigo_reserva, v.origen, v.destino,
                           u.nombre as pasajero_nombre, p.fecha_creacion as fecha_pago
                    FROM comisiones c
                    INNER JOIN pagos p ON c.pago_id = p.id
                    INNER JOIN viajes v ON p.viaje_id = v.id
                    INNER JOIN usuarios u ON p.pasajero_id = u.id
                    WHERE c.conductor_id = ?";

            $parametros = [$conductorId];

            // Aplicar filtros
            if (!empty($filtros['estado'])) {
                $sql .= " AND c.estado = ?";
                $parametros[] = $filtros['estado'];
            }

            if (!empty($filtros['fecha_desde'])) {
                $sql .= " AND c.fecha_creacion >= ?";
                $parametros[] = $filtros['fecha_desde'];
            }

            if (!empty($filtros['fecha_hasta'])) {
                $sql .= " AND c.fecha_creacion <= ?";
                $parametros[] = $filtros['fecha_hasta'];
            }

            $sql .= " ORDER BY c.fecha_creacion DESC LIMIT ? OFFSET ?";
            $parametros[] = $limite;
            $parametros[] = $offset;

            return $this->bd->obtenerTodos($sql, $parametros);

        } catch (Exception $e) {
            registrarLog("Error obteniendo historial comisiones: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene historial de retiros
     */
    public function obtenerHistorialRetiros($conductorId, $limite = 50, $offset = 0) {
        try {
            $sql = "SELECT * FROM retiros
                    WHERE conductor_id = ?
                    ORDER BY fecha_solicitud DESC
                    LIMIT ? OFFSET ?";

            $parametros = [$conductorId, $limite, $offset];
            $retiros = $this->bd->obtenerTodos($sql, $parametros);

            // Decodificar datos de cuenta
            foreach ($retiros as &$retiro) {
                $retiro['datos_cuenta'] = json_decode($retiro['datos_cuenta'], true);
            }

            return $retiros;

        } catch (Exception $e) {
            registrarLog("Error obteniendo historial retiros: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene estadísticas de ganancias
     */
    public function obtenerEstadisticasGanancias($conductorId, $periodo = 'mes') {
        try {
            $condicionFecha = '';

            switch ($periodo) {
                case 'semana':
                    $condicionFecha = "AND c.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 WEEK)";
                    break;
                case 'mes':
                    $condicionFecha = "AND c.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
                    break;
                case 'año':
                    $condicionFecha = "AND c.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
                    break;
            }

            $sql = "SELECT
                        COUNT(*) as total_viajes,
                        SUM(c.monto_neto) as total_ganancias,
                        SUM(c.monto_comision) as total_comisiones,
                        AVG(c.monto_neto) as promedio_ganancia,
                        MAX(c.monto_neto) as mayor_ganancia,
                        MIN(c.monto_neto) as menor_ganancia
                    FROM comisiones c
                    WHERE c.conductor_id = ? AND c.estado = 'liquidada'
                    $condicionFecha";

            return $this->bd->obtenerUno($sql, [$conductorId]);

        } catch (Exception $e) {
            registrarLog("Error obteniendo estadísticas ganancias: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene resumen financiero del conductor
     */
    public function obtenerResumenFinanciero($conductorId) {
        try {
            $sql = "SELECT
                        COALESCE(saldo_disponible, 0) as saldo_disponible,
                        COALESCE(saldo_retenido, 0) as saldo_retenido,
                        (SELECT COUNT(*) FROM retiros WHERE conductor_id = ? AND estado = 'pendiente') as retiros_pendientes,
                        (SELECT COUNT(*) FROM comisiones WHERE conductor_id = ? AND estado = 'pendiente') as comisiones_pendientes,
                        (SELECT SUM(monto_neto) FROM comisiones WHERE conductor_id = ? AND estado = 'liquidada'
                         AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as ganancias_mes,
                        (SELECT SUM(monto_neto) FROM comisiones WHERE conductor_id = ? AND estado = 'liquidada') as ganancias_totales
                    FROM saldos_conductores
                    WHERE conductor_id = ?";

            return $this->bd->obtenerUno($sql, [
                $conductorId, $conductorId, $conductorId, $conductorId, $conductorId
            ]);

        } catch (Exception $e) {
            registrarLog("Error obteniendo resumen financiero: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Crea alertas para el sistema
     */
    private function crearAlertaComision($conductorId, $comisionId, $monto) {
        try {
            $sistemaAlertas = new SistemaAlertas();

            $sistemaAlertas->crearAlerta([
                'usuario_id' => $conductorId,
                'tipo' => 'nueva_comision',
                'titulo' => '¡Nuevas Ganancias!',
                'mensaje' => "Has generado {$this->formatearPrecio($monto)} en tu último viaje",
                'categoria' => 'ganancias',
                'prioridad' => 'normal',
                'datos_adicionales' => [
                    'comision_id' => $comisionId,
                    'monto' => $monto
                ]
            ]);

        } catch (Exception $e) {
            registrarLog("Error creando alerta comisión: " . $e->getMessage(), 'error');
        }
    }

    private function crearAlertaRetiro($conductorId, $retiroId, $monto) {
        try {
            $sistemaAlertas = new SistemaAlertas();

            $sistemaAlertas->crearAlerta([
                'usuario_id' => $conductorId,
                'tipo' => 'retiro_solicitado',
                'titulo' => 'Solicitud de Retiro',
                'mensaje' => "Tu solicitud de retiro por {$this->formatearPrecio($monto)} ha sido recibida",
                'categoria' => 'ganancias',
                'prioridad' => 'alta',
                'datos_adicionales' => [
                    'retiro_id' => $retiroId,
                    'monto' => $monto
                ]
            ]);

        } catch (Exception $e) {
            registrarLog("Error creando alerta retiro: " . $e->getMessage(), 'error');
        }
    }

    private function crearAlertaRetiroProcesado($conductorId, $retiroId, $estado, $observaciones = '') {
        try {
            $sistemaAlertas = new SistemaAlertas();

            $titulo = $estado === 'aprobado' ? '¡Retiro Aprobado!' : 'Retiro Rechazado';
            $mensaje = $estado === 'aprobado'
                ? 'Tu solicitud de retiro ha sido aprobada y procesada'
                : "Tu solicitud de retiro ha sido rechazada. Motivo: $observaciones";

            $sistemaAlertas->crearAlerta([
                'usuario_id' => $conductorId,
                'tipo' => 'retiro_procesado',
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'categoria' => 'ganancias',
                'prioridad' => $estado === 'aprobado' ? 'normal' : 'alta',
                'datos_adicionales' => [
                    'retiro_id' => $retiroId,
                    'estado' => $estado,
                    'observaciones' => $observaciones
                ]
            ]);

        } catch (Exception $e) {
            registrarLog("Error creando alerta retiro procesado: " . $e->getMessage(), 'error');
        }
    }

    private function formatearPrecio($precio) {
        return '$' . number_format($precio, 0, ',', '.');
    }

    // Getters y Setters
    public function getId() { return $this->id; }
    public function getPagoId() { return $this->pagoId; }
    public function getConductorId() { return $this->conductorId; }
    public function getMontoTotal() { return $this->montoTotal; }
    public function getPorcentajeComision() { return $this->porcentajeComision; }
    public function getMontoComision() { return $this->montoComision; }
    public function getMontoNeto() { return $this->montoNeto; }
    public function getTipoComision() { return $this->tipoComision; }
    public function getEstado() { return $this->estado; }
    public function getRetiroId() { return $this->retiroId; }
    public function getFechaCreacion() { return $this->fechaCreacion; }
    public function getFechaLiquidacion() { return $this->fechaLiquidacion; }
}