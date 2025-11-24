from pathlib import Path
import re

path = Path('03_vistas/pasajero/panel.php')
text = path.read_text(encoding='utf-8')

pattern = re.compile(r'(function seleccionarMetodoPago\(metodo\) \{[\s\S]*?\}\s*)\n\s*// Cargar viajes activos', re.M)

new_func = """
    // Lanzar flujo de pago (placeholder para PayPal)
    function iniciarPago(metodo) {
        if (metodo === 'paypal') {
            const contenedor = document.getElementById('paypal-button-container');
            if (contenedor && !contenedor.dataset.loaded) {
                contenedor.dataset.loaded = 'true';
                contenedor.innerHTML = `
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <div class="text-muted small mt-2">Abriendo PayPal...</div>
                `;
                // TODO: Integrar SDK de PayPal y renderizar el botón real
            }
            seleccionarMetodoPago('paypal');
            return;
        }
        seleccionarMetodoPago(metodo);
    }
"""

def replacer(match):
    return match.group(1) + "\n\n" + new_func + "\n    // Cargar viajes activos"

new_text, count = pattern.subn(replacer, text, count=1)
if count:
    path.write_text(new_text, encoding='utf-8')
    print('inserto iniciarPago')
else:
    print('no coincidencia')
