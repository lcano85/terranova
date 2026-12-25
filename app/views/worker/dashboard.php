<?php
require __DIR__ . '/../layouts/header.php';
Auth::requireRole('worker');
?>
<div class="app-shell d-flex">
  <?php require __DIR__ . '/../layouts/sidebar_worker.php'; ?>

  <div class="content p-4">
    <h3 class="mb-3">Mi dashboard</h3>

    <div class="card shadow-sm mb-3" style="max-width: 900px;">
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <div class="text-muted small">Trabajador</div>
            <div class="fw-semibold"><?= Helpers::e(($user['first_name'] ?? '').' '.($user['last_name'] ?? '')) ?></div>
          </div>
          <div class="col-md-6">
            <div class="text-muted small">Documento</div>
            <div class="fw-semibold"><?= Helpers::e(($user['document_type'] ?? '').' '.($user['document_number'] ?? '')) ?></div>
          </div>
        </div>

        <div class="mt-3 d-flex gap-2 flex-wrap">
          <a class="btn btn-outline-secondary" href="/worker/inventory">Mi inventario</a>
          <a class="btn btn-outline-primary" href="/worker/attendance">Ver mi asistencia</a>
          <?php if (Security::hasPermission((int)$user['id'], 'worker.regularize_attendance')): ?>
            <a class="btn btn-primary" href="/worker/regularize-attendance">Regularizar asistencia</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h5 mb-3">Mi calendario de asistencia</h2>
        <form method="get" action="<?= Helpers::e(BASE_URL . '/worker') ?>" class="row g-2 align-items-end mb-4">
          <div class="col-sm-auto">
            <label for="worker-attendance-month" class="form-label">Mes</label>
            <input id="worker-attendance-month" class="form-control" type="month" name="month" value="<?= Helpers::e($monthStart->format('Y-m')) ?>" required>
          </div>
          <div class="col-sm-auto d-grid">
            <button class="btn btn-primary" type="submit">Consultar</button>
          </div>
        </form>

        <?php if ($error): ?>
          <p class="alert alert-warning mb-0" role="alert"><?= Helpers::e($error) ?></p>
        <?php else: ?>
          <?php $workerName = ''; ?>
          <?php require __DIR__ . '/../layouts/attendance_month.php'; ?>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
