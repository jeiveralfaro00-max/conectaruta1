<?php
/**
 * Manejador de Errores - ConectaRuta
 *
 * Sistema centralizado para el manejo de errores y excepciones
 * con registro automático y respuestas amigables
 *
 * @author ConectaRuta Development Team
 * @version 1.0
 * @since 2.0
 */

/**
 * Clase para manejar errores de la aplicación
 */
class ErrorHandler {

    /**
     * Registra el manejador de errores global
     *
     * @return void
     */
    public static function registrar() {
        set_error_handler([self::class, 'manejarError']);
        set_exception_handler([self::class, 'manejarExcepcion']);
        register_shutdown_function([self::class, 'manejarShutdown']);
    }

    /**
     * Maneja errores de PHP
     *
     * @param int $nivel Nivel del error
     * @param string $mensaje Mensaje del error
     * @param string $archivo Archivo donde ocurrió
     * @param int $linea Línea del error
     * @return bool True si el error fue manejado
     */
    public static function manejarError($nivel, $mensaje, $archivo, $linea) {
        // No mostrar errores si están desactivados
        if (!(error_reporting() & $nivel)) {
            return false;
        }

        $tiposError = [
            E_ERROR => 'Error Fatal',
            E_WARNING => 'Advertencia',
            E_PARSE => 'Error de Parse',
            E_NOTICE => 'Nota',
            E_CORE_ERROR => 'Error del Core',
            E_CORE_WARNING => 'Advertencia del Core',
            E_COMPILE_ERROR => 'Error de Compilación',
            E_COMPILE_WARNING => 'Advertencia de Compilación',
            E_USER_ERROR => 'Error de Usuario',
            E_USER_WARNING => 'Advertencia de Usuario',
            E_USER_NOTICE => 'Nota de Usuario',
            E_STRICT => 'Nota Estricta',
            E_RECOVERABLE_ERROR => 'Error Recuperable',
            E_DEPRECATED => 'Obsoleto',
            E_USER_DEPRECATED => 'Obsoleto de Usuario'
        ];

        $tipo = $tiposError[$nivel] ?? 'Desconocido';

        // Construir mensaje detallado
        $mensajeCompleto = sprintf(
            "[%s] %s en %s:%d\nStack trace:\n%s",
            $tipo,
            $mensaje,
            $archivo,
            $linea,
            self::obtenerTraza()
        );

        // Registrar en log
        registrarLog($mensajeCompleto, 'error');

        // En desarrollo, mostrar error
        if (ENTORNO === 'development') {
            echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; margin: 10px; border-radius: 5px; font-family: monospace;'>";
            echo "<h3 style='color: #721c24; margin-top: 0;'>Error en la aplicación</h3>";
            echo "<strong>Tipo:</strong> $tipo<br>";
            echo "<strong>Mensaje:</strong> " . htmlspecialchars($mensaje) . "<br>";
            echo "<strong>Archivo:</strong> " . htmlspecialchars($archivo) . "<br>";
            echo "<strong>Línea:</strong> $linea<br>";
            echo "<pre style='background: #fff; padding: 10px; border-radius: 3px; overflow: auto;'>" . htmlspecialchars(self::obtenerTraza()) . "</pre>";
            echo "</div>";
        }

        return true;
    }

