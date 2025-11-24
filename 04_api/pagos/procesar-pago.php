<?php
/**
 * Procesar Pago - ConectaRuta
 * API para procesar pagos con múltiples pasarelas
 */

require_once __DIR__ . '/../01_configuracion/config.php';

header('Content-Type: application/json');

try {
    // Validar método de pago
    $metodo_pago = $_POST['metodo_pago'] ?? '';
    $datos_pago = $_POST['datos_pago'] ?? [];

    if (empty($metodo_pago) || empty($datos_pago)) {
        respuestaJSON([
            'exito' => false,
            'error' => 'Método de pago y datos requeridos'
        ], 400);
        exit;
    }

    // Cargar sistema de pagos
    require_once __DIR__ . '/../01_configuracion/SistemaPagos.php';
    $sistema_pagos = new SistemaPagos();

    // Procesar según el método
    switch ($metodo_pago) {
        case 'tarjeta':
            $resultado = $sistema_pagos->procesarPagoTarjeta($datos_pago);
            break;

        case 'nequi':
            $resultado = $sistema_pagos->procesarPagoBilleteraDigital($datos_pago);
            break;

        case 'daviplata':
            $resultado = $sistema_pagos->procesarPagoBilleteraDigital($datos_pago);
            break;

        case 'pse':
            $resultado = $sistema_pagos->procesarPagoPSE($datos_pago);
            break;

        case 'efectivo':
            $resultado = $sistema_pagos->procesarPagoEfectivo($datos_pago);
            break;

        default:
            respuestaJSON([
                'exito' => false,
                'error' => 'Método de pago no soportado'
            ], 400);
            exit;
    }

    // Devolver resultado
    respuestaJSON($resultado);

} catch (Exception $e) {
    registrarLog("Error procesando pago: " . $e->getMessage(), 'error');

    respuestaJSON([
        'exito' => false,
        'error' => 'Error en el procesamiento del pago'
    ], 500);
}
?>