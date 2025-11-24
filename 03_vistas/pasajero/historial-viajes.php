<?php
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado()) {
    redirigir('/login');
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// SQL para obtener el historial de viajes del pasajero
$sqlHistorial = "SELECT v.*,
                v.precio_por_asiento as precio,
                u.nombre as conductor_nombre,
                u.foto_perfil,
                u.telefono as conductor_telefono,
                ve.marca, ve.modelo, ve.placa, ve.color,
                (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = u.id) as calificacion_conductor,
                r.estado as estado_reserva,
                r.fecha_reserva,
                r.pasajeros,
                r.precio_total,
                r.punto_encuentro,
                r.metodo_pago,
                r.calificacion as calificacion_dada,
                r.comentario as comentario_dado
                FROM viajes v
                INNER JOIN usuarios u ON v.conductor_id = u.id
                LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
                LEFT JOIN reservas r ON r.viaje_id = v.id AND r.pasajero_id = ?
                WHERE r.pasajero_id = ?
                ORDER BY r.fecha_reserva DESC, v.fecha_viaje DESC
                LIMIT 20";

$historialViajes = $bd->obtenerTodos($sqlHistorial, [$usuario['id'], $usuario['id']]);

// Estadísticas del pasajero
$sqlEstadisticas = "SELECT
                    COUNT(*) as total_viajes,
                    SUM(r.precio_total) as total_gastado,
                    AVG(r.calificacion) as promedio_calificacion_dada,
                    COUNT(CASE WHEN v.fecha_viaje >= CURDATE() - INTERVAL 30 DAY THEN 1 END) as viajes_ultimo_mes
                    FROM reservas r
                    INNER JOIN viajes v ON r.viaje_id = v.id
                    WHERE r.pasajero_id = ? AND r.estado = 'completado'";

$estadisticas = $bd->obtenerUno($sqlEstadisticas, [$usuario['id']]);

$titulo = 'Historial de Viajes';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Viajes - ConectaRuta</title>
    <meta name="description" content="Tu historial completo de viajes realizados en ConectaRuta">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Animate.css -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <!-- Sistema de Temas Dark Moderno -->
    <link rel="stylesheet" href="<?= URL_APP ?>/08_publico/css/pasajero-dark-theme.css">
    <script src="<?= URL_APP ?>/08_publico/js/theme-manager.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-secondary);
            min-height: 100vh;
            color: var(--text-primary);
            padding-bottom: 2rem;
        }

        .hero-section {
            background: var(--backdrop-glass);
            backdrop-filter: var(--backdrop-blur);
            padding: 2rem 0;
            box-shadow: var(--shadow-lg);
            margin-bottom: 2rem;
        }

        .hero-title {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .hero-subtitle {
            color: var(--text-secondary);
            margin-bottom: 0;
        }

        .stats-card {
            background: var(--bg-glass);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--shadow-lg);
            transition: var(--transition-smooth);
            border-left: 4px solid var(--primary-color);
            height: 100%;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
            border-color: var(--accent-blue);
        }

        .stats-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            background: var(--primary-light);
            color: var(--text-inverse);
        }

        .stats-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .stats-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .viaje-card {
            background: var(--bg-glass);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-md);
            transition: var(--transition-smooth);
            border-left: 4px solid var(--primary-color);
            position: relative;
            overflow: hidden;
        }

        .viaje-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--accent-blue);
        }

        .viaje-card.completado {
            border-left-color: var(--success-color);
            background: var(--bg-glass);
        }

        .viaje-card.cancelado {
            border-left-color: var(--danger-color);
            background: var(--bg-glass);
        }

        .viaje-card.pendiente {
            border-left-color: var(--warning-color);
            background: var(--bg-glass);
        }

        .estado-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .estado-badge.completado {
            background: #10b981;
            color: white;
        }

        .estado-badge.cancelado {
            background: #ef4444;
            color: white;
        }

        .estado-badge.pendiente {
            background: #f59e0b;
            color: white;
        }

        .ruta-text {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .conductor-info {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .conductor-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
            margin-right: 1rem;
        }

        .conductor-details h6 {
            margin: 0;
            color: #1f2937;
            font-weight: 600;
        }

        .conductor-details small {
            color: #6b7280;
        }

        .stars {
            color: #ffc107;
            font-size: 0.9rem;
        }

        .viaje-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            font-size: 0.9rem;
        }

        .detail-item i {
            color: var(--primary-color);
            margin-right: 0.5rem;
            width: 20px;
        }

        .precio-highlight {
            font-size: 1.5rem;
            font-weight: bold;
            color: #10b981;
        }

        .calificacion-section {
            background: #f8fafc;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
        }

        .calificacion-dada {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .empty-state {
            background: var(--bg-glass);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 4rem 3rem;
            text-align: center;
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
        }

        .empty-state::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient-primary);
            border-radius: 20px 20px 0 0;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--primary-light);
            margin-bottom: 1.5rem;
            display: block;
            animation: float 3s ease-in-out infinite;
        }

        .empty-state h3 {
            color: var(--text-primary);
            margin-bottom: 1rem;
            font-weight: 700;
            font-size: 1.8rem;
        }

        .empty-state p {
            color: var(--text-secondary);
            margin-bottom: 2rem;
            font-size: 1.1rem;
            line-height: 1.6;
        }

        .btn-volver {
            background: var(--gradient-primary);
            border: none;
            padding: 15px 30px;
            border-radius: 25px;
            color: var(--text-inverse);
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition-smooth);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            box-shadow: var(--shadow-lg);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-volver:hover {
            background: var(--primary-color);
            color: var(--text-inverse);
            transform: translateY(-3px);
            box-shadow: var(--shadow-xl);
        }

        .btn-volver i {
            margin-right: 10px;
            font-size: 1.1rem;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 1.5rem;
            }

            .stats-number {
                font-size: 1.5rem;
            }

            .viaje-details {
                grid-template-columns: 1fr;
            }

            .estado-badge {
                position: static;
                margin-bottom: 1rem;
                display: inline-block;
            }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<!-- Hero Section -->
