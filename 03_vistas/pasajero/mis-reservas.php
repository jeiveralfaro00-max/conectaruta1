<?php
/**
 * Mis Reservas - Versión Moderna e Interactiva
 * Panel Pasajero
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado
if (!estaLogueado()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// SQL mejorado para obtener reservas completas
$sql = "SELECT r.*,
        v.origen, v.destino, v.fecha_viaje, v.hora_salida,
        v.precio_por_asiento as precio,
        v.estado as estado_viaje,
        v.asientos_disponibles,
        u.nombre as conductor_nombre,
        u.telefono as conductor_telefono,
        u.foto_perfil as conductor_foto,
        ve.marca, ve.modelo, ve.placa, ve.color,
        (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = v.conductor_id) as calificacion_conductor,
        (SELECT COUNT(*) FROM valoraciones WHERE conductor_id = v.conductor_id) as total_valoraciones,
        DATEDIFF(v.fecha_viaje, CURDATE()) as dias_restantes,
        TIMESTAMPDIFF(HOUR, NOW(), CONCAT(v.fecha_viaje, ' ', v.hora_salida)) as horas_restantes
        FROM reservas r
        INNER JOIN viajes v ON r.viaje_id = v.id
        INNER JOIN usuarios u ON v.conductor_id = u.id
        LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
        WHERE r.pasajero_id = ?
        AND r.estado IN ('pendiente', 'confirmada', 'completado')
        ORDER BY v.fecha_viaje ASC, v.hora_salida ASC";

$reservas = $bd->obtenerTodos($sql, [$usuario['id']]);

$titulo = 'Mis Reservas';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> - <?= NOMBRE_APP ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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
            background: var(--bg-secondary);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-primary);
        }

        .hero-section {
            background: var(--gradient-primary);
            backdrop-filter: var(--backdrop-blur);
            padding: 4rem 0;
            box-shadow: var(--shadow-xl);
            margin-bottom: 3rem;
            border-radius: 0 0 20px 20px;
        }

        .hero-title {
            color: var(--text-primary);
            font-weight: 900;
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .ticket-icon {
            color: var(--warning-color);
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        .hero-subtitle {
            color: var(--text-secondary);
            margin-bottom: 0;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow-lg);
            transition: var(--transition-smooth);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .reserva-card {
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-light);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition-base);
            margin-bottom: 2rem;
            position: relative;
        }

        .reserva-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .reserva-header {
            background: var(--gradient-primary);
            padding: 1.5rem;
            position: relative;
        }

        .estado-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .estado-badge {
            background: var(--gradient-warning);
            color: var(--text-primary);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            backdrop-filter: var(--backdrop-blur);
        }

        .estado-badge.success {
            background: var(--gradient-success);
        }

        .estado-badge.warning {
            background: var(--gradient-warning);
        }

        .estado-badge.danger {
            background: var(--gradient-danger);
        }

        .codigo-reserva {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1rem;
            border-radius: 10px;
            font-family: 'Courier New', monospace;
            font-size: 1rem;
            font-weight: bold;
            display: inline-block;
            backdrop-filter: blur(10px);
        }

        .ruta-visual {
            color: white;
            margin-top: 1rem;
        }

        .ruta-visual h4 {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .reserva-body {
            padding: 1.5rem;
        }

        .conductor-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--bg-tertiary);
            border-radius: 15px;
        }

        .conductor-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
        }

        .conductor-details h6 {
            margin: 0;
            color: var(--text-primary);
            font-weight: 600;
        }

        .stars {
            color: #ffc107;
            font-size: 0.9rem;
        }

        .viaje-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            color: var(--text-muted);
        }

        .detail-item i {
            color: var(--primary-light);
            width: 20px;
            margin-right: 8px;
            font-size: 16px;
        }

        .precio-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            background: var(--bg-tertiary);
            border-radius: 15px;
            margin-bottom: 1.5rem;
        }

        .precio-amount {
            font-size: 2rem;
            font-weight: bold;
            color: var(--success-color);
        }

        .countdown-timer {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
            padding: 0.5rem 1rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .countdown-timer.urgente {
            background: rgba(239, 68, 68, 0.2);
            animation: pulse 1s infinite;
        }

        .reserva-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            flex: 1;
            justify-content: center;
        }

        .btn-primary-custom {
            background: var(--gradient-primary);
            color: var(--text-inverse);
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: var(--text-inverse);
            text-decoration: none;
        }

        .btn-danger-custom {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }

        .btn-danger-custom:hover {
            background: rgba(239, 68, 68, 0.2);
            transform: translateY(-2px);
        }

        .btn-success-custom {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }

        .btn-success-custom:hover {
            background: rgba(16, 185, 129, 0.2);
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-light);
            border-radius: 20px;
            box-shadow: var(--shadow-md);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }

        .floating-tickets {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
            z-index: -1;
        }

        .ticket {
            position: absolute;
            color: rgba(245, 158, 11, 0.1);
            animation: float 8s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100vh) rotate(360deg); opacity: 0; }
        }

        .btn-back {
            background: var(--bg-card);
            border: 1px solid var(--border-light);
            padding: 10px 20px;
            border-radius: 25px;
            color: var(--primary-color);
            font-weight: 500;
            transition: var(--transition-base);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
        }

        .btn-back:hover {
            background: var(--primary-color);
            color: var(--text-inverse);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 1.5rem;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .viaje-details {
                grid-template-columns: 1fr;
            }

            .reserva-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<!-- Tickets flotantes de fondo -->
<div class="floating-tickets">
    <?php for($i = 0; $i < 6; $i++): ?>
        <i class="fas fa-ticket-alt ticket" style="left: <?= rand(1, 95) ?>%; animation-delay: <?= $i * 1.2 ?>s; font-size: <?= rand(20, 35) ?>px;"></i>
    <?php endfor; ?>
</div>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <!-- Hero Section -->
    <div class="hero-section animate__animated animate__fadeInDown">
        <div class="row align-items-center">
            <div class="col-md-8">
                <a href="<?= URL_APP ?>/pasajero/panel" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Volver al Panel
                </a>
                <h1 class="hero-title">
                    <i class="fas fa-ticket-alt ticket-icon"></i>
                    Mis Reservas
                </h1>
                <p class="hero-subtitle">Gestiona todas tus reservas de viajes</p>
            </div>
        </div>
    </div>

    <?php if (!empty($reservas)): ?>
        <!-- Estadísticas -->
        <div class="stats-container animate__animated animate__fadeInUp">
            <div class="stat-card">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?= count(array_filter($reservas, fn($r) => $r['estado'] === 'pendiente')) ?></div>
                <div class="stat-label">Pendientes</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?= count(array_filter($reservas, fn($r) => $r['estado'] === 'confirmada')) ?></div>
                <div class="stat-label">Confirmadas</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-info bg-opacity-10 text-info">
                    <i class="fas fa-route"></i>
                </div>
                <div class="stat-number"><?= count(array_filter($reservas, fn($r) => $r['estado'] === 'completado')) ?></div>
                <div class="stat-label">Completadas</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-number">$<?= number_format(array_sum(array_column($reservas, 'precio_total')), 0, '.', '.') ?></div>
                <div class="stat-label">Total Invertido</div>
            </div>
        </div>

        <!-- Lista de Reservas -->
        <?php foreach ($reservas as $index => $reserva):
            $fotoConductor = !empty($reserva['conductor_foto'])
                ? URL_SUBIDAS . htmlspecialchars($reserva['conductor_foto'])
                : URL_APP . '/08_publico/img/avatar-default.png';

            $estadoClass = '';
            $estadoText = '';
            $estadoIcon = '';
            switch ($reserva['estado']) {
                case 'pendiente':
                    $estadoClass = 'pendiente';
                    $estadoText = 'Pendiente';
                    $estadoIcon = 'fa-clock';
                    break;
                case 'confirmada':
                    $estadoClass = 'confirmada';
                    $estadoText = 'Confirmada';
                    $estadoIcon = 'fa-check-circle';
                    break;
                case 'completado':
                    $estadoClass = 'completado';
                    $estadoText = 'Completada';
                    $estadoIcon = 'fa-check-double';
                    break;
            }

            // Calcular tiempo restante
            $horasRestantes = $reserva['horas_restantes'] ?? 0;
            $diasRestantes = $reserva['dias_restantes'] ?? 0;
            $countdownClass = ($horasRestantes < 24 && $horasRestantes > 0) ? 'urgente' : '';
            $tiempoRestante = '';
            if ($diasRestantes > 0) {
                $tiempoRestante = "En {$diasRestantes} día(s)";
            } elseif ($horasRestantes > 0) {
                $tiempoRestante = "En {$horasRestantes} hora(s)";
            } else {
                $tiempoRestante = "Próximo";
            }
        ?>
            <div class="reserva-card animate__animated animate__fadeInUp" style="animation-delay: <?= $index * 0.1 ?>s">
                <!-- Header -->
                <div class="reserva-header">
                    <span class="estado-badge <?= $estadoClass ?>">
                        <i class="fas <?= $estadoIcon ?>"></i>
                        <?= $estadoText ?>
                    </span>
                    <div class="codigo-reserva">
                        #<?= strtoupper($reserva['codigo_reserva'] ?? 'RES' . str_pad($reserva['id'], 6, '0', STR_PAD_LEFT)) ?>
                    </div>
                    <div class="ruta-visual">
                        <h4>
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($reserva['origen']) ?>
                        </h4>
                        <div class="text-white-50">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                        <h4>
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($reserva['destino']) ?>
                        </h4>
                    </div>
                </div>

                <!-- Body -->
                <div class="reserva-body">
                    <!-- Conductor -->
                    <div class="conductor-info">
                        <img src="<?= $fotoConductor ?>" alt="Conductor" class="conductor-avatar">
                        <div class="conductor-details flex-grow-1">
                            <h6><?= htmlspecialchars($reserva['conductor_nombre']) ?></h6>
                            <?php if ($reserva['calificacion_conductor']): ?>
                                <div class="stars">
                                    <?php
                                    $rating = round($reserva['calificacion_conductor'], 1);
                                    for ($i = 1; $i <= 5; $i++):
                                        echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                    endfor; ?>
                                    <small class="text-muted ms-1">(<?= $rating ?>, <?= $reserva['total_valoraciones'] ?> reseñas)</small>
                                </div>
                            <?php endif; ?>
                            <?php if ($reserva['marca']): ?>
                                <small class="text-muted">
                                    <i class="fas fa-car"></i> <?= htmlspecialchars($reserva['marca'] . ' ' . $reserva['modelo']) ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Detalles del Viaje -->
                    <div class="viaje-details">
                        <div class="detail-item">
                            <i class="fas fa-calendar"></i>
                            <span><?= formatearFecha($reserva['fecha_viaje'], 'corto') ?></span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-clock"></i>
                            <span><?= date('g:i A', strtotime($reserva['hora_salida'])) ?></span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-users"></i>
                            <span><?= $reserva['cantidad_asientos'] ?? 1 ?> asiento(s)</span>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-tag"></i>
                            <span><?= formatearPrecio($reserva['precio']) ?> c/u</span>
                        </div>
                    </div>

                    <!-- Precio y Countdown -->
                    <div class="precio-section">
                        <div>
                            <div class="precio-amount"><?= formatearPrecio($reserva['precio_total']) ?></div>
                            <small class="text-muted">Total pagado</small>
                        </div>
                        <?php if ($reserva['estado'] !== 'completado'): ?>
                            <div class="countdown-timer <?= $countdownClass ?>">
                                <i class="fas fa-hourglass-half"></i>
                                <?= $tiempoRestante ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Acciones -->
                    <div class="reserva-actions">
                        <?php if ($reserva['estado'] === 'confirmada'): ?>
                            <a href="<?= URL_APP ?>/pasajero/seguimiento-viaje?viaje=<?= $reserva['viaje_id'] ?>" class="btn-action btn-success-custom">
                                <i class="fas fa-map-location-dot"></i>
                                Seguir Viaje
                            </a>
                        <?php endif; ?>

                        <a href="<?= URL_APP ?>/pasajero/detalle-viaje?id=<?= $reserva['viaje_id'] ?>" class="btn-action btn-primary-custom">
                            <i class="fas fa-eye"></i>
                            Ver Detalles
                        </a>

                        <?php if ($reserva['estado'] !== 'completado'): ?>
                            <button class="btn-action btn-danger-custom" onclick="cancelarReserva(<?= $reserva['id'] ?>, this)">
                                <i class="fas fa-times-circle"></i>
                                Cancelar
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state animate__animated animate__fadeIn">
            <i class="fas fa-ticket-alt"></i>
            <h3 class="text-muted mb-3">No tienes reservas</h3>
            <p class="text-muted mb-4">Busca viajes y reserva tu próximo destino</p>
            <a href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa" class="btn-action btn-primary-custom">
                <i class="fas fa-search"></i> Buscar Viajes
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function cancelarReserva(reservaId, button) {
    // Animación del botón
    const card = button.closest('.reserva-card');
    card.style.transition = 'all 0.3s ease';
    card.style.transform = 'scale(0.98)';

    // Confirmación moderna
    if (confirm('¿Estás seguro de que deseas cancelar esta reserva?\n\nEsta acción no se puede deshacer.')) {
        // Mostrar estado de carga
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelando...';

        fetch('<?= URL_APP ?>/04_api/reservas/cancelar.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ reserva_id: reservaId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.exito) {
                // Animación de salida
                card.style.transform = 'translateX(-100%)';
                card.style.opacity = '0';

                setTimeout(() => {
                    card.style.transform = 'scale(0)';
                    setTimeout(() => {
                        location.reload();
                    }, 300);
                }, 300);
            } else {
                // Restaurar si hay error
                button.disabled = false;
                button.innerHTML = '<i class="fas fa-times-circle"></i> Cancelar';
                alert('Error: ' + (data.mensaje || 'No se pudo cancelar la reserva'));
            }
        })
        .catch(error => {
            // Restaurar si hay error
            button.disabled = false;
            button.innerHTML = '<i class="fas fa-times-circle"></i> Cancelar';
            console.error('Error:', error);
            alert('Error de conexión. Por favor, intenta nuevamente.');
        });
    } else {
        // Restaurar animación si cancela
        card.style.transform = '';
    }
}

// Actualizar countdowns cada minuto
function actualizarCountdowns() {
    document.querySelectorAll('.countdown-timer').forEach(timer => {
        // Aquí podrías agregar lógica para actualizar el tiempo restante
        // Por ahora solo mantenemos la animación de urgencia
    });
}

// Animación de entrada para las tarjetas
document.addEventListener('DOMContentLoaded', function() {
    // Actualizar countdowns cada minuto
    setInterval(actualizarCountdowns, 60000);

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

    document.querySelectorAll('.reserva-card').forEach(card => {
        observer.observe(card);
    });
});
</script>

</body>
</html>