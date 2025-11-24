<?php
require_once __DIR__ . '/../01_configuracion/config.php';

class ControladorReserva {
    public static function crearReserva($datos) {
        try {
            $bd = BaseDatos::obtenerInstancia();
            $err = self::validarDatosReserva($datos);
            if ($err) return ['exito' => false, 'errores' => $err];

            $viaje = $bd->obtenerUno("SELECT id, precio_por_asiento, asientos_disponibles, estado FROM viajes WHERE id = ?", [(int)$datos['viaje_id']]);
            if (!$viaje || $viaje['estado'] !== 'activo') return ['exito' => false, 'error' => 'Viaje no disponible'];
            $cantidad = (int)$datos['cantidad_asientos'];
            if ($viaje['asientos_disponibles'] < $cantidad) return ['exito' => false, 'error' => 'No hay suficientes asientos'];

            $precioTotal = (float)$viaje['precio_por_asiento'] * $cantidad;
            $codigo = 'CR-' . strtoupper(substr(md5(uniqid((string)$datos['pasajero_id'], true)), 0, 8));

            $bd->ejecutar("INSERT INTO reservas (viaje_id, pasajero_id, cantidad_asientos, precio_total, codigo_reserva, metodo_pago, punto_recogida, notas, estado, fecha_reserva) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmada', NOW())",
                [ (int)$datos['viaje_id'], (int)$datos['pasajero_id'], $cantidad, $precioTotal, $codigo, ($datos['metodo_pago'] ?? null), ($datos['punto_recogida'] ?? null), ($datos['notas'] ?? null) ]
            );
            $reservaId = $bd->ultimoId();
            $bd->ejecutar("UPDATE viajes SET asientos_disponibles = asientos_disponibles - ? WHERE id = ?", [$cantidad, (int)$datos['viaje_id']]);
            return ['exito' => true, 'reserva_id' => $reservaId, 'codigo_reserva' => $codigo, 'precio_total' => $precioTotal];
        } catch (Exception $e) {
            registrarLog('Reserva.crearReserva: ' . $e->getMessage(), 'error');
            return ['exito' => false, 'error' => 'Error del servidor'];
        }
    }

    public static function obtenerReservasPorUsuario($usuarioId, $estado = 'todos') {
        try {
            $bd = BaseDatos::obtenerInstancia();
            $sql = "SELECT r.*, v.origen, v.destino, v.fecha_viaje, v.hora_salida, v.estado AS estado_viaje 
                FROM reservas r JOIN viajes v ON r.viaje_id = v.id WHERE r.pasajero_id = ?";
            $params = [(int)$usuarioId];
            if ($estado !== 'todos') { $sql .= " AND r.estado = ?"; $params[] = $estado; }
            $sql .= " ORDER BY r.fecha_reserva DESC";
            $rows = $bd->obtenerTodos($sql, $params);
            return ['exito' => true, 'reservas' => $rows];
        } catch (Exception $e) {
            registrarLog('Reserva.obtenerReservasPorUsuario: ' . $e->getMessage(), 'error');
            return ['exito' => false, 'error' => 'Error del servidor'];
        }
    }

    public static function obtenerReservaPorId($reservaId, $usuarioId) {
        try {
            $bd = BaseDatos::obtenerInstancia();
            $sql = "SELECT r.*, v.origen, v.destino, v.fecha_viaje, v.hora_salida, v.conductor_id 
                FROM reservas r JOIN viajes v ON r.viaje_id = v.id 
                WHERE r.id = ? AND (r.pasajero_id = ? OR v.conductor_id = ?)";
            $fila = $bd->obtenerUno($sql, [(int)$reservaId, (int)$usuarioId, (int)$usuarioId]);
            return $fila ? ['exito' => true, 'reserva' => $fila] : ['exito' => false, 'error' => 'Reserva no encontrada o no autorizada'];
        } catch (Exception $e) {
            registrarLog('Reserva.obtenerReservaPorId: ' . $e->getMessage(), 'error');
            return ['exito' => false, 'error' => 'Error del servidor'];
        }
    }

