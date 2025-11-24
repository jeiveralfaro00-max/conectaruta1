<?php
require_once '../../01_configuracion/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respuestaJSON(['exito' => false, 'mensaje' => 'Método no permitido'], 405);
}

if (!estaLogueado()) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No autenticado'], 401);
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

$viajeId = (int)$_POST['viaje_id'];
$conductorId = (int)$_POST['conductor_id'];
$calificacion = (int)$_POST['calificacion'];
$comentario = limpiar($_POST['comentario'] ?? '');

// Validar calificación
if ($calificacion < 1 || $calificacion > 5) {
    respuestaJSON(['exito' => false, 'mensaje' => 'Calificación inválida'], 400);
}

// Verificar que el usuario haya viajado
$sqlVerificar = "SELECT * FROM reservas WHERE viaje_id = ? AND pasajero_id = ? AND estado = 'completada'";
$reserva = $bd->obtenerUno($sqlVerificar, [$viajeId, $usuario['id']]);

if (!$reserva) {
    respuestaJSON(['exito' => false, 'mensaje' => 'No puedes valorar este viaje'], 403);
}

// Verificar si ya valoró
$sqlExistente = "SELECT * FROM valoraciones WHERE viaje_id = ? AND pasajero_id = ?";
$existente = $bd->obtenerUno($sqlExistente, [$viajeId, $usuario['id']]);

if ($existente) {
    respuestaJSON(['exito' => false, 'mensaje' => 'Ya valoraste este viaje'], 400);
}

// Crear valoración
$sql = "INSERT INTO valoraciones (viaje_id, conductor_id, pasajero_id, calificacion, comentario) 
        VALUES (?, ?, ?, ?, ?)";
$resultado = $bd->ejecutar($sql, [$viajeId, $conductorId, $usuario['id'], $calificacion, $comentario]);

if ($resultado) {
    registrarLog("Valoración creada - Viaje: $viajeId - Calificación: $calificacion", 'info');
    respuestaJSON(['exito' => true, 'mensaje' => 'Valoración enviada']);
} else {
    respuestaJSON(['exito' => false, 'mensaje' => 'Error al guardar'], 500);
}
