<?php
/**
 * Vista de Seguimiento de Viaje en Tiempo Real
 * ConectaRuta
 */

require_once __DIR__ . '/../../01_configuracion/config.php';
verificarAcceso('pasajero');

// Obtener ID del viaje desde URL
$viajeId = $_GET['viaje_id'] ?? null;

if (!$viajeId) {
    header('Location: ' . URL_APP . '/pasajero/mis-reservas');
    exit;
}

// Verificar que el pasajero tiene acceso a este viaje
$bd = BaseDatos::obtenerInstancia();
$sql = "SELECT r.*, v.*, o.nombre as origen, d.nombre as destino,
               c.nombre as conductor_nombre, c.foto_perfil as conductor_foto,
               c.telefono as conductor_telefono, c.calificacion_promedio
        FROM reservas r
        INNER JOIN viajes v ON r.viaje_id = v.id
        INNER JOIN municipios o ON v.origen_id = o.id
        INNER JOIN municipios d ON v.destino_id = d.id
        INNER JOIN usuarios c ON v.conductor_id = c.id
        WHERE r.viaje_id = ? AND r.pasajero_id = ? AND r.estado != 'cancelada'";

$viaje = $bd->obtenerUno($sql, [$viajeId, $_SESSION['id_usuario']]);

if (!$viaje) {
    header('Location: ' . URL_APP . '/pasajero/mis-reservas');
    exit;
}

// Obtener otros pasajeros del viaje
$sql = "SELECT u.nombre, u.foto_perfil, r.estado as reserva_estado,
               r.fecha_reserva, r.cantidad_asientos
        FROM reservas r
        INNER JOIN usuarios u ON r.pasajero_id = u.id
        WHERE r.viaje_id = ? AND r.estado != 'cancelada' AND r.pasajero_id != ?
        ORDER BY r.fecha_reserva";

$otrosPasajeros = $bd->obtenerTodos($sql, [$viajeId, $_SESSION['id_usuario']]);

// Obtener mensajes recientes del chat
$sql = "SELECT mc.*, u.nombre as usuario_nombre, u.tipo_usuario
        FROM mensajes_chat mc
        INNER JOIN usuarios u ON mc.usuario_id = u.id
        WHERE mc.viaje_id = ?
        ORDER BY mc.fecha_envio DESC
        LIMIT 50";

