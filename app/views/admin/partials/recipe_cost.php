<?php $costId = 'costRecipe' . (int)$recipe['id']; ?>
<div class="modal fade" tabindex="-1" id="<?= $costId ?>" data-recipe-cost aria-labelledby="<?= $costId ?>Title">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="<?= $costId ?>Title">Costeo · <?= Helpers::e($recipe['title']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive">
          <table class="table align-middle">
            <thead><tr><th>Ingrediente y cantidad</th><th>Base de costeo</th><th class="text-end">Costo (S/)</th></tr></thead>
            <tbody>
            <?php foreach ($recipe['ingredientRows'] as $i => $line):
              [$amount, $detail] = Recipe::ingredientCost($line, $references[$line['supply_id']] ?? null, $costUnits[$line['unit_measure_id']] ?? null);
            ?>
              <tr>
                <td><?= Helpers::e($recipe['ingredients'][$i]) ?></td>
                <td class="small <?= $amount === null ? 'text-danger' : 'text-muted' ?>"><?= Helpers::e($detail) ?></td>
                <td class="text-end">
                  <?php if ($amount === null): ?>
                    <input class="form-control form-control-sm text-end" style="min-width:7rem" type="number" min="0" step="any"
                           data-cost-line required placeholder="Costo manual" aria-label="Costo en soles de <?= Helpers::e($recipe['ingredients'][$i]) ?>">
                  <?php else: ?>
                    <span data-cost-line="<?= $amount ?>"><?= number_format($amount, 4) ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="row g-3">
          <label class="col-sm-3">Porciones
            <input class="form-control" type="number" name="portions" min="1" step="1" value="1" required>
          </label>
          <label class="col-sm-4">Otros costos (S/)
            <input class="form-control" type="number" name="extra" min="0" step="0.01" placeholder="0.00">
            <small class="text-muted">Gas, mano de obra o envases de toda la receta.</small>
          </label>
          <label class="col-sm-5">Venta por porción (S/)
            <input class="form-control" type="number" name="sale" min="0.01" step="0.01" placeholder="Precio de venta" required>
          </label>
        </div>
        <div class="row g-3 bg-light rounded p-2 mt-2 mx-0" aria-live="polite">
          <div class="col-6 col-md-3">Costo total<strong class="d-block" data-total></strong></div>
          <div class="col-6 col-md-3">Costo por porción<strong class="d-block" data-portion></strong></div>
          <div class="col-6 col-md-3">Ganancia por porción<strong class="d-block" data-profit></strong></div>
          <div class="col-6 col-md-3">Margen sobre venta<strong class="d-block" data-margin></strong></div>
        </div>
        <p class="small text-muted mt-3 mb-0">Si falta un costo, ingresa el importe de la cantidad usada. Esta simulación solo incluye los costos indicados y se pierde al recargar la página.</p>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button></div>
    </div>
  </div>
</div>
