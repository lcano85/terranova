CREATE TABLE IF NOT EXISTS worker_banks (
  name VARCHAR(80) NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS worker_contact_details (
  worker_id INT PRIMARY KEY,
  bank VARCHAR(80) NULL,
  account_number VARCHAR(40) NOT NULL,
  whatsapp VARCHAR(24) NOT NULL,
  yape VARCHAR(24) NOT NULL,
  plin VARCHAR(24) NOT NULL,
  family_phone VARCHAR(24) NOT NULL,
  FOREIGN KEY (worker_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (bank) REFERENCES worker_banks(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
