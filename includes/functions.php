<?php
// Fonctions utilitaires

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function generatePasswordHash($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

function isStudent() {
    return getUserType() === 'student';
}

function isTeacher() {
    return getUserType() === 'teacher';
}

function getUserFiliere() {
    return $_SESSION['filiere'] ?? null;
}

function createNotification($pdo, $user_id, $title, $message, $type = 'general') {
    $sql = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$user_id, $title, $message, $type]);
}

function getNotifications($pdo, $user_id, $limit = 10) {
    $sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

function markNotificationAsRead($pdo, $notification_id) {
    $sql = "UPDATE notifications SET is_read = TRUE WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$notification_id]);
}

function uploadFile($file, $upload_dir) {
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $filename = uniqid() . '_' . basename($file['name']);
    $filepath = $upload_dir . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return $filepath;
    }
    
    return false;
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

function getTimeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Il y a ' . $time . ' secondes';
    if ($time < 3600) return 'Il y a ' . floor($time/60) . ' minutes';
    if ($time < 86400) return 'Il y a ' . floor($time/3600) . ' heures';
    if ($time < 2592000) return 'Il y a ' . floor($time/86400) . ' jours';
    if ($time < 31536000) return 'Il y a ' . floor($time/2592000) . ' mois';
    
    return 'Il y a ' . floor($time/31536000) . ' ans';
}

function sendNotificationToFiliere($pdo, $filiere, $title, $message, $type = 'general') {
    $sql = "SELECT id FROM users WHERE filiere = ? AND user_type = 'student'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$filiere]);
    $students = $stmt->fetchAll();
    
    foreach ($students as $student) {
        createNotification($pdo, $student['id'], $title, $message, $type);
    }
}

function getSubjectsByFiliere($pdo, $filiere, $year, $semester) {
    $sql = "SELECT * FROM subjects WHERE filiere = ? AND year = ? AND semester = ? ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$filiere, $year, $semester]);
    return $stmt->fetchAll();
}

function getCoursesBySubject($pdo, $subject_id, $subject_type) {
    $sql = "SELECT c.*, u.first_name, u.last_name FROM courses c 
            JOIN users u ON c.teacher_id = u.id 
            WHERE c.id = ? AND c.subject_type = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$subject_id, $subject_type]);
    return $stmt->fetchAll();
}

function getGradesByStudent($pdo, $student_id, $year, $semester, $session_type) {
    $sql = "SELECT g.*, c.title as course_title, c.code as course_code 
            FROM grades g 
            JOIN courses c ON g.course_id = c.id 
            WHERE g.student_id = ? AND g.year = ? AND g.semester = ? AND g.session_type = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$student_id, $year, $semester, $session_type]);
    return $stmt->fetchAll();
}

function getScheduleByFiliere($pdo, $filiere, $year, $semester) {
    $sql = "SELECT s.*, u.first_name, u.last_name FROM schedules s 
            JOIN users u ON s.teacher_id = u.id 
            WHERE s.filiere = ? AND s.year = ? AND s.semester = ? 
            ORDER BY s.day_of_week, s.start_time";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$filiere, $year, $semester]);
    return $stmt->fetchAll();
}

function getForumMessages($pdo, $filiere, $limit = 20) {
    $sql = "SELECT fm.*, u.first_name, u.last_name, u.user_type 
            FROM forum_messages fm 
            JOIN users u ON fm.user_id = u.id 
            WHERE fm.filiere = ? 
            ORDER BY fm.created_at DESC 
            LIMIT ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$filiere, $limit]);
    return $stmt->fetchAll();
}

function getSharedFiles($pdo, $filiere, $limit = 20) {
    $sql = "SELECT sf.*, u.first_name, u.last_name 
            FROM shared_files sf 
            JOIN users u ON sf.user_id = u.id 
            WHERE sf.filiere = ? 
            ORDER BY sf.created_at DESC 
            LIMIT ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$filiere, $limit]);
    return $stmt->fetchAll();
}
?>