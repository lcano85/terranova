<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/Supply.php';

class Recipe
{
  private static bool $schemaEnsured = false;

  public static function ensureSchema(): void
  {
    if (self::$schemaEnsured) {
      return;
    }

    $pdo = Database::conn();
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS recipes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        area_type VARCHAR(20) NOT NULL,
        title VARCHAR(180) NOT NULL,
        preparation TEXT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        approved_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_recipes_area_status (area_type, status),
        KEY idx_recipes_user (user_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
      CREATE TABLE IF NOT EXISTS recipe_ingredients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        recipe_id INT NOT NULL,
        ingredient TEXT NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        KEY idx_recipe_ingredients_recipe (recipe_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $columns = $pdo->query("SHOW COLUMNS FROM recipe_ingredients")->fetchAll(PDO::FETCH_COLUMN);
    $changes = [];
    foreach (['supply_id'=>'INT', 'quantity'=>'DECIMAL(14,4)', 'unit_measure_id'=>'INT', 'usage_note'=>'VARCHAR(255)'] as $field=>$type) {
      if (!in_array($field, $columns, true)) $changes[] = "ADD COLUMN $field $type NULL";
    }
    if ($changes) $pdo->exec('ALTER TABLE recipe_ingredients ' . implode(', ', $changes));
    $pdo->exec("CREATE TABLE IF NOT EXISTS recipe_cost_settings (
      recipe_id INT PRIMARY KEY,
      portions INT NOT NULL,
      extra DECIMAL(12,2) NOT NULL,
      sale DECIMAL(12,2) NULL,
      manual_costs TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    self::$schemaEnsured = true;
  }

  // Editing a recipe recreates its rows. Match unchanged ingredients, including duplicates.
  public static function costKeys(array $rows): array
  {
    $seen = [];
    $keys = [];
    foreach ($rows as $row) {
      $identity = [$row['supply_id'] ?? $row['ingredient'], $row['quantity'], $row['unit_measure_id'], $row['usage_note']];
      $key = hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
      $seen[$key] = ($seen[$key] ?? 0) + 1;
      $keys[] = $key . '_' . $seen[$key];
    }
    return $keys;
  }

  public static function saveCost(int $id, array $data): void
  {
    $recipe = self::find($id);
    if (!$recipe) throw new RuntimeException('La receta ya no existe.');
    $portions = filter_var($data['portions'] ?? '', FILTER_VALIDATE_INT, [
      'options' => ['min_range'=>1, 'max_range'=>2147483647]
    ]);
    if (!$portions) throw new RuntimeException('Revisa la cantidad de porciones.');
    $money = static function ($value, int $digits = 2) {
      if ($value === '') return null;
      if (!is_scalar($value) || !preg_match('/^\d{1,10}(?:\.\d{1,' . $digits . '})?$/D', (string)$value)) {
        throw new RuntimeException('Revisa los importes del costeo.');
      }
      return (string)$value;
    };
    $sale = $money($data['sale'] ?? '');
    if ($sale !== null && (float)$sale <= 0) throw new RuntimeException('El precio de venta debe ser positivo.');
    $extra = $money($data['extra'] ?? '') ?? '0';
    $keys = self::costKeys($recipe['ingredientRows']);
    $manual = [];
    foreach (($data['manual'] ?? []) as $key => $value) {
      if (!in_array($key, $keys, true)) throw new RuntimeException('Cambió la receta. Vuelve a revisar los ingredientes.');
      if ($value !== '') $manual[$key] = $money($value, 4);
    }
    $st = Database::conn()->prepare("INSERT INTO recipe_cost_settings (recipe_id, portions, extra, sale, manual_costs)
      VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE portions=VALUES(portions), extra=VALUES(extra),
      sale=VALUES(sale), manual_costs=VALUES(manual_costs)");
    $st->execute([$id, $portions, $extra, $sale, json_encode($manual, JSON_THROW_ON_ERROR)]);
  }

  public static function catalog(): array
  {
    Supply::ensureSchema();
    return [
      'supplies' => Database::conn()->query("SELECT id,name,COALESCE(cost_unit_id,unit_measure_id) AS unit_measure_id FROM supplies WHERE is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC),
      'units' => UnitMeasure::active()
    ];
  }

  public static function costReferences(): array
  {
    $rows = Database::conn()->query("
      SELECT s.id, s.price, COALESCE(s.cost_quantity,s.reference_quantity) AS reference_quantity,
             COALESCE(NULLIF(u.abbreviation,''),u.name) AS unit
      FROM supplies s LEFT JOIN unit_measures u ON u.id=COALESCE(s.cost_unit_id,s.unit_measure_id)
    ")->fetchAll(PDO::FETCH_ASSOC);
    return array_column($rows, null, 'id');
  }

  public static function ingredientCost(array $row, ?array $reference, ?array $unit): array
  {
    if (!$row['supply_id']) return [null, 'Vincula el ingrediente a un insumo'];
    if (!$reference || $reference['price'] <= 0) return [null, 'Falta el precio del insumo'];
    if ($reference['reference_quantity'] <= 0 || !$reference['unit']) return [null, 'Falta la cantidad o unidad de costeo'];
    if (!$unit || $row['quantity'] <= 0) return [null, 'Revisa la cantidad y unidad de la receta'];
    $qty = UnitMeasure::convertQuantity((float)$row['quantity'], $unit['abbreviation'] ?: $unit['name'], $reference['unit']);
    if ($qty === null) return [null, 'Unidades incompatibles'];
    $price = (float)$reference['price'];
    $base = (float)$reference['reference_quantity'];
    return [$qty * $price / $base, sprintf('S/ %.2f por %s %s', $price, $base, $reference['unit'])];
  }

  public static function areaTypeFromName(?string $areaName): ?string
  {
    $name = trim((string)$areaName);
    if ($name === '') {
      return null;
    }

    $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
    $normalized = strtolower($normalized !== false ? $normalized : $name);

    if (str_contains($normalized, 'cocina')) {
      return 'cocina';
    }

    if (str_contains($normalized, 'barra')) {
      return 'barra';
    }

    return null;
  }

  public static function canWorkerUse(?array $user): bool
  {
    return self::areaTypeFromName($user['area_name'] ?? null) !== null;
  }

  public static function sanitizeIngredients(array $ingredients): array
  {
    $clean = [];
    foreach ($ingredients as $ingredient) {
      $note = null;
      if (is_array($ingredient)) {
        $note = trim((string)($ingredient['usage_note'] ?? ''));
        if (mb_strlen($note) > 255) {
          throw new RuntimeException('El uso del ingrediente admite hasta 255 caracteres.');
        }
        if ($note === '') $note = null;
        $s = $ingredient['supply_id'] ?? '';
        $u = $ingredient['unit_measure_id'] ?? '';
        $q = str_replace(',', '.', trim((string)($ingredient['quantity'] ?? '')));
        if ($s === '' && $u === '' && $q === '') {
          $ingredient = $ingredient['legacy'] ?? '';
        } else {
          if (!isset($supplies)) {
            $catalog = self::catalog();
            $supplies = array_column($catalog['supplies'], null, 'id');
            $units = array_column($catalog['units'], null, 'id');
          }
          if (!is_scalar($s) || !is_scalar($u) || !isset($supplies[$s], $units[$u])) {
            throw new RuntimeException('Selecciona un insumo y una unidad activos para cada ingrediente.');
          }
          if (!preg_match('/^\d{1,10}(?:\.\d{1,4})?$/D', $q) || (float)$q <= 0) {
            throw new RuntimeException('Ingresa una cantidad positiva con hasta cuatro decimales.');
          }
          $unit = $units[$u]['abbreviation'] ?: $units[$u]['name'];
          $clean[] = [$supplies[$s]['name']." · $q $unit", $s, $q, $u, $note];
          continue;
        }
      }
      if (!is_string($ingredient)) {
        continue;
      }
      $value = preg_replace('/\s+/u', ' ', trim((string)$ingredient)) ?? trim((string)$ingredient);
      if ($value !== '') {
        $clean[] = [$value, null, null, null, $note];
      }
    }

    return $clean;
  }

  public static function create(int $userId, string $areaType, string $title, array $ingredients, string $preparation, bool $approved = false): int
  {
    self::ensureSchema();
    $title = trim($title);
    $preparation = trim($preparation);
    $ingredients = self::sanitizeIngredients($ingredients);

    if (!in_array($areaType, ['cocina', 'barra'], true)) {
      throw new RuntimeException('Area no autorizada para registrar recetas.');
    }
    if ($title === '' || mb_strlen($title) > 180) {
      throw new RuntimeException('Ingresa un título de 1 a 180 caracteres.');
    }
    if (empty($ingredients)) {
      throw new RuntimeException('Debes agregar al menos un ingrediente.');
    }
    if ($preparation === '') {
      throw new RuntimeException('La preparacion es obligatoria.');
    }

    $pdo = Database::conn();
    $pdo->beginTransaction();

    try {
      $st = $pdo->prepare("
        INSERT INTO recipes (user_id, area_type, title, preparation, status, approved_at)
        VALUES (?, ?, ?, ?, ?, IF(?, NOW(), NULL))
      ");
      $st->execute([$userId, $areaType, $title, $preparation, $approved ? 'approved' : 'pending', (int)$approved]);
      $recipeId = (int)$pdo->lastInsertId();

      $ingredientSt = $pdo->prepare("
        INSERT INTO recipe_ingredients (recipe_id, sort_order, ingredient, supply_id, quantity, unit_measure_id, usage_note)
        VALUES (?, ?, ?, ?, ?, ?, ?)
      ");

      foreach ($ingredients as $index => $ingredient) {
        $ingredientSt->execute([$recipeId, $index + 1, ...$ingredient]);
      }

      $pdo->commit();
      return $recipeId;
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  public static function approvedByArea(string $areaType): array
  {
    self::ensureSchema();
    $st = Database::conn()->prepare("
      SELECT r.*, u.first_name, u.last_name
      FROM recipes r
      JOIN users u ON u.id = r.user_id
      WHERE r.area_type=?
        AND r.status='approved'
      ORDER BY r.title ASC
    ");
    $st->execute([$areaType]);
    return self::withIngredients($st->fetchAll());
  }

  public static function allForAdmin(?string $areaType = null, ?string $status = null, string $titleSearch = ''): array
  {
    self::ensureSchema();
    $where = [];
    $params = [];

    if (in_array($areaType, ['cocina', 'barra'], true)) {
      $where[] = 'r.area_type=?';
      $params[] = $areaType;
    }

    if (in_array($status, ['pending', 'approved'], true)) {
      $where[] = 'r.status=?';
      $params[] = $status;
    }

    if ($titleSearch !== '') {
      $where[] = 'LOCATE(?, r.title) > 0';
      $params[] = $titleSearch;
    }

    $sql = "
      SELECT r.*, u.first_name, u.last_name, c.portions, c.extra, c.sale, c.manual_costs
      FROM recipes r
      JOIN users u ON u.id = r.user_id
      LEFT JOIN recipe_cost_settings c ON c.recipe_id=r.id
    ";

    if (!empty($where)) {
      $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= " ORDER BY FIELD(r.status, 'pending', 'approved'), r.area_type ASC, r.created_at DESC";

    $st = Database::conn()->prepare($sql);
    $st->execute($params);
    return self::withIngredients($st->fetchAll());
  }

  public static function find(int $id): ?array
  {
    self::ensureSchema();
    $st = Database::conn()->prepare("
      SELECT r.*, u.first_name, u.last_name
      FROM recipes r
      JOIN users u ON u.id = r.user_id
      WHERE r.id=?
      LIMIT 1
    ");
    $st->execute([$id]);
    $recipe = $st->fetch();
    if (!$recipe) {
      return null;
    }

    $recipe['ingredientRows'] = self::ingredientsFor($id);
    $recipe['ingredients'] = self::ingredientLabels($recipe['ingredientRows']);
    return $recipe;
  }

  public static function updateByAdmin(int $id, string $areaType, string $title, array $ingredients, string $preparation, string $status): void
  {
    self::ensureSchema();
    $title = trim($title);
    $preparation = trim($preparation);
    $ingredients = self::sanitizeIngredients($ingredients);
    $status = $status === 'approved' ? 'approved' : 'pending';
    $approvedAtSql = $status === 'approved' ? 'COALESCE(approved_at, NOW())' : 'NULL';

    if (!in_array($areaType, ['cocina', 'barra'], true)) {
      throw new RuntimeException('Area de recetario no valida.');
    }
    if ($title === '' || mb_strlen($title) > 180) {
      throw new RuntimeException('Ingresa un título de 1 a 180 caracteres.');
    }
    if (empty($ingredients)) {
      throw new RuntimeException('Debes agregar al menos un ingrediente.');
    }
    if ($preparation === '') {
      throw new RuntimeException('La preparacion es obligatoria.');
    }

    $pdo = Database::conn();
    $pdo->beginTransaction();

    try {
      $lock = $pdo->prepare('SELECT id FROM recipes WHERE id=? FOR UPDATE');
      $lock->execute([$id]);
      if (!$lock->fetchColumn()) {
        throw new RuntimeException('La receta ya no está disponible.');
      }
      $st = $pdo->prepare("
        UPDATE recipes
        SET area_type=?, title=?, preparation=?, status=?, approved_at={$approvedAtSql}
        WHERE id=?
      ");
      $st->execute([$areaType, $title, $preparation, $status, $id]);

      $delete = $pdo->prepare("DELETE FROM recipe_ingredients WHERE recipe_id=?");
      $delete->execute([$id]);

      $ingredientSt = $pdo->prepare("
        INSERT INTO recipe_ingredients (recipe_id, sort_order, ingredient, supply_id, quantity, unit_measure_id, usage_note)
        VALUES (?, ?, ?, ?, ?, ?, ?)
      ");
      foreach ($ingredients as $index => $ingredient) {
        $ingredientSt->execute([$id, $index + 1, ...$ingredient]);
      }

      $pdo->commit();
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  public static function deleteByAdmin(int $id): void
  {
    self::ensureSchema();
    $pdo = Database::conn();
    $pdo->beginTransaction();

    try {
      $deleteIngredients = $pdo->prepare("DELETE FROM recipe_ingredients WHERE recipe_id=?");
      $deleteIngredients->execute([$id]);

      $pdo->prepare("DELETE FROM recipe_cost_settings WHERE recipe_id=?")->execute([$id]);
      $deleteRecipe = $pdo->prepare("DELETE FROM recipes WHERE id=?");
      $deleteRecipe->execute([$id]);

      $pdo->commit();
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) {
        $pdo->rollBack();
      }
      throw $e;
    }
  }

  private static function withIngredients(array $recipes): array
  {
    foreach ($recipes as &$recipe) {
      $recipe['ingredientRows'] = self::ingredientsFor((int)$recipe['id']);
      $recipe['ingredients'] = self::ingredientLabels($recipe['ingredientRows']);
    }
    unset($recipe);

    return $recipes;
  }

  private static function ingredientLabels(array $rows): array
  {
    return array_map(static fn($row) => $row['ingredient'] .
      ($row['usage_note'] === null ? '' : ' — ' . $row['usage_note']), $rows);
  }

  private static function ingredientsFor(int $recipeId): array
  {
    $st = Database::conn()->prepare("
      SELECT ingredient, supply_id, quantity, unit_measure_id, usage_note
      FROM recipe_ingredients
      WHERE recipe_id=?
      ORDER BY sort_order ASC, id ASC
    ");
    $st->execute([$recipeId]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
  }
}