    public static function cancelarReserva($reservaId, $usuarioId, $motivo = null) {
        try {
            $bd = BaseDatos::obtenerInstancia();
            $reserva = $bd->obtenerUno("SELECT r.*, v.estado AS estado_viaje FROM reservas r JOIN viajes v ON r.viaje_id = v.id WHERE r.id = ? AND r.pasajero_id = ?", [(int)$reservaId, (int)$usuarioId]);
            if (!$reserva) return ['exito' => false, 'error' => 'Reserva no encontrada o no autorizada'];
            if (!in_array($reserva['estado'], ['confirmada'])) return ['exito' => false, 'error' => 'La reserva no puede cancelarse'];
            $ok = $bd->ejecutar("UPDATE reservas SET estado = 'cancelada' WHERE id = ?", [(int)$reservaId]);
            if (!$ok) return ['exito' => false, 'error' => 'No se pudo cancelar'];
            $bd->ejecutar("UPDATE viajes SET asientos_disponibles = asientos_disponibles + ? WHERE id = ?", [(int)$reserva['cantidad_asientos'], (int)$reserva['viaje_id']]);
            registrarLog("Reserva $reservaId cancelada por usuario $usuarioId. Motivo: " . ($motivo ?? ''), 'info');
            return ['exito' => true];
        } catch (Exception $e) {
            registrarLog('Reserva.cancelarReserva: ' . $e->getMessage(), 'error');
            return ['exito' => false, 'error' => 'Error del servidor'];
        }
    }

    public static function obtenerReservasPorViaje($viajeId, $conductorUsuarioId) {
        try {
            $bd = BaseDatos::obtenerInstancia();
            $pertenece = $bd->obtenerUno("SELECT id FROM viajes WHERE id = ? AND conductor_id = ?", [(int)$viajeId, (int)$conductorUsuarioId]);
            if (!$pertenece) return ['exito' => false, 'error' => 'Viaje no encontrado o no autorizado'];
            $sql = "SELECT r.*, u.nombre AS pasajero_nombre, u.telefono AS pasajero_telefono, u.email AS pasajero_email 
                FROM reservas r JOIN usuarios u ON r.pasajero_id = u.id WHERE r.viaje_id = ? ORDER BY r.fecha_reserva ASC";
            $rows = $bd->obtenerTodos($sql, [(int)$viajeId]);
            return ['exito' => true, 'reservas' => $rows];
        } catch (Exception $e) {
            registrarLog('Reserva.obtenerReservasPorViaje: ' . $e->getMessage(), 'error');
            return ['exito' => false, 'error' => 'Error del servidor'];
        }
    }

    public static function actualizarEstadoReserva($reservaId, $nuevoEstado, $usuarioId) {
        try {
            $bd = BaseDatos::obtenerInstancia();
            $reserva = $bd->obtenerUno("SELECT r.*, v.conductor_id FROM reservas r JOIN viajes v ON r.viaje_id = v.id WHERE r.id = ?", [(int)$reservaId]);
            if (!$reserva || (int)$reserva['conductor_id'] !== (int)$usuarioId) return ['exito' => false, 'error' => 'Reserva no encontrada o no autorizada'];
            $permitidas = [
                'confirmada' => ['cancelada'],
                'completada' => []
            ];
            if (!isset($permitidas[$reserva['estado']]) || !in_array($nuevoEstado, $permitidas[$reserva['estado']])) {
                return ['exito' => false, 'error' => 'Transición no permitida'];
            }
            $ok = $bd->ejecutar("UPDATE reservas SET estado = ? WHERE id = ?", [$nuevoEstado, (int)$reservaId]);
            if ($ok && $nuevoEstado === 'cancelada') {
                $bd->ejecutar("UPDATE viajes SET asientos_disponibles = asientos_disponibles + ? WHERE id = ?", [(int)$reserva['cantidad_asientos'], (int)$reserva['viaje_id']]);
            }
            return $ok ? ['exito' => true] : ['exito' => false, 'error' => 'No se pudo actualizar'];
        } catch (Exception $e) {
            registrarLog('Reserva.actualizarEstadoReserva: ' . $e->getMessage(), 'error');
            return ['exito' => false, 'error' => 'Error del servidor'];
        }
    }

    public static function verificarDisponibilidad($viajeId, $cantidad) {
        try {
            $bd = BaseDatos::obtenerInstancia();
            $v = $bd->obtenerUno("SELECT asientos_disponibles, estado FROM viajes WHERE id = ?", [(int)$viajeId]);
            if (!$v || $v['estado'] !== 'activo') return ['exito' => false, 'error' => 'Viaje no disponible'];
            return ($v['asientos_disponibles'] >= (int)$cantidad)
                ? ['exito' => true]
                : ['exito' => false, 'error' => 'Asientos insuficientes'];
        } catch (Exception $e) {
            registrarLog('Reserva.verificarDisponibilidad: ' . $e->getMessage(), 'error');
            return ['exito' => false, 'error' => 'Error del servidor'];
        }
    }

    private static function validarDatosReserva($d) {
        $err = [];
        if (empty($d['viaje_id'])) $err[] = 'viaje_id requerido';
        if (empty($d['pasajero_id'])) $err[] = 'pasajero_id requerido';
        if (!isset($d['cantidad_asientos']) || (int)$d['cantidad_asientos'] <= 0) $err[] = 'cantidad_asientos inválida';
        return $err;
    }
}