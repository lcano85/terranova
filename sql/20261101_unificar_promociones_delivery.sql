-- Terranova: preparar el catalogo para los Excel de octubre de 2026.
-- Ejecutar en la base de datos de Terranova ANTES de importar los Excel.
-- Conserva los IDs de categorias y productos, precios, costos y ventas.
-- No carga ventas ni crea productos. Los nuevos se crean al importar el Excel.
-- Se puede repetir: si ya se renombro la categoria, no cambia nada.
-- Si ambas categorias existen, no fusiona datos: devuelve REVISAR al final.

SET NAMES utf8mb4;
START TRANSACTION;

UPDATE product_categories AS origen
LEFT JOIN product_categories AS destino
  ON destino.normalized_name = 'PROMOCIÓN DELIVERY'
SET origen.name = 'PROMOCIÓN DELIVERY',
    origen.normalized_name = 'PROMOCIÓN DELIVERY'
WHERE origen.normalized_name = 'PROMO DESAYUNOS'
  AND destino.id IS NULL;

SELECT ROW_COUNT() AS categorias_renombradas;

COMMIT;

-- Continuar con la importacion solamente si el resultado es LISTO.
SELECT CASE
  WHEN EXISTS (
    SELECT 1 FROM product_categories
    WHERE normalized_name = 'PROMO DESAYUNOS'
  ) THEN 'REVISAR: sigue existiendo PROMO DESAYUNOS. No importar aun. Puede existir tambien la categoria destino.'
  WHEN NOT EXISTS (
    SELECT 1 FROM product_categories
    WHERE normalized_name = 'PROMOCIÓN DELIVERY'
  ) THEN 'REVISAR: no se encontro la categoria esperada. Comprobar la base seleccionada.'
  ELSE 'LISTO: categoria unificada. Puedes importar inventario y ventas de octubre.'
END AS resultado;

SELECT p.id AS producto_id, p.name AS producto, c.id AS categoria_id,
       c.name AS categoria
FROM products AS p
JOIN product_categories AS c ON c.id = p.category_id
WHERE c.normalized_name = 'PROMOCIÓN DELIVERY'
ORDER BY p.id;

