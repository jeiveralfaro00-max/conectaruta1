<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/**
 * Panel de Pasajero - Con mapa en tiempo real
 * Adaptado a tu BD
 */
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado()) {
    redirigir('/login');
    exit;
}

$bd = BaseDatos::obtenerInstancia();
$usuario = obtenerUsuarioActual();

// ✅ SQL CORREGIDO - Obtener conductores disponibles en tiempo real con ubicación
$sqlConductores = "SELECT u.id, u.nombre, u.foto_perfil, u.telefono,
                   COALESCE(u.latitud, 10.3910) as latitud,
                   COALESCE(u.longitud, -75.4794) as longitud,
                   u.ciudad,
                   v.marca, v.modelo, v.placa, v.color,
                   (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = u.id) as calificacion_promedio,
                   (SELECT COUNT(*) FROM viajes WHERE conductor_id = u.id AND estado = 'activo') as viajes_activos
                   FROM usuarios u
                   LEFT JOIN vehiculos v ON v.conductor_id = u.id AND v.estado = 'activo'
                   WHERE u.tipo_usuario = 'conductor'
                   AND u.estado = 'activo'
                   LIMIT 10";
$conductores = $bd->obtenerTodos($sqlConductores);

// ✅ SQL CORREGIDO - Obtener próximos viajes disponibles
$sqlViajes = "SELECT v.*, 
              v.precio_por_asiento as precio,
              u.nombre as conductor_nombre, 
              u.foto_perfil,
              ve.marca, ve.modelo, ve.placa,
              (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = u.id) as calificacion_conductor
              FROM viajes v
              INNER JOIN usuarios u ON v.conductor_id = u.id
              LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id
              WHERE v.estado = 'activo' 
              AND v.fecha_viaje >= CURDATE()
              AND v.asientos_disponibles > 0
              ORDER BY v.fecha_viaje ASC, v.hora_salida ASC
              LIMIT 6";
$proximosViajes = $bd->obtenerTodos($sqlViajes);

