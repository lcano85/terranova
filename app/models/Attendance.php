<?php
require_once __DIR__ . '/../core/Database.php';

class Attendance
{
  public const MANUAL_REASONS = [
    'regularizacion' => 'Regularización',
    'caida_sistema' => 'Caída de sistema',
    'por_error' => 'Por error',
  ];

  private static function isOvernightShift(?string $startTime, ?string $endTime): bool
  {
    return !empty($startTime) && !empty($endTime) && $endTime <= $startTime;
  }

  // Split the rest interval between night shifts so late exits stay with the preceding shift.
  private static function dayBoundary(?string $start, ?string $end): string
  {
    if (!self::isOvernightShift($start, $end)) return '00:00:00';
    return date('H:i:s', intdiv(strtotime($start) + strtotime($end), 2));
  }

  private static function resolveWorkDate(string $markedAt, bool $overnightShift, ?string $endTime): string
  {
    $dt = new DateTime($markedAt);
    if ($overnightShift && !empty($endTime) && $dt->format('H:i:s') < $endTime) {
      $dt->modify('-1 day');
    }

    return $dt->format('Y-m-d');
  }

  public static function find(int $id): ?array
  {
    $st = Database::conn()->prepare("
      SELECT a.*, u.first_name, u.last_name, u.document_number, u.document_type
      FROM attendance a
      JOIN users u ON u.id=a.user_id
      WHERE a.id=?
      LIMIT 1
    ");
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
  }

  public static function latest(int $limit = 10): array
  {
    $st = Database::conn()->prepare("
      SELECT a.*, u.first_name, u.last_name, u.document_number
      FROM attendance a
      JOIN users u ON u.id=a.user_id
      ORDER BY a.id DESC
      LIMIT ?
    ");
    $st->bindValue(1, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
  }

  public static function byWorker(int $userId, int $limit = 50): array
  {
    $st = Database::conn()->prepare("
      SELECT * FROM attendance
      WHERE user_id=?
      ORDER BY id DESC
      LIMIT ?
    ");
    $st->bindValue(1, $userId, PDO::PARAM_INT);
    $st->bindValue(2, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
  }

  public static function filter(?string $doc, ?string $from, ?string $to): array
  {
    $where = [];
    $params = [];

    if ($doc) {
      $where[] = "u.document_number LIKE ?";
      $params[] = "%$doc%";
    }
    if ($from) {
      $where[] = "DATE(a.marked_at) >= ?";
      $params[] = $from;
    }
    if ($to) {
      $where[] = "DATE(a.marked_at) <= ?";
      $params[] = $to;
    }

    $sql = "
      SELECT a.*, u.first_name, u.last_name, u.document_number
      FROM attendance a
      JOIN users u ON u.id=a.user_id
    ";
    if ($where) {
      $sql .= " WHERE " . implode(" AND ", $where);
    }
    $sql .= " ORDER BY a.id DESC LIMIT 300";

    $st = Database::conn()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
  }

  public static function calendarMonth(mixed $month, DateTimeImmutable $today): ?DateTimeImmutable
  {
    if (!is_string($month) || !preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month) || $month === '9999-12') {
      return null;
    }
    return DateTimeImmutable::createFromFormat('!Y-m', $month, $today->getTimezone()) ?: null;
  }

  public static function calendarForWorker(int $userId, DateTimeImmutable $monthStart): array
  {
    $marksByDay = [];
    $totals = ['in' => 0, 'out' => 0];
    foreach (self::marksForMonth($userId, $monthStart) as $mark) {
      $marksByDay[substr($mark['marked_at'], 0, 10)][] = $mark;
      $totals[$mark['mark_type']]++;
    }
    return compact('marksByDay', 'totals');
  }

  public static function marksForMonth(int $userId, DateTimeImmutable $monthStart): array
  {
    $st = Database::conn()->prepare("
      SELECT mark_type, marked_at
      FROM attendance
      WHERE user_id=? AND mark_type IN ('in', 'out') AND marked_at >= ? AND marked_at < ?
      ORDER BY marked_at ASC, id ASC
    ");
    $st->execute([
      $userId,
      $monthStart->format('Y-m-d H:i:s'),
      $monthStart->modify('+1 month')->format('Y-m-d H:i:s'),
    ]);
    return $st->fetchAll();
  }

  public static function monthlySummary(
    int $userId,
    string $fromDate,
    string $toDate,
    ?string $shiftStartTime = null,
    ?string $shiftEndTime = null
  ): array {
    $overnightShift = self::isOvernightShift($shiftStartTime, $shiftEndTime);
    $boundary = self::dayBoundary($shiftStartTime, $shiftEndTime);
    $queryTo = new DateTime($toDate . ' 23:59:59');
    if ($overnightShift) {
      $queryTo->modify('+1 day');
    }

    $st = Database::conn()->prepare("
      SELECT
        id,
        mark_type,
        marked_at,
        minutes_late
      FROM attendance
      WHERE user_id=?
        AND marked_at >= ?
        AND marked_at <= ?
      ORDER BY marked_at ASC, id ASC
    ");
    $st->execute([
      $userId,
      $fromDate . ' 00:00:00',
      $queryTo->format('Y-m-d H:i:s')
    ]);
    $rows = $st->fetchAll();

    $daysMap = [];
    foreach ($rows as $row) {
      $workDate = self::resolveWorkDate($row['marked_at'], $overnightShift,
        $row['mark_type'] === 'out' ? $boundary : $shiftEndTime);
      if ($workDate < $fromDate || $workDate > $toDate) {
        continue;
      }

      if (!isset($daysMap[$workDate])) {
        $daysMap[$workDate] = [
          'day' => $workDate,
          'first_in' => null,
          'last_out' => null,
          'minutes_late' => 0
        ];
      }

      if ($row['mark_type'] === 'in') {
        if ($daysMap[$workDate]['first_in'] === null || $row['marked_at'] < $daysMap[$workDate]['first_in']) {
          $daysMap[$workDate]['first_in'] = $row['marked_at'];
        }
        $daysMap[$workDate]['minutes_late'] += (int)($row['minutes_late'] ?? 0);
      }

      if ($row['mark_type'] === 'out') {
        if ($daysMap[$workDate]['last_out'] === null || $row['marked_at'] > $daysMap[$workDate]['last_out']) {
          $daysMap[$workDate]['last_out'] = $row['marked_at'];
        }
      }
    }

    ksort($daysMap);
    $days = array_values($daysMap);

    $totalSeconds = 0;
    $workedDays = 0;
    $totalLate = 0;
    $workedDates = [];

    foreach ($days as $d) {
      if (!empty($d['first_in'])) {
        $workedDays++;
        $totalLate += (int)($d['minutes_late'] ?? 0);
        $workedDates[] = $d['day'];

        if (!empty($d['last_out'])) {
          $in  = new DateTime($d['first_in']);
          $out = new DateTime($d['last_out']);
          if ($out > $in) {
            $totalSeconds += ($out->getTimestamp() - $in->getTimestamp());
          }
        }
      }
    }

    return [
      'days' => $days,
      'worked_days' => $workedDays,
      'worked_dates' => $workedDates,
      'total_seconds' => $totalSeconds,
      'total_minutes_late' => $totalLate
    ];
  }

  public static function workerDay(int $id, DateTimeImmutable $day, bool $lock = false): array
  {
    $db = Database::conn();
    $st = $db->prepare("SELECT u.first_name,u.last_name,s.start_time,s.end_time
      FROM users u LEFT JOIN shifts s ON s.id=u.shift_id
      WHERE u.id=? AND u.role='worker' AND u.is_active=1" . ($lock ? ' FOR UPDATE' : ''));
    $st->execute([$id]);
    $worker = $st->fetch();
    if (!$worker) throw new DomainException('Trabajador no disponible.');
    $start = $worker['start_time'];
    $end = $worker['end_time'];
    $boundary = $day->modify(self::dayBoundary($start, $end));
    $next = $boundary->modify('+1 day');
    $query = $db->prepare("SELECT mark_type,marked_at FROM attendance
      WHERE user_id=? AND marked_at>=? AND marked_at<? ORDER BY marked_at" . ($lock ? ' FOR UPDATE' : ''));
    $query->execute([$id, $boundary->format('Y-m-d H:i:s'), $next->format('Y-m-d H:i:s')]);
    $marks = ['in'=>[], 'out'=>[]];
    foreach ($query as $row) $marks[$row['mark_type']][] = $row['marked_at'];
    return compact('worker','boundary','next','marks');
  }

  public static function regularize(int $id, DateTimeImmutable $day, array $input): void
  {
    $reason = $input['reason'] ?? null;
    if (!is_string($reason) || !isset(self::MANUAL_REASONS[$reason])) {
      throw new DomainException('Selecciona el motivo de la regularización.');
    }
    $db = Database::conn();
    $db->beginTransaction();
    try {
      $state = self::workerDay($id, $day, true);
      $worker = $state['worker'];
      $marks = $state['marks'];
      $new = [];
      foreach (['in','out'] as $type) {
        $time = $input[$type] ?? '';
        if ($time === '') continue;
        if ($marks[$type]) throw new DomainException('Esta marcación ya existe. Revisa la jornada.');
        if (!is_string($time) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $time)) {
          throw new DomainException('Ingresa una hora válida.');
        }
        $at = $day->setTime((int)substr($time,0,2), (int)substr($time,3));
        if ($type === 'out' && $at < $state['boundary']) $at = $at->modify('+1 day');
        if ($at < $state['boundary'] || $at >= $state['next']) {
          throw new DomainException('La hora de entrada no corresponde a la jornada elegida. Revisa la fecha de inicio.');
        }
        if ($at > new DateTimeImmutable('now')) throw new DomainException('No puedes registrar horas futuras.');
        $new[$type] = $at;
        $marks[$type][] = $at->format('Y-m-d H:i:s');
      }
      if (!$new) throw new DomainException('Ingresa al menos una hora pendiente.');
      if ($marks['in'] && $marks['out'] && max($marks['in']) >= min($marks['out'])) {
        throw new DomainException('La salida debe ser posterior a la entrada.');
      }
      $actor = trim($worker['first_name'] . ' ' . $worker['last_name']);
      $audit = $db->prepare('INSERT INTO attendance_history (attendance_id,actor_user_id,actor_name,changes_json) VALUES (?,?,?,?)');
      foreach ($new as $type => $at) {
        $late = 0;
        if ($type === 'in' && $worker['start_time']) {
          $start = strtotime($worker['start_time'], $day->getTimestamp());
          $late = max(0, intdiv($at->getTimestamp() - $start, 60));
        }
        $stamp = $at->format('Y-m-d H:i:s');
        self::create($id, $type, $stamp, $late, $_SERVER['REMOTE_ADDR'] ?? null, null, null,
          mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255), $reason);
        $changes = [];
        foreach (['mark_type'=>$type, 'marked_at'=>$stamp, 'reason'=>$reason, 'minutes_late'=>$late] as $field=>$value) {
          $changes[$field] = ['before'=>null, 'after'=>$value];
        }
        $audit->execute([$db->lastInsertId(), $id, $actor, json_encode($changes, JSON_THROW_ON_ERROR)]);
      }
      $db->commit();
    } catch (Throwable $e) {
      if ($db->inTransaction()) $db->rollBack();
      throw $e;
    }
  }

  public static function create(
    int $userId,
    string $type,
    string $markedAt,
    int $late,
    ?string $ip,
    ?float $lat,
    ?float $lng,
    ?string $ua,
    ?string $reason = null
  ): void {
    $columns = 'user_id, mark_type, marked_at, minutes_late, latitude, longitude, ip_address, user_agent';
    $params = [$userId, $type, $markedAt, $late, $lat, $lng, $ip, $ua];
    if ($reason !== null) {
      $columns .= ', reason';
      $params[] = $reason;
    }

    $placeholders = implode(',', array_fill(0, count($params), '?'));
    $st = Database::conn()->prepare("INSERT INTO attendance ($columns) VALUES ($placeholders)");
    $st->execute($params);
  }

  public static function update(
    int $id, int $userId, string $type, string $markedAt, int $late,
    ?string $ip, ?float $lat, ?float $lng, ?string $ua,
    ?int $actorUserId = null, ?array $providedFields = null, ?string $reason = null
  ): void {
    $pdo = Database::conn();
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();
    try {
      $lock = $pdo->prepare('SELECT id FROM attendance WHERE id=? FOR UPDATE');
      $lock->execute([$id]);
      if (!$lock->fetchColumn()) throw new RuntimeException('La asistencia no existe.');
      $before = self::find($id);
      $values = [
        'user_id' => $userId, 'mark_type' => $type, 'marked_at' => $markedAt,
        'minutes_late' => $late, 'latitude' => $lat, 'longitude' => $lng,
        'ip_address' => $ip, 'user_agent' => $ua,
      ];
      if ($reason !== null) {
        $values['reason'] = $reason;
      }
      // Preserve omitted optional fields and only write changed values.
      foreach (['latitude', 'longitude', 'ip_address', 'user_agent'] as $field) {
        if ($providedFields !== null && !in_array($field, $providedFields, true)) {
          unset($values[$field]);
        }
      }
      if ((int)$before['user_id'] === $userId && $before['mark_type'] === $type
          && $before['marked_at'] === $markedAt) {
        unset($values['minutes_late']);
      }
      $assignments = [];
      $params = [];
      foreach ($values as $field => $value) {
        $original = $before[$field] ?? null;
        $same = $original === $value;
        if ($original !== null && $value !== null) {
          $same = in_array($field, ['latitude', 'longitude'], true)
            ? (float)$original === (float)$value
            : (string)$original === (string)$value;
        }
        if ($same) continue;
        $assignments[] = $field . '=?';
        $params[] = $value;
      }
      if ($assignments) {
        $params[] = $id;
        $pdo->prepare('UPDATE attendance SET ' . implode(', ', $assignments) . ' WHERE id=?')->execute($params);
      }
      $after = self::find($id);
      $changes = [];
      foreach (['user_id', 'mark_type', 'marked_at', 'minutes_late', 'latitude', 'longitude', 'ip_address', 'user_agent', 'reason'] as $field) {
        if (($before[$field] ?? null) === ($after[$field] ?? null)) continue;
        $old = $before[$field];
        $new = $after[$field];
        if ($field === 'user_id') {
          $old = $before['document_number'] . ' - ' . $before['first_name'] . ' ' . $before['last_name'];
          $new = $after['document_number'] . ' - ' . $after['first_name'] . ' ' . $after['last_name'];
        }
        $changes[$field] = ['before' => $old, 'after' => $new];
      }
      if ($changes) {
        $actor = $pdo->prepare('SELECT first_name, last_name FROM users WHERE id=?');
        $actor->execute([$actorUserId]);
        $user = $actor->fetch();
        $actorName = $user ? trim($user['first_name'] . ' ' . $user['last_name']) : 'Sistema';
        $pdo->prepare('INSERT INTO attendance_history (attendance_id, actor_user_id, actor_name, changes_json) VALUES (?,?,?,?)')
          ->execute([$id, $actorUserId, $actorName, json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
      }
      if ($ownsTransaction) $pdo->commit();
    } catch (Throwable $e) {
      if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
      throw $e;
    }
  }

  public static function historyForItems(array $ids): array
  {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) return [];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = Database::conn()->prepare("SELECT * FROM attendance_history WHERE attendance_id IN ($placeholders) ORDER BY id DESC");
    $st->execute($ids);
    $grouped = [];
    foreach ($st->fetchAll() as $row) $grouped[(int)$row['attendance_id']][] = $row;
    return $grouped;
  }
  public static function delete(int $id): void
  {
    $st = Database::conn()->prepare("DELETE FROM attendance WHERE id=?");
    $st->execute([$id]);
  }
}