    /**
     * Maneja excepciones no capturadas
     *
     * @param Throwable $excepcion Excepción lanzada
     * @return void
     */
    public static function manejarExcepcion($excepcion) {
        // Construir mensaje detallado
        $mensajeCompleto = sprintf(
            "Excepción no capturada: %s\nMensaje: %s\nArchivo: %s:%d\nStack trace:\n%s",
            get_class($excepcion),
            $excepcion->getMessage(),
            $excepcion->getFile(),
            $excepcion->getLine(),
            $excepcion->getTraceAsString()
        );

        // Registrar en log
        registrarLog($mensajeCompleto, 'critical');

        // En desarrollo, mostrar excepción
        if (ENTORNO === 'development') {
            echo "<div style='background: #fee; border: 1px solid #fcc; padding: 15px; margin: 10px; border-radius: 5px; font-family: monospace;'>";
            echo "<h3 style='color: #c00; margin-top: 0;'>Excepción en la aplicación</h3>";
            echo "<strong>Tipo:</strong> " . get_class($excepcion) . "<br>";
            echo "<strong>Mensaje:</strong> " . htmlspecialchars($excepcion->getMessage()) . "<br>";
            echo "<strong>Archivo:</strong> " . htmlspecialchars($excepcion->getFile()) . "<br>";
            echo "<strong>Línea:</strong> " . $excepcion->getLine() . "<br>";
            echo "<pre style='background: #fff; padding: 10px; border-radius: 3px; overflow: auto;'>" . htmlspecialchars($excepcion->getTraceAsString()) . "</pre>";
            echo "</div>";
        } else {
            // En producción, mostrar página de error amigable
            self::mostrarPaginaError(500, 'Error interno del servidor');
        }

        exit(1);
    }

