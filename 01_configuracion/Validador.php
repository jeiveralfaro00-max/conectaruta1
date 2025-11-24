<?php
/**
 * Clase de Validación - ConectaRuta
 *
 * Proporciona métodos estáticos para validar diferentes tipos de datos
 * de entrada del usuario con mensajes de error en español
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */
class Validador {

    /**
     * Valida un nombre completo
     *
     * @param string $nombre Nombre a validar
     * @param array $opciones Opciones de validación
     * @return array Resultado de validación
     */
    public static function validarNombre($nombre, $opciones = []) {
        $resultado = [
            'valido' => false,
            'valor' => null,
            'errores' => []
        ];

        $defaults = [
            'requerido' => true,
            'min_longitud' => 3,
            'max_longitud' => 100,
            'permitir_espacios' => true
        ];

        $opciones = array_merge($defaults, $opciones);

        // Validar que sea string
        if (!is_string($nombre)) {
            $resultado['errores'][] = 'El nombre debe ser texto';
            return $resultado;
        }

        // Limpiar y asignar valor
        $nombreLimpio = trim($nombre);
        $resultado['valor'] = $nombreLimpio;

        // Validar requerido
        if ($opciones['requerido'] && empty($nombreLimpio)) {
            $resultado['errores'][] = 'El nombre es requerido';
            return $resultado;
        }

        // Validar longitud mínima
        if (strlen($nombreLimpio) < $opciones['min_longitud']) {
            $resultado['errores'][] = "El nombre debe tener al menos {$opciones['min_longitud']} caracteres";
        }

        // Validar longitud máxima
        if (strlen($nombreLimpio) > $opciones['max_longitud']) {
            $resultado['errores'][] = "El nombre no puede exceder {$opciones['max_longitud']} caracteres";
        }

        // Validar caracteres permitidos
        if (!$opciones['permitir_espacios'] && preg_match('/\s/', $nombreLimpio)) {
            $resultado['errores'][] = 'El nombre no puede contener espacios';
        }

        // Validar formato (solo letras, espacios y caracteres comunes)
        if (!preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s\-\.\']+$/', $nombreLimpio)) {
            $resultado['errores'][] = 'El nombre contiene caracteres inválidos';
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida un email
     *
     * @param string $email Email a validar
     * @param array $opciones Opciones de validación
     * @return array Resultado de validación
     */
    public static function validarEmail($email, $opciones = []) {
        $resultado = [
            'valido' => false,
            'valor' => null,
            'errores' => []
        ];

        $defaults = [
            'requerido' => true,
            'max_longitud' => 254
        ];

        $opciones = array_merge($defaults, $opciones);

        // Validar que sea string
        if (!is_string($email)) {
            $resultado['errores'][] = 'El email debe ser texto';
            return $resultado;
        }

        // Limpiar y asignar valor
        $emailLimpio = strtolower(trim($email));
        $resultado['valor'] = $emailLimpio;

        // Validar requerido
        if ($opciones['requerido'] && empty($emailLimpio)) {
            $resultado['errores'][] = 'El email es requerido';
            return $resultado;
        }

        // Validar longitud máxima
        if (strlen($emailLimpio) > $opciones['max_longitud']) {
            $resultado['errores'][] = "El email no puede exceder {$opciones['max_longitud']} caracteres";
        }

        // Validar formato con filter_var
        if (!filter_var($emailLimpio, FILTER_VALIDATE_EMAIL)) {
            $resultado['errores'][] = 'El formato del email no es válido';
            return $resultado;
        }

        // Validaciones adicionales
        if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $emailLimpio)) {
            $resultado['errores'][] = 'El email contiene caracteres inválidos';
        }

