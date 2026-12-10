CREATE DATABASE IF NOT EXISTS hotel_reservation_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_reservation_db;

CREATE TABLE IF NOT EXISTS admins (
  admin_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customers (
  customer_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(25) NOT NULL,
  address VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS room_types (
  type_id INT AUTO_INCREMENT PRIMARY KEY,
  type_name VARCHAR(60) NOT NULL UNIQUE,
  description VARCHAR(255),
  base_price DECIMAL(10,2) NOT NULL,
  capacity INT NOT NULL,
  CHECK (base_price >= 0),
  CHECK (capacity > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
  room_id INT AUTO_INCREMENT PRIMARY KEY,
  room_number VARCHAR(10) NOT NULL UNIQUE,
  type_id INT NOT NULL,
  floor_number INT NOT NULL DEFAULT 1,
  room_status ENUM('Available','Maintenance') NOT NULL DEFAULT 'Available',
  FOREIGN KEY (type_id) REFERENCES room_types(type_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
  reservation_id INT AUTO_INCREMENT PRIMARY KEY,
  booking_code VARCHAR(20) NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  room_id INT NOT NULL,
  check_in DATE NOT NULL,
  check_out DATE NOT NULL,
  guests INT NOT NULL DEFAULT 1,
  total_amount DECIMAL(10,2) NOT NULL,
  booking_status ENUM('Confirmed','Cancelled','Checked-in','Completed') NOT NULL DEFAULT 'Confirmed',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_res_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_res_room FOREIGN KEY (room_id) REFERENCES rooms(room_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CHECK (check_out > check_in),
  CHECK (guests > 0),
  CHECK (total_amount >= 0),
  INDEX idx_res_room_dates (room_id, check_in, check_out),
  INDEX idx_res_customer (customer_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_method ENUM('Cash','Card','Bank Transfer','Online') NOT NULL,
  payment_status ENUM('Paid','Pending','Refunded') NOT NULL DEFAULT 'Pending',
  payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CHECK (amount >= 0),
  INDEX idx_payment_reservation (reservation_id)
) ENGINE=InnoDB;

-- Demo room categories
INSERT IGNORE INTO room_types (type_name, description, base_price, capacity) VALUES
('Standard', 'Comfortable room for everyday stays', 6500.00, 2),
('Deluxe', 'Spacious room with upgraded amenities', 9500.00, 3),
('Suite', 'Premium suite with separate sitting area', 15000.00, 4);

-- Demo rooms
INSERT IGNORE INTO rooms (room_number, type_id, floor_number, room_status) VALUES
('101', 1, 1, 'Available'), ('102', 1, 1, 'Available'),
('201', 2, 2, 'Available'), ('202', 2, 2, 'Available'),
('301', 3, 3, 'Available'), ('302', 3, 3, 'Maintenance');

-- Demo admin. Username: admin | Password: admin123
INSERT IGNORE INTO admins (username, password_hash, full_name) VALUES
('admin', '$2y$12$vAeNIEHQiacDD6bYTSGbHuczsfiTtmAJDEfmSvGTgWLOULLmfEJ2y', 'Hotel Administrator');
