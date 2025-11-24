<?php
/**
 * Footer Exclusivo para Conductor - Estilo Profesional Moderno
 */
?>
<style>
    /* Variables de colores profesionales para conductor footer */
    :root {
        --footer-conductor-bg: #0f172a;
        --footer-conductor-secondary: #1e293b;
        --footer-conductor-accent: #3b82f6;
        --footer-conductor-text: #e2e8f0;
        --footer-conductor-text-muted: #94a3b8;
        --footer-conductor-border: rgba(59, 130, 246, 0.2);
        --gradient-footer: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
    }

    .footer-conductor {
        background: var(--gradient-footer);
        color: var(--footer-conductor-text);
        padding: 3rem 0 1.5rem;
        margin-top: 4rem;
        position: relative;
        overflow: hidden;
        border-top: 3px solid var(--footer-conductor-accent);
    }

    .footer-conductor::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 2px;
        background: linear-gradient(90deg,
            transparent 0%,
            var(--footer-conductor-accent) 20%,
            var(--footer-conductor-accent) 80%,
            transparent 100%);
        animation: footer-shine 3s ease-in-out infinite;
    }

    @keyframes footer-shine {
        0%, 100% { opacity: 0.6; transform: scaleX(0.8); }
        50% { opacity: 1; transform: scaleX(1); }
    }

    .footer-brand {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .footer-logo {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        transition: all 0.3s ease;
    }

    .footer-logo:hover {
        transform: scale(1.1) rotate(5deg);
        box-shadow: 0 12px 35px rgba(59, 130, 246, 0.4);
    }

    .footer-logo i {
        font-size: 2rem;
        background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .footer-brand-text h3 {
        color: var(--footer-conductor-text);
        font-weight: 800;
        margin: 0;
        font-size: 1.5rem;
        letter-spacing: -0.5px;
    }

    .footer-brand-text p {
        color: var(--footer-conductor-text-muted);
        margin: 0;
        font-size: 0.9rem;
        font-weight: 500;
    }

    .footer-section h5 {
        color: var(--footer-conductor-text);
        font-weight: 700;
        margin-bottom: 1.2rem;
        font-size: 1.1rem;
        position: relative;
        padding-bottom: 0.5rem;
    }

    .footer-section h5::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 40px;
        height: 3px;
        background: var(--footer-conductor-accent);
        border-radius: 2px;
        transition: width 0.3s ease;
    }

    .footer-section:hover h5::after {
        width: 60px;
    }

    .footer-links {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .footer-links li {
        margin-bottom: 0.8rem;
    }

    .footer-links a {
        color: var(--footer-conductor-text-muted);
        text-decoration: none;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.4rem 0;
        border-radius: 6px;
        position: relative;
        overflow: hidden;
    }

    .footer-links a::before {
        content: '';
        position: absolute;
        left: -100%;
        top: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.1), transparent);
        transition: left 0.4s ease;
    }

    .footer-links a:hover::before {
        left: 100%;
    }

    .footer-links a:hover {
        color: var(--footer-conductor-text);
        transform: translateX(8px);
        padding-left: 0.5rem;
    }

    .footer-links i {
        width: 18px;
        text-align: center;
        color: var(--footer-conductor-accent);
        font-size: 0.9rem;
    }

    .footer-contact-item {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
        padding: 0.8rem;
        background: rgba(59, 130, 246, 0.05);
        border-radius: 12px;
        border: 1px solid var(--footer-conductor-border);
        transition: all 0.3s ease;
    }

    .footer-contact-item:hover {
        background: rgba(59, 130, 246, 0.1);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(59, 130, 246, 0.2);
    }

    .footer-contact-icon {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, var(--footer-conductor-accent) 0%, #2563eb 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .footer-contact-text {
        flex: 1;
    }

    .footer-contact-text h6 {
        color: var(--footer-conductor-text);
        font-weight: 600;
        margin: 0 0 0.2rem 0;
        font-size: 0.95rem;
    }

    .footer-contact-text p {
        color: var(--footer-conductor-text-muted);
        margin: 0;
        font-size: 0.85rem;
    }

    .social-links {
        display: flex;
        gap: 1rem;
        margin-top: 1.5rem;
    }

    .social-link {
        width: 45px;
        height: 45px;
        background: rgba(59, 130, 246, 0.1);
        border: 2px solid var(--footer-conductor-border);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--footer-conductor-text);
        text-decoration: none;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .social-link::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        background: var(--footer-conductor-accent);
        border-radius: 50%;
        transform: translate(-50%, -50%);
        transition: all 0.4s ease;
        z-index: 0;
    }

    .social-link:hover::before {
        width: 100%;
        height: 100%;
        border-radius: 8px;
    }

    .social-link:hover {
        transform: translateY(-5px) scale(1.1);
        border-color: var(--footer-conductor-accent);
        box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
    }

    .social-link i {
        position: relative;
        z-index: 1;
        transition: color 0.3s ease;
    }

    .social-link:hover i {
        color: white;
    }

    .footer-bottom {
        border-top: 1px solid var(--footer-conductor-border);
        margin-top: 2rem;
        padding-top: 1.5rem;
        text-align: center;
    }

    .footer-bottom p {
        color: var(--footer-conductor-text-muted);
        margin: 0;
        font-size: 0.9rem;
    }

    .footer-bottom-links {
        display: flex;
        justify-content: center;
        gap: 2rem;
        margin-top: 1rem;
        flex-wrap: wrap;
    }

    .footer-bottom-links a {
        color: var(--footer-conductor-text-muted);
        text-decoration: none;
        font-size: 0.85rem;
        transition: all 0.3s ease;
        position: relative;
    }

    .footer-bottom-links a::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        width: 0;
        height: 2px;
        background: var(--footer-conductor-accent);
        transition: width 0.3s ease;
    }

    .footer-bottom-links a:hover {
        color: var(--footer-conductor-text);
    }

    .footer-bottom-links a:hover::after {
        width: 100%;
    }

    .footer-stats {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-top: 1.5rem;
    }

    .footer-stat {
        background: rgba(59, 130, 246, 0.05);
        border: 1px solid var(--footer-conductor-border);
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        transition: all 0.3s ease;
    }

    .footer-stat:hover {
        background: rgba(59, 130, 246, 0.1);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(59, 130, 246, 0.2);
    }

    .footer-stat-number {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--footer-conductor-accent);
        margin-bottom: 0.2rem;
    }

    .footer-stat-label {
        font-size: 0.8rem;
        color: var(--footer-conductor-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .footer-conductor {
            padding: 2rem 0 1rem;
            margin-top: 3rem;
        }

        .footer-brand {
            justify-content: center;
            text-align: center;
            margin-bottom: 2rem;
        }

        .footer-section {
            margin-bottom: 2rem;
            text-align: center;
        }

        .footer-section h5::after {
            left: 50%;
            transform: translateX(-50%);
        }

        .footer-contact-item {
            justify-content: center;
        }

        .social-links {
            justify-content: center;
        }

        .footer-stats {
            grid-template-columns: 1fr;
        }

        .footer-bottom-links {
            flex-direction: column;
            gap: 1rem;
        }
    }

    @media (max-width: 576px) {
        .footer-logo {
            width: 50px;
            height: 50px;
        }

        .footer-logo i {
            font-size: 1.5rem;
        }

        .footer-brand-text h3 {
            font-size: 1.3rem;
        }

        .footer-section h5 {
            font-size: 1rem;
        }

        .social-link {
            width: 40px;
            height: 40px;
        }

        .footer-stat-number {
            font-size: 1.3rem;
        }
    }
</style>

<footer class="footer-conductor">
    <div class="container">
        <div class="row">
            <!-- Brand y Descripción -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="footer-brand">
                    <div class="footer-logo">
                        <i class="fas fa-bus"></i>
                    </div>
                    <div class="footer-brand-text">
                        <h3>ConectaRuta</h3>
                        <p>Plataforma Profesional para Conductores</p>
                    </div>
                </div>

                <p class="mb-3" style="color: var(--footer-conductor-text-muted); line-height: 1.6;">
                    Optimiza tus viajes, maximiza tus ganancias y ofrece el mejor servicio
                    a tus pasajeros con nuestras herramientas profesionales.
                </p>

                <div class="footer-stats">
                    <div class="footer-stat">
                        <div class="footer-stat-number">24/7</div>
                        <div class="footer-stat-label">Soporte</div>
                    </div>
                    <div class="footer-stat">
                        <div class="footer-stat-number">100%</div>
                        <div class="footer-stat-label">Seguro</div>
                    </div>
                </div>
            </div>

            <!-- Enlaces Rápidos -->
            <div class="col-lg-2 col-md-6 mb-4">
                <div class="footer-section">
                    <h5>Accesos Rápidos</h5>
                    <ul class="footer-links">
                        <li>
                            <a href="<?= URL_APP ?>/conductor/panel">
                                <i class="fas fa-tachometer-alt"></i>
                                Panel Principal
                            </a>
                        </li>
                        <li>
                            <a href="<?= URL_APP ?>/conductor/crear-viaje">
                                <i class="fas fa-plus-circle"></i>
                                Crear Viaje
                            </a>
                        </li>
                        <li>
                            <a href="<?= URL_APP ?>/conductor/mis-viajes">
                                <i class="fas fa-route"></i>
                                Mis Viajes
                            </a>
                        </li>
                        <li>
                            <a href="<?= URL_APP ?>/conductor/ganancias">
                                <i class="fas fa-chart-line"></i>
                                Ganancias
                            </a>
                        </li>
                        <li>
                            <a href="<?= URL_APP ?>/conductor/calificaciones">
                                <i class="fas fa-star"></i>
                                Calificaciones
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Herramientas -->
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="footer-section">
                    <h5>Herramientas</h5>
                    <ul class="footer-links">
                        <li>
                            <a href="<?= URL_APP ?>/conductor/documentos">
                                <i class="fas fa-file-alt"></i>
                                Documentación
                            </a>
                        </li>
                        <li>
                            <a href="<?= URL_APP ?>/conductor/perfil">
                                <i class="fas fa-user-cog"></i>
                                Configuración
                            </a>
                        </li>
                        <li>
                            <a href="<?= URL_APP ?>/conductor/viaje-en-curso">
                                <i class="fas fa-location-arrow"></i>
                                GPS en Vivo
                            </a>
                        </li>
                        <li>
                            <a href="#" onclick="window.print(); return false;">
                                <i class="fas fa-print"></i>
                                Imprimir Reporte
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Contacto y Redes -->
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="footer-section">
                    <h5>Asistencia</h5>

                    <div class="footer-contact-item">
                        <div class="footer-contact-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <div class="footer-contact-text">
                            <h6>Soporte 24/7</h6>
                            <p>Asistencia inmediata</p>
                        </div>
                    </div>

                    <div class="footer-contact-item">
                        <div class="footer-contact-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="footer-contact-text">
                            <h6>Seguridad Garantizada</h6>
                            <p>Protección total en cada viaje</p>
                        </div>
                    </div>

                    <div class="social-links">
                        <a href="#" class="social-link" title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-link" title="WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="#" class="social-link" title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-link" title="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> ConectaRuta - Plataforma Profesional para Conductores. Todos los derechos reservados.</p>
            <div class="footer-bottom-links">
                <a href="#">Términos de Servicio</a>
                <a href="#">Política de Privacidad</a>
                <a href="#">Política de Conductor</a>
                <a href="#">Centro de Ayuda</a>
            </div>
        </div>
    </div>

    <!-- Scripts adicionales para footer -->
    <script>
        // Animación de entrada para elementos del footer
        document.addEventListener('DOMContentLoaded', function() {
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            // Observar elementos del footer
            const footerElements = document.querySelectorAll('.footer-brand, .footer-section, .footer-contact-item, .social-link');
            footerElements.forEach((el, index) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = `all 0.6s ease ${index * 0.1}s`;
                observer.observe(el);
            });
        });

        // Contador animado para estadísticas
        function animateCounter(element, target, duration = 2000) {
            const start = 0;
            const increment = target / (duration / 16);
            let current = start;

            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                element.textContent = Math.floor(current);
            }, 16);
        }

        // Activar contadores cuando son visibles
        document.addEventListener('DOMContentLoaded', function() {
            const statsObserver = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting && !entry.target.animated) {
                        const target = entry.target.textContent;
                        if (target.includes('%')) {
                            const number = parseInt(target);
                            const element = entry.target;
                            element.animated = true;
                            animateCounter(element, number, 1500);
                            setTimeout(() => {
                                element.textContent = target;
                            }, 1500);
                        }
                    }
                });
            }, { threshold: 0.5 });

            document.querySelectorAll('.footer-stat-number').forEach(stat => {
                statsObserver.observe(stat);
            });
        });
    </script>
</footer>