<?php
/**
 * Viajes Favoritos - Versión Moderna e Interactiva
 * Panel Pasajero
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

// Verificar que esté logueado
if (!estaLogueado()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Consultar viajes favoritos
$sql = "SELECT v.*,
        u.nombre as conductor_nombre,
        u.foto_perfil as conductor_foto,
        u.telefono as conductor_telefono,
        ve.marca, ve.modelo, ve.placa, ve.color,
        f.fecha_agregado,
        (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = v.conductor_id) as calificacion_conductor,
        (SELECT COUNT(*) FROM valoraciones WHERE conductor_id = v.conductor_id) as total_valoraciones,
        r.estado as estado_reserva,
        r.fecha_reserva
        FROM favoritos f
        INNER JOIN viajes v ON f.viaje_id = v.id
        INNER JOIN usuarios u ON v.conductor_id = u.id
        LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
        LEFT JOIN reservas r ON r.viaje_id = v.id AND r.pasajero_id = ?
        WHERE f.pasajero_id = ?
        ORDER BY f.fecha_agregado DESC";

$favoritos = $bd->obtenerTodos($sql, [$usuario['id'], $usuario['id']]);

$titulo = 'Mis Favoritos';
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
            background: var(--backdrop-glass);
            backdrop-filter: var(--backdrop-blur);
            padding: 3rem 0;
            box-shadow: var(--shadow-lg);
            margin-bottom: 2rem;
            border-radius: 0 0 30px 30px;
        }

        .hero-title {
            color: var(--text-primary);
            font-weight: 700;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .heart-icon {
            color: var(--danger-color);
            animation: heartbeat 1.5s ease-in-out infinite;
        }

        @keyframes heartbeat {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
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
            border: 1px solid var(--border-light);
            border-radius: 20px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-md);
            transition: var(--transition-base);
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

        .favorito-card {
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-light);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition-base);
            position: relative;
            height: 100%;
        }

        .favorito-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .favorito-header {
            background: var(--gradient-primary);
            padding: 1rem;
            position: relative;
        }

        .estado-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            backdrop-filter: blur(10px);
        }

        .estado-badge.disponible {
            background: rgba(16, 185, 129, 0.9);
            color: white;
        }

        .estado-badge.completado {
            background: rgba(107, 114, 128, 0.9);
            color: white;
        }

        .estado-badge.no-disponible {
            background: rgba(239, 68, 68, 0.9);
            color: white;
        }

        .ruta-visual {
            color: white;
            margin: 1rem 0;
        }

        .ruta-visual h5 {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .favorito-body {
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
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
        }

        .conductor-details h6 {
            margin: 0;
            color: #000000;
            font-weight: 600;
        }

        .stars {
            color: #ffc107;
            font-size: 0.9rem;
        }

        .viaje-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        .detail-item i {
            color: var(--primary-color);
            width: 20px;
        }

        .precio-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: var(--bg-tertiary);
            border-radius: 15px;
            margin-bottom: 1rem;
        }

        .precio-amount {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--success-color);
        }

        .favorite-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border-radius: 10px;
            border: none;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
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

        .floating-hearts {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
            z-index: -1;
        }

        .heart {
            position: absolute;
            color: rgba(239, 68, 68, 0.1);
            animation: float 6s ease-in-out infinite;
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
        }
    </style>
</head>
<body>

<!-- Corazones flotantes de fondo -->
<div class="floating-hearts">
    <?php for($i = 0; $i < 8; $i++): ?>
        <i class="fas fa-heart heart" style="left: <?= rand(1, 95) ?>%; animation-delay: <?= $i * 0.8 ?>s; font-size: <?= rand(20, 40) ?>px;"></i>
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
                    <i class="fas fa-heart heart-icon"></i>
                    Mis Viajes Favoritos
                </h1>
                <p class="hero-subtitle">Tus viajes preferidos guardados en un solo lugar</p>
            </div>
        </div>
    </div>

    <?php if (!empty($favoritos)): ?>
        <!-- Estadísticas -->
        <div class="stats-container animate__animated animate__fadeInUp">
            <div class="stat-card">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?= count($favoritos) ?></div>
                <div class="stat-label">Viajes Favoritos</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="fas fa-route"></i>
                </div>
                <div class="stat-number"><?= count(array_filter($favoritos, fn($f) => $f['estado'] === 'activo' && $f['fecha_viaje'] >= date('Y-m-d'))) ?></div>
                <div class="stat-label">Disponibles</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-number">
                    <?= number_format(array_sum(array_column(array_filter($favoritos, fn($f) => $f['calificacion_conductor']), 'calificacion_conductor')) / max(1, count(array_filter($favoritos, fn($f) => $f['calificacion_conductor']))), 1) ?>
                </div>
                <div class="stat-label">Calificación Promedio</div>
            </div>
        </div>

        <!-- Lista de Favoritos -->
        <div class="row g-4">
            <?php foreach ($favoritos as $index => $viaje):
                $fotoConductor = !empty($viaje['conductor_foto'])
                    ? URL_SUBIDAS . htmlspecialchars($viaje['conductor_foto'])
                    : URL_APP . '/08_publico/img/avatar-default.png';

                $estadoClass = '';
                $estadoText = '';
                if ($viaje['estado'] === 'activo' && $viaje['fecha_viaje'] >= date('Y-m-d')) {
                    $estadoClass = 'disponible';
                    $estadoText = 'Disponible';
                } elseif ($viaje['estado'] === 'completado') {
                    $estadoClass = 'completado';
                    $estadoText = 'Completado';
                } else {
                    $estadoClass = 'no-disponible';
                    $estadoText = 'No disponible';
                }
            ?>
                <div class="col-lg-6 mb-4">
                    <div class="favorito-card animate__animated animate__fadeInUp" style="animation-delay: <?= $index * 0.1 ?>s">
                        <!-- Header -->
                        <div class="favorito-header">
                            <span class="estado-badge <?= $estadoClass ?>"><?= $estadoText ?></span>
                            <div class="ruta-visual">
                                <h5>
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?= htmlspecialchars($viaje['origen']) ?>
                                </h5>
                                <div class="text-white-50">
                                    <i class="fas fa-arrow-down"></i>
                                </div>
                                <h5>
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?= htmlspecialchars($viaje['destino']) ?>
                                </h5>
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="favorito-body">
                            <!-- Conductor -->
                            <div class="conductor-info">
                                <img src="<?= $fotoConductor ?>" alt="Conductor" class="conductor-avatar">
                                <div class="conductor-details flex-grow-1">
                                    <h6><?= htmlspecialchars($viaje['conductor_nombre']) ?></h6>
                                    <?php if ($viaje['calificacion_conductor']): ?>
                                        <div class="stars">
                                            <?php
                                            $rating = round($viaje['calificacion_conductor'], 1);
                                            for ($i = 1; $i <= 5; $i++):
                                                echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                            endfor; ?>
                                            <small class="text-muted ms-1">(<?= $rating ?>, <?= $viaje['total_valoraciones'] ?> reseñas)</small>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($viaje['marca']): ?>
                                        <small class="text-muted">
                                            <i class="fas fa-car"></i> <?= htmlspecialchars($viaje['marca'] . ' ' . $viaje['modelo']) ?>
                                        </small>
                                    <?php endif; ?>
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
                                    <span><?= $viaje['asientos_disponibles'] ?> asientos</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-heart"></i>
                                    <span>Hace <?= tiempoTranscurrido($viaje['fecha_agregado']) ?></span>
                                </div>
                            </div>

                            <!-- Precio -->
                            <div class="precio-section">
                                <div>
                                    <div class="precio-amount"><?= formatearPrecio($viaje['precio']) ?></div>
                                    <small class="text-muted">por asiento</small>
                                </div>
                                <div class="favorite-actions">
                                    <button class="btn-action btn-danger-custom" onclick="eliminarFavorito(<?= $viaje['viaje_id'] ?>, this)">
                                        <i class="fas fa-heart-broken"></i>
                                    </button>
                                    <a href="<?= URL_APP ?>/pasajero/detalle-viaje?id=<?= $viaje['viaje_id'] ?>" class="btn-action btn-primary-custom">
                                        <i class="fas fa-eye"></i> Ver
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state animate__animated animate__fadeIn">
            <i class="fas fa-heart-broken"></i>
            <h3 class="text-muted mb-3">No tienes viajes favoritos</h3>
            <p class="text-muted mb-4">Guarda tus viajes preferidos para encontrarlos rápidamente</p>
            <a href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa" class="btn-action btn-primary-custom">
                <i class="fas fa-search"></i> Buscar Viajes
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function eliminarFavorito(viajeId, button) {
    // Animación del corazón
    const card = button.closest('.favorito-card');
    card.style.transition = 'all 0.3s ease';
    card.style.transform = 'scale(0.95)';

    // Confirmación moderna
    if (confirm('¿Estás seguro de que deseas eliminar este viaje de tus favoritos?')) {
        fetch('<?= URL_APP ?>/04_api/favoritos/eliminar.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ viaje_id: viajeId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.exito) {
                // Animación de salida
                card.style.transform = 'translateX(100%)';
                card.style.opacity = '0';

                setTimeout(() => {
                    card.style.transform = 'scale(0)';
                    setTimeout(() => {
                        location.reload();
                    }, 300);
                }, 300);
            } else {
                // Restaurar animación si hay error
                card.style.transform = '';
                alert(data.mensaje || 'Error al eliminar favorito');
            }
        })
        .catch(error => {
            // Restaurar animación si hay error
            card.style.transform = '';
            console.error('Error:', error);
            alert('Error de conexión. Intenta nuevamente.');
        });
    } else {
        // Restaurar animación si cancela
        card.style.transform = '';
    }
}

// Animación de entrada para las tarjetas
document.addEventListener('DOMContentLoaded', function() {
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

    document.querySelectorAll('.favorito-card').forEach(card => {
        observer.observe(card);
    });
});
</script>

</body>
</html>