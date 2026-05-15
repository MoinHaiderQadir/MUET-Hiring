<?php
// =====================================================
// MUET HIRE - General Helper Functions
// =====================================================

require_once __DIR__ . '/config.php';

// =====================================================
// AI Resume Analysis (Mock Intelligence)
// =====================================================

function analyzeResumeCompatibility($jobSkills, $studentSkills, $resumeText = '') {
    // Convert to arrays and clean
    $jobSkillsArray = array_map('trim', explode(',', strtolower($jobSkills)));
    $studentSkillsArray = array_map('trim', explode(',', strtolower($studentSkills)));
    
    // Calculate match percentage
    $matched = [];
    $missing = [];
    
    foreach ($jobSkillsArray as $skill) {
        if (in_array($skill, $studentSkillsArray)) {
            $matched[] = $skill;
        } else {
            $missing[] = $skill;
        }
    }
    
    $totalSkills = count($jobSkillsArray);
    $matchCount = count($matched);
    $score = $totalSkills > 0 ? round(($matchCount / $totalSkills) * 100) : 50;
    
    // Add some randomness to make it realistic
    $score = min(100, max(0, $score + rand(-5, 10)));
    
    // Generate recommendation
    if ($score >= 80) {
        $recommendation = "Strong Candidate";
        $strengths = "Excellent skill match! Candidate's profile aligns perfectly with job requirements.";
    } elseif ($score >= 60) {
        $recommendation = "Good Candidate";
        $strengths = "Candidate meets most key requirements. Good potential for the role.";
    } elseif ($score >= 40) {
        $recommendation = "Average Candidate";
        $strengths = "Candidate has some relevant skills but needs development in key areas.";
    } else {
        $recommendation = "Weak Candidate";
        $strengths = "Limited skill match. Consider other candidates with better alignment.";
    }
    
    return [
        'score' => $score,
        'matched' => $matched,
        'missing' => $missing,
        'strengths' => $strengths,
        'recommendation' => $recommendation
    ];
}

// =====================================================
// File Upload Helpers
// =====================================================

function uploadFile($file, $targetDir, $allowedTypes = ['pdf', 'doc', 'docx'], $maxSize = 5242880) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload failed. Error code: ' . $file['error']];
    }
    
    $fileName = basename($file['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    if (!in_array($fileExt, $allowedTypes)) {
        return ['success' => false, 'error' => 'Invalid file type. Allowed: ' . implode(', ', $allowedTypes)];
    }
    
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File too large. Max size: ' . ($maxSize / 1024 / 1024) . 'MB'];
    }
    
    $newFileName = time() . '_' . uniqid() . '.' . $fileExt;
    $targetPath = $targetDir . $newFileName;
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $newFileName, 'path' => $targetPath];
    }
    
    return ['success' => false, 'error' => 'Failed to save file.'];
}

// =====================================================
// Date Helpers
// =====================================================

function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

function timeAgo($timestamp) {
    $timeAgo = strtotime($timestamp);
    $currentTime = time();
    $timeDifference = $currentTime - $timeAgo;
    $seconds = $timeDifference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "Just Now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "yesterday" : "$days days ago";
    } else if ($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}

// =====================================================
// Statistics Functions
// =====================================================

function getTotalJobs() {
    $db = getDB();
    return $db->query("SELECT COUNT(*) FROM jobs WHERE is_active = 1 AND deadline >= CURDATE()")->fetchColumn();
}

function getTotalEmployers() {
    $db = getDB();
    return $db->query("SELECT COUNT(*) FROM users WHERE role = 'employer'")->fetchColumn();
}

function getTotalStudents() {
    $db = getDB();
    return $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
}

function getTotalApplications() {
    $db = getDB();
    return $db->query("SELECT COUNT(*) FROM applications")->fetchColumn();
}
?>