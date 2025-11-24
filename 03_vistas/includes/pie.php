</div> <!-- Cierre del contenedor principal -->
</div> <!-- Cierre del wrapper -->

<footer class="footer-custom">
    <div class="container-fluid">
        <div class="footer-content">
            <!-- Redes Sociales -->
            <div class="social-links-container">
                <a href="#" class="social-icon" title="Facebook">
                    <i class="fab fa-facebook-f"></i>
                </a>
                <a href="#" class="social-icon" title="Twitter">
                    <i class="fab fa-twitter"></i>
                </a>
                <a href="#" class="social-icon" title="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>
                <a href="#" class="social-icon" title="LinkedIn">
                    <i class="fab fa-linkedin-in"></i>
                </a>
            </div>

            <!-- Enlaces -->
            <div class="footer-links-container">
                <a href="<?= URL_APP ?>" class="footer-link">Inicio</a>
                <span class="separator">•</span>
                <a href="#" class="footer-link">Términos</a>
                <span class="separator">•</span>
                <a href="#" class="footer-link">Privacidad</a>
                <span class="separator">•</span>
                <a href="#" class="footer-link">Contacto</a>
            </div>

            <!-- Copyright -->
            <div class="footer-copyright">
                © <?php echo date('Y'); ?> <strong>ConectaRuta</strong> v1.0
            </div>
        </div>
    </div>
</footer>

<style>
    .footer-custom {
        background: var(--gradient-primary, linear-gradient(135deg, #667eea 0%, #764ba2 100%));
        backdrop-filter: blur(10px);
        border-top: 1px solid rgba(255, 255, 255, 0.15);
        color: white;
        padding: 1rem 0;
        margin-top: 2rem;
        position: relative;
        overflow: hidden;
    }

    .footer-custom::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
        pointer-events: none;
    }

    .footer-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.8rem;
        position: relative;
        z-index: 1;
    }

    /* Redes Sociales */
    .social-links-container {
        display: flex;
        gap: 1rem;
        justify-content: center;
    }

    .social-icon {
        width: 32px;
        height: 32px;
        background: rgba(255, 255, 255, 0.12);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        font-size: 0.85rem;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        border: 1.5px solid rgba(255, 255, 255, 0.25);
        position: relative;
        overflow: hidden;
    }

    .social-icon::before {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        transform: scale(0);
        transition: transform 0.4s ease;
    }

    .social-icon:hover::before {
        transform: scale(1);
    }

    .social-icon:hover {
        background: rgba(255, 255, 255, 0.25);
        transform: translateY(-4px) scale(1.1);
        border-color: rgba(255, 255, 255, 0.6);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25), 0 0 20px rgba(255, 255, 255, 0.2);
    }

    .social-icon i {
        position: relative;
        z-index: 1;
    }

    /* Enlaces */
    .footer-links-container {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .footer-link {
        color: rgba(255, 255, 255, 0.85);
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.3s ease;
        position: relative;
        padding: 0.25rem 0.5rem;
    }

    .footer-link::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 50%;
        width: 0;
        height: 2px;
        background: linear-gradient(90deg, #f59e0b, #ef4444);
        transform: translateX(-50%);
        transition: width 0.3s ease;
    }

    .footer-link:hover {
        color: white;
    }

    .footer-link:hover::after {
        width: calc(100% - 1rem);
    }

    .separator {
        opacity: 0.5;
        margin: 0 0.25rem;
        font-size: 0.7rem;
        animation: pulse 2s ease-in-out infinite;
    }

    @keyframes pulse {
        0%, 100% {
            opacity: 0.4;
        }
        50% {
            opacity: 0.8;
        }
    }

    /* Copyright */
    .footer-copyright {
        font-size: 0.8rem;
        opacity: 0.85;
        text-align: center;
        animation: fadeInUp 0.8s ease-out;
    }

    .footer-copyright strong {
        color: #fbbf24;
        font-weight: 600;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Responsive */
    @media (max-width: 768px) {
        .footer-custom {
            padding: 0.8rem 0;
            margin-top: 1.5rem;
        }

        .footer-content {
            gap: 0.6rem;
        }

        .social-icon {
            width: 28px;
            height: 28px;
            font-size: 0.75rem;
        }

        .footer-links-container {
            gap: 0.3rem;
        }

        .footer-link {
            font-size: 0.8rem;
            padding: 0.2rem 0.4rem;
        }

        .footer-copyright {
            font-size: 0.75rem;
        }

        .separator {
            font-size: 0.6rem;
        }
    }
</style>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- jQuery (si lo necesitas) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Scripts personalizados -->
<script>
    // Script para cerrar alertas automáticamente
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
</script>

</body>
</html>