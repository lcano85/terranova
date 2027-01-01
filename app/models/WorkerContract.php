<?php
require_once __DIR__ . '/../core/Database.php';

class WorkerContract
{
  public static function history(array $ids): array
  {
    if (!$ids) return [];
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $query = Database::conn()->prepare("SELECT worker_id, start_date, end_date
      FROM worker_contracts WHERE worker_id IN ($marks) ORDER BY start_date DESC");
    $query->execute(array_values($ids));
    return $query->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
  }

  public static function add(int $id, string $start, string $end): void
  {
    foreach ([$start, $end] as $date) {
      $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
      if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1000-01-01') {
        throw new InvalidArgumentException('Ingresa fechas válidas.');
      }
    }
    if ($end < $start) throw new InvalidArgumentException('La fecha final debe ser igual o posterior al inicio.');

    $db = Database::conn();
    $db->beginTransaction();
    try {
      $lock = $db->prepare("SELECT id FROM users WHERE id = ? AND role = 'worker' FOR UPDATE");
      $lock->execute([$id]);
      if (!$lock->fetchColumn()) throw new InvalidArgumentException('Trabajador inexistente.');
      $check = $db->prepare('SELECT 1 FROM worker_contracts WHERE worker_id = ? AND start_date <= ? AND end_date >= ? LIMIT 1');
      $check->execute([$id, $end, $start]);
      if ($check->fetchColumn()) throw new InvalidArgumentException('Estas fechas coinciden con otro contrato del trabajador.');
      $db->prepare('INSERT INTO worker_contracts (worker_id, start_date, end_date) VALUES (?, ?, ?)')
         ->execute([$id, $start, $end]);
      $db->commit();
    } catch (Throwable $e) {
      $db->rollBack();
      throw $e;
    }
  }
}
