<?php
$months = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$weekdays = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
$monthValue = $monthStart->format('Y-m');
$monthLabel = ucfirst($months[(int)$monthStart->format('n') - 1]) . ' de ' . $monthStart->format('Y');
$dayCount = (int)$monthStart->format('t');
$leadingDays = (int)$monthStart->format('N') - 1;
?>
<style>
  .attendance-month-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: .45rem; }
  .attendance-month-day { min-width: 0; min-height: 7rem; padding: .65rem; border: 1px solid #e1e5ed; border-radius: .5rem; background: #fff; }
  .attendance-month-day.no-marks { background: #fff1f2; border-color: #e3a1a8; color: #8b202a; }
  .attendance-month-day.has-marks { border-top: 3px solid #2760bc; }
  .attendance-month-day h3 { font-size: .95rem; margin-bottom: .45rem; }
  .attendance-month-weekday { font-size: .8rem; font-weight: 600; color: #495057; text-align: center; }
  .attendance-month-mobile-day { display: none; }
  .attendance-month-marks { list-style: none; margin: 0; padding: 0; }
  .attendance-month-mark { display: flex; flex-wrap: wrap; justify-content: space-between; column-gap: .35rem; padding: .3rem 0; font-size: .84rem; }
  .attendance-month-mark + .attendance-month-mark { border-top: 1px solid #eef0f4; }
  .attendance-month-mark time { font-variant-numeric: tabular-nums; }
  .attendance-entry { color: #146341; font-weight: 600; }
  .attendance-exit { color: #3c4f75; font-weight: 600; }
  @media (max-width: 1050px) {
    .attendance-month-grid { grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr)); }
    .attendance-month-weekday, .attendance-month-spacer { display: none; }
    .attendance-month-mobile-day { display: inline; }
    .attendance-month-day { min-height: 0; }
  }
</style>
<section aria-labelledby="attendance-period">
  <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
      <h2 id="attendance-period" class="h4 mb-1"><?= Helpers::e($monthLabel) ?></h2>
      <p class="mb-0 text-muted"><?= $workerName ? Helpers::e($workerName) . ' · ' : '' ?>Hora de Lima</p>
    </div>
    <p class="small mb-0">
      <strong><?= count($marksByDay) ?></strong> días con marcaciones ·
      <strong><?= $totals['in'] ?></strong> entradas ·
      <strong><?= $totals['out'] ?></strong> salidas
    </p>
  </div>
  <?php if (!$marksByDay): ?>
    <p class="alert alert-light border">No hay marcaciones en este mes.</p>
  <?php endif; ?>

  <div class="attendance-month-grid">
    <?php foreach ($weekdays as $weekday): ?>
      <div class="attendance-month-weekday" aria-hidden="true"><?= Helpers::e($weekday) ?></div>
    <?php endforeach; ?>
    <?php for ($i = 0; $i < $leadingDays; $i++): ?>
      <div class="attendance-month-spacer" aria-hidden="true"></div>
    <?php endfor; ?>
    <?php for ($day = 1; $day <= $dayCount; $day++): ?>
      <?php
      $date = $monthValue . '-' . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
      $weekday = $weekdays[($leadingDays + $day - 1) % 7];
      $marks = $marksByDay[$date] ?? [];
      $highlight = !empty($highlightMissingDays) && !$marks && $date < $today->format('Y-m-d');
      $dateLabel = $weekday . ' ' . $day . ' de ' . $months[(int)$monthStart->format('n') - 1];
      ?>
      <article class="attendance-month-day<?= $marks ? ' has-marks' : ($highlight ? ' no-marks' : '') ?>" aria-labelledby="attendance-day-<?= $day ?>">
        <h3 id="attendance-day-<?= $day ?>">
          <time datetime="<?= Helpers::e($date) ?>" aria-label="<?= Helpers::e($dateLabel) ?>"<?= $date === $today->format('Y-m-d') ? ' aria-current="date"' : '' ?>>
            <span class="attendance-month-mobile-day"><?= Helpers::e($weekday) ?> </span><?= $day ?>
          </time>
        </h3>
        <?php if (!$marks): ?>
          <p class="small mb-0 <?= $highlight ? 'fw-semibold' : 'text-muted' ?>">Sin marcaciones</p>
        <?php else: ?>
          <ul class="attendance-month-marks">
            <?php foreach ($marks as $mark): ?>
              <?php $isEntry = $mark['mark_type'] === 'in'; ?>
              <li class="attendance-month-mark">
                <span class="<?= $isEntry ? 'attendance-entry' : 'attendance-exit' ?>"><?= $isEntry ? 'Entrada' : 'Salida' ?></span>
                <time datetime="<?= Helpers::e(str_replace(' ', 'T', $mark['marked_at'])) ?>"><?= Helpers::e(substr($mark['marked_at'], 11, 8)) ?></time>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </article>
    <?php endfor; ?>
  </div>
</section>
