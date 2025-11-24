<?php
/**
 * Modelo de Usuario - ConectaRuta
 *
 * Clase que representa y gestiona las operaciones relacionadas con usuarios
 * en el sistema de transporte intermunicipal
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
class Usuario {

    /**
     * @var int ID único del usuario
     */
    private $id;

    /**
     * @var string Nombre completo del usuario
     */
    private $nombre;

    /**
     * @var string Email del usuario
     */
    private $email;

    /**
     * @var string Contraseña hasheada del usuario
     */
    private $password;

    /**
     * @var string Teléfono del usuario
     */
    private $telefono;

    /**
     * @var string Tipo de usuario (admin, conductor, pasajero)
     */
    private $tipoUsuario;

    /**
     * @var string Estado del usuario (activo, inactivo, suspendido, eliminado)
     */
    private $estado;

    /**
     * @var string URL de foto de perfil
     */
    private $fotoPerfil;

    /**
     * @var bool Indica si el usuario está verificado
     */
    private $verificado;

    /**
     * @var datetime Fecha de registro del usuario
     */
    private $fechaRegistro;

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
        $this->fechaRegistro = date('Y-m-d H:i:s');
        $this->fechaActualizacion = date('Y-m-d H:i:s');
        $this->estado = 'activo';
        $this->verificado = false;
    }

    /**
     * Obtiene todos los usuarios según filtros
     *
     * @param array $filtros Filtros de búsqueda
     * @param int $limite Límite de resultados
     * @param int $offset Desplazamiento
     * @return array Lista de usuarios
     */
    public function obtenerTodos($filtros = [], $limite = 50, $offset = 0) {
        try {
            $sql = "SELECT id, nombre, email, telefono, tipo_usuario, estado,
                           foto_perfil, verificado, fecha_registro, fecha_actualizacion
                    FROM usuarios
                    WHERE 1=1";

            $parametros = [];

            // Aplicar filtros
            if (!empty($filtros['tipo_usuario'])) {
                $sql .= " AND tipo_usuario = ?";
                $parametros[] = $filtros['tipo_usuario'];
            }

            if (!empty($filtros['estado'])) {
                $sql .= " AND estado = ?";
                $parametros[] = $filtros['estado'];
            }

            if (!empty($filtros['verificado'])) {
                $sql .= " AND verificado = ?";
                $parametros[] = $filtros['verificado'];
            }

            if (!empty($filtros['buscar'])) {
                $sql .= " AND (nombre LIKE ? OR email LIKE ?)";
                $parametros[] = "%{$filtros['buscar']}%";
                $parametros[] = "%{$filtros['buscar']}%";
            }

            $sql .= " ORDER BY fecha_registro DESC LIMIT ? OFFSET ?";
            $parametros[] = $limite;
            $parametros[] = $offset;

            return $this->bd->obtenerTodos($sql, $parametros);

        } catch (Exception $e) {
            registrarLog("Error al obtener usuarios: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Obtiene un usuario por su ID
     *
     * @param int $id ID del usuario
     * @return array|null Datos del usuario o null si no existe
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT id, nombre, email, telefono, tipo_usuario, estado,
                           foto_perfil, verificado, fecha_registro, fecha_actualizacion
                    FROM usuarios
                    WHERE id = ? AND estado != 'eliminado'";

            $resultado = $this->bd->obtenerUno($sql, [$id]);

            if ($resultado) {
                $this->cargarDesdeArray($resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error al obtener usuario por ID: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Obtiene un usuario por su email
     *
     * @param string $email Email del usuario
     * @return array|null Datos del usuario o null si no existe
     */
    public function obtenerPorEmail($email) {
        try {
            $sql = "SELECT id, nombre, email, telefono, tipo_usuario, estado,
                           foto_perfil, verificado, fecha_registro, fecha_actualizacion
                    FROM usuarios
                    WHERE email = ? AND estado != 'eliminado'";

            $resultado = $this->bd->obtenerUno($sql, [$email]);

            if ($resultado) {
                $this->cargarDesdeArray($resultado);
            }

            return $resultado;

        } catch (Exception $e) {
            registrarLog("Error al obtener usuario por email: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Crea un nuevo usuario
     *
     * @param array $datos Datos del usuario
     * @return int|false ID del usuario creado o false si hay error
     */
    public function crear($datos) {
        try {
            // Validar datos requeridos
            if (empty($datos['nombre']) || empty($datos['email']) || empty($datos['password'])) {
                return false;
            }

            // Validar email único
            if ($this->obtenerPorEmail($datos['email'])) {
                return false;
            }

            // Validar contraseña
            $validacionPassword = Seguridad::validarPassword($datos['password']);
            if (!$validacionPassword['valid']) {
                return false;
            }

            $sql = "INSERT INTO usuarios (nombre, email, password, telefono, tipo_usuario,
                                        estado, foto_perfil, verificado, fecha_registro, fecha_actualizacion)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $parametros = [
                $datos['nombre'],
                $datos['email'],
                Seguridad::hashPassword($datos['password']),
                $datos['telefono'] ?? null,
                $datos['tipo_usuario'] ?? 'pasajero',
                $datos['estado'] ?? 'activo',
                $datos['foto_perfil'] ?? null,
                $datos['verificado'] ?? false,
                $this->fechaRegistro,
                $this->fechaActualizacion
            ];

            $this->bd->ejecutar($sql, $parametros);
            $usuarioId = $this->bd->ultimoId();

            if ($usuarioId) {
                registrarLog("Usuario creado exitosamente - ID: $usuarioId, Email: {$datos['email']}", 'info');
                $this->obtenerPorId($usuarioId);
            }

            return $usuarioId;

        } catch (Exception $e) {
            registrarLog("Error al crear usuario: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Actualiza datos de un usuario
     *
     * @param int $id ID del usuario
     * @param array $datos Datos a actualizar
     * @return bool True si se actualizó correctamente
     */
    public function actualizar($id, $datos) {
        try {
            $campos = [];
            $parametros = [];

            // Campos permitidos para actualizar
            $camposPermitidos = [
                'nombre', 'telefono', 'foto_perfil', 'verificado', 'estado'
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

            $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id = ?";

            $resultado = $this->bd->ejecutar($sql, $parametros);

            if ($resultado) {
                registrarLog("Usuario actualizado - ID: $id", 'info');
                // Actualizar objeto si es el mismo usuario
                if ($this->id == $id) {
                    $this->obtenerPorId($id);
                }
            }

            return (bool) $resultado;

        } catch (Exception $e) {
            registrarLog("Error al actualizar usuario: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Actualiza la contraseña de un usuario
     *
     * @param int $id ID del usuario
     * @param string $nuevoPassword Nueva contraseña
     * @return bool True si se actualizó correctamente
     */
    public function actualizarPassword($id, $nuevoPassword) {
        try {
            $validacionPassword = Seguridad::validarPassword($nuevoPassword);
            if (!$validacionPassword['valid']) {
                return false;
            }      

            $passwordHash = Seguridad::hashPassword($nuevoPassword);

            $sql = "UPDATE usuarios
                    SET password = ?, fecha_actualizacion = ?
                    WHERE id = ?";

            $parametros = [
                $passwordHash,
                date('Y-m-d H:i:s'),
                $id
            ];

            $resultado = $this->bd->ejecutar($sql, $parametros);

            if ($resultado) {
                registrarLog("Contraseña actualizada - Usuario ID: $id", 'security');
            }

            return (bool) $resultado;

        } catch (Exception $e) {
            registrarLog("Error al actualizar contraseña: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Verifica if un usuario existe y su contraseña es correcta
     *
     * @param string $email Email del usuario
     * @param string $password Contraseña en texto plano
     * @return array|null Datos del usuario si la autenticación es correcta
     */
    public function autenticar($email, $password) {
        try {
            // Verificar rate limiting
            if (!Middleware::verificarRateLimitLogin($email)) {
                return null;
            }

            $sql = "SELECT id, nombre, email, password, telefono, tipo_usuario, estado,
                           foto_perfil, verificado, fecha_registro
                    FROM usuarios
                    WHERE email = ? AND estado = 'activo'";

            $usuario = $this->bd->obtenerUno($sql, [$email]);

            if (!$usuario) {
                registrarLog("Intento de login fallido - Email no encontrado: $email", 'warning');
                return null;
            }

            if (!Seguridad::verificarPassword($password, $usuario['password'])) {
                registrarLog("Intento de login fallido - Contraseña incorrecta: $email", 'warning');
                return null;
            }

            // Remover contraseña del array antes de devolver
            unset($usuario['password']);

            // Actualizar último login
            $this->actualizarUltimoLogin($usuario['id']);

            registrarLog("Login exitoso - Usuario ID: {$usuario['id']}, Email: $email", 'info');

            return $usuario;

        } catch (Exception $e) {
            registrarLog("Error en autenticación: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Actualiza la fecha de último login de un usuario
     *
     * @param int $id ID del usuario
     * @return bool True si se actualizó correctamente
     */
    private function actualizarUltimoLogin($id) {
        try {
            $sql = "UPDATE usuarios
                    SET fecha_ultimo_login = NOW()
                    WHERE id = ?";

            return (bool) $this->bd->ejecutar($sql, [$id]);

        } catch (Exception $e) {
            registrarLog("Error al actualizar último login: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Elimina (desactiva) un usuario
     *
     * @param int $id ID del usuario
     * @return bool True si se eliminó correctamente
     */
    public function eliminar($id) {
        try {
            $sql = "UPDATE usuarios
                    SET estado = 'eliminado', fecha_actualizacion = ?
                    WHERE id = ?";

            $parametros = [
                date('Y-m-d H:i:s'),
                $id
            ];

            $resultado = $this->bd->ejecutar($sql, $parametros);

            if ($resultado) {
                registrarLog("Usuario eliminado - ID: $id", 'info');
            }

            return (bool) $resultado;

        } catch (Exception $e) {
            registrarLog("Error al eliminar usuario: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Obtiene estadísticas de usuarios
     *
     * @return array Estadísticas generales
     */
    public function obtenerEstadisticas() {
        try {
            $sql = "SELECT
                        COUNT(*) as total,
                        SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) as activos,
                        SUM(CASE WHEN tipo_usuario = 'conductor' THEN 1 ELSE 0 END) as conductores,
                        SUM(CASE WHEN tipo_usuario = 'pasajero' THEN 1 ELSE 0 END) as pasajeros,
                        SUM(CASE WHEN tipo_usuario = 'admin' THEN 1 ELSE 0 END) as administradores,
                        SUM(CASE WHEN verificado = 1 THEN 1 ELSE 0 END) as verificados
                    FROM usuarios
                    WHERE estado != 'eliminado'";

            return $this->bd->obtenerUno($sql);

        } catch (Exception $e) {
            registrarLog("Error al obtener estadísticas de usuarios: " . $e->getMessage(), 'error');
            return [];
        }
    }

    /**
     * Carga los datos del objeto desde un array
     *
     * @param array $datos Datos del usuario
     * @return void
     */
    private function cargarDesdeArray($datos) {
        $this->id = $datos['id'] ?? null;
        $this->nombre = $datos['nombre'] ?? null;
        $this->email = $datos['email'] ?? null;
        $this->telefono = $datos['telefono'] ?? null;
        $this->tipoUsuario = $datos['tipo_usuario'] ?? null;
        $this->estado = $datos['estado'] ?? null;
        $this->fotoPerfil = $datos['foto_perfil'] ?? null;
        $this->verificado = $datos['verificado'] ?? false;
        $this->fechaRegistro = $datos['fecha_registro'] ?? null;
        $this->fechaActualizacion = $datos['fecha_actualizacion'] ?? null;
    }

    // Getters y Setters

    public function getId() { return $this->id; }
    public function getNombre() { return $this->nombre; }
    public function getEmail() { return $this->email; }
    public function getTelefono() { return $this->telefono; }
    public function getTipoUsuario() { return $this->tipoUsuario; }
    public function getEstado() { return $this->estado; }
    public function getFotoPerfil() { return $this->fotoPerfil; }
    public function getVerificado() { return $this->verificado; }
    public function getFechaRegistro() { return $this->fechaRegistro; }
    public function getFechaActualizacion() { return $this->fechaActualizacion; }

    public function setNombre($nombre) {
        $this->nombre = Seguridad::validarEntrada($nombre, ['max_length' => 100]);
    }

    public function setEmail($email) {
        $this->email = Seguridad::validarEmail($email);
    }

    public function setTelefono($telefono) {
        $this->telefono = Seguridad::validarTelefono($telefono);
    }

    public function setTipoUsuario($tipo) {
        $tposPermitidos = ['admin', 'conductor', 'pasajero'];
        if (in_array($tipo, $tposPermitidos)) {
            $this->tipoUsuario = $tipo;
        }
    }

    public function setEstado($estado) {
        $estadosPermitidos = ['activo', 'inactivo', 'suspendido'];
        if (in_array($estado, $estadosPermitidos)) {
            $this->estado = $estado;
        }
    }
}