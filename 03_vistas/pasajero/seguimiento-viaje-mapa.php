<?php
require_once __DIR__ . '/../../01_configuracion/config.php';
verificarAcceso('pasajero');

// Obtener ID del viaje
$viajeId = $_GET['id'] ?? null;

if (!$viajeId) {
    header('Location: ' . URL_APP . '/pasajero/mis-reservas');
    exit;
}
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

    <!-- Sistema de Temas Dark Moderno -->
    <link rel="stylesheet" href="<?= URL_APP ?>/08_publico/css/pasajero-dark-theme.css">
    <script src="<?= URL_APP ?>/08_publico/js/theme-manager.js"></script>

    <style>
        body {
            background: var(--bg-secondary);
            min-height: 100vh;
            padding: 0;
            margin: 0;
            color: var(--text-primary);
        }

        .seguimiento-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .header-seguimiento {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 15px 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }

        .main-content {
            flex: 1;
            display: flex;
            overflow: hidden;
        }

        .mapa-seguimiento-container {
            flex: 1;
            position: relative;
            background: white;
        }

        #mapa-seguimiento-viaje {
            height: 100%;
            width: 100%;
        }

        .panel-lateral {
            width: 380px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: -4px 0 20px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            z-index: 999;
        }

        .viaje-info {
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        .estado-viaje-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: inline-block;
            margin-bottom: 15px;
        }

        .estado-viaje-badge.pendiente {
            background: #fef3c7;
            color: #92400e;
        }

        .estado-viaje-badge.en_curso {
            background: #d1fae5;
            color: #065f46;
            animation: pulse-estado 2s infinite;
        }

        .estado-viaje-badge.completado {
            background: #dbeafe;
            color: #1e40af;
        }

        .estado-viaje-badge.cancelado {
            background: #fee2e2;
            color: #991b1b;
        }

        @keyframes pulse-estado {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: background 0.2s ease;
        }

        .info-item:hover {
            background: #e9ecef;
        }

        .info-item i {
            width: 20px;
            color: #6b7280;
            margin-right: 12px;
            text-align: center;
        }

        .info-item span {
            color: #374151;
            font-size: 14px;
            font-weight: 500;
        }

        .chat-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-header {
            background: var(--primary-color);
            color: white;
            padding: 15px 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .chat-mensajes {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #f8f9fa;
        }

        .chat-mensaje {
            margin-bottom: 15px;
            max-width: 80%;
        }

        .chat-mensaje.propio {
            margin-left: auto;
        }

        .chat-mensaje.otro {
            margin-right: auto;
        }

        .chat-usuario {
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 4px;
            color: #6b7280;
        }

        .chat-mensaje.propio .chat-usuario {
            color: var(--primary-color);
            text-align: right;
        }

        .chat-contenido {
            background: white;
            padding: 12px 16px;
            border-radius: 18px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            font-size: 14px;
            line-height: 1.4;
        }

        .chat-mensaje.propio .chat-contenido {
            background: var(--primary-color);
            color: white;
        }

        .chat-tiempo {
            font-size: 11px;
            color: #9ca3af;
            margin-top: 4px;
        }

        .chat-mensaje.propio .chat-tiempo {
            text-align: right;
        }

        .chat-input-container {
            padding: 15px 20px;
            background: white;
            border-top: 1px solid #e5e7eb;
        }

        .chat-input-group {
            display: flex;
            gap: 10px;
        }

        .chat-input {
            flex: 1;
            border: 2px solid #e5e7eb;
            border-radius: 25px;
            padding: 10px 20px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s ease;
        }

        .chat-input:focus {
            border-color: var(--primary-color);
        }

        .btn-enviar {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-enviar:hover {
            background: #2563eb;
        }

        .acciones-rapidas {
            padding: 15px 20px;
            background: white;
            border-top: 1px solid #e5e7eb;
        }

        .btn-accion {
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px 16px;
            margin: 5px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-accion:hover {
            background: #e5e7eb;
            transform: translateY(-1px);
        }

        .btn-accion.emergencia {
            background: #dc2626;
            color: white;
            border-color: #dc2626;
        }

        .btn-accion.emergencia:hover {
            background: #b91c1c;
            border-color: #b91c1c;
        }

        .estado-conexion {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 8px 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            z-index: 1001;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 500;
            backdrop-filter: blur(10px);
        }

        .estado-conexion.online {
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .estado-conexion.offline {
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .estado-conexion.connecting {
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }

        .loading-overlay.hidden {
            display: none;
        }

        @media (max-width: 768px) {
            .main-content {
                flex-direction: column;
            }

            .panel-lateral {
                width: 100%;
                height: 300px;
                box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.1);
            }

            .mapa-seguimiento-container {
                height: calc(100vh - 300px);
            }
        }
    </style>
</head>
<body>
    <div class="seguimiento-container">
        <!-- Header -->
        <div class="header-seguimiento">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h4 class="mb-0 text-primary">
                        <i class="fas fa-map-marked-alt"></i>
                        Seguimiento de Viaje
                    </h4>
                </div>
                <div class="col-md-6 text-end">
                    <a href="<?= URL_APP ?>/pasajero/panel" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i>
                        Volver al Panel
                    </a>
                    <button onclick="history.back()" class="btn btn-outline-primary btn-sm ms-2">
                        <i class="fas fa-arrow-left"></i>
                        Atrás
                    </button>
                    <button onclick="window.location.href='<?php echo URL_APP; ?>/pasajero/mis-reservas'" class="btn btn-primary btn-sm ms-2">
                        <i class="fas fa-list"></i>
                        Mis Viajes
                    </button>
                </div>
            </div>
        </div>

        <!-- Contenido Principal -->
        <div class="main-content">
            <!-- Mapa -->
            <div class="mapa-seguimiento-container">
                <div id="mapa-seguimiento-viaje"></div>

                <!-- Estado de Conexión -->
                <div class="estado-conexion" id="estado-conexion">
                    <i class="fas fa-circle"></i>
                    <span>Conectando...</span>
                </div>

                <!-- Loading Overlay -->
                <div class="loading-overlay" id="loading-overlay">
                    <div class="text-center">
                        <div class="spinner-border text-primary mb-3" role="status">
                            <span class="visually-hidden">Cargando...</span>
                        </div>
                        <h5 class="text-primary">Cargando mapa de seguimiento...</h5>
                        <p class="text-muted">Por favor espera un momento</p>
                    </div>
                </div>
            </div>

            <!-- Panel Lateral -->
            <div class="panel-lateral">
                <!-- Información del Viaje -->
                <div class="viaje-info">
                    <div class="estado-viaje-badge" id="viaje-estado">
                        CARGANDO...
                    </div>
                    <div id="viaje-informacion">
                        <div class="text-center text-muted">
                            <i class="fas fa-spinner fa-spin"></i>
                            <p class="mb-0 mt-2">Cargando información del viaje...</p>
                        </div>
                    </div>
                </div>

                <!-- Chat -->
                <div class="chat-container">
                    <div class="chat-header">
                        <span>
                            <i class="fas fa-comments"></i>
                            Chat del Viaje
                        </span>
                        <span class="badge bg-light text-dark" id="contador-mensajes">0</span>
                    </div>
                    <div class="chat-mensajes" id="chat-mensajes">
                        <!-- Los mensajes aparecerán aquí -->
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-comments fa-2x mb-3"></i>
                            <p>El chat se activará cuando el viaje comience</p>
                        </div>
                    </div>
                    <div class="chat-input-container">
                        <div class="chat-input-group">
                            <input type="text"
                                   class="chat-input"
                                   id="input-mensaje"
                                   placeholder="Escribe un mensaje..."
                                   disabled>
                            <button class="btn-enviar" id="btn-enviar-mensaje" disabled>
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Acciones Rápidas -->
                <div class="acciones-rapidas">
                    <button class="btn-accion" id="btn-compartir-ubicacion">
                        <i class="fas fa-share-alt"></i>
                        Compartir Ubicación
                    </button>
                    <button class="btn-accion emergencia" id="btn-emergencia">
                        <i class="fas fa-exclamation-triangle"></i>
                        Reportar Emergencia
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JavaScript Personalizado -->
    <script src="<?php echo URL_APP; ?>/08_publico/js/mapa-seguimiento-viaje.js"></script>

    <script>
        // Configurar variables globales
        window.URL_APP = '<?php echo URL_APP; ?>';

        // Ocultar loading cuando se carga el mapa
        window.addEventListener('load', () => {
            setTimeout(() => {
                const loadingOverlay = document.getElementById('loading-overlay');
                if (loadingOverlay) {
                    loadingOverlay.classList.add('hidden');
                }
            }, 2000);
        });

        // Actualizar contador de mensajes
        function actualizarContadorMensajes() {
            const mensajes = document.querySelectorAll('#chat-mensajes .chat-mensaje');
            const contador = document.getElementById('contador-mensajes');
            if (contador) {
                contador.textContent = mensajes.length;
            }
        }

        // Observar cambios en el chat
        const observer = new MutationObserver(() => {
            actualizarContadorMensajes();
        });

        const chatContainer = document.getElementById('chat-mensajes');
        if (chatContainer) {
            observer.observe(chatContainer, {
                childList: true
            });
        }
    </script>
</body>
</html>