<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isTeacher()) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $course_id = (int)$input['id'];
    
    try {
        // Vérifier que le cours appartient à l'enseignant
        $sql = "SELECT file_path FROM courses WHERE id = ? AND teacher_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$course_id, $_SESSION['user_id']]);
        $course = $stmt->fetch();
        
        if ($course) {
            // Supprimer le fichier s'il existe
            if ($course['file_path'] && file_exists($course['file_path'])) {
                unlink($course['file_path']);
            }
            
            // Supprimer le cours de la base de données
            $sql = "DELETE FROM courses WHERE id = ? AND teacher_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$course_id, $_SESSION['user_id']]);
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cours non trouvé']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>