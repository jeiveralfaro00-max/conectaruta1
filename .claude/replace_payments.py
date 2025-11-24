from pathlib import Path
import re

path = Path('03_vistas/pasajero/panel.php')
text = path.read_text(encoding='utf-8')
pattern = re.compile(r"<!-- Secci.*?Pagos.*?-->.*?<!-- Estado de Viajes Activos -->", re.S)
replacement = """<!-- Sección de Pagos y Métodos de Pago -->
    <div class=\"mt-5\">
        <div class=\"modern-card\">
            <div class=\"badge-azul p-3 d-flex justify-content-between align-items-center\">
                <h5 class=\"mb-0\"><i class=\"fas fa-credit-card\"></i> Métodos de Pago Rápidos</h5>
                <small class=\"text-muted\">Elige y guarda tu método preferido</small>
            </div>
            <div class=\"p-4\">
                <div class=\"row row-cols-2 row-cols-md-5 g-3 text-center\">
                    <div class=\"col\">
                        <div class=\"payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp\" style=\"animation-delay: 0.1s;\" onclick=\"seleccionarMetodoPago('efectivo')\">
                            <div class=\"mb-2\"><i class=\"fas fa-money-bill-wave fa-2x\" style=\"color: var(--success-color);\"></i></div>
                            <h6 class=\"text-primary mb-1\">Efectivo</h6>
                            <p class=\"text-muted small mb-0\">Paga directo al conductor</p>
                        </div>
                    </div>
                    <div class=\"col\">
                        <div class=\"payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp\" style=\"animation-delay: 0.2s;\" onclick=\"seleccionarMetodoPago('nequi')\">
                            <div class=\"mb-2\"><i class=\"fas fa-mobile-alt fa-2x\" style=\"color: var(--info-color);\"></i></div>
                            <h6 class=\"text-primary mb-1\">Nequi</h6>
                            <p class=\"text-muted small mb-0\">Transferencia instantánea</p>
                        </div>
                    </div>
                    <div class=\"col\">
                        <div class=\"payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp\" style=\"animation-delay: 0.3s;\" onclick=\"seleccionarMetodoPago('daviplata')\">
                            <div class=\"mb-2\"><i class=\"fas fa-wallet fa-2x\" style=\"color: var(--warning-color);\"></i></div>
                            <h6 class=\"text-primary mb-1\">Daviplata</h6>
                            <p class=\"text-muted small mb-0\">Pago móvil rápido</p>
                        </div>
                    </div>
                    <div class=\"col\">
                        <div class=\"payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp\" style=\"animation-delay: 0.4s;\" onclick=\"seleccionarMetodoPago('tarjeta')\">
                            <div class=\"mb-2\"><i class=\"fas fa-credit-card fa-2x\" style=\"color: var(--primary-light);\"></i></div>
                            <h6 class=\"text-primary mb-1\">Tarjeta</h6>
                            <p class=\"text-muted small mb-0\">Crédito/Débito</p>
                        </div>
                    </div>
                    <div class=\"col\">
                        <div class=\"payment-method-card h-100 p-3 rounded-4 border animate-fadeInUp\" style=\"animation-delay: 0.5s;\" onclick=\"iniciarPago('paypal')\">
                            <div class=\"mb-2\"><i class=\"fab fa-paypal fa-2x\" style=\"color: #003087;\"></i></div>
                            <h6 class=\"text-primary mb-1\">PayPal</h6>
                            <p class=\"text-muted small mb-2\">Pago en un clic</p>
                            <div id=\"paypal-button-container\"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Estado de Viajes Activos -->"""

new_text = pattern.sub(replacement, text, count=1)
path.write_text(new_text, encoding='utf-8')
print('updated', 'paypal' in new_text)
