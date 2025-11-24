<?php
/**
 * ConectaRuta - Configuración Global Completa
 */

// Cargar variables de entorno
require_once __DIR__ . '/env.php';

// ========================================
// DETECCIÓN AUTOMÁTICA DE ENTORNO
// ========================================
function estaEnCloudRun() {
    return (
        isset($_SERVER['K_SERVICE']) ||
        isset($_ENV['K_SERVICE']) ||
        (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'run.app') !== false) ||
        (getenv('APP_ENV') === 'production')
    );
}

$enCloudRun = estaEnCloudRun();

// ========================================
// CONFIGURACIÓN DE BASE DE DATOS
// ========================================
if ($enCloudRun) {
    // PRODUCCIÓN - Cloud Run con Cloud SQL
    // Priorizar Unix Socket, fallback a IP directa
    $socket = EnvLoader::obtener('CLOUD_SQL_INSTANCE', '/cloudsql/conectaruta-478202:us-central1:jeiver12');

    define('BD_SERVIDOR', $socket ? $socket : EnvLoader::obtener('DB_HOST_PROD', '104.154.203.128'));
    define('BD_SOCKET', $socket);
    define('ENTORNO', 'produccion');
    define('URL_APP', EnvLoader::obtener('APP_URL_PROD', 'https://conectaruta-1039213994172.us-central1.run.app'));
    define('BD_USUARIO', EnvLoader::obtener('DB_USER_PROD', 'jeiver12'));
    define('BD_CONTRASENA', EnvLoader::obtener('DB_PASSWORD_PROD', 'Jeiver123-'));
    define('BD_PUERTO', EnvLoader::obtener('DB_PORT_PROD', '3306'));
} else {
    // DESARROLLO - Local XAMPP
    define('BD_SERVIDOR', EnvLoader::obtener('DB_HOST', 'localhost'));
    define('BD_SOCKET', null);
    define('ENTORNO', EnvLoader::obtener('APP_ENV', 'development'));
    define('URL_APP', EnvLoader::obtener('APP_URL', 'http://localhost/conectaruta'));
    define('BD_USUARIO', EnvLoader::obtener('DB_USER', 'root'));
    define('BD_CONTRASENA', EnvLoader::obtener('DB_PASSWORD', ''));
    define('BD_PUERTO', EnvLoader::obtener('DB_PORT', '3306'));
}

define('NOMBRE_APP', EnvLoader::obtener('APP_NAME', 'ConectaRuta'));
// Usa DB_NAME_PROD en Cloud Run; DB_NAME en local como fallback
if ($enCloudRun) {
    define('BD_NOMBRE', EnvLoader::obtener('DB_NAME_PROD', EnvLoader::obtener('DB_NAME', 'conectaruta')));
} else {
    define('BD_NOMBRE', EnvLoader::obtener('DB_NAME', 'conectaruta'));
}
define('BD_PASSWORD', BD_CONTRASENA); // Alias
define('BD_CHARSET', EnvLoader::obtener('DB_CHARSET', 'utf8mb4'));

// ========================================
// CONFIGURACIÓN DE SESIONES
// ========================================
if (!headers_sent()) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_lifetime', 0);
    ini_set('session.cookie_secure', $enCloudRun ? 1 : 0);
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// ========================================
// ZONA HORARIA
// ========================================
date_default_timezone_set('America/Bogota');

// ========================================
// MANEJO DE ERRORES
// ========================================
if (ENTORNO === 'desarrollo') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ========================================
// RUTAS DE DIRECTORIOS
// ========================================
define('RUTA_RAIZ', dirname(__DIR__));
define('RUTA_SUBIDAS', RUTA_RAIZ . '/08_publico/subidas/');
define('URL_SUBIDAS', URL_APP . '/08_publico/subidas/');
define('RUTA_REGISTROS', RUTA_RAIZ . '/09_registros/');
define('COOKIE_RECORDAR_DURACION', 30 * 24 * 60 * 60);

