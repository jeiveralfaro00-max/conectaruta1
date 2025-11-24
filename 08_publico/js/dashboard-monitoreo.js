/**
 * Dashboard de Monitoreo en Tiempo Real - ConectaRuta
 *
 * Sistema de monitoreo con actualizaciones automáticas,
 * gráficos interactivos y notificaciones en vivo
 */

class DashboardMonitoreo {
    constructor() {
        this.websocket = null;
        this.intervaloActualizacion = null;
        this.graficos = {};
        this.mapa = null;
        this.marcadoresViajes = {};
        this.ultimaActualizacion = null;

        this.inicializar();
    }

    /**
     * Inicializa el dashboard
     */
    async inicializar() {
        try {
            console.log('Inicializando dashboard de monitoreo...');

            // Inicializar WebSocket para actualizaciones en tiempo real
            this.conectarWebSocket();

            // Inicializar mapa
            this.inicializarMapa();

            // Configurar actualización automática
            this.configurarActualizacionAutomatica();

            // Configurar eventos de usuario
            this.configurarEventos();

            // Cargar datos iniciales
            await this.cargarDatosIniciales();

            console.log('Dashboard de monitoreo inicializado correctamente');

        } catch (error) {
            console.error('Error inicializando dashboard:', error);
            this.mostrarError('Error al inicializar el dashboard');
        }
    }

    /**
     * Conecta WebSocket para actualizaciones en tiempo real
     */
    conectarWebSocket() {
        try {
            const protocolo = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            const host = window.location.hostname;
            const puerto = window.location.port || '80';

            const wsUrl = `${protocolo}//${host}:8080`;

            this.websocket = new WebSocket(wsUrl);

            this.websocket.onopen = () => {
                console.log('Conectado a WebSocket de monitoreo');
                this.suscribirEventos();
                this.actualizarEstadoConexion(true);
            };

            this.websocket.onmessage = (evento) => {
                this.procesarMensajeWebSocket(JSON.parse(evento.data));
            };

            this.websocket.onerror = (error) => {
                console.error('Error WebSocket monitoreo:', error);
                this.actualizarEstadoConexion(false);
            };

            this.websocket.onclose = () => {
                console.log('Desconectado de WebSocket monitoreo');
                this.actualizarEstadoConexion(false);
                setTimeout(() => this.conectarWebSocket(), 5000);
            };

        } catch (error) {
            console.error('Error conectando WebSocket:', error);
        }
    }

    /**
     * Se suscribe a eventos del sistema
     */
    suscribirEventos() {
        if (!this.websocket || this.websocket.readyState !== WebSocket.OPEN) {
            return;
        }

        this.websocket.send(JSON.stringify({
            tipo: 'suscribir',
            canales: ['viajes_activos', 'pagos', 'alertas', 'usuarios_conectados']
        }));
    }

    /**
     * Procesa mensaje del WebSocket
     */
    procesarMensajeWebSocket(mensaje) {
        switch (mensaje.tipo) {
            case 'viaje_actualizado':
                this.actualizarViajeActivo(mensaje.viaje);
                break;

            case 'nuevo_pago':
                this.agregarPagoReciente(mensaje.pago);
                this.actualizarMetricasPagos(mensaje.pago);
                break;

            case 'nueva_alerta':
                this.agregarAlertaReciente(mensaje.alerta);
                this.actualizarContadorAlertas();
                break;

            case 'usuarios_conectados':
                this.actualizarUsuariosConectados(mensaje.cantidad);
                break;

            case 'metricas_actualizadas':
                this.actualizarMetricasGenerales(mensaje.metricas);
                break;

            default:
                console.log('Mensaje WebSocket no manejado:', mensaje);
        }
    }

