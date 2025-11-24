from pathlib import Path
path = Path('03_vistas/conductor/panel.php')
text = path.read_text(encoding='utf-8')
text = text.replace('Estoy disponible`n                    </button>', 'Estoy disponible\n                    </button>')
text = text.replace('<!-- Estad��sticas -->', '<!-- Estadísticas -->')
text = text.replace('Calificaci��n', 'Calificación')
text = text.replace('Pr��ximos Viajes', 'Próximos Viajes')
text = text.replace('No tienes viajes pr��ximos', 'No tienes viajes próximos')
path.write_text(text, encoding='utf-8')