// Crear carpetas si no existen
if (!is_dir(RUTA_SUBIDAS)) @mkdir(RUTA_SUBIDAS, 0755, true);
if (!is_dir(RUTA_SUBIDAS . 'perfiles')) @mkdir(RUTA_SUBIDAS . 'perfiles', 0755, true);
if (!is_dir(RUTA_SUBIDAS . 'general')) @mkdir(RUTA_SUBIDAS . 'general', 0755, true);
if (!is_dir(RUTA_REGISTROS)) {
    @mkdir(RUTA_REGISTROS, 0755, true);
    // Crear archivo de log si no existe
    $logFile = RUTA_REGISTROS . 'aplicacion.log';
    if (!file_exists($logFile)) {
        @touch($logFile);
    }
}

// ========================================
// GOOGLE MAPS API
// ========================================
define('GOOGLE_MAPS_API_KEY', 'AIzaSyDZUTDdhYwo8LvKFmkwjrIRew-WhuTHsds');
define('GOOGLE_MAPS_API_URL', 'https://maps.googleapis.com/maps/api/js');
define('GOOGLE_MAPS_GEOCODING_URL', 'https://maps.googleapis.com/maps/api/geocode/json');
define('GOOGLE_MAPS_DIRECTIONS_URL', 'https://maps.googleapis.com/maps/api/directions/json');
define('GOOGLE_MAPS_PLACES_URL', 'https://maps.googleapis.com/maps/api/place/autocomplete/json');

// ========================================
// GOOGLE OAUTH 
// ========================================
define('GOOGLE_ID_CLIENTE', EnvLoader::obtener('GOOGLE_CLIENT_ID', '1039213994172-8mg41hmnle38hvt3j6vhj45ae3v7bvpq.apps.googleusercontent.com'));
define('GOOGLE_SECRETO_CLIENTE', EnvLoader::obtener('GOOGLE_CLIENT_SECRET', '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'));
// Usar la ruta amigable /callback-google para que coincida con la URI autorizada en Google
define('GOOGLE_URI_REDIRECCION', EnvLoader::obtener('GOOGLE_REDIRECT_URI', URL_APP . '/callback-google'));

// ========================================
// CLASE DE BASE DE DATOS
// ========================================
class BaseDatos {
    private static $instancia = null;
    private $conexion;

    private function __construct() {
        try {
            $dsn = $this->construirDSN();

            $opciones = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 30,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . BD_CHARSET,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false
            ];

            // En producción con socket, usar conexión persistente
            if (ENTORNO === 'produccion' && defined('BD_SOCKET') && BD_SOCKET !== null) {
                $opciones[PDO::ATTR_PERSISTENT] = true;
            }

            $this->conexion = new PDO($dsn, BD_USUARIO, BD_CONTRASENA, $opciones);

            // Configuración adicional de seguridad
            $this->conexion->exec("SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
            $this->conexion->exec("SET time_zone = '-05:00'"); // Zona horaria Colombia

        } catch (PDOException $e) {
            if (function_exists('registrarLog')) {
                registrarLog("Error de conexión BD: " . $e->getMessage(), 'error');
            }

            // En producción, intentar fallback si el socket falla
            if (ENTORNO === 'produccion' && defined('BD_SOCKET') && BD_SOCKET !== null) {
                try {
                    $this->conexionFallback();
                    return;
                } catch (PDOException $fallbackError) {
                    registrarLog("Fallback de conexión fallido: " . $fallbackError->getMessage(), 'error');
                }
            }

            if (ENTORNO === 'development') {
                die("Error de conexión (Desarrollo): " . $e->getMessage() .
                    "<br><small>DSN: " . $this->construirDSN() . "</small>");
            } else {
                die("Error de conexión a la base de datos. Por favor, inténtelo más tarde.");
            }
        }
    }

    private function construirDSN() {
        if (defined('BD_SOCKET') && BD_SOCKET !== null) {
            // Cloud Run con Unix Socket (preferido)
            return "mysql:unix_socket=" . BD_SOCKET . ";dbname=" . BD_NOMBRE . ";charset=" . BD_CHARSET;
        } else {
            // Conexión TCP normal (local o fallback producción)
            $host = defined('BD_SERVIDOR') ? BD_SERVIDOR : 'localhost';
            $port = defined('BD_PUERTO') ? BD_PUERTO : '3306';
            return "mysql:host=" . $host . ";port=" . $port . ";dbname=" . BD_NOMBRE . ";charset=" . BD_CHARSET;
        }
    }

