/**
 * Sistema de Notificaciones en Tiempo Real - ConectaRuta
 *
 * Gestión de notificaciones push, alertas del sistema
 * y comunicaciones en tiempo real
 */

class SistemaNotificaciones {
    constructor() {
        this.usuarioId = null;
        this.websocket = null;
        this.permisoNotificaciones = false;
        this.tokenPush = null;
        this.alertasNoLeidas = 0;
        this.sonidoNotificacion = null;
        this.intervaloVerificacion = null;

        this.inicializar();
    }

    /**
     * Inicializa el sistema de notificaciones
     */
    async inicializar() {
        try {
            // Obtener ID del usuario
            this.usuarioId = this.obtenerUsuarioId();

            if (!this.usuarioId) {
                console.warn('No hay usuario autenticado');
                return;
            }

            // Inicializar sonido de notificación
            this.inicializarSonido();

            // Solicitar permisos de notificación
            await this.solicitarPermisoNotificaciones();

            // Inicializar Service Worker para PWA
            await this.inicializarServiceWorker();

            // Registrar token push
            await this.registrarTokenPush();

            // Conectar WebSocket para notificaciones en tiempo real
            this.conectarWebSocket();

            // Iniciar verificación periódica
            this.iniciarVerificacionPeriodica();

            console.log('Sistema de notificaciones inicializado');

        } catch (error) {
            console.error('Error inicializando notificaciones:', error);
        }
    }

    /**
     * Obtiene ID del usuario actual
     */
    obtenerUsuarioId() {
        // Intentar obtener de sesión
        if (typeof usuarioId !== 'undefined') {
            return usuarioId;
        }

        // Intentar obtener de meta tag
        const metaUsuario = document.querySelector('meta[name="usuario-id"]');
        if (metaUsuario) {
            return metaUsuario.getAttribute('content');
        }

        // Intentar obtener de URL (en páginas específicas)
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('usuario_id');
    }

    /**
     * Inicializa sonido de notificación
     */
    inicializarSonido() {
        try {
            this.sonidoNotificacion = new Audio('/08_publico/sounds/notificacion.mp3');
            this.sonidoNotificacion.volume = 0.3;
        } catch (error) {
            console.warn('No se pudo cargar sonido de notificación:', error);
        }
    }

    /**
     * Solicita permiso para notificaciones push
     */
    async solicitarPermisoNotificaciones() {
        if (!('Notification' in window)) {
            console.warn('Este navegador no soporta notificaciones');
            return false;
        }

        if (Notification.permission === 'granted') {
            this.permisoNotificaciones = true;
            return true;
        }

        if (Notification.permission === 'denied') {
            console.warn('Permiso de notificaciones denegado');
            return false;
        }

        try {
            const permiso = await Notification.requestPermission();
            this.permisoNotificaciones = permiso === 'granted';

            if (this.permisoNotificaciones) {
                console.log('Permiso de notificaciones concedido');
                this.mostrarNotificacionBienvenida();
            }

            return this.permisoNotificaciones;

        } catch (error) {
            console.error('Error solicitando permiso de notificaciones:', error);
            return false;
        }
    }

    /**
     * Inicializa Service Worker para PWA
     */
    async inicializarServiceWorker() {
        if (!('serviceWorker' in navigator)) {
            return false;
        }

        try {
            const registro = await navigator.serviceWorker.register('/08_publico/js/sw.js');
            console.log('Service Worker registrado:', registro);

            // Escuchar mensajes del Service Worker
            navigator.serviceWorker.addEventListener('message', (evento) => {
                if (evento.data && evento.data.type === 'PUSH_NOTIFICATION') {
                    this.procesarNotificacionPush(evento.data.payload);
                }
            });

            return true;

        } catch (error) {
            console.error('Error registrando Service Worker:', error);
            return false;
        }
    }

    /**
     * Registra token de notificación push
     */
    async registrarTokenPush() {
        if (!this.permisoNotificaciones) {
            return false;
        }

        try {
            // Obtener token del Service Worker
            const registro = await navigator.serviceWorker.ready;

            if (!registro.pushManager) {
                console.warn('Push Manager no disponible');
                return false;
            }

            // Suscribirse a push notifications
            const suscripcion = await registro.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: this.urlBase64ToUint8Array(
                    'BMz2pJkRjFvN5y7G8X9wA3bC6dE1fG4hI5jK6lM7nO8pQ9rS0tU1vW2xY3zA4bC5dE6fG7hI8jK9lM0nO1p'
                )
            });