<div class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="hero-title animate__animated animate__fadeInLeft">
                    <i class="fas fa-history me-3 text-primary"></i>
                    Historial de Viajes
                </h1>
                <p class="hero-subtitle animate__animated animate__fadeInLeft animate__delay-1s">
                    Revisa todos tus viajes realizados en ConectaRuta
                </p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <a href="<?= URL_APP ?>/pasajero/panel" class="btn-volver animate__animated animate__fadeInRight">
                    <i class="fas fa-arrow-left"></i> Volver al Panel
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <!-- Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card animate__animated animate__fadeInUp">
                <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-route"></i>
                </div>
                <div class="stats-number"><?= $estadisticas['total_viajes'] ?? 0 ?></div>
                <div class="stats-label">Viajes Totales</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card animate__animated animate__fadeInUp animate__delay-1s">
                <div class="stats-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stats-number">$<?= number_format($estadisticas['total_gastado'] ?? 0, 0, '.', '.') ?></div>
                <div class="stats-label">Total Gastado</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card animate__animated animate__fadeInUp animate__delay-2s">
                <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stats-number"><?= $estadisticas['promedio_calificacion_dada'] ? number_format($estadisticas['promedio_calificacion_dada'], 1) : 'N/A' ?></div>
                <div class="stats-label">Calificación Promedio</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="stats-card animate__animated animate__fadeInUp animate__delay-3s">
                <div class="stats-icon bg-info bg-opacity-10 text-info">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stats-number"><?= $estadisticas['viajes_ultimo_mes'] ?? 0 ?></div>
                <div class="stats-label">Viajes Último Mes</div>
            </div>
        </div>
    </div>

    <!-- Lista de Viajes -->
    <div class="row">
        <div class="col-12">
            <?php if (!empty($historialViajes)): ?>
                <?php foreach ($historialViajes as $index => $viaje): ?>
                    <div class="viaje-card <?= $viaje['estado_reserva'] ?> animate__animated animate__fadeInUp"
                         style="animation-delay: <?= $index * 0.1 ?>s">

                        <?php
                        $estadoClass = '';
                        $estadoText = '';
                        switch ($viaje['estado_reserva']) {
                            case 'completado':
                                $estadoClass = 'completado';
                                $estadoText = 'Completado';
                                break;
                            case 'cancelado':
                                $estadoClass = 'cancelado';
                                $estadoText = 'Cancelado';
                                break;
                            case 'pendiente':
                                $estadoClass = 'pendiente';
                                $estadoText = 'Pendiente';
                                break;
                            default:
                                $estadoClass = 'pendiente';
                                $estadoText = $viaje['estado_reserva'];
                        }
                        ?>

                        <span class="estado-badge <?= $estadoClass ?>"><?= $estadoText ?></span>

                        <!-- Ruta -->
                        <div class="ruta-text">
                            <i class="fas fa-map-marker-alt text-success me-2"></i>
                            <?= htmlspecialchars($viaje['origen']) ?>
                            <i class="fas fa-arrow-right mx-3 text-muted"></i>
                            <?= htmlspecialchars($viaje['destino']) ?>
                        </div>

                        <!-- Conductor -->
                        <div class="conductor-info">
                            <?php
                            $fotoConductor = !empty($viaje['foto_perfil'])
                                ? URL_SUBIDAS . $viaje['foto_perfil']
                                : URL_APP . '/08_publico/img/avatar-default.png';
                            ?>
                            <img src="<?= $fotoConductor ?>" alt="Conductor" class="conductor-avatar">
                            <div class="conductor-details flex-grow-1">
                                <h6><?= htmlspecialchars($viaje['conductor_nombre']) ?></h6>
                                <small>
                                    <?= htmlspecialchars($viaje['marca'] . ' ' . $viaje['modelo'] . ' - ' . $viaje['placa']) ?>
                                </small>
                                <?php if ($viaje['calificacion_conductor']): ?>
                                    <div class="stars">
                                        <?php
                                        $rating = round($viaje['calificacion_conductor'], 1);
                                        for ($i = 1; $i <= 5; $i++):
                                            echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        endfor; ?>
                                        <small class="text-muted ms-1">(<?= $rating ?>)</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="text-end">
                                <div class="precio-highlight">$<?= number_format($viaje['precio_total'], 0, '.', '.') ?></div>
                                <small class="text-muted">Total pagado</small>
                            </div>
                        </div>

                        <!-- Detalles del Viaje -->
                        <div class="viaje-details">
                            <div class="detail-item">
                                <i class="fas fa-calendar"></i>
                                <span><?= formatearFecha($viaje['fecha_viaje'], 'corto') ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-clock"></i>
                                <span><?= date('g:i A', strtotime($viaje['hora_salida'])) ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-users"></i>
                                <span><?= $viaje['pasajeros'] ?> pasajero(s)</span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-credit-card"></i>
                                <span><?= ucfirst($viaje['metodo_pago']) ?></span>
                            </div>
                            <?php if ($viaje['punto_encuentro']): ?>
                            <div class="detail-item">
                                <i class="fas fa-map-pin"></i>
                                <span><?= htmlspecialchars($viaje['punto_encuentro']) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Calificación dada -->
                        <?php if ($viaje['calificacion_dada'] && $viaje['estado_reserva'] == 'completado'): ?>
                            <div class="calificacion-section">
                                <div class="calificacion-dada">
                                    <div>
                                        <strong>Tu calificación:</strong>
                                        <div class="stars">
                                            <?php
                                            for ($i = 1; $i <= 5; $i++):
                                                echo $i <= $viaje['calificacion_dada'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                            endfor; ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted"><?= date('d/m/Y', strtotime($viaje['fecha_reserva'])) ?></small>
                                    </div>
                                </div>
                                <?php if ($viaje['comentario_dado']): ?>
                                    <div class="mt-2">
                                        <small class="text-muted"><strong>Comentario:</strong> <?= htmlspecialchars($viaje['comentario_dado']) ?></small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state animate__animated animate__fadeIn">
                    <i class="fas fa-route-slash"></i>
                    <h3 class="text-muted mb-3">Comienza tu aventura en ConectaRuta</h3>
                    <p class="text-secondary">Reserva tu primer viaje y descubre nuevas rutas</p>
                    <a href="<?= URL_APP ?>/pasajero/buscar-viajes" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i> Buscar Viajes
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animación de entrada para las tarjetas
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate__animated', 'animate__fadeInUp');
            }
        });
    }, observerOptions);

    // Observar todas las tarjetas de viajes
    document.querySelectorAll('.viaje-card').forEach(card => {
        observer.observe(card);
    });

    // Efecto hover en las tarjetas
    document.querySelectorAll('.viaje-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });

        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Función para filtrar por estado (si se agrega en el futuro)
    function filtrarPorEstado(estado) {
        const cards = document.querySelectorAll('.viaje-card');
        cards.forEach(card => {
            if (estado === 'todos') {
                card.style.display = 'block';
            } else {
                card.style.display = card.classList.contains(estado) ? 'block' : 'none';
            }
        });
    }
});
</script>

</body>
</html>