    private function conexionFallback() {
        // Fallback a conexión directa por IP si el socket falla
        $hostDirecto = EnvLoader::obtener('DB_HOST_PROD', '104.154.203.128');
        $puerto = defined('BD_PUERTO') ? BD_PUERTO : '3306';
        $dsn = "mysql:host=" . $hostDirecto . ";port=" . $puerto . ";dbname=" . BD_NOMBRE . ";charset=" . BD_CHARSET;

        $opciones = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 30,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . BD_CHARSET,
        ];

        $this->conexion = new PDO($dsn, BD_USUARIO, BD_CONTRASENA, $opciones);

        registrarLog("Conexión fallback exitosa vía IP directa: " . $hostDirecto, 'info');
    }

    public static function obtenerInstancia() {
        if (self::$instancia === null) {
            self::$instancia = new self();
        }
        return self::$instancia;
    }

    public function obtenerConexion() {
        return $this->conexion;
    }

    public function ejecutar($sql, $parametros = []) {
        try {
            $stmt = $this->conexion->prepare($sql);
            $stmt->execute($parametros);
            return $stmt;
        } catch (PDOException $e) {
            registrarLog("Error SQL: " . $e->getMessage() . " | SQL: " . $sql, 'error');
            if (ENTORNO === 'desarrollo') {
                die("Error en consulta: " . $e->getMessage());
            }
            return false;
        }
    }

    public function obtenerUno($sql, $parametros = []) {
        $stmt = $this->ejecutar($sql, $parametros);
        return $stmt ? $stmt->fetch() : false;
    }

    public function obtenerTodos($sql, $parametros = []) {
        $stmt = $this->ejecutar($sql, $parametros);
        return $stmt ? $stmt->fetchAll() : [];
    }

    public function ultimoId() {
        return $this->conexion->lastInsertId();
    }

    public function contarFilas($sql, $parametros = []) {
        $stmt = $this->ejecutar($sql, $parametros);
        return $stmt ? $stmt->rowCount() : 0;
    }

    public function diagnosticarConexion() {
        $info = [
            'entorno' => ENTORNO,
            'conectado' => $this->conexion !== null,
            'configuracion' => [
                'servidor' => defined('BD_SERVIDOR') ? BD_SERVIDOR : 'no definido',
                'base_datos' => defined('BD_NOMBRE') ? BD_NOMBRE : 'no definido',
                'usuario' => defined('BD_USUARIO') ? BD_USUARIO : 'no definido',
                'socket' => defined('BD_SOCKET') ? BD_SOCKET : 'no definido',
                'puerto' => defined('BD_PUERTO') ? BD_PUERTO : 'no definido',
                'charset' => defined('BD_CHARSET') ? BD_CHARSET : 'no definido'
            ],
            'dsn' => $this->construirDSN()
        ];

        if ($this->conexion) {
            try {
                // Consulta separada para evitar problemas de sintaxis
                $stmt1 = $this->conexion->query("SELECT VERSION() as version");
                $version = $stmt1->fetch();

                $stmt2 = $this->conexion->query("SELECT DATABASE() as database");
                $database = $stmt2->fetch();

                $info['mysql'] = [
                    'version' => $version['version'],
                    'database' => $database['database']
                ];
            } catch (Exception $e) {
                $info['mysql_error'] = $e->getMessage();
            }
        }

        return $info;
    }
}

// ========================================
// FUNCIONES AUXILIARES
// ========================================

/**
 * Registrar log
 */
