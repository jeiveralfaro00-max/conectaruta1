from pathlib import Path
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
repls = {
    'Estad��sticas': 'Estadísticas',
    'ubicaci��n': 'ubicación',
    'geolocalizaci��n': 'geolocalización',
    'configuraci��n': 'configuración',
    'confirm��': 'confirmó'
}
for k,v in repls.items():
    text = text.replace(k, v)
path.write_text(text, encoding='utf-8')
