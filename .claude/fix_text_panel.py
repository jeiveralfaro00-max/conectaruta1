from pathlib import Path
path = Path(r"03_vistas/conductor/panel.php")
text = path.read_text(encoding="utf-8")
text = text.replace("Calificaci��n", "Calificación")
text = text.replace("Estad��sticas", "Estadísticas")
text = text.replace("Pr��ximos Viajes", "Próximos Viajes")
text = text.replace("pr��ximos", "próximos")
text = text.replace("Precisi��n", "Precisión")
path.write_text(text, encoding="utf-8")
