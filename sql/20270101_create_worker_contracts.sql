CREATE TABLE IF NOT EXISTS worker_contracts (
  worker_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (worker_id, start_date),
  FOREIGN KEY (worker_id) REFERENCES users(id) ON DELETE RESTRICT,
  CHECK (end_date >= start_date)
) ENGINE=InnoDB;
