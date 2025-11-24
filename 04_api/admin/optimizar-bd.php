<?php
/**
 * API - Optimizar Base de Datos
 * Optimiza todas las tablas del sistema de forma segura
 */
require_once '../../01_configuracion/config.php';

header('Content-Type: application/json');

if (!estaLogueado() || !esAdmin()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autorizado'], 401);
}

try {
    // Lista de tablas a optimizar
    $tablas = [
        'usuarios', 
        'viajes', 
        'reservas', 
        'vehiculos', 
        'valoraciones', 
        'favoritos', 
        'tokens_recordar',
        'notificaciones',
        'municipios'
    ];
    
    $exitosas = 0;
    $fallidas = 0;
    $resultados = [];
    
    foreach ($tablas as $tabla) {
        try {
            // Crear nueva conexión PDO para cada tabla (evita el error de buffering)
            $dsn = "mysql:host=" . BD_SERVIDOR . ";dbname=" . BD_NOMBRE . ";charset=" . BD_CHARSET;
            $pdo = new PDO($dsn, BD_USUARIO, BD_CONTRASENA, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            
            // Verificar que la tabla existe
            $stmt = $pdo->query("SHOW TABLES LIKE '$tabla'");
            if ($stmt->rowCount() > 0) {
                // Optimizar la tabla
                $pdo->exec("OPTIMIZE TABLE `$tabla`");
                $resultados[$tabla] = '✅ Optimizada correctamente';
                $exitosas++;
            } else {
                $resultados[$tabla] = '⚠️ Tabla no existe';
            }
            
            // Cerrar la conexión explícitamente
            $pdo = null;
            
            // Pausa muy pequeña entre tablas
            usleep(50000); // 0.05 segundos
            
        } catch (PDOException $e) {
            $resultados[$tabla] = '❌ Error: ' . $e->getMessage();
            $fallidas++;
        }
    }
    
    // Registrar en logs
    registrarLog("Admin: Base de datos optimizada. Exitosas: $exitosas, Fallidas: $fallidas", 'info');
    
    // Respuesta exitosa
    respuestaJSON([
        'exito' => true,
        'mensaje' => "✅ Optimización completada: $exitosas de " . count($tablas) . " tablas optimizadas correctamente",
        'detalles' => $resultados,
        'estadisticas' => [
            'exitosas' => $exitosas,
            'fallidas' => $fallidas,
            'total' => count($tablas)
        ]
    ]);
    
} catch (Exception $e) {
    registrarLog("Error al optimizar BD: " . $e->getMessage(), 'error');
    respuestaJSON([
        'exito' => false,
        'mensaje' => '❌ Error al optimizar: ' . $e->getMessage()
    ], 500);
}