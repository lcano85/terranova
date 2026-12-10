<?php
require __DIR__ . '/../layouts/header.php';

$monthValue = $monthStart->format('Y-m');
$workerName = $selected ? trim($selected['first_name'] . ' ' . $selected['last_name']) : '';
?>

<div class="app-shell d-flex">
  <?php require __DIR__ . '/../layouts/sidebar_admin.php'; ?>
  <main class="content p-4">
    <h1 class="h3 mb-3">Asistencia por empleado</h1>
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <form method="get" action="<?= Helpers::e(BASE_URL . '/admin/attendance-calendar') ?>" class="row g-3 align-items-end">
          <div class="col-md">
            <label for="attendance-worker" class="form-label">Empleado</label>
            <select id="attendance-worker" name="worker_id" class="form-select" required>
              <option value="">Seleccionar empleado activo</option>
              <?php foreach ($workers as $worker): ?>
                <option value="<?= (int)$worker['id'] ?>" <?= $selected && (int)$selected['id'] === (int)$worker['id'] ? 'selected' : '' ?>>
                  <?= Helpers::e(trim($worker['first_name'] . ' ' . $worker['last_name']) . ' · ' . $worker['document_number']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label for="attendance-month" class="form-label">Mes</label>
            <input id="attendance-month" name="month" type="month" class="form-control" value="<?= Helpers::e($monthValue) ?>" required>
          </div>
          <div class="col-12 col-md-auto d-grid">
            <button class="btn btn-primary" type="submit">Consultar asistencia</button>
          </div>
        </form>
      </div>
    </div>

    <?php if ($error): ?>
      <p class="alert alert-warning" role="alert"><?= Helpers::e($error) ?></p>
    <?php elseif (!$selected): ?>
      <p class="text-muted">Selecciona un empleado activo y un mes para ver sus marcaciones.</p>
    <?php else: ?>
      <?php require __DIR__ . '/../layouts/attendance_month.php'; ?>
    <?php endif; ?>
  </main>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
