<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Vérifier si l'utilisateur est admin
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

if (!$is_admin) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $user_id = (int)$input['id'];
    $action = $input['action'];
    
    try {
        if ($action === 'verify') {
            $sql = "UPDATE users SET is_verified = TRUE WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Utilisateur vérifié avec succès']);
        } elseif ($action === 'reject') {
            $sql = "DELETE FROM users WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id]);
            
            echo json_encode(['success' => true, 'message' => 'Utilisateur rejeté et supprimé']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Action invalide']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
}
?>