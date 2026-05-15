<?php
// =====================================================
// MUET HIRE - Database Helper Functions
// =====================================================

require_once __DIR__ . '/config.php';

function getUserById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getStudentProfile($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function getEmployerProfile($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM employer_profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function getJobById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT j.*, ep.company_name FROM jobs j JOIN employer_profiles ep ON ep.user_id = j.employer_id WHERE j.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getApplicationsByJob($jobId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT a.*, u.full_name, u.email, sp.university, sp.degree FROM applications a JOIN users u ON u.id = a.student_id LEFT JOIN student_profiles sp ON sp.user_id = u.id WHERE a.job_id = ? ORDER BY a.applied_at DESC");
    $stmt->execute([$jobId]);
    return $stmt->fetchAll();
}

function getApplicationById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT a.*, j.title as job_title, j.employer_id, u.full_name as student_name, u.email as student_email FROM applications a JOIN jobs j ON j.id = a.job_id JOIN users u ON u.id = a.student_id WHERE a.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}
?>