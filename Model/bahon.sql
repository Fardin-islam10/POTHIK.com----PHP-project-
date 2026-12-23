-- POTHIK database (the database itself is still named "bahon")
-- Import in phpMyAdmin (Import tab) or run:  mysql -u root < bahon.sql
-- Running it again deletes and recreates everything.
--
-- Test logins (all use the password 123456):
--   admin@pothik.com.bd         Admin
--   sabbir.ahmed@pothik.com.bd  Accounts
--   karim.mia@pothik.com.bd     Driver
--   rahim.uddin@gmail.com      Passenger

DROP DATABASE IF EXISTS bahon;
CREATE DATABASE bahon CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bahon;


-- Everyone who can log in. Drivers also have a phone and license.
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('Passenger', 'Driver', 'Accounts', 'Admin') NOT NULL,
    phone       VARCHAR(20),
    license_no  VARCHAR(30),
    status      ENUM('Active', 'Pending', 'Blocked') NOT NULL DEFAULT 'Active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE vehicles (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    number  VARCHAR(50) NOT NULL UNIQUE,
    type    ENUM('Bus', 'Minibus', 'Car') NOT NULL,
    seats   INT NOT NULL,
    status  ENUM('Active', 'Maintenance') NOT NULL DEFAULT 'Active'
);

CREATE TABLE routes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    from_place  VARCHAR(100) NOT NULL,
    to_place    VARCHAR(100) NOT NULL,
    fare        DECIMAL(10, 2) NOT NULL
);

