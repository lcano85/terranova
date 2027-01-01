<?php
require_once __DIR__ . '/../core/Database.php';

class WorkerDetails
{
  public static function read(int $id): array
  {
    $db = Database::conn();
    $q = $db->prepare("SELECT d.bank, d.account_number, d.whatsapp, d.yape, d.plin, d.family_phone
      FROM users u LEFT JOIN worker_contact_details d ON d.worker_id=u.id
      WHERE u.id=? AND u.role='worker'");
    $q->execute([$id]);
    $data = $q->fetch(PDO::FETCH_ASSOC);
    if (!$data) throw new InvalidArgumentException('Trabajador no encontrado.');
    $banks = $db->query("SELECT name FROM worker_banks UNION SELECT 'BCP' UNION SELECT 'BBVA'
      UNION SELECT 'Interbank' UNION SELECT 'Scotiabank' UNION SELECT 'Banco de la Nación' ORDER BY name")
      ->fetchAll(PDO::FETCH_COLUMN);
    $q = $db->prepare('SELECT bank, account_number FROM worker_extra_accounts WHERE worker_id=? ORDER BY position_no');
    $q->execute([$id]);
    $accounts = $q->fetchAll(PDO::FETCH_ASSOC);
    if ($data['bank'] !== null || ($data['account_number'] ?? '') !== '') {
      array_unshift($accounts, ['bank' => $data['bank'], 'account_number' => $data['account_number']]);
    }
    unset($data['bank'], $data['account_number']);
    return compact('data', 'banks', 'accounts');
  }

  public static function save(int $id, array $input): void
  {
    $values = [];
    foreach (['whatsapp', 'yape', 'plin', 'family_phone'] as $field) {
      if (!is_string($input[$field] ?? null)) throw new InvalidArgumentException('Formulario incompleto.');
      $values[$field] = trim($input[$field]);
    }
    $accounts = $input['accounts'] ?? null;
    if (!is_array($accounts) || !$accounts) throw new InvalidArgumentException('Recarga el formulario.');
    $pairs = [];
    foreach ($accounts as $row) {
      if (!is_string($row['bank'] ?? null) || !is_string($row['account_number'] ?? null)) {
        throw new InvalidArgumentException('Formulario incompleto.');
      }
      $name = preg_replace('/\s+/u', ' ', trim($row['bank']));
      $number = trim($row['account_number']);
      if ($name === '' && $number === '' && count($accounts) === 1) continue;
      if (!$name || mb_strlen($name) > 80 || !preg_match('/\p{L}/u', $name)) {
        throw new InvalidArgumentException('Indica el nombre de cada banco.');
      }
      if (!preg_match('/^[0-9][0-9 -]{0,39}$/D', $number)) {
        throw new InvalidArgumentException('Ingresa una cuenta para cada banco. Usa números, espacios o guiones.');
      }
      $key = mb_strtolower($name).'|'.preg_replace('/\D/', '', $number);
      if (isset($pairs[$key])) throw new InvalidArgumentException('Hay una cuenta repetida para el mismo banco.');
      $pairs[$key] = [$name, $number];
    }
    $phones = $values;
    foreach ($phones as $phone) {
      if ($phone !== '' && (strlen($phone) > 24 || !preg_match('/^\+?[0-9 ()-]+$/D', $phone)
          || !preg_match('/^[0-9]{6,15}$/D', preg_replace('/\D/', '', $phone)))) {
        throw new InvalidArgumentException('Cada teléfono debe tener entre 6 y 15 dígitos.');
      }
    }
    $db = Database::conn();
    $db->beginTransaction();
    try {
      $q = $db->prepare("SELECT id FROM users WHERE id=? AND role='worker' FOR UPDATE");
      $q->execute([$id]);
      if (!$q->fetchColumn()) throw new InvalidArgumentException('Trabajador no encontrado.');
      $rows = [];
      foreach ($pairs as [$bank, $number]) {
        $db->prepare('INSERT INTO worker_banks (name) VALUES (?) ON DUPLICATE KEY UPDATE name=name')->execute([$bank]);
        $q = $db->prepare('SELECT name FROM worker_banks WHERE name=?');
        $q->execute([$bank]);
        $rows[] = [$q->fetchColumn(), $number];
      }
      [$bank, $account] = array_shift($rows) ?? [null, ''];
      $db->prepare('DELETE FROM worker_extra_accounts WHERE worker_id=?')->execute([$id]);
      $insert = $db->prepare('INSERT INTO worker_extra_accounts (worker_id, position_no, bank, account_number) VALUES (?, ?, ?, ?)');
      foreach ($rows as $index => [$name, $number]) {
        $insert->execute([$id, $index, $name, $number]);
      }
      $db->prepare('INSERT INTO worker_contact_details (worker_id, bank, account_number, whatsapp, yape, plin, family_phone)
        VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE bank=VALUES(bank), account_number=VALUES(account_number),
        whatsapp=VALUES(whatsapp), yape=VALUES(yape), plin=VALUES(plin), family_phone=VALUES(family_phone)')
        ->execute([$id, $bank, $account, ...array_values($phones)]);
      $db->commit();
    } catch (Throwable $e) {
      $db->rollBack();
      throw $e;
    }
  }
}
