-- Camping Gear Rental - MySQL schema (tanpa kredensial)
CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  username VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
);

CREATE TABLE equipment (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  category VARCHAR(255) NOT NULL,
  capacity INT UNSIGNED NULL,
  unit VARCHAR(30) NOT NULL DEFAULT 'buah',
  stock INT UNSIGNED NOT NULL,
  description TEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
);

CREATE TABLE rentals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  renter_name VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address TEXT NULL,
  pickup_date DATE NOT NULL,
  return_date DATE NOT NULL,
  status ENUM('dipesan','diambil','kembali','batal') NOT NULL DEFAULT 'dipesan',
  returned_at TIMESTAMP NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX rentals_status_dates_index(status,pickup_date,return_date),
  INDEX rentals_phone_index(phone)
);

CREATE TABLE rental_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rental_id BIGINT UNSIGNED NOT NOT NULL,
  equipment_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE(rental_id,equipment_id),
  FOREIGN KEY (rental_id) REFERENCES rentals(id) ON DELETE CASCADE,
  FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE RESTRICT
);

CREATE TABLE ai_recommendation_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  status VARCHAR(20) NOT NULL,
  prompt TEXT NOT NULL,
  response LONGTEXT NULL,
  error_message TEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
);

-- Sample seed data
INSERT INTO users(name,username,password) VALUES
('Petugas Camping Gear','petugas','$2y$10$KAIm4elYA93DrwpfFK.aFuiAQGFWguOaLoS.uPGZ32H6NOAlfnJZm');

INSERT INTO equipment(name,category,capacity,unit,stock,description) VALUES
('Tenda Kapasitas 4 Orang','Tenda',4,'buah',6,'Tenda dome kapasitas 4 orang'),
('Tas Gunung 60L','Tas',NULL,'buah',10,'Carrier kapasitas 60 liter'),
('Kompor Portable','Masak',NULL,'buah',8,'Kompor gas portable'),
('Sleeping Bag','Tidur',NULL,'buah',12,'Sleeping bag suhu sedang'),
('Headlamp','Penerangan',NULL,'buah',15,'Lampu kepala rechargeable'),
('Matras Lipat','Tidur',NULL,'buah',12,'Matras lipat ringan');
