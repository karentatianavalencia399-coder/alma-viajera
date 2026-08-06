-- =====================================================================
--  Limpieza de sitios turísticos duplicados de prueba
--  Alma Viajera
-- =====================================================================
--  Se detectaron 3 registros con el mismo nombre "Parque La Alhambra
--  Ecoparque":
--
--    id 10 -> Descripción completa + FOTO real subida
--             (imagen = 69b180dcc2b8d_1773240540.png)   ✅ ESTE ES EL BUENO
--    id 13 -> Descripción de prueba "dfghnjmk", sin foto (sitio_default.jpg)
--    id 14 -> Descripción de prueba "dfghnjmk", sin foto (sitio_default.jpg)
--
--  Los ids 13 y 14 son pruebas duplicadas hechas al llenar el formulario
--  del panel admin sin adjuntar una imagen. Por eso en la página de
--  detalle se veía el recuadro verde con el pin en vez de una foto real:
--  no es un bug de proporción, simplemente esos registros nunca tuvieron
--  una foto subida.
--
--  Este script:
--   1) Verifica que no existan reseñas ni favoritos apuntando a esos ids
--      (por seguridad, antes de borrar).
--   2) Elimina los 2 registros duplicados de prueba (13 y 14).
--
--  Ejecuta este archivo en phpMyAdmin o con el cliente de MySQL sobre
--  la base de datos `alma_viajera`.
-- =====================================================================

-- 1) Verificación previa (revisa que ambas consultas devuelvan 0 filas
--    antes de continuar; si devuelven filas, avísame antes de borrar).
SELECT * FROM resenas   WHERE tipo = 'sitio' AND referencia_id IN (13, 14);
SELECT * FROM favoritos WHERE tipo = 'sitio' AND referencia_id IN (13, 14);

-- 2) Borrado de los duplicados de prueba
DELETE FROM sitios_turisticos WHERE id IN (13, 14);

-- 3) Verificación final: debe quedar solo 1 "Parque La Alhambra Ecoparque"
SELECT id, nombre, descripcion, imagen
FROM sitios_turisticos
WHERE nombre = 'Parque La Alhambra Ecoparque';
