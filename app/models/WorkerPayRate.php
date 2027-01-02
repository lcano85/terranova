<?php
require_once __DIR__ . '/../core/Database.php';

class WorkerPayRate {
  public static function hasSalary(): bool {
    static $available;
    return $available ??= (bool)Database::conn()->query("SHOW COLUMNS FROM worker_pay_rates LIKE 'monthly_salary'")->fetch();
  }

  public static function getByUser(int $userId): ?array {
    $st = Database::conn()->prepare("SELECT * FROM worker_pay_rates WHERE user_id=? LIMIT 1");
    $st->execute([$userId]);
    $r = $st->fetch();
    return $r ?: null;
  }

  public static function upsert(int $userId, ?float $dailyRate, ?string $monthlySalary = null): void {
    $pdo = Database::conn();

    if ($dailyRate === null && $monthlySalary === null) {
      $st = $pdo->prepare("DELETE FROM worker_pay_rates WHERE user_id=?");
      $st->execute([$userId]);
      return;
    }

    if (!self::hasSalary()) {
      $pdo->prepare('INSERT INTO worker_pay_rates (user_id, daily_rate) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE daily_rate=VALUES(daily_rate)')->execute([$userId, $dailyRate]);
      return;
    }

    $st = $pdo->prepare("
      INSERT INTO worker_pay_rates (user_id, daily_rate, monthly_salary)
      VALUES (?, ?, ?)
      ON DUPLICATE KEY UPDATE daily_rate=VALUES(daily_rate), monthly_salary=VALUES(monthly_salary)
    ");
    $st->execute([$userId, $dailyRate, $monthlySalary]);
  }
}
