<?php
require_once __DIR__ . '/../../01_configuracion/config.php';
verificarAcceso('pasajero');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapa Interactivo - ConectaRuta</title>
    <meta name="description" content="Mapa interactivo con geolocalización y búsqueda de viajes en tiempo real">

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
            background: var(--bg-primary);
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            overflow-x: hidden;
        }

        .mapa-wrapper {
            position: relative;
            min-height: calc(100vh - 136px);
            display: flex;
            flex-direction: column;
            gap: 20px;
            padding: 20px;
        }

        .header-section {
            background: var(--gradient-primary);
            backdrop-filter: var(--backdrop-blur);
            padding: 28px 32px;
            box-shadow: var(--shadow-xl);
            z-index: 1000;
            flex-shrink: 0;
            border: 1px solid var(--border-accent);
            border-radius: 16px;
            position: relative;
            overflow: hidden;
            animation: slideDown 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at top right, rgba(255,255,255,0.1), transparent);
            pointer-events: none;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .page-title {
            color: var(--text-inverse);
            font-size: 32px;
            font-weight: 900;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .page-title i {
            font-size: 36px;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .header-buttons {
            display: flex;
            gap: 12px;
        }

        .btn-header {
            background: rgba(255, 255, 255, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.3);
            padding: 12px 24px;
            border-radius: 12px;
            color: var(--text-inverse);
            font-weight: 700;
            font-size: 13px;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            backdrop-filter: blur(10px);
        }

        .btn-header i {
            font-size: 16px;
        }

        .btn-header:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
            text-decoration: none;
            color: var(--text-inverse);
        }

        .main-content {
            flex: 1;
            display: flex;
            position: relative;
            overflow: hidden;
            gap: 20px;
        }

        .mapa-container {
            flex: 1;
            position: relative;
            background: white;
            border: 2px solid var(--border-color);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            animation: fadeInLeft 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        #mapa-interactivo {
            width: 100%;
            height: 100%;
            min-height: 600px;
            border-radius: 14px;
        }

        .side-panel {
            width: 380px;
            background: var(--bg-card);
            backdrop-filter: var(--backdrop-blur);
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 28px;
            overflow-y: auto;
            z-index: 999;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            animation: fadeInRight 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            border-left: 3px solid var(--primary-light);
        }

        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .side-panel::-webkit-scrollbar {
            width: 6px;
        }

        .side-panel::-webkit-scrollbar-track {
            background: var(--bg-secondary);
            border-radius: 10px;
        }

        .side-panel::-webkit-scrollbar-thumb {
            background: var(--primary-light);
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .side-panel::-webkit-scrollbar-thumb:hover {
            background: var(--accent-blue);
        }

        .panel-header {
            color: var(--text-primary);
            margin-bottom: 28px;
            font-size: 22px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--border-accent);
        }

        .panel-header i {
            color: var(--primary-light);
            font-size: 26px;
        }

        .panel-section {
            background: var(--bg-glass);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-md);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            animation: slideUp 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .panel-section:hover {
            border-color: var(--primary-light);
            box-shadow: var(--shadow-lg);
            transform: translateY(-2px);
        }

        .panel-section h5 {
            color: var(--text-primary);
            margin: 0 0 16px 0;
            font-size: 16px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .panel-section h5 i {
            color: var(--primary-light);
            font-size: 18px;
        }

        .gps-status {
            background: var(--bg-secondary);
            border: 2px solid var(--border-color);
            border-radius: 12px;
            padding: 18px;
            border-left: 4px solid var(--primary-light);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
        }

        .gps-status.connecting {
            border-left-color: var(--warning-color);
            background: rgba(245, 158, 11, 0.08);
        }

        .gps-status.connected {
            border-left-color: var(--success-color);
            background: rgba(16, 185, 129, 0.08);
        }

        .gps-status.error {
            border-left-color: var(--danger-color);
            background: rgba(239, 68, 68, 0.08);
        }

        .gps-status h6 {
            color: var(--text-primary);
            font-size: 14px;
            margin: 0 0 10px 0;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .gps-status i {
            font-size: 16px;
        }

        .gps-status .spinner {
            animation: spin 2s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .coordinates {
            font-family: 'Courier New', monospace;
            font-size: 13px;
            color: var(--text-muted);
            margin: 8px 0;
            background: var(--bg-secondary);
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            line-height: 1.6;
        }

        .accuracy {
            font-size: 13px;
            color: var(--success-color);
            font-weight: 700;
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-action {
            background: var(--gradient-primary);
            color: var(--text-inverse);
            border: 2px solid var(--border-accent);
            padding: 14px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            width: 100%;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-decoration: none;
            cursor: pointer;
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-action::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.6s;
        }

        .btn-action:hover::before {
            left: 100%;
        }

        .btn-action i {
            font-size: 16px;
        }

        .btn-action:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-light);
            background: var(--gradient-accent);
            text-decoration: none;
            color: var(--text-inverse);
        }

        .btn-action:active {
            transform: translateY(-1px);
        }

        .info-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .info-list li {
            color: var(--text-secondary);
            font-size: 13px;
            line-height: 1.8;
            margin-bottom: 14px;
            padding: 12px;
            background: var(--bg-secondary);
            border-radius: 8px;
            border-left: 3px solid var(--primary-light);
            transition: all 0.3s ease;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .info-list li:last-child {
            margin-bottom: 0;
        }

        .info-list li:hover {
            background: var(--bg-tertiary);
            transform: translateX(4px);
            border-left-color: var(--accent-blue);
        }

        .info-list li i {
            color: var(--primary-light);
            flex-shrink: 0;
            margin-top: 2px;
        }

        .location-info {
            position: absolute;
            bottom: 25px;
            left: 25px;
            background: var(--bg-card);
            padding: 16px 20px;
            border-radius: 12px;
            font-size: 13px;
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: var(--shadow-xl);
            backdrop-filter: var(--backdrop-blur);
            border: 1px solid var(--border-color);
            animation: slideUp 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .location-info.connecting {
            color: var(--warning-color);
            border-left: 4px solid var(--warning-color);
        }

        .location-info.connected {
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .location-info.error {
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        .location-info i {
            font-size: 16px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.6; transform: scale(1.1); }
        }

        .btn-retry {
            background: var(--gradient-danger);
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 12px;
        }

        .btn-retry:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Responsive */
        @media (max-width: 1200px) {
            .side-panel {
                width: 340px;
            }
        }

        @media (max-width: 992px) {
            .page-title {
                font-size: 24px;
            }

            .header-section {
                padding: 20px 24px;
            }

            .btn-header {
                padding: 10px 18px;
                font-size: 12px;
            }

            .side-panel {
                width: 320px;
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .mapa-wrapper {
                gap: 16px;
                padding: 16px;
            }

            .header-section {
                padding: 20px;
            }

            .page-title {
                font-size: 20px;
                gap: 10px;
            }

            .page-title i {
                font-size: 28px;
            }

            .header-content {
                flex-direction: column;
                gap: 12px;
            }

            .header-buttons {
                width: 100%;
                gap: 10px;
            }

            .btn-header {
                flex: 1;
                justify-content: center;
            }

            .main-content {
                flex-direction: column;
                gap: 16px;
            }

            .mapa-container {
                min-height: 400px;
            }

            .side-panel {
                width: 100%;
                max-height: 350px;
                order: -1;
                border-left: none;
                border-top: 3px solid var(--primary-light);
                border-radius: 16px;
            }

            .location-info {
                bottom: 15px;
                left: 15px;
                font-size: 12px;
                padding: 12px 16px;
            }
        }

        @media (max-width: 576px) {
            .mapa-wrapper {
                gap: 12px;
                padding: 12px;
            }

            .header-section {
                padding: 16px;
            }

            .page-title {
                font-size: 18px;
            }

            .page-title i {
                font-size: 24px;
            }

            .panel-section {
                padding: 16px;
                margin-bottom: 16px;
            }

            .btn-action {
                padding: 12px 16px;
                font-size: 12px;
            }

            .info-list li {
                font-size: 12px;
                padding: 10px;
            }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="mapa-wrapper">
    <!-- Header -->
    <div class="header-section">
        <div class="header-content">
            <h1 class="page-title">
                <i class="fas fa-map-marked-alt"></i>
                Mapa Interactivo
            </h1>
            <div class="header-buttons">
                <a href="<?= URL_APP ?>/pasajero/panel" class="btn-header">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
                <a href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa" class="btn-header">
                    <i class="fas fa-route"></i> Buscar Viajes
                </a>
            </div>
        </div>
    </div>

    <!-- Contenido Principal -->
    <div class="main-content">
        <!-- Panel Lateral -->
        <div class="side-panel" id="side-panel">
            <div class="panel-header">
                <i class="fas fa-compass"></i> Navegación
            </div>

            <!-- Estado de GPS -->
            <div class="panel-section">
                <h5><i class="fas fa-satellite"></i> Estado del GPS</h5>
                <div class="gps-status connecting" id="gps-status">
                    <h6><i class="fas fa-spinner fa-spin"></i> Obteniendo ubicación...</h6>
                </div>
            </div>

            <!-- Controles del mapa -->
            <div class="panel-section">
                <h5><i class="fas fa-gamepad"></i> Controles</h5>
                <button class="btn-action" onclick="centerMap()">
                    <i class="fas fa-crosshairs"></i> Centrar
                </button>
                <button class="btn-action" onclick="zoomIn()">
                    <i class="fas fa-search-plus"></i> Acercar
                </button>
                <button class="btn-action" onclick="zoomOut()">
                    <i class="fas fa-search-minus"></i> Alejar
                </button>
            </div>

            <!-- Información -->
            <div class="panel-section">
                <h5><i class="fas fa-info-circle"></i> Instrucciones</h5>
                <ul class="info-list">
                    <li>
                        <i class="fas fa-mouse-pointer"></i>
                        <span><strong>Click:</strong> Ver información</span>
                    </li>
                    <li>
                        <i class="fas fa-hand-paper"></i>
                        <span><strong>Arrastrar:</strong> Mover mapa</span>
                    </li>
                    <li>
                        <i class="fas fa-scroll"></i>
                        <span><strong>Scroll:</strong> Zoom</span>
                    </li>
                    <li>
                        <i class="fas fa-pointer"></i>
                        <span><strong>Doble click:</strong> Centrar y zoom</span>
                    </li>
                </ul>
            </div>

            <!-- Acciones rápidas -->
            <div class="panel-section">
                <h5><i class="fas fa-bolt"></i> Acciones</h5>
                <a href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa" class="btn-action">
                    <i class="fas fa-route"></i> Buscar Viaje
                </a>
                <a href="<?= URL_APP ?>/pasajero/mis-reservas" class="btn-action">
                    <i class="fas fa-ticket-alt"></i> Mis Reservas
                </a>
            </div>
        </div>

        <!-- Mapa Principal -->
        <div class="mapa-container">
            <div id="mapa-interactivo"></div>

            <!-- Estado de Ubicación -->
            <div class="location-info connecting" id="location-status">
                <i class="fas fa-circle"></i>
                <span>Obteniendo ubicación...</span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/pie.php'; ?>

<!-- Google Maps API -->
<script async defer
        src="<?= GOOGLE_MAPS_API_URL ?>?key=<?= GOOGLE_MAPS_API_KEY ?>&language=es&region=CO&callback=initMap">
</script>

<script>
    let mapa;
    let marcadorUsuario;
    let infoWindow;
    let usuarioPosicion = null;

    function initMap() {
        console.log('🗺️ Inicializando mapa interactivo...');

        const elementoMapa = document.getElementById('mapa-interactivo');
        if (!elementoMapa) {
            console.error('❌ No se encontró el contenedor del mapa');
            return;
        }

        try {
            mapa = new google.maps.Map(elementoMapa, {
                center: { lat: 4.5709, lng: -74.2973 },
                zoom: 13,
                mapTypeId: 'roadmap',
                styles: [
                    {
                        "featureType": "landscape",
                        "elementType": "geometry",
                        "stylers": [{"color": "#f8fafc"}]
                    },
                    {
                        "featureType": "water",
                        "elementType": "geometry",
                        "stylers": [{"color": "#bfdbfe"}]
                    },
                    {
                        "featureType": "road",
                        "elementType": "geometry",
                        "stylers": [{"color": "#ffffff"}]
                    }
                ],
                disableDefaultUI: false,
                zoomControl: true,
                zoomControlOptions: {
                    position: google.maps.ControlPosition.RIGHT_CENTER
                },
                streetViewControl: false,
                fullscreenControl: false,
                mapTypeControl: false,
                gestureHandling: 'cooperative'
            });

            infoWindow = new google.maps.InfoWindow({
                maxWidth: 300
            });

            console.log('✅ Mapa creado exitosamente');

            obtenerUbicacionUsuario();
            configurarEventosMapa();

        } catch (error) {
            console.error('❌ Error creando el mapa:', error);
            mostrarErrorMapa('Error al cargar el mapa: ' + error.message);
        }
    }

    function obtenerUbicacionUsuario() {
        console.log('📍 Obteniendo ubicación del usuario...');

        const locationStatus = document.getElementById('location-status');
        const gpsStatus = document.getElementById('gps-status');

        locationStatus.className = 'location-info connecting';
        locationStatus.innerHTML = '<i class="fas fa-circle"></i><span>Obteniendo ubicación...</span>';

        gpsStatus.className = 'gps-status connecting';
        gpsStatus.innerHTML = '<h6><i class="fas fa-spinner fa-spin"></i> Obteniendo ubicación...</h6>';

        if (!navigator.geolocation) {
            console.error('❌ Geolocalización no soportada');
            actualizarEstadoGPS('error', 'GPS no compatible', 'Tu navegador no soporta geolocalización');
            return;
        }

        const opciones = {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        };

        navigator.geolocation.getCurrentPosition(
            (position) => {
                console.log('✅ Ubicación obtenida exitosamente');

                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const accuracy = position.coords.accuracy;

                usuarioPosicion = { lat, lng };

                mapa.setCenter({ lat, lng });
                mapa.setZoom(15);

                marcadorUsuario = new google.maps.Marker({
                    position: { lat, lng },
                    map: mapa,
                    title: 'Tu ubicación actual',
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 12,
                        fillColor: '#10b981',
                        fillOpacity: 1,
                        strokeColor: '#ffffff',
                        strokeWeight: 3
                    },
                    animation: google.maps.Animation.DROP
                });

                const infoContent = `
                    <div style="text-align: center; padding: 15px; max-width: 280px;">
                        <div style="color: #10b981; font-size: 18px; font-weight: bold; margin-bottom: 10px;">
                            <i class="fas fa-map-marker-alt"></i> Tu ubicación actual
                        </div>
                        <div style="font-family: 'Courier New', monospace; font-size: 13px; color: #6b7280; background: #f3f4f6; padding: 10px; border-radius: 8px; margin-bottom: 10px; line-height: 1.6;">
                            <strong>Lat:</strong> ${lat.toFixed(6)}<br>
                            <strong>Lng:</strong> ${lng.toFixed(6)}
                        </div>
                        <div style="font-size: 13px; color: #10b981; font-weight: 700;">
                            <i class="fas fa-crosshairs"></i> Precisión: ±${Math.round(accuracy)}m
                        </div>
                    </div>
                `;

                marcadorUsuario.addListener('click', () => {
                    infoWindow.setContent(infoContent);
                    infoWindow.open(mapa, marcadorUsuario);
                });

                actualizarEstadoGPS('connected', 'GPS Activo', infoContent);
                
                // Actualizar los valores en el HTML
                document.getElementById('coord-lat').textContent = lat.toFixed(6);
                document.getElementById('coord-lng').textContent = lng.toFixed(6);
                document.getElementById('accuracy-text').textContent = `±${Math.round(accuracy)}m`;

                console.log('📍 Ubicación:', { lat, lng, accuracy });
            },
            (error) => {
                console.error('❌ Error obteniendo ubicación:', error);

                let mensaje = 'Error desconocido';
                switch (error.code) {
                    case error.PERMISSION_DENIED:
                        mensaje = 'Permiso de geolocalización denegado';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        mensaje = 'Información de ubicación no disponible';
                        break;
                    case error.TIMEOUT:
                        mensaje = 'Tiempo de espera agotado';
                        break;
                }

                actualizarEstadoGPS('error', 'Error de GPS', mensaje);
            },
            opciones
        );
    }

    function actualizarEstadoGPS(estado, titulo, contenido) {
        const locationStatus = document.getElementById('location-status');
        const gpsStatus = document.getElementById('gps-status');

        locationStatus.className = `location-info ${estado}`;
        if (estado === 'connected') {
            locationStatus.innerHTML = '<i class="fas fa-check-circle"></i><span>Ubicación activa</span>';
        } else if (estado === 'error') {
            locationStatus.innerHTML = '<i class="fas fa-exclamation-circle"></i><span>Error de GPS</span>';
        }

        gpsStatus.className = `gps-status ${estado}`;
        if (estado === 'connected') {
            // Mostrar coordenadas y precisión
            gpsStatus.innerHTML = `
                <h6><i class="fas fa-check-circle"></i> Tu ubicación actual</h6>
                <div class="coordinates" style="margin-bottom: 12px;">
                    <div style="color: var(--text-secondary); font-size: 12px; margin-bottom: 6px;"><strong>Latitud:</strong></div>
                    <div style="color: var(--text-primary); font-weight: 700; font-size: 14px;" id="coord-lat"></div>
                    <div style="color: var(--text-secondary); font-size: 12px; margin-top: 8px; margin-bottom: 6px;"><strong>Longitud:</strong></div>
                    <div style="color: var(--text-primary); font-weight: 700; font-size: 14px;" id="coord-lng"></div>
                </div>
                <div class="accuracy">
                    <i class="fas fa-crosshairs"></i>
                    <span id="accuracy-text">Precisión calculándose...</span>
                </div>
            `;
        } else if (estado === 'error') {
            gpsStatus.innerHTML = `
                <h6><i class="fas fa-exclamation-triangle"></i> ${titulo}</h6>
                <p style="color: var(--text-secondary); margin: 10px 0; font-size: 13px;">${contenido}</p>
                <button onclick="obtenerUbicacionUsuario()" class="btn-retry">
                    <i class="fas fa-redo"></i> Reintentar
                </button>
            `;
        }
    }

    function configurarEventosMapa() {
        mapa.addListener('dblclick', (event) => {
            mapa.setCenter(event.latLng);
            mapa.setZoom(mapa.getZoom() + 2);
        });
    }

    function centerMap() {
        if (marcadorUsuario && usuarioPosicion) {
            console.log('🎯 Centrando mapa en ubicación del usuario');
            mapa.setCenter(usuarioPosicion);
            mapa.setZoom(15);

            marcadorUsuario.setAnimation(google.maps.Animation.BOUNCE);
            setTimeout(() => {
                marcadorUsuario.setAnimation(null);
            }, 2000);
        } else {
            console.log('🔄 No hay ubicación, obteniendo de nuevo...');
            obtenerUbicacionUsuario();
        }
    }

    function zoomIn() {
        const currentZoom = mapa.getZoom();
        mapa.setZoom(currentZoom + 1);
    }

    function zoomOut() {
        const currentZoom = mapa.getZoom();
        mapa.setZoom(currentZoom - 1);
    }

    function mostrarErrorMapa(mensaje) {
        const elementoMapa = document.getElementById('mapa-interactivo');
        if (elementoMapa) {
            elementoMapa.innerHTML = `
                <div style="display: flex; align-items: center; justify-content: center; height: 100%; background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); color: #dc3545; text-align: center; padding: 40px;">
                    <div style="text-align: center; animation: slideUp 0.5s ease-out;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 64px; margin-bottom: 20px; display: block;"></i>
                        <h3 style="margin: 0 0 20px 0; font-weight: 900;">Error al cargar el mapa</h3>
                        <p style="margin: 0 0 20px 0; font-size: 16px;">${mensaje}</p>
                        <button onclick="location.reload()" class="btn-retry" style="background: var(--gradient-danger); color: white; padding: 12px 24px; font-size: 14px;">
                            <i class="fas fa-redo me-2"></i> Reintentar
                        </button>
                    </div>
                </div>
            `;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        console.log('📱 DOM cargado, esperando Google Maps...');
    });
</script>

</body>
</html>