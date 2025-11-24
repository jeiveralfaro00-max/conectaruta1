<?php
/**
 * Modelo de Reserva - ConectaRuta
 *
 * Clase que representa y gestiona las operaciones relacionadas con reservas
 * en el sistema de transporte intermunicipal
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
class Reserva {

    /**
     * @var int ID único de la reserva
     */
    private $id;

    /**
     * @var int ID del viaje
     */
    private $viajeId;

    /**
     * @var int ID del pasajero
     */
    private $pasajeroId;

    /**
     * @var int Cantidad de plazas reservadas
     */
    private $plazasReservadas;

    /**
     * @var float Precio total de la reserva
     */
    private $precioTotal;

    /**
     * @var string Código único de reserva
     */
    private $codigoReserva;

    /**
     * @var string Método de pago
     */
    private $metodoPago;

    /**
     * @var string Punto de recogida
     */
    private $puntoRecogida;

    /**
     * @var string Notas adicionales
     */
    private $notas;

    /**
     * @var string Estado de la reserva
     */
    private $estado;

    /**
     * @var string Motivo de cancelación
     */
    private $motivoCancelacion;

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
     * Obtiene todas las reservas según filtros
     *
     * @param array $filtros Filtros de búsqueda
     * @param int $limite Límite de resultados
     * @param int $offset Desplazamiento
     * @return array Lista de reservas
     */
    public function obtenerTodos($filtros = [], $limite = 50, $offset = 0) {
        try {
            $sql = "SELECT r.*,
                           v.fecha_salida, v.precio as precio_unitario,
                           o.nombre as origen_nombre, d.nombre as destino_nombre,
                           u.nombre as pasajero_nombre, u.email as pasajero_email,
                           c.nombre as conductor_nombre
                    FROM reservas r
                    INNER JOIN viajes v ON r.viaje_id = v.id
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    INNER JOIN usuarios u ON r.pasajero_id = u.id
                    INNER JOIN usuarios c ON v.conductor_id = c.id
                    WHERE 1=1";

            $parametros = [];

            // Aplicar filtros
            if (!empty($filtros['pasajero_id'])) {
                $sql .= " AND r.pasajero_id = ?";
                $parametros[] = $filtros['pasajero_id'];
            }

            if (!empty($filtros['viaje_id'])) {
                $sql .= " AND r.viaje_id = ?";
                $parametros[] = $filtros['viaje_id'];
            }

            if (!empty($filtros['conductor_id'])) {
                $sql .= " AND v.conductor_id = ?";
                $parametros[] = $filtros['conductor_id'];
            }

            if (!empty($filtros['estado'])) {
                $sql .= " AND r.estado = ?";
                $parametros[] = $filtros['estado'];
            }

            $sql .= " ORDER BY v.fecha_salida DESC, r.fecha_creacion DESC LIMIT ? OFFSET ?";
            $parametros[] = $limite;
            $parametros[] = $offset;

            return $this->bd->obtenerTodos($sql, $parametros);

        } catch (Exception $e) {
            registrarLog("Error al obtener reservas: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene una reserva por su ID
     *
     * @param int $id ID de la reserva
     * @return array|null Datos de la reserva o null si no existe
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT r.*,
                           v.fecha_salida, v.precio as precio_unitario, v.plazas_disponibles,
                           o.nombre as origen_nombre, d.nombre as destino_nombre,
                           u.nombre as pasajero_nombre, u.email as pasajero_email,
                           c.nombre as conductor_nombre, c.telefono as conductor_telefono
                    FROM reservas r
                    INNER JOIN viajes v ON r.viaje_id = v.id
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    INNER JOIN usuarios u ON r.pasajero_id = u.id
                    INNER JOIN usuarios c ON v.conductor_id = c.id
                    WHERE r.id = ?";

            $resultado = $this->bd->obtenerUno($sql, [$id]);

            if ($resultado) {
                $this->cargarDesdeArray($resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error al obtener reserva por ID: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Crea una nueva reserva
     *
     * @param array $datos Datos de la reserva
     * @return int|false ID de la reserva creada o false si hay error
     */
    public function crear($datos) {
        try {
            // Validar datos requeridos
            $camposRequeridos = ['viaje_id', 'pasajero_id', 'plazas_reservadas'];
            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    return false;
                }
            }

            // Verificar disponibilidad del viaje
            $viaje = $this->verificarDisponibilidad($datos['viaje_id'], $datos['plazas_reservadas']);
            if (!$viaje) {
                return false;
            }

            // Generar código único
            $codigoReserva = 'CR-' . strtoupper(substr(md5(uniqid()), 0, 8));

            // Calcular precio total
            $precioTotal = $viaje['precio'] * $datos['plazas_reservadas'];

            $sql = "INSERT INTO reservas (viaje_id, pasajero_id, plazas_reservadas, precio_total,
                                         codigo_reserva, metodo_pago, punto_recogida, notas, estado,
                                         fecha_creacion, fecha_actualizacion)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $parametros = [
                $datos['viaje_id'],
                $datos['pasajero_id'],
                $datos['plazas_reservadas'],
                $precioTotal,
                $codigoReserva,
                $datos['metodo_pago'] ?? null,
                $datos['punto_recogida'] ?? null,
                $datos['notas'] ?? null,
                $datos['estado'] ?? 'pendiente',
                $this->fechaCreacion,
                $this->fechaActualizacion
            ];

            $this->bd->ejecutar($sql, $parametros);
            $reservaId = $this->bd->ultimoId();

            if ($reservaId) {
                // Actualizar plazas disponibles del viaje
                $this->actualizarPlazasViaje($datos['viaje_id'], $datos['plazas_reservadas']);

                registrarLog("Reserva creada exitosamente - ID: $reservaId, Viaje: {$datos['viaje_id']}, Pasajero: {$datos['pasajero_id']}", 'info');
                $this->obtenerPorId($reservaId);
            }

            return $reservaId;

        } catch (Exception $e) {
            registrarLog("Error al crear reserva: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Cancela una reserva
     *
     * @param int $id ID de la reserva
     * @param int $usuarioId ID del usuario que cancela
     * @param string $motivo Motivo de cancelación
     * @return bool True si se canceló correctamente
     */
    public function cancelar($id, $usuarioId, $motivo = '') {
        try {
            $reserva = $this->obtenerPorId($id);
            if (!$reserva) {
                return false;
            }

            // Verificar permisos (pasajero o conductor del viaje)
            $puedeCancelar = ($reserva['pasajero_id'] == $usuarioId) ||
                           ($reserva['conductor_id'] == $usuarioId);

            if (!$puedeCancelar) {
                return false;
            }

            // No cancelar si ya está cancelada o completada
            if (in_array($reserva['estado'], ['cancelada', 'completada'])) {
                return false;
            }

            $sql = "UPDATE reservas
                    SET estado = 'cancelada',
                        motivo_cancelacion = ?,
                        fecha_actualizacion = ?
                    WHERE id = ?";

            $parametros = [
                $motivo ?: 'Cancelada por el usuario',
                date('Y-m-d H:i:s'),
                $id
            ];

            $resultado = $this->bd->ejecutar($sql, $parametros);

            if ($resultado) {
                // Devolver plazas al viaje
                $this->devolverPlazasViaje($reserva['viaje_id'], $reserva['plazas_reservadas']);

                registrarLog("Reserva cancelada - ID: $id, Usuario: $usuarioId, Motivo: $motivo", 'info');
                $this->obtenerPorId($id);
            }

            return (bool) $resultado;

        } catch (Exception $e) {
            registrarLog("Error al cancelar reserva: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Verifica la disponibilidad de un viaje
     *
     * @param int $viajeId ID del viaje
     * @param int $plazasRequeridas Plazas requeridas
     * @return array|null Datos del viaje o null si no está disponible
     */
    private function verificarDisponibilidad($viajeId, $plazasRequeridas) {
        try {
            $sql = "SELECT v.id, v.precio, v.plazas_disponibles, v.estado
                    FROM viajes v
                    WHERE v.id = ? AND v.estado = 'activo' AND v.fecha_salida > NOW()";

            $viaje = $this->bd->obtenerUno($sql, [$viajeId]);

            if (!$viaje || $viaje['plazas_disponibles'] < $plazasRequeridas) {
                return null;
            }

            return $viaje;

        } catch (Exception $e) {
            registrarLog("Error al verificar disponibilidad: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Actualiza las plazas disponibles de un viaje
     *
     * @param int $viajeId ID del viaje
     * @param int $plazasReservadas Plazas reservadas
     * @return void
     */
    private function actualizarPlazasViaje($viajeId, $plazasReservadas) {
        try {
            $sql = "UPDATE viajes
                    SET plazas_disponibles = plazas_disponibles - ?,
                        fecha_actualizacion = NOW()
                    WHERE id = ? AND plazas_disponibles >= ?";

            $this->bd->ejecutar($sql, [$plazasReservadas, $viajeId, $plazasReservadas]);

        } catch (Exception $e) {
            registrarLog("Error al actualizar plazas del viaje: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Devuelve plazas a un viaje
     *
     * @param int $viajeId ID del viaje
     * @param int $plazasReservadas Plazas a devolver
     * @return void
     */
    private function devolverPlazasViaje($viajeId, $plazasReservadas) {
        try {
            $sql = "UPDATE viajes
                    SET plazas_disponibles = plazas_disponibles + ?,
                        fecha_actualizacion = NOW()
                    WHERE id = ?";

            $this->bd->ejecutar($sql, [$plazasReservadas, $viajeId]);

        } catch (Exception $e) {
            registrarLog("Error al devolver plazas del viaje: " . $e->getMessage(), 'error');
        }
    }

    /**
     * Carga los datos del objeto desde un array
     *
     * @param array $datos Datos de la reserva
     * @return void
     */
    private function cargarDesdeArray($datos) {
        $this->id = $datos['id'] ?? null;
        $this->viajeId = $datos['viaje_id'] ?? null;
        $this->pasajeroId = $datos['pasajero_id'] ?? null;
        $this->plazasReservadas = $datos['plazas_reservadas'] ?? null;
        $this->precioTotal = $datos['precio_total'] ?? null;
        $this->codigoReserva = $datos['codigo_reserva'] ?? null;
        $this->metodoPago = $datos['metodo_pago'] ?? null;
        $this->puntoRecogida = $datos['punto_recogida'] ?? null;
        $this->notas = $datos['notas'] ?? null;
        $this->estado = $datos['estado'] ?? null;
        $this->motivoCancelacion = $datos['motivo_cancelacion'] ?? null;
        $this->fechaCreacion = $datos['fecha_creacion'] ?? null;
        $this->fechaActualizacion = $datos['fecha_actualizacion'] ?? null;
    }

    // Getters y Setters

    public function getId() { return $this->id; }
    public function getViajeId() { return $this->viajeId; }
    public function getPasajeroId() { return $this->pasajeroId; }
    public function getPlazasReservadas() { return $this->plazasReservadas; }
    public function getPrecioTotal() { return $this->precioTotal; }
    public function getCodigoReserva() { return $this->codigoReserva; }
    public function getMetodoPago() { return $this->metodoPago; }
    public function getPuntoRecogida() { return $this->puntoRecogida; }
    public function getNotas() { return $this->notas; }
    public function getEstado() { return $this->estado; }
    public function getMotivoCancelacion() { return $this->motivoCancelacion; }
    public function getFechaCreacion() { return $this->fechaCreacion; }
    public function getFechaActualizacion() { return $this->fechaActualizacion; }

    public function setEstado($estado) {
        $estadosPermitidos = ['pendiente', 'confirmada', 'cancelada', 'completada'];
        if (in_array($estado, $estadosPermitidos)) {
            $this->estado = $estado;
        }
    }
}