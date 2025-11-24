<?php
// Obtener información del usuario actual
$usuarioActual = obtenerUsuarioActual();
$tipoUsuario = $usuarioActual['tipo_usuario'] ?? 'pasajero';

// URL de la foto de perfil
$fotoPerfil = !empty($usuarioActual['foto_perfil']) 
    ? URL_SUBIDAS . htmlspecialchars($usuarioActual['foto_perfil']) 
    : URL_APP . '/08_publico/img/avatar-default.png';
?>
<style>
    .navbar-custom {
        background: var(--gradient-primary);
        backdrop-filter: var(--backdrop-blur);
        box-shadow: var(--shadow-lg);
        padding: 1rem 0;
        border-bottom: 1px solid var(--border-accent);
        position: relative;
        z-index: 1000;
    }

    .navbar-brand {
        font-size: 1.5rem;
        font-weight: bold;
        color: var(--text-inverse) !important;
        transition: var(--transition-smooth);
        text-decoration: none;
        display: flex;
        align-items: center;
    }

    .navbar-brand:hover {
        transform: scale(1.05);
        text-shadow: 0 2px 10px rgba(0,0,0,0.3);
    }

    .logo-container {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .logo-icon {
        width: 45px;
        height: 45px;
        background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 15px rgba(255, 255, 255, 0.3);
        transition: all 0.3s ease;
    }

    .logo-icon i {
        font-size: 1.5rem;
        background: linear-gradient(135deg, #667eea 0%, #1d1997ff 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .logo-text {
        display: flex;
        flex-direction: column;
        line-height: 1;
        font-weight: 800;
    }

    .logo-main {
        font-size: 1.4rem;
        color: white;
        letter-spacing: -0.5px;
    }

    .logo-accent {
        font-size: 1.4rem;
        background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        letter-spacing: -0.5px;
    }

    .navbar-brand:hover .logo-icon {
        transform: rotate(360deg) scale(1.1);
        box-shadow: 0 6px 20px rgba(255, 255, 255, 0.4);
    }

    .nav-link {
        color: var(--text-secondary) !important;
        font-weight: 500;
        padding: 0.5rem 1rem !important;
        margin: 0 0.2rem;
        border-radius: 50px;
        transition: var(--transition-smooth);
        display: flex;
        align-items: center;
        gap: 0.5rem;
        border: 1px solid transparent;
    }

    .nav-link:hover {
        background: var(--primary-color);
        color: var(--text-inverse) !important;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .nav-link.active {
        background: var(--accent-blue);
        color: var(--text-inverse) !important;
        box-shadow: var(--shadow-md);
    }

    .nav-link i {
        font-size: 1.1rem;
    }

    .dropdown-menu {
        background: var(--bg-glass);
        backdrop-filter: var(--backdrop-blur);
        border: 1px solid var(--border-color);
        border-radius: 15px;
        box-shadow: var(--shadow-xl);
        margin-top: 0.5rem !important;
        overflow: visible;
        min-width: 250px;
        z-index: 10000;
    }

    .dropdown-item {
        padding: 0.75rem 1.5rem;
        transition: var(--transition-smooth);
        display: flex;
        align-items: center;
        gap: 0.75rem;
        color: var(--text-primary);
        border: 1px solid transparent;
    }

    .dropdown-item:hover {
        background: var(--primary-color);
        color: var(--text-inverse) !important;
        transform: translateX(5px);
        box-shadow: var(--shadow-md);
    }

    .dropdown-item i {
        width: 20px;
        text-align: center;
    }

    .dropdown-item.text-danger:hover {
        background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
    }

    .user-dropdown .dropdown-toggle {
        background: rgba(255,255,255,0.15);
        padding: 0.5rem 1.2rem;
        border-radius: 50px;
        border: 2px solid rgba(255,255,255,0.3);
        color: white !important;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .user-dropdown .dropdown-toggle:hover {
        background: rgba(255,255,255,0.25);
        border-color: rgba(255,255,255,0.5);
    }

    .user-avatar {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    .dropdown-divider {
        margin: 0.5rem 0;
        border-color: rgba(0,0,0,0.1);
    }

    .navbar-toggler {
        border: 2px solid rgba(255,255,255,0.5);
        border-radius: 10px;
    }

    .navbar-toggler:focus {
        box-shadow: 0 0 0 0.2rem rgba(255,255,255,0.3);
        outline: none;
    }

    .navbar-toggler-icon {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(255, 255, 255, 0.9)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
    }
    
    @media (max-width: 991px) {
        .nav-link {
            margin: 0.2rem 0;
            border-radius: 10px;
            padding: 0.5rem 1rem !important;
        }
        
        .dropdown-menu {
            background: rgba(255,255,255,0.95) !important;
            border-radius: 10px;
            margin-top: 0.5rem !important;
            position: static !important;
            float: none !important;
            width: 100%;
            text-align: left;
            z-index: 10000 !important;
            opacity: 1 !important;
            visibility: visible !important;
            pointer-events: auto !important;
            transform: none !important;
            display: none;
        }

        .dropdown-menu.show {
            display: block !important;
        }

        .dropdown-item {
            color: var(--text-primary);
            padding: 0.75rem 1.5rem;
        }

        .dropdown-item:hover {
            background: var(--primary-color);
            color: white;
        }

        .user-dropdown {
            width: 100%;
            margin-top: 0.5rem;
        }

        .navbar-collapse {
            position: relative;
            z-index: 999;
        }
    }
</style>

<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= URL_APP ?>">
            <div class="logo-container">
                <div class="logo-icon">
                    <i class="fas fa-route"></i>
                </div>
                <div class="logo-text">
                    <span class="logo-main">Conecta</span>
                    <span class="logo-accent">Ruta</span>
                </div>
            </div>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <?php if ($tipoUsuario === 'conductor'): ?>
                    <!-- Menú Conductor -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/conductor/panel">
                            <i class="fas fa-home"></i>
                            <span>Panel</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/conductor/crear-viaje">
                            <i class="fas fa-plus-circle"></i>
                            <span>Crear Viaje</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/conductor/mis-viajes">
                            <i class="fas fa-route"></i>
                            <span>Mis Viajes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/conductor/ganancias">
                            <i class="fas fa-dollar-sign"></i>
                            <span>Ganancias</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/conductor/calificaciones">
                            <i class="fas fa-star"></i>
                            <span>Calificaciones</span>
                        </a>
                    </li>
                    
                <?php elseif ($tipoUsuario === 'admin' || $tipoUsuario === 'administrador'): ?>
                    <!-- Menú Admin -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/administrador/panel">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Panel</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/administrador/usuarios">
                            <i class="fas fa-users"></i>
                            <span>Usuarios</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/administrador/viajes">
                            <i class="fas fa-route"></i>
                            <span>Viajes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/administrador/reportes">
                            <i class="fas fa-chart-bar"></i>
                            <span>Reportes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/administrador/dashboard-monitoreo">
                            <i class="fas fa-map-marked-alt"></i>
                            <span>Monitoreo Mapa</span>
                        </a>
                    </li>
                    
                <?php else: ?>
                    <!-- Menú Pasajero -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/pasajero/panel">
                            <i class="fas fa-home"></i>
                            <span>Panel</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/mapa-interactivo">
                            <i class="fas fa-map"></i>
                            <span>Mapa Interactivo</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/pasajero/buscar-viajes-mapa">
                            <i class="fas fa-map-marked-alt"></i>
                            <span>Buscar con Mapa</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/pasajero/mis-reservas">
                            <i class="fas fa-ticket-alt"></i>
                            <span>Mis Reservas</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= URL_APP ?>/pasajero/favoritos">
                            <i class="fas fa-heart"></i>
                            <span>Favoritos</span>
                        </a>
                    </li>
                <?php endif; ?>
                
                <!-- Menú Usuario (común para todos) -->
                <li class="nav-item dropdown user-dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if (!empty($usuarioActual['foto_perfil'])): ?>
                            <img src="<?= $fotoPerfil ?>" alt="Foto" class="user-avatar">
                        <?php else: ?>
                            <i class="fas fa-user-circle"></i> 
                        <?php endif; ?>
                        <?= htmlspecialchars($usuarioActual['nombre'] ?? 'Usuario') ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                        <li>
                            <a class="dropdown-item" href="<?= URL_APP ?>/<?= $tipoUsuario ?>/perfil">
                                <i class="fas fa-user"></i> 
                                <span>Mi Perfil</span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger fw-bold" 
                               href="<?= URL_APP ?>/salir"
                               onclick="return confirm('¿Estás seguro de que deseas cerrar sesión?');">
                                <i class="fas fa-sign-out-alt"></i> 
                                <span>Cerrar Sesión</span>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>