CREATE TABLE trips (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    route_id    INT NOT NULL,
    vehicle_id  INT NOT NULL,
    driver_id   INT NOT NULL,
    departure   DATETIME NOT NULL,
    status      ENUM('Scheduled', 'InProgress', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
    FOREIGN KEY (route_id)   REFERENCES routes(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (driver_id)  REFERENCES users(id)
);

CREATE TABLE bookings (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    passenger_id  INT NOT NULL,
    trip_id       INT NOT NULL,
    seats         INT NOT NULL,
    seat_numbers  VARCHAR(200) NOT NULL,       -- e.g. "1A, 1B"
    amount        DECIMAL(10, 2) NOT NULL,
    status        ENUM('Pending', 'Confirmed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (passenger_id) REFERENCES users(id),
    FOREIGN KEY (trip_id)      REFERENCES trips(id)
) AUTO_INCREMENT = 1001;

-- Passengers add payments; the accounts team checks them (Paid / Rejected)
-- and refunds paid bookings that were cancelled.
CREATE TABLE payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    booking_id      INT NOT NULL,
    amount          DECIMAL(10, 2) NOT NULL,
    method          ENUM('bKash', 'Nagad', 'Rocket', 'Card', 'Cash') NOT NULL,
    transaction_id  VARCHAR(50),                       -- empty for Cash
    status          ENUM('Pending', 'Paid', 'Rejected', 'Refunded') NOT NULL DEFAULT 'Pending',
    checked_by      INT,                               -- accounts staff who marked it Paid / Rejected
    checked_at      DATETIME,
    refund_fee      DECIMAL(10, 2) NOT NULL DEFAULT 0, -- kept by the company when refunded
    refunded_at     DATETIME,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (checked_by) REFERENCES users(id)
) AUTO_INCREMENT = 2001;

-- Money the company spends. vehicle_id is set for fuel / maintenance of one bus.
CREATE TABLE expenses (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    type         ENUM('Fuel', 'Maintenance', 'Salary', 'Toll', 'Office', 'Other') NOT NULL,
    amount       DECIMAL(10, 2) NOT NULL,
    vehicle_id   INT,
    description  VARCHAR(200) NOT NULL,
    spent_on     DATE NOT NULL,
    added_by     INT NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (added_by)   REFERENCES users(id)
);

CREATE TABLE complaints (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    subject     VARCHAR(200) NOT NULL,
    status      ENUM('Open', 'Resolved') NOT NULL DEFAULT 'Open',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE notices (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    audience    ENUM('Everyone', 'Passengers', 'Drivers', 'Accounts') NOT NULL,
    message     TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Always exactly one row (id = 1).
CREATE TABLE settings (
    id             INT PRIMARY KEY,
    company_name   VARCHAR(100) NOT NULL,
    support_phone  VARCHAR(20) NOT NULL,
    cancel_hours   INT NOT NULL,
    max_seats      INT NOT NULL,
    cancel_fee     INT NOT NULL DEFAULT 10       -- % kept when a paid booking is refunded
);


-- ================= Sample data =================

-- Password for every sample user: 123456
SET @pw = '$2y$10$Jiog0OqgnyOnFTKZ9W9Dpu1oB6EoLa.PidVk12cGTdjKaAkkd2cui';

INSERT INTO users (name, email, password, role, phone, license_no, status) VALUES
('Admin',          'admin@pothik.com.bd',          @pw, 'Admin',     NULL,           NULL,              'Active'),
('Sabbir Ahmed',   'sabbir.ahmed@pothik.com.bd',   @pw, 'Accounts',  NULL,           NULL,              'Active'),
('Karim Mia',      'karim.mia@pothik.com.bd',      @pw, 'Driver',    '01711-234567', 'DK0123456L00001', 'Active'),
('Jamal Hossain',  'jamal.hossain@pothik.com.bd',  @pw, 'Driver',    '01819-456789', 'DK0234567L00002', 'Active'),
('Abdul Malek',    'abdul.malek@pothik.com.bd',    @pw, 'Driver',    '01912-345678', 'CT0345678L00003', 'Active'),
('Shahidul Islam', 'shahidul.islam@pothik.com.bd', @pw, 'Driver',    '01552-678901', 'DK0456789L00004', 'Blocked'),
('Rafiq Sarkar',   'rafiq.sarkar@gmail.com',      @pw, 'Driver',    '01633-112233', 'DK0567890L00005', 'Pending'),
('Rahim Uddin',    'rahim.uddin@gmail.com',       @pw, 'Passenger', '01711-000111', NULL,              'Active'),
('Fatema Begum',   'fatema.begum@yahoo.com',      @pw, 'Passenger', '01811-000222', NULL,              'Active'),
('Tanvir Hasan',   'tanvir.hasan@gmail.com',      @pw, 'Passenger', '01911-000333', NULL,              'Blocked'),
('Nusrat Jahan',   'nusrat.jahan@gmail.com',      @pw, 'Passenger', '01511-000444', NULL,              'Active');

INSERT INTO vehicles (number, type, seats, status) VALUES
('DHAKA METRO-BA 11-2345',  'Bus',     40, 'Active'),
('DHAKA METRO-JA 14-0789',  'Minibus', 28, 'Active'),
('CHATTA METRO-BA 12-5566', 'Bus',     40, 'Maintenance'),
('DHAKA METRO-GA 27-1122',  'Car',      4, 'Active');

INSERT INTO routes (from_place, to_place, fare) VALUES
('Gulistan',  'Mirpur 10',   35),
('Motijheel', 'Uttara',      50),
('Dhaka',     'Chattogram',  1200),
('Dhaka',     'Sylhet',      850),
('Dhaka',     'Cox''s Bazar', 1500),
('Dhaka',     'Rajshahi',    750);

-- Trip times are based on the day you import, so the dashboard always has "today" trips.
INSERT INTO trips (route_id, vehicle_id, driver_id, departure, status) VALUES
(1, 2, 4, TIMESTAMP(CURDATE(), '08:00:00'),                       'Completed'),
(3, 1, 3, TIMESTAMP(CURDATE(), '09:30:00'),                       'InProgress'),
(2, 2, 4, TIMESTAMP(CURDATE(), '13:00:00'),                       'Scheduled'),
(4, 4, 5, TIMESTAMP(CURDATE(), '22:30:00'),                       'Scheduled'),
(6, 1, 3, TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '07:00:00'),      'Scheduled'),
(5, 1, 5, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '21:00:00'),      'Cancelled');

INSERT INTO bookings (passenger_id, trip_id, seats, seat_numbers, amount, status) VALUES
(8,  2, 2, '1A, 1B',     2400, 'Confirmed'),
(9,  4, 1, '1A',          850, 'Confirmed'),
(11, 5, 3, '2A, 2B, 2C', 2250, 'Pending'),
(10, 6, 2, '3A, 3B',     3000, 'Cancelled'),
(8,  1, 1, '4D',           35, 'Confirmed'),
(11, 3, 1, '2C',           50, 'Pending'),
(9,  6, 1, '4A',         1500, 'Cancelled');

-- 2006 reuses the transaction ID of 2001, so the accounts team sees a duplicate warning.
-- 2007 is a paid booking whose trip was cancelled, so it waits for a refund.
INSERT INTO payments (booking_id, amount, method, transaction_id, status, checked_by, checked_at, refund_fee, refunded_at, created_at) VALUES
(1001, 2400, 'bKash',  'BK8F3K2L9Q', 'Paid',     2, NOW() - INTERVAL 1 DAY, 0,   NULL,                   NOW() - INTERVAL 1 DAY),
(1002,  850, 'Nagad',  'NG77TR5521', 'Paid',     2, NOW() - INTERVAL 1 DAY, 0,   NULL,                   NOW() - INTERVAL 1 DAY),
(1003, 2250, 'Rocket', 'RK10293847', 'Pending',  NULL, NULL,                0,   NULL,                   NOW() - INTERVAL 3 HOUR),
(1004, 3000, 'bKash',  'BK2M9X4P1Z', 'Refunded', 2, NOW() - INTERVAL 3 DAY, 300, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 3 DAY),
(1005,   35, 'Cash',   NULL,         'Paid',     2, NOW(),                  0,   NULL,                   NOW()),
(1006,   50, 'bKash',  'BK8F3K2L9Q', 'Pending',  NULL, NULL,                0,   NULL,                   NOW() - INTERVAL 1 HOUR),
(1007, 1500, 'Nagad',  'NG4K8P2W6Z', 'Paid',     2, NOW() - INTERVAL 2 DAY, 0,   NULL,                   NOW() - INTERVAL 2 DAY);

INSERT INTO expenses (type, amount, vehicle_id, description, spent_on, added_by) VALUES
('Fuel',        6500, 1,    'Diesel 60 L, Sayedabad pump',          CURDATE(),                     2),
('Fuel',        3200, 2,    'Diesel 30 L',                          CURDATE() - INTERVAL 1 DAY,    2),
('Maintenance', 8500, 3,    'Brake pads and oil change',            CURDATE() - INTERVAL 3 DAY,    2),
('Toll',         950, 1,    'Padma Bridge toll, Dhaka → Khulna',    CURDATE() - INTERVAL 2 DAY,    2),
('Salary',     18000, NULL, 'Driver salary: Karim Mia',             CURDATE() - INTERVAL 5 DAY,    2),
('Office',      1200, NULL, 'Counter printer paper and ink',        CURDATE() - INTERVAL 4 DAY,    2);

INSERT INTO complaints (user_id, subject, status, created_at) VALUES
(9,  'AC not working on Dhaka → Sylhet bus',  'Open',     NOW() - INTERVAL 2 DAY),
(8,  'Overcharged by conductor at Gulistan',  'Resolved', NOW() - INTERVAL 4 DAY),
(10, 'Rude behaviour by driver',              'Resolved', NOW() - INTERVAL 7 DAY),
(11, 'Bus left Sayedabad 40 minutes late',    'Open',     NOW() - INTERVAL 1 DAY);

INSERT INTO notices (title, audience, message, created_at) VALUES
('Victory Day schedule',               'Everyone',   'Extra trips on 16 December. Book early.',                                                NOW()),
('Monthly collection report',          'Accounts',   'Submit the monthly collection report by the last day of the month.',                    NOW() - INTERVAL 1 DAY),
('Fare update for Dhaka → Chattogram', 'Passengers', 'New fare is BDT 1200.',                                                                   NOW() - INTERVAL 2 DAY),
('Road closure at Jatrabari',          'Drivers',    'Jatrabari crossing is closed for road work. Use the Hanif Flyover.',                     NOW() - INTERVAL 4 DAY);

INSERT INTO settings (id, company_name, support_phone, cancel_hours, max_seats, cancel_fee) VALUES
(1, 'Pothik Transport', '01700-000000', 6, 4, 10);
