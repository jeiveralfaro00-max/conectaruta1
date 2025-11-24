<?php
/**
 * Navbar Exclusivo para Conductor - Estilo Profesional Moderno
 */
// Obtener información del usuario actual
$usuarioActual = obtenerUsuarioActual();
$tipoUsuario = $usuarioActual['tipo_usuario'] ?? 'conductor';

// URL de la foto de perfil
$fotoPerfil = !empty($usuarioActual['foto_perfil'])
    ? URL_SUBIDAS . htmlspecialchars($usuarioActual['foto_perfil'])
    : URL_APP . '/08_publico/img/avatar-default.png';
?>
<style>
    /* Variables de colores profesionales para conductor */
    :root {
        --conductor-primary: #1e3a8a;
        --conductor-primary-dark: #1e40af;
        --conductor-secondary: #3b82f6;
        --conductor-accent: #60a5fa;
        --conductor-success: #10b981;
        --conductor-warning: #f59e0b;
        --conductor-danger: #ef4444;
        --conductor-light: #f8fafc;
        --conductor-dark: #1e293b;
        --conductor-gray: #64748b;
        --gradient-conductor: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #60a5fa 100%);
        --shadow-conductor: 0 4px 20px rgba(30, 58, 138, 0.15);
    }

    .navbar-conductor {
        background: var(--gradient-conductor);
        backdrop-filter: blur(10px);
        box-shadow: var(--shadow-conductor);
        padding: 1rem 0;
        border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        position: relative;
        z-index: 1040;
        transition: all 0.3s ease;
    }

    .navbar-conductor.scrolled {
        padding: 0.75rem 0;
        box-shadow: 0 8px 30px rgba(30, 58, 138, 0.25);
    }

    .navbar-brand-conductor {
        font-size: 1.6rem;
        font-weight: 800;
        color: white !important;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.8rem;
        transition: all 0.3s ease;
    }

    .navbar-brand-conductor:hover {
        transform: scale(1.05);
        text-shadow: 0 2px 15px rgba(255, 255, 255, 0.4);
    }

    .logo-conductor {
        display: flex;
        align-items: center;
        gap: 0.8rem;
    }

    .logo-icon-conductor {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 20px rgba(255, 255, 255, 0.3);
        transition: all 0.4s ease;
    }

    .logo-icon-conductor i {
        font-size: 1.8rem;
        background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .logo-text-conductor {
        display: flex;
        flex-direction: column;
        line-height: 1;
        font-weight: 900;
    }

    .logo-main-conductor {
        font-size: 1.5rem;
        color: white;
        letter-spacing: -0.5px;
    }

    .logo-accent-conductor {
        font-size: 1.5rem;
        background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -0.5px;
    }

    .navbar-brand-conductor:hover .logo-icon-conductor {
        transform: rotate(360deg) scale(1.1);
        box-shadow: 0 8px 25px rgba(255, 255, 255, 0.4);
    }

    .nav-link-conductor {
        color: rgba(255, 255, 255, 0.9) !important;
        font-weight: 600;
        padding: 0.6rem 1.2rem !important;
        margin: 0 0.3rem;
        border-radius: 12px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        border: 2px solid transparent;
        position: relative;
        overflow: hidden;
    }

    .nav-link-conductor::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transition: left 0.5s ease;
    }

    .nav-link-conductor:hover::before {
        left: 100%;
    }

    .nav-link-conductor:hover {
        background: rgba(255, 255, 255, 0.15);
        color: white !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        border-color: rgba(255, 255, 255, 0.3);
    }

    .nav-link-conductor.active {
        background: rgba(255, 255, 255, 0.2);
        color: white !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        border-color: rgba(255, 255, 255, 0.4);
    }

    .nav-link-conductor i {
        font-size: 1.1rem;
        width: 20px;
        text-align: center;
    }

    /* DROPDOWN - SOLUCIÓN PARA TODAS LAS VISTAS */
    .dropdown-menu-conductor {
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(15px) !important;
        border: 2px solid rgba(30, 58, 138, 0.2) !important;
        border-radius: 16px !important;
        box-shadow: 0 10px 40px rgba(30, 58, 138, 0.35) !important;
        margin-top: 0.8rem !important;
        overflow: visible !important;
        min-width: 280px !important;
        z-index: 10050 !important;
        position: absolute !important;
        top: 100% !important;
        right: 0 !important;
        left: auto !important;
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
        transform: translateY(-10px) !important;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
    }

    .dropdown-menu-conductor.show {
        display: block !important;
        opacity: 1 !important;
        visibility: visible !important;
        pointer-events: auto !important;
        transform: translateY(0) !important;
    }

    .dropdown-item-conductor {
        padding: 0.8rem 1.5rem !important;
        transition: all 0.3s ease !important;
        display: flex !important;
        align-items: center !important;
        gap: 0.8rem !important;
        color: var(--conductor-dark) !important;
        border: 1px solid transparent !important;
        font-weight: 500 !important;
        position: relative !important;
        background: transparent !important;
    }

    .dropdown-item-conductor:hover {
        background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%) !important;
        color: white !important;
        transform: translateX(8px);
        box-shadow: 0 4px 15px rgba(30, 58, 138, 0.3);
        border-color: transparent !important;
    }

    .dropdown-item-conductor i {
        width: 20px;
        text-align: center;
        color: var(--conductor-primary);
    }

    .dropdown-item-conductor:hover i {
        color: white;
    }

    .dropdown-item-conductor.text-danger:hover {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
    }

    .user-dropdown-conductor .dropdown-toggle {
        background: rgba(255, 255, 255, 0.15);
        padding: 0.6rem 1.4rem;
        border-radius: 50px;
        border: 2px solid rgba(255, 255, 255, 0.4);
        color: white !important;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.8rem;
        transition: all 0.3s ease;
        font-weight: 600;
        position: relative;
        padding-right: 2.5rem;
        text-decoration: none !important;
    }

    .user-dropdown-conductor .dropdown-toggle::after {
        display: none;
    }

    .user-info {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .user-name {
        font-weight: 600;
        font-size: 0.95rem;
        line-height: 1;
        color: white;
    }

    .user-role {
        font-size: 0.75rem;
        opacity: 0.8;
        margin-top: 2px;
    }

    .dropdown-arrow {
        position: absolute;
        right: 1rem;
        top: 50%;
        transform: translateY(-50%);
        transition: all 0.3s ease;
        font-size: 0.8rem;
    }

    .user-dropdown-conductor .dropdown-toggle:hover .dropdown-arrow {
        transform: translateY(-50%) rotate(180deg);
    }

    .user-dropdown-conductor .dropdown-toggle:hover {
        background: rgba(255, 255, 255, 0.25);
        border-color: rgba(255, 255, 255, 0.6);
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
    }

    .user-avatar-conductor {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid white;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
    }

    .user-dropdown-conductor:hover .user-avatar-conductor {
        transform: scale(1.1);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    }

    .dropdown-divider-conductor {
        margin: 0.8rem 0;
        border-color: rgba(30, 58, 138, 0.1);
        height: 2px;
    }

    .dropdown-header {
        padding: 1rem 1.5rem;
        background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
        color: white;
        border-radius: 12px 12px 0 0;
        margin: -1rem -1rem 1rem -1rem;
    }

    .user-profile-mini {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .user-avatar-mini {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .user-avatar-mini-placeholder {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        border: 2px solid white;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
    }

    .user-info-mini {
        flex: 1;
    }

    .user-info-mini strong {
        display: block;
        font-size: 1rem;
        margin-bottom: 2px;
    }

    .user-info-mini small {
        opacity: 0.9;
        font-size: 0.85rem;
    }

    .item-description {
        display: block;
        font-size: 0.75rem;
        opacity: 0.7;
        margin-top: 2px;
        font-weight: 400;
    }

    .navbar-toggler-conductor {
        border: 2px solid rgba(255, 255, 255, 0.6);
        border-radius: 12px;
        padding: 0.4rem 0.8rem;
        transition: all 0.3s ease;
    }

    .navbar-toggler-conductor:hover {
        background: rgba(255, 255, 255, 0.1);
        border-color: white;
        transform: scale(1.05);
    }

    .navbar-toggler-conductor:focus {
        box-shadow: 0 0 0 0.2rem rgba(255, 255, 255, 0.3);
        outline: none;
    }

    .navbar-toggler-icon-conductor {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(255, 255, 255, 0.95)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
        width: 24px;
        height: 24px;
    }

    /* Indicador de estado profesional */
    .status-indicator {
        position: relative;
    }

    .status-dot {
        position: absolute;
        top: -2px;
        right: -2px;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        border: 2px solid white;
        animation: pulse 2s infinite;
    }

    .status-dot.active {
        background: var(--conductor-success);
    }

    .status-dot.inactive {
        background: var(--conductor-gray);
    }

    @keyframes pulse {
        0%, 100% {
            transform: scale(1);
            opacity: 1;
        }
        50% {
            transform: scale(1.2);
            opacity: 0.7;
        }
    }

    .shine-effect {
        position: relative;
        overflow: hidden;
    }

    .shine-effect::after {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(
            45deg,
            transparent 30%,
            rgba(255, 255, 255, 0.1) 50%,
            transparent 70%
        );
        transform: rotate(45deg) translateX(-100%);
        transition: transform 0.6s ease;
    }

    .shine-effect:hover::after {
        transform: rotate(45deg) translateX(100%);
    }

    /* Responsive */
    @media (max-width: 991px) {
        .navbar-conductor {
            padding: 0.8rem 0;
        }

        .nav-link-conductor {
            margin: 0.2rem 0;
            border-radius: 12px;
            padding: 0.6rem 1.2rem !important;
        }

        .navbar-collapse-conductor {
            position: relative;
            z-index: 1030;
            background: rgba(30, 58, 138, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 1rem;
            margin-top: 0.5rem;
            box-shadow: 0 8px 30px rgba(30, 58, 138, 0.3);
        }

        .dropdown-menu-conductor {
            position: fixed !important;
            right: 20px !important;
            top: auto !important;
            width: calc(100vw - 40px) !important;
            max-width: 300px !important;
            z-index: 10050 !important;
        }

        .logo-main-conductor,
        .logo-accent-conductor {
            font-size: 1.3rem;
        }

        .logo-icon-conductor {
            width: 45px;
            height: 45px;
        }
    }

    @media (max-width: 576px) {
        .navbar-brand-conductor {
            font-size: 1.3rem;
        }

        .logo-main-conductor,
        .logo-accent-conductor {
            font-size: 1.1rem;
        }

        .logo-icon-conductor {
            width: 40px;
            height: 40px;
        }

        .nav-link-conductor {
            padding: 0.5rem 1rem !important;
            font-size: 0.9rem;
        }

        .user-dropdown-conductor .dropdown-toggle {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .user-avatar-conductor {
            width: 32px;
            height: 32px;
        }

        .dropdown-menu-conductor {
            right: 10px !important;
            width: calc(100vw - 20px) !important;
        }
    }
</style>

<nav class="navbar navbar-expand-lg navbar-conductor">
    <div class="container-fluid">
        <a class="navbar-brand navbar-brand-conductor" href="<?= URL_APP ?>/conductor/panel">
            <div class="logo-conductor">
                <div class="logo-icon-conductor shine-effect">
                    <i class="fas fa-bus"></i>
                </div>
                <div class="logo-text-conductor">
                    <span class="logo-main-conductor">Conecta</span>
                    <span class="logo-accent-conductor">Ruta</span>
                </div>
            </div>
        </a>

        <button class="navbar-toggler navbar-toggler-conductor" type="button" data-bs-toggle="collapse" data-bs-target="#navbarConductor" aria-controls="navbarConductor" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon navbar-toggler-icon-conductor"></span>
        </button>

        <div class="collapse navbar-collapse navbar-collapse-conductor" id="navbarConductor">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <!-- Menú Conductor -->
                <li class="nav-item">
                    <a class="nav-link nav-link-conductor" href="<?= URL_APP ?>/conductor/panel">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Panel</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-conductor" href="<?= URL_APP ?>/conductor/crear-viaje">
                        <i class="fas fa-plus-circle"></i>
                        <span>Crear Viaje</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-conductor" href="<?= URL_APP ?>/conductor/mis-viajes">
                        <i class="fas fa-route"></i>
                        <span>Mis Viajes</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-conductor" href="<?= URL_APP ?>/conductor/ganancias">
                        <i class="fas fa-chart-line"></i>
                        <span>Ganancias</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-conductor" href="<?= URL_APP ?>/conductor/calificaciones">
                        <i class="fas fa-star"></i>
                        <span>Calificaciones</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-conductor" href="<?= URL_APP ?>/conductor/documentos">
                        <i class="fas fa-file-alt"></i>
                        <span>Documentos</span>
                    </a>
                </li>

                <!-- Menú Usuario -->
                <li class="nav-item dropdown user-dropdown user-dropdown-conductor">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdownConductor" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false" style="text-decoration: none;">
                        <div class="status-indicator">
                            <?php if (!empty($usuarioActual['foto_perfil'])): ?>
                                <img src="<?= $fotoPerfil ?>" alt="Foto" class="user-avatar user-avatar-conductor">
                            <?php else: ?>
                                <i class="fas fa-user-circle fa-2x"></i>
                            <?php endif; ?>
                            <span class="status-dot active"></span>
                        </div>
                        <div class="user-info">
                            <span class="user-name"><?= htmlspecialchars($usuarioActual['nombre'] ?? 'Usuario') ?></span>
                        </div>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-conductor dropdown-menu-end" aria-labelledby="userDropdownConductor">
                        <li class="dropdown-header">
                            <div class="user-profile-mini">
                                <?php if (!empty($usuarioActual['foto_perfil'])): ?>
                                    <img src="<?= $fotoPerfil ?>" alt="Foto" class="user-avatar-mini">
                                <?php else: ?>
                                    <div class="user-avatar-mini-placeholder">
                                        <i class="fas fa-user"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="user-info-mini">
                                    <strong><?= htmlspecialchars($usuarioActual['nombre'] ?? 'Conductor') ?></strong>
                                    <small class="text-muted">Conductor</small>
                                </div>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider dropdown-divider-conductor"></li>
                        <li>
                            <a class="dropdown-item dropdown-item-conductor" href="<?= URL_APP ?>/conductor/perfil">
                                <i class="fas fa-user-circle"></i>
                                <span>Mi Perfil</span>
                                <small class="item-description">Gestionar tu información personal</small>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item dropdown-item-conductor" href="<?= URL_APP ?>/conductor/panel">
                                <i class="fas fa-tachometer-alt"></i>
                                <span>Panel Principal</span>
                                <small class="item-description">Vista general de tu actividad</small>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item dropdown-item-conductor" href="<?= URL_APP ?>/conductor/mis-viajes">
                                <i class="fas fa-route"></i>
                                <span>Mis Viajes</span>
                                <small class="item-description">Historial completo de viajes</small>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item dropdown-item-conductor" href="<?= URL_APP ?>/conductor/ganancias">
                                <i class="fas fa-chart-line"></i>
                                <span>Ganancias</span>
                                <small class="item-description">Reportes financieros</small>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item dropdown-item-conductor" href="<?= URL_APP ?>/conductor/calificaciones">
                                <i class="fas fa-star"></i>
                                <span>Calificaciones</span>
                                <small class="item-description">Reseñas de pasajeros</small>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item dropdown-item-conductor" href="<?= URL_APP ?>/conductor/documentos">
                                <i class="fas fa-file-alt"></i>
                                <span>Documentos</span>
                                <small class="item-description">Vehículos y documentación</small>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider dropdown-divider-conductor"></li>
                        <li>
                            <a class="dropdown-item dropdown-item-conductor text-danger fw-bold"
                               href="<?= URL_APP ?>/salir"
                               onclick="return confirm('¿Estás seguro de que deseas cerrar sesión?');">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Cerrar Sesión</span>
                                <small class="item-description">Salir de tu cuenta</small>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Efecto de scroll en navbar
document.addEventListener('DOMContentLoaded', function() {
    const navbar = document.querySelector('.navbar-conductor');
    if (navbar) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }
});

// Animación de entrada para los elementos del nav
document.addEventListener('DOMContentLoaded', function() {
    const navLinks = document.querySelectorAll('.nav-link-conductor');
    navLinks.forEach((link, index) => {
        link.style.opacity = '0';
        link.style.transform = 'translateY(20px)';
        setTimeout(() => {
            link.style.transition = 'all 0.5s ease';
            link.style.opacity = '1';
            link.style.transform = 'translateY(0)';
        }, index * 100);
    });
});

// Sistema de dropdown mejorado y funcional
document.addEventListener('DOMContentLoaded', function() {
    const userDropdownToggle = document.getElementById('userDropdownConductor');
    const dropdownMenu = document.querySelector('.dropdown-menu-conductor');
    
    if (userDropdownToggle && dropdownMenu) {
        // Click en el toggle para abrir/cerrar
        userDropdownToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Toggle la clase show
            dropdownMenu.classList.toggle('show');
            userDropdownToggle.setAttribute('aria-expanded', 
                dropdownMenu.classList.contains('show') ? 'true' : 'false');
        });
        
        // Cerrar al hacer click fuera
        document.addEventListener('click', function(e) {
            if (!userDropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('show');
                userDropdownToggle.setAttribute('aria-expanded', 'false');
            }
        });
        
        // Cerrar al hacer click en un item del dropdown
        const dropdownItems = document.querySelectorAll('.dropdown-item-conductor');
        dropdownItems.forEach(item => {
            item.addEventListener('click', function(e) {
                // Si no es un link externo, cerrar el dropdown
                if (!this.getAttribute('href').includes('salir')) {
                    // Permitir que el link funcione
                    setTimeout(() => {
                        dropdownMenu.classList.remove('show');
                        userDropdownToggle.setAttribute('aria-expanded', 'false');
                    }, 100);
                } else {
                    // Si es cerrar sesión, dejar que se cierre normalmente
                    dropdownMenu.classList.remove('show');
                }
            });
        });
        
        // Prevenir que el dropdown se cierre al hacer click dentro
        dropdownMenu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
});
</script>