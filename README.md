# Frontend PHP Run Steps

## 1) Start XAMPP (MySQL)

```bash
sudo /opt/lampp/lampp start
```

## 2) Start the PHP server with DB env vars

```bash
DB_HOST=127.0.0.1 DB_USER=root DB_PASS= DB_NAME=smart_waste DB_PORT=3306 php -S localhost:8000
```

## 3) Open the app

- http://localhost:8000/login.php

## 4) Test users

- admin@test.com / admin
- resident@test.com / resident
- collector@test.com / collector
- center@test.com / center

## One-time DB setup (if needed)

Use phpMyAdmin: http://localhost/phpmyadmin

Select the smart_waste database, then run:

```sql
CREATE DATABASE IF NOT EXISTS smart_waste;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','resident','waste-collector','center') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  approval_status ENUM('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'APPROVED',
  verification_document VARCHAR(255) NULL,
  worker_id VARCHAR(120) NULL,
  organization_name VARCHAR(150) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (name, email, password, role, created_at) VALUES
('Admin User','admin@test.com','$2y$12$grPwuYnK7xQtRhLb0KTjYONHQy44gCwYzAnKlyvPU7ztGC/rP1QSe','admin',NOW()),
('Resident User','resident@test.com','$2y$12$9O1FjKca3jMgTLdHR2pdUeA0BtBh.I4ssAUxg5oRruL2Ree1rkq0y','resident',NOW()),
('Collector User','collector@test.com','$2y$12$d6AW7/GIJtivNFjQ32OfbuvgJ9PnKPKV7QyqBU4ANF.rSBK/3Kry6','waste-collector',NOW()),
('Center User','center@test.com','$2y$12$kMUomu2y.cQYGAHc78xAAuSGm88b25L3M2Nyi4iGIq.gMYTqUR5zO','center',NOW())
ON DUPLICATE KEY UPDATE name=VALUES(name), password=VALUES(password), role=VALUES(role);
```

## Approval workflow schema updates

Existing databases should have these columns before using the final admin approval workflow. The PHP pages also run an idempotent schema guard for these fields.

```sql
ALTER TABLE users
  ADD COLUMN approval_status ENUM('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'APPROVED',
  ADD COLUMN verification_document VARCHAR(255) NULL,
  ADD COLUMN worker_id VARCHAR(120) NULL,
  ADD COLUMN organization_name VARCHAR(150) NULL;

ALTER TABLE center_collection_requests
  ADD COLUMN assigned_zone_id INT NULL,
  ADD INDEX idx_center_collection_assigned_zone (assigned_zone_id),
  ADD CONSTRAINT fk_center_collection_assigned_zone
    FOREIGN KEY (assigned_zone_id) REFERENCES pickup_zones(id)
    ON DELETE SET NULL;

ALTER TABLE pickup_requests
  ADD COLUMN destination_center_id INT NULL,
  ADD INDEX idx_pickup_destination_center (destination_center_id),
  ADD CONSTRAINT fk_pickup_destination_center
    FOREIGN KEY (destination_center_id) REFERENCES users(id)
    ON DELETE SET NULL;

ALTER TABLE task_updates
  ADD COLUMN destination_center_id INT NULL,
  MODIFY status ENUM('ASSIGNED','ON_THE_WAY','ARRIVED','COLLECTED','SENT_TO_CENTER') NOT NULL;

CREATE TABLE intake_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  center_id INT NOT NULL,
  collector_id INT NOT NULL,
  pickup_request_id INT NULL,
  waste_type VARCHAR(100) NOT NULL,
  weight_kg DECIMAL(10,2) NULL,
  received_date DATE NOT NULL,
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```