    /**
     * Inicializa el mapa de viajes con Google Maps
     */
    async inicializarMapa() {
        try {
            // Cargar Google Maps API si no está cargada
            if (typeof google === 'undefined' || !google.maps) {
                await this.cargarGoogleMaps();
            }

            const mapaElement = document.getElementById('mapa-viajes');
            if (!mapaElement) {
                throw new Error('Contenedor del mapa no encontrado');
            }

            // Configuración del mapa
            const opcionesMapa = {
                center: { lat: 4.5709, lng: -74.2973 }, // Centro de Colombia
                zoom: 6,
                zoomControl: true,
                mapTypeControl: true,
                streetViewControl: false,
                fullscreenControl: true,
                mapTypeControlOptions: {
                    style: google.maps.MapTypeControlStyle.HORIZONTAL_BAR,
                    position: google.maps.ControlPosition.TOP_RIGHT
                },
                zoomControlOptions: {
                    position: google.maps.ControlPosition.RIGHT_CENTER
                },
                styles: this.obtenerEstilosMapaMonitoreo(),
                gestureHandling: 'cooperative'
            };

            // Crear mapa
            this.mapa = new google.maps.Map(mapaElement, opcionesMapa);
            this.googleMaps = google.maps;

            // Inicializar servicios
            this.geocoder = new google.maps.Geocoder();
            this.infoWindow = new google.maps.InfoWindow();

            // Evento cuando mapa está listo
            google.maps.event.addListenerOnce(this.mapa, 'idle', () => {
                console.log('Mapa de monitoreo Google Maps inicializado');
                this.cargarViajesActivosMapa();
            });

        } catch (error) {
            console.error('Error inicializando mapa:', error);
            this.mostrarError('Error al inicializar el mapa de monitoreo');
        }
    }

