<?php
/**
 * Detalle de Viaje - Administrador
 * VERSIÓN CORREGIDA
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$viajeId = $_GET['id'] ?? 0;

// ✅ CORRECCIÓN: Obtener información del viaje con el nombre correcto de columna
$sql = "SELECT v.*, 
        u.nombre as conductor_nombre, u.email as conductor_email, u.telefono as conductor_telefono,
        ve.marca, ve.modelo, ve.placa, ve.año, ve.color,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id) as total_reservas,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as reservas_confirmadas,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'completada') as reservas_completadas,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'cancelada') as reservas_canceladas,
        (SELECT SUM(cantidad_asientos) FROM reservas WHERE viaje_id = v.id AND estado IN ('confirmada', 'completada')) as asientos_ocupados,
        (SELECT SUM(precio_total) FROM reservas WHERE viaje_id = v.id AND estado IN ('confirmada', 'completada')) as ingresos_totales
        FROM viajes v
        INNER JOIN usuarios u ON v.conductor_id = u.id
        LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
        WHERE v.id = ?";

$viaje = $bd->obtenerUno($sql, [$viajeId]);

if (!$viaje) {
    $_SESSION['mensaje_error'] = 'Viaje no encontrado';
    header('Location: ' . URL_APP . '/administrador/viajes');
    exit;
}

// Obtener reservas del viaje
$sqlReservas = "SELECT r.*, u.nombre as pasajero_nombre, u.email as pasajero_email, u.telefono as pasajero_telefono
                FROM reservas r
                INNER JOIN usuarios u ON r.pasajero_id = u.id
                WHERE r.viaje_id = ?
                ORDER BY r.fecha_reserva DESC";

$reservas = $bd->obtenerTodos($sqlReservas, [$viajeId]);

// Calcular disponibilidad
$asientosOcupados = $viaje['asientos_ocupados'] ?? 0;
$asientosDisponibles = $viaje['asientos_totales'] - $asientosOcupados;

$titulo = 'Detalle del Viaje';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .viaje-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
        }
        .ruta-grande {
            font-size: 1.5rem;
            font-weight: bold;
        }
        .stat-box {
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 1rem;
            transition: transform 0.3s;
        }
        .stat-box:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container-fluid mt-4 mb-5">
        <!-- Header del viaje -->
        <div class="viaje-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-route"></i> Viaje #<?= $viaje['id'] ?></h2>
                    <div class="ruta-grande">
                        <?= htmlspecialchars($viaje['origen']) ?>
                        <i class="fas fa-arrow-right mx-3"></i>
                        <?= htmlspecialchars($viaje['destino']) ?>
                    </div>
                    <p class="mb-0 mt-2">
                        <i class="fas fa-calendar"></i> <?= formatearFecha($viaje['fecha_viaje'], 'completo') ?> | 
                        <i class="fas fa-clock"></i> <?= date('g:i A', strtotime($viaje['hora_salida'])) ?>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <h3>
                        <span class="badge bg-<?= 
                            $viaje['estado'] === 'activo' ? 'success' : 
                            ($viaje['estado'] === 'completado' ? 'secondary' : 'danger') 
                        ?> fs-4">
                            <?= ucfirst($viaje['estado']) ?>
                        </span>
                    </h3>
                </div>
            </div>
        </div>

        <!-- Estadísticas del viaje -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-box bg-primary text-white shadow">
                    <i class="fas fa-users fa-2x mb-2"></i>
                    <h3><?= $viaje['total_reservas'] ?></h3>
                    <p class="mb-0">Total Reservas</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-box bg-warning text-white shadow">
                    <i class="fas fa-chair fa-2x mb-2"></i>
                    <h3><?= $asientosOcupados ?>/<?= $viaje['asientos_totales'] ?></h3>
                    <p class="mb-0">Asientos Ocupados</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-box bg-success text-white shadow">
                    <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                    <h3><?= formatearPrecio($viaje['ingresos_totales'] ?? 0) ?></h3>
                    <p class="mb-0">Ingresos Generados</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-box bg-info text-white shadow">
                    <i class="fas fa-ticket-alt fa-2x mb-2"></i>
                    <h3><?= formatearPrecio($viaje['precio_por_asiento']) ?></h3>
                    <p class="mb-0">Precio por Asiento</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Información del viaje -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> Información del Viaje</h5>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <tr>
                                <th width="40%">Origen:</th>
                                <td><?= htmlspecialchars($viaje['origen']) ?></td>
                            </tr>
                            <tr>
                                <th>Destino:</th>
                                <td><?= htmlspecialchars($viaje['destino']) ?></td>
                            </tr>
                            <tr>
                                <th>Fecha y Hora:</th>
                                <td>
                                    <?= formatearFecha($viaje['fecha_viaje'], 'completo') ?><br>
                                    Salida: <?= date('g:i A', strtotime($viaje['hora_salida'])) ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Asientos:</th>
                                <td>
                                    Total: <?= $viaje['asientos_totales'] ?><br>
                                    Ocupados: <?= $asientosOcupados ?><br>
                                    Disponibles: <span class="badge bg-success"><?= $asientosDisponibles ?></span>
                                </td>
                            </tr>
                            <tr>
                                <th>Precio:</th>
                                <td><strong class="text-success"><?= formatearPrecio($viaje['precio_por_asiento']) ?></strong></td>
                            </tr>
                            <tr>
                                <th>Estado:</th>
                                <td>
                                    <span class="badge bg-<?= 
                                        $viaje['estado'] === 'activo' ? 'success' : 
                                        ($viaje['estado'] === 'completado' ? 'secondary' : 'danger') 
                                    ?>">
                                        <?= ucfirst($viaje['estado']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php if (!empty($viaje['descripcion'])): ?>
                                <tr>
                                    <th>Descripción:</th>
                                    <td><?= nl2br(htmlspecialchars($viaje['descripcion'])) ?></td>
                                </tr>
                            <?php endif; ?>
                            <tr>
                                <th>Creado:</th>
                                <td><?= formatearFecha($viaje['fecha_creacion'], 'completo') ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Información del conductor -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-user-tie"></i> Conductor</h5>
                    </div>
                    <div class="card-body">
                        <h5><?= htmlspecialchars($viaje['conductor_nombre']) ?></h5>
                        <p class="mb-2">
                            <i class="fas fa-envelope"></i> <?= htmlspecialchars($viaje['conductor_email']) ?>
                        </p>
                        <p class="mb-3">
                            <i class="fas fa-phone"></i> <?= htmlspecialchars($viaje['conductor_telefono'] ?? 'No registrado') ?>
                        </p>

                        <?php if ($viaje['marca']): ?>
                            <div class="alert alert-info">
                                <h6><i class="fas fa-car"></i> Vehículo</h6>
                                <p class="mb-1">
                                    <strong><?= htmlspecialchars($viaje['marca'] . ' ' . $viaje['modelo']) ?></strong>
                                </p>
                                <p class="mb-1">Placa: <?= htmlspecialchars($viaje['placa']) ?></p>
                                <p class="mb-0">
                                    Año: <?= $viaje['año'] ?> | 
                                    Color: <?= htmlspecialchars($viaje['color']) ?>
                                </p>
                            </div>
                        <?php endif; ?>

                        <a href="<?= URL_APP ?>/administrador/detalle-usuario?id=<?= $viaje['conductor_id'] ?>" 
                           class="btn btn-primary w-100">
                            <i class="fas fa-eye"></i> Ver Perfil del Conductor
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reservas -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="fas fa-ticket-alt"></i> Reservas del Viaje
                    <span class="badge bg-light text-dark"><?= count($reservas) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($reservas)): ?>
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-info-circle"></i> No hay reservas para este viaje.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Código</th>
                                    <th>Pasajero</th>
                                    <th>Contacto</th>
                                    <th>Asientos</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Fecha Reserva</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservas as $reserva): ?>
                                    <tr>
                                        <td><strong><?= $reserva['codigo_reserva'] ?></strong></td>
                                        <td><?= htmlspecialchars($reserva['pasajero_nombre']) ?></td>
                                        <td>
                                            <small>
                                                <?= htmlspecialchars($reserva['pasajero_email']) ?><br>
                                                <?= htmlspecialchars($reserva['pasajero_telefono'] ?? 'N/A') ?>
                                            </small>
                                        </td>
                                        <td><span class="badge bg-primary"><?= $reserva['cantidad_asientos'] ?></span></td>
                                        <td><strong class="text-success"><?= formatearPrecio($reserva['precio_total']) ?></strong></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $reserva['estado'] === 'confirmada' ? 'warning' :
                                                ($reserva['estado'] === 'completada' ? 'success' :
                                                ($reserva['estado'] === 'cancelada' ? 'danger' : 'secondary'))
                                            ?>">
                                                <?= ucfirst($reserva['estado']) ?>
                                            </span>
                                        </td>
                                        <td><small><?= formatearFecha($reserva['fecha_reserva'], 'corto') ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Acciones -->
        <div class="card shadow-sm">
            <div class="card-header bg-warning">
                <h5 class="mb-0"><i class="fas fa-tools"></i> Acciones</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php if ($viaje['estado'] === 'activo'): ?>
                        <div class="col-md-4 mb-2">
                            <button class="btn btn-success w-100" onclick="completarViaje(<?= $viaje['id'] ?>)">
                                <i class="fas fa-check-circle"></i> Marcar como Completado
                            </button>
                        </div>
                        <div class="col-md-4 mb-2">
                            <button class="btn btn-danger w-100" onclick="cancelarViaje(<?= $viaje['id'] ?>)">
                                <i class="fas fa-times-circle"></i> Cancelar Viaje
                            </button>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-4 mb-2">
                        <a href="<?= URL_APP ?>/administrador/viajes" class="btn btn-secondary w-100">
                            <i class="fas fa-arrow-left"></i> Volver a Viajes
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function completarViaje(viajeId) {
            if (!confirm('¿Marcar este viaje como completado? Todas las reservas confirmadas se marcarán como completadas.')) return;
            
            fetch('<?= URL_APP ?>/04_api/admin/completar-viaje.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({viaje_id: viajeId})
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    alert(data.mensaje);
                    location.reload();
                } else {
                    alert(data.mensaje || 'Error al completar el viaje');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error de conexión al servidor');
            });
        }

        function cancelarViaje(viajeId) {
            if (!confirm('¿CANCELAR este viaje? Se notificará a todos los pasajeros y se cancelarán las reservas.')) return;
            
            fetch('<?= URL_APP ?>/04_api/admin/cancelar-viaje.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({viaje_id: viajeId})
            })
            .then(response => response.json())
            .then(data => {
                if (data.exito) {
                    alert(data.mensaje);
                    location.reload();
                } else {
                    alert(data.mensaje || 'Error al cancelar el viaje');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error de conexión al servidor');
            });
        }
    </script>
</body>
</html>