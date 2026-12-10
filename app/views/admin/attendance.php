<?php
require __DIR__ . '/../layouts/header.php';
Auth::requireRole('admin');
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/Pagination.php';
require_once __DIR__ . '/../../core/AttendanceLocation.php';
$locationReference = require __DIR__ . '/../../config/attendance_location.php';

$attendancePagination = Pagination::paginateArray($rows, 'attendance_page', 'attendance_per_page');
$rows = $attendancePagination['rows'];
$attendancePaginationMeta = $attendancePagination['meta'];
$attendanceHistory = Attendance::historyForItems(array_column($rows, 'id'));
?>
<div class="app-shell d-flex">
  <?php require __DIR__ . '/../layouts/sidebar_admin.php'; ?>

  <div class="content p-4">
    <div class="page-toolbar mb-3">
      <h3 class="mb-0">Asistencia</h3>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreateAttendance">+ Nuevo</button>
    </div>

    <?php if (!empty($msg)): ?>
      <div class="alert alert-<?= Helpers::e($msg['type']) ?>"><?= Helpers::e($msg['text']) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <form class="row g-2" method="GET">
          <div class="col-md-3">
            <input class="form-control" name="doc" placeholder="Documento" value="<?= Helpers::e($doc ?? '') ?>">
          </div>
          <div class="col-md-3">
            <input type="date" class="form-control" name="from" value="<?= Helpers::e($from ?? '') ?>">
          </div>
          <div class="col-md-3">
            <input type="date" class="form-control" name="to" value="<?= Helpers::e($to ?? '') ?>">
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary flex-grow-1">Filtrar</button>
            <a class="btn btn-outline-secondary" href="<?= Helpers::e(BASE_URL . '/admin/attendance') ?>">Limpiar</a>
          </div>
        </form>
      </div>
      <?= Pagination::render($attendancePaginationMeta) ?>
    </div>

    <div class="alert alert-info small">
      Referencia Terranova: <?= Helpers::e((string)$locationReference['latitude']) ?>, <?= Helpers::e((string)$locationReference['longitude']) ?>.
      Coincide si la ubicación está dentro de <?= (int)$locationReference['radius_meters'] ?> metros del punto de referencia.
      La distancia es aproximada y puede variar por la precisión del GPS.
    </div>
    <div class="card shadow-sm">
      <div class="card-body table-responsive">
        <table class="table table-sm align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Documento</th>
              <th>Trabajador</th>
              <th>Tipo</th>
              <th>Motivo</th>
              <th>Fecha/Hora</th>
              <th>Tardanza</th>
              <th>IP</th><th>Ubicación</th>
              <th style="width: 260px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <?php $location = AttendanceLocation::evaluate($r['latitude'] ?? null, $r['longitude'] ?? null, $locationReference); ?>
              <tr>
                <td><?= (int)$r['id'] ?></td>
                <td><?= Helpers::e($r['document_number']) ?></td>
                <td><?= Helpers::e($r['first_name'] . ' ' . $r['last_name']) ?></td>
                <td>
                  <span class="badge text-bg-<?= $r['mark_type'] === 'in' ? 'success' : 'secondary' ?>">
                    <?= $r['mark_type'] === 'in' ? 'Entrada' : 'Salida' ?>
                  </span>
                </td>
                <td><?= Helpers::e(Attendance::MANUAL_REASONS[$r['reason'] ?? ''] ?? '-') ?></td>
                <td><?= Helpers::e(Helpers::formatDateTime($r['marked_at'])) ?></td>
                <td><?= (int)$r['minutes_late'] ?> min</td>
                <td><?= Helpers::e($r['ip_address'] ?? '-') ?></td>
                <td><?php require __DIR__ . '/attendance_location.php'; ?></td>
                <td class="d-flex flex-wrap gap-2">
                  <button class="btn btn-sm btn-outline-secondary"
                          data-bs-toggle="modal"
                          data-bs-target="#modalEditAttendance<?= (int)$r['id'] ?>">Editar</button>

                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAttendanceHistory<?= (int)$r['id'] ?>">Historial</button>
                  <form method="POST" onsubmit="return confirm('Eliminar asistencia?');">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                  </form>
                </td>
              </tr>

              <div class="modal fade" id="modalEditAttendance<?= (int)$r['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form method="POST">
                      <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">

                      <div class="modal-header">
                        <h5 class="modal-title">Editar asistencia</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>

                      <div class="modal-body">
                        <div class="row g-2">
                          <div class="col-md-12">
                            <label class="form-label">Trabajador</label>
                            <select class="form-select" name="user_id" required>
                              <option value="">Selecciona trabajador</option>
                              <?php foreach ($workers as $w): ?>
                                <option value="<?= (int)$w['id'] ?>" <?= ((int)$r['user_id'] === (int)$w['id']) ? 'selected' : '' ?>>
                                  <?= Helpers::e($w['document_number'] . ' - ' . $w['first_name'] . ' ' . $w['last_name']) ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Tipo</label>
                            <select class="form-select" name="mark_type" required>
                              <option value="in" <?= $r['mark_type'] === 'in' ? 'selected' : '' ?>>Entrada</option>
                              <option value="out" <?= $r['mark_type'] === 'out' ? 'selected' : '' ?>>Salida</option>
                            </select>
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Fecha y hora</label>
                            <input type="datetime-local" step="1" class="form-control" name="marked_at" value="<?= Helpers::e(date('Y-m-d\TH:i:s', strtotime($r['marked_at']))) ?>" required>
                          </div>
                          <div class="col-md-12">
                            <label class="form-label" for="attendance-reason-<?= (int)$r['id'] ?>">Motivo</label>
                            <select class="form-select" id="attendance-reason-<?= (int)$r['id'] ?>" name="reason" required>
                              <option value="">Selecciona motivo</option>
                              <?php foreach (Attendance::MANUAL_REASONS as $value => $label): ?>
                                <option value="<?= Helpers::e($value) ?>" <?= ($r['reason'] ?? null) === $value ? 'selected' : '' ?>><?= Helpers::e($label) ?></option>
                              <?php endforeach; ?>
                            </select>
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">IP</label>
                            <input class="form-control" name="ip_address" value="<?= Helpers::e($r['ip_address'] ?? '') ?>">
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">User agent</label>
                            <input class="form-control" name="user_agent" value="<?= Helpers::e($r['user_agent'] ?? '') ?>">
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Latitud</label>
                            <input type="number" step="any" min="-90" max="90" class="form-control" name="latitude" value="<?= Helpers::e($r['latitude'] ?? '') ?>">
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Longitud</label>
                            <input type="number" step="any" min="-180" max="180" class="form-control" name="longitude" value="<?= Helpers::e($r['longitude'] ?? '') ?>">
                          </div>
                          <div class="col-12 border-top pt-2 mt-3">
                            <div class="small text-muted mb-1">Ubicación guardada · radio de <?= (int)$locationReference['radius_meters'] ?> m. Si cambias las coordenadas, guarda para actualizar la comparación.</div>
                            <?php require __DIR__ . '/attendance_location.php'; ?>
                          </div>
                        </div>
                      </div>

                      <div class="modal-footer">
                        <button class="btn btn-primary">Guardar</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
              <tr><td colspan="10" class="text-muted">Sin registros para los filtros</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="modal fade" id="modalCreateAttendance" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <form method="POST">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
            <input type="hidden" name="action" value="create">

            <div class="modal-header">
              <h5 class="modal-title">Nueva asistencia</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
              <div class="row g-2">
                <div class="col-md-12">
                  <label class="form-label">Trabajador</label>
                  <select class="form-select" name="user_id" required>
                    <option value="">Selecciona trabajador</option>
                    <?php foreach ($workers as $w): ?>
                      <option value="<?= (int)$w['id'] ?>">
                        <?= Helpers::e($w['document_number'] . ' - ' . $w['first_name'] . ' ' . $w['last_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Tipo</label>
                  <select class="form-select" name="mark_type" required>
                    <option value="in">Entrada</option>
                    <option value="out">Salida</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Fecha y hora</label>
                  <input type="datetime-local" class="form-control" name="marked_at" value="<?= Helpers::e(date('Y-m-d\TH:i')) ?>" required>
                </div>
                <div class="col-md-12">
                  <label class="form-label" for="attendance-reason">Motivo</label>
                  <select class="form-select" id="attendance-reason" name="reason" required>
                    <option value="">Selecciona motivo</option>
                    <?php foreach (Attendance::MANUAL_REASONS as $value => $label): ?>
                      <option value="<?= Helpers::e($value) ?>"><?= Helpers::e($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">IP</label>
                  <input class="form-control" name="ip_address">
                </div>
                <div class="col-md-6">
                  <label class="form-label">User agent</label>
                  <input class="form-control" name="user_agent">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Latitud</label>
                  <input type="number" step="any" min="-90" max="90" class="form-control" name="latitude">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Longitud</label>
                  <input type="number" step="any" min="-180" max="180" class="form-control" name="longitude">
                </div>
              </div>
            </div>

            <div class="modal-footer">
              <button class="btn btn-primary">Crear</button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </div>
</div>
<?php
$historyLabels = ['user_id' => 'Trabajador', 'mark_type' => 'Tipo', 'marked_at' => 'Fecha / Hora', 'minutes_late' => 'Tardanza (min)', 'latitude' => 'Latitud', 'longitude' => 'Longitud', 'ip_address' => 'IP', 'user_agent' => 'User agent', 'reason' => 'Motivo'];
$historyValue = static function (string $field, $value): string {
  if ($value === null || $value === '') return 'Sin dato';
  if ($field === 'mark_type') return $value === 'in' ? 'Entrada' : 'Salida';
  if ($field === 'marked_at') return date('d/m/Y H:i:s', strtotime($value));
  if ($field === 'reason') return Attendance::MANUAL_REASONS[$value] ?? (string)$value;
  return (string)$value;
};
foreach ($rows as $attendanceRow):
?>
<div class="modal fade" id="modalAttendanceHistory<?= (int)$attendanceRow['id'] ?>" tabindex="-1" aria-labelledby="attendanceHistoryTitle<?= (int)$attendanceRow['id'] ?>" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="attendanceHistoryTitle<?= (int)$attendanceRow['id'] ?>">Historial de asistencia #<?= (int)$attendanceRow['id'] ?></h5>
          <div class="text-muted small"><?= Helpers::e($attendanceRow['first_name'] . ' ' . $attendanceRow['last_name']) ?></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <?php $edits = $attendanceHistory[(int)$attendanceRow['id']] ?? []; ?>
        <?php if (!$edits): ?>
          <p class="text-muted mb-0">Sin ediciones registradas. El historial guarda los cambios realizados a partir de la activación de esta función.</p>
        <?php endif; ?>
        <?php foreach ($edits as $edit): ?>
          <div class="border rounded p-3 mb-3">
            <div class="fw-semibold"><?= Helpers::e($edit['actor_name']) ?></div>
            <div class="text-muted small mb-2"><?= Helpers::e(date('d/m/Y H:i:s', strtotime($edit['created_at']))) ?></div>
            <div class="table-responsive">
              <table class="table table-sm mb-0" style="overflow-wrap:anywhere">
                <thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead>
                <tbody>
                  <?php foreach (json_decode($edit['changes_json'], true) ?? [] as $field => $change): ?>
                    <tr>
                      <td><?= Helpers::e($historyLabels[$field] ?? $field) ?></td>
                      <td><?= Helpers::e($historyValue($field, $change['before'])) ?></td>
                      <td><?= Helpers::e($historyValue($field, $change['after'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button></div>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
