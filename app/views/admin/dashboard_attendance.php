<section aria-labelledby="dashboard-attendance-heading">
  <h4 id="dashboard-attendance-heading" class="h5 mb-3">Calendario de asistencia</h4>
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <form method="get" action="<?= Helpers::e(BASE_URL . '/admin') ?>" class="row g-3 align-items-end">
        <div class="col-md">
          <label for="dashboard-attendance-worker" class="form-label">Trabajador activo</label>
          <select id="dashboard-attendance-worker" name="worker_id" class="form-select" required>
            <option value="">Seleccionar trabajador</option>
            <?php foreach ($workers as $worker): ?>
              <option value="<?= (int)$worker['id'] ?>"<?= $selected && (int)$selected['id'] === (int)$worker['id'] ? ' selected' : '' ?>>
                <?= Helpers::e(trim($worker['first_name'] . ' ' . $worker['last_name']) . ' · ' . $worker['document_number']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-auto">
          <label for="dashboard-attendance-month" class="form-label">Mes</label>
          <input id="dashboard-attendance-month" name="month" type="month" class="form-control"
                 value="<?= Helpers::e($monthStart->format('Y-m')) ?>" required>
        </div>
        <div class="col-12 col-md-auto d-grid"><button class="btn btn-primary" type="submit">Consultar</button></div>
      </form>
    </div>
  </div>
  <?php if ($error): ?>
    <p class="alert alert-warning" role="alert"><?= Helpers::e($error) ?></p>
  <?php elseif (!$selected): ?>
    <p class="text-muted">Selecciona un trabajador activo para ver sus marcaciones.</p>
  <?php else: ?>
    <p class="small text-muted">Los días pasados sin marcaciones aparecen en rojo.</p>
    <?php
    $workerName = trim($selected['first_name'] . ' ' . $selected['last_name']);
    $highlightMissingDays = true;
    require __DIR__ . '/../layouts/attendance_month.php';
    ?>
  <?php endif; ?>
</section>