    /**
     * Maneja errores fatales de shutdown
     *
     * @return void
     */
    public static function manejarShutdown() {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
            self::manejarError(
                $error['type'],
                $error['message'],
                $error['file'],
                $error['line']
            );
        }
    }

    /**
     * Muestra una página de error amigable
     *
     * @param int $codigo Código HTTP del error
     * @param string $mensaje Mensaje del error
     * @return void
     */
    public static function mostrarPaginaError($codigo, $mensaje) {
        if (!headers_sent()) {
            http_response_code($codigo);
        }

        $titulosError = [
            400 => 'Solicitud Incorrecta',
            401 => 'No Autorizado',
            403 => 'Prohibido',
            404 => 'Página No Encontrada',
            405 => 'Método No Permitido',
            500 => 'Error Interno del Servidor',
            503 => 'Servicio No Disponible'
        ];

        $titulo = $titulosError[$codigo] ?? 'Error';

        // Determinar si es solicitud AJAX
        $esAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                   strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if ($esAjax) {
            respuestaJSON([
                'error' => true,
                'mensaje' => $mensaje,
                'codigo' => $codigo
            ], $codigo);
        } else {
            // Incluir página de error genérica si existe
            $archivoError = __DIR__ . "/../03_vistas/errores/{$codigo}.php";
            if (file_exists($archivoError)) {
                include $archivoError;
            } else {
                // Página de error por defecto
                echo "<!DOCTYPE html>";
                echo "<html lang='es'>";
                echo "<head>";
                echo "<meta charset='UTF-8'>";
                echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
                echo "<title>{$codigo} - {$titulo} - " . NOMBRE_APP . "</title>";
                echo "<style>";
                echo "body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }";
                echo ".error-container { max-width: 600px; margin: 50px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }";
                echo ".error-code { font-size: 72px; color: #e74c3c; margin: 0; font-weight: bold; }";
                echo ".error-title { font-size: 24px; color: #333; margin: 10px 0; }";
                echo ".error-message { font-size: 16px; color: #666; margin: 20px 0; }";
                echo ".back-button { display: inline-block; background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-top: 20px; }";
                echo ".back-button:hover { background: #0056b3; }";
                echo "</style>";
                echo "</head>";
                echo "<body>";
                echo "<div class='error-container'>";
                echo "<div class='error-code'>{$codigo}</div>";
                echo "<h1 class='error-title'>{$titulo}</h1>";
                echo "<p class='error-message'>" . htmlspecialchars($mensaje) . "</p>";
                echo "<a href='" . URL_APP . "' class='back-button'>Volver al inicio</a>";
                echo "</div>";
                echo "</body>";
                echo "</html>";
            }
        }
    }

    /**
     * Obtiene la traza de ejecución actual
     *
     * @return string Traza formateada
     */
    private static function obtenerTraza() {
        $traza = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        $salida = [];

        foreach ($traza as $indice => $llamada) {
            $salida[] = sprintf(
                "#%d %s(%d): %s%s()",
                $indice,
                isset($llamada['file']) ? basename($llamada['file']) : 'unknown',
                isset($llamada['line']) ? $llamada['line'] : 0,
                isset($llamada['class']) ? $llamada['class'] . '::' : '',
                isset($llamada['function']) ? $llamada['function'] : 'unknown'
            );
        }

        return implode("\n", $salida);
    }

    /**
     * Maneja errores de base de datos
     *
     * @param PDOException $excepción Excepción de PDO
     * @return array Respuesta formateada
     */
    public static function manejarErrorBaseDatos($excepcion) {
        $mensajeCompleto = sprintf(
            "Error de Base de Datos: %s\nCódigo: %s\nArchivo: %s:%d\nStack trace:\n%s",
            $excepcion->getMessage(),
            $excepcion->getCode(),
            $excepcion->getFile(),
            $excepcion->getLine(),
            $excepcion->getTraceAsString()
        );

        registrarLog($mensajeCompleto, 'critical');

        if (ENTORNO === 'development') {
            return [
                'error' => true,
                'mensaje' => 'Error de base de datos: ' . $excepcion->getMessage(),
                'codigo' => $excepcion->getCode(),
                'detalle' => $excepcion->getMessage()
            ];
        } else {
            return [
                'error' => true,
                'mensaje' => 'Error al procesar la solicitud. Por favor, intente más tarde.',
                'codigo' => 500
            ];
        }
    }

    /**
     * Maneja errores de validación
     *
     * @param array $errores Array de errores de validación
     * @return array Respuesta formateada
     */
    public static function manejarErrorValidacion($errores) {
        $mensaje = 'Hay errores en los datos ingresados:';
        $detalles = [];

        foreach ($errores as $campo => $mensajesCampo) {
            if (is_array($mensajesCampo)) {
                $detalles[$campo] = implode(', ', $mensajesCampo);
            } else {
                $detalles[$campo] = $mensajesCampo;
            }
        }

        return [
            'error' => true,
            'mensaje' => $mensaje,
            'codigo' => 400,
            'errores_campo' => $detalles
        ];
    }

    /**
     * Maneja errores de autenticación
     *
     * @param string $mensaje Mensaje del error
     * @return array Respuesta formateada
     */
    public static function manejarErrorAutenticacion($mensaje) {
        registrarLog("Error de autenticación: $mensaje", 'warning');

        return [
            'error' => true,
            'mensaje' => $mensaje,
            'codigo' => 401
        ];
    }

    /**
     * Maneja errores de autorización
     *
     * @param string $mensaje Mensaje del error
     * @return array Respuesta formateada
     */
    public static function manejarErrorAutorizacion($mensaje) {
        registrarLog("Error de autorización: $mensaje", 'warning');

        return [
            'error' => true,
            'mensaje' => $mensaje,
            'codigo' => 403
        ];
    }

    /**
     * Maneja errores de recursos no encontrados
     *
     * @param string $recurso Tipo de recurso
     * @return array Respuesta formateada
     */
    public static function manejarErrorNoEncontrado($recurso) {
        $mensaje = ucfirst($recurso) . ' no encontrado(a)';

        return [
            'error' => true,
            'mensaje' => $mensaje,
            'codigo' => 404
        ];
    }

    /**
     * Maneja errores de método no permitido
     *
     * @param string $metodo Método HTTP utilizado
     * @return array Respuesta formateada
     */
    public static function manejarErrorMetodoNoPermitido($metodo) {
        $mensaje = "Método {$metodo} no permitido para esta solicitud";

        return [
            'error' => true,
            'mensaje' => $mensaje,
            'codigo' => 405
        ];
    }
}

// Registrar el manejador de errores automáticamente
ErrorHandler::registrar();