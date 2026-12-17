CREATE DATABASE IF NOT EXISTS unigate_db;
USE unigate_db;

-- 1. Events Table
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    venue VARCHAR(150) NOT NULL,
    event_date DATETIME NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    capacity INT NOT NULL
);

-- 2. Tickets Table (Tracks unique QR code & VALID/USED state)
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_code VARCHAR(50) UNIQUE NOT NULL,
    event_id INT NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    student_email VARCHAR(100) NOT NULL,
    status ENUM('VALID', 'USED') DEFAULT 'VALID',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- 3. Payments Table (Tracks Paystack Sandbox references)
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(100) UNIQUE NOT NULL,
    ticket_code VARCHAR(50) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_status VARCHAR(30) DEFAULT 'SUCCESS',
    paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample Campus Events
INSERT INTO events (title, venue, event_date, price, capacity) VALUES
('SRC Akwaaba Night', 'Main Auditorium', '2026-11-15 19:00:00', 30.00, 200),
('CompSci Tech Summit', 'ICT Lab Block', '2026-11-22 10:00:00', 15.00, 100),
('Hall Week Bonfire', 'Commonwealth Field', '2026-12-05 20:00:00', 50.00, 300);
