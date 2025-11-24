<?php
/**
 * Gestión de Conductores con Monitoreo en Tiempo Real - Administrador
 * Integración con Google Maps API
 */
session_start();
require_once __DIR__ . '/../../01_configuracion/config.php';

if (!estaLogueado() || !esAdmin()) {
    redirigir('/login');
}

try {
    $bd = BaseDatos::obtenerInstancia();

    $sql = "SELECT u.*,
                    COUNT(DISTINCT v.id) as total_viajes,
                    COUNT(DISTINCT CASE WHEN v.estado = 'en_curso' THEN v.id END) as viajes_activos,
                    COUNT(DISTINCT CASE WHEN v.estado = 'completado' THEN v.id END) as viajes_completados,
                    AVG(val.calificacion) as calificacion_promedio,
                    COUNT(val.id) as total_valoraciones,
                    COUNT(DISTINCT ve.id) as vehiculos_activos
             FROM usuarios u
             LEFT JOIN viajes v ON u.id = v.conductor_id
             LEFT JOIN valoraciones val ON u.id = val.conductor_id
             LEFT JOIN vehiculos ve ON u.id = ve.conductor_id AND ve.estado = 'activo'
             WHERE u.tipo_usuario = 'conductor'
             GROUP BY u.id
             ORDER BY u.fecha_registro DESC";

    $conductores = $bd->obtenerTodos($sql);

} catch (Exception $e) {
    $conductores = [];
    $errorMensaje = "Error al cargar conductores";
}

