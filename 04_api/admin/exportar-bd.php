<?php
/**
 * Exportar Base de Datos - API Admin
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que sea admin
if (!estaLogueado() || !esAdmin()) {
    http_response_code(403);
    exit('Acceso denegado');
}

$bd = BaseDatos::obtenerInstancia();
$conexion = $bd->obtenerConexion();

// Configurar headers para descarga
$nombreArchivo = 'conectaruta_backup_' . date('Y-m-d_H-i-s') . '.sql';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');

// Iniciar backup
echo "-- ConectaRuta Database Backup\n";
echo "-- Fecha: " . date('Y-m-d H:i:s') . "\n";
echo "-- Base de datos: " . BD_NOMBRE . "\n\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n\n";

try {
    // Obtener todas las tablas
    $stmt = $conexion->query("SHOW TABLES");
    $tablas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tablas as $tabla) {
        // Obtener estructura de la tabla
        echo "-- Estructura de tabla para $tabla\n";
        echo "DROP TABLE IF EXISTS `$tabla`;\n";
        
        $stmtCreate = $conexion->query("SHOW CREATE TABLE `$tabla`");
        $createTable = $stmtCreate->fetch(PDO::FETCH_ASSOC);
        
        // El resultado puede venir como 'Create Table' o 'Create View'
        if (isset($createTable['Create Table'])) {
            echo $createTable['Create Table'] . ";\n\n";
        } elseif (isset($createTable['Create View'])) {
            echo $createTable['Create View'] . ";\n\n";
            continue; // Las vistas no tienen datos
        } else {
            echo "-- Error: No se pudo obtener la estructura de $tabla\n\n";
            continue;
        }
        
        // Obtener datos de la tabla
        $stmtData = $conexion->query("SELECT * FROM `$tabla`");
        $datos = $stmtData->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($datos)) {
            echo "-- Datos para la tabla $tabla\n";
            
            foreach ($datos as $fila) {
                $columnas = array_keys($fila);
                $valores = array_map(function($valor) use ($conexion) {
                    if ($valor === null) {
                        return 'NULL';
                    }
                    return $conexion->quote($valor);
                }, array_values($fila));
                
                echo "INSERT INTO `$tabla` (`" . implode('`, `', $columnas) . "`) VALUES (";
                echo implode(', ', $valores);
                echo ");\n";
            }
            echo "\n";
        }
    }
    
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    
    registrarLog("Admin: Base de datos exportada correctamente", 'info');
    
} catch (Exception $e) {
    echo "-- ERROR: " . $e->getMessage() . "\n";
    registrarLog("Admin: Error al exportar base de datos - " . $e->getMessage(), 'error');
}