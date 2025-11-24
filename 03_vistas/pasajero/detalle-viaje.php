<?php
/**
 * Detalle del Viaje - Versión Moderna e Interactiva
 * Panel Pasajero
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado()) {
    redirigir('/login');
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// Obtener ID del viaje
$viajeId = $_GET['id'] ?? 0;

// SQL mejorado para obtener información completa del viaje
$sql = "SELECT v.*,
        v.precio_por_asiento as precio,
        u.nombre as conductor_nombre,
        u.email as conductor_email,
        u.telefono as conductor_telefono,
        u.foto_perfil as conductor_foto,
        ve.marca, ve.modelo, ve.placa, ve.color, ve.año,
        (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = v.conductor_id) as calificacion_conductor,
        (SELECT COUNT(*) FROM valoraciones WHERE conductor_id = v.conductor_id) as total_valoraciones,
        (SELECT COUNT(*) FROM reservas WHERE viaje_id = v.id AND estado IN ('confirmada', 'pendiente')) as reservas_confirmadas,
        DATEDIFF(v.fecha_viaje, CURDATE()) as dias_restantes,
        TIMESTAMPDIFF(HOUR, NOW(), CONCAT(v.fecha_viaje, ' ', v.hora_salida)) as horas_restantes
        FROM viajes v
        INNER JOIN usuarios u ON v.conductor_id = u.id
        LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
        WHERE v.id = ? AND v.estado = 'activo'";

$viaje = $bd->obtenerUno($sql, [$viajeId]);

if (!$viaje) {
    header('Location: ' . URL_APP . '/pasajero/buscar-viajes-mapa?error=1');
    exit;
}

// Verificar si el usuario ya tiene una reserva
$sqlReservaExistente = "SELECT * FROM reservas
                    WHERE viaje_id = ? AND pasajero_id = ?
                    AND estado IN ('pendiente', 'confirmada')";
$reservaExistente = $bd->obtenerUno($sqlReservaExistente, [$viajeId, $usuario['id']]);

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
    <link href="https://cdn.jsdelivr.net/npm/animate.css@4.1.1/animate.min.css" rel="stylesheet">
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

        .route-display {
            text-align: center;
        }

        .route-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
        }

        .route-visual {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 2rem;
            font-size: 1.2rem;
            color: var(--text-secondary);
            margin-bottom: 1rem;
        }

        .route-point {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .route-arrow {
            color: var(--primary-color);
            font-size: 1.5rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .price-banner {
            background: var(--gradient-success);
            color: var(--text-inverse);
            padding: 1rem 2rem;
            border-radius: 50px;
            font-size: 2rem;
            font-weight: bold;
            box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3);
            display: inline-block;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .info-card {
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-light);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition-base);
            margin-bottom: 2rem;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .info-header {
            background: var(--gradient-primary);
            color: var(--text-inverse);
            padding: 1.5rem;
            position: relative;
        }

        .info-header h4 {
            margin: 0;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .info-body {
            padding: 2rem;
        }

        .conductor-profile {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .conductor-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-color);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .conductor-info h5 {
            margin: 0 0 0.5rem 0;
            color: var(--text-primary);
            font-weight: 600;
            font-size: 1.3rem;
        }

        .stars {
            color: #ffc107;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .contact-info {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: var(--bg-tertiary);
            border-radius: 10px;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        .contact-item i {
            color: var(--primary-color);
        }

        .vehicle-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: var(--bg-tertiary);
            border-radius: 12px;
            border-left: 4px solid var(--primary-color);
        }

        .detail-item i {
            color: var(--primary-color);
            font-size: 1.2rem;
            width: 24px;
        }

        .detail-content {
            flex: 1;
        }

        .detail-label {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 0.25rem;
        }

        .detail-value {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 1rem;
        }

        .trip-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-box {
            background: var(--bg-tertiary);
            padding: 1.5rem;
            border-radius: 15px;
            text-align: center;
            transition: var(--transition-base);
        }

        .stat-box:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.3rem;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .reservation-card {
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-light);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 20px;
        }

        .form-control-custom {
            border-radius: 12px;
            border: 2px solid var(--border-color);
            padding: 0.75rem 1rem;
            font-size: 1rem;
            transition: var(--transition-base);
            background: var(--bg-secondary);
            color: var(--text-primary);
        }

        .form-control-custom:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem var(--primary-color);
        }

        .btn-reserve {
            background: var(--gradient-primary);
            color: var(--text-inverse);
            border: none;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition-base);
            width: 100%;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .btn-reserve:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
        }

        .btn-reserve:disabled {
            background: var(--text-muted);
            cursor: not-allowed;
            transform: none;
        }

        .alert-custom {
            border-radius: 15px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
        }

        .floating-routes {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
            z-index: -1;
        }

        .route-icon {
            position: absolute;
            color: rgba(102, 126, 234, 0.1);
            animation: float-route 10s ease-in-out infinite;
        }

        @keyframes float-route {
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
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .btn-back:hover {
            background: var(--primary-color);
            color: var(--text-inverse);
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .route-title {
                font-size: 1.8rem;
            }

            .route-visual {
                flex-direction: column;
                gap: 1rem;
            }

            .vehicle-details {
                grid-template-columns: 1fr;
            }

            .trip-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<!-- Rutas flotantes de fondo -->
<div class="floating-routes">
    <?php for($i = 0; $i < 5; $i++): ?>
        <i class="fas fa-route route-icon" style="left: <?= rand(1, 95) ?>%; animation-delay: <?= $i * 2 ?>s; font-size: <?= rand(25, 45) ?>px;"></i>
    <?php endfor; ?>
</div>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="container">
    <!-- Hero Section -->
    <div class="hero-section animate__animated animate__fadeInDown">
        <div class="route-display">
            <h1 class="route-title animate__animated animate__bounceIn">
                <i class="fas fa-map-marked-alt"></i>
                Detalle del Viaje
            </h1>
            <div class="route-visual animate__animated animate__fadeInUp">
                <div class="route-point">
                    <i class="fas fa-map-marker-alt text-success"></i>
                    <span><?= htmlspecialchars($viaje['origen']) ?></span>
                </div>
                <i class="fas fa-arrow-right route-arrow"></i>
                <div class="route-point">
                    <i class="fas fa-map-marker-alt text-danger"></i>
                    <span><?= htmlspecialchars($viaje['destino']) ?></span>
                </div>
            </div>
            <div class="animate__animated animate__fadeInUp animate__delay-1s">
                <div class="price-banner">
                    <?= formatearPrecio($viaje['precio']) ?>
                </div>
                <div class="text-white-50 mt-2">
                    <i class="fas fa-calendar"></i> <?= formatearFecha($viaje['fecha_viaje'], 'corto') ?>
                    <i class="fas fa-clock ms-3"></i> <?= date('g:i A', strtotime($viaje['hora_salida'])) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Columna principal -->
        <div class="col-lg-8">
            <!-- Información del Conductor -->
            <div class="info-card animate__animated animate__fadeInUp" style="animation-delay: 0.2s;">
                <div class="info-header">
                    <h4>
                        <i class="fas fa-user-tie"></i>
                        Información del Conductor
                    </h4>
                </div>
                <div class="info-body">
                    <div class="conductor-profile">
                        <?php
                        $fotoConductor = !empty($viaje['conductor_foto'])
                            ? URL_SUBIDAS . htmlspecialchars($viaje['conductor_foto'])
                            : URL_APP . '/08_publico/img/avatar-default.png';
                        ?>
                        <img src="<?= $fotoConductor ?>" alt="Conductor" class="conductor-avatar">
                        <div class="conductor-info">
                            <h5><?= htmlspecialchars($viaje['conductor_nombre']) ?></h5>
                            <?php if ($viaje['calificacion_conductor']): ?>
                                <div class="stars">
                                    <?php
                                    $rating = round($viaje['calificacion_conductor'], 1);
                                    for ($i = 1; $i <= 5; $i++):
                                        echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                    endfor;
                                    ?>
                                    <span class="text-muted ms-2">(<?= $rating ?> · <?= $viaje['total_valoraciones'] ?> reseñas)</span>
                                </div>
                            <?php endif; ?>
                            <div class="contact-info">
                                <div class="contact-item">
                                    <i class="fas fa-envelope"></i>
                                    <span><?= htmlspecialchars($viaje['conductor_email']) ?></span>
                                </div>
                                <div class="contact-item">
                                    <i class="fas fa-phone"></i>
                                    <span><?= htmlspecialchars($viaje['conductor_telefono']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información del Vehículo -->
            <?php if ($viaje['marca']): ?>
            <div class="info-card animate__animated animate__fadeInUp" style="animation-delay: 0.4s;">
                <div class="info-header">
                    <h4>
                        <i class="fas fa-car"></i>
                        Información del Vehículo
                    </h4>
                </div>
                <div class="info-body">
                    <div class="vehicle-details">
                        <div class="detail-item">
                            <i class="fas fa-industry"></i>
                            <div class="detail-content">
                                <div class="detail-label">Marca</div>
                                <div class="detail-value"><?= htmlspecialchars($viaje['marca']) ?></div>
                            </div>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-car-side"></i>
                            <div class="detail-content">
                                <div class="detail-label">Modelo</div>
                                <div class="detail-value"><?= htmlspecialchars($viaje['modelo']) ?></div>
                            </div>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-calendar-alt"></i>
                            <div class="detail-content">
                                <div class="detail-label">Año</div>
                                <div class="detail-value"><?= htmlspecialchars($viaje['año']) ?></div>
                            </div>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-id-card"></i>
                            <div class="detail-content">
                                <div class="detail-label">Placa</div>
                                <div class="detail-value"><?= htmlspecialchars($viaje['placa']) ?></div>
                            </div>
                        </div>
                        <div class="detail-item">
                            <i class="fas fa-palette"></i>
                            <div class="detail-content">
                                <div class="detail-label">Color</div>
                                <div class="detail-value"><?= htmlspecialchars($viaje['color']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Estadísticas del Viaje -->
            <div class="info-card animate__animated animate__fadeInUp" style="animation-delay: 0.6s;">
                <div class="info-header">
                    <h4>
                        <i class="fas fa-chart-line"></i>
                        Estadísticas del Viaje
                    </h4>
                </div>
                <div class="info-body">
                    <div class="trip-stats">
                        <div class="stat-box">
                            <div class="stat-icon">
                                <i class="fas fa-users text-primary"></i>
                            </div>
                            <div class="stat-value"><?= $viaje['asientos_disponibles'] ?>/<?= $viaje['asientos_totales'] ?></div>
                            <div class="stat-label">Asientos Disponibles</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-icon">
                                <i class="fas fa-ticket-alt text-success"></i>
                            </div>
                            <div class="stat-value"><?= $viaje['reservas_confirmadas'] ?></div>
                            <div class="stat-label">Reservas Confirmadas</div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-icon">
                                <i class="fas fa-hourglass-half text-warning"></i>
                            </div>
                            <div class="stat-value">
                                <?= $viaje['dias_restantes'] > 0 ? $viaje['dias_restantes'] . ' días' : 'Hoy' ?>
                            </div>
                            <div class="stat-label">Tiempo Restante</div>
                        </div>
                    </div>

                    <?php if (!empty($viaje['descripcion'])): ?>
                        <div class="mt-4">
                            <h5 class="mb-3">
                                <i class="fas fa-comment-dots text-info"></i>
                                Notas del Conductor
                            </h5>
                            <div class="alert alert-info alert-custom">
                                <?= nl2br(htmlspecialchars($viaje['descripcion'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Columna lateral -->
        <div class="col-lg-4">
            <div class="reservation-card animate__animated animate__fadeInRight" style="animation-delay: 0.8s;">
                <?php if ($reservaExistente): ?>
                    <div class="alert alert-warning alert-custom">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Ya tienes una reserva</strong><br>
                        Ya tienes una reserva confirmada para este viaje.
                    </div>
                    <a href="<?= URL_APP ?>/pasajero/mis-reservas" class="btn-reserve">
                        <i class="fas fa-list"></i>
                        Ver Mis Reservas
                    </a>
                <?php elseif ($viaje['asientos_disponibles'] <= 0): ?>
                    <div class="alert alert-danger alert-custom">
                        <i class="fas fa-times-circle"></i>
                        <strong>Sin asientos disponibles</strong><br>
                        Este viaje no tiene asientos disponibles.
                    </div>
                    <button class="btn-reserve" disabled>
                        <i class="fas fa-ban"></i>
                        No Disponible
                    </button>
                <?php else: ?>
                    <h5 class="mb-4 text-center">
                        <i class="fas fa-check-circle text-success"></i>
                        Reserva tu Asiento
                    </h5>

                    <form action="<?= URL_APP ?>/04_api/reservas/crear-reserva.php" method="POST" id="formReserva">
                        <input type="hidden" name="viaje_id" value="<?= $viaje['id'] ?>">

                        <div class="mb-4">
                            <label class="form-label fw-bold">¿Cuántos asientos necesitas?</label>
                            <select name="cantidad_asientos" class="form-control form-control-custom" id="cantidadAsientos" required>
                                <?php for ($i = 1; $i <= min($viaje['asientos_disponibles'], 4); $i++): ?>
                                    <option value="<?= $i ?>"><?= $i ?> asiento<?= $i > 1 ? 's' : '' ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Punto de Encuentro</label>
                            <input type="text" name="punto_encuentro" class="form-control form-control-custom"
                                   placeholder="¿Dónde te recogeremos?" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Método de Pago</label>
                            <select name="metodo_pago" class="form-control form-control-custom" required>
                                <option value="efectivo">💵 Efectivo</option>
                                <option value="nequi">📱 Nequi</option>
                                <option value="daviplata">💳 Daviplata</option>
                                <option value="tarjeta">💳 Tarjeta</option>
                            </select>
                        </div>

                        <div class="price-calculator mb-4 p-3 bg-light rounded">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Precio por asiento:</span>
                                <span id="precioUnitarioDisplay"><?= formatearPrecio($viaje['precio']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Cantidad de asientos:</span>
                                <span id="cantidadDisplay">1</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold fs-5">Total a pagar:</span>
                                <span class="fs-3 fw-bold text-success" id="precioTotalDisplay"><?= formatearPrecio($viaje['precio']) ?></span>
                            </div>
                        </div>

                        <button type="submit" class="btn-reserve" id="btnReservar">
                            <i class="fas fa-check-circle"></i>
                            Reservar Ahora
                        </button>
                    </form>
                <?php endif; ?>

                <div class="mt-4 text-center">
                    <a href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa" class="btn-back">
                        <i class="fas fa-arrow-left"></i>
                        Volver a Búsqueda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Calcular precio total según cantidad de asientos
const precioUnitario = <?= $viaje['precio'] ?>;
const selectAsientos = document.getElementById('cantidadAsientos');
const precioTotalDisplay = document.getElementById('precioTotalDisplay');
const cantidadDisplay = document.getElementById('cantidadDisplay');
const btnReservar = document.getElementById('btnReservar');

if (selectAsientos && precioTotalDisplay) {
    selectAsientos.addEventListener('change', function() {
        const cantidad = parseInt(this.value);
        const total = precioUnitario * cantidad;

        precioTotalDisplay.textContent = formatearPrecio(total);
        cantidadDisplay.textContent = cantidad;

        // Animación del precio
        precioTotalDisplay.style.transform = 'scale(1.1)';
        setTimeout(() => {
            precioTotalDisplay.style.transform = 'scale(1)';
        }, 200);
    });
}

// Formatear precio (función JavaScript)
function formatearPrecio(precio) {
    return '$' + precio.toLocaleString('es-CO', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    });
}

// Animación de envío del formulario
document.getElementById('formReserva')?.addEventListener('submit', function(e) {
    if (btnReservar) {
        btnReservar.disabled = true;
        btnReservar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';

        setTimeout(() => {
            btnReservar.innerHTML = '<i class="fas fa-check"></i> ¡Reservado!';
        }, 2000);
    }
});

// Animaciones de entrada
document.addEventListener('DOMContentLoaded', function() {
    // Observer para animaciones al hacer scroll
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

    document.querySelectorAll('.info-card, .reservation-card').forEach(card => {
        observer.observe(card);
    });
});
</script>

</body>
</html>