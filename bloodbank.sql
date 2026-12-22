-- Blood Bank Management System (BBMS)
-- Database schema and sample data
-- Import in phpMyAdmin or run: mysql -u root < bloodbank.sql

DROP DATABASE IF EXISTS bloodbank;
CREATE DATABASE bloodbank CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bloodbank;

-- 1. Staff who log in to the system
CREATE TABLE users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,           -- stored with password_hash()
    role        ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Registered blood donors
CREATE TABLE donors (
    donor_id    INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    gender      ENUM('Male','Female','Other') NOT NULL,
    dob         DATE NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    weight_kg   DECIMAL(5,1) NOT NULL,
    phone       VARCHAR(15) NOT NULL UNIQUE,
    address     VARCHAR(150) NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Each donation produces one blood bag (unit) in stock
CREATE TABLE donations (
    donation_id   INT AUTO_INCREMENT PRIMARY KEY,
    bag_no        VARCHAR(20) NOT NULL UNIQUE,
    donor_id      INT NOT NULL,
    blood_group   ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    hemoglobin    DECIMAL(4,1) NOT NULL,
    donation_date DATE NOT NULL,
    expiry_date   DATE NOT NULL,                 -- donation_date + 35 days (whole blood, CPDA-1)
    status        ENUM('Available','Issued','Discarded') NOT NULL DEFAULT 'Available',
    recorded_by   INT NOT NULL,
    FOREIGN KEY (donor_id)    REFERENCES donors(donor_id) ON DELETE RESTRICT,
    FOREIGN KEY (recorded_by) REFERENCES users(user_id)
);

-- 4. Requests from hospitals / patients
CREATE TABLE blood_requests (
    request_id    INT AUTO_INCREMENT PRIMARY KEY,
    patient_name  VARCHAR(100) NOT NULL,
    hospital      VARCHAR(120) NOT NULL,
    blood_group   ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    units         TINYINT NOT NULL,
    contact       VARCHAR(15) NOT NULL,
    request_date  DATE NOT NULL,
    status        ENUM('Pending','Fulfilled','Rejected') NOT NULL DEFAULT 'Pending',
    created_by    INT NOT NULL,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- 5. Which bag was issued against which request
CREATE TABLE issues (
    issue_id    INT AUTO_INCREMENT PRIMARY KEY,
    request_id  INT NOT NULL,
    donation_id INT NOT NULL UNIQUE,
    issue_date  DATE NOT NULL,
    issued_by   INT NOT NULL,
    FOREIGN KEY (request_id)  REFERENCES blood_requests(request_id),
    FOREIGN KEY (donation_id) REFERENCES donations(donation_id),
    FOREIGN KEY (issued_by)   REFERENCES users(user_id)
);

-- ---------------------------------------------------------------
-- Sample data
-- Default logins:  admin / admin123    staff / staff123
-- ---------------------------------------------------------------
INSERT INTO users (full_name, username, password, role) VALUES
('System Administrator', 'admin', '$2y$10$vgxKUSaS.OBaOALv3VpcH.M/kG3WKyWfmHjV9ulKWeCVjSvLVs90S', 'admin'),
('Blood Bank Staff',     'staff', '$2y$10$qNgqxCqllo2rfGC0WWBv6OQ2mJW4M2aLOIMPWTqtZ529JJ3e68pKi', 'staff');

INSERT INTO donors (full_name, gender, dob, blood_group, weight_kg, phone, address) VALUES
('Ram Bahadur Thapa', 'Male',   '1995-04-12', 'O+',  65.0, '9847011111', 'Ghorahi-15, Dang'),
('Sita Kumari KC',    'Female', '1998-09-03', 'A+',  52.5, '9857022222', 'Tulsipur-6, Dang'),
('Hari Prasad Sharma','Male',   '1988-01-20', 'B+',  70.0, '9847033333', 'Lamahi-4, Dang'),
('Gita Chaudhary',    'Female', '2000-06-15', 'AB+', 48.0, '9867044444', 'Ghorahi-14, Dang'),
('Bikash Oli',        'Male',   '1992-11-30', 'O-',  68.0, '9847055555', 'Ghorahi-10, Dang'),
('Manisha Pun',       'Female', '1997-02-08', 'A-',  50.0, '9857066666', 'Tulsipur-2, Dang'),
('Suresh Yadav',      'Male',   '1990-07-22', 'B-',  74.5, '9847077777', 'Rapti-3, Dang'),
('Anita Gharti',      'Female', '1999-12-01', 'AB-', 47.0, '9867088888', 'Ghorahi-17, Dang');

-- Stock dates are relative to today, so the demo always shows fresh, expiring and expired units
INSERT INTO donations (bag_no, donor_id, blood_group, hemoglobin, donation_date, expiry_date, status, recorded_by) VALUES
('BB-0001', 1, 'O+',  14.2, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 40 DAY), INTERVAL 35 DAY), 'Available', 2),
('BB-0002', 2, 'A+',  13.1, DATE_SUB(CURDATE(), INTERVAL 31 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 31 DAY), INTERVAL 35 DAY), 'Available', 2),
('BB-0003', 3, 'B+',  15.0, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 20 DAY), INTERVAL 35 DAY), 'Available', 2),
('BB-0004', 4, 'AB+', 12.8, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 12 DAY), INTERVAL 35 DAY), 'Available', 2),
('BB-0005', 5, 'O-',  14.6, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 10 DAY), INTERVAL 35 DAY), 'Available', 2),
('BB-0006', 6, 'A-',  12.9, DATE_SUB(CURDATE(), INTERVAL 7 DAY),  DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 7 DAY),  INTERVAL 35 DAY), 'Available', 2),
('BB-0007', 7, 'B-',  15.3, DATE_SUB(CURDATE(), INTERVAL 5 DAY),  DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 5 DAY),  INTERVAL 35 DAY), 'Available', 2),
('BB-0008', 8, 'AB-', 13.0, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 3 DAY),  INTERVAL 35 DAY), 'Available', 2);

INSERT INTO blood_requests (patient_name, hospital, blood_group, units, contact, request_date, status, created_by) VALUES
('Kamala Rana',  'Rapti Provincial Hospital, Tulsipur', 'O+', 1, '9847099999', CURDATE(), 'Pending', 2),
('Dipak Khadka', 'Ghorahi Hospital, Dang',             'B+', 2, '9857012345', CURDATE(), 'Pending', 2);