    /**
     * Carga la API de Google Maps
     */
    async cargarGoogleMaps() {
        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.async = true;
            script.defer = true;

            const apiKey = 'AIzaSyCc237o8tr59IMSYHs9jjFhNVoJkr7nElA';
            script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=places,geometry&callback=initMonitoreoDashboard&language=es&region=CO`;

            // Definir callback global
            window.initMonitoreoDashboard = () => {
                delete window.initMonitoreoDashboard;
                resolve();
            };

            script.onerror = () => {
                reject(new Error('Error cargando Google Maps API para monitoreo'));
            };

            document.head.appendChild(script);
        });
    }

    /**
     * Carga viajes activos en el mapa
     */
    async cargarViajesActivosMapa() {
        try {
            const respuesta = await fetch('/04_api/monitoreo/viajes-activos.php');
            const viajes = await respuesta.json();

            viajes.forEach(viaje => {
                this.agregarMarcadorViaje(viaje);
            });

        } catch (error) {
            console.error('Error cargando viajes activos:', error);
        }
    }

    /**
     * Agrega marcador de viaje al mapa con Google Maps
     */
    async agregarMarcadorViaje(viaje) {
        if (!this.mapa || !viaje.latitud_actual || !viaje.longitud_actual) {
            return;
        }

        // Obtener coordenadas si no existen
        let posicion = { lat: viaje.latitud_actual, lng: viaje.longitud_actual };

        // Si no hay coordenadas exactas, intentar geocodificar
        if (!viaje.latitud_actual || !viaje.longitud_actual) {
            const coordsOrigen = await this.obtenerCoordenadasDireccion(viaje.origen);
            if (coordsOrigen) {
                posicion = coordsOrigen;
            }
        }

        const iconoViaje = {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="50" height="50" viewBox="0 0 50 50" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="25" cy="25" r="18" fill="#3b82f6" stroke="white" stroke-width="3"/>
                    <path d="M15 20 Q15 17 18 17 L32 17 Q35 17 35 20 L35 30 Q35 33 32 33 L18 33 Q15 33 15 30 Z" fill="white"/>
                    <circle cx="19" cy="25" r="2.5" fill="#3b82f6"/>
                    <circle cx="28" cy="25" r="2.5" fill="#3b82f6"/>
                    <rect x="23" y="27" width="4" height="3" rx="1" fill="#3b82f6"/>
                    <circle cx="25" cy="13" r="3" fill="#10b981">
                        <animate attributeName="r" from="3" to="8" dur="2s" repeatCount="indefinite"/>
                        <animate attributeName="opacity" from="1" to="0" dur="2s" repeatCount="indefinite"/>
                    </circle>
                    <rect x="15" y="38" width="20" height="8" rx="4" fill="white"/>
                    <text x="25" y="44" text-anchor="middle" fill="#3b82f6" font-family="Arial" font-size="6" font-weight="bold">${viaje.pasajeros_activos || 0}</text>
                </svg>
            `),
            scaledSize: new this.googleMaps.Size(50, 50),
            anchor: new this.googleMaps.Point(25, 25)
        };

        const marcador = new this.googleMaps.Marker({
            position: posicion,
            map: this.mapa,
            icon: iconoViaje,
            title: `Viaje: ${viaje.origen} → ${viaje.destino}`,
            animation: this.googleMaps.Animation.DROP,
            zIndex: 1000
        });

        // Crear InfoWindow con información del viaje
        const popupContent = `
            <div style="padding: 15px; min-width: 300px; font-family: 'Segoe UI', sans-serif;">
                <div style="display: flex; align-items: center; margin-bottom: 12px;">
                    <div style="width: 50px; height: 50px; background: #3b82f6; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px;">
                        <i class="fas fa-car" style="color: white; font-size: 20px;"></i>
                    </div>
                    <div>
                        <h6 style="margin: 0; color: #1f2937; font-size: 18px;">Viaje Activo</h6>
                        <p style="margin: 4px 0 0 0; color: #6b7280; font-size: 14px;">${viaje.origen} → ${viaje.destino}</p>
                    </div>
                </div>
                <div style="border-top: 1px solid #e5e7eb; padding-top: 12px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="color: #6b7280; font-size: 13px;">Conductor:</span>
                        <span style="color: #1f2937; font-weight: 500; font-size: 13px;">${viaje.conductor_nombre}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="color: #6b7280; font-size: 13px;">Pasajeros:</span>
                        <span style="color: #10b981; font-weight: 600; font-size: 13px;">${viaje.pasajeros_activos || 0}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="color: #6b7280; font-size: 13px;">Salida:</span>
                        <span style="color: #1f2937; font-weight: 500; font-size: 13px;">${new Date(viaje.fecha_salida).toLocaleString()}</span>
                    </div>
                    <div style="text-align: center; margin-top: 12px;">
                        <button onclick="dashboardMonitoreo.verDetallesViaje(${viaje.id})"
                                style="background: #3b82f6; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 500;">
                            <i class="fas fa-info-circle"></i>
                            Ver Detalles
                        </button>
                    </div>
                </div>
            </div>
        `;

        const infoWindow = new this.googleMaps.InfoWindow({
            content: popupContent,
            maxWidth: 350
        });

        marcador.addListener('click', () => {
            infoWindow.open(this.mapa, marcador);
        });

        // Guardar referencia
        this.marcadoresViajes[viaje.id] = { marcador, infoWindow };

        // Agregar animación de pulso
        this.agregarAnimacionPulso(viaje.id);
    }

    /**
     * Obtiene coordenadas de una dirección
     */
    async obtenerCoordenadasDireccion(direccion) {
        return new Promise((resolve) => {
            this.geocoder.geocode(
                {
                    address: direccion + ', Colombia',
                    region: 'CO'
                },
                (results, status) => {
                    if (status === 'OK' && results[0]) {
                        const location = results[0].geometry.location;
                        resolve({
                            lat: location.lat(),
                            lng: location.lng()
                        });
                    } else {
                        resolve(null);
                    }
                }
            );
        });
    }

    /**
     * Agrega animación de pulso al marcador con Google Maps
     */
    agregarAnimacionPulso(viajeId) {
        const marcadorInfo = this.marcadoresViajes[viajeId];
        if (!marcadorInfo || !marcadorInfo.marcador) return;

        const marcador = marcadorInfo.marcador;
        let pulsando = false;

        const animar = () => {
            if (!pulsando) {
                // Reducir opacidad del marcador
                marcador.setOpacity(0.7);
                pulsando = true;

                setTimeout(() => {
                    // Restaurar opacidad y hacer un pequeño rebote
                    marcador.setOpacity(1);
                    marcador.setAnimation(this.googleMaps.Animation.BOUNCE);

                    setTimeout(() => {
                        marcador.setAnimation(null);
                        pulsando = false;
                    }, 750);
                }, 500);
            }
        };

        // Iniciar animación cada 3 segundos
        setInterval(animar, 3000);
    }

    /**
     * Actualiza viaje activo en el mapa
     */
    actualizarViajeActivo(viaje) {
        if (this.marcadoresViajes[viaje.id]) {
            const marcador = this.marcadoresViajes[viaje.id];
            marcador.setLatLng([viaje.latitud_actual, viaje.longitud_actual]);

            // Actualizar popup
            const popupContent = `
                <div class="popup-viaje">
                    <h6>Viaje Activo</h6>
                    <p><strong>Ruta:</strong> ${viaje.origen} → ${viaje.destino}</p>
                    <p><strong>Conductor:</strong> ${viaje.conductor_nombre}</p>
                    <p><strong>Pasajeros:</strong> ${viaje.pasajeros_activos || 0}</p>
                    <p><strong>Velocidad:</strong> ${viaje.velocidad_actual || 0} km/h</p>
                </div>
            `;
            marcador.setPopupContent(popupContent);
        } else {
            this.agregarMarcadorViaje(viaje);
        }
    }

    /**
     * Configura actualización automática
     */
    configurarActualizacionAutomatica() {
        // Actualizar cada 30 segundos
        this.intervaloActualizacion = setInterval(() => {
            this.actualizarDatosAutomaticamente();
        }, 30000);
    }

    /**
     * Actualiza datos automáticamente
     */
    async actualizarDatosAutomaticamente() {
        try {
            // Mostrar indicador de actualización
            this.mostrarIndicadorActualizacion(true);

            // Actualizar métricas
            await this.actualizarMetricas();

            // Actualizar gráficos
            await this.actualizarGraficos();

            // Actualizar lista de viajes
            await this.actualizarListaViajes();

            // Actualizar hora
            this.actualizarHora();

            // Ocultar indicador
            setTimeout(() => {
                this.mostrarIndicadorActualizacion(false);
            }, 1000);

        } catch (error) {
            console.error('Error en actualización automática:', error);
            this.mostrarIndicadorActualizacion(false);
        }
    }

    /**
     * Carga datos iniciales
     */
    async cargarDatosIniciales() {
        try {
            await Promise.all([
                this.actualizarMetricas(),
                this.inicializarGraficos(),
                this.cargarAlertasRecientes(),
                this.cargarPagosRecientes()
            ]);

        } catch (error) {
            console.error('Error cargando datos iniciales:', error);
        }
    }

    /**
     * Actualiza métricas del dashboard
     */
    async actualizarMetricas() {
        try {
            const respuesta = await fetch('/04_api/monitoreo/metricas.php');
            const metricas = await respuesta.json();

            this.actualizarMetricasEnUI(metricas);

        } catch (error) {
            console.error('Error actualizando métricas:', error);
        }
    }

    /**
     * Actualiza métricas en la interfaz
     */
    actualizarMetricasEnUI(metricas) {
        const elementos = {
            'pasajeros-hoy': metricas.pasajeros_hoy || 0,
            'conductores-hoy': metricas.conductores_hoy || 0,
            'viajes-activos': metricas.viajes_activos || 0,
            'reservas-hoy': metricas.reservas_hoy || 0,
            'ingresos-hoy': metricas.ingresos_hoy || 0,
            'usuarios-online': metricas.usuarios_conectados || 0
        };

        Object.entries(elementos).forEach(([id, valor]) => {
            const elemento = document.getElementById(id);
            if (elemento) {
                // Animación de cambio
                const valorActual = parseInt(elemento.textContent.replace(/[^0-9]/g, ''));
                if (valorActual !== valor) {
                    elemento.classList.add('metrica-actualizada');
                    setTimeout(() => {
                        elemento.classList.remove('metrica-actualizada');
                    }, 500);
                }

                elemento.textContent = this.formatearNumero(valor);
            }
        });
    }

    /**
     * Inicializa gráficos
     */
    inicializarGraficos() {
        this.graficos.viajes = this.crearGraficoViajes();
        this.graficos.ingresos = this.crearGraficoIngresos();
    }

    /**
     * Crea gráfico de viajes
     */
    crearGraficoViajes() {
        const ctx = document.getElementById('viajesChart');
        if (!ctx) return null;

        return new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
                datasets: [{
                    label: 'Viajes',
                    data: [0, 0, 0, 0, 0, 0, 0],
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    /**
     * Crea gráfico de ingresos
     */
    crearGraficoIngresos() {
        const ctx = document.getElementById('ingresosChart');
        if (!ctx) return null;

        return new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
                datasets: [{
                    label: 'Ingresos',
                    data: [0, 0, 0, 0, 0, 0, 0],
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    /**
     * Actualiza gráficos con nuevos datos
     */
    async actualizarGraficos() {
        try {
            const respuesta = await fetch('/04_api/monitoreo/datos-graficos.php');
            const datos = await respuesta.json();

            if (this.graficos.viajes && datos.viajes) {
                this.graficos.viajes.data.datasets[0].data = datos.viajes;
                this.graficos.viajes.update();
            }

            if (this.graficos.ingresos && datos.ingresos) {
                this.graficos.ingresos.data.datasets[0].data = datos.ingresos;
                this.graficos.ingresos.update();
            }

        } catch (error) {
            console.error('Error actualizando gráficos:', error);
        }
    }

    /**
     * Carga alertas recientes
     */
    async cargarAlertasRecientes() {
        try {
            const respuesta = await fetch('/04_api/monitoreo/alertas-recientes.php');
            const alertas = await respuesta.json();

            this.actualizarListaAlertas(alertas);

        } catch (error) {
            console.error('Error cargando alertas recientes:', error);
        }
    }

    /**
     * Carga pagos recientes
     */
    async cargarPagosRecientes() {
        try {
            const respuesta = await fetch('/04_api/monitoreo/pagos-recientes.php');
            const pagos = await respuesta.json();

            this.actualizarListaPagos(pagos);

        } catch (error) {
            console.error('Error cargando pagos recientes:', error);
        }
    }

    /**
     * Agrega alerta a la lista
     */
    agregarAlertaReciente(alerta) {
        const contenedor = document.getElementById('lista-alertas');
        if (!contenedor) return;

        const elementoAlerta = this.crearElementoAlerta(alerta);
        contenedor.insertBefore(elementoAlerta, contenedor.firstChild);

        // Limitar a 10 alertas visibles
        while (contenedor.children.length > 10) {
            contenedor.removeChild(contenedor.lastChild);
        }

        // Actualizar contador
        this.actualizarContadorAlertas();

        // Mostrar notificación si es de alta prioridad
        if (alerta.prioridad === 'alta') {
            this.mostrarNotificacionCritica(alerta);
        }
    }

    /**
     * Crea elemento de alerta
     */
    crearElementoAlerta(alerta) {
        const div = document.createElement('div');
        div.className = `alert-item ${alerta.prioridad}-priority animate-fade-in`;
        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <div class="fw-bold">${alerta.titulo}</div>
                    <div class="text-muted small">${alerta.mensaje}</div>
                    <small class="text-muted">
                        <i class="fas fa-user me-1"></i>
                        ${alerta.usuario_nombre}
                        <span class="badge bg-secondary ms-1">${alerta.tipo_usuario}</span>
                    </small>
                </div>
                <small class="text-muted">
                    ${this.formatearTiempo(alerta.fecha_creacion)}
                </small>
            </div>
        `;

        return div;
    }

    /**
     * Agrega pago a la lista
     */
    agregarPagoReciente(pago) {
        const contenedor = document.getElementById('lista-pagos');
        if (!contenedor) return;

        const elementoPago = this.crearElementoPago(pago);
        contenedor.insertBefore(elementoPago, contenedor.firstChild);

        // Limitar a 10 pagos visibles
        while (contenedor.children.length > 10) {
            contenedor.removeChild(contenedor.lastChild);
        }
    }

    /**
     * Crea elemento de pago
     */
    crearElementoPago(pago) {
        const div = document.createElement('div');
        div.className = 'alert-item animate-fade-in';
        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <div class="fw-bold">${this.formatearPrecio(pago.monto)}</div>
                    <div class="text-muted small">
                        ${pago.pasajero_nombre} → ${pago.conductor_nombre}
                    </div>
                    <small class="text-muted">
                        ${pago.origen} → ${pago.destino}
                    </small>
                </div>
                <div class="text-end">
                    <span class="badge bg-${pago.estado == 'completado' ? 'success' : 'warning'}">
                        ${pago.estado}
                    </span>
                    <small class="d-block text-muted">
                        ${this.formatearTiempo(pago.fecha_creacion)}
                    </small>
                </div>
            </div>
        `;

        return div;
    }

    /**
     * Configura eventos de usuario
     */
    configurarEventos() {
        // Botón de actualización manual
        const btnActualizar = document.getElementById('refresh-btn');
        if (btnActualizar) {
            btnActualizar.addEventListener('click', () => {
                this.actualizarDatosAutomaticamente();
            });
        }

        // Atajos de teclado
        document.addEventListener('keydown', (evento) => {
            if (evento.key === 'F5' || (evento.ctrlKey && evento.key === 'r')) {
                evento.preventDefault();
                this.actualizarDatosAutomaticamente();
            }
        });

        // Evento de visibilidad de página
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                // Actualizar cuando el usuario vuelve a la página
                this.actualizarDatosAutomaticamente();
            }
        });
    }

    /**
     * Muestra indicador de actualización
     */
    mostrarIndicadorActualizacion(mostrar) {
        const btn = document.getElementById('refresh-btn');
        if (btn) {
            if (mostrar) {
                btn.classList.add('updating');
            } else {
                btn.classList.remove('updating');
            }
        }
    }

    /**
     * Actualiza estado de conexión
     */
    actualizarEstadoConexion(conectado) {
        const badge = document.querySelector('.live-badge');
        if (badge) {
            if (conectado) {
                badge.style.background = '#28a745';
                badge.textContent = 'CONECTADO';
            } else {
                badge.style.background = '#dc3545';
                badge.textContent = 'DESCONECTADO';
            }
        }
    }

    /**
     * Actualiza hora de última actualización
     */
    actualizarHora() {
        const elemento = document.getElementById('ultima-actualizacion');
        if (elemento) {
            elemento.textContent = new Date().toLocaleTimeString();
        }
    }

    /**
     * Muestra notificación crítica
     */
    mostrarNotificacionCritica(alerta) {
        if ('Notification' in window && Notification.permission === 'granted') {
            const notificacion = new Notification('Alerta Crítica - ConectaRuta', {
                body: alerta.mensaje,
                icon: '/08_publico/img/icon-192x192.png',
                tag: `alerta-${alerta.id}`,
                requireInteraction: true
            });

            setTimeout(() => {
                notificacion.close();
            }, 10000);
        }
    }

    /**
     * Utilidades
     */

    formatearNumero(numero) {
        return new Intl.NumberFormat('es-CO').format(numero);
    }

    formatearPrecio(precio) {
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP'
        }).format(precio);
    }

    formatearTiempo(fecha) {
        const ahora = new Date();
        const fechaObj = new Date(fecha);
        const diferencia = Math.floor((ahora - fechaObj) / 1000);

        if (diferencia < 60) return 'Hace un momento';
        if (diferencia < 3600) return `Hace ${Math.floor(diferencia / 60)} min`;
        if (diferencia < 86400) return `Hace ${Math.floor(diferencia / 3600)} h`;
        return `Hace ${Math.floor(diferencia / 86400)} d`;
    }

    /**
     * Muestra error en la interfaz
     */
    mostrarError(mensaje) {
        console.error(mensaje);
        // Implementar visualización de errores
    }

    /**
     * Destructor
     */
    destruir() {
        if (this.intervaloActualizacion) {
            clearInterval(this.intervaloActualizacion);
        }

        if (this.websocket) {
            this.websocket.close();
        }

        // Destruir gráficos
        Object.values(this.graficos).forEach(grafico => {
            if (grafico) {
                grafico.destroy();
            }
        });
    }
}

// Inicializar dashboard cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('mapa-viajes')) {
        window.dashboardMonitoreo = new DashboardMonitoreo();
    }
});

// Hacer disponible globalmente
window.DashboardMonitoreo = DashboardMonitoreo;