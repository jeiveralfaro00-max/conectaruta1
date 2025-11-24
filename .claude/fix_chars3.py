from pathlib import Path
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
for bad, good in [
    ('Estad��sticas', 'Estadísticas'),
    ('ubicaci��n', 'ubicación'),
    ('geolocalizaci��n', 'geolocalización'),
    ('configuraci��n', 'configuración'),
    ('confirm��', 'confirmó')
]:
    text = text.replace(bad, good)
path.write_text(text, encoding='utf-8')
