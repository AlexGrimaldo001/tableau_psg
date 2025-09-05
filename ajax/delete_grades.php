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
    $grade_id = (int)$input['id'];
    
    try {
        // Vérifier que les notes appartiennent à l'enseignant
        $sql = "SELECT file_path FROM grades WHERE id = ? AND teacher_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$grade_id, $_SESSION['user_id']]);
        $grade = $stmt->fetch();
        
        if ($grade) {
            // Supprimer le fichier s'il existe
            if ($grade['file_path'] && file_exists($grade['file_path'])) {
                unlink($grade['file_path']);
            }
            
            // Supprimer toutes les notes associées
            $sql = "DELETE FROM grades WHERE id = ? AND teacher_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$grade_id, $_SESSION['user_id']]);
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Notes non trouvées']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>