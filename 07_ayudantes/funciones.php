<?php
/**
 * Funciones Helper Adicionales - ConectaRuta
 * Funciones que no están duplicadas en config.php
 */

// Verificar si el usuario está logueado (la función está declarada en config.php para evitar duplicidad)

// Funciones específicas de este archivo que NO están en config.php

// Obtener datos del usuario actual
function obtenerDatosUsuario($id) {
    global $bd;
    $sql = "SELECT * FROM usuarios WHERE id = ?";
    return $bd->obtenerUno($sql, [$id]);
}

// Generar contraseña segura
function generarPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verificar contraseña
function verificarPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Generar token único
function generarToken($longitud = 32) {
    return bin2hex(random_bytes($longitud));
}

// Paginación
function paginacion($total, $pagina_actual, $por_pagina = 10) {
    $total_paginas = ceil($total / $por_pagina);
    $pagina_actual = max(1, min($pagina_actual, $total_paginas));

    return [
        'total' => $total,
        'pagina_actual' => $pagina_actual,
        'por_pagina' => $por_pagina,
        'total_paginas' => $total_paginas,
        'offset' => ($pagina_actual - 1) * $por_pagina,
        'limite' => $por_pagina
    ];
}

// Calcular distancia entre dos puntos
function calcularDistancia($lat1, $lon1, $lat2, $lon2) {
    $radioTierra = 6371; // km

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));

    return $radioTierra * $c; // km
}

// Generar código aleatorio
function generarCodigo($longitud = 6) {
    $caracteres = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    return substr(str_shuffle($caracteres), 0, $longitud);
}

// Verificar si la solicitud es AJAX
function esAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

// Obtener IP del cliente
function obtenerIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

// Limitar texto
function limitarTexto($texto, $longitud = 100, $sufijo = '...') {
    if (strlen($texto) <= $longitud) {
        return $texto;
    }
    return substr($texto, 0, $longitud) . $sufijo;
}

// Crear slug
function crearSlug($texto) {
    $texto = strtolower($texto);
    $texto = preg_replace('/[^a-z0-9-]+/', '', $texto);
    return preg_replace('/-+/', '-', $texto);
}

// Verificar si es móvil
function esMovil() {
    return preg_match("/(android|avantgo|blackberry|bolt|boost|cricket|docomo|fone|hiptop|mini|mobi|palm|phone|pie|tablet|up\.browser|up\.link|webos|wos)/i", $_SERVER["HTTP_USER_AGENT"]);
}

// Obtener extensión de archivo
function obtenerExtension($archivo) {
    return pathinfo($archivo, PATHINFO_EXTENSION);
}

// Formatear bytes
function formatearBytes($bytes, $precision = 2) {
    $unidades = ['B', 'KB', 'MB', 'GB', 'TB'];

    for ($i = 0; $bytes > 1024 && $i < count($unidades) - 1; $i++) {
        $bytes /= 1024;
    }

    return round($bytes, $precision) . ' ' . $unidades[$i];
}

// Generar UUID
function generarUUID() {
    return sprintf('%04x%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff)
    );
}

// Comprobar si es fecha válida
function esFechaValida($fecha, $formato = 'Y-m-d') {
    $d = DateTime::createFromFormat($formato, $fecha);
    return $d && $d->format($formato) === $fecha;
}

// Diferencia entre fechas
function diferenciaFechas($fecha1, $fecha2 = null) {
    if ($fecha2 === null) {
        $fecha2 = date('Y-m-d H:i:s');
    }

    $datetime1 = new DateTime($fecha1);
    $datetime2 = new DateTime($fecha2);
    $intervalo = $datetime1->diff($datetime2);

    return $intervalo;
}

?>