$titulo = 'Gestión de Conductores';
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
        :root {
            --admin-primary: #000000;
            --admin-secondary: #1a1a1a;
            --admin-tertiary: #2d2d2d;
            --admin-quaternary: #404040;
            --admin-light: #f8f9fa;
            --admin-white: #ffffff;
            --admin-gray-light: #e9ecef;
            --admin-gray: #6c757d;
            --admin-accent-blue: #007bff;
            --admin-accent-green: #28a745;
            --admin-accent-red: #dc3545;
            --admin-accent-yellow: #ffc107;
            --admin-gradient: linear-gradient(135deg, #000000 0%, #1a1a1a 50%, #2d2d2d 100%);
            --admin-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            --admin-border: rgba(0, 0, 0, 0.1);
        }

        body {
            background: var(--admin-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .page-header {
            background: var(--admin-gradient);
            color: var(--admin-white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--admin-shadow);
            margin-bottom: 2rem;
        }

        .page-header h2 {
            font-weight: 800;
            margin: 0;
            font-size: 2.2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .card {
            background: var(--admin-white);
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--admin-border);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card {
            padding: 1.5rem;
            border-radius: 16px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card .stat-icon {
            font-size: 3rem;
            opacity: 0.3;
            margin-bottom: 1rem;
        }

        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .stat-card .stat-label {
            color: var(--admin-gray);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9rem;
        }

        /* Mapa de conductores */
        #conductores-map {
            height: 500px;
            border-radius: 16px;
            overflow: hidden;
            border: 2px solid var(--admin-border);
            background: var(--admin-white);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .map-controls {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 1000;
            display: flex;
            gap: 5px;
            flex-direction: column;
        }

        .map-btn {
            background: var(--admin-white);
            border: 2px solid var(--admin-accent-blue);
            color: var(--admin-accent-blue);
            border-radius: 12px;
            padding: 10px 15px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .map-btn:hover {
            background: var(--admin-accent-blue);
            color: var(--admin-white);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 123, 255, 0.3);
        }

        .driver-online {
            background: #28a745;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            animation: pulse-green 2s infinite;
            margin-left: 8px;
        }

        .driver-offline {
            background: #dc3545;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-left: 8px;
        }

        @keyframes pulse-green {
            0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
            100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }

        .live-badge {
            background: #dc3545;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            animation: pulse-badge 2s infinite;
        }

        @keyframes pulse-badge {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .table thead th {
            background: var(--admin-quaternary);
            color: var(--admin-white);
            font-weight: 600;
            padding: 1rem;
        }

        .table tbody tr:hover {
            background: var(--admin-gray-light);
        }

        @media (max-width: 768px) {
            #conductores-map {
                height: 350px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar-admin.php'; ?>

    <div class="container mt-4 mb-5">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2><i class="fas fa-user-tie"></i> <?= $titulo ?></h2>
                    <p class="mb-0 opacity-75">Gestión y monitoreo en tiempo real de conductores activos</p>
                </div>
                <div class="col-md-4 text-end">
                    <span class="live-badge me-2">
                        <i class="fas fa-circle"></i> EN VIVO
                    </span>
                    <a href="panel.php" class="btn btn-light">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
        </div>

        <!-- Estadísticas generales -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <i class="fas fa-users stat-icon" style="color: var(--admin-accent-blue);"></i>
                        <h3 class="stat-number"><?= count($conductores) ?></h3>
                        <p class="stat-label">Total Conductores</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <i class="fas fa-check-circle stat-icon" style="color: var(--admin-accent-green);"></i>
                        <h3 class="stat-number" id="conductores-activos-count">
                            <?= count(array_filter($conductores, fn($c) => $c['estado'] === 'activo')) ?>
                        </h3>
                        <p class="stat-label">Activos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <i class="fas fa-satellite-dish stat-icon" style="color: var(--admin-accent-yellow);"></i>
                        <h3 class="stat-number" id="conductores-online-count">0</h3>
                        <p class="stat-label">En Línea</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stat-card">
                    <div class="card-body">
                        <i class="fas fa-route stat-icon" style="color: var(--admin-accent-red);"></i>
                        <h3 class="stat-number" id="conductores-viajando-count">0</h3>
                        <p class="stat-label">Viajando Ahora</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mapa en tiempo real -->
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-map-marked-alt"></i> Conductores en Tiempo Real
                        <span class="badge bg-success ms-2" id="mapa-status">Conectado</span>
                    </h5>
                    <div>
                        <button class="btn btn-sm btn-light" onclick="centrarMapa()">
                            <i class="fas fa-crosshairs"></i> Centrar
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="actualizarConductores()">
                            <i class="fas fa-sync"></i> Actualizar
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0" style="position: relative;">
                <div id="conductores-map"></div>
            </div>
        </div>

        <!-- Tabla de conductores -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-list"></i> Lista de Conductores
                    <span class="badge bg-light text-dark ms-2"><?= count($conductores) ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($conductores)): ?>
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-info-circle"></i> No hay conductores registrados.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Conductor</th>
                                    <th>Contacto</th>
                                    <th>Viajes</th>
                                    <th>Calificación</th>
                                    <th>Vehículos</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($conductores as $conductor): ?>
                                    <tr>
                                        <td><?= $conductor['id'] ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <strong><?= htmlspecialchars($conductor['nombre']) ?></strong>
                                                <span class="ms-2 driver-offline" id="status-<?= $conductor['id'] ?>"></span>
                                                <?php if ($conductor['verificado']): ?>
                                                    <i class="fas fa-check-circle text-success ms-2"></i>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <small>
                                                <?= htmlspecialchars($conductor['email']) ?><br>
                                                <?= htmlspecialchars($conductor['telefono'] ?? 'N/A') ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?= $conductor['total_viajes'] ?></span>
                                            <?php if ($conductor['viajes_activos'] > 0): ?>
                                                <br><small class="text-success"><?= $conductor['viajes_activos'] ?> activos</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($conductor['calificacion_promedio']): ?>
                                                <span class="text-warning">
                                                    <?= number_format($conductor['calificacion_promedio'], 1) ?>
                                                    <i class="fas fa-star"></i>
                                                </span>
                                                <br><small class="text-muted"><?= $conductor['total_valoraciones'] ?> valoraciones</small>
                                            <?php else: ?>
                                                <span class="text-muted">Sin valoraciones</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?= $conductor['vehiculos_activos'] ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $conductor['estado'] === 'activo' ? 'success' : 'danger' ?>">
                                                <?= ucfirst($conductor['estado']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-info" onclick="verConductor(<?= $conductor['id'] ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if (!$conductor['verificado']): ?>
                                                    <button class="btn btn-success" onclick="verificarConductor(<?= $conductor['id'] ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/pie-admin.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Google Maps API -->
    <script async defer
        src="https://maps.googleapis.com/maps/api/js?key=<?= GOOGLE_MAPS_API_KEY ?>&callback=initMap&libraries=geometry">
    </script>

    <script>
        let map;
        let markers = {};
        let infoWindows = {};
        let updateInterval;
        let conductoresData = [];

        // Inicializar mapa
        function initMap() {
            // Centro en Colombia (Bogotá)
            const colombia = { lat: 4.5709, lng: -74.2973 };
            
            map = new google.maps.Map(document.getElementById('conductores-map'), {
                center: colombia,
                zoom: 6,
                mapTypeControl: true,
                fullscreenControl: true,
                streetViewControl: false,
                styles: [
                    {
                        featureType: 'poi',
                        elementType: 'labels',
                        stylers: [{ visibility: 'off' }]
                    }
                ]
            });

            console.log('✅ Google Maps inicializado');
            
            // Cargar conductores activos
            cargarConductoresActivos();
            
            // Actualizar cada 10 segundos
            updateInterval = setInterval(cargarConductoresActivos, 10000);
        }

        // Cargar conductores activos
        async function cargarConductoresActivos() {
            try {
                const response = await fetch('<?= URL_APP ?>/04_api/admin/obtener-conductores-activos.php');
                const data = await response.json();

                if (data.success) {
                    conductoresData = data.conductores;
                    actualizarMarcadores(data.conductores);
                    actualizarEstadisticas(data.estadisticas);
                    actualizarEstadosConductores(data.conductores);
                    console.log(`📍 ${data.conductores.length} conductores actualizados`);
                }
            } catch (error) {
                console.error('❌ Error cargando conductores:', error);
                document.getElementById('mapa-status').textContent = 'Error';
                document.getElementById('mapa-status').className = 'badge bg-danger ms-2';
            }
        }

        // Actualizar marcadores en el mapa
        function actualizarMarcadores(conductores) {
            const bounds = new google.maps.LatLngBounds();
            const marcadoresActuales = new Set();

            conductores.forEach(conductor => {
                const conductorId = conductor.conductor_id;
                marcadoresActuales.add(conductorId);

                const position = {
                    lat: conductor.ubicacion.lat,
                    lng: conductor.ubicacion.lng
                };

                if (markers[conductorId]) {
                    // Actualizar posición existente
                    markers[conductorId].setPosition(position);
                } else {
                    // Crear nuevo marcador
                    const marker = new google.maps.Marker({
                        position: position,
                        map: map,
                        title: conductor.conductor_nombre,
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: 10,
                            fillColor: conductor.estado_conexion === 'online' ? '#28a745' : '#ffc107',
                            fillOpacity: 1,
                            strokeColor: '#ffffff',
                            strokeWeight: 3
                        },
                        animation: google.maps.Animation.DROP
                    });

                    // Info window
                    const infoWindow = new google.maps.InfoWindow({
                        content: crearContenidoInfoWindow(conductor)
                    });

                    marker.addListener('click', () => {
                        // Cerrar otros info windows
                        Object.values(infoWindows).forEach(iw => iw.close());
                        infoWindow.open(map, marker);
                    });

                    markers[conductorId] = marker;
                    infoWindows[conductorId] = infoWindow;
                }

                bounds.extend(position);
            });

            // Eliminar marcadores de conductores desconectados
            Object.keys(markers).forEach(conductorId => {
                if (!marcadoresActuales.has(parseInt(conductorId))) {
                    markers[conductorId].setMap(null);
                    delete markers[conductorId];
                    delete infoWindows[conductorId];
                }
            });

            // Ajustar vista si hay conductores
            if (conductores.length > 0 && Object.keys(markers).length > 0) {
                map.fitBounds(bounds);
                
                // Si solo hay un conductor, hacer zoom más cercano
                if (conductores.length === 1) {
                    google.maps.event.addListenerOnce(map, 'bounds_changed', function() {
                        map.setZoom(Math.min(map.getZoom(), 13));
                    });
                }
            }
        }

        // Crear contenido del info window
        function crearContenidoInfoWindow(conductor) {
            return `
                <div style="padding: 10px; min-width: 250px;">
                    <div style="display: flex; align-items: center; margin-bottom: 10px;">
                        <img src="${conductor.foto_perfil}" 
                             style="width: 50px; height: 50px; border-radius: 50%; margin-right: 10px; object-fit: cover;">
                        <div>
                            <strong style="color: #333; font-size: 16px;">${conductor.conductor_nombre}</strong>
                            <div style="font-size: 12px; color: #666;">${conductor.conductor_email}</div>
                            ${conductor.calificacion ? 
                                `<div style="color: #ffc107; font-size: 14px;">⭐ ${conductor.calificacion}</div>` : 
                                ''}
                        </div>
                    </div>
                    <div style="border-top: 1px solid #eee; padding-top: 8px;">
                        <div style="margin-bottom: 5px;">
                            <strong style="color: #007bff;">📍 Ruta:</strong><br>
                            <span style="color: #333;">${conductor.viaje.origen} → ${conductor.viaje.destino}</span>
                        </div>
                        <div style="margin-bottom: 5px;">
                            <strong style="color: #28a745;">🚗 Vehículo:</strong><br>
                            <span style="color: #333;">${conductor.vehiculo.descripcion}</span>
                        </div>
                        <div style="margin-bottom: 5px;">
                            <strong style="color: #6f42c1;">👥 Pasajeros:</strong>
                            <span style="color: #333;">${conductor.viaje.pasajeros}</span>
                        </div>
                        <div>
                            <strong style="color: #17a2b8;">🕐 Actualizado:</strong>
                            <span style="color: #666;">${conductor.ubicacion.minutos_desde_actualizacion} min</span>
                        </div>
                    </div>
                    <div style="margin-top: 10px;">
                        <button onclick="verDetallesConductor(${conductor.conductor_id})" 
                                class="btn btn-sm btn-primary" style="width: 100%;">
                            <i class="fas fa-eye"></i> Ver Detalles
                        </button>
                    </div>
                </div>
            `;
        }

        // Actualizar estadísticas
        function actualizarEstadisticas(stats) {
            if (stats) {
                document.getElementById('conductores-online-count').textContent = stats.conductores_online;
                document.getElementById('conductores-viajando-count').textContent = stats.total_conductores;
            }
        }

        // Actualizar estados visuales de conductores en tabla
        function actualizarEstadosConductores(conductores) {
            const conductoresOnline = conductores.map(c => c.conductor_id);
            
            document.querySelectorAll('[id^="status-"]').forEach(elemento => {
                const conductorId = parseInt(elemento.id.replace('status-', ''));
                
                if (conductoresOnline.includes(conductorId)) {
                    elemento.className = 'ms-2 driver-online';
                    elemento.title = 'En línea';
                } else {
                    elemento.className = 'ms-2 driver-offline';
                    elemento.title = 'Desconectado';
                }
            });
        }

        // Centrar mapa
        function centrarMapa() {
            if (conductoresData.length > 0) {
                const bounds = new google.maps.LatLngBounds();
                conductoresData.forEach(conductor => {
                    bounds.extend({
                        lat: conductor.ubicacion.lat,
                        lng: conductor.ubicacion.lng
                    });
                });
                map.fitBounds(bounds);
            } else {
                map.setCenter({ lat: 4.5709, lng: -74.2973 });
                map.setZoom(6);
            }
            mostrarNotificacion('Mapa Centrado', 'Vista ajustada a conductores activos', 'success');
        }

        // Actualizar conductores manualmente
        function actualizarConductores() {
            const btn = event.target.closest('button');
            const icon = btn.querySelector('i');
            icon.classList.add('fa-spin');
            
            cargarConductoresActivos().then(() => {
                icon.classList.remove('fa-spin');
                mostrarNotificacion('Actualizado', 'Datos de conductores actualizados', 'success');
            });
        }

        // Ver detalles del conductor
        function verConductor(conductorId) {
            window.location.href = `detalle-usuario.php?id=${conductorId}`;
        }

        function verDetallesConductor(conductorId) {
            verConductor(conductorId);
        }

        // Verificar conductor
        function verificarConductor(conductorId) {
            if (!confirm('¿Verificar este conductor?')) return;

            fetch('<?= URL_APP ?>/04_api/admin/verificar-conductor.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({conductor_id: conductorId})
            })
            .then(response => response.json())
            .then(data => {
                mostrarNotificacion('Verificación', data.mensaje, data.exito ? 'success' : 'danger');
                if (data.exito) setTimeout(() => location.reload(), 1500);
            });
        }

        // Sistema de notificaciones
        function mostrarNotificacion(titulo, mensaje, tipo = 'info') {
            const notificacion = document.createElement('div');
            notificacion.className = `alert alert-${tipo} alert-dismissible fade show position-fixed`;
            notificacion.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notificacion.innerHTML = `
                <h6 class="mb-1"><i class="fas fa-info-circle me-2"></i>${titulo}</h6>
                <p class="mb-0">${mensaje}</p>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(notificacion);

            setTimeout(() => {
                if (notificacion.parentNode) {
                    notificacion.remove();
                }
            }, 4000);
        }

        // Limpiar al salir
        window.addEventListener('beforeunload', () => {
            if (updateInterval) clearInterval(updateInterval);
        });
    </script>
</body>
</html>