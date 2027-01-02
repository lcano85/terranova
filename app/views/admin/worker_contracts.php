<?php
$histories = WorkerContract::history(array_column($workers, 'id'));
foreach ($workers as $worker):
  $id = (int)$worker['id'];
  $history = $histories[$id] ?? [];
  $next = $history ? (new DateTimeImmutable($history[0]['end_date']))->modify('+1 day')->format('Y-m-d') : date('Y-01-01');
  $year = (int)substr($next, 0, 4);
  $years = [$year, $year + 1, (int)date('Y')];
  foreach ($history as $item) {
    $years = array_merge($years, range((int)substr($item['start_date'], 0, 4), (int)substr($item['end_date'], 0, 4)));
  }
  $years = array_unique($years);
  sort($years);
?>
<div class="modal fade contract-modal" id="contract<?= $id ?>" tabindex="-1" aria-labelledby="titleContract<?= $id ?>">
  <div class="modal-dialog modal-dialog-scrollable">
    <form method="post" class="modal-content">
      <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
      <input type="hidden" name="action" value="contract">
      <input type="hidden" name="id" value="<?= $id ?>">
      <div class="modal-header">
        <h5 class="modal-title" id="titleContract<?= $id ?>">Contrato · <?= Helpers::e($worker['first_name'].' '.$worker['last_name']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <?php if ($contractId === $id && $msg): ?>
          <div class="alert alert-<?= Helpers::e($msg['type']) ?>"><?= Helpers::e($msg['text']) ?></div>
        <?php endif; ?>
        <div class="d-flex gap-2 align-items-center mb-3">
          <label for="year<?= $id ?>">Año</label>
          <select id="year<?= $id ?>" class="form-select w-auto">
            <?php foreach ($years as $y): ?>
              <option <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" class="btn btn-outline-primary btn-sm" data-year>+ Año siguiente</button>
        </div>
        <div class="row g-2">
          <label class="col-sm-6">Fecha de inicio
            <input class="form-control" type="date" name="start_date" value="<?= Helpers::e($next) ?>" required>
          </label>
          <label class="col-sm-6">Fecha de fin
            <input class="form-control" type="date" name="end_date" required>
          </label>
        </div>
        <p class="form-text">Se sugieren seis meses. Puedes ajustar la fecha de fin.</p>
        <h6 class="mt-4">Historial de contratos</h6>
        <table class="table table-sm mb-0">
          <thead><tr><th>Inicio</th><th>Fin</th><th>Estado</th></tr></thead>
          <tbody>
          <?php foreach ($history as $item): ?>
            <tr data-start="<?= Helpers::e($item['start_date']) ?>" data-end="<?= Helpers::e($item['end_date']) ?>">
              <td><?= Helpers::formatDate($item['start_date']) ?></td>
              <td><?= Helpers::formatDate($item['end_date']) ?></td>
              <td><?= $item['start_date'] > date('Y-m-d') ? 'Programado' : ($item['end_date'] < date('Y-m-d') ? 'Finalizado' : 'Vigente') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <p class="text-muted small mt-2" data-empty>Sin contratos para este año.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
        <button class="btn btn-primary">Guardar contrato</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>
<script>
function contractEnd(value) {
  const date = new Date(value + 'T00:00:00Z');
  const month = date.getUTCMonth() + 6;
  const last = new Date(Date.UTC(date.getUTCFullYear(), month + 1, 0));
  date.setUTCMonth(month, Math.min(date.getUTCDate() - 1, last.getUTCDate()));
  return date.toISOString().slice(0, 10);
}
document.querySelectorAll('.contract-modal').forEach(modal => {
  const year = modal.querySelector('select');
  const {start_date: start, end_date: end} = modal.querySelector('form').elements;
  const rows = [...modal.querySelectorAll('[data-start]')];
  function selectYear(y) {
    if (![...year.options].some(option => option.value === y)) year.add(new Option(y, y));
    year.value = y;
    rows.forEach(row => {
      row.hidden = row.dataset.start > y + '-12-31' || row.dataset.end < y + '-01-01';
    });
    modal.querySelector('[data-empty]').hidden = rows.some(row => !row.hidden);
  }
  function updateDates() {
    if (!start.value) return;
    selectYear(start.value.slice(0, 4));
    end.min = start.value;
    end.value = contractEnd(start.value);
  }
  year.onchange = () => {
    const y = year.value;
    selectYear(y);
    const latest = rows.find(row => !row.hidden);
    start.value = y + '-01-01';
    if (latest) {
      const next = new Date(latest.dataset.end + 'T00:00:00Z');
      next.setUTCDate(next.getUTCDate() + 1);
      const iso = next.toISOString().slice(0, 10);
      start.value = iso.startsWith(y) ? iso : '';
    }
    end.value = end.min = '';
    updateDates();
  };
  modal.querySelector('[data-year]').onclick = () => {
    selectYear(String(Number(year.value) + 1));
    year.onchange();
  };
  start.onchange = updateDates;
  updateDates();
});
window.addEventListener('load', () => {
  const modal = document.getElementById('contract<?= (int)$contractId ?>');
  if (!modal) return;
  const savedYear = <?= (int)$contractYear ?>;
  if (savedYear) {
    const year = modal.querySelector('select');
    year.value = String(savedYear);
    year.onchange();
  }
  bootstrap.Modal.getOrCreateInstance(modal).show();
});
</script>
