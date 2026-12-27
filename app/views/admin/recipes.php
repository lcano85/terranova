<?php
require __DIR__ . '/../layouts/header.php';
Auth::requireRole('admin');
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/Pagination.php';

$recipesPagination = Pagination::paginateArray($recipes, 'recipes_page', 'recipes_per_page');
$recipes = $recipesPagination['rows'];
$recipesPaginationMeta = $recipesPagination['meta'];
?>
<div class="app-shell d-flex">
  <?php require __DIR__ . '/../layouts/sidebar_admin.php'; ?>

  <div class="content p-4">
    <div class="page-toolbar mb-3">
      <h3 class="mb-0">Recetario</h3>
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalRecipeNew">Nueva receta</button>
    </div>

    <?php if (!empty($msg)): ?>
      <div class="alert alert-<?= Helpers::e($msg['type']) ?>"><?= Helpers::e($msg['text']) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
          <div class="col-md-6 col-xl-4">
            <label class="form-label" for="recipe-title-search">Título del producto</label>
            <input class="form-control" type="search" id="recipe-title-search" name="title"
                   value="<?= Helpers::e($titleSearch) ?>" placeholder="Buscar por título…" maxlength="180">
          </div>
          <div class="col-md-6 col-xl-2">
            <label class="form-label">Área</label>
            <select class="form-select" name="area_type">
              <option value="" <?= $areaType === '' ? 'selected' : '' ?>>Todas</option>
              <option value="cocina" <?= $areaType === 'cocina' ? 'selected' : '' ?>>Cocina</option>
              <option value="barra" <?= $areaType === 'barra' ? 'selected' : '' ?>>Barra</option>
            </select>
          </div>
          <div class="col-md-6 col-xl-3">
            <label class="form-label">Estado</label>
            <select class="form-select" name="status">
              <option value="" <?= $status === '' ? 'selected' : '' ?>>Todos</option>
              <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pendiente</option>
              <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Aprobada</option>
            </select>
          </div>
          <div class="col-md-6 col-xl-3">
            <button class="btn btn-outline-primary">Filtrar</button>
            <a class="btn btn-outline-secondary" href="/admin/recipes">Limpiar</a>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <?php if (empty($recipes)): ?>
          <div class="text-muted">No se encontraron recetas con los filtros seleccionados.</div>
        <?php endif; ?>

        <div class="row g-3">
          <?php foreach ($recipes as $recipe): ?>
            <?php
              $modalId = 'modalRecipe' . (int)$recipe['id'];
              $copyModalId = 'modalRecipeCopy' . (int)$recipe['id'];
              $areaLabel = $recipe['area_type'] === 'cocina' ? 'Cocina' : 'Barra';
              $statusLabel = $recipe['status'] === 'approved' ? 'Aprobada' : 'Pendiente';
              $statusClass = $recipe['status'] === 'approved' ? 'success' : 'warning';
            ?>
            <div class="col-xl-6">
              <div class="border rounded p-3 h-100">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                  <div>
                    <h5 class="mb-1"><?= Helpers::e($recipe['title']) ?></h5>
                    <div class="text-muted small">
                      <?= Helpers::e($areaLabel) ?> - Registrado por <?= Helpers::e(trim($recipe['first_name'] . ' ' . $recipe['last_name'])) ?>
                    </div>
                  </div>
                  <span class="badge text-bg-<?= Helpers::e($statusClass) ?>"><?= Helpers::e($statusLabel) ?></span>
                </div>

                <div class="fw-semibold small mb-1">Ingredientes</div>
                <ul class="mb-3">
                  <?php foreach ($recipe['ingredients'] as $ingredient): ?>
                    <li><?= Helpers::e($ingredient) ?></li>
                  <?php endforeach; ?>
                </ul>

                <div class="fw-semibold small mb-1">Preparacion</div>
                <div class="mb-3" style="white-space: pre-line;"><?= Helpers::e($recipe['preparation']) ?></div>

                <div class="d-flex flex-wrap gap-2">
                  <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#<?= Helpers::e($modalId) ?>">Editar</button>
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#<?= Helpers::e($copyModalId) ?>">Copiar y editar</button>
                  <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#costRecipe<?= (int)$recipe['id'] ?>">Costeo</button>
                  <form method="POST" onsubmit="return confirm('Eliminar esta receta?');">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                  </form>
                </div>
              </div>
            </div>

            <?php
            require __DIR__ . '/partials/recipe_cost.php';
            $editing = true;
            $copying = false;
            require __DIR__ . '/recipe_form.php';

            $modalId = $copyModalId;
            $editing = false;
            $copying = true;
            $recipe['title'] = mb_substr($recipe['title'], 0, 172) . ' (copia)';
            $recipe['status'] = 'pending';
            require __DIR__ . '/recipe_form.php';
            ?>
          <?php endforeach; ?>
        </div>
      </div>
      <?= Pagination::render($recipesPaginationMeta) ?>
    </div>
  </div>
