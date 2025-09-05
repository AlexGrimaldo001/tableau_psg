<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

if (!isset($_GET['file'])) {
    header('HTTP/1.0 404 Not Found');
    exit('Fichier non trouvé');
}

$file_path = $_GET['file'];

// Vérifier que le fichier existe
if (!file_exists($file_path)) {
    header('HTTP/1.0 404 Not Found');
    exit('Fichier non trouvé');
}

// Vérifier que l'utilisateur a le droit d'accéder à ce fichier
$allowed = false;

// Vérifier si c'est un cours
$sql = "SELECT c.*, u.filiere as user_filiere FROM courses c 
        JOIN users u ON c.teacher_id = u.id 
        WHERE c.file_path = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$file_path]);
$course = $stmt->fetch();

if ($course && $course['user_filiere'] === $_SESSION['filiere']) {
    $allowed = true;
}

// Vérifier si c'est une note
if (!$allowed) {
    $sql = "SELECT g.*, u.filiere as user_filiere FROM grades g 
            JOIN users u ON g.teacher_id = u.id 
            WHERE g.file_path = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$file_path]);
    $grade = $stmt->fetch();
    
    if ($grade && $grade['user_filiere'] === $_SESSION['filiere']) {
        $allowed = true;
    }
}

// Vérifier si c'est un fichier partagé
if (!$allowed) {
    $sql = "SELECT sf.*, u.filiere as user_filiere FROM shared_files sf 
            JOIN users u ON sf.user_id = u.id 
            WHERE sf.file_path = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$file_path]);
    $shared_file = $stmt->fetch();
    
    if ($shared_file && $shared_file['user_filiere'] === $_SESSION['filiere']) {
        $allowed = true;
    }
}

// Vérifier si c'est un message du forum
if (!$allowed) {
    $sql = "SELECT fm.*, u.filiere as user_filiere FROM forum_messages fm 
            JOIN users u ON fm.user_id = u.id 
            WHERE fm.file_path = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$file_path]);
    $forum_message = $stmt->fetch();
    
    if ($forum_message && $forum_message['user_filiere'] === $_SESSION['filiere']) {
        $allowed = true;
    }
}

if (!$allowed) {
    header('HTTP/1.0 403 Forbidden');
    exit('Accès refusé');
}

// Déterminer le type MIME
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $file_path);
finfo_close($finfo);

// Déterminer le nom du fichier
$filename = basename($file_path);

// Envoyer le fichier
header('Content-Type: ' . $mime_type);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

readfile($file_path);
exit();
?>