function registrarLog($mensaje, $tipo = 'info') {
    $archivo = RUTA_REGISTROS . 'aplicacion.log';
    $fecha = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';

    // Normalizar tipos de log
    $tipos_validos = ['info', 'warning', 'error', 'critical'];
    $tipo = in_array($tipo, $tipos_validos) ? $tipo : 'info';

    $linea = "[$fecha] [$tipo] [IP: $ip] $mensaje" . PHP_EOL;
    @file_put_contents($archivo, $linea, FILE_APPEND);

    // En producción, errores críticos también se registran como error de PHP
    if ($tipo === 'critical' && ENTORNO === 'produccion') {
        error_log("CRITICAL: $mensaje");
    }
}

/**
 * Limpiar datos
 */
function limpiar($dato) {
    if (is_array($dato)) {
        return array_map('limpiar', $dato);
    }
    $dato = trim($dato);
    $dato = stripslashes($dato);
    $dato = htmlspecialchars($dato, ENT_QUOTES, 'UTF-8');
    return $dato;
}

/**
 * Verificaciones de sesión
 */
function estaLogueado() {
    return isset($_SESSION['id_usuario']) && !empty($_SESSION['id_usuario']);
}

function esConductor() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'conductor';
}

function esAdmin() {
    return isset($_SESSION['tipo_usuario']) && 
           ($_SESSION['tipo_usuario'] === 'admin' || $_SESSION['tipo_usuario'] === 'administrador');
}

function esPasajero() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'pasajero';
}

function obtenerUsuarioActual() {
    if (!estaLogueado()) return null;
    $bd = BaseDatos::obtenerInstancia();
    $sql = "SELECT * FROM usuarios WHERE id = ? AND estado != 'eliminado'";
    return $bd->obtenerUno($sql, [$_SESSION['id_usuario']]);
}

function obtenerTipoUsuario() {
    if (!estaLogueado()) return null;
    return $_SESSION['tipo_usuario'] ?? null;
}

/**
 * Redirecciones
 */
function redirigirAPanelCorrecto() {
    if (!estaLogueado()) {
        header('Location: ' . URL_APP . '/login');
        exit;
    }

    // DEBUG: Registrar en log a dónde intenta redirigir
    $tipoUsuario = $_SESSION['tipo_usuario'] ?? 'desconocido';
    $rolUsuario = $_SESSION['es_admin'] ? 'admin_especial' : $tipoUsuario;
    registrarLog("REDIRECCIÓN - Tipo usuario: $tipoUsuario, Rol: $rolUsuario, es_admin: " . ($_SESSION['es_admin'] ?? 'no'), 'info');

    if (esAdmin()) {
        header('Location: ' . URL_APP . '/administrador/panel');
    } elseif (esConductor()) {
        header('Location: ' . URL_APP . '/conductor/panel');
    } else {
        header('Location: ' . URL_APP . '/pasajero/panel');
    }
    exit;
}

function verificarAcceso($rolRequerido) {
    if (!estaLogueado()) {
        header('Location: ' . URL_APP . '/login');
        exit;
    }
    
    $tieneAcceso = false;
    switch ($rolRequerido) {
        case 'admin':
        case 'administrador':
            $tieneAcceso = esAdmin();
            break;
        case 'conductor':
            $tieneAcceso = esConductor();
            break;
        case 'pasajero':
            $tieneAcceso = esPasajero();
            break;
    }
    
    if (!$tieneAcceso) {
        redirigirAPanelCorrecto();
    }
}

function redirigir($url) {
    if (ENTORNO === 'produccion') {
        registrarLog("REDIRECT DEBUG: URL recibida = " . $url, 'info');
        registrarLog("REDIRECT DEBUG: URL_APP = " . URL_APP, 'info');
    }

    if (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0) {
        header("Location: " . $url);
        exit;
    }

    if (strpos($url, '/') === 0) {
        $urlParts = parse_url(URL_APP);
        $basePath = isset($urlParts['path']) ? $urlParts['path'] : '';
        $finalUrl = $basePath . $url;

        if (ENTORNO === 'produccion') {
            registrarLog("REDIRECT DEBUG: basePath = " . $basePath, 'info');
            registrarLog("REDIRECT DEBUG: finalUrl = " . $finalUrl, 'info');
        }

        header("Location: " . $finalUrl);
        exit;
    }

    $finalUrl = URL_APP . '/' . ltrim($url, '/');

    if (ENTORNO === 'produccion') {
        registrarLog("REDIRECT DEBUG: finalUrl (relative) = " . $finalUrl, 'info');
    }

    header("Location: " . $finalUrl);
    exit;
}

