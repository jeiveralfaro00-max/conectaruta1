<?php
/**
 * Modelo de Viaje - ConectaRuta
 *
 * Clase que representa y gestiona las operaciones relacionadas con viajes
 * en el sistema de transporte intermunicipal
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
class Viaje {

    /**
     * @var int ID único del viaje
     */
    private $id;

    /**
     * @var int ID del conductor
     */
    private $conductorId;

    /**
     * @var int ID del municipio de origen
     */
    private $origenId;

    /**
     * @var int ID del municipio de destino
     */
    private $destinoId;

    /**
     * @var datetime Fecha y hora de salida
     */
    private $fechaSalida;

    /**
     * @var datetime Fecha y hora estimada de llegada
     */
    private $fechaLlegada;

    /**
     * @var float Precio del viaje por persona
     */
    private $precio;

    /**
     * @var int Número total de plazas disponibles
     */
    private $plazasTotales;

    /**
     * @var int Plazas disponibles actualmente
     */
    private $plazasDisponibles;

    /**
     * @var string Estado del viaje (activo, completado, cancelado)
     */
    private $estado;

    /**
     * @var string Descripción o notas adicionales
     */
    private $descripcion;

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
        $this->estado = 'activo';
    }

    /**
     * Obtiene todos los viajes según filtros
     *
     * @param array $filtros Filtros de búsqueda
     * @param int $limite Límite de resultados
     * @param int $offset Desplazamiento
     * @return array Lista de viajes
     */
    public function obtenerTodos($filtros = [], $limite = 50, $offset = 0) {
        try {
            $sql = "SELECT v.*,
                           o.nombre as origen_nombre, d.nombre as destino_nombre,
                           u.nombre as conductor_nombre, u.telefono as conductor_telefono
                    FROM viajes v
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    INNER JOIN usuarios u ON v.conductor_id = u.id
                    WHERE 1=1";

            $parametros = [];

            // Aplicar filtros
            if (!empty($filtros['conductor_id'])) {
                $sql .= " AND v.conductor_id = ?";
                $parametros[] = $filtros['conductor_id'];
            }

            if (!empty($filtros['origen_id'])) {
                $sql .= " AND v.origen_id = ?";
                $parametros[] = $filtros['origen_id'];
            }

            if (!empty($filtros['destino_id'])) {
                $sql .= " AND v.destino_id = ?";
                $parametros[] = $filtros['destino_id'];
            }

            if (!empty($filtros['estado'])) {
                $sql .= " AND v.estado = ?";
                $parametros[] = $filtros['estado'];
            }

            if (!empty($filtros['fecha_desde'])) {
                $sql .= " AND v.fecha_salida >= ?";
                $parametros[] = $filtros['fecha_desde'];
            }

            if (!empty($filtros['fecha_hasta'])) {
                $sql .= " AND v.fecha_salida <= ?";
                $parametros[] = $filtros['fecha_hasta'];
            }

            $sql .= " ORDER BY v.fecha_salida ASC LIMIT ? OFFSET ?";
            $parametros[] = $limite;
            $parametros[] = $offset;

            return $this->bd->obtenerTodos($sql, $parametros);

        } catch (Exception $e) {
            registrarLog("Error al obtener viajes: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene viajes disponibles para pasajeros
     *
     * @param array $filtros Filtros de búsqueda
     * @param int $limite Límite de resultados
     * @return array Lista de viajes disponibles
     */
    public function obtenerDisponibles($filtros = [], $limite = 20) {
        try {
            $sql = "SELECT v.*,
                           o.nombre as origen_nombre, d.nombre as destino_nombre,
                           u.nombre as conductor_nombre, u.foto_perfil as conductor_foto,
                           (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = v.conductor_id) as calificacion_conductor
                    FROM viajes v
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    INNER JOIN usuarios u ON v.conductor_id = u.id
                    WHERE v.estado = 'activo'
                        AND v.fecha_salida > NOW()
                        AND v.plazas_disponibles > 0
                        AND u.estado = 'activo'";

            $parametros = [];

            // Aplicar filtros específicos para búsquedas de pasajeros
            if (!empty($filtros['origen_id'])) {
                $sql .= " AND v.origen_id = ?";
                $parametros[] = $filtros['origen_id'];
            }

            if (!empty($filtros['destino_id'])) {
                $sql .= " AND v.destino_id = ?";
                $parametros[] = $filtros['destino_id'];
            }

            if (!empty($filtros['fecha'])) {
                $sql .= " AND DATE(v.fecha_salida) = ?";
                $parametros[] = $filtros['fecha'];
            }

            $sql .= " ORDER BY v.fecha_salida ASC LIMIT ?";
            $parametros[] = $limite;

            return $this->bd->obtenerTodos($sql, $parametros);

        } catch (Exception $e) {
            registrarLog("Error al obtener viajes disponibles: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene un viaje por su ID
     *
     * @param int $id ID del viaje
     * @return array|null Datos del viaje o null si no existe
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT v.*,
                           o.nombre as origen_nombre, d.nombre as destino_nombre,
                           u.nombre as conductor_nombre, u.telefono as conductor_telefono,
                           u.foto_perfil as conductor_foto
                    FROM viajes v
                    INNER JOIN municipios o ON v.origen_id = o.id
                    INNER JOIN municipios d ON v.destino_id = d.id
                    INNER JOIN usuarios u ON v.conductor_id = u.id
                    WHERE v.id = ?";

            $resultado = $this->bd->obtenerUno($sql, [$id]);

            if ($resultado) {
                $this->cargarDesdeArray($resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error al obtener viaje por ID: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Crea un nuevo viaje
     *
     * @param array $datos Datos del viaje
     * @return int|false ID del viaje creado o false si hay error
     */
    public function crear($datos) {
        try {
            // Validar datos requeridos
            $camposRequeridos = ['conductor_id', 'origen_id', 'destino_id', 'fecha_salida', 'precio', 'plazas_totales'];
            foreach ($camposRequeridos as $campo) {
                if (empty($datos[$campo])) {
                    return false;
                }
            }

            // Validar que origen y destino sean diferentes
            if ($datos['origen_id'] == $datos['destino_id']) {
                return false;
            }

            // Validar fecha futura
            if (strtotime($datos['fecha_salida']) <= time()) {
                return false;
            }

            $sql = "INSERT INTO viajes (conductor_id, origen_id, destino_id, fecha_salida, fecha_llegada,
                                       precio, plazas_totales, plazas_disponibles, estado, descripcion,
                                       fecha_creacion, fecha_actualizacion)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $parametros = [
                $datos['conductor_id'],
                $datos['origen_id'],
                $datos['destino_id'],
                $datos['fecha_salida'],
                $datos['fecha_llegada'] ?? null,
                $datos['precio'],
                $datos['plazas_totales'],
                $datos['plazas_totales'], // Inicialmente todas las plazas están disponibles
                $datos['estado'] ?? 'activo',
                $datos['descripcion'] ?? null,
                $this->fechaCreacion,
                $this->fechaActualizacion
            ];

            $this->bd->ejecutar($sql, $parametros);
            $viajeId = $this->bd->ultimoId();

            if ($viajeId) {
                registrarLog("Viaje creado exitosamente - ID: $viajeId, Conductor: {$datos['conductor_id']}", 'info');
                $this->obtenerPorId($viajeId);
            }

            return $viajeId;

        } catch (Exception $e) {
            registrarLog("Error al crear viaje: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Actualiza datos de un viaje
     *
     * @param int $id ID del viaje
     * @param array $datos Datos a actualizar
     * @param int $conductorId ID del conductor para verificación
     * @return bool True si se actualizó correctamente
     */
    public function actualizar($id, $datos, $conductorId = null) {
        try {
            // Verificar que el viaje existe y pertenece al conductor (si se especifica)
            $viaje = $this->obtenerPorId($id);
            if (!$viaje) {
                return false;
            }

            if ($conductorId && $viaje['conductor_id'] != $conductorId) {
                return false;
            }

            $campos = [];
            $parametros = [];

            // Campos permitidos para actualizar
            $camposPermitidos = [
                'fecha_salida', 'fecha_llegada', 'precio', 'descripcion', 'estado'
            ];

            foreach ($camposPermitidos as $campo) {
                if (isset($datos[$campo])) {
                    $campos[] = "$campo = ?";
                    $parametros[] = $datos[$campo];
                }
            }

            if (empty($campos)) {
                return false;
            }

            $campos[] = "fecha_actualizacion = ?";
            $parametros[] = date('Y-m-d H:i:s');
            $parametros[] = $id;

            $sql = "UPDATE viajes SET " . implode(', ', $campos) . " WHERE id = ?";

            $resultado = $this->bd->ejecutar($sql, $parametros);

            if ($resultado) {
                registrarLog("Viaje actualizado - ID: $id", 'info');
                $this->obtenerPorId($id);
            }

            return (bool) $resultado;

        } catch (Exception $e) {
            registrarLog("Error al actualizar viaje: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Carga los datos del objeto desde un array
     *
     * @param array $datos Datos del viaje
     * @return void
     */
    private function cargarDesdeArray($datos) {
        $this->id = $datos['id'] ?? null;
        $this->conductorId = $datos['conductor_id'] ?? null;
        $this->origenId = $datos['origen_id'] ?? null;
        $this->destinoId = $datos['destino_id'] ?? null;
        $this->fechaSalida = $datos['fecha_salida'] ?? null;
        $this->fechaLlegada = $datos['fecha_llegada'] ?? null;
        $this->precio = $datos['precio'] ?? null;
        $this->plazasTotales = $datos['plazas_totales'] ?? null;
        $this->plazasDisponibles = $datos['plazas_disponibles'] ?? null;
        $this->estado = $datos['estado'] ?? null;
        $this->descripcion = $datos['descripcion'] ?? null;
        $this->fechaCreacion = $datos['fecha_creacion'] ?? null;
        $this->fechaActualizacion = $datos['fecha_actualizacion'] ?? null;
    }

    // Getters y Setters

    public function getId() { return $this->id; }
    public function getConductorId() { return $this->conductorId; }
    public function getOrigenId() { return $this->origenId; }
    public function getDestinoId() { return $this->destinoId; }
    public function getFechaSalida() { return $this->fechaSalida; }
    public function getFechaLlegada() { return $this->fechaLlegada; }
    public function getPrecio() { return $this->precio; }
    public function getPlazasTotales() { return $this->plazasTotales; }
    public function getPlazasDisponibles() { return $this->plazasDisponibles; }
    public function getEstado() { return $this->estado; }
    public function getDescripcion() { return $this->descripcion; }
    public function getFechaCreacion() { return $this->fechaCreacion; }
    public function getFechaActualizacion() { return $this->fechaActualizacion; }
}