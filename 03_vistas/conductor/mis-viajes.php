<?php
/**
 * Mis Viajes - Conductor
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado y sea conductor
if (!estaLogueado() || !esConductor()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Filtros
$filtro = $_GET['filtro'] ?? 'todos';
$whereCondiciones = ["v.conductor_id = ?"];
$parametros = [$usuario['id']];

switch ($filtro) {
    case 'activos':
        $whereCondiciones[] = "v.estado = 'activo' AND v.fecha_viaje >= CURDATE()";
        break;
    case 'completados':
        $whereCondiciones[] = "v.estado = 'completado'";
        break;
    case 'cancelados':
        $whereCondiciones[] = "v.estado = 'cancelado'";
        break;
}

$where = implode(' AND ', $whereCondiciones);

// Consultar viajes
$sql = "SELECT v.*, 
        ve.marca, ve.modelo, ve.placa,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as total_reservas,
        (SELECT SUM(cantidad_asientos) FROM reservas WHERE viaje_id = v.id AND estado = 'confirmada') as asientos_reservados,
        (SELECT SUM(precio_total) FROM reservas WHERE viaje_id = v.id AND estado IN ('confirmada', 'completada')) as ingresos_totales
        FROM viajes v
        LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
        WHERE $where
        ORDER BY v.fecha_viaje DESC, v.hora_salida DESC";

$viajes = $bd->obtenerTodos($sql, $parametros);

$titulo = 'Mis Viajes';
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
        /* Variables de colores profesionales para conductor */
        :root {
            --conductor-primary: #1e3a8a;
            --conductor-primary-dark: #1e40af;
            --conductor-secondary: #3b82f6;
            --conductor-accent: #60a5fa;
            --conductor-success: #10b981;
            --conductor-warning: #f59e0b;
            --conductor-danger: #ef4444;
            --conductor-light: #f8fafc;
            --conductor-dark: #1e293b;
            --conductor-gray: #64748b;
            --gradient-conductor: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);
            --shadow-conductor: 0 4px 20px rgba(30, 58, 138, 0.15);
            --border-conductor: rgba(30, 58, 138, 0.2);
        }

        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .page-header {
            background: var(--gradient-conductor);
            border-radius: 20px;
            padding: 2rem;
            color: white;
            box-shadow: var(--shadow-conductor);
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .page-header h2 {
            font-weight: 800;
            margin: 0;
            position: relative;
            z-index: 1;
            font-size: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-header h2 i {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .btn-primary-header {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.4);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary-header:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.6);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-conductor);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .card:hover {
            box-shadow: 0 8px 25px rgba(30, 58, 138, 0.15);
            transform: translateY(-4px);
        }

        .card-body {
            padding: 2rem;
        }

        .viaje-card {
            border-left: 5px solid;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .viaje-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-conductor);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .viaje-card:hover::before {
            opacity: 1;
        }

        .viaje-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(30, 58, 138, 0.2);
        }

        .viaje-card.activo {
            border-left-color: var(--conductor-success);
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.02) 0%, rgba(16, 185, 129, 0.01) 100%);
        }

        .viaje-card.completado {
            border-left-color: var(--conductor-gray);
            background: linear-gradient(135deg, rgba(100, 116, 139, 0.02) 0%, rgba(100, 116, 139, 0.01) 100%);
        }

        .viaje-card.cancelado {
            border-left-color: var(--conductor-danger);
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.02) 0%, rgba(239, 68, 68, 0.01) 100%);
        }

        .btn-group {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-conductor);
            padding: 0.5rem;
            display: flex;
            gap: 0.5rem;
        }

        .btn-group .btn {
            border-radius: 12px;
            padding: 0.8rem 1.2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-group .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(30, 58, 138, 0.2);
        }

        .btn-outline-primary {
            color: var(--conductor-primary);
            border-color: var(--conductor-primary);
        }

        .btn-outline-primary:hover {
            background: var(--conductor-primary);
            color: white;
            border-color: var(--conductor-primary);
        }

        .btn-outline-primary.active {
            background: var(--conductor-primary);
            color: white;
            border-color: var(--conductor-primary);
        }

        .btn-outline-success {
            color: var(--conductor-success);
            border-color: var(--conductor-success);
        }

        .btn-outline-success:hover {
            background: var(--conductor-success);
            color: white;
            border-color: var(--conductor-success);
        }

        .btn-outline-success.active {
            background: var(--conductor-success);
            color: white;
            border-color: var(--conductor-success);
        }

        .btn-outline-secondary {
            color: var(--conductor-gray);
            border-color: var(--conductor-gray);
        }

        .btn-outline-secondary:hover {
            background: var(--conductor-gray);
            color: white;
            border-color: var(--conductor-gray);
        }

        .btn-outline-secondary.active {
            background: var(--conductor-gray);
            color: white;
            border-color: var(--conductor-gray);
        }

        .btn-outline-danger {
            color: var(--conductor-danger);
            border-color: var(--conductor-danger);
        }

        .btn-outline-danger:hover {
            background: var(--conductor-danger);
            color: white;
            border-color: var(--conductor-danger);
        }

        .btn-outline-danger.active {
            background: var(--conductor-danger);
            color: white;
            border-color: var(--conductor-danger);
        }

        .badge {
            padding: 0.6rem 1rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge.bg-success {
            background: var(--conductor-success) !important;
        }

        .badge.bg-secondary {
            background: var(--conductor-gray) !important;
        }

        .badge.bg-danger {
            background: var(--conductor-danger) !important;
        }

        .card-title {
            color: var(--conductor-dark);
            font-weight: 700;
            margin-bottom: 1.5rem;
            font-size: 1.2rem;
            line-height: 1.4;
        }

        .card-title i {
            margin-right: 0.5rem;
        }

        .text-muted {
            color: var(--conductor-gray) !important;
            font-weight: 500;
        }

        hr {
            border-color: var(--border-conductor);
            margin: 1.5rem 0;
        }

        .btn {
            border-radius: 12px;
            padding: 0.6rem 1.2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--gradient-conductor);
            color: white;
        }

        .btn-primary:hover {
            background: var(--conductor-primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.4);
            color: white;
        }

        .btn-outline-primary {
            background: transparent;
            color: var(--conductor-primary);
            border: 2px solid var(--conductor-primary);
        }

        .btn-outline-primary:hover {
            background: var(--conductor-primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.4);
        }

        .btn-outline-danger {
            background: transparent;
            color: var(--conductor-danger);
            border: 2px solid var(--conductor-danger);
        }

        .btn-outline-danger:hover {
            background: var(--conductor-danger);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }

        .alert {
            border: none;
            border-radius: 16px;
            padding: 1.5rem 2rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(59, 130, 246, 0.05) 100%);
            color: var(--conductor-secondary);
            border-left: 4px solid var(--conductor-secondary);
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
            color: var(--conductor-success);
            border-left: 4px solid var(--conductor-success);
        }

        .d-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.8rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                padding: 1.5rem;
                text-align: center;
            }

            .page-header h2 {
                font-size: 1.5rem;
                justify-content: center;
            }

            .btn-primary-header {
                width: 100%;
                margin-top: 1rem;
                justify-content: center;
            }

            .btn-group {
                flex-wrap: wrap;
                justify-content: center;
            }

            .btn-group .btn {
                flex: 1;
                min-width: 120px;
            }

            .card-body {
                padding: 1.5rem;
            }

            .d-grid {
                grid-template-columns: 1fr;
            }

            .viaje-card .row {
                font-size: 0.9rem;
            }
        }

        /* Animaciones */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .viaje-card {
            animation: slideInUp 0.6s ease-out;
        }

        .viaje-card:nth-child(1) { animation-delay: 0.1s; }
        .viaje-card:nth-child(2) { animation-delay: 0.2s; }
        .viaje-card:nth-child(3) { animation-delay: 0.3s; }
        .viaje-card:nth-child(4) { animation-delay: 0.4s; }
        .viaje-card:nth-child(5) { animation-delay: 0.5s; }
        .viaje-card:nth-child(6) { animation-delay: 0.6s; }
    </style>
