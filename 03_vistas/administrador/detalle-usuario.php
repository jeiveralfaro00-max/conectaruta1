<?php
/**
 * Detalle Completo de Usuario - Administrador
 * Vista detallada de pasajeros y conductores con toda la información y acciones administrativas
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuarioId = $_GET['id'] ?? 0;

// Debugging para identificar el problema
error_log("=== DETALLE DE USUARIO DEBUG ===");
error_log("ID recibido por GET: " . $usuarioId);
error_log("ID de sesión del admin: " . ($_SESSION['id_usuario'] ?? 'no definido'));
error_log("GET completo: " . print_r($_GET, true));

// Validar que el ID sea un número válido
if (!is_numeric($usuarioId) || $usuarioId <= 0) {
    $_SESSION['mensaje_error'] = 'ID de usuario inválido';
    header('Location: ' . URL_APP . '/administrador/usuarios');
    exit;
}

// Obtener información del usuario seleccionado (NO del admin logueado)
$sql = "SELECT * FROM usuarios WHERE id = ?";
$usuario = $bd->obtenerUno($sql, [$usuarioId]);

error_log("Usuario encontrado en BD: " . ($usuario ? 'SÍ - ID: ' . $usuario['id'] : 'NO'));

if (!$usuario) {
    $_SESSION['mensaje_error'] = 'Usuario no encontrado';
    header('Location: ' . URL_APP . '/administrador/usuarios');
    exit;
}

// Obtener estadísticas según tipo de usuario
if ($usuario['tipo_usuario'] === 'conductor') {
    // Estadísticas de conductor
    $sqlStats = "SELECT
        (SELECT COUNT(*) FROM viajes WHERE conductor_id = ?) as total_viajes,
        (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'activo') as viajes_activos,
        (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'completado') as viajes_completados,
        (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'cancelado') as viajes_cancelados,
        (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = ?) as calificacion_promedio,
        (SELECT COUNT(*) FROM valoraciones WHERE conductor_id = ?) as total_valoraciones,
        (SELECT COUNT(*) FROM vehiculos WHERE conductor_id = ? AND estado = 'activo') as vehiculos_activos,
        (SELECT SUM(r.precio_total) FROM reservas r
         INNER JOIN viajes v ON r.viaje_id = v.id
         WHERE v.conductor_id = ? AND r.estado = 'completada') as ingresos_totales
        FROM usuarios WHERE id = ? LIMIT 1";

    $stats = $bd->obtenerUno($sqlStats, array_fill(0, 9, $usuarioId));

    // Obtener vehículos
    $sqlVehiculos = "SELECT * FROM vehiculos WHERE conductor_id = ? ORDER BY fecha_registro DESC";
    $vehiculos = $bd->obtenerTodos($sqlVehiculos, [$usuarioId]);

    // Obtener últimos viajes
    $sqlViajes = "SELECT v.*,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as total_reservas
        FROM viajes v
        WHERE v.conductor_id = ?
        ORDER BY v.fecha_viaje DESC
        LIMIT 10";
    $viajes = $bd->obtenerTodos($sqlViajes, [$usuarioId]);

    // Obtener valoraciones recientes
    $sqlValoraciones = "SELECT val.*, u.nombre as pasajero_nombre, v.origen, v.destino
        FROM valoraciones val
        INNER JOIN usuarios u ON val.pasajero_id = u.id
        INNER JOIN viajes v ON val.viaje_id = v.id
        WHERE val.conductor_id = ?
        ORDER BY val.fecha_valoracion DESC
        LIMIT 5";
    $valoraciones = $bd->obtenerTodos($sqlValoraciones, [$usuarioId]);

} else {
    // Estadísticas de pasajero
    $sqlStats = "SELECT
        (SELECT COUNT(*) FROM reservas WHERE pasajero_id = ?) as total_reservas,
        (SELECT COUNT(*) FROM reservas WHERE pasajero_id = ? AND estado = 'confirmada') as reservas_activas,
        (SELECT COUNT(*) FROM reservas WHERE pasajero_id = ? AND estado = 'completada') as reservas_completadas,
        (SELECT COUNT(*) FROM reservas WHERE pasajero_id = ? AND estado = 'cancelada') as reservas_canceladas,
        (SELECT SUM(precio_total) FROM reservas WHERE pasajero_id = ? AND estado IN ('confirmada', 'completada')) as gasto_total,
        (SELECT COUNT(*) FROM favoritos WHERE usuario_id = ?) as total_favoritos
        FROM usuarios WHERE id = ? LIMIT 1";

    $stats = $bd->obtenerUno($sqlStats, array_fill(0, 7, $usuarioId));

    // Obtener últimas reservas
    $sqlReservas = "SELECT r.*, v.origen, v.destino, v.fecha_viaje, v.hora_salida,
        c.nombre as conductor_nombre
        FROM reservas r
        INNER JOIN viajes v ON r.viaje_id = v.id
        INNER JOIN usuarios c ON v.conductor_id = c.id
        WHERE r.pasajero_id = ?
        ORDER BY r.fecha_reserva DESC
        LIMIT 10";
    $reservas = $bd->obtenerTodos($sqlReservas, [$usuarioId]);

    // Obtener conductores favoritos
    $sqlFavoritos = "SELECT f.*, u.nombre as conductor_nombre, u.foto_perfil as conductor_foto
        FROM favoritos f
        INNER JOIN usuarios u ON f.conductor_id = u.id
        WHERE f.usuario_id = ?
        ORDER BY f.fecha_agregado DESC
        LIMIT 5";
    $favoritos = $bd->obtenerTodos($sqlFavoritos, [$usuarioId]);
}

$titulo = 'Detalle de Usuario';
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
        /* Variables de colores para administrador */
        :root {
            --admin-primary: #000000;
            --admin-secondary: #1a1a1a;
            --admin-tertiary: #2d2d2d;
            --admin-quaternary: #404040;
            --admin-light: #f8f9fa;
            --admin-white: #ffffff;
            --admin-gray-light: #e9ecef;
            --admin-gray: #6c757d;
            --admin-gray-dark: #343a40;
            --admin-accent-blue: #007bff;
            --admin-accent-green: #28a745;
            --admin-accent-red: #dc3545;
            --admin-accent-yellow: #ffc107;
            --admin-accent-orange: #fd7e14;
            --admin-accent-purple: #6f42c1;
            --admin-gradient: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #2d2d2d 100%);
            --admin-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            --admin-border: rgba(0, 0, 0, 0.1);
        }

        body {
            background: var(--admin-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        /* Header principal */
        .admin-header {
            background: var(--admin-gradient);
            color: var(--admin-white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--admin-shadow);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .admin-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }

        .admin-header-content {
            position: relative;
            z-index: 2;
        }

        /* Perfil del usuario */
        .user-profile {
            background: var(--admin-white);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--admin-shadow);
            margin-bottom: 2rem;
            border: 1px solid var(--admin-border);
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--admin-primary);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .user-info h3 {
            color: var(--admin-primary);
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem;
            color: var(--admin-gray-dark);
        }

        .info-item i {
            width: 20px;
            margin-right: 10px;
            color: var(--admin-accent-blue);
        }

        /* Tarjetas de estadísticas */
        .stat-card {
            background: var(--admin-white);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--admin-border);
            transition: all 0.3s ease;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--admin-shadow);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--admin-primary);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: var(--admin-gray);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Acciones administrativas */
        .action-card {
            background: var(--admin-white);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--admin-border);
        }

        .action-buttons {
            display: grid;
            gap: 0.75rem;
        }

        .btn-action {
            padding: 0.75rem 1rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .btn-danger {
            background: var(--admin-accent-red);
            color: var(--admin-white);
        }

        .btn-warning {
            background: var(--admin-accent-yellow);
            color: var(--admin-primary);
        }

        .btn-success {
            background: var(--admin-accent-green);
            color: var(--admin-white);
        }

        .btn-primary {
            background: var(--admin-accent-blue);
            color: var(--admin-white);
        }

        .btn-secondary {
            background: var(--admin-gray);
            color: var(--admin-white);
        }

        /* Tablas */
        .table-admin {
            background: var(--admin-white);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--admin-border);
        }

        .table-admin thead {
            background: var(--admin-gradient);
            color: var(--admin-white);
        }

        .table-admin th {
            border: none;
            padding: 1rem;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table-admin td {
            border-top: 1px solid var(--admin-border);
            padding: 1rem;
            vertical-align: middle;
        }

        .table-admin tbody tr:hover {
            background: var(--admin-light);
        }

        /* Badges */
        .badge-admin {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-conductor {
            background: var(--admin-accent-yellow);
            color: var(--admin-primary);
        }

        .badge-pasajero {
            background: var(--admin-accent-blue);
            color: var(--admin-white);
        }

        .badge-admin {
            background: var(--admin-accent-red);
            color: var(--admin-white);
        }

        .badge-activo {
            background: var(--admin-accent-green);
            color: var(--admin-white);
        }

        .badge-inactivo {
            background: var(--admin-gray);
            color: var(--admin-white);
        }

        .badge-bloqueado {
            background: var(--admin-accent-red);
            color: var(--admin-white);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-header {
                padding: 1.5rem;
            }

            .user-profile {
                padding: 1rem;
            }

            .stat-number {
                font-size: 1.5rem;
            }
        }

        /* Loading spinner */
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container-fluid mt-4 mb-5">
        <!-- Header principal -->
        <div class="admin-header">
            <div class="admin-header-content">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="mb-2">
                            <i class="fas fa-user-circle me-3"></i>
                            Detalle de Usuario
                        </h1>
                        <p class="mb-0 opacity-75">
                            Información completa y acciones administrativas para el usuario seleccionado
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="<?= URL_APP ?>/administrador/usuarios" class="btn btn-light">
                            <i class="fas fa-arrow-left me-2"></i>
                            Volver a Usuarios
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Perfil del usuario -->
        <div class="user-profile">
            <div class="row align-items-center">
                <div class="col-md-3 text-center">
                    <?php
                    error_log("DEBUG - Mostrando foto para usuario ID: " . $usuario['id'] . " - Email: " . $usuario['email']);
                    $fotoUrl = !empty($usuario['foto_perfil'])
                        ? URL_SUBIDAS . 'perfiles/' . htmlspecialchars($usuario['foto_perfil'])
                        : URL_APP . '/08_publico/img/avatar-default.png';
                    ?>
                    <img src="<?= $fotoUrl ?>" alt="Usuario" class="profile-avatar mb-3">
                    <div class="mb-2">
                        <span class="badge-admin badge-<?=
                            $usuario['tipo_usuario'] === 'conductor' ? 'conductor' :
                            ($usuario['tipo_usuario'] === 'admin' ? 'admin' : 'pasajero')
                        ?>">
                            <i class="fas fa-<?= $usuario['tipo_usuario'] === 'conductor' ? 'car' : 'user' ?>"></i>
                            <?= ucfirst($usuario['tipo_usuario']) ?>
                        </span>
                    </div>
                    <div>
                        <span class="badge-admin badge-<?=
                            $usuario['estado'] === 'activo' ? 'activo' :
                            ($usuario['estado'] === 'bloqueado' ? 'bloqueado' : 'inactivo')
                        ?>">
                            <?= ucfirst($usuario['estado']) ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-6">
                    <h3>
                        <?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']) ?>
                        <?php if ($usuario['verificado']): ?>
                            <i class="fas fa-check-circle text-success ms-2" title="Verificado"></i>
                        <?php endif; ?>
                    </h3>

                    <div class="user-info">
                        <div class="info-item">
                            <i class="fas fa-envelope"></i>
                            <span><?= htmlspecialchars($usuario['email']) ?></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-phone"></i>
                            <span><?= htmlspecialchars($usuario['telefono'] ?? 'No registrado') ?></span>
                        </div>
                        <?php if (!empty($usuario['fecha_nacimiento'])): ?>
                        <div class="info-item">
                            <i class="fas fa-birthday-cake"></i>
                            <span><?= formatearFecha($usuario['fecha_nacimiento'], 'corto') ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="info-item">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Miembro desde <?= formatearFecha($usuario['fecha_registro'], 'corto') ?></span>
                        </div>
                        <?php if (!empty($usuario['ultima_conexion'])): ?>
                        <div class="info-item">
                            <i class="fas fa-clock"></i>
                            <span>Última conexión: <?= formatearFecha($usuario['ultima_conexion'], 'completo') ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="action-card">
                        <h5 class="mb-3">
                            <i class="fas fa-tools me-2"></i>
                            Acciones Administrativas
                        </h5>
                        <div class="action-buttons">
                            <a href="<?= URL_APP ?>/perfil-conductor?id=<?= $usuario['id'] ?>"
                               class="btn-action btn-primary">
                                <i class="fas fa-user"></i>
                                Ver Perfil Público
                            </a>

                            <?php if ($usuario['estado'] === 'activo'): ?>
                                <button class="btn-action btn-warning" onclick="cambiarEstado(<?= $usuario['id'] ?>, 'inactivo')">
                                    <i class="fas fa-pause"></i>
                                    Desactivar
                                </button>
                                <button class="btn-action btn-danger" onclick="cambiarEstado(<?= $usuario['id'] ?>, 'bloqueado')">
                                    <i class="fas fa-lock"></i>
                                    Bloquear
                                </button>
                            <?php else: ?>
                                <button class="btn-action btn-success" onclick="cambiarEstado(<?= $usuario['id'] ?>, 'activo')">
                                    <i class="fas fa-play"></i>
                                    Activar
                                </button>
                            <?php endif; ?>

                            <?php if ($usuario['tipo_usuario'] === 'conductor' && !$usuario['verificado']): ?>
                                <button class="btn-action btn-secondary" onclick="verificarConductor(<?= $usuario['id'] ?>)">
                                    <i class="fas fa-check"></i>
                                    Verificar Conductor
                                </button>
                            <?php endif; ?>

                            <?php if ($usuario['id'] != $_SESSION['id_usuario']): ?>
                                <button class="btn-action btn-danger" onclick="eliminarUsuario(<?= $usuario['id'] ?>)">
                                    <i class="fas fa-trash"></i>
                                    Eliminar Usuario
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <?php if ($usuario['tipo_usuario'] === 'conductor'): ?>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-route"></i>
                        </div>
                        <div class="stat-number"><?= $stats['total_viajes'] ?? 0 ?></div>
                        <div class="stat-label">Total Viajes</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-number"><?= $stats['viajes_completados'] ?? 0 ?></div>
                        <div class="stat-label">Viajes Completados</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-number"><?= number_format($stats['calificacion_promedio'] ?? 0, 1) ?></div>
                        <div class="stat-label">Calificación Promedio</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="fas fa-car"></i>
                        </div>
                        <div class="stat-number"><?= $stats['vehiculos_activos'] ?? 0 ?></div>
                        <div class="stat-label">Vehículos Activos</div>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <div class="stat-number"><?= $stats['total_reservas'] ?? 0 ?></div>
                        <div class="stat-label">Total Reservas</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-number"><?= $stats['reservas_completadas'] ?? 0 ?></div>
                        <div class="stat-label">Viajes Completados</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="stat-number"><?= $stats['total_favoritos'] ?? 0 ?></div>
                        <div class="stat-label">Conductores Favoritos</div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon bg-info bg-opacity-10 text-info">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-number"><?= formatearPrecio($stats['gasto_total'] ?? 0) ?></div>
                        <div class="stat-label">Gasto Total</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Información específica por tipo -->
        <?php if ($usuario['tipo_usuario'] === 'conductor'): ?>
            <!-- Vehículos -->
            <?php if (!empty($vehiculos)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="table-admin">
                        <div class="p-3">
                            <h5 class="mb-3">
                                <i class="fas fa-car me-2"></i>
                                Vehículos Registrados
                            </h5>
                        </div>
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Marca</th>
                                    <th>Modelo</th>
                                    <th>Placa</th>
                                    <th>Año</th>
                                    <th>Color</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehiculos as $vehiculo): ?>
                                <tr>
                                    <td><?= htmlspecialchars($vehiculo['marca']) ?></td>
                                    <td><?= htmlspecialchars($vehiculo['modelo']) ?></td>
                                    <td><?= htmlspecialchars($vehiculo['placa']) ?></td>
                                    <td><?= htmlspecialchars($vehiculo['anio']) ?></td>
                                    <td><?= htmlspecialchars($vehiculo['color']) ?></td>
                                    <td>
                                        <span class="badge-admin badge-<?= $vehiculo['estado'] === 'activo' ? 'activo' : 'inactivo' ?>">
                                            <?= ucfirst($vehiculo['estado']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Últimos viajes -->
            <?php if (!empty($viajes)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="table-admin">
                        <div class="p-3">
                            <h5 class="mb-3">
                                <i class="fas fa-route me-2"></i>
                                Últimos Viajes
                            </h5>
                        </div>
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Origen</th>
                                    <th>Destino</th>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Precio</th>
                                    <th>Reservas</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($viajes as $viaje): ?>
                                <tr>
                                    <td><?= htmlspecialchars($viaje['origen']) ?></td>
                                    <td><?= htmlspecialchars($viaje['destino']) ?></td>
                                    <td><?= formatearFecha($viaje['fecha_viaje'], 'corto') ?></td>
                                    <td><?= htmlspecialchars($viaje['hora_salida']) ?></td>
                                    <td><?= formatearPrecio($viaje['precio']) ?></td>
                                    <td><?= $viaje['total_reservas'] ?? 0 ?></td>
                                    <td>
                                        <span class="badge-admin badge-<?= $viaje['estado'] === 'activo' ? 'activo' : 'inactivo' ?>">
                                            <?= ucfirst($viaje['estado']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Valoraciones -->
            <?php if (!empty($valoraciones)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="table-admin">
                        <div class="p-3">
                            <h5 class="mb-3">
                                <i class="fas fa-star me-2"></i>
                                Valoraciones Recientes
                            </h5>
                        </div>
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Pasajero</th>
                                    <th>Ruta</th>
                                    <th>Calificación</th>
                                    <th>Comentario</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($valoraciones as $valoracion): ?>
                                <tr>
                                    <td><?= htmlspecialchars($valoracion['pasajero_nombre']) ?></td>
                                    <td><?= htmlspecialchars($valoracion['origen']) ?> → <?= htmlspecialchars($valoracion['destino']) ?></td>
                                    <td>
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?= $i <= $valoracion['calificacion'] ? 'text-warning' : 'text-muted' ?>"></i>
                                        <?php endfor; ?>
                                    </td>
                                    <td><?= htmlspecialchars($valoracion['comentario'] ?? 'Sin comentario') ?></td>
                                    <td><?= formatearFecha($valoracion['fecha_valoracion'], 'corto') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- Pasajero - Últimas reservas -->
            <?php if (!empty($reservas)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="table-admin">
                        <div class="p-3">
                            <h5 class="mb-3">
                                <i class="fas fa-ticket-alt me-2"></i>
                                Últimas Reservas
                            </h5>
                        </div>
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Conductor</th>
                                    <th>Ruta</th>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Precio</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservas as $reserva): ?>
                                <tr>
                                    <td><?= htmlspecialchars($reserva['conductor_nombre']) ?></td>
                                    <td><?= htmlspecialchars($reserva['origen']) ?> → <?= htmlspecialchars($reserva['destino']) ?></td>
                                    <td><?= formatearFecha($reserva['fecha_viaje'], 'corto') ?></td>
                                    <td><?= htmlspecialchars($reserva['hora_salida']) ?></td>
                                    <td><?= formatearPrecio($reserva['precio_total']) ?></td>
                                    <td>
                                        <span class="badge-admin badge-<?= $reserva['estado'] === 'confirmada' ? 'activo' : 'inactivo' ?>">
                                            <?= ucfirst($reserva['estado']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Conductores favoritos -->
            <?php if (!empty($favoritos)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="table-admin">
                        <div class="p-3">
                            <h5 class="mb-3">
                                <i class="fas fa-heart me-2"></i>
                                Conductores Favoritos
                            </h5>
                        </div>
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th>Conductor</th>
                                    <th>Fecha Agregado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($favoritos as $favorito): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="<?= !empty($favorito['conductor_foto']) ? URL_SUBIDAS . 'perfiles/' . htmlspecialchars($favorito['conductor_foto']) : URL_APP . '/08_publico/img/avatar-default.png' ?>"
                                                 alt="Conductor" class="rounded-circle me-2" width="40" height="40">
                                            <?= htmlspecialchars($favorito['conductor_nombre']) ?>
                                        </div>
                                    </td>
                                    <td><?= formatearFecha($favorito['fecha_agregado'], 'corto') ?></td>
                                    <td>
                                        <a href="<?= URL_APP ?>/perfil-conductor?id=<?= $favorito['conductor_id'] ?>"
                                           class="btn btn-sm btn-primary">
                                            <i class="fas fa-user"></i>
                                            Ver Perfil
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cambiarEstado(usuarioId, nuevoEstado) {
            const mensajes = {
                'activo': '¿Activar este usuario?',
                'inactivo': '¿Desactivar este usuario?',
                'bloqueado': '¿BLOQUEAR este usuario? No podrá acceder al sistema.'
            };

            if (confirm(mensajes[nuevoEstado])) {
                fetch('<?= URL_APP ?>/api/admin/cambiar-estado-usuario', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        usuario_id: usuarioId,
                        estado: nuevoEstado
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'No se pudo cambiar el estado'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error de conexión. Intenta nuevamente.');
                });
            }
        }

        function eliminarUsuario(usuarioId) {
            if (confirm('¿Estás seguro de ELIMINAR este usuario? Esta acción no se puede deshacer.')) {
                fetch('<?= URL_APP ?>/api/admin/eliminar-usuario', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        usuario_id: usuarioId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = '<?= URL_APP ?>/administrador/usuarios?mensaje=Usuario eliminado correctamente';
                    } else {
                        alert('Error: ' + (data.message || 'No se pudo eliminar el usuario'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error de conexión. Intenta nuevamente.');
                });
            }
        }

        function verificarConductor(usuarioId) {
            if (confirm('¿Verificar este conductor como aprobado?')) {
                fetch('<?= URL_APP ?>/api/admin/verificar-conductor', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        conductor_id: usuarioId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'No se pudo verificar el conductor'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error de conexión. Intenta nuevamente.');
                });
            }
        }
    </script>
</body>
</html>