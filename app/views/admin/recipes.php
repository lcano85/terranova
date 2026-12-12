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
          <div class="col-md-4">
            <label class="form-label">Area</label>
            <select class="form-select" name="area_type">
              <option value="" <?= $areaType === '' ? 'selected' : '' ?>>Todas</option>
              <option value="cocina" <?= $areaType === 'cocina' ? 'selected' : '' ?>>Cocina</option>
              <option value="barra" <?= $areaType === 'barra' ? 'selected' : '' ?>>Barra</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Estado</label>
            <select class="form-select" name="status">
              <option value="" <?= $status === '' ? 'selected' : '' ?>>Todos</option>
              <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pendiente</option>
              <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Aprobada</option>
            </select>
          </div>
          <div class="col-md-4">
            <button class="btn btn-outline-primary">Filtrar</button>
            <a class="btn btn-outline-secondary" href="/admin/recipes">Limpiar</a>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <?php if (empty($recipes)): ?>
          <div class="text-muted">No hay recetas registradas.</div>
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
  <div class="input-group" data-ingredient-row>
    <input class="form-control" name="ingredients[]" aria-label="Ingrediente" placeholder="Nuevo ingrediente">
    <button type="button" class="btn btn-outline-danger js-remove-ingredient" aria-label="Quitar ingrediente">Quitar</button>
  </div>
</template>
<script>
  document.addEventListener('click', function (event) {
    const add = event.target.closest('.js-add-ingredient');
    if (add) {
      const list = document.getElementById(add.dataset.target);
      const row = document.getElementById('new-ingredient-row').content.firstElementChild.cloneNode(true);
      list.appendChild(row);
      row.querySelector('input').focus();
      return;
    }

    const remove = event.target.closest('.js-remove-ingredient');
    if (remove) {
      const row = remove.closest('[data-ingredient-row]');
      const nextField = (row.nextElementSibling || row.previousElementSibling)?.querySelector('input');
      const addButton = row.closest('form').querySelector('.js-add-ingredient');
      row.remove();
      (nextField || addButton).focus();
    }
  });
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