$mensajesChat = array_reverse($bd->obtenerTodos($sql, [$viajeId]));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de Viaje - ConectaRuta</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <!-- Sistema de Temas Dark Moderno -->
    <link rel="stylesheet" href="<?= URL_APP ?>/08_publico/css/pasajero-dark-theme.css">
    <script src="<?= URL_APP ?>/08_publico/js/theme-manager.js"></script>

    <style>
        .contenedor-principal {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header-viaje {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 4px 20px rgba(0, 123, 255, 0.3);
        }

        .info-viaje-compact {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-item i {
            color: rgba(255, 255, 255, 0.9);
            width: 20px;
        }

        .contenedor-mapa {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }

        .panel-lateral {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }

        .conductor-info {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .conductor-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
        }

        .conductor-detalles h5 {
            margin: 0;
            color: #333;
            font-size: 16px;
        }

        .conductor-detalles .rating {
            color: #ffc107;
            font-size: 14px;
        }

        .estado-viaje-actual {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }

        .estado-viaje-actual.pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .estado-viaje-actual.en_curso {
            background: #d4edda;
            color: #155724;
        }

        .estado-viaje-actual.completado {
            background: #d1ecf1;
            color: #0c5460;
        }

        .lista-pasajeros {
            max-height: 300px;
            overflow-y: auto;
        }

        .pasajero-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 8px;
            transition: background 0.2s ease;
        }

        .pasajero-item:hover {
            background: #e9ecef;
        }

        .pasajero-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #007bff;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 500;
        }

        .acciones-rapidas {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-accion {
            flex: 1;
            min-width: 140px;
        }

        @media (max-width: 768px) {
            .contenedor-principal {
                padding: 10px;
            }

            .header-viaje {
                padding: 15px;
            }

            .info-viaje-compact {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .panel-lateral {
                margin-top: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navegación -->
    <?php include __DIR__ . '/../componentes/navbar.php'; ?>

    <div class="contenedor-principal">
        <!-- Header del viaje -->
        <div class="header-viaje">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h2 class="mb-2">
                        <i class="fas fa-route me-2"></i>
                        Seguimiento en Tiempo Real
                    </h2>
                    <h4 class="mb-3">
                        <?php echo htmlspecialchars($viaje['origen']); ?> → <?php echo htmlspecialchars($viaje['destino']); ?>
                    </h4>
                </div>
                <div class="text-end">
                    <span class="estado-viaje-badge <?php echo $viaje['estado']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $viaje['estado'])); ?>
                    </span>
                </div>
            </div>

            <div class="info-viaje-compact">
                <div class="info-item">
                    <i class="fas fa-calendar"></i>
                    <span><?php echo date('d/m/Y', strtotime($viaje['fecha_salida'])); ?></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-clock"></i>
                    <span><?php echo date('H:i', strtotime($viaje['fecha_salida'])); ?></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-dollar-sign"></i>
                    <span><?php echo formatearPrecio($viaje['precio']); ?></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-users"></i>
                    <span><?php echo count($otrosPasajeros) + 1; ?> pasajeros</span>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Mapa principal -->
            <div class="col-lg-8">
                <div class="contenedor-mapa">
                    <div id="mapa-interactivo" data-viaje-id="<?php echo $viajeId; ?>"></div>

                    <!-- Controles del mapa -->
                    <div class="panel-control-mapa">
                        <button class="btn-control-mapa active" id="btn-seguimiento">
                            <i class="fas fa-satellite-dish"></i>
                            Seguimiento
                        </button>
                        <button class="btn-control-mapa" id="btn-centrar">
                            <i class="fas fa-crosshairs"></i>
                            Centrar
                        </button>
                        <button class="btn-control-mapa" id="btn-chat">
                            <i class="fas fa-comments"></i>
                            Chat
                        </button>
                    </div>

                    <!-- Indicador de conexión -->
                    <div class="indicador-conexion conectando" id="indicador-conexion">
                        <span class="estado-dot"></span>
                        <span>Conectando...</span>
                    </div>
                </div>

                <!-- Panel de chat -->
                <div class="panel-chat-viaje minimizado" id="panel-chat">
                    <div class="chat-header" onclick="toggleChat()">
                        <h6>
                            <i class="fas fa-comments me-2"></i>
                            Chat del Viaje
                        </h6>
                        <i class="fas fa-chevron-up" id="chat-toggle-icon"></i>
                    </div>
                    <div class="chat-body" id="chat-mensajes">
                        <?php foreach ($mensajesChat as $mensaje): ?>
                            <div class="chat-mensaje <?php echo $mensaje['usuario_id'] == $_SESSION['id_usuario'] ? 'propio' : 'otro'; ?>">
                                <?php if ($mensaje['usuario_id'] != $_SESSION['id_usuario']): ?>
                                    <div class="usuario"><?php echo htmlspecialchars($mensaje['usuario_nombre']); ?></div>
                                <?php endif; ?>
                                <div class="contenido"><?php echo htmlspecialchars($mensaje['contenido']); ?></div>
                                <div class="tiempo"><?php echo tiempoTranscurrido($mensaje['fecha_envio']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="chat-input">
                        <input type="text" id="chat-input" placeholder="Escribe un mensaje..." maxlength="200">
                        <button onclick="enviarMensajeChat()">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Panel lateral -->
            <div class="col-lg-4">
                <!-- Estado actual del viaje -->
                <div class="panel-lateral">
                    <h5 class="mb-3">
                        <i class="fas fa-info-circle me-2"></i>
                        Estado del Viaje
                    </h5>

                    <div class="estado-viaje-actual <?php echo $viaje['estado']; ?>" id="estado-viaje-actual">
                        <i class="fas fa-circle me-2"></i>
                        <strong><?php echo ucfirst(str_replace('_', ' ', $viaje['estado'])); ?></strong>
                    </div>

                    <!-- Información del conductor -->
                    <div class="conductor-info">
                        <img src="<?php echo $viaje['conductor_foto'] ? URL_SUBIDAS . $viaje['conductor_foto'] : '/08_publico/img/default-avatar.png'; ?>"
                             alt="Conductor" class="conductor-avatar">
                        <div class="conductor-detalles">
                            <h5><?php echo htmlspecialchars($viaje['conductor_nombre']); ?></h5>
                            <div class="rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= round($viaje['calificacion_promedio']) ? 'text-warning' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                                <span class="ms-1"><?php echo number_format($viaje['calificacion_promedio'], 1); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Acciones rápidas -->
                    <div class="acciones-rapidas">
                        <button class="btn btn-primary btn-accion" onclick="contactarConductor()">
                            <i class="fas fa-phone me-2"></i>
                            Contactar
                        </button>
                        <button class="btn btn-info btn-accion" onclick="verDetallesViaje()">
                            <i class="fas fa-list-alt me-2"></i>
                            Detalles
                        </button>
                    </div>
                </div>

                <!-- Pasajeros -->
                <div class="panel-lateral">
                    <h5 class="mb-3">
                        <i class="fas fa-users me-2"></i>
                        Pasajeros (<?php echo count($otrosPasajeros) + 1; ?>)
                    </h5>

                    <div class="lista-pasajeros">
                        <!-- Yo -->
                        <div class="pasajero-item">
                            <div class="pasajero-avatar">
                                <?php echo strtoupper(substr($_SESSION['nombre'], 0, 2)); ?>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-bold">Tú</div>
                                <small class="text-muted">Pasajero principal</small>
                            </div>
                            <span class="badge bg-success">Activo</span>
                        </div>

                        <!-- Otros pasajeros -->
                        <?php foreach ($otrosPasajeros as $pasajero): ?>
                            <div class="pasajero-item">
                                <?php if ($pasajero['foto_perfil']): ?>
                                    <img src="<?php echo URL_SUBIDAS . $pasajero['foto_perfil']; ?>"
                                         alt="<?php echo htmlspecialchars($pasajero['nombre']); ?>"
                                         class="pasajero-avatar">
                                <?php else: ?>
                                    <div class="pasajero-avatar">
                                        <?php echo strtoupper(substr($pasajero['nombre'], 0, 2)); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <div class="fw-bold"><?php echo htmlspecialchars($pasajero['nombre']); ?></div>
                                    <small class="text-muted">
                                        <?php echo $pasajero['cantidad_asientos']; ?> asiento(s)
                                    </small>
                                </div>
                                <span class="badge bg-<?php echo $pasajero['reserva_estado'] == 'confirmada' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($pasajero['reserva_estado']); ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Información adicional -->
                <div class="panel-lateral">
                    <h5 class="mb-3">
                        <i class="fas fa-shield-alt me-2"></i>
                        Seguridad
                    </h5>

                    <div class="alert alert-info mb-3">
                        <i class="fas fa-info-circle me-2"></i>
                        Comparte tu código de viaje con familiares:
                        <strong class="d-block mt-2"><?php echo $viaje['codigo_reserva']; ?></strong>
                    </div>

                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-secondary" onclick="compartirViaje()">
                            <i class="fas fa-share-alt me-2"></i>
                            Compartir Viaje
                        </button>
                        <button class="btn btn-outline-danger" onclick="reportarEmergencia()">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Reportar Emergencia
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="<?php echo URL_SUBIDAS; ?>general/mapa-interactivo.js"></script>

    <script>
        // Configuración inicial del mapa
        document.addEventListener('DOMContentLoaded', function() {
            // Esperar a que el mapa esté inicializado
            setTimeout(() => {
                if (window.mapaInteractivo) {
                    // Unirse al viaje automáticamente
                    const viajeId = document.getElementById('mapa-interactivo').dataset.viajeId;
                    window.mapaInteractivo.unirseViaje(viajeId);

                    // Actualizar indicador de conexión
                    actualizarIndicadorConexion('conectado');
                }
            }, 2000);
        });

        // Funciones de chat
        function toggleChat() {
            const panel = document.getElementById('panel-chat');
            const icon = document.getElementById('chat-toggle-icon');

            panel.classList.toggle('minimizado');

            if (panel.classList.contains('minimizado')) {
                icon.className = 'fas fa-chevron-up';
            } else {
                icon.className = 'fas fa-chevron-down';
                // Enfocar input
                document.getElementById('chat-input').focus();
            }
        }

        function enviarMensajeChat() {
            const input = document.getElementById('chat-input');
            const mensaje = input.value.trim();

            if (!mensaje) return;

            if (window.mapaInteractivo && window.mapaInteractivo.websocket) {
                const viajeId = document.getElementById('mapa-interactivo').dataset.viajeId;

                window.mapaInteractivo.enviarMensajeWebSocket({
                    tipo: 'mensaje_chat',
                    viaje_id: viajeId,
                    mensaje: mensaje
                });

                input.value = '';
            }
        }

        // Enviar con Enter
        document.getElementById('chat-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                enviarMensajeChat();
            }
        });

        // Funciones de control
        function actualizarIndicadorConexion(estado) {
            const indicador = document.getElementById('indicador-conexion');
            const textos = {
                conectando: 'Conectando...',
                conectado: 'Conectado',
                desconectado: 'Desconectado'
            };

            indicador.className = `indicador-conexion ${estado}`;
            indicador.querySelector('span:last-child').textContent = textos[estado];
        }

        function contactarConductor() {
            // Implementar contacto con conductor
            alert('Función de contacto en desarrollo');
        }

        function verDetallesViaje() {
            // Implementar vista de detalles
            alert('Función de detalles en desarrollo');
        }

        function compartirViaje() {
            const viajeId = document.getElementById('mapa-interactivo').dataset.viajeId;
            const url = `${window.location.origin}${window.location.pathname}?viaje_id=${viajeId}`;

            if (navigator.share) {
                navigator.share({
                    title: 'Mi viaje en ConectaRuta',
                    text: '¡Sigue mi viaje en tiempo real!',
                    url: url
                });
            } else {
                navigator.clipboard.writeText(url);
                alert('Enlace copiado al portapapeles');
            }
        }

        function reportarEmergencia() {
            if (confirm('¿Estás seguro de reportar una emergencia? Se contactará a los servicios de ayuda.')) {
                // Implementar reporte de emergencia
                alert('Función de emergencia en desarrollo');
            }
        }

        // Control de botones del mapa
        document.getElementById('btn-centrar').addEventListener('click', function() {
            if (window.mapaInteractivo) {
                window.mapaInteractivo.ajustarVistaMapa();
            }
        });

        document.getElementById('btn-chat').addEventListener('click', function() {
            toggleChat();
        });

        // Monitorear conexión WebSocket
        setInterval(() => {
            if (window.mapaInteractivo && window.mapaInteractivo.websocket) {
                const estado = window.mapaInteractivo.websocket.readyState;
                if (estado === WebSocket.OPEN) {
                    actualizarIndicadorConexion('conectado');
                } else if (estado === WebSocket.CONNECTING) {
                    actualizarIndicadorConexion('conectando');
                } else {
                    actualizarIndicadorConexion('desconectado');
                }
            }
        }, 5000);
    </script>
</body>
</html>