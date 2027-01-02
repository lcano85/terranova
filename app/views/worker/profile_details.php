<?php
$hasCurrent = false;
foreach ($contracts as $contract) {
  if ($contract['start_date'] <= $today && $today <= $contract['end_date']) {
    $hasCurrent = true;
    break;
  }
}
?>
<hr class="my-4">
<h5 class="mb-3">Mis contratos</h5>
<?php if (!$contracts): ?>
  <p class="text-muted">Sin contratos registrados.</p>
<?php else: ?>
  <?php if (!$hasCurrent): ?>
    <p class="text-muted">Actualmente no tienes un contrato vigente.</p>
  <?php endif; ?>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>Fecha de inicio</th><th>Fecha de fin</th><th>Estado</th></tr></thead>
      <tbody>
        <?php foreach ($contracts as $contract):
          if ($contract['start_date'] > $today) {
            [$status, $color] = ['Programado', 'primary'];
          } elseif ($contract['end_date'] < $today) {
            [$status, $color] = ['Finalizado', 'secondary'];
          } else {
            [$status, $color] = ['Vigente', 'success'];
          }
        ?>
          <tr>
            <td><?= Helpers::e(Helpers::formatDate($contract['start_date'])) ?></td>
            <td><?= Helpers::e(Helpers::formatDate($contract['end_date'])) ?></td>
            <td><span class="badge text-bg-<?= $color ?>"><?= $status ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<hr class="my-4">
<h5 class="mb-3">Mis cuentas bancarias</h5>
<?php if (!$details['accounts']): ?>
  <p class="text-muted">Sin cuentas registradas.</p>
<?php else: ?>
  <?php foreach ($details['accounts'] as $account): ?>
    <div class="row g-2 mb-3">
      <div class="col-sm-6">
        <div class="text-muted small">Banco</div>
        <div class="fw-semibold text-break"><?= Helpers::e($account['bank'] ?: 'Sin registrar') ?></div>
      </div>
      <div class="col-sm-6">
        <div class="text-muted small">Número de cuenta</div>
        <div class="fw-semibold text-break"><?= Helpers::e($account['account_number'] ?? '') ?></div>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<h5 class="mt-4 mb-3">Contacto y billeteras digitales</h5>
<div class="row g-3">
  <?php foreach (['whatsapp' => 'WhatsApp', 'family_phone' => 'Contacto familiar', 'yape' => 'Yape', 'plin' => 'Plin'] as $key => $label): ?>
    <div class="col-sm-6">
      <div class="text-muted small"><?= $label ?></div>
      <div class="fw-semibold"><?= Helpers::e($details['data'][$key] ?: 'Sin registrar') ?></div>
    </div>
  <?php endforeach; ?>
</div>
