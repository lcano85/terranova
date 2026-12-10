CREATE TABLE IF NOT EXISTS other_expense_receipts (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  expense_detail_id INT NOT NULL,
  period_month DATE NOT NULL,
  file_name VARCHAR(80) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_other_expense_receipt (expense_detail_id, period_month),
  CONSTRAINT fk_other_expense_receipt_detail FOREIGN KEY (expense_detail_id) REFERENCES expense_details(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
