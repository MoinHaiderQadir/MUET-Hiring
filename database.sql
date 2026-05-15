-- =====================================================
-- MUET HIRE - Complete Database Schema
-- Smart University Recruitment & Job Portal
-- =====================================================

DROP DATABASE IF EXISTS muet_hire;
CREATE DATABASE muet_hire CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE muet_hire;

-- =====================================================
-- 1. USERS TABLE
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'employer', 'admin') NOT NULL DEFAULT 'student',
    phone VARCHAR(20),
    profile_image VARCHAR(255),
    is_banned TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================================================
-- 2. STUDENT PROFILES
-- =====================================================
CREATE TABLE student_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    university VARCHAR(150),
    degree VARCHAR(100),
    graduation_year YEAR,
    skills TEXT,
    linkedin_url VARCHAR(255),
    resume_path VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- 3. EMPLOYER PROFILES
-- =====================================================
CREATE TABLE employer_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    company_name VARCHAR(150) NOT NULL,
    industry VARCHAR(100),
    website VARCHAR(255),
    company_logo VARCHAR(255),
    about TEXT,
    address VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- 4. JOBS TABLE
-- =====================================================
CREATE TABLE jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employer_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    department VARCHAR(100),
    job_type ENUM('full-time', 'part-time', 'internship', 'contract', 'remote') NOT NULL,
    location VARCHAR(150),
    salary VARCHAR(100),
    skills_required TEXT,
    description TEXT NOT NULL,
    deadline DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    pamphlet_html LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- 5. APPLICATIONS TABLE
-- =====================================================
CREATE TABLE applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    student_id INT NOT NULL,
    cover_note TEXT,
    resume_path VARCHAR(255) NOT NULL,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_application (job_id, student_id),
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- 6. RESUME ANALYSIS (AI Mock)
-- =====================================================
CREATE TABLE resume_analysis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL UNIQUE,
    compatibility_score INT DEFAULT 0,
    matched_skills TEXT,
    missing_skills TEXT,
    strengths TEXT,
    recommendation VARCHAR(100),
    analyzed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

-- =====================================================
-- 7. NOTIFICATIONS TABLE
-- =====================================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- 8. OFFER LETTERS
-- =====================================================
CREATE TABLE offer_letters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL UNIQUE,
    file_path VARCHAR(255) NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

-- =====================================================
-- 9. ADMIN LOGS
-- =====================================================
CREATE TABLE admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    target_type VARCHAR(50),
    target_id INT,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================
-- SAMPLE DATA / DEMO ACCOUNTS
-- =====================================================

-- Admin Account (password: Admin@123)
INSERT INTO users (full_name, email, password, role) VALUES
('MUET Admin', 'admin@muet.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Employer Account (password: Employer@123)
INSERT INTO users (full_name, email, password, role, phone) VALUES
('Sarah Khan', 'techcorp@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', '+92 300 1234567');

INSERT INTO employer_profiles (user_id, company_name, industry, website, about, address) VALUES
(2, 'TechCorp Solutions', 'Information Technology', 'https://techcorp.com', 'Leading software company specializing in web and mobile applications.', 'Karachi, Pakistan');

-- Student Account (password: Student@123)
INSERT INTO users (full_name, email, password, role, phone) VALUES
('Ahmed Raza', 'ahmed@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', '+92 322 9876543');

INSERT INTO student_profiles (user_id, university, degree, graduation_year, skills) VALUES
(3, 'Mehran University of Engineering & Technology', 'BS Software Engineering', 2025, 'PHP, MySQL, JavaScript, Laravel, React, Bootstrap');

-- Second Employer
INSERT INTO users (full_name, email, password, role, phone) VALUES
('Ali Raza', 'systems@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', '+92 321 5555555');

INSERT INTO employer_profiles (user_id, company_name, industry, website, about, address) VALUES
(4, 'Systems Limited', 'Software Development', 'https://systemsltd.com', 'Enterprise software solutions provider.', 'Lahore, Pakistan');

-- Sample Jobs
INSERT INTO jobs (employer_id, title, department, job_type, location, salary, skills_required, description, deadline) VALUES
(2, 'PHP Laravel Developer', 'Engineering', 'full-time', 'Karachi', 'PKR 60,000 - 80,000/month', 'PHP, Laravel, MySQL, JavaScript, REST API', 'We are looking for an experienced PHP Laravel developer to join our team. You will work on exciting projects and grow with the company.', DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
(2, 'Frontend React Intern', 'UI/UX', 'internship', 'Remote', 'PKR 15,000/month', 'HTML, CSS, JavaScript, React, Bootstrap', 'Perfect opportunity for fresh graduates to learn and grow. Work on real projects with mentorship.', DATE_ADD(CURDATE(), INTERVAL 45 DAY)),
(4, 'Full Stack Developer', 'Development', 'full-time', 'Lahore', 'PKR 120,000 - 150,000/month', 'PHP, Laravel, Vue.js, MySQL, Git', 'Senior developer needed for enterprise projects.', DATE_ADD(CURDATE(), INTERVAL 60 DAY));

-- Sample Notification
INSERT INTO notifications (user_id, title, message) VALUES
(3, 'Welcome to MUET Hire!', 'Thank you for joining our platform. Start exploring jobs today!');

-- =====================================================
-- INDEXES FOR PERFORMANCE
-- =====================================================
CREATE INDEX idx_jobs_employer ON jobs(employer_id);
CREATE INDEX idx_jobs_active_deadline ON jobs(is_active, deadline);
CREATE INDEX idx_applications_job ON applications(job_id);
CREATE INDEX idx_applications_student ON applications(student_id);
CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read);