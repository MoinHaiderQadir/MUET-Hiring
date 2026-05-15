<?php
// =====================================================
// MUET HIRE - Configuration File
// =====================================================

// Error Reporting (Turn off in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session Configuration
session_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'muet_hire');

// Site Configuration
define('SITE_NAME', 'MUET Hire');
define('SITE_URL', 'http://localhost/MUET-Hire');
define('BASE_PATH', dirname(__DIR__));

// Upload Directories
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('RESUME_PATH', UPLOAD_PATH . 'resumes/');
define('OFFER_LETTER_PATH', UPLOAD_PATH . 'offer_letters/');

// Email Configuration (SMTP)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_FROM', 'noreply@muethire.com');
define('SMTP_FROM_NAME', 'MUET Hire Portal');

// Create upload directories if they don't exist
if (!file_exists(RESUME_PATH)) {
    mkdir(RESUME_PATH, 0777, true);
}
if (!file_exists(OFFER_LETTER_PATH)) {
    mkdir(OFFER_LETTER_PATH, 0777, true);
}

// Timezone
date_default_timezone_set('Asia/Karachi');

// Database Connection Function
function getDB() {
    static $db = null;
    if ($db === null) {
        try {
            $db = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Database Connection Failed: " . $e->getMessage());
        }
    }
    return $db;
}
?>