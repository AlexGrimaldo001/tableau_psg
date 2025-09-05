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
    $schedule_id = (int)$input['id'];
    
    try {
        // Vérifier que l'horaire appartient à l'enseignant
        $sql = "SELECT id FROM schedules WHERE id = ? AND teacher_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$schedule_id, $_SESSION['user_id']]);
        
        if ($stmt->fetch()) {
            // Supprimer l'horaire de la base de données
            $sql = "DELETE FROM schedules WHERE id = ? AND teacher_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$schedule_id, $_SESSION['user_id']]);
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Horaire non trouvé']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>