<?php $costId = 'costRecipe' . (int)$recipe['id']; ?>
<div class="modal fade" tabindex="-1" id="<?= $costId ?>" data-recipe-cost aria-labelledby="<?= $costId ?>Title">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <?php
      $manualCosts = json_decode($recipe['manual_costs'] ?? '[]', true);
      $costKeys = Recipe::costKeys($recipe['ingredientRows']);
    ?>
    <form method="post" class="modal-content">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
      <input type="hidden" name="action" value="save_cost">
      <input type="hidden" name="id" value="<?= (int)$recipe['id'] ?>">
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
                    <input class="form-control form-control-sm text-end" style="min-width:7rem" type="number" min="0" step="0.0001" max="9999999999.9999"
                           name="manual[<?= $costKeys[$i] ?>]" value="<?= Helpers::e($manualCosts[$costKeys[$i]] ?? '') ?>"
                           data-cost-line placeholder="Costo manual" aria-label="Costo en soles de <?= Helpers::e($recipe['ingredients'][$i]) ?>">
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
            <input class="form-control" type="number" name="portions" min="1" max="2147483647" step="1" value="<?= (int)($recipe['portions'] ?? 1) ?>" required>
          </label>
          <label class="col-sm-4">Otros costos (S/)
            <input class="form-control" type="number" name="extra" min="0" max="9999999999.99" step="0.01" placeholder="0.00" value="<?= Helpers::e((string)($recipe['extra'] ?? '')) ?>">
            <small class="text-muted">Gas, mano de obra o envases de toda la receta.</small>
          </label>
          <label class="col-sm-5">Precio de carta por porción (S/)
            <input class="form-control" type="number" name="sale" min="0.01" max="9999999999.99" step="0.01" placeholder="Precio de venta" value="<?= Helpers::e((string)($recipe['sale'] ?? '')) ?>">
            <small class="text-muted">Es el precio de venta en salón y la base para calcular los precios de delivery.</small>
          </label>
        </div>
        <div class="row g-3 bg-light rounded p-2 mt-2 mx-0" aria-live="polite">
          <div class="col-6 col-md-3">Costo total<strong class="d-block" data-total></strong></div>
          <div class="col-6 col-md-3">Costo por porción<strong class="d-block" data-portion></strong></div>
          <div class="col-6 col-md-3">Ganancia por porción<strong class="d-block" data-profit></strong></div>
          <div class="col-6 col-md-3">Margen sobre venta<strong class="d-block" data-margin></strong></div>
        </div>
        <p class="small text-muted mt-3 mb-0">Puedes guardar aunque falten costos. El margen se calcula al completar los importes y el precio de venta. Los costos automáticos usan los precios actuales de Insumos.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button type="submit" class="btn btn-primary">Guardar costeo</button>
      </div>
    </form>
  </div>
</div>