/**
 * Utilidades
 */
function formatearPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}

function respuestaJSON($datos, $codigoHttp = 200) {
    http_response_code($codigoHttp);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function generarTokenCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verificarTokenCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function mostrarAlerta($mensaje, $tipo = 'info') {
    $clases = [
        'exito' => 'alert-success',
        'error' => 'alert-danger',
        'advertencia' => 'alert-warning',
        'info' => 'alert-info'
    ];
    $clase = $clases[$tipo] ?? 'alert-info';
    return '<div class="alert ' . $clase . ' alert-dismissible fade show" role="alert">'
        . htmlspecialchars($mensaje)
        . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>'
        . '</div>';
}

function esEmailValido($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function esTelefonoValido($telefono) {
    return preg_match('/^3\d{9}$/', $telefono);
}

function subirArchivo($archivo, $carpeta = 'general') {
    if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'pdf'];
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, $extensionesPermitidas)) {
        return false;
    }

    $nombreArchivo = uniqid() . '_' . time() . '.' . $extension;
    $rutaCarpeta = RUTA_SUBIDAS . $carpeta . '/';
    
    if (!is_dir($rutaCarpeta)) {
        mkdir($rutaCarpeta, 0755, true);
    }

    $rutaCompleta = $rutaCarpeta . $nombreArchivo;

    if (move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
        return $carpeta . '/' . $nombreArchivo;
    }

    return false;
}

/**
 * Tokens de recordar sesión
 */
function crearTokenRecordar($usuarioId) {
    try {
        $bd = BaseDatos::obtenerInstancia();
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $fechaExpiracion = date('Y-m-d H:i:s', time() + COOKIE_RECORDAR_DURACION);
        
        $sql = "INSERT INTO tokens_recordar (usuario_id, token, fecha_expiracion) VALUES (?, ?, ?)";
        $bd->ejecutar($sql, [$usuarioId, $tokenHash, $fechaExpiracion]);
        
        setcookie(
            'recordar_token',
            $token,
            time() + COOKIE_RECORDAR_DURACION,
            '/',
            '',
            ENTORNO === 'produccion',
            true
        );
        
        registrarLog("Token de recordar creado para usuario ID: $usuarioId", 'info');
        return true;
    } catch (Exception $e) {
        registrarLog("Error al crear token: " . $e->getMessage(), 'error');
        return false;
    }
}

function verificarTokenRecordar() {
    if (!isset($_COOKIE['recordar_token'])) {
        return false;
    }
    
    try {
        $bd = BaseDatos::obtenerInstancia();
        $token = $_COOKIE['recordar_token'];
        $tokenHash = hash('sha256', $token);
        
        $sql = "SELECT t.*, u.* FROM tokens_recordar t
                INNER JOIN usuarios u ON t.usuario_id = u.id
                WHERE t.token = ? AND t.fecha_expiracion > NOW() AND u.estado = 'activo'";
        
        $resultado = $bd->obtenerUno($sql, [$tokenHash]);
        
        if ($resultado) {
            $_SESSION['id_usuario'] = $resultado['usuario_id'];
            $_SESSION['email'] = $resultado['email'];
            $_SESSION['nombre'] = $resultado['nombre'];
            $_SESSION['tipo_usuario'] = $resultado['tipo_usuario'];
            
            registrarLog("Sesión restaurada para usuario ID: " . $resultado['usuario_id'], 'info');
            return true;
        }
        
        return false;
    } catch (Exception $e) {
        registrarLog("Error al verificar token: " . $e->getMessage(), 'error');
        return false;
    }
}

