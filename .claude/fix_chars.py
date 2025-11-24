from pathlib import Path
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
repls = {
    'GeolocalizaciÃ³n': 'Geolocalización',
    'UbicaciÃ³n': 'Ubicación',
    'SeÃ±al': 'Señal',
    'PrÃ³ximos': 'Próximos',
    'prÃ³ximos': 'próximos',
    'MantÃ©n': 'Mantén',
    'desactivarÃ¡': 'desactivará',
    'PrecisiÃ³n': 'Precisión'
}
for k,v in repls.items():
    text = text.replace(k, v)
path.write_text(text, encoding='utf-8')
