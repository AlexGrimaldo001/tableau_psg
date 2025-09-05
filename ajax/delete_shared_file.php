<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $file_id = (int)$input['id'];
    
    try {
        // Vérifier que le fichier appartient à l'utilisateur
        $sql = "SELECT file_path FROM shared_files WHERE id = ? AND user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$file_id, $_SESSION['user_id']]);
        $file = $stmt->fetch();
        
        if ($file) {
            // Supprimer le fichier physique s'il existe
            if ($file['file_path'] && file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }
            
            // Supprimer l'enregistrement de la base de données
            $sql = "DELETE FROM shared_files WHERE id = ? AND user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$file_id, $_SESSION['user_id']]);
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Fichier non trouvé']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>