$titulo = 'Panel de Pasajero';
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
    <link href="<?= URL_APP ?>/08_publico/css/pasajero-dark-theme.css" rel="stylesheet">
    <style>

        .hero-banner {
              background: var(--gradient-primary);
            color: white;
            padding: 4rem 3rem;
            border-radius: 12px;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
        }

        .hero-banner::before {
            content: '🚗';
            position: absolute;
            font-size: 200px;
            opacity: 0.1;
            right: -50px;
            top: -50px;
            transform: rotate(-15deg);
        }

        .search-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        #mapa {
            height: 350px;
            width: 100%;
            max-height: 350px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .conductor-card {
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-lg);
            cursor: pointer;
            transition: var(--transition-smooth);
            border-left: 4px solid var(--primary-blue);
        }

        .conductor-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .conductor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #1e3a8a;
        }

        .viaje-card {
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            transition: var(--transition-smooth);
            height: 100%;
        }

        .viaje-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stars {
            color: #ffc107;
        }

        .precio-destacado {
            font-size: 1.8rem;
            font-weight: bold;
            color: #10b981;
        }

        .pulse-dot {
            width: 12px;
            height: 12px;
            background: var(--success-color);
            border-radius: 50%;
            display: inline-block;
            animation: pulse 2s infinite;
            margin-right: 5px;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.8); }
        }

        @keyframes wave {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(20deg); }
            75% { transform: rotate(-10deg); }
        }

        .hero-interactive {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .typing-text {
            font-size: 1.5rem;
            font-weight: 300;
            color: rgba(255, 255, 255, 0.9);
        }

        .cursor {
            animation: blink 1s infinite;
            font-weight: bold;
            font-size: 1.6rem;
        }

        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0; }
        }

        .btn-quick-action {
            background: rgba(255, 255, 255, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: var(--text-inverse);
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition-base);
            display: flex;
            align-items: center;
            gap: 8px;
            backdrop-filter: var(--backdrop-blur);
            text-decoration: none;
        }

        .btn-quick-action:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
            color: var(--text-inverse);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            text-decoration: none;
        }

        .btn-quick-action i {
            font-size: 1.2rem;
        }

        .btn-quick-action span {
            font-size: 0.95rem;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-primary);
        }

        .card-header {
            background: var(--gradient-primary);
            color: var(--text-inverse);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .payment-method-card {
            background: var(--primary-blue);
            border: 1px solid var(--border-color);
            transition: var(--transition-smooth);
            cursor: pointer;
            color: var(--text-primary);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow-lg);
        }

        .payment-method-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-xl);
            background: var(--primary-light);
        }

        .modal-content {
            background: var(--bg-primary);
            color: var(--text-primary);
        }

        .modal-header {
            background: var(--gradient-primary);
            color: var(--text-inverse);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-control {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .form-control:focus {
            background: var(--bg-secondary);
            border-color: #667eea;
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem #667eea;
        }
    </style>
</head>
<body>

<!-- Partículas flotantes de fondo -->
<div class="floating-particles">
    <?php for($i = 0; $i < 15; $i++): ?>
        <div class="particle" style="left: <?= rand(0, 100) ?>%; width: <?= rand(2, 6) ?>px; height: <?= rand(2, 6) ?>px; animation-delay: <?= $i * 1.3 ?>s; animation-duration: <?= rand(15, 25) ?>s;"></div>
    <?php endfor; ?>
</div>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="container mt-4 mb-5">
    <!-- Hero Banner Interactivo -->
    <div class="hero-banner animate__animated animate__fadeInDown">
        <div class="row align-items-center">
            <div class="col-lg-12">
                <div class="text-center">
                    <h1 class="title-dark mb-4">
                        <i class="fas fa-hand-wave animate__animated animate__wave animate__infinite"></i>
                        ¡Hola, <?= htmlspecialchars($usuario['nombre']) ?>!
                    </h1>
                    <div class="hero-interactive mb-4">
                        <div class="typing-text">
                            <span class="typed-text"></span>
                            <span class="cursor">|</span>
                        </div>
                    </div>
                    <div class="quick-actions d-flex justify-content-center gap-4 flex-wrap">
                        <button class="btn-quick-action animate-fadeInUp" data-action="viaje-urgente" style="animation-delay: 0.1s;">
                            <i class="fas fa-bolt"></i>
                            <span>Viaje Urgente</span>
                        </button>
                        <button class="btn-quick-action animate-fadeInUp" data-action="programar-viaje" style="animation-delay: 0.2s;">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Programar Viaje</span>
                        </button>
                        <button class="btn-quick-action animate-fadeInUp" data-action="ver-conductores" style="animation-delay: 0.3s;">
                            <i class="fas fa-users"></i>
                            <span>Ver Conductores</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Búsqueda Rápida -->
    <div class="modern-card animate__animated animate__fadeInUp">
        <h4 class="mb-4"><i class="fas fa-route"></i> Búsqueda Rápida de Viajes</h4>
        <p class="text-muted mb-4">Busca viajes disponibles usando nuestro mapa interactivo en tiempo real</p>
        <a href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa" class="btn-modern w-100">
            <i class="fas fa-map-marked-alt"></i> Buscar Viajes con Mapa
        </a>
    </div>

    <!-- Conductores y Mapa -->
    <div class="row">
        <!-- Lista de Conductores Disponibles -->
        <div class="col-lg-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">
                    <span class="pulse-dot"></span>
                    Conductores Disponibles (<?= count($conductores) ?>)
                </h5>
            </div>
            
            <div style="max-height: 500px; overflow-y: auto;">
                <?php foreach ($conductores as $conductor):
                    $fotoConductor = !empty($conductor['foto_perfil'])
                        ? URL_SUBIDAS . $conductor['foto_perfil']
                        : URL_APP . '/08_publico/img/avatar-default.png';
                ?>
                    <div class="conductor-card animate-slideInRight">
                        <div class="d-flex gap-3">
                            <img src="<?= $fotoConductor ?>" alt="<?= htmlspecialchars($conductor['nombre']) ?>" class="conductor-avatar">
                            <div class="flex-grow-1">
                                <strong class="text-primary"><?= htmlspecialchars($conductor['nombre']) ?></strong>

                                <?php if ($conductor['calificacion_promedio']): ?>
                                    <div class="stars small">
                                        <?php
                                        $rating = round($conductor['calificacion_promedio'], 1);
                                        for ($i = 1; $i <= 5; $i++):
                                            echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        endfor;
                                        ?>
                                        <span class="text-muted ms-1"><?= number_format($rating, 1) ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if ($conductor['marca']): ?>
                                    <div style="font-size: 13px;" class="text-muted">
                                        <i class="fas fa-car"></i> <?= htmlspecialchars($conductor['marca'] . ' ' . $conductor['modelo']) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-2">
                                    <span class="badge-dark badge-success">
                                        <i class="fas fa-route"></i>
                                        <?= $conductor['viajes_activos'] ?> viaje(s) activo(s)
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($conductores)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-car-side fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No hay conductores disponibles en este momento</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mapa -->
        <div class="col-lg-8">
            <div id="mapa"></div>
        </div>
    </div>

    <!-- Próximos Viajes Disponibles -->
    <?php if (!empty($proximosViajes)): ?>
    <div class="mt-5">
        <h4 class="mb-4"><i class="fas fa-calendar-alt"></i> Próximos Viajes Disponibles</h4>
        <div class="row">
            <?php foreach ($proximosViajes as $viaje): 
                $fotoConductorViaje = !empty($viaje['foto_perfil']) 
                    ? URL_SUBIDAS . $viaje['foto_perfil'] 
                    : URL_APP . '/08_publico/img/avatar-default.png';
            ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="viaje-card animate-fadeInUp">
                        <!-- Ruta -->
                        <h5 class="mb-3 text-primary">
                            <i class="fas fa-map-marker-alt" style="color: var(--success-color);"></i>
                            <?= htmlspecialchars($viaje['origen']) ?>
                            <i class="fas fa-arrow-right mx-2 text-muted"></i>
                            <i class="fas fa-map-marker-alt" style="color: var(--danger-color);"></i>
                            <?= htmlspecialchars($viaje['destino']) ?>
                        </h5>

                        <!-- Fecha -->
                        <p class="text-muted mb-3">
                            <i class="fas fa-calendar"></i> <?= formatearFecha($viaje['fecha_viaje'], 'corto') ?>
                            <i class="fas fa-clock ms-2"></i> <?= date('g:i A', strtotime($viaje['hora_salida'])) ?>
                        </p>

                        <!-- Conductor -->
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?= $fotoConductorViaje ?>" alt="Conductor"
                                 style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary-light); box-shadow: var(--shadow-md);">
                            <div class="ms-3 flex-grow-1">
                                <strong class="text-primary"><?= htmlspecialchars($viaje['conductor_nombre']) ?></strong>
                                <?php if ($viaje['calificacion_conductor']): ?>
                                    <div class="stars small">
                                        <?php
                                        $rating = round($viaje['calificacion_conductor'], 1);
                                        for ($i = 1; $i <= 5; $i++):
                                            echo $i <= $rating ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                        endfor; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Vehículo -->
                        <?php if ($viaje['marca']): ?>
                            <p class="mb-2 small text-muted">
                                <i class="fas fa-car"></i> <?= htmlspecialchars($viaje['marca'] . ' ' . $viaje['modelo']) ?>
                            </p>
                        <?php endif; ?>

                        <!-- Asientos -->
                        <p class="mb-3">
                            <span class="badge-dark badge-info">
                                <i class="fas fa-users"></i>
                                <?= $viaje['asientos_disponibles'] ?> asiento(s) disponible(s)
                            </span>
                        </p>

                        <!-- Precio y botones -->
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="precio-destacado"><?= formatearPrecio($viaje['precio']) ?></span>
                            <div>
                                <a href="<?= URL_APP ?>/pasajero/detalle-viaje?id=<?= $viaje['id'] ?>" class="btn-dark btn-sm me-2">
                                    Ver <i class="fas fa-arrow-right"></i>
                                </a>
                                <a href="<?= URL_APP ?>/pasajero/seguimiento-viaje?viaje=<?= $viaje['id'] ?>" class="btn-dark btn-sm">
                                    <i class="fas fa-map-location-dot"></i> Seguir
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center">
            <a href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa" class="btn btn-outline-primary btn-lg">
                Buscar Más Viajes <i class="fas fa-map-marked-alt ms-2"></i>
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Sección de Pagos y Métodos de Pago -->
    <div class="mt-5">
        <div class="modern-card">
            <div class="badge-azul p-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-credit-card"></i> Métodos de Pago Rápidos</h5>
                <small class="text-muted">Elige y guarda tu método preferido</small>
            </div>
            <div class="p-4">
                <div class="row row-cols-2 row-cols-md-5 g-3 text-center">
                    <div class="col">
                        <div class="payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp" style="animation-delay: 0.1s;" onclick="seleccionarMetodoPago('efectivo')">
                            <div class="mb-2"><i class="fas fa-money-bill-wave fa-2x" style="color: var(--success-color);"></i></div>
                            <h6 class="text-primary mb-1">Efectivo</h6>
                            <p class="text-muted small mb-0">Paga directo al conductor</p>
                        </div>
                    </div>
                    <div class="col">
                        <div class="payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp" style="animation-delay: 0.2s;" onclick="seleccionarMetodoPago('nequi')">
                            <div class="mb-2"><i class="fas fa-mobile-alt fa-2x" style="color: var(--info-color);"></i></div>
                            <h6 class="text-primary mb-1">Nequi</h6>
                            <p class="text-muted small mb-0">Transferencia instantánea</p>
                        </div>
                    </div>
                    <div class="col">
                        <div class="payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp" style="animation-delay: 0.3s;" onclick="seleccionarMetodoPago('daviplata')">
                            <div class="mb-2"><i class="fas fa-wallet fa-2x" style="color: var(--warning-color);"></i></div>
                            <h6 class="text-primary mb-1">Daviplata</h6>
                            <p class="text-muted small mb-0">Pago móvil rápido</p>
                        </div>
                    </div>
                    <div class="col">
                        <div class="payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp" style="animation-delay: 0.4s;" onclick="seleccionarMetodoPago('tarjeta')">
                            <div class="mb-2"><i class="fas fa-credit-card fa-2x" style="color: var(--primary-light);"></i></div>
                            <h6 class="text-primary mb-1">Tarjeta</h6>
                            <p class="text-muted small mb-0">Crédito/Débito</p>
                        </div>
                    </div>
                    <div class="col">
                        <div class="payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp" style="animation-delay: 0.5s;" onclick="iniciarPago('paypal')">
                            <div class="mb-2"><i class="fab fa-paypal fa-2x" style="color: #003087;"></i></div>
                            <h6 class="text-primary mb-1">PayPal</h6>
                            <p class="text-muted small mb-2">Pago en un clic</p>
                            <div id="paypal-button-container"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Estado de Viajes Activos -->
    <div class="mt-4">
        <div class="modern-card">
            <div class="badge-azul p-3">
                <h5 class="mb-0"><i class="fas fa-route"></i> Mis Viajes Activos</h5>
            </div>
            <div class="p-4">
                <div id="viajes-activos-container">
                    <div class="text-center py-3">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Cargando viajes activos...</span>
                        </div>
                        <p class="mt-2 text-muted">Cargando tus viajes activos...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script async defer
    src="<?= GOOGLE_MAPS_API_URL ?>?key=<?= GOOGLE_MAPS_API_KEY ?>&language=es&region=CO&callback=initMapa">
</script>
<script>
    let mapa;
    let infoWindow;

    function initMapa() {
        const elementoMapa = document.getElementById('mapa');
        if (!elementoMapa) {
            console.error('No se encontró el contenedor del mapa');
            return;
        }

        try {
            // Mostrar estado de carga
            elementoMapa.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100"><div class="text-center"><div class="spinner-border text-primary" role="status"></div><p class="mt-2">Cargando mapa...</p></div></div>';

            mapa = new google.maps.Map(elementoMapa, {
                center: { lat: 10.3910, lng: -75.4794 },
                zoom: 12,
                mapTypeId: 'roadmap',
                styles: [
                    {
                        featureType: "poi",
                        elementType: "labels",
                        stylers: [{ visibility: "off" }]
                    }
                ],
                disableDefaultUI: false,
                zoomControl: true,
                streetViewControl: false,
                fullscreenControl: false
            });

            infoWindow = new google.maps.InfoWindow();

            // Marcar ubicación del usuario
            const marcadorUsuario = new google.maps.Marker({
                position: { lat: 10.3910, lng: -75.4794 },
                map: mapa,
                title: 'Tu ubicación',
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 10,
                    fillColor: '#10b981',
                    fillOpacity: 1,
                    strokeColor: '#ffffff',
                    strokeWeight: 3
                },
                animation: google.maps.Animation.DROP
            });

            // Obtener ubicación real del usuario
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;

                        // Actualizar posición del marcador del usuario
                        marcadorUsuario.setPosition({ lat, lng });

                        // Centrar mapa en la ubicación del usuario
                        mapa.setCenter({ lat, lng });
                        mapa.setZoom(14);

                        infoWindow.setContent('<div style="text-align: center; color: #ffffff; background: rgba(59, 130, 246, 0.9); padding: 12px; border-radius: 8px; border: 2px solid rgba(255, 255, 255, 0.2);"><strong style="color: #ffffff;">Tu ubicación actual</strong><br>Lat: ' + lat.toFixed(4) + ', Lng: ' + lng.toFixed(4) + '</div>');
                        infoWindow.open(mapa, marcadorUsuario);
                    },
                    (error) => {
                        console.warn('Error obteniendo ubicación:', error);
                        infoWindow.setContent('<div style="text-align: center; color: #ffffff; background: rgba(59, 130, 246, 0.9); padding: 12px; border-radius: 8px; border: 2px solid rgba(255, 255, 255, 0.2);"><strong style="color: #ffffff;">Tu ubicación</strong><br>Cartagena, Colombia (ubicación por defecto)</div>');
                        infoWindow.open(mapa, marcadorUsuario);
                    }
                );
            } else {
                infoWindow.setContent('<div style="text-align: center; color: #ffffff; background: rgba(59, 130, 246, 0.9); padding: 12px; border-radius: 8px; border: 2px solid rgba(255, 255, 255, 0.2);"><strong style="color: #ffffff;">Tu ubicación</strong><br>Cartagena, Colombia (geolocalización no disponible)</div>');
                infoWindow.open(mapa, marcadorUsuario);
            }

            // Usar conductores reales de la base de datos
            <?php if (!empty($conductores)): ?>
            const conductoresEnMapa = <?= json_encode($conductores) ?>;
            <?php else: ?>
            const conductoresEnMapa = [];
            <?php endif; ?>

            conductoresEnMapa.forEach(conductor => {
                const marcadorConductor = new google.maps.Marker({
                    position: { lat: parseFloat(conductor.latitud), lng: parseFloat(conductor.longitud) },
                    map: mapa,
                    title: conductor.nombre,
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 8,
                        fillColor: '#667eea',
                        fillOpacity: 1,
                        strokeColor: '#ffffff',
                        strokeWeight: 2
                    },
                    animation: google.maps.Animation.DROP
                });

                // Calcular calificación con estrellas
                let calificacionHTML = '';
                if (conductor.calificacion_promedio) {
                    const rating = parseFloat(conductor.calificacion_promedio);
                    for (let i = 1; i <= 5; i++) {
                        calificacionHTML += i <= rating ? '⭐' : '☆';
                    }
                } else {
                    calificacionHTML = 'Sin calificación';
                }

                const infoWindowConductor = new google.maps.InfoWindow({
                    content: `<div style="text-align: center; padding: 8px; min-width: 200px;">
                        <strong style="font-size: 14px; color: #333;">${conductor.nombre}</strong><br>
                        <span style="color: #666; font-size: 12px;">${conductor.ciudad || 'Ubicación desconocida'}</span><br>
                        <div style="margin: 8px 0;">${calificacionHTML}</div>
                        <span style="color: #28a745; font-weight: bold; font-size: 12px;">${conductor.viajes_activos || 0} viaje(s) activo(s)</span><br>
                        ${conductor.marca && conductor.modelo ? `<span style="color: #667eea; font-size: 11px;">🚗 ${conductor.marca} ${conductor.modelo}</span><br>` : ''}
                        ${conductor.telefono ? `<span style="color: #666; font-size: 11px;">📞 ${conductor.telefono}</span>` : ''}
                    </div>`
                });

                marcadorConductor.addListener('click', () => {
                    infoWindowConductor.open(mapa, marcadorConductor);
                });
            });

            // Actualizar posiciones cada 30 segundos (simulación de tiempo real)
            setInterval(function() {
                console.log('Actualizando posiciones de conductores...');
                // Aquí irían las peticiones AJAX para obtener posiciones reales
            }, 30000);

        } catch (error) {
            console.error('Error inicializando el mapa:', error);
            elementoMapa.innerHTML = '<div class="modern-card" style="background: var(--danger-color); color: #ffffff; padding: 15px; border-radius: 8px; text-align: center;"><i class="fas fa-exclamation-triangle"></i> Error al cargar el mapa</div>';
        }
    }

    // Función para seleccionar método de pago
    function seleccionarMetodoPago(metodo) {
        // Guardar método de pago preferido
        localStorage.setItem('metodo_pago_preferido', metodo);

        // Mostrar notificación
        const notificacion = `
            <div class="modern-card" style="position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px; border: 2px solid var(--success-color); background: var(--success-color);">
                <div style="color: #ffffff; padding: 15px; text-align: center;">
                    <i class="fas fa-check-circle"></i> Método de pago ${metodo} seleccionado
                </div>
                <button type="button" onclick="this.parentElement.remove()" style="position: absolute; top: 5px; right: 10px; background: transparent; border: none; color: #ffffff; font-size: 18px; cursor: pointer;">×</button>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', notificacion);

        // Auto-eliminar después de 3 segundos
        setTimeout(() => {
            const alert = document.querySelector('.alert-success');
            if (alert) alert.remove();
        }, 3000);
    }



    // Lanzar flujo de pago (placeholder para PayPal)
    function iniciarPago(metodo) {
        if (metodo === 'paypal') {
            const contenedor = document.getElementById('paypal-button-container');
            if (contenedor && !contenedor.dataset.loaded) {
                contenedor.dataset.loaded = 'true';
                contenedor.innerHTML = `
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <div class="text-muted small mt-2">Abriendo PayPal...</div>
                `;
                // TODO: Integrar SDK de PayPal y renderizar el botón real
            }
            seleccionarMetodoPago('paypal');
            return;
        }
        seleccionarMetodoPago(metodo);
    }

    // Cargar viajes activos del pasajero
    function cargarViajesActivos() {
        fetch('<?= URL_APP ?>/04_api/reservas/obtener-viajes-activos.php')
            .then(response => response.json())
            .then(data => {
                const container = document.getElementById('viajes-activos-container');

                if (data.success && data.viajes.length > 0) {
                    let html = '<div class="row">';

                    data.viajes.forEach(viaje => {
                        const estadoClass = viaje.estado === 'en_curso' ? 'warning' : 'info';
                        const estadoText = viaje.estado === 'en_curso' ? 'En Curso' : 'Próximo';

                        html += `
                            <div class="col-md-6 mb-3">
                                <div class="card border-${estadoClass}">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0">
                                                ${viaje.origen} → ${viaje.destino}
                                            </h6>
                                            <span class="badge bg-${estadoClass}">${estadoText}</span>
                                        </div>
                                        <p class="card-text small text-muted mb-2">
                                            <i class="fas fa-calendar"></i> ${viaje.fecha_viaje}
                                            <i class="fas fa-clock ms-2"></i> ${viaje.hora_salida}
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <i class="fas fa-user"></i> ${viaje.conductor_nombre}
                                            </small>
                                            <div>
                                                ${viaje.estado === 'confirmado' ?
                                                    `<a href="${URL_APP}/pasajero/seguimiento-viaje?viaje=${viaje.id}"
                                                        class="btn btn-success btn-sm">
                                                        <i class="fas fa-map-marked-alt"></i> Seguir
                                                    </a>` :
                                                    `<a href="${URL_APP}/pasajero/seguimiento-viaje?viaje=${viaje.id}"
                                                        class="btn btn-primary btn-sm">
                                                        <i class="fas fa-eye"></i> Ver
                                                    </a>`
                                                }
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });

                    html += '</div>';
                    container.innerHTML = html;
                } else {
                    container.innerHTML = `
                        <div class="text-center py-4">
                            <i class="fas fa-route fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No tienes viajes activos actualmente</p>
                            <a href="${URL_APP}/pasajero/buscar-viajes-mapa" class="btn btn-primary">
                                <i class="fas fa-map-marked-alt"></i> Buscar Viajes
                            </a>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error cargando viajes activos:', error);
                document.getElementById('viajes-activos-container').innerHTML = `
                    <div class="modern-card" style="background: var(--danger-color); color: #ffffff; padding: 20px; border-radius: 8px; text-align: center;">
                        <i class="fas fa-exclamation-triangle"></i>
                        Error al cargar los viajes activos. Por favor, recarga la página.
                    </div>
                `;
            });
    }

    // Función para el efecto de escritura
    function typeWriter() {
        const phrases = [
            "¿A dónde viajas hoy?",
            "Encuentra conductores disponibles",
            "Viaja seguro y cómodo",
            "La mejor ruta te espera",
            "Tu próximo viaje comienza aquí"
        ];

        let phraseIndex = 0;
        let charIndex = 0;
        let isDeleting = false;
        let typedTextElement = document.querySelector('.typed-text');

        function type() {
            const currentPhrase = phrases[phraseIndex];

            if (isDeleting) {
                typedTextElement.textContent = currentPhrase.substring(0, charIndex - 1);
                charIndex--;
            } else {
                typedTextElement.textContent = currentPhrase.substring(0, charIndex + 1);
                charIndex++;
            }

            let typeSpeed = isDeleting ? 50 : 100;

            if (!isDeleting && charIndex === currentPhrase.length) {
                typeSpeed = 2000; // Pausa al final
                isDeleting = true;
            } else if (isDeleting && charIndex === 0) {
                isDeleting = false;
                phraseIndex = (phraseIndex + 1) % phrases.length;
                typeSpeed = 500; // Pausa antes de nueva frase
            }

            setTimeout(type, typeSpeed);
        }

        type();
    }

    // Función para las acciones rápidas
    function handleQuickAction(action) {
        switch(action) {
            case 'viaje-urgente':
                window.location.href = '<?= URL_APP ?>/pasajero/buscar-viajes-mapa';
                break;
            case 'programar-viaje':
                // Mostrar modal para programar viaje
                showProgramarViajeModal();
                break;
            case 'ver-conductores':
                // Hacer scroll a la sección de conductores
                document.querySelector('.conductor-card')?.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                break;
        }
    }

    // Función para mostrar modal de programar viaje
    function showProgramarViajeModal() {
        const modal = `
            <div class="modal fade" id="programarViajeModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title">
                                <i class="fas fa-calendar-alt me-2"></i>Programar Viaje
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form id="programarViajeForm">
                                <div class="mb-3">
                                    <label class="form-label">Origen</label>
                                    <input type="text" class="form-control" name="origen" placeholder="¿Desde dónde?" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Destino</label>
                                    <input type="text" class="form-control" name="destino" placeholder="¿A dónde?" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Fecha</label>
                                        <input type="date" class="form-control" name="fecha" min="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Hora</label>
                                        <input type="time" class="form-control" name="hora" required>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-primary" onclick="programarViaje()">
                                <i class="fas fa-check me-2"></i>Programar Viaje
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Eliminar modal existente si hay uno
        const existingModal = document.getElementById('programarViajeModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Agregar nuevo modal
        document.body.insertAdjacentHTML('beforeend', modal);

        // Mostrar modal
        const modalElement = new bootstrap.Modal(document.getElementById('programarViajeModal'));
        modalElement.show();
    }

    // Función para programar viaje
    function programarViaje() {
        const form = document.getElementById('programarViajeForm');
        const formData = new FormData(form);

        // Construir URL para buscar-viajes-mapa con los datos
        const params = new URLSearchParams();
        params.append('origen', formData.get('origen'));
        params.append('destino', formData.get('destino'));
        params.append('fecha', formData.get('fecha'));
        params.append('hora', formData.get('hora'));
        params.append('programado', 'true');

        // Redirigir a buscar-viajes-mapa con los parámetros
        window.location.href = `<?= URL_APP ?>/pasajero/buscar-viajes-mapa?${params.toString()}`;
    }

    // Cargar viajes activos al iniciar la página
    document.addEventListener('DOMContentLoaded', function() {
        // Iniciar efecto de escritura
        typeWriter();

        // Configurar eventos de botones rápidos
        document.querySelectorAll('.btn-quick-action').forEach(button => {
            button.addEventListener('click', function() {
                const action = this.getAttribute('data-action');
                handleQuickAction(action);
            });
        });

        // Cargar viajes activos
        cargarViajesActivos();

        // Actualizar cada 30 segundos
        setInterval(cargarViajesActivos, 30000);
    });

    // Estilos para tarjetas de pago
    const style = document.createElement('style');
    style.textContent = `
        .payment-method-card {
            transition: all 0.3s ease;
            cursor: pointer;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            min-height: 160px;
            color: var(--text-primary);
        }
        .payment-method-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            border-color: var(--primary-light);
        }
        .payment-method-card h6 { font-weight: 700; }
        .payment-method-card p { color: var(--text-muted); }
    `;
    document.head.appendChild(style);
</script>

</body>
</html>