        // Validar dominios comunes problemáticos
        $dominiosProhibidos = ['tempmail.org', '10minutemail.com'];
        $dominio = substr(strrchr($emailLimpio, '@'), 1);
        if (in_array($dominio, $dominiosProhibidos)) {
            $resultado['errores'][] = 'No se permiten emails temporales';
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida un teléfono colombiano
     *
     * @param string $telefono Teléfono a validar
     * @param array $opciones Opciones de validación
     * @return array Resultado de validación
     */
    public static function validarTelefono($telefono, $opciones = []) {
        $resultado = [
            'valido' => false,
            'valor' => null,
            'errores' => []
        ];

        $defaults = [
            'requerido' => false,
            'formato' => 'colombiano'
        ];

        $opciones = array_merge($defaults, $opciones);

        // Validar que sea string
        if (!is_string($telefono)) {
            $resultado['errores'][] = 'El teléfono debe ser texto';
            return $resultado;
        }

        // Limpiar y asignar valor
        $telefonoLimpio = preg_replace('/[^0-9]/', '', trim($telefono));
        $resultado['valor'] = $telefonoLimpio;

        // Validar requerido
        if ($opciones['requerido'] && empty($telefonoLimpio)) {
            $resultado['errores'][] = 'El teléfono es requerido';
            return $resultado;
        }

        // Si no es requerido y está vacío, es válido
        if (!$opciones['requerido'] && empty($telefonoLimpio)) {
            $resultado['valido'] = true;
            return $resultado;
        }

        // Validar formato colombiano
        if ($opciones['formato'] === 'colombiano') {
            if (!preg_match('/^3\d{9}$/', $telefonoLimpio)) {
                $resultado['errores'][] = 'El teléfono debe empezar con 3 y tener 10 dígitos';
            }
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida una contraseña
     *
     * @param string $password Contraseña a validar
     * @param array $opciones Opciones de validación
     * @return array Resultado de validación
     */
    public static function validarPassword($password, $opciones = []) {
        $resultado = [
            'valido' => false,
            'valor' => null,
            'errores' => []
        ];

        $defaults = [
            'requerido' => true,
            'min_longitud' => 8,
            'max_longitud' => 128,
            'requerir_mayuscula' => true,
            'requerir_minuscula' => true,
            'requerir_numero' => true,
            'requerir_especial' => true
        ];

        $opciones = array_merge($defaults, $opciones);

        // Validar que sea string
        if (!is_string($password)) {
            $resultado['errores'][] = 'La contraseña debe ser texto';
            return $resultado;
        }

        $resultado['valor'] = $password;

        // Validar requerido
        if ($opciones['requerido'] && empty($password)) {
            $resultado['errores'][] = 'La contraseña es requerida';
            return $resultado;
        }

        // Validar longitud mínima
        if (strlen($password) < $opciones['min_longitud']) {
            $resultado['errores'][] = "La contraseña debe tener al menos {$opciones['min_longitud']} caracteres";
        }

        // Validar longitud máxima
        if (strlen($password) > $opciones['max_longitud']) {
            $resultado['errores'][] = "La contraseña no puede exceder {$opciones['max_longitud']} caracteres";
        }

        // Validar mayúscula
        if ($opciones['requerir_mayuscula'] && !preg_match('/[A-Z]/', $password)) {
            $resultado['errores'][] = 'La contraseña debe contener al menos una letra mayúscula';
        }

        // Validar minúscula
        if ($opciones['requerir_minuscula'] && !preg_match('/[a-z]/', $password)) {
            $resultado['errores'][] = 'La contraseña debe contener al menos una letra minúscula';
        }

        // Validar número
        if ($opciones['requerir_numero'] && !preg_match('/[0-9]/', $password)) {
            $resultado['errores'][] = 'La contraseña debe contener al menos un número';
        }

        // Validar carácter especial
        if ($opciones['requerir_especial'] && !preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $resultado['errores'][] = 'La contraseña debe contener al menos un carácter especial';
        }

        // Validar contraseñas comunes
        $passwordsComunes = ['password', '123456', 'qwerty', 'admin', 'conectaruta'];
        if (in_array(strtolower($password), $passwordsComunes)) {
            $resultado['errores'][] = 'La contraseña es muy común, por favor elija una más segura';
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida la confirmación de contraseña
     *
     * @param string $password Contraseña original
     * @param string $confirmacion Confirmación de contraseña
     * @return array Resultado de validación
     */
    public static function validarConfirmacionPassword($password, $confirmacion) {
        $resultado = [
            'valido' => false,
            'errores' => []
        ];

        if (empty($confirmacion)) {
            $resultado['errores'][] = 'Debe confirmar la contraseña';
        } elseif ($password !== $confirmacion) {
            $resultado['errores'][] = 'Las contraseñas no coinciden';
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida un número ID
     *
     * @param mixed $id ID a validar
     * @param array $opciones Opciones de validación
     * @return array Resultado de validación
     */
    public static function validarId($id, $opciones = []) {
        $resultado = [
            'valido' => false,
            'valor' => null,
            'errores' => []
        ];

        $defaults = [
            'requerido' => true,
            'min_valor' => 1,
            'max_valor' => 999999999
        ];

        $opciones = array_merge($defaults, $opciones);

        // Validar que sea numérico
        if (!is_numeric($id)) {
            $resultado['errores'][] = 'El ID debe ser un número';
            return $resultado;
        }

        $idNumerico = (int) $id;
        $resultado['valor'] = $idNumerico;

        // Validar requerido
        if ($opciones['requerido'] && empty($idNumerico)) {
            $resultado['errores'][] = 'El ID es requerido';
            return $resultado;
        }

        // Validar rango
        if ($idNumerico < $opciones['min_valor']) {
            $resultado['errores'][] = "El ID debe ser mayor o igual a {$opciones['min_valor']}";
        }

        if ($idNumerico > $opciones['max_valor']) {
            $resultado['errores'][] = "El ID debe ser menor o igual a {$opciones['max_valor']}";
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida un precio
     *
     * @param mixed $precio Precio a validar
     * @param array $opciones Opciones de validación
     * @return array Resultado de validación
     */
    public static function validarPrecio($precio, $opciones = []) {
        $resultado = [
            'valido' => false,
            'valor' => null,
            'errores' => []
        ];

        $defaults = [
            'requerido' => true,
            'min_valor' => 0,
            'max_valor' => 999999.99,
            'permitir_cero' => false
        ];

        $opciones = array_merge($defaults, $opciones);

        // Validar que sea numérico
        if (!is_numeric($precio)) {
            $resultado['errores'][] = 'El precio debe ser un número';
            return $resultado;
        }

        $precioNumerico = (float) $precio;
        $resultado['valor'] = $precioNumerico;

        // Validar requerido
        if ($opciones['requerido'] && $precio === '') {
            $resultado['errores'][] = 'El precio es requerido';
            return $resultado;
        }

        // Validar que no sea negativo
        if ($precioNumerico < 0) {
            $resultado['errores'][] = 'El precio no puede ser negativo';
        }

        // Validar mínimo
        if (!$opciones['permitir_cero'] && $precioNumerico < $opciones['min_valor']) {
            $resultado['errores'][] = "El precio debe ser mayor a {$opciones['min_valor']}";
        }

        // Validar máximo
        if ($precioNumerico > $opciones['max_valor']) {
            $resultado['errores'][] = "El precio no puede exceder {$opciones['max_valor']}";
        }

        // Validar decimales (máximo 2)
        if (round($precioNumerico, 2) != $precioNumerico) {
            $resultado['errores'][] = 'El precio no puede tener más de 2 decimales';
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida una fecha
     *
     * @param string $fecha Fecha a validar
     * @param array $opciones Opciones de validación
     * @return array Resultado de validación
     */
    public static function validarFecha($fecha, $opciones = []) {
        $resultado = [
            'valido' => false,
            'valor' => null,
            'errores' => []
        ];

        $defaults = [
            'requerido' => true,
            'formato' => 'Y-m-d H:i:s',
            'min_fecha' => null,
            'max_fecha' => null
        ];

        $opciones = array_merge($defaults, $opciones);

        // Validar que sea string
        if (!is_string($fecha)) {
            $resultado['errores'][] = 'La fecha debe ser texto';
            return $resultado;
        }

        $resultado['valor'] = trim($fecha);

        // Validar requerido
        if ($opciones['requerido'] && empty($resultado['valor'])) {
            $resultado['errores'][] = 'La fecha es requerida';
            return $resultado;
        }

        // Intentar crear objeto DateTime
        $fechaObj = DateTime::createFromFormat($opciones['formato'], $resultado['valor']);
        if (!$fechaObj) {
            $resultado['errores'][] = 'El formato de la fecha no es válido';
            return $resultado;
        }

        // Validar que la fecha sea real
        if ($fechaObj->format($opciones['formato']) !== $resultado['valor']) {
            $resultado['errores'][] = 'La fecha ingresada no es válida';
            return $resultado;
        }

        // Validar fecha mínima
        if ($opciones['min_fecha']) {
            $fechaMinima = new DateTime($opciones['min_fecha']);
            if ($fechaObj < $fechaMinima) {
                $resultado['errores'][] = "La fecha debe ser posterior a {$opciones['min_fecha']}";
            }
        }

        // Validar fecha máxima
        if ($opciones['max_fecha']) {
            $fechaMaxima = new DateTime($opciones['max_fecha']);
            if ($fechaObj > $fechaMaxima) {
                $resultado['errores'][] = "La fecha debe ser anterior a {$opciones['max_fecha']}";
            }
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida un texto genérico
     *
     * @param string $texto Texto a validar
     * @param array $opciones Opciones de validación
     * @return array Resultado de validación
     */
    public static function validarTexto($texto, $opciones = []) {
        $resultado = [
            'valido' => false,
            'valor' => null,
            'errores' => []
        ];

        $defaults = [
            'requerido' => true,
            'min_longitud' => 1,
            'max_longitud' => 1000,
            'permitir_html' => false,
            'permitir_espacios' => true
        ];

        $opciones = array_merge($defaults, $opciones);

        // Validar que sea string
        if (!is_string($texto)) {
            $resultado['errores'][] = 'El campo debe ser texto';
            return $resultado;
        }

        // Limpiar y asignar valor
        $textoLimpio = trim($texto);
        $resultado['valor'] = $textoLimpio;

        // Validar requerido
        if ($opciones['requerido'] && empty($textoLimpio)) {
            $resultado['errores'][] = 'Este campo es requerido';
            return $resultado;
        }

        // Validar longitud mínima
        if (strlen($textoLimpio) < $opciones['min_longitud']) {
            $resultado['errores'][] = "El campo debe tener al menos {$opciones['min_longitud']} caracteres";
        }

        // Validar longitud máxima
        if (strlen($textoLimpio) > $opciones['max_longitud']) {
            $resultado['errores'][] = "El campo no puede exceder {$opciones['max_longitud']} caracteres";
        }

        // Validar HTML
        if (!$opciones['permitir_html'] && strip_tags($textoLimpio) !== $textoLimpio) {
            $resultado['errores'][] = 'El campo no permite etiquetas HTML';
        }

        $resultado['valido'] = empty($resultado['errores']);
        return $resultado;
    }

    /**
     * Valida términos y condiciones
     *
     * @param mixed $valor Valor a validar
     * @return array Resultado de validación
     */
    public static function validarTerminos($valor) {
        $resultado = [
            'valido' => false,
            'valor' => false,
            'errores' => []
        ];

        if (empty($valor) || $valor !== true) {
            $resultado['errores'][] = 'Debe aceptar los términos y condiciones';
        } else {
            $resultado['valor'] = true;
            $resultado['valido'] = true;
        }

        return $resultado;
    }

    /**
     * Valida múltiples campos y retorna resultados consolidados
     *
     * @param array $campos Array de campos a validar
     * @param array $reglas Reglas de validación por campo
     * @return array Resultados de validación
     */
    public static function validarMultiples($campos, $reglas) {
        $resultados = [];
        $erroresGenerales = [];

        foreach ($reglas as $campo => $regla) {
            $valor = $campos[$campo] ?? null;

            switch ($regla['tipo']) {
                case 'nombre':
                    $resultados[$campo] = self::validarNombre($valor, $regla['opciones'] ?? []);
                    break;

                case 'email':
                    $resultados[$campo] = self::validarEmail($valor, $regla['opciones'] ?? []);
                    break;

                case 'telefono':
                    $resultados[$campo] = self::validarTelefono($valor, $regla['opciones'] ?? []);
                    break;

                case 'password':
                    $resultados[$campo] = self::validarPassword($valor, $regla['opciones'] ?? []);
                    break;

                case 'id':
                    $resultados[$campo] = self::validarId($valor, $regla['opciones'] ?? []);
                    break;

                case 'precio':
                    $resultados[$campo] = self::validarPrecio($valor, $regla['opciones'] ?? []);
                    break;

                case 'fecha':
                    $resultados[$campo] = self::validarFecha($valor, $regla['opciones'] ?? []);
                    break;

                case 'texto':
                    $resultados[$campo] = self::validarTexto($valor, $regla['opciones'] ?? []);
                    break;

                case 'terminos':
                    $resultados[$campo] = self::validarTerminos($valor);
                    break;

                default:
                    $resultados[$campo] = [
                        'valido' => false,
                        'errores' => ['Tipo de validación no reconocido']
                    ];
                    break;
            }

            // Acumular errores generales
            if (!$resultados[$campo]['valido']) {
                $erroresGenerales = array_merge($erroresGenerales, $resultados[$campo]['errores']);
            }
        }

        return [
            'valido_global' => empty($erroresGenerales),
            'errores_generales' => $erroresGenerales,
            'resultados_campo' => $resultados,
            'valores_limpios' => array_map(function($resultado) {
                return $resultado['valor'];
            }, $resultados)
        ];
    }
}