<div class="modal fade" id="<?= Helpers::e($modalId) ?>" tabindex="-1" aria-labelledby="<?= Helpers::e($modalId) ?>Title">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content" method="POST">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
      <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
      <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>"><?php endif; ?>

      <div class="modal-header">
        <h5 class="modal-title" id="<?= Helpers::e($modalId) ?>Title"><?= $editing ? 'Editar receta' : ($copying ? 'Copiar y editar receta' : 'Nueva receta') ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>

      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">Título del producto</label>
            <input class="form-control" name="title" value="<?= Helpers::e($recipe['title']) ?>" required maxlength="180">
          </div>
          <div class="col-md-4">
            <label class="form-label">Área</label>
            <select class="form-select" name="area_type" required>
              <option value="cocina" <?= $recipe['area_type'] === 'cocina' ? 'selected' : '' ?>>Cocina</option>
              <option value="barra" <?= $recipe['area_type'] === 'barra' ? 'selected' : '' ?>>Barra</option>
            </select>
          </div>

          <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <label class="form-label mb-0">Ingredientes</label>
              <button type="button" class="btn btn-sm btn-outline-primary js-add-ingredient" data-target="ingredients<?= Helpers::e($modalId) ?>">+ Agregar ingrediente</button>
            </div>
            <div id="ingredients<?= Helpers::e($modalId) ?>" class="d-flex flex-column gap-2">
              <?php foreach ($recipe['ingredients'] as $ingredient): ?>
                <div class="input-group" data-ingredient-row>
                  <input class="form-control" name="ingredients[]" value="<?= Helpers::e($ingredient) ?>" aria-label="Ingrediente" placeholder="Ingrediente">
                  <button type="button" class="btn btn-outline-danger js-remove-ingredient" aria-label="Quitar ingrediente">Quitar</button>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="col-md-12">
            <label class="form-label">Preparación</label>
            <textarea class="form-control" name="preparation" rows="6" required><?= Helpers::e($recipe['preparation']) ?></textarea>
          </div>

          <div class="col-md-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="approved" id="approved<?= Helpers::e($modalId) ?>" <?= $recipe['status'] === 'approved' ? 'checked' : '' ?>>
              <label class="form-check-label" for="approved<?= Helpers::e($modalId) ?>">Aprobada y visible para trabajadores</label>
            </div>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button class="btn btn-primary"><?= $editing ? 'Guardar cambios' : ($copying ? 'Guardar copia' : 'Crear receta') ?></button>
      </div>
    </form>
  </div>
</div>
