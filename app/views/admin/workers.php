<?php
require __DIR__ . '/../layouts/header.php';
Auth::requireRole('admin');
require_once __DIR__ . '/../../core/Csrf.php';
require_once __DIR__ . '/../../core/Pagination.php';

$groups = ['active' => [], 'inactive' => []];
foreach ($workers as $worker) {
  $groups[(int)($worker['is_active'] ?? 1) === 1 ? 'active' : 'inactive'][] = $worker;
}
$lists = [
  'Activos' => Pagination::paginateArray($groups['active'], 'workers_page', 'workers_per_page'),
  'Inactivos' => Pagination::paginateArray($groups['inactive'], 'inactive_page', 'inactive_per_page'),
];
// Los modales de contrato corresponden a las filas visibles de ambas tablas.
$workers = array_merge($lists['Activos']['rows'], $lists['Inactivos']['rows']);
?>
<div class="app-shell d-flex">
  <?php require __DIR__ . '/../layouts/sidebar_admin.php'; ?>

  <div class="content p-4">
    <div class="page-toolbar mb-3">
      <h3 class="mb-0">Trabajadores</h3>
      <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreate">+ Nuevo</button>
    </div>

    <?php if (!empty($msg)): ?>
      <div class="alert alert-<?= Helpers::e($msg['type']) ?>"><?= Helpers::e($msg['text']) ?></div>
    <?php endif; ?>

    <?php foreach ($lists as $title => $list): ?>
    <div class="card shadow-sm mb-4">
      <div class="card-header bg-white py-3">
        <h4 class="h5 mb-0"><?= $title ?>
          <span class="badge rounded-pill <?= $title === 'Activos' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $list['meta']['total'] ?></span>
        </h4>
      </div>
      <div class="card-body table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>ID</th>
              <th>Documento</th>
              <th>Nombres</th>
              <th>Turno</th>
              <th>Área</th>
              <th>Pago diario</th>
              <th>Estado</th>
              <th style="width:340px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($list['rows'] as $w): ?>
              <tr>
                <td><?= (int)$w['id'] ?></td>
                <td><?= Helpers::e($w['document_type'].' '.$w['document_number']) ?></td>
                <td><?= Helpers::e($w['first_name'].' '.$w['last_name']) ?></td>
                <td><?= Helpers::e($w['shift_name'] ?? '-') ?></td>
                <td><?= Helpers::e($w['area_name'] ?? '-') ?></td>
                <td><?= isset($w['daily_rate']) ? 'S/ '.number_format((float)$w['daily_rate'],2) : '-' ?></td>
                <td>
                  <span class="badge text-bg-<?= (int)($w['is_active'] ?? 1) === 1 ? 'success' : 'secondary' ?>">
                    <?= (int)($w['is_active'] ?? 1) === 1 ? 'Activo' : 'Inactivo' ?>
                  </span>
                </td>
                <td class="d-flex gap-2">
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                          data-bs-target="#workerDetails" data-id="<?= (int)$w['id'] ?>"
                          data-name="<?= Helpers::e($w['first_name'].' '.$w['last_name']) ?>">Datos</button>
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                          data-bs-target="#contract<?= (int)$w['id'] ?>">Contrato</button>
                  <button class="btn btn-sm btn-outline-secondary"
                          data-bs-toggle="modal"
                          data-bs-target="#modalEdit<?= (int)$w['id'] ?>">Editar</button>

                  <form method="POST" onsubmit="return confirm('¿Eliminar trabajador?');">
                    <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                  </form>
                </td>
              </tr>

              <div class="modal fade" id="modalEdit<?= (int)$w['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form method="POST">
                      <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="id" value="<?= (int)$w['id'] ?>">

                      <div class="modal-header">
                        <h5 class="modal-title">Editar trabajador</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>

                      <div class="modal-body">
                        <div class="row g-2">
                          <div class="col-md-6">
                            <label class="form-label">Tipo doc</label>
                            <select class="form-select" name="document_type" required>
                              <option value="dni" <?= $w['document_type']==='dni'?'selected':'' ?>>DNI</option>
                              <option value="cedula" <?= $w['document_type']==='cedula'?'selected':'' ?>>Cédula</option>
                            </select>
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Nro doc</label>
                            <input class="form-control" name="document_number" value="<?= Helpers::e($w['document_number']) ?>" required>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label">Nombres</label>
                            <input class="form-control" name="first_name" value="<?= Helpers::e($w['first_name']) ?>" required>
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Apellidos</label>
                            <input class="form-control" name="last_name" value="<?= Helpers::e($w['last_name']) ?>" required>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label">Turno</label>
                            <select class="form-select" name="shift_id">
                              <option value="">(Sin turno)</option>
                              <?php foreach ($shifts as $s): ?>
                                <option value="<?= (int)$s['id'] ?>" <?= ((int)$w['shift_id']===(int)$s['id'])?'selected':'' ?>>
                                  <?= Helpers::e($s['name'].' ('.$s['start_time'].'-'.$s['end_time'].')') ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label">Área</label>
                            <select class="form-select" name="area_id" required>
                              <option value="">(Selecciona área)</option>
                              <?php foreach ($areas as $ar): ?>
                                <option value="<?= (int)$ar['id'] ?>" <?= ((int)$w['area_id']===(int)$ar['id'])?'selected':'' ?>>
                                  <?= Helpers::e($ar['name']) ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                          </div>

                          <div class="col-md-6">
                            <label class="form-label">Pago diario (S/)</label>
                            <input type="number" step="0.01" min="0" class="form-control" name="daily_rate"
                                   value="<?= isset($w['daily_rate']) ? Helpers::e($w['daily_rate']) : '' ?>"
                                   placeholder="Ej: 60.00">
                            <div class="text-muted small mt-1">Si lo dejas vacío, se guardará sin tarifa.</div>
                          </div>
                          <div class="col-md-6">
                            <label class="form-label">Salario mensual (S/)</label>
                            <input type="number" step="0.01" min="0" max="99999999.99" class="form-control" name="monthly_salary"
                                   value="<?= isset($w['monthly_salary']) ? Helpers::e($w['monthly_salary']) : '' ?>"
                                   placeholder="Ej: 1800.00">
                          </div>


                          <div class="col-md-12">
                            <div class="form-check">
                              <input class="form-check-input" type="checkbox" name="is_active" id="workerActive<?= (int)$w['id'] ?>" <?= (int)($w['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                              <label class="form-check-label" for="workerActive<?= (int)$w['id'] ?>">Activo</label>
                            </div>
                            <div class="text-muted small mt-1">Si lo desactivas, el trabajador no podra ingresar al sistema.</div>
                          </div>

                          <div class="col-md-12">
                            <label class="form-label">Nueva clave (opcional)</label>
                            <input type="password" class="form-control" name="password" minlength="8" autocomplete="new-password" placeholder="Dejar vacío para no cambiar">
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

            <?php if (empty($list['rows'])): ?>
              <tr><td colspan="8" class="text-muted">No hay trabajadores <?= strtolower($title) ?>.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?= Pagination::render($list['meta']) ?>
    </div>
    <?php endforeach; ?>

    <div class="modal fade" id="modalCreate" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <form method="POST">
            <input type="hidden" name="_csrf" value="<?= Helpers::e(Csrf::token()) ?>">
            <input type="hidden" name="action" value="create">

            <div class="modal-header">
              <h5 class="modal-title">Nuevo trabajador</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
              <div class="row g-2">
                <div class="col-md-6">
                  <label class="form-label">Tipo doc</label>
                  <select class="form-select" name="document_type" required>
                    <option value="dni">DNI</option>
                    <option value="cedula">Cédula</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Nro doc</label>
                  <input class="form-control" name="document_number" required>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Nombres</label>
                  <input class="form-control" name="first_name" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Apellidos</label>
                  <input class="form-control" name="last_name" required>
                </div>

                <div class="col-md-12">
                  <label class="form-label">Turno</label>
                  <select class="form-select" name="shift_id">
                    <option value="">(Sin turno)</option>
                    <?php foreach ($shifts as $s): ?>
                      <option value="<?= (int)$s['id'] ?>">
                        <?= Helpers::e($s['name'].' ('.$s['start_time'].'-'.$s['end_time'].')') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-md-12">
                  <label class="form-label">Área</label>
                  <select class="form-select" name="area_id" required>
                    <option value="">(Selecciona área)</option>
                    <?php foreach ($areas as $ar): ?>
                      <option value="<?= (int)$ar['id'] ?>"><?= Helpers::e($ar['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Pago diario (S/)</label>
                  <input type="number" step="0.01" min="0" class="form-control" name="daily_rate" placeholder="Ej: 60.00">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Salario mensual (S/)</label>
                  <input type="number" step="0.01" min="0" max="99999999.99" class="form-control" name="monthly_salary" placeholder="Ej: 1800.00">
                </div>


                <div class="col-md-12">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" id="workerActiveNew" checked>
                    <label class="form-check-label" for="workerActiveNew">Activo</label>
                  </div>
                </div>


                <div class="col-md-12">
                  <label class="form-label">Clave</label>
                  <input type="password" class="form-control" name="password" minlength="8" autocomplete="new-password" required>
                  <div class="text-muted small mt-1">Usa al menos 8 caracteres y entrega la clave de forma segura.</div>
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
<?php require __DIR__ . '/worker_details.php'; ?>
<?php require __DIR__ . '/worker_contracts.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
