from pathlib import Path
path = Path(r"03_vistas/conductor/panel.php")
text = path.read_text(encoding="utf-8")
start = text.find("$sqlEstadisticas")
if start == -1:
    raise SystemExit('no marker')
# find end of first semicolon after start
end = text.find(";", start)
new_block = "$sqlEstadisticas = \"SELECT \n    (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'activo') as viajes_activos,\n    (SELECT COUNT(*) FROM viajes WHERE conductor_id = ? AND estado = 'completado') as viajes_completados,\n    (SELECT COUNT(*) FROM reservas r INNER JOIN viajes v ON r.viaje_id = v.id \n     WHERE v.conductor_id = ? AND r.estado = 'confirmada' AND v.fecha_viaje >= CURDATE()) as reservas_pendientes,\n    (SELECT SUM(r.precio_total) FROM reservas r INNER JOIN viajes v ON r.viaje_id = v.id \n     WHERE v.conductor_id = ? AND r.estado = 'completada') as ganancias_totales,\n    (SELECT AVG(calificacion) FROM valoraciones WHERE conductor_id = ?) as calificacion_promedio,\n    (SELECT COUNT(*) FROM valoraciones WHERE conductor_id = ?) as total_valoraciones\";"
text = text[:start] + new_block + text[end+1:]
path.write_text(text, encoding="utf-8")
