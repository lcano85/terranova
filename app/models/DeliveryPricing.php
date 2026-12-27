<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/Recipe.php';

class DeliveryPricing
{
  private static bool $schemaEnsured = false;

  public static function ensureSchema(): void
  {
    if (self::$schemaEnsured) return;
    Recipe::ensureSchema();
    Supply::ensureSchema();
    UnitMeasure::ensureSchema();
    $pdo = Database::conn();
    $pdo->exec("CREATE TABLE IF NOT EXISTS delivery_platforms (
      id INT NOT NULL AUTO_INCREMENT, slug VARCHAR(40) NOT NULL, name VARCHAR(80) NOT NULL,
      commission_percent DECIMAL(5,2) NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY(id), UNIQUE KEY uq_delivery_platform_slug(slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS delivery_recipe_prices (
      recipe_id INT NOT NULL, platform_id INT NOT NULL, published_price DECIMAL(12,2) NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY(recipe_id,platform_id), KEY idx_delivery_prices_platform(platform_id),
      CONSTRAINT fk_delivery_recipe_price_product FOREIGN KEY(recipe_id) REFERENCES recipes(id) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT fk_delivery_recipe_price_platform FOREIGN KEY(platform_id) REFERENCES delivery_platforms(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $seed = $pdo->prepare("INSERT INTO delivery_platforms(slug,name,commission_percent,is_active) VALUES(?,?,?,1)
      ON DUPLICATE KEY UPDATE name=VALUES(name),is_active=1");
    $seed->execute(['pedidosya','PedidosYa',30]);
    $seed->execute(['rappi','Rappi',25]);
    $seed->execute(['indrive','inDrive',0]);
    self::$schemaEnsured = true;
  }

  public static function platforms(): array
  {
    self::ensureSchema();
    return Database::conn()->query("SELECT * FROM delivery_platforms WHERE is_active=1 ORDER BY id")->fetchAll();
  }

  public static function updateCommissions(array $values): void
  {
    self::ensureSchema();
    $st = Database::conn()->prepare("UPDATE delivery_platforms SET commission_percent=? WHERE id=?");
    foreach (self::platforms() as $platform) {
      $raw = str_replace(',', '.', trim((string)($values[$platform['id']] ?? '')));
      if (!preg_match('/^\d{1,2}(?:\.\d{1,2})?$/D', $raw) || (float)$raw < 0 || (float)$raw >= 100) {
        throw new RuntimeException('La comisión de ' . $platform['name'] . ' debe estar entre 0 y 99.99%.');
      }
      $updates[] = [$raw, (int)$platform['id']];
    }
    $db = Database::conn();
    $db->beginTransaction();
    try {
      foreach ($updates ?? [] as $update) $st->execute($update);
      $db->commit();
    } catch (Throwable $e) {
      $db->rollBack();
      throw $e;
    }
  }

  public static function products(string $search='', string $area=''): array
  {
    self::ensureSchema();
    $platforms = self::platforms();
    $recipes = Recipe::allForAdmin($area, null, $search);
    $references = Recipe::costReferences();
    $units = array_column(UnitMeasure::all(), null, 'id');
    $prices = Database::conn()->query("SELECT recipe_id,platform_id,published_price FROM delivery_recipe_prices");
    $byRecipe = [];
    foreach ($prices as $row) $byRecipe[$row['recipe_id']][$row['platform_id']] = $row['published_price'];
    $products = [];
    foreach ($recipes as $recipe) {
      $product = [
        'id' => $recipe['id'], 'name' => $recipe['title'],
        'area' => $recipe['area_type'] === 'barra' ? 'Barra' : 'Cocina',
        'unit_price' => $recipe['sale'], 'cost' => self::portionCost($recipe, $references, $units)
      ];
      $saved = $byRecipe[$recipe['id']] ?? [];
      $product['platforms']=[];
      foreach($platforms as $platform) {
        $commission=(float)$platform['commission_percent']; $card=$product['unit_price']!==null?(float)$product['unit_price']:null;
        $suggested=$card!==null?round($card/(1-$commission/100),2):null;
        $published=array_key_exists((int)$platform['id'],$saved)&&$saved[(int)$platform['id']]!==null?(float)$saved[(int)$platform['id']]:null;
        $effective=$published??$suggested;
        $product['platforms'][]=$platform+['suggested_price'=>$suggested,'published_price'=>$published,'effective_price'=>$effective,
          'commission_amount'=>$effective!==null?round($effective*$commission/100,2):null,
          'net_received'=>$effective!==null?round($effective*(1-$commission/100),2):null];
      }
      $products[] = $product;
    }
    return $products;
  }

  private static function portionCost(array $recipe, array $references, array $units): ?float
  {
    $lines = $recipe['ingredientRows'];
    if (!$lines) return null;
    $manual = json_decode($recipe['manual_costs'] ?? '[]', true);
    $keys = Recipe::costKeys($lines);
    $total = (float)($recipe['extra'] ?? 0);
    foreach ($lines as $i => $line) {
      [$cost] = Recipe::ingredientCost($line, $references[$line['supply_id']] ?? null, $units[$line['unit_measure_id']] ?? null);
      $cost ??= $manual[$keys[$i]] ?? null;
      if ($cost === null) return null;
      $total += (float)$cost;
    }
    return $total / max(1, (int)($recipe['portions'] ?? 1));
  }

  public static function saveProductPrices(int $recipeId,array $prices): void
  {
    self::ensureSchema();
    if ($recipeId<=0 || !Recipe::find($recipeId)) throw new RuntimeException('Producto inválido.');
    $st=Database::conn()->prepare("INSERT INTO delivery_recipe_prices(recipe_id,platform_id,published_price) VALUES(?,?,?)
      ON DUPLICATE KEY UPDATE published_price=VALUES(published_price)");
    $saved = 0;
    foreach(self::platforms() as $platform) {
      if (!array_key_exists($platform['id'], $prices)) continue;
      $raw=str_replace(',','.',trim((string)$prices[$platform['id']]));
      if ($raw!=='' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $raw)) throw new RuntimeException('Ingresa un precio válido para '.$platform['name'].'.');
      $st->execute([$recipeId,(int)$platform['id'],$raw === '' ? null : $raw]);
      $saved++;
    }
    if ($saved === 0) throw new RuntimeException('No se recibió ningún precio para guardar.');
  }
}