</div>

<?php
$modalId = 'modalRecipeNew';
$editing = false;
$copying = false;
$recipe = ['title' => '', 'area_type' => $areaType ?: 'cocina', 'ingredients' => [''], 'preparation' => '', 'status' => 'pending'];
require __DIR__ . '/recipe_form.php';
?>

<template id="new-ingredient-row">
  <div class="row g-2 align-items-end border-bottom pb-2" data-ingredient-row>
    <div class="col-12 small text-muted" hidden></div>
    <div class="col-12 col-lg-3 position-relative">
      <label class="d-block">Ingrediente
        <input class="form-control" type="search" placeholder="Buscar insumo…" autocomplete="off"
               role="combobox" aria-expanded="false" aria-autocomplete="list">
      </label>
      <div class="list-group position-absolute start-0 end-0 mx-1 shadow bg-white overflow-auto"
           style="max-height: 12rem; z-index: 10" role="listbox" hidden></div>
      <select hidden data-field="supply_id">
        <option value="">Selecciona un insumo</option>
        <?php foreach ($catalog['supplies'] as $supply): ?>
          <option value="<?= (int)$supply['id'] ?>" data-unit="<?= (int)$supply['unit_measure_id'] ?>"><?= Helpers::e($supply['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <label class="col-5 col-lg-2">Cantidad
      <input class="form-control" data-field="quantity" type="number" inputmode="decimal" min="0.0001" step="0.0001" max="9999999999.9999" placeholder="150">
    </label>
    <label class="col-7 col-lg-2">Unidad
      <select class="form-select" data-field="unit_measure_id">
        <option value="">Selecciona</option>
        <?php foreach ($catalog['units'] as $unit): ?>
          <option value="<?= (int)$unit['id'] ?>"><?= Helpers::e($unit['name'] . ($unit['abbreviation'] ? ' ('.$unit['abbreviation'].')' : '')) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="col-8 col-lg-3">Uso (opcional)
      <input class="form-control" type="text" data-field="usage_note" maxlength="255" placeholder="Ej. Para freír las papas">
    </label>
    <div class="col-4 col-lg-2"><button type="button" class="btn btn-outline-danger w-100 js-remove-ingredient">Quitar</button></div>
  </div>
</template>
<script>
  let ingredientIndex = 0;
  document.querySelectorAll('[data-recipe-cost]').forEach(modal => {
    const money = n => 'S/ ' + n.toFixed(2);
    const lines = [...modal.querySelectorAll('[data-cost-line]')];
    function calculate() {
      const read = field => field.value && field.validity.valid ? Number(field.value) : null;
      const costs = lines.map(line => line.dataset.costLine === '' ? read(line) : Number(line.dataset.costLine));
      const portions = read(modal.querySelector('[name=portions]'));
      const extra = modal.querySelector('[name=extra]');
      const extras = extra.value || extra.validity.badInput ? read(extra) : 0;
      const sale = read(modal.querySelector('[name=sale]'));
      const complete = costs.length && !costs.includes(null) && extras !== null;
      const total = complete ? costs.reduce((sum, n) => sum + n, extras) : null;
      const cost = complete && portions ? total / portions : null;
      const profit = sale && cost !== null ? sale - cost : null;
      modal.querySelector('[data-total]').textContent = complete ? money(total) : 'Pendiente';
      modal.querySelector('[data-portion]').textContent = cost === null ? '—' : money(cost);
      modal.querySelector('[data-profit]').textContent = profit === null ? '—' : money(profit);
      const margin = modal.querySelector('[data-margin]');
      margin.textContent = profit === null ? '—' : (profit / sale * 100).toFixed(2) + ' %';
      margin.classList.toggle('text-danger', profit < 0);
      margin.classList.toggle('text-success', profit > 0);
    }
    modal.addEventListener('input', calculate);
    modal.addEventListener('show.bs.modal', calculate);
  });
  const normalizeSupply = value => value.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  function setupSupplySearch(supply, legacy) {
    const search = supply.parentElement.querySelector('input');
    const list = supply.parentElement.querySelector('[role=listbox]');
    list.id = 'supply-options-' + ingredientIndex;
    search.setAttribute('aria-controls', list.id);
    search.value = supply.value ? supply.selectedOptions[0].text : '';
    if (legacy) search.placeholder = 'Conservar original o buscar…';
    const options = Array.from(supply.options).slice(legacy ? 0 : 1);
    let active = -1;
    function close() {
      list.hidden = true;
      search.setAttribute('aria-expanded', 'false');
      search.removeAttribute('aria-activedescendant');
    }
    function choose(option) {
      search.value = option.value ? option.text : '';
      search.setCustomValidity('');
      if (!option.value || supply.value !== option.value) {
        supply.value = option.value;
        supply.dispatchEvent(new Event('change'));
      }
      close();
    }
    function show() {
      const query = supply.value ? '' : normalizeSupply(search.value);
      list.replaceChildren();
      active = -1;
      search.removeAttribute('aria-activedescendant');
      for (const option of options) {
        if (!normalizeSupply(option.text).includes(query)) continue;
        const item = document.createElement('div');
        item.id = list.id + '-' + option.index;
        item.className = 'list-group-item list-group-item-action';
        item.style.cursor = 'pointer';
        item.setAttribute('role', 'option');
        item.textContent = option.text;
        item.addEventListener('mousedown', event => event.preventDefault());
        item.addEventListener('click', () => choose(option));
        list.append(item);
      }
      if (!list.children.length) list.textContent = 'Sin coincidencias';
      list.hidden = false;
      search.setAttribute('aria-expanded', 'true');
    }
    search.addEventListener('focus', () => { search.select(); show(); });
    search.addEventListener('click', show);
    search.addEventListener('blur', close);
    search.addEventListener('input', () => {
      if (supply.value) {
        supply.value = '';
        supply.dispatchEvent(new Event('change'));
      }
      search.setCustomValidity(search.value ? 'Selecciona un insumo de la lista.' : '');
      show();
    });
    search.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !list.hidden) {
        event.stopPropagation();
        event.preventDefault();
        close();
      }
      if (event.key === 'Enter' && !list.hidden) {
        event.preventDefault();
        if (active < 0 && supply.value) close();
        else list.children[active < 0 ? 0 : active]?.click();
      }
      if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
      event.preventDefault();
      if (list.hidden) show();
      const items = list.children;
      if (!items.length) return;
      items[active]?.classList.remove('active');
      active = event.key === 'ArrowDown' ? (active + 1) % items.length : (active <= 0 ? items.length : active) - 1;
      items[active].classList.add('active');
      search.setAttribute('aria-activedescendant', items[active].id);
      items[active].scrollIntoView({block:'nearest'});
    });
    return search;
  }
  function appendIngredient(list, item = {}) {
    const row = document.getElementById('new-ingredient-row').content.firstElementChild.cloneNode(true);
    const prefix = 'ingredients[' + ingredientIndex++ + ']';
    const fields = row.querySelectorAll('[data-field]');
    const [supply, quantity, unit] = fields;
    fields.forEach(field => {
      field.name = prefix + '[' + field.dataset.field + ']';
      field.value = item[field.dataset.field] ?? '';
    });
    if (quantity.value) quantity.value = String(Number(quantity.value));
    const legacy = item.ingredient && !item.supply_id;
    if (legacy) {
      const original = document.createElement('input');
      original.type = 'hidden';
      original.name = prefix + '[legacy]';
      original.value = item.ingredient;
      row.append(original);
      supply.options[0].textContent = 'Conservar texto original';
    }
    if (legacy || (item.supply_id && (!supply.value || !unit.value))) {
      const note = row.firstElementChild;
      note.hidden = false;
      note.textContent = (legacy ? 'Texto original: ' : 'Insumo o unidad inactivos. Revisa: ') + item.ingredient;
    }
    const search = setupSupplySearch(supply, legacy);
    function validateRow() {
      const required = !legacy || !!(supply.value || quantity.value || unit.value);
      search.required = quantity.required = unit.required = required;
    }
    supply.addEventListener('change', () => {
      unit.value = supply.selectedOptions[0]?.dataset.unit || '';
      if (legacy && !supply.value && !search.value) quantity.value = '';
      validateRow();
    });
    row.addEventListener('input', validateRow);
    validateRow();
    list.appendChild(row);
    return search;
  }
  document.addEventListener('show.bs.modal', event => {
    const list = event.target.querySelector('[data-ingredients]');
    if (!list || list.children.length) return;
    JSON.parse(list.dataset.ingredients).forEach(item => appendIngredient(list, item));
  });
  document.addEventListener('click', function (event) {
    const add = event.target.closest('.js-add-ingredient');
    if (add) {
      const list = document.getElementById(add.dataset.target);
      appendIngredient(list).focus();
      return;
    }

    const remove = event.target.closest('.js-remove-ingredient');
    if (remove) {
      const row = remove.closest('[data-ingredient-row]');
      const nextField = (row.nextElementSibling || row.previousElementSibling)?.querySelector('[role=combobox]');
      const addButton = row.closest('form').querySelector('.js-add-ingredient');
      row.remove();
      (nextField || addButton).focus();
    }
  });
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
