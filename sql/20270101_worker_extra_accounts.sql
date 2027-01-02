CREATE TABLE IF NOT EXISTS worker_extra_accounts (
  worker_id INT NOT NULL,
  position_no INT NOT NULL,
  bank VARCHAR(80) NOT NULL,
  account_number VARCHAR(40) NOT NULL,
  PRIMARY KEY (worker_id, position_no),
  FOREIGN KEY (worker_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (bank) REFERENCES worker_banks(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
