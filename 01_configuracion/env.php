<?php
/**
 * Cargador de Variables de Entorno - ConectaRuta
 */

class EnvLoader {
    private static $cargado = false;
    
    /**
     * Cargar variables desde archivo .env
     */
    public static function cargar($ruta = null) {
        if (self::$cargado) {
            return;
        }

        if ($ruta === null) {
            $ruta = dirname(__DIR__) . '/.env';
        }

        // Debug: verificar si existe el archivo
        error_log("EnvLoader: Buscando archivo .env en: " . $ruta);

        // Si no existe el archivo, no es error (puede estar en Cloud Run)
        if (!file_exists($ruta)) {
            error_log("EnvLoader: Archivo .env no encontrado, usando variables de entorno del sistema");
            self::$cargado = true;
            return;
        }

        error_log("EnvLoader: Cargando archivo .env");

        $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lineas as $linea) {
            // Ignorar comentarios
            $linea = trim($linea);
            if (empty($linea) || strpos($linea, '#') === 0) {
                continue;
            }

            // Procesar variable
            if (strpos($linea, '=') !== false) {
                list($clave, $valor) = explode('=', $linea, 2);
                $clave = trim($clave);
                $valor = trim($valor);

                // Remover comillas
                $valor = trim($valor, '"\'');

                // Guardar en $_ENV y putenv
                $_ENV[$clave] = $valor;
                putenv("$clave=$valor");
            }
        }

        self::$cargado = true;
        error_log("EnvLoader: Carga completada");
    }
    
    /**
     * Obtener variable con valor por defecto
     */
    public static function obtener($clave, $default = null) {
        return $_ENV[$clave] ?? getenv($clave) ?: $default;
    }
    
    /**
     * Verificar si una variable existe
     */
    public static function existe($clave) {
        return isset($_ENV[$clave]) || getenv($clave) !== false;
    }
}

// Cargar automáticamente
EnvLoader::cargar();