</head>
<body>
   <?php include __DIR__ . '/../includes/navbar-conductor.php'; ?>

    <div class="container mt-4 mb-5">
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-route"></i> <?= $titulo ?></h2>
                </div>
                <div class="col-md-4 text-end">
                    <a href="crear-viaje.php" class="btn-primary-header">
                        <i class="fas fa-plus"></i> Crear Viaje
                    </a>
                </div>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if (isset($_SESSION['mensaje_exito'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= $_SESSION['mensaje_exito'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['mensaje_exito']); ?>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="?filtro=todos" class="btn btn-outline-primary <?= $filtro === 'todos' ? 'active' : '' ?>">
                        <i class="fas fa-list"></i> Todos
                    </a>
                    <a href="?filtro=activos" class="btn btn-outline-success <?= $filtro === 'activos' ? 'active' : '' ?>">
                        <i class="fas fa-check-circle"></i> Activos
                    </a>
                    <a href="?filtro=completados" class="btn btn-outline-secondary <?= $filtro === 'completados' ? 'active' : '' ?>">
                        <i class="fas fa-flag-checkered"></i> Completados
                    </a>
                    <a href="?filtro=cancelados" class="btn btn-outline-danger <?= $filtro === 'cancelados' ? 'active' : '' ?>">
                        <i class="fas fa-times-circle"></i> Cancelados
                    </a>
                </div>
            </div>
        </div>

        <!-- Lista de viajes -->
        <?php if (empty($viajes)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> No tienes viajes en esta categoría.
                <a href="crear-viaje.php">Crea tu primer viaje</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($viajes as $viaje): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card viaje-card <?= $viaje['estado'] ?> h-100 shadow-sm">
                            <div class="card-body">
                                <!-- Estado -->
                                <?php
                                $estadoClass = [
                                    'activo' => 'success',
                                    'completado' => 'secondary',
                                    'cancelado' => 'danger'
                                ];
                                $estadoTexto = [
                                    'activo' => 'Activo',
                                    'completado' => 'Completado',
                                    'cancelado' => 'Cancelado'
                                ];
                                ?>
                                <span class="badge bg-<?= $estadoClass[$viaje['estado']] ?> mb-2">
                                    <?= $estadoTexto[$viaje['estado']] ?>
                                </span>

                                <!-- Ruta -->
                                <h5 class="card-title">
                                    <i class="fas fa-map-marker-alt text-success"></i> 
                                    <?= htmlspecialchars($viaje['origen']) ?>
                                    <br>
                                    <i class="fas fa-arrow-down text-muted small"></i>
                                    <br>
                                    <i class="fas fa-map-marker-alt text-danger"></i> 
                                    <?= htmlspecialchars($viaje['destino']) ?>
                                </h5>

                                <!-- Fecha y hora -->
                                <p class="text-muted mb-2">
                                    <i class="fas fa-calendar"></i> <?= formatearFecha($viaje['fecha_viaje'], 'corto') ?>
                                    <br>
                                    <i class="fas fa-clock"></i> <?= date('g:i A', strtotime($viaje['hora_salida'])) ?>
                                </p>

                                <!-- Vehículo -->
                                <?php if ($viaje['marca']): ?>
                                    <p class="mb-2 small">
                                        <i class="fas fa-car"></i> 
                                        <?= htmlspecialchars($viaje['marca'] . ' ' . $viaje['modelo']) ?>
                                    </p>
                                <?php endif; ?>

                                <hr>

                                <!-- Estadísticas -->
                                <div class="row text-center mb-3">
                                    <div class="col-4">
                                        <strong class="d-block"><?= $viaje['total_reservas'] ?? 0 ?></strong>
                                        <small class="text-muted">Reservas</small>
                                    </div>
                                    <div class="col-4">
                                        <strong class="d-block">
                                            <?= $viaje['asientos_reservados'] ?? 0 ?>/<?= $viaje['asientos_totales'] ?>
                                        </strong>
                                        <small class="text-muted">Asientos</small>
                                    </div>
                                    <div class="col-4">
                                        <strong class="d-block text-success">
                                            <?= formatearPrecio($viaje['ingresos_totales'] ?? 0) ?>
                                        </strong>
                                        <small class="text-muted">Ingresos</small>
                                    </div>
                                </div>

                                <!-- Botones de acción -->
                                <div class="d-grid gap-2">
                                    <?php if ($viaje['estado'] === 'activo' && $viaje['fecha_viaje'] >= date('Y-m-d')): ?>
                                        <a href="viaje-en-curso.php?id=<?= $viaje['id'] ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye"></i> Ver Detalles
                                        </a>
                                        <button class="btn btn-outline-danger btn-sm" 
                                                onclick="cancelarViaje(<?= $viaje['id'] ?>)">
                                            <i class="fas fa-times"></i> Cancelar Viaje
                                        </button>
                                    <?php else: ?>
                                        <a href="viaje-en-curso.php?id=<?= $viaje['id'] ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-eye"></i> Ver Detalles
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

   <?php include __DIR__ . '/../includes/pie-conductor.php'; ?>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cancelarViaje(viajeId) {
            if (!confirm('¿Estás seguro de cancelar este viaje? Esta acción no se puede deshacer.')) {
                return;
            }

            fetch('../04_api/viajes/cancelar.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ viaje_id: viajeId })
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
                alert('Error de conexión');
            });
        }
    </script>
</body>
</html>