function limpiarTokensExpirados() {
    try {
        $bd = BaseDatos::obtenerInstancia();
        $sql = "DELETE FROM tokens_recordar WHERE fecha_expiracion < NOW()";
        $stmt = $bd->ejecutar($sql);
        $eliminados = $stmt->rowCount();
        
        if ($eliminados > 0) {
            registrarLog("Tokens expirados eliminados: $eliminados", 'info');
        }
        
        return $eliminados;
    } catch (Exception $e) {
        registrarLog("Error al limpiar tokens: " . $e->getMessage(), 'error');
        return 0;
    }
}

/**
 * Formato de fechas
 */
function formatearFecha($fecha, $formato = 'completo') {
    $timestamp = strtotime($fecha);
    
    switch ($formato) {
        case 'corto':
            return date('d/m/Y', $timestamp);
        case 'medio':
            return date('d/m/Y H:i', $timestamp);
        case 'completo':
        default:
            return date('d/m/Y H:i:s', $timestamp);
    }
}

function tiempoTranscurrido($fecha) {
    $timestamp = strtotime($fecha);
    $diferencia = time() - $timestamp;
    
    if ($diferencia < 60) {
        return 'Hace unos segundos';
    } elseif ($diferencia < 3600) {
        $minutos = floor($diferencia / 60);
        return "Hace $minutos " . ($minutos == 1 ? 'minuto' : 'minutos');
    } elseif ($diferencia < 86400) {
        $horas = floor($diferencia / 3600);
        return "Hace $horas " . ($horas == 1 ? 'hora' : 'horas');
    } elseif ($diferencia < 604800) {
        $dias = floor($diferencia / 86400);
        return "Hace $dias " . ($dias == 1 ? 'día' : 'días');
    } else {
        return formatearFecha($fecha, 'corto');
    }
}

// ========================================
// AUTO-EJECUTAR AL CARGAR
// ========================================
if (!estaLogueado() && isset($_COOKIE['recordar_token'])) {
    verificarTokenRecordar();
}

if (rand(1, 100) === 1) {
    limpiarTokensExpirados();
}

// ========================================
// FUNCIÓN DE DIAGNÓSTICO (PARA DEBUG)
// ========================================
function diagnosticarConexionBD() {
    if (ENTORNO === 'development' || (isset($_GET['debug']) && $_GET['debug'] === 'conexion')) {
        $bd = BaseDatos::obtenerInstancia();
        $diagnostico = $bd->diagnosticarConexion();

        echo "<div style='background: #f0f0f0; padding: 15px; margin: 10px; border: 1px solid #ccc; font-family: monospace;'>";
        echo "<h3>🔍 Diagnóstico de Conexión a Base de Datos</h3>";
        echo "<strong>Entorno:</strong> " . $diagnostico['entorno'] . "<br>";
        echo "<strong>Conectado:</strong> " . ($diagnostico['conectado'] ? '✅ Sí' : '❌ No') . "<br>";
        echo "<strong>DSN:</strong> " . htmlspecialchars($diagnostico['dsn']) . "<br><br>";

        echo "<h4>⚙️ Configuración:</h4>";
        foreach ($diagnostico['configuracion'] as $clave => $valor) {
            $valorMostrar = ($clave === 'contraseña' || $clave === 'password') ? '***' : $valor;
            echo "<strong>" . ucfirst($clave) . ":</strong> " . htmlspecialchars($valorMostrar) . "<br>";
        }

        if (isset($diagnostico['mysql'])) {
            echo "<br><h4>🐳 MySQL:</h4>";
            echo "<strong>Versión:</strong> " . $diagnostico['mysql']['version'] . "<br>";
            echo "<strong>Base de datos:</strong> " . $diagnostico['mysql']['database'] . "<br>";
        }

        if (isset($diagnostico['mysql_error'])) {
            echo "<br><h4>❌ Error MySQL:</h4>";
            echo "<span style='color: red;'>" . htmlspecialchars($diagnostico['mysql_error']) . "</span>";
        }

        echo "</div>";
    }
}

// Auto-diagnóstico si se solicita
if (isset($_GET['debug']) && $_GET['debug'] === 'conexion') {
    diagnosticarConexionBD();
    exit;
}
