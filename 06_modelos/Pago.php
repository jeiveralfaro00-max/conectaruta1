<?php
/**
 * Modelo de Pago - ConectaRuta
 *
 * Clase que representa y gestiona las operaciones relacionadas con pagos
 * en el sistema de transporte intermunicipal
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
class Pago {

    /**
     * @var int ID único del pago
     */
    private $id;

    /**
     * @var int ID de la reserva asociada
     */
    private $reservaId;

    /**
     * @var int ID del pasajero que realiza el pago
     */
    private $pasajeroId;

    /**
     * @var int ID del conductor que recibe el pago
     */
    private $conductorId;

    /**
     * @var float Monto total del pago
     */
    private $monto;

    /**
     * @var string Método de pago utilizado
     */
    private $metodoPago;

    /**
     * @var string Estado del pago
     */
    private $estado;

    /**
     * @var string Referencia externa del pago
     */
    private $referenciaExterna;

    /**
     * @var string ID de transacción del procesador
     */
    private $idTransaccion;

    /**
     * @var string Código de autorización
     */
    private $codigoAutorizacion;

    /**
     * @var string Tipo de comisión aplicada
     */
    private $tipoComision;

    /**
     * @var float Monto de la comisión
     */
    private $montoComision;

    /**
     * @var string URL de comprobante de pago
     */
    private $urlComprobante;

    /**
     * @var datetime Fecha de creación
     */
    private $fechaCreacion;

    /**
     * @var datetime Fecha de última actualización
     */
    private $fechaActualizacion;

    /**
     * @var BaseDatos Instancia de la base de datos
     */
    private $bd;

    /**
     * Constructor
     */
    public function __construct() {
        $this->bd = BaseDatos::obtenerInstancia();
        $this->fechaCreacion = date('Y-m-d H:i:s');
        $this->fechaActualizacion = date('Y-m-d H:i:s');
        $this->estado = 'pendiente';
    }

    /**
     * Obtiene todos los pagos según filtros
     *
     * @param array $filtros Filtros de búsqueda
     * @param int $limite Límite de resultados
     * @param int $offset Desplazamiento
     * @return array Lista de pagos
     */
    public function obtenerTodos($filtros = [], $limite = 50, $offset = 0) {
        try {
            $sql = "SELECT p.*,
                           r.codigo_reserva,
                           u.nombre as pasajero_nombre, u.email as pasajero_email,
                           c.nombre as conductor_nombre, c.email as conductor_email,
                           v.fecha_salida as viaje_fecha,
                           o.nombre as origen_nombre, d.nombre as destino_nombre
                    FROM pagos p
                    INNER JOIN reservas r ON p.reserva_id = r.id
                    INNER JOIN usuarios u ON p.pasajero_id = u.id
                    INNER JOIN usuarios c ON p.conductor_id = c.id
                    INNER JOIN viajes v ON r.viaje_id = v.id
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    WHERE 1=1";

            $parametros = [];

            // Aplicar filtros
            if (!empty($filtros['pasajero_id'])) {
                $sql .= " AND p.pasajero_id = ?";
                $parametros[] = $filtros['pasajero_id'];
            }

            if (!empty($filtros['conductor_id'])) {
                $sql .= " AND p.conductor_id = ?";
                $parametros[] = $filtros['conductor_id'];
            }

            if (!empty($filtros['estado'])) {
                $sql .= " AND p.estado = ?";
                $parametros[] = $filtros['estado'];
            }

            if (!empty($filtros['metodo_pago'])) {
                $sql .= " AND p.metodo_pago = ?";
                $parametros[] = $filtros['metodo_pago'];
            }

            if (!empty($filtros['fecha_desde'])) {
                $sql .= " AND p.fecha_creacion >= ?";
                $parametros[] = $filtros['fecha_desde'];
            }

            if (!empty($filtros['fecha_hasta'])) {
                $sql .= " AND p.fecha_creacion <= ?";
                $parametros[] = $filtros['fecha_hasta'];
            }

            $sql .= " ORDER BY p.fecha_creacion DESC LIMIT ? OFFSET ?";
            $parametros[] = $limite;
            $parametros[] = $offset;

            return $this->bd->obtenerTodos($sql, $parametros);

        } catch (Exception $e) {
            registrarLog("Error al obtener pagos: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene un pago por su ID
     *
     * @param int $id ID del pago
     * @return array|null Datos del pago o null si no existe
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT p.*,
                           r.codigo_reserva,
                           u.nombre as pasajero_nombre, u.email as pasajero_email,
                           c.nombre as conductor_nombre, c.email as conductor_email,
                           v.fecha_salida as viaje_fecha,
                           o.nombre as origen_nombre, d.nombre as destino_nombre
                    FROM pagos p
                    INNER JOIN reservas r ON p.reserva_id = r.id
                    INNER JOIN usuarios u ON p.pasajero_id = u.id
                    INNER JOIN usuarios c ON p.conductor_id = c.id
                    INNER JOIN viajes v ON r.viaje_id = v.id
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    WHERE p.id = ?";

            $resultado = $this->bd->obtenerUno($sql, [$id]);

            if ($resultado) {
                $this->cargarDesdeArray($resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error al obtener pago por ID: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Crea un nuevo pago
     *
     * @param array $datos Datos del pago
     * @return int|false ID del pago creado o false si hay error
     */
    public function crear($datos) {
        try {
            // Validar datos requeridos
            $camposRequeridos = ['reserva_id', 'pasajero_id', 'conductor_id', 'monto', 'metodo_pago'];
            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    return false;
                }
            }

            // Validar monto positivo
            if ($datos['monto'] <= 0) {
                return false;
            }

            // Validar método de pago
            $metodosPermitidos = ['efectivo', 'nequi', 'daviplata', 'tarjeta'];
            if (!in_array($datos['metodo_pago'], $metodosPermitidos)) {
                return false;
            }

            // Generar referencias
            $referenciaExterna = $this->generarReferenciaExterna($datos['metodo_pago']);
            $idTransaccion = $this->generarIdTransaccion($datos['metodo_pago']);

            $sql = "INSERT INTO pagos (reserva_id, pasajero_id, conductor_id, monto,
                                       metodo_pago, estado, referencia_externa, id_transaccion,
                                       codigo_autorizacion, url_comprobante,
                                       fecha_creacion, fecha_actualizacion)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $parametros = [
                $datos['reserva_id'],
                $datos['pasajero_id'],
                $datos['conductor_id'],
                $datos['monto'],
                $datos['metodo_pago'],
                $datos['estado'] ?? 'pendiente',
                $referenciaExterna,
                $idTransaccion,
                $datos['codigo_autorizacion'] ?? null,
                $datos['url_comprobante'] ?? null,
                $this->fechaCreacion,
                $this->fechaActualizacion
            ];

            $this->bd->ejecutar($sql, $parametros);
            $pagoId = $this->bd->ultimoId();

            if ($pagoId) {
                registrarLog("Pago creado exitosamente - ID: $pagoId, Monto: {$datos['monto']}, Método: {$datos['metodo_pago']}", 'info');
                $this->obtenerPorId($pagoId);
            }

            return $pagoId;

        } catch (Exception $e) {
            registrarLog("Error al crear pago: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Actualiza el estado de un pago
     *
     * @param int $id ID del pago
     * @param string $estado Nuevo estado
     * @param array $datosAdicionales Datos adicionales para actualizar
     * @return bool True si se actualizó correctamente
     */
    public function actualizarEstado($id, $estado, $datosAdicionales = []) {
        try {
            $sql = "UPDATE pagos
                    SET estado = ?, fecha_actualizacion = ?";

            $parametros = [$estado, date('Y-m-d H:i:s'), $id];

            // Agregar datos adicionales si se proporcionan
            $camposAdicionales = [];
            if (isset($datosAdicionales['url_comprobante'])) {
                $camposAdicionales[] = "url_comprobante = ?";
                $parametros[] = $datosAdicionales['url_comprobante'];
            }

            if (isset($datosAdicionales['codigo_autorizacion'])) {
                $camposAdicionales[] = "codigo_autorizacion = ?";
                $parametros[] = $datosAdicionales['codigo_autorizacion'];
            }

            if (!empty($camposAdicionales)) {
                $sql .= ", " . implode(', ', $camposAdicionales);
            }

            $sql .= " WHERE id = ?";
            $parametros[] = $id;

            $resultado = $this->bd->ejecutar($sql, $parametros);

            if ($resultado) {
                registrarLog("Estado de pago actualizado - ID: $id, Nuevo estado: $estado", 'info');
                $this->obtenerPorId($id);
            }

            return (bool) $resultado;

        } catch (Exception $e) {
            registrarLog("Error al actualizar estado de pago: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Obtiene estadísticas de pagos
     *
     * @param array $filtros Filtros para estadísticas
     * @return array Estadísticas de pagos
     */
    public function obtenerEstadisticas($filtros = []) {
        try {
            $sql = "SELECT
                        COUNT(*) as total_pagos,
                        SUM(CASE WHEN estado = 'completado' THEN monto ELSE 0 END) as total_ingresos,
                        SUM(CASE WHEN estado = 'completado' AND metodo_pago = 'efectivo' THEN monto ELSE 0 END) as ingresos_efectivo,
                        SUM(CASE WHEN estado = 'completado' AND metodo_pago = 'nequi' THEN monto ELSE 0 END) as ingresos_nequi,
                        SUM(CASE WHEN state = 'completado' AND metodo_pago = 'daviplata' THEN monto ELSE 0 END) as ingresos_daviplata,
                        SUM(CASE WHEN estado = 'completado' AND metodo_pago = 'tarjeta' THEN monto ELSE 0 END) as ingresos_tarjeta,
                        AVG(monto) as monto_promedio,
                        MAX(monto) as monto_maximo,
                        MIN(monto) as monto_minimo
                    FROM pagos";

            $parametros = [];
            $whereClauses = [];

            // Aplicar filtros
            if (!empty($filtros['conductor_id'])) {
                $whereClauses[] = "conductor_id = ?";
                $parametros[] = $filtros['conductor_id'];
            }

            if (!empty($filtros['pasajero_id'])) {
                $whereClauses[] = "pasajero_id = ?";
                $parametros[] = $filtros['pasajero_id'];
            }

            if (!empty($filtros['fecha_desde'])) {
                $whereClauses[] = "fecha_creacion >= ?";
                $parametros[] = $filtros['fecha_desde'];
            }

            if (!empty($filtros['fecha_hasta'])) {
                $whereClauses[] = "fecha_creacion <= ?";
                $parametros[] = $filtros['fecha_hasta'];
            }

            if (!empty($whereClauses)) {
                $sql .= " WHERE " . implode(' AND ', $whereClauses);
            }

            return $this->bd->obtenerUno($sql, $parametros);

        } catch (Exception $e) {
            registrarLog("Error al obtener estadísticas de pagos: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene pagos por período
     *
     * @param string $periodo Período (diario, semanal, mensual)
     * @param array $filtros Filtros adicionales
     * @return array Pagos agrupados por período
     */
    public function obtenerPorPeriodo($periodo = 'diario', $filtros = []) {
        try {
            $formatoFecha = '';
            $groupBy = '';

            switch ($periodo) {
                case 'diario':
                    $formatoFecha = '%Y-%m-%d';
                    $groupBy = 'DATE(fecha_creacion)';
                    break;
                case 'semanal':
                    $formatoFecha = '%Y-%u';
                    $groupBy = 'YEARWEEK(fecha_creacion), YEAR(fecha_creacion)';
                    break;
                case 'mensual':
                    $formatoFecha = '%Y-%m';
                    $groupBy = 'YEAR(fecha_creacion), MONTH(fecha_creacion)';
                    break;
                default:
                    return [];
            }

            $sql = "SELECT
                        DATE_FORMAT(fecha_creacion, '$formatoFecha') as periodo,
                        COUNT(*) as total_pagos,
                        SUM(monto) as total_monto,
                        AVG(monto) as monto_promedio,
                        COUNT(CASE WHEN estado = 'completado' THEN 1 END) as pagos_completados
                    FROM pagos
                    WHERE estado = 'completado'";

            $parametros = [];

            // Aplicar filtros adicionales
            if (!empty($filtros['conductor_id'])) {
                $sql .= " AND conductor_id = ?";
                $parametros[] = $filtros['conductor_id'];
            }

            if (!empty($filtros['fecha_desde'])) {
                $sql .= " AND fecha_creacion >= ?";
                $parametros[] = $filtros['fecha_desde'];
            }

            if (!empty($filtros['fecha_hasta'])) {
                $sql .= " AND fecha_creacion <= ?";
                $parametros[] = $filtros['fecha_hasta'];
            }

            $sql .= " GROUP BY $groupBy
                    ORDER BY periodo DESC
                    LIMIT 30";

            return $this->bd->obtenerTodos($sql, $parametros);

        } catch (Exception $e) {
            registrarLog("Error al obtener pagos por período: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Genera una referencia externa única
     *
     * @param string $metodoPago Método de pago
     * @return string Referencia generada
     */
    private function generarReferenciaExterna($metodoPago) {
        $prefijos = [
            'efectivo' => 'EF',
            'nequi' => 'NQ',
            'daviplata' => 'DP',
            'tarjeta' => 'TC'
        ];

        $prefijo = $prefijos[$metodoPago] ?? 'PG';
        $timestamp = date('YmdHis');
        $aleatorio = substr(strtoupper(uniqid()), 0, 6);

        return $prefijo . $timestamp . $aleatorio;
    }

    /**
     * Genera un ID de transacción único
     *
     * @param string $metodoPago Método de pago
     * @return string ID de transacción generado
     */
    private function generarIdTransaccion($metodoPago) {
        return $metodoPago . '_' . uniqid() . '_' . time();
    }

    /**
     * Carga los datos del objeto desde un array
     *
     * @param array $datos Datos del pago
     * @return void
     */
    private function cargarDesdeArray($datos) {
        $this->id = $datos['id'] ?? null;
        $this->reservaId = $datos['reserva_id'] ?? null;
        $this->pasajeroId = $datos['pasajero_id'] ?? null;
        $this->conductorId = $datos['conductor_id'] ?? null;
        $this->monto = $datos['monto'] ?? null;
        $this->metodoPago = $datos['metodo_pago'] ?? null;
        $this->estado = $datos['estado'] ?? null;
        $this->referenciaExterna = $datos['referencia_externa'] ?? null;
        $this->idTransaccion = $datos['id_transaccion'] ?? null;
        $this->codigoAutorizacion = $datos['codigo_autorizacion'] ?? null;
        $this->urlComprobante = $datos['url_comprobante'] ?? null;
        $this->tipoComision = $datos['tipo_comision'] ?? null;
        $this->montoComision = $datos['monto_comision'] ?? null;
        $this->fechaCreacion = $datos['fecha_creacion'] ?? null;
        $this->fechaActualizacion = $datos['fecha_actualizacion'] ?? null;
    }

    // Getters y Setters

    public function getId() { return $this->id; }
    public function getReservaId() { return $this->reservaId; }
    public function getPasajeroId() { return $this->pasajeroId; }
    public function getConductorId() { return $this->conductorId; }
    public function getMonto() { return $this->monto; }
    public function getMetodoPago() { return $this->metodoPago; }
    public function getEstado() { return $this->estado; }
    public function getReferenciaExterna() { return $this->referenciaExterna; }
    public function getIdTransaccion() { return $this->idTransaccion; }
    public function getCodigoAutorizacion() { return $this->codigoAutorizacion; }
    public function getUrlComprobante() { return $this->urlComprobante; }
    public function getTipoComision() { return $this->tipoComision; }
    public function getMontoComision() { return $this->montoComision; }
    public function getFechaCreacion() { return $this->fechaCreacion; }
    public function getFechaActualizacion() { return $this->fechaActualizacion; }

    public function setEstado($estado) {
        $estadosPermitidos = ['pendiente', 'procesando', 'completado', 'fallido', 'cancelado'];
        if (in_array($estado, $estadosPermitidos)) {
            $this->estado = $estado;
        }
    }

    public function setReferenciaExterna($referencia) {
        $this->referenciaExterna = $referencia;
    }

    public function setIdTransaccion($idTransaccion) {
        $this->idTransaccion = $idTransaccion;
    }

    public function setCodigoAutorizacion($codigo) {
        $this->codigoAutorizacion = $codigo;
    }

    public function setUrlComprobante($url) {
        $this->urlComprobante = $url;
    }
}