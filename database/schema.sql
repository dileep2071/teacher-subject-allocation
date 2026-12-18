-- AllocEdu Teacher Subject Allocation Management System
-- MySQL 8+ / MariaDB 10.4+; import resets the teacher_allocation database tables.
CREATE DATABASE IF NOT EXISTS teacher_allocation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE teacher_allocation;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS allocation_history;
DROP TABLE IF EXISTS allocations;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS academic_years;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS settings;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE departments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE academic_years (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(20) NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_current TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(30) NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher') NOT NULL DEFAULT 'teacher',
    department_id INT UNSIGNED NULL,
    qualification VARCHAR(150) NULL,
    max_periods INT UNSIGNED NOT NULL DEFAULT 16,
    address TEXT NULL,
    city VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    pincode VARCHAR(10) NULL,
    avatar VARCHAR(255) NULL,
    status ENUM('pending', 'active', 'blocked') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_users_role_status (role, status),
    INDEX idx_users_department (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subjects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    subject_type ENUM('theory', 'lab') NOT NULL DEFAULT 'theory',
    weekly_periods INT UNSIGNED NOT NULL DEFAULT 4,
    credits DECIMAL(3,1) NOT NULL DEFAULT 0.0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_subjects_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_subjects_department (department_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE classes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_id INT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL,
    program VARCHAR(100) NOT NULL,
    year_level INT UNSIGNED NOT NULL DEFAULT 1,
    section VARCHAR(10) NOT NULL DEFAULT 'A',
    strength INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_classes_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_class_department_name UNIQUE (department_id, name),
    INDEX idx_classes_department (department_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE allocations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(30) NOT NULL UNIQUE,
    academic_year_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    periods_per_week INT UNSIGNED NOT NULL,
    status ENUM('pending', 'active', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    request_reason TEXT NULL,
    admin_note TEXT NULL,
    created_by INT UNSIGNED NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_allocations_year FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_allocations_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_allocations_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_allocations_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_allocations_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_allocations_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_allocations_teacher_year (teacher_id, academic_year_id, status),
    INDEX idx_allocations_class_subject (class_id, subject_id, academic_year_id, status),
    INDEX idx_allocations_year_status (academic_year_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE allocation_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    allocation_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(40) NOT NULL,
    note VARCHAR(255) NULL,
    changed_by INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_allocation FOREIGN KEY (allocation_id) REFERENCES allocations(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_history_allocation (allocation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'replied') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_messages_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(30) NOT NULL DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_notifications_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    description VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO departments (name, code, description) VALUES
('Computer Science & Engineering', 'CSE', 'Computing, software, networks and information systems'),
('Electronics & Communication', 'ECE', 'Electronics, communication and embedded systems'),
('Mathematics', 'MATH', 'Pure and applied mathematics'),
('Management Studies', 'MBA', 'Business, analytics and management education');

INSERT INTO academic_years (name, start_date, end_date, is_current) VALUES
('2025-2026', '2025-06-01', '2026-05-31', 0),
('2026-2027', '2026-06-01', '2027-05-31', 1),
('2027-2028', '2027-06-01', '2028-05-31', 0);

-- Demo passwords: Admin@123, Teacher@123, Faculty@123.
INSERT INTO users (name, email, phone, password, role, qualification, max_periods, address, city, state, pincode, status)
VALUES ('Allocation Administrator', 'admin@allocedu.local', '9000000001', '$2y$12$NVgcN4gbi/cE9dnpddqoiu/9FiZe0qVJUcpTMVG2vJUY1P8uOaVra', 'admin', 'System Administrator', 0, 'Academic Block', 'Tirupati', 'Andhra Pradesh', '517501', 'active');

INSERT INTO users (employee_id, name, email, phone, password, role, department_id, qualification, max_periods, address, city, state, pincode, status)
SELECT 'CSE-1001', 'Dr. Demo Teacher', 'teacher@example.com', '9000000002', '$2y$12$..ahv3OtR55lVfvW8vFPIulZpikkimGAn26i66YRe2CTiWd.AoRQW', 'teacher', id, 'Ph.D. Computer Science', 16, '12, Faculty Residency', 'Tirupati', 'Andhra Pradesh', '517501', 'active' FROM departments WHERE code = 'CSE';

INSERT INTO users (employee_id, name, email, phone, password, role, department_id, qualification, max_periods, address, city, state, pincode, status)
SELECT 'ECE-1002', 'Prof. Faculty Demo', 'faculty@example.com', '9000000003', '$2y$12$bDyEXdpJ0usshf8CRLJlxeWGrB2Ah94gxriIY74HPTeibVZebnjXW', 'teacher', id, 'M.Tech Electronics', 14, '14, Faculty Residency', 'Tirupati', 'Andhra Pradesh', '517501', 'active' FROM departments WHERE code = 'ECE';

INSERT INTO users (employee_id, name, email, phone, password, role, department_id, qualification, max_periods, status)
SELECT 'MAT-1003', 'Dr. Mathematics Demo', 'math@example.com', '9000000004', '$2y$12$bDyEXdpJ0usshf8CRLJlxeWGrB2Ah94gxriIY74HPTeibVZebnjXW', 'teacher', id, 'Ph.D. Mathematics', 12, 'active' FROM departments WHERE code = 'MATH';

INSERT INTO users (employee_id, name, email, phone, password, role, department_id, qualification, max_periods, status)
SELECT 'MBA-1004', 'Pending Faculty Demo', 'pending@example.com', '9000000005', '$2y$12$bDyEXdpJ0usshf8CRLJlxeWGrB2Ah94gxriIY74HPTeibVZebnjXW', 'teacher', id, 'MBA', 12, 'pending' FROM departments WHERE code = 'MBA';

INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits)
SELECT id, 'Data Structures', 'CS201', 'theory', 4, 4.0 FROM departments WHERE code = 'CSE';
INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits)
SELECT id, 'Database Management Systems', 'CS202', 'theory', 4, 4.0 FROM departments WHERE code = 'CSE';
INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits)
SELECT id, 'Operating Systems', 'CS301', 'theory', 4, 4.0 FROM departments WHERE code = 'CSE';
INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits)
SELECT id, 'Networks Lab', 'CS302L', 'lab', 3, 2.0 FROM departments WHERE code = 'CSE';
INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits)
SELECT id, 'Digital Electronics', 'EC201', 'theory', 4, 4.0 FROM departments WHERE code = 'ECE';
INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits)
SELECT id, 'Signals & Systems', 'EC202', 'theory', 3, 3.0 FROM departments WHERE code = 'ECE';
INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits)
SELECT id, 'Engineering Mathematics', 'MA201', 'theory', 4, 4.0 FROM departments WHERE code = 'MATH';
INSERT INTO subjects (department_id, name, code, subject_type, weekly_periods, credits)
SELECT id, 'Business Analytics', 'MB301', 'theory', 3, 3.0 FROM departments WHERE code = 'MBA';

INSERT INTO classes (department_id, name, program, year_level, section, strength)
SELECT id, 'CSE-2A', 'B.Tech CSE', 2, 'A', 60 FROM departments WHERE code = 'CSE';
INSERT INTO classes (department_id, name, program, year_level, section, strength)
SELECT id, 'CSE-2B', 'B.Tech CSE', 2, 'B', 58 FROM departments WHERE code = 'CSE';
INSERT INTO classes (department_id, name, program, year_level, section, strength)
SELECT id, 'CSE-3A', 'B.Tech CSE', 3, 'A', 62 FROM departments WHERE code = 'CSE';
INSERT INTO classes (department_id, name, program, year_level, section, strength)
SELECT id, 'ECE-2A', 'B.Tech ECE', 2, 'A', 55 FROM departments WHERE code = 'ECE';
INSERT INTO classes (department_id, name, program, year_level, section, strength)
SELECT id, 'MATH-1A', 'B.Sc Mathematics', 1, 'A', 45 FROM departments WHERE code = 'MATH';
INSERT INTO classes (department_id, name, program, year_level, section, strength)
SELECT id, 'MBA-1A', 'MBA', 1, 'A', 50 FROM departments WHERE code = 'MBA';

INSERT INTO settings (setting_key, setting_value) VALUES
('site_name', 'AllocEdu'),
('institution_name', 'Demo Institute of Technology'),
('support_email', 'support@allocedu.local'),
('support_phone', '+91 90000 00000'),
('address', 'Tirupati, Andhra Pradesh, India'),
('announcement', 'Academic demo: teacher registrations require administrator approval.');

-- Sample allocations for the current academic year.
INSERT IGNORE INTO allocations (reference, academic_year_id, teacher_id, subject_id, class_id, periods_per_week, status, admin_note, created_by, reviewed_by, reviewed_at)
SELECT 'ALDEMO1001', y.id, u.id, s.id, c.id, 4, 'active', 'Sample active allocation', admin.id, admin.id, NOW()
FROM academic_years y JOIN users u ON u.email = 'teacher@example.com' JOIN subjects s ON s.code = 'CS201' JOIN classes c ON c.name = 'CSE-2A' JOIN users admin ON admin.email = 'admin@allocedu.local'
WHERE y.name = '2026-2027';

INSERT IGNORE INTO allocations (reference, academic_year_id, teacher_id, subject_id, class_id, periods_per_week, status, admin_note, created_by, reviewed_by, reviewed_at)
SELECT 'ALDEMO1002', y.id, u.id, s.id, c.id, 4, 'active', 'Sample active allocation', admin.id, admin.id, NOW()
FROM academic_years y JOIN users u ON u.email = 'teacher@example.com' JOIN subjects s ON s.code = 'CS202' JOIN classes c ON c.name = 'CSE-2B' JOIN users admin ON admin.email = 'admin@allocedu.local'
WHERE y.name = '2026-2027';

INSERT IGNORE INTO allocations (reference, academic_year_id, teacher_id, subject_id, class_id, periods_per_week, status, admin_note, created_by, reviewed_by, reviewed_at)
SELECT 'ALDEMO1003', y.id, u.id, s.id, c.id, 4, 'active', 'Sample active allocation', admin.id, admin.id, NOW()
FROM academic_years y JOIN users u ON u.email = 'faculty@example.com' JOIN subjects s ON s.code = 'EC201' JOIN classes c ON c.name = 'ECE-2A' JOIN users admin ON admin.email = 'admin@allocedu.local'
WHERE y.name = '2026-2027';

INSERT IGNORE INTO allocations (reference, academic_year_id, teacher_id, subject_id, class_id, periods_per_week, status, request_reason, created_by)
SELECT 'ALDEMO1004', y.id, u.id, s.id, c.id, 4, 'pending', 'I would like to handle Operating Systems for this class.', u.id
FROM academic_years y JOIN users u ON u.email = 'teacher@example.com' JOIN subjects s ON s.code = 'CS301' JOIN classes c ON c.name = 'CSE-3A'
WHERE y.name = '2026-2027';

INSERT IGNORE INTO allocations (reference, academic_year_id, teacher_id, subject_id, class_id, periods_per_week, status, admin_note, created_by, reviewed_by, reviewed_at)
SELECT 'ALDEMO1005', y.id, u.id, s.id, c.id, 3, 'cancelled', 'Previous-year sample record', admin.id, admin.id, NOW()
FROM academic_years y JOIN users u ON u.email = 'faculty@example.com' JOIN subjects s ON s.code = 'EC202' JOIN classes c ON c.name = 'ECE-2A' JOIN users admin ON admin.email = 'admin@allocedu.local'
WHERE y.name = '2025-2026';

INSERT INTO allocation_history (allocation_id, status, note, changed_by, created_at)
SELECT a.id, a.status, 'Demo allocation record', COALESCE(a.reviewed_by, a.created_by), a.created_at FROM allocations a
WHERE a.reference IN ('ALDEMO1001','ALDEMO1002','ALDEMO1003','ALDEMO1004','ALDEMO1005')
AND NOT EXISTS (SELECT 1 FROM allocation_history h WHERE h.allocation_id = a.id);

INSERT INTO notifications (user_id, title, message, type)
SELECT id, 'Welcome to AllocEdu', 'Your demo teacher account is ready. View allocations, workload and submit preference requests.', 'info'
FROM users WHERE email = 'teacher@example.com' AND NOT EXISTS (SELECT 1 FROM notifications n WHERE n.user_id = users.id AND n.title = 'Welcome to AllocEdu');