            // Enviar suscripción al servidor
            const respuesta = await fetch('/04_api/notificaciones/registrar-dispositivo.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this.obtenerCSRFToken()
                },
                body: JSON.stringify({
                    usuario_id: this.usuarioId,
                    suscripcion: suscripcion,
                    plataforma: this.obtenerPlataforma()
                })
            });

            if (respuesta.ok) {
                this.tokenPush = suscripcion;
                console.log('Token push registrado exitosamente');
                return true;
            }

        } catch (error) {
            console.error('Error registrando token push:', error);
        }

        return false;
    }

    /**
     * Conecta WebSocket para notificaciones en tiempo real
     */
    conectarWebSocket() {
        try {
            const protocolo = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
            const host = window.location.hostname;
            const puerto = window.location.port || '80';

            const wsUrl = `${protocolo}//${host}:8080`;

            this.websocket = new WebSocket(wsUrl);

            this.websocket.onopen = () => {
                console.log('Conectado a WebSocket de notificaciones');
                this.autenticarWebSocket();
                this.solicitarAlertasNoLeidas();
            };

            this.websocket.onmessage = (evento) => {
                this.procesarMensajeWebSocket(JSON.parse(evento.data));
            };

            this.websocket.onerror = (error) => {
                console.error('Error WebSocket notificaciones:', error);
            };

            this.websocket.onclose = () => {
                console.log('Desconectado de WebSocket notificaciones');
                setTimeout(() => this.conectarWebSocket(), 5000);
            };

        } catch (error) {
            console.error('Error conectando WebSocket:', error);
        }
    }

    /**
     * Autentica en WebSocket
     */
    autenticarWebSocket() {
        const token = this.obtenerTokenAutenticacion();

        if (token && this.websocket.readyState === WebSocket.OPEN) {
            this.websocket.send(JSON.stringify({
                tipo: 'autenticar',
                token: token,
                canal: 'notificaciones'
            }));
        }
    }

    /**
     * Solicita alertas no leídas
     */
    solicitarAlertasNoLeidas() {
        if (this.websocket && this.websocket.readyState === WebSocket.OPEN) {
            this.websocket.send(JSON.stringify({
                tipo: 'obtener_alertas_no_leidas',
                usuario_id: this.usuarioId
            }));
        }
    }

    /**
     * Procesa mensaje del WebSocket
     */
    procesarMensajeWebSocket(mensaje) {
        switch (mensaje.tipo) {
            case 'alerta_nueva':
                this.procesarNuevaAlerta(mensaje.alerta);
                break;

            case 'alertas_no_leidas':
                this.actualizarContadorAlertas(mensaje.cantidad);
                break;

            case 'notificacion_push':
                this.procesarNotificacionPush(mensaje.notificacion);
                break;

            case 'mensaje_chat':
                this.procesarMensajeChat(mensaje);
                break;

            default:
                console.log('Mensaje WebSocket no manejado:', mensaje);
        }
    }

    /**
     * Procesa nueva alerta
     */
    procesarNuevaAlerta(alerta) {
        // Incrementar contador
        this.alertasNoLeidas++;

        // Actualizar UI
        this.actualizarContadorAlertas(this.alertasNoLeidas);

        // Mostrar notificación push si el usuario no está enfocado
        if (!document.hasFocus()) {
            this.mostrarNotificacionNavegador(alerta);
        }

        // Reproducir sonido
        this.reproducirSonidoNotificacion();

        // Agregar a lista de alertas si existe
        this.agregarAlertaALista(alerta);

        // Disparar evento personalizado
        document.dispatchEvent(new CustomEvent('nuevaAlerta', {
            detail: alerta
        }));
    }

    /**
     * Muestra notificación del navegador
     */
    mostrarNotificacionNavegador(alerta) {
        if (!this.permisoNotificaciones) {
            return;
        }

        try {
            const notificacion = new Notification(alerta.titulo, {
                body: alerta.mensaje,
                icon: '/08_publico/img/icon-192x192.png',
                badge: '/08_publico/img/badge-72x72.png',
                tag: `alerta-${alerta.id}`,
                requireInteraction: true,
                data: alerta
            });

            // Acciones según tipo de alerta
            if (alerta.tipo === 'nueva_reserva') {
                notificacion.actions = [
                    {
                        action: 'ver_reserva',
                        title: 'Ver Reserva'
                    }
                ];
            }

            notificacion.onclick = () => {
                window.focus();
                this.redirigirSegunAlerta(alerta);
                notificacion.close();
            };

            // Auto-cerrar después de 10 segundos
            setTimeout(() => {
                notificacion.close();
            }, 10000);

        } catch (error) {
            console.error('Error mostrando notificación navegador:', error);
        }
    }

    /**
     * Redirige según el tipo de alerta
     */
    redirigirSegunAlerta(alerta) {
        const rutas = {
            'nueva_reserva': '/pasajero/mis-reservas',
            'nueva_reserva_pasajero': '/conductor/mis-viajes',
            'viaje_iniciado': '/pasajero/seguimiento-viaje',
            'viaje_completado': '/pasajero/historial',
            'pago_realizado': '/pasajero/historial-pagos',
            'pago_recibido': '/conductor/ganancias',
            'calificacion_recibida': '/conductor/calificaciones',
            'mensaje_sistema': '/panel'
        };

        const ruta = rutas[alerta.tipo] || '/panel';

        // Agregar parámetros si existen
        let url = ruta;
        if (alerta.datos_adicionales) {
            const datos = JSON.parse(alerta.datos_adicionales);
            if (datos.viaje_id) {
                url += `?viaje_id=${datos.viaje_id}`;
            } else if (datos.reserva_id) {
                url += `?reserva_id=${datos.reserva_id}`;
            }
        }

        window.location.href = url;
    }

    /**
     * Reproduce sonido de notificación
     */
    reproducirSonidoNotificacion() {
        if (this.sonidoNotificacion) {
            this.sonidoNotificacion.play().catch(error => {
                console.warn('Error reproduciendo sonido:', error);
            });
        }
    }

    /**
     * Actualiza contador de alertas en la UI
     */
    actualizarContadorAlertas(cantidad) {
        this.alertasNoLeidas = cantidad;

        // Actualizar badge en navbar
        const badgeAlertas = document.getElementById('badge-alertas');
        if (badgeAlertas) {
            if (cantidad > 0) {
                badgeAlertas.textContent = cantidad > 99 ? '99+' : cantidad;
                badgeAlertas.style.display = 'inline-block';
                badgeAlertas.classList.add('animate-pulse');
            } else {
                badgeAlertas.style.display = 'none';
                badgeAlertas.classList.remove('animate-pulse');
            }
        }

        // Actualizar título de la página
        if (cantidad > 0) {
            document.title = `(${cantidad}) ${document.title.replace(/^\(\d+\)\s*/, '')}`;
        } else {
            document.title = document.title.replace(/^\(\d+\)\s*/, '');
        }
    }

    /**
     * Agrega alerta a la lista desplegable
     */
    agregarAlertaALista(alerta) {
        const listaAlertas = document.getElementById('lista-alertas');
        if (!listaAlertas) {
            return;
        }

        const elementoAlerta = document.createElement('div');
        elementoAlerta.className = 'alerta-item animate-fade-in';
        elementoAlerta.dataset.alertaId = alerta.id;

        elementoAlerta.innerHTML = `
            <div class="alerta-header">
                <span class="alerta-tipo">${this.obtenerIconoTipo(alerta.tipo)}</span>
                <span class="alerta-titulo">${alerta.titulo}</span>
                <span class="alerta-hora">${this.formatearHora(alerta.fecha_creacion)}</span>
            </div>
            <div class="alerta-mensaje">${alerta.mensaje}</div>
        `;

        elementoAlerta.addEventListener('click', () => {
            this.marcarAlertaLeida(alerta.id);
            this.redirigirSegunAlerta(alerta);
        });

        // Insertar al principio
        listaAlertas.insertBefore(elementoAlerta, listaAlertas.firstChild);

        // Limitar a 10 alertas visibles
        while (listaAlertas.children.length > 10) {
            listaAlertas.removeChild(listaAlertas.lastChild);
        }
    }

    /**
     * Marca alerta como leída
     */
    async marcarAlertaLeida(alertaId) {
        try {
            const respuesta = await fetch('/04_api/notificaciones/marcar-leida.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this.obtenerCSRFToken()
                },
                body: JSON.stringify({
                    alerta_id: alertaId,
                    usuario_id: this.usuarioId
                })
            });

            if (respuesta.ok) {
                // Quitar de la UI
                const elemento = document.querySelector(`[data-alerta-id="${alertaId}"]`);
                if (elemento) {
                    elemento.remove();
                }

                // Actualizar contador
                this.alertasNoLeidas = Math.max(0, this.alertasNoLeidas - 1);
                this.actualizarContadorAlertas(this.alertasNoLeidas);

                // Enviar confirmación por WebSocket
                if (this.websocket && this.websocket.readyState === WebSocket.OPEN) {
                    this.websocket.send(JSON.stringify({
                        tipo: 'alerta_leida',
                        alerta_id: alertaId
                    }));
                }
            }

        } catch (error) {
            console.error('Error marcando alerta como leída:', error);
        }
    }

    /**
     * Marca todas las alertas como leídas
     */
    async marcarTodasLeidas() {
        try {
            const respuesta = await fetch('/04_api/notificaciones/marcar-todas-leidas.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': this.obtenerCSRFToken()
                },
                body: JSON.stringify({
                    usuario_id: this.usuarioId
                })
            });

            if (respuesta.ok) {
                // Limpiar UI
                const listaAlertas = document.getElementById('lista-alertas');
                if (listaAlertas) {
                    listaAlertas.innerHTML = '';
                }

                // Actualizar contador
                this.alertasNoLeidas = 0;
                this.actualizarContadorAlertas(0);
            }

        } catch (error) {
            console.error('Error marcando todas las alertas como leídas:', error);
        }
    }

    /**
     * Inicia verificación periódica
     */
    iniciarVerificacionPeriodica() {
        // Verificar cada 30 segundos
        this.intervaloVerificacion = setInterval(() => {
            if (this.websocket && this.websocket.readyState === WebSocket.OPEN) {
                this.solicitarAlertasNoLeidas();
            }
        }, 30000);
    }

    /**
     * Muestra notificación de bienvenida
     */
    mostrarNotificacionBienvenida() {
        if (!this.permisoNotificaciones) {
            return;
        }

        try {
            const notificacion = new Notification('¡Bienvenido a ConectaRuta!', {
                body: 'Recibirás notificaciones importantes sobre tus viajes',
                icon: '/08_publico/img/icon-192x192.png',
                tag: 'bienvenida'
            });

            setTimeout(() => {
                notificacion.close();
            }, 5000);

        } catch (error) {
            console.error('Error mostrando notificación de bienvenida:', error);
        }
    }

    /**
     * Utilidades
     */

    obtenerTokenAutenticacion() {
        const cookies = document.cookie.split(';');
        for (let cookie of cookies) {
            const [nombre, valor] = cookie.trim().split('=');
            if (nombre === 'recordar_token') {
                return valor;
            }
        }
        return null;
    }

    obtenerCSRFToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    obtenerPlataforma() {
        const userAgent = navigator.userAgent.toLowerCase();
        if (userAgent.includes('android')) {
            return 'android';
        } else if (userAgent.includes('iphone') || userAgent.includes('ipad')) {
            return 'ios';
        }
        return 'web';
    }

    urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding)
            .replace(/-/g, '+')
            .replace(/_/g, '/');

        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);

        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    obtenerIconoTipo(tipo) {
        const iconos = {
            'nueva_reserva': '<i class="fas fa-check-circle text-success"></i>',
            'nueva_reserva_pasajero': '<i class="fas fa-user-plus text-info"></i>',
            'viaje_iniciado': '<i class="fas fa-play-circle text-primary"></i>',
            'viaje_completado': '<i class="fas fa-flag-checkered text-success"></i>',
            'pago_realizado': '<i class="fas fa-credit-card text-success"></i>',
            'pago_recibido': '<i class="fas fa-money-bill-wave text-success"></i>',
            'calificacion_recibida': '<i class="fas fa-star text-warning"></i>',
            'mensaje_sistema': '<i class="fas fa-info-circle text-info"></i>'
        };

        return iconos[tipo] || '<i class="fas fa-bell text-secondary"></i>';
    }

    formatearHora(fecha) {
        const date = new Date(fecha);
        return date.toLocaleTimeString('es-CO', {
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    /**
     * Destructor
     */
    destruir() {
        if (this.intervaloVerificacion) {
            clearInterval(this.intervaloVerificacion);
        }

        if (this.websocket) {
            this.websocket.close();
        }
    }
}

// Inicializar sistema cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    // Solo inicializar si hay usuario autenticado
    const metaUsuario = document.querySelector('meta[name="usuario-id"]');
    if (metaUsuario) {
        window.sistemaNotificaciones = new SistemaNotificaciones();
    }
});

// Hacer disponible globalmente
window.SistemaNotificaciones = SistemaNotificaciones;