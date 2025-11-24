<?php
require_once '../../01_configuracion/config.php';

header('Content-Type: application/json');

if (!estaLogueado() || !esAdmin()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autorizado'], 401);
}

$usuarioId = $_GET['id'] ?? 0;
$bd = BaseDatos::obtenerInstancia();

$sql = "SELECT * FROM usuarios WHERE id = ?";
$usuario = $bd->obtenerUno($sql, [$usuarioId]);

if (!$usuario) {
    respuestaJSON(['exito' => false, 'mensaje' => 'Usuario no encontrado'], 404);
}

// Obtener estadísticas del usuario
if ($usuario['tipo_usuario'] === 'conductor') {
    $sqlStats = "SELECT 
        (SELECT COUNT(*) FROM viajes WHERE conductor_id = ?) as total_viajes,
        (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = ?) as calificacion
        FROM usuarios WHERE id = ? LIMIT 1";
    $stats = $bd->obtenerUno($sqlStats, [$usuarioId, $usuarioId, $usuarioId]);
} else {
    $sqlStats = "SELECT 
        (SELECT COUNT(*) FROM reservas WHERE pasajero_id = ?) as total_reservas
        FROM usuarios WHERE id = ? LIMIT 1";
    $stats = $bd->obtenerUno($sqlStats, [$usuarioId, $usuarioId]);
}

$html = "
<div class='row'>
    <div class='col-md-6'>
        <p><strong>ID:</strong> {$usuario['id']}</p>
        <p><strong>Nombre:</strong> " . htmlspecialchars($usuario['nombre']) . "</p>
        <p><strong>Email:</strong> " . htmlspecialchars($usuario['email']) . "</p>
        <p><strong>Teléfono:</strong> " . htmlspecialchars($usuario['telefono'] ?? 'N/A') . "</p>
    </div>
    <div class='col-md-6'>
        <p><strong>Tipo:</strong> <span class='badge bg-info'>" . ucfirst($usuario['tipo_usuario']) . "</span></p>
        <p><strong>Estado:</strong> <span class='badge bg-success'>" . ucfirst($usuario['estado']) . "</span></p>
        <p><strong>Verificado:</strong> " . ($usuario['verificado'] ? '✓ Sí' : '✗ No') . "</p>
        <p><strong>Registro:</strong> " . formatearFecha($usuario['fecha_registro'], 'medio') . "</p>
    </div>
</div>";

if ($usuario['tipo_usuario'] === 'conductor' && $stats) {
    $html .= "<hr><h6>Estadísticas:</h6>";
    $html .= "<p><strong>Viajes:</strong> {$stats['total_viajes']}</p>";
    $html .= "<p><strong>Calificación:</strong> " . number_format($stats['calificacion'] ?? 0, 1) . " ⭐</p>";
} elseif ($stats) {
    $html .= "<hr><h6>Estadísticas:</h6>";
    $html .= "<p><strong>Reservas:</strong> {$stats['total_reservas']}</p>";
}

respuestaJSON(['exito' => true, 'html' => $html]);