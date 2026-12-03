-- ============================================================================
-- KICKZONE - Migración para la Entrega Final
-- Aplica sobre una base kickzone_db del Entregable 3 SIN borrar datos.
-- Ejecutar UNA sola vez. (Instalación nueva: importar kickzone_db.sql)
-- ============================================================================
USE kickzone_db;

-- Íconos de cada disciplina (lista blanca validada en PHP)
UPDATE deportes SET icono = 'fa-futbol'                   WHERE nombre IN ('Fútbol 5', 'Fútbol 7');
UPDATE deportes SET icono = 'fa-table-tennis-paddle-ball' WHERE nombre = 'Pádel';
UPDATE deportes SET icono = 'fa-basketball'               WHERE nombre = 'Baloncesto';

-- Imágenes de las canchas (carpeta assets/img/canchas/)
UPDATE canchas SET imagen_url = 'assets/img/canchas/futbol5.svg'    WHERE id_deporte = 1;
UPDATE canchas SET imagen_url = 'assets/img/canchas/futbol7.svg'    WHERE id_deporte = 2;
UPDATE canchas SET imagen_url = 'assets/img/canchas/padel.svg'      WHERE id_deporte = 3;
UPDATE canchas SET imagen_url = 'assets/img/canchas/baloncesto.svg' WHERE id_deporte = 4;
