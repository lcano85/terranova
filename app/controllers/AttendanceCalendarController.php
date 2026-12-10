<?php
require_once __DIR__ . '/../models/Attendance.php';

class AttendanceCalendarController extends Controller
{
  public function index(): void
  {
    Auth::requireLogin();
    if ((Auth::user()['role'] ?? '') !== 'admin') {
      http_response_code(403);
      exit('403 - Acceso denegado');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
      header('Allow: GET');
      http_response_code(405);
      return;
    }

    $timezone = new DateTimeZone('America/Lima');
    $today = new DateTimeImmutable('today', $timezone);
    $month = $_GET['month'] ?? $today->format('Y-m');
    $monthStart = Attendance::calendarMonth($month, $today);
    $error = null;
    if (!$monthStart) {
      http_response_code(400);
      $monthStart = $today->modify('first day of this month');
      $error = 'Selecciona un mes válido.';
    }

    $workers = User::activeWorkers();
    usort($workers, static fn(array $a, array $b): int =>
      strnatcasecmp($a['first_name'] . ' ' . $a['last_name'], $b['first_name'] . ' ' . $b['last_name']));
    $selected = null;
    if (isset($_GET['worker_id']) && $_GET['worker_id'] !== '') {
      $workerId = filter_var($_GET['worker_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
      foreach ($workers as $worker) {
        if ($workerId && (int)$worker['id'] === $workerId) {
          $selected = $worker;
          break;
        }
      }
      if (!$selected && !$error) {
        http_response_code(400);
        $error = 'Selecciona un empleado activo de la lista.';
      }
    }

    $calendar = $selected && !$error ? Attendance::calendarForWorker((int)$selected['id'], $monthStart) : [];
    $this->view('admin/attendance_calendar', compact('workers', 'selected', 'monthStart', 'today', 'error') + $calendar);
  }
}
