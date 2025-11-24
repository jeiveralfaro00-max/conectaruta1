<?php
/**
 * Pie de página exclusivo para Administrador
 * Diseño minimalista y profesional
 */
?>

<style>
    /* Footer para administrador */
    .footer-admin {
        background: var(--admin-secondary);
        color: var(--admin-light);
        padding: 2rem 0 1rem;
        margin-top: auto;
        border-top: 1px solid var(--admin-border);
    }

    .footer-admin .footer-content {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 1rem;
    }

    .footer-admin .footer-main {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .footer-admin .footer-brand {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-weight: 700;
        font-size: 1.1rem;
        color: var(--admin-white);
    }

    .footer-admin .footer-brand i {
        background: var(--admin-accent-blue);
        color: var(--admin-white);
        padding: 0.4rem;
        border-radius: 8px;
        font-size: 0.9rem;
    }

    .footer-admin .footer-info {
        display: flex;
        gap: 2rem;
        align-items: center;
    }

    .footer-admin .footer-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: rgba(255, 255, 255, 0.7);
        font-size: 0.9rem;
        transition: color 0.3s ease;
    }

    .footer-admin .footer-item:hover {
        color: var(--admin-accent-blue);
    }

    .footer-admin .footer-item i {
        color: var(--admin-accent-blue);
        font-size: 0.9rem;
    }

    .footer-admin .footer-bottom {
        text-align: center;
        padding-top: 1rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        color: rgba(255, 255, 255, 0.6);
        font-size: 0.8rem;
    }

    .footer-admin .footer-bottom a {
        color: var(--admin-accent-blue);
        text-decoration: none;
        transition: color 0.3s ease;
    }

    .footer-admin .footer-bottom a:hover {
        color: var(--admin-white);
        text-decoration: underline;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .footer-admin .footer-main {
            flex-direction: column;
            text-align: center;
            gap: 1.5rem;
        }

        .footer-admin .footer-info {
            flex-direction: column;
            gap: 1rem;
        }

        .footer-admin .footer-brand {
            justify-content: center;
        }
    }

    /* Animación sutil */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .footer-admin {
        animation: fadeInUp 0.6s ease-out;
    }
</style>

<footer class="footer-admin">
    <div class="footer-content">
        <div class="footer-main">
            <!-- Brand -->
            <div class="footer-brand">
                <i class="fas fa-shield-alt"></i>
                <?= NOMBRE_APP ?> Admin Panel
            </div>

            <!-- Información -->
            <div class="footer-info">
                <div class="footer-item">
                    <i class="fas fa-clock"></i>
                    <span>Último acceso: <?= date('H:i') ?></span>
                </div>
                <div class="footer-item">
                    <i class="fas fa-server"></i>
                    <span>Sistema: Online</span>
                </div>
                <div class="footer-item">
                    <i class="fas fa-shield-check"></i>
                    <span>Seguridad: Activa</span>
                </div>
            </div>
        </div>

        <!-- Bottom -->
        <div class="footer-bottom">
            <p class="mb-0">
                © <?= date('Y') ?> <?= NOMBRE_APP ?> - Panel de Administración |
                <a href="#">Términos de Uso</a> |
                <a href="#">Política de Privacidad</a> |
                Versión 1.0.0
            </p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>