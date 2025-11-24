/**
 * Gestor de Temas - ConectaRuta
 * Sistema de cambio entre tema claro y oscuro
 */

class ThemeManager {
    constructor() {
        this.currentTheme = this.getStoredTheme();
        this.init();
    }

    /**
     * Inicializar el gestor de temas
     */
    init() {
        // Aplicar tema guardado
        this.applyTheme(this.currentTheme);

        // Crear botón de toggle
        this.createThemeToggle();

        // Aplicar tema al cargar la página
        document.addEventListener('DOMContentLoaded', () => {
            this.applyTheme(this.currentTheme);
        });

        // Escuchar cambios en el sistema del usuario
        if (window.matchMedia) {
            const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
            darkModeQuery.addListener((e) => {
                if (!this.getStoredTheme()) {
                    const newTheme = e.matches ? 'dark' : 'light';
                    this.applyTheme(newTheme);
                    this.currentTheme = newTheme;
                }
            });
        }
    }

    /**
     * Obtener tema guardado en localStorage
     */
    getStoredTheme() {
        return localStorage.getItem('conectaruta-theme') || 'light';
    }

    /**
     * Guardar tema en localStorage
     */
    setStoredTheme(theme) {
        localStorage.setItem('conectaruta-theme', theme);
    }

    /**
     * Crear botón de toggle de tema
     */
    createThemeToggle() {
        // Evitar crear múltiples botones
        if (document.getElementById('theme-toggle')) {
            return;
        }

        const toggleBtn = document.createElement('div');
        toggleBtn.id = 'theme-toggle';
        toggleBtn.className = 'theme-toggle';
        toggleBtn.innerHTML = `
            <i class="fas ${this.currentTheme === 'dark' ? 'fa-sun' : 'fa-moon'} theme-icon"></i>
            <span class="theme-text">${this.currentTheme === 'dark' ? 'Claro' : 'Oscuro'}</span>
        `;

        toggleBtn.addEventListener('click', () => {
            this.toggleTheme();
        });

        document.body.appendChild(toggleBtn);
    }

    /**
     * Cambiar entre temas
     */
    toggleTheme() {
        const newTheme = this.currentTheme === 'light' ? 'dark' : 'light';

        // Agregar clase de transición
        document.body.classList.add('theme-transitioning');

        // Cambiar tema
        this.applyTheme(newTheme);
        this.currentTheme = newTheme;
        this.setStoredTheme(newTheme);

        // Actualizar botón
        this.updateToggleButton();

        // Remover clase de transición
        setTimeout(() => {
            document.body.classList.remove('theme-transitioning');
        }, 500);
    }

    /**
     * Aplicar tema específico
     */
    applyTheme(theme) {
        const root = document.documentElement;

        if (theme === 'dark') {
            root.setAttribute('data-theme', 'dark');
            document.body.classList.add('dark-theme');
            document.body.classList.remove('light-theme');
        } else {
            root.removeAttribute('data-theme');
            document.body.classList.add('light-theme');
            document.body.classList.remove('dark-theme');
        }
    }

    /**
     * Actualizar botón de toggle
     */
    updateToggleButton() {
        const toggleBtn = document.getElementById('theme-toggle');
        if (!toggleBtn) return;

        const icon = toggleBtn.querySelector('.theme-icon');
        const text = toggleBtn.querySelector('.theme-text');

        // Agregar animación de flip
        toggleBtn.classList.add('flipping');

        setTimeout(() => {
            // Actualizar icono y texto
            if (this.currentTheme === 'dark') {
                icon.className = 'fas fa-sun theme-icon';
                text.textContent = 'Claro';
            } else {
                icon.className = 'fas fa-moon theme-icon';
                text.textContent = 'Oscuro';
            }

            // Quitar animación
            toggleBtn.classList.remove('flipping');
        }, 300);
    }

    /**
     * Obtener tema actual
     */
    getCurrentTheme() {
        return this.currentTheme;
    }

    /**
     * Forzar tema específico
     */
    setTheme(theme) {
        if (theme !== this.currentTheme) {
            this.toggleTheme();
        }
    }

    /**
     * Aplicar clases de tema a elementos existentes
     */
    applyThemeClasses() {
        const elements = document.querySelectorAll('.theme-card, .theme-header, .theme-hero, .theme-badge, .theme-btn, .theme-form-control');
        elements.forEach(element => {
            // Las clases CSS ya manejarán los colores a través de las variables CSS
        });
    }

    /**
     * Detectar automáticamente el tema del sistema
     */
    detectSystemTheme() {
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }
        return 'light';
    }
}

// Crear instancia global del gestor de temas
window.themeManager = new ThemeManager();

// Exportar para uso en otros scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ThemeManager;
}