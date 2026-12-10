-- Run once, after backing up the catalog and monthly sales.
-- Preserve product IDs and all existing sales relationships.
ALTER TABLE products
  DROP INDEX uq_products_normalized_name,
  ADD UNIQUE KEY uq_products_name_category (normalized_name, category_id);
