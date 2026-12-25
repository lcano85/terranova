<?php
require __DIR__ . '/../layouts/header.php';
$date = $day->format('Y-m-d');
$marks = $state['marks'];
$night = $state['boundary'] > $day;
$old = static fn(string $key) => is_string($_POST[$key] ?? null) ? Helpers::e($_POST[$key]) : '';
?>
<div class="app-shell d-flex">
  <?php require __DIR__ . '/../layouts/sidebar_worker.php'; ?>
  <main class="content p-3 p-md-4">
    <h3>Regularizar asistencia</h3>
    <p class="text-muted">Completa las marcaciones que olvidaste. Las horas se muestran en horario de Lima.</p>
    <div style="max-width: 820px">
      <?php if ($error): ?>
        <div class="alert alert-danger" role="alert"><?= Helpers::e($error) ?></div>
      <?php elseif ($saved === $date): ?>
        <div class="alert alert-success" role="status">Se guardó tu regularización del <?= $day->format('d/m/Y') ?>.</div>
      <?php endif; ?>
      <form class="card shadow-sm mb-3" method="get">
        <div class="card-body d-flex flex-wrap align-items-end gap-3">
          <div>
            <label class="form-label" for="day">Fecha de inicio de la jornada</label>
            <input class="form-control" type="date" id="day" name="day" required value="<?= $date ?>" max="<?= $today->format('Y-m-d') ?>">
          </div>
          <button class="btn btn-outline-primary">Consultar jornada</button>
        </div>
      </form>
      <form class="card shadow-sm" method="post" action="/worker/regularize-attendance" id="regularization">
        <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
        <input type="hidden" name="day" value="<?= $date ?>">
        <div class="card-body p-md-4">
          <h4 class="h5">Jornada del <?= $day->format('d/m/Y') ?></h4>
          <?php if ($state['worker']['start_time']): ?>
            <p class="text-muted">Turno asignado de <?= substr($state['worker']['start_time'],0,5) ?> a <?= substr($state['worker']['end_time'],0,5) ?><?= $night ? ' del día siguiente' : '' ?></p>
          <?php endif; ?>
          <div class="row g-3 mb-3">
            <?php foreach (['in'=>'Entrada', 'out'=>'Salida'] as $type=>$label): ?>
              <div class="col-sm-6">
                <?php if ($marks[$type]): ?>
                  <div class="form-label"><?= $label ?> <span class="badge text-bg-success">Registrada</span></div>
                  <?php foreach ($marks[$type] as $stamp): ?>
                    <div class="fw-semibold"><?= Helpers::e(Helpers::formatDateTime($stamp)) ?></div>
                  <?php endforeach; ?>
                <?php else: ?>
                  <label for="mark-<?= $type ?>" class="form-label"><?= $label ?> pendiente</label>
                  <input class="form-control" id="mark-<?= $type ?>" type="time" name="<?= $type ?>" value="<?= $old($type) ?>" <?= $marks['in'] || $marks['out'] ? 'required' : '' ?>>
                  <?php if ($type === 'out' && $night): ?>
                    <div class="form-text" id="exit-date" aria-live="polite"
                         data-cutoff="<?= $state['boundary']->format('H:i:s') ?>"
                         data-today="<?= $day->format('d/m/Y') ?>"
                         data-tomorrow="<?= $day->modify('+1 day')->format('d/m/Y') ?>">
                      Las salidas de madrugada se registran automáticamente al día siguiente.
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (!$marks['in'] || !$marks['out']): ?>
            <?php if (!$marks['in'] && !$marks['out']): ?>
              <p class="text-muted small">Puedes registrar una hora o completar ambas a la vez.</p>
            <?php endif; ?>
            <label class="form-label" for="reason">Motivo</label>
            <select class="form-select mb-3" id="reason" name="reason" required>
              <option value="">Selecciona un motivo</option>
              <?php foreach (Attendance::MANUAL_REASONS as $key=>$text): ?>
                <option value="<?= $key ?>" <?= $old('reason') === $key ? 'selected' : '' ?>><?= Helpers::e($text) ?></option>
              <?php endforeach; ?>
            </select>
            <p>Revisa las horas antes de guardar. La asistencia se registra directamente y solo administración podrá corregirla.</p>
            <button class="btn btn-primary">Guardar regularización</button>
          <?php else: ?>
            <p class="text-success mb-0">La jornada ya tiene entrada y salida.</p>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </main>
</div>
<script>
document.getElementById('day').addEventListener('input', function () {
  document.getElementById('regularization').hidden = this.value !== this.defaultValue;
});
const exitHint = document.getElementById('exit-date');
if (exitHint) {
  const exitTime = document.getElementById('mark-out');
  const help = exitHint.textContent;
  const showExitDate = () => {
    const { cutoff, today, tomorrow } = exitHint.dataset;
    const date = exitTime.value + ':00' < cutoff ? tomorrow : today;
    exitHint.textContent = exitTime.value ? 'Fecha de salida: ' + date : help;
  };
  exitTime.addEventListener('input', showExitDate);
  showExitDate();
}
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
