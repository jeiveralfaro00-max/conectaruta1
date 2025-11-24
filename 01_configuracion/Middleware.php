<?php
/**
 * Middleware de Autenticación - ConectaRuta
 *
 * Proporciona métodos para manejar autenticación y autorización
 * de manera centralizada, eliminando duplicación de código
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
class Middleware {

    /**
     * Verifica si el usuario está autenticado
     * Redirige al login si no lo está
     *
     * @return void
     */
    public static function requerirAutenticacion() {
        if (!self::estaAutenticado()) {
            registrarLog("Intento de acceso sin autenticación - IP: " . self::obtenerIP(), 'warning');
            redirigir('/login');
            exit;
        }
    }

    /**
     * Verifica si el usuario tiene un rol específico
     * Redirige al panel correcto si no tiene el rol requerido
     *
     * @param string $rolRequerido Rol requerido (admin, conductor, pasajero)
     * @return void
     */
    public static function requerirRol($rolRequerido) {
        self::requerirAutenticacion();

        $rolActual = self::obtenerRolUsuario();

        if ($rolActual !== $rolRequerido) {
            registrarLog("Intento de acceso no autorizado - Usuario: " . $_SESSION['id_usuario'] . " - Rol requerido: {$rolRequerido}", 'warning');
            self::redirigirAlPanelCorrecto();
            exit;
        }
    }

    /**
     * Verifica si el usuario está autenticado
     *
     * @return bool True si está autenticado
     */
    public static function estaAutenticado() {
        return isset($_SESSION['id_usuario']) &&
               !empty($_SESSION['id_usuario']) &&
               isset($_SESSION['email']) &&
               !empty($_SESSION['email']);
    }

    /**
     * Obtiene el rol del usuario actual
     *
     * @return string|null Rol del usuario o null si no está autenticado
     */
    public static function obtenerRolUsuario() {
        if (!self::estaAutenticado()) {
            return null;
        }

        return $_SESSION['tipo_usuario'] ?? null;
    }

    /**
     * Verifica si el usuario actual es administrador
     *
     * @return bool True si es administrador
     */
    public static function esAdministrador() {
        return self::obtenerRolUsuario() === 'admin' || self::obtenerRolUsuario() === 'administrador';
    }

    /**
     * Verifica si el usuario actual es conductor
     *
     * @return bool True si es conductor
     */
    public static function esConductor() {
        return self::obtenerRolUsuario() === 'conductor';
    }

    /**
     * Verifica si el usuario actual es pasajero
     *
     * @return bool True si es pasajero
     */
    public static function esPasajero() {
        return self::obtenerRolUsuario() === 'pasajero';
    }

    /**
     * Obtiene los datos del usuario actual desde la base de datos
     *
     * @return array|null Datos del usuario o null si no está autenticado
     */
    public static function obtenerUsuarioActual() {
        if (!self::estaAutenticado()) {
            return null;
        }

        try {
            $bd = BaseDatos::obtenerInstancia();
            $sql = "SELECT id, nombre, email, tipo_usuario, estado, fecha_creacion
                    FROM usuarios
                    WHERE id = ? AND estado != 'eliminado'";

            $usuario = $bd->obtenerUno($sql, [$_SESSION['id_usuario']]);

            if ($usuario && $usuario['estado'] !== 'activo') {
                registrarLog("Usuario inactivo intentando acceder - ID: " . $_SESSION['id_usuario'], 'warning');
                self::cerrarSesion();
                return null;
            }

            return $usuario;
        } catch (Exception $e) {
            registrarLog("Error al obtener usuario actual: " . $e->getMessage(), 'error');
            return null;
        }
    }

    /**
     * Redirige al usuario al panel correspondiente según su rol
     *
     * @return void
     */
    public static function redirigirAlPanelCorrecto() {
        if (!self::estaAutenticado()) {
            redirigir('/login');
            exit;
        }

        switch (self::obtenerRolUsuario()) {
            case 'admin':
            case 'administrador':
                redirigir('/administrador/panel');
                break;
            case 'conductor':
                redirigir('/conductor/panel');
                break;
            case 'pasajero':
                redirigir('/pasajero/panel');
                break;
            default:
                redirigir('/login');
                break;
        }
        exit;
    }

    /**
     * Cierra la sesión del usuario
     *
     * @return void
     */
    public static function cerrarSesion() {
        registrarLog("Cierre de sesión - Usuario ID: " . ($_SESSION['id_usuario'] ?? 'desconocido'), 'info');

        // Destruir datos de sesión
        $_SESSION = [];

        // Eliminar cookie de sesión
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Destruir sesión
        session_destroy();

        // Eliminar cookie de recordar sesión
        if (isset($_COOKIE['recordar_token'])) {
            setcookie('recordar_token', '', time() - 3600, '/');
            unset($_COOKIE['recordar_token']);
        }
    }

    /**
     * Verifica protección CSRF para solicitudes POST
     *
     * @return void
     */
    public static function verificarCSRF() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        if (!Seguridad::verificarTokenCSRF($token)) {
            registrarLog("Intento de ataque CSRF detectado - IP: " . self::obtenerIP(), 'security');

            if (ENTORNO === 'development') {
                die("Error: Token CSRF inválido o expirado");
            } else {
                respuestaJSON(['error' => 'Solicitud no válida'], 403);
            }
        }
    }

    /**
     * Implementa rate limiting para login
     *
     * @param string $email Email del usuario
     * @return bool True si se permite el intento
     */
    public static function verificarRateLimitLogin($email) {
        $key = 'login_' . md5($email . self::obtenerIP());
        return Seguridad::rateLimit($key, 5, 900); // 5 intentos en 15 minutos
    }

    /**
     * Obtiene la dirección IP real del cliente
     *
     * @return string Dirección IP
     */
    public static function obtenerIP() {
        $ipKeys = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ];

        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);

                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Registra actividad del usuario
     *
     * @param string $accion Acción realizada
     * @param array $datos Datos adicionales
     * @return void
     */
    public static function registrarActividad($accion, $datos = []) {
        if (!self::estaAutenticado()) {
            return;
        }

        $registro = [
            'usuario_id' => $_SESSION['id_usuario'],
            'email' => $_SESSION['email'],
            'rol' => self::obtenerRolUsuario(),
            'accion' => $accion,
            'ip' => self::obtenerIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'datos' => json_encode($datos),
            'fecha' => date('Y-m-d H:i:s')
        ];

        registrarLog("Actividad: {$accion} - Usuario: {$_SESSION['email']}", 'info');
    }

    /**
     * Verifica si el usuario puede acceder a un recurso específico
     *
     * @param string $recurso Recurso a verificar
     * @param mixed $id ID del recurso (opcional)
     * @return bool True si tiene acceso
     */
    public static function verificarAccesoRecurso($recurso, $id = null) {
        self::requerirAutenticacion();

        switch ($recurso) {
            case 'viajes':
                // Admin puede ver todos, conductor solo los suyos, pasajero solo disponibles
                if (self::esAdministrador()) {
                    return true;
                } elseif (self::esConductor()) {
                    // Verificar que el viaje pertenezca al conductor
                    if ($id) {
                        $bd = BaseDatos::obtenerInstancia();
                        $sql = "SELECT id FROM viajes WHERE id = ? AND conductor_id = ?";
                        $viaje = $bd->obtenerUno($sql, [$id, $_SESSION['id_usuario']]);
                        return (bool) $viaje;
                    }
                    return true;
                } elseif (self::esPasajero()) {
                    // Pasajeros pueden ver viajes disponibles
                    return true;
                }
                break;

            case 'reservas':
                // Admin puede ver todas, conductor solo las de sus viajes, pasajero solo las suyas
                if (self::esAdministrador()) {
                    return true;
                } elseif (self::esConductor()) {
                    if ($id) {
                        $bd = BaseDatos::obtenerInstancia();
                        $sql = "SELECT r.id FROM reservas r
                                INNER JOIN viajes v ON r.viaje_id = v.id
                                WHERE r.id = ? AND v.conductor_id = ?";
                        $reserva = $bd->obtenerUno($sql, [$id, $_SESSION['id_usuario']]);
                        return (bool) $reserva;
                    }
                    return true;
                } elseif (self::esPasajero()) {
                    if ($id) {
                        $bd = BaseDatos::obtenerInstancia();
                        $sql = "SELECT id FROM reservas WHERE id = ? AND pasajero_id = ?";
                        $reserva = $bd->obtenerUno($sql, [$id, $_SESSION['id_usuario']]);
                        return (bool) $reserva;
                    }
                    return true;
                }
                break;

            case 'usuarios':
                // Solo admin puede gestionar usuarios
                return self::esAdministrador();

            default:
                return false;
        }

        return false;
    }
}