<fieldset class="mb-3 border-top pt-3">
  <legend class="fs-6 fw-semibold">Costeo del recetario</legend>
  <div class="row g-2 align-items-end">
    <label class="col-sm-5">Cantidad de costeo
      <input class="form-control mt-2" type="number" name="cost_quantity" min="0.0001"
             step="0.0001" max="9999999999.9999" placeholder="Ej. 800"
             value="<?= Helpers::e((string)($costSupply['cost_quantity'] ?? '')) ?>">
    </label>
    <label class="col-sm-7">Unidad de precio de costeo
      <select class="form-select mt-2" name="cost_unit_id">
        <option value="">Selecciona unidad</option>
        <?php foreach ($unitMeasures as $costUnit): ?>
          <option value="<?= (int)$costUnit['id'] ?>" <?= (int)($costSupply['cost_unit_id'] ?? 0) === (int)$costUnit['id'] ? 'selected' : '' ?>>
            <?= Helpers::e($costUnit['name'] . ($costUnit['abbreviation'] ? ' (' . $costUnit['abbreviation'] . ')' : '')) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <div class="form-text">Indica cuánto rinde la compra por el precio de referencia. Si una pechuga rinde 800 g, ingresa 800 y elige Gramo. Deja ambos campos vacíos para usar la cantidad y unidad de compra.</div>
</fieldset>
