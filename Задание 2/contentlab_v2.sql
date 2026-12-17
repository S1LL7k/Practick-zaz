USE contentlab;

-- 1. Расширение таблицы залов (площадь, потолок, оборудование, правила, галерея)
ALTER TABLE halls
  ADD COLUMN area      INT UNSIGNED NULL AFTER price_hour,
  ADD COLUMN ceiling   DECIMAL(4,1) NULL AFTER area,
  ADD COLUMN equipment TEXT NULL AFTER ceiling,
  ADD COLUMN rules     TEXT NULL AFTER equipment,
  ADD COLUMN gallery   JSON NULL AFTER rules;

-- 2. Расширение таблицы заявок (длительность, конец съёмки, базовая цена, скидка, промокод)
ALTER TABLE bookings
  ADD COLUMN duration_hours TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER shoot_date,
  ADD COLUMN end_date       DATETIME NULL AFTER duration_hours,
  ADD COLUMN base_price     DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER total_price,
  ADD COLUMN discount       DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER base_price,
  ADD COLUMN promo_code_id  INT UNSIGNED NULL AFTER discount,
  ADD COLUMN updated_at     DATETIME NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- 3. Таблица расписания (слоты занятости)
CREATE TABLE IF NOT EXISTS schedule_slots (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hall_id    INT UNSIGNED NOT NULL,
  start_at   DATETIME NOT NULL,
  end_at     DATETIME NOT NULL,
  booking_id INT UNSIGNED NULL,
  is_blocked TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_s_hall FOREIGN KEY (hall_id) REFERENCES halls(id) ON DELETE CASCADE,
  CONSTRAINT fk_s_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
  INDEX idx_slot_hall_time (hall_id, start_at, end_at)
) ENGINE=InnoDB;

-- 4. Расширение таблицы услуг/опций
ALTER TABLE options
  ADD COLUMN category  VARCHAR(50) NOT NULL DEFAULT 'equipment' AFTER title,
  ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER price;

-- 5. Таблица платежей
CREATE TABLE IF NOT EXISTS payments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  amount     DECIMAL(10,2) NOT NULL,
  method     ENUM('office','sbp') NOT NULL,
  status     ENUM('pending','paid','refunded') NOT NULL DEFAULT 'pending',
  paid_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_p_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Таблица промокодов
CREATE TABLE IF NOT EXISTS promo_codes (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code           VARCHAR(32) NOT NULL UNIQUE,
  discount_type  ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  discount_value DECIMAL(10,2) NOT NULL,
  valid_from     DATE NULL,
  valid_to       DATE NULL,
  usage_limit    INT UNSIGNED NULL,
  used_count     INT UNSIGNED NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Связь заявки с промокодом
ALTER TABLE bookings
  ADD CONSTRAINT fk_b_promo FOREIGN KEY (promo_code_id) REFERENCES promo_codes(id) ON DELETE SET NULL;

-- 7. Таблица уведомлений
CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  title      VARCHAR(150) NOT NULL,
  message    TEXT NOT NULL,
  link       VARCHAR(255) NULL,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_n_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_n_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- 8. Модерация отзывов
ALTER TABLE reviews
  ADD COLUMN is_approved TINYINT(1) NOT NULL DEFAULT 0 AFTER comment,
  ADD COLUMN updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP AFTER is_approved;

-- 9. Демо-данные для новых полей залов
UPDATE halls
SET area = 80, ceiling = 4.5,
    equipment = 'Софтбоксы, октобокс, стойки, циклорама',
    rules = 'Без еды и напитков в зале, сменная обувь, аренда с точностью до 30 минут',
    gallery = '["assets/img/hall-cyclorama.jpg"]'
WHERE title LIKE '%циклорамой%';

UPDATE halls
SET area = 45, ceiling = 3.2,
    equipment = 'RGB-панели, неоновые трубки, дым-машина',
    rules = 'Не оставлять включённым свет без оператора',
    gallery = '["assets/img/hall-neon.jpg"]'
WHERE title LIKE '%Неоновая%';

UPDATE halls
SET area = 60, ceiling = 3.8,
    equipment = 'Мебель, реквизит, торшеры, ковры',
    rules = 'Мебель возвращать на места',
    gallery = '["assets/img/hall-interior.jpg"]'
WHERE title LIKE '%Интерьерный%';

-- 10. Стартовые промокоды
INSERT INTO promo_codes (code, discount_type, discount_value, valid_from, valid_to, usage_limit) VALUES
('WELCOME10', 'percent', 10,  CURDATE(), DATE_ADD(CURDATE(), INTERVAL 60 DAY), 100),
('FLAT500',   'fixed',   500, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 50);