ALTER TABLE worker_pay_rates
  MODIFY COLUMN daily_rate DECIMAL(10,2) NULL,
  ADD COLUMN monthly_salary DECIMAL(10,2) NULL AFTER daily_rate;
