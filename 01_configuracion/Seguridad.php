<?php
/**
 * Clase de Seguridad - ConectaRuta
 *
 * Proporciona métodos estáticos para protección CSRF,
 * validación de entradas, sanitización y otras medidas de seguridad
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
class Seguridad {

    /**
     * Genera o devuelve un token CSRF válido
     *
     * @return string Token CSRF de 64 caracteres
     */
    public static function generarTokenCSRF() {
        $tokenLifetime = EnvLoader::obtener('CSRF_TOKEN_LIFETIME', 3600);

        if (!isset($_SESSION['csrf_token']) ||
            !isset($_SESSION['csrf_token_time']) ||
            (time() - $_SESSION['csrf_token_time']) > $tokenLifetime) {

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();

            registrarLog("Nuevo token CSRF generado", 'security');
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Verifica si un token CSRF es válido
     *
     * @param string $token Token a verificar
     * @return bool True si el token es válido
     */
    public static function verificarTokenCSRF($token) {
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            registrarLog("Intento de verificación CSRF sin token en sesión", 'warning');
            return false;
        }

        $tokenLifetime = EnvLoader::obtener('CSRF_TOKEN_LIFETIME', 3600);

        // Verificar expiración
        if ((time() - $_SESSION['csrf_token_time']) > $tokenLifetime) {
            registrarLog("Token CSRF expirado", 'warning');
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
            return false;
        }

        // Verificar coincidencia
        if (hash_equals($_SESSION['csrf_token'], $token)) {
            return true;
        }

        registrarLog("Token CSRF inválido detectado", 'warning');
        return false;
    }

    /**
     * Genera campo HTML oculto para CSRF
     *
     * @return string HTML del campo oculto
     */
    public static function campoCSRF() {
        $token = self::generarTokenCSRF();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Valida y sanitiza una entrada de texto
     *
     * @param string $input Entrada a validar
     * @param array $options Opciones de validación
     * @return string|false Entrada sanitizada o false si es inválida
     */
    public static function validarEntrada($input, $options = []) {
        if (!is_string($input)) {
            return false;
        }

        $defaults = [
            'max_length' => 1000,
            'min_length' => 1,
            'allow_html' => false,
            'allow_empty' => false,
            'pattern' => null
        ];

        $options = array_merge($defaults, $options);

        // Eliminar espacios en blanco
        $input = trim($input);

        // Verificar si se permite vacío
        if (empty($input) && !$options['allow_empty']) {
            return false;
        }

        // Verificar longitud
        if (strlen($input) < $options['min_length'] || strlen($input) > $options['max_length']) {
            return false;
        }

        // Verificar patrón si existe
        if ($options['pattern'] && !preg_match($options['pattern'], $input)) {
            return false;
        }

        // Sanitizar según configuración
        if ($options['allow_html']) {
            return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        } else {
            return htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8');
        }
    }

    /**
     * Valida un email con formato seguro
     *
     * @param string $email Email a validar
     * @return string|false Email sanitizado o false si es inválido
     */
    public static function validarEmail($email) {
        if (!is_string($email)) {
            return false;
        }

        $email = trim(strtolower($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Validación adicional para seguridad
        if (strlen($email) > 254 || !preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
            return false;
        }

        return $email;
    }

    /**
     * Valida un número de teléfono colombiano
     *
     * @param string $telefono Teléfono a validar
     * @return string|false Teléfono sanitizado o false si es inválido
     */
    public static function validarTelefono($telefono) {
        if (!is_string($telefono)) {
            return false;
        }

        // Eliminar caracteres no numéricos
        $telefono = preg_replace('/[^0-9]/', '', $telefono);

        // Validar formato colombiano (10 dígitos empezando con 3)
        if (!preg_match('/^3\d{9}$/', $telefono)) {
            return false;
        }

        return $telefono;
    }

    /**
     * Valida una contraseña según política de seguridad
     *
     * @param string $password Contraseña a validar
     * @return array Resultado de validación
     */
    public static function validarPassword($password) {
        $result = [
            'valid' => false,
            'errors' => []
        ];

        if (!is_string($password)) {
            $result['errors'][] = 'La contraseña debe ser una cadena de texto';
            return $result;
        }

        if (strlen($password) < 8) {
            $result['errors'][] = 'La contraseña debe tener al menos 8 caracteres';
        }

        if (strlen($password) > 128) {
            $result['errors'][] = 'La contraseña no puede exceder 128 caracteres';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $result['errors'][] = 'La contraseña debe contener al menos una letra mayúscula';
        }

        if (!preg_match('/[a-z]/', $password)) {
            $result['errors'][] = 'La contraseña debe contener al menos una letra minúscula';
        }

        if (!preg_match('/[0-9]/', $password)) {
            $result['errors'][] = 'La contraseña debe contener al menos un número';
        }

        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $result['errors'][] = 'La contraseña debe contener al menos un carácter especial';
        }

        $result['valid'] = empty($result['errors']);
        return $result;
    }

    /**
     * Genera un hash seguro para contraseñas
     *
     * @param string $password Contraseña en texto plano
     * @return string Hash de la contraseña
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }

    /**
     * Verifica una contraseña contra su hash
     *
     * @param string $password Contraseña en texto plano
     * @param string $hash Hash almacenado
     * @return bool True si la contraseña es correcta
     */
    public static function verificarPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Limpia y valida un ID numérico
     *
     * @param mixed $id ID a validar
     * @return int|false ID válido o false
     */
    public static function validarId($id) {
        if (!is_numeric($id) || $id <= 0) {
            return false;
        }

        return (int) $id;
    }

    /**
     * Genera un token aleatorio seguro
     *
     * @param int $length Longitud del token
     * @return string Token generado
     */
    public static function generarTokenSeguro($length = 32) {
        return bin2hex(random_bytes($length));
    }

    /**
     * Implementa rate limiting para prevenir ataques de fuerza bruta
     *
     * @param string $key Clave única para el rate limiting
     * @param int $maxAttempts Máximo de intentos permitidos
     * @param int $timeWindow Ventana de tiempo en segundos
     * @return bool True si se permite el intento
     */
    public static function rateLimit($key, $maxAttempts = 5, $timeWindow = 900) {
        $cacheKey = "rate_limit_{$key}";

        if (!isset($_SESSION[$cacheKey])) {
            $_SESSION[$cacheKey] = [
                'attempts' => 0,
                'first_attempt' => time()
            ];
        }

        $data = $_SESSION[$cacheKey];

        // Reiniciar contador si la ventana de tiempo expiró
        if (time() - $data['first_attempt'] > $timeWindow) {
            $_SESSION[$cacheKey] = [
                'attempts' => 1,
                'first_attempt' => time()
            ];
            return true;
        }

        // Verificar si se excedió el límite
        if ($data['attempts'] >= $maxAttempts) {
            registrarLog("Rate limit excedido para clave: {$key}", 'warning');
            return false;
        }

        // Incrementar contador
        $_SESSION[$cacheKey]['attempts']++;

        return true;
    }
}