CREATE DATABASE IF NOT EXISTS da_bro_barbershop
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE da_bro_barbershop;

CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  duration_minutes SMALLINT UNSIGNED NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS barbers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  role_name VARCHAR(120) NOT NULL,
  experience_years SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS appointments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client_name VARCHAR(80) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  barber_id INT UNSIGNED NULL,
  comment TEXT NULL,
  status ENUM('new', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'new',
  source VARCHAR(32) NOT NULL DEFAULT 'site',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_appointments_service
    FOREIGN KEY (service_id) REFERENCES services(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_appointments_barber
    FOREIGN KEY (barber_id) REFERENCES barbers(id)
    ON UPDATE CASCADE ON DELETE SET NULL
);

INSERT INTO services (name, duration_minutes, price, description)
VALUES
  ('Мужская стрижка', 60, 1200.00, 'Классический или современный крой под форму головы и тип волос.'),
  ('Стрижка + оформление бороды', 75, 1800.00, 'Сборка цельного образа, включая форму, окантовку и укладку.'),
  ('Стрижка машинкой', 40, 1000.00, 'Чистый минимализм, аккуратные переходы и быстрое обновление образа.'),
  ('Оформление бороды и усов', 30, 600.00, 'Точная доработка линии бороды и контура усов.')
ON DUPLICATE KEY UPDATE
  duration_minutes = VALUES(duration_minutes),
  price = VALUES(price),
  description = VALUES(description);

INSERT INTO barbers (name, role_name, experience_years, description)
VALUES
  ('Иван Петров', 'Топ-барбер', 8, 'Сильнее всего работает с классическим мужским кроем, чистым переходом и строгой архитектурой формы.'),
  ('Алексей Смирнов', 'Специалист по бороде', 5, 'Точно выстраивает контуры бороды и силуэт лица, делает образ более взрослым и собранным.'),
  ('Дмитрий Иванов', 'Барбер-универсал', 6, 'Комбинирует современную технику и спокойную мужскую эстетику без перегруженной стилизации.')
ON DUPLICATE KEY UPDATE
  role_name = VALUES(role_name),
  experience_years = VALUES(experience_years),
  description = VALUES(description);
