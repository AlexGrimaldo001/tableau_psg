<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_type = sanitizeInput($_POST['user_type']);
    $first_name = sanitizeInput($_POST['first_name']);
    $last_name = sanitizeInput($_POST['last_name']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $student_number = sanitizeInput($_POST['student_number']);
    $filiere = sanitizeInput($_POST['filiere']);
    
    // Validation
    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Les mots de passe ne correspondent pas.";
        header('Location: ../index.php');
        exit();
    }
    
    if (strlen($password) < 6) {
        $_SESSION['error'] = "Le mot de passe doit contenir au moins 6 caractères.";
        header('Location: ../index.php');
        exit();
    }
    
    try {
        // Vérifier si l'email existe déjà
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Cette adresse email est déjà utilisée.";
            header('Location: ../index.php');
            exit();
        }
        
        // Vérifier si le numéro d'étudiant existe déjà
        $sql = "SELECT id FROM users WHERE student_number = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$student_number]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Ce numéro d'étudiant/enseignant est déjà utilisé.";
            header('Location: ../index.php');
            exit();
        }
        
        // Gérer l'upload du reçu de paiement
        $payment_receipt = null;
        if (isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/payment_receipts/';
            $payment_receipt = uploadFile($_FILES['payment_receipt'], $upload_dir);
        }
        
        // Insérer l'utilisateur
        $sql = "INSERT INTO users (user_type, first_name, last_name, email, password, student_number, filiere, payment_receipt) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $hashed_password = generatePasswordHash($password);
        
        $stmt->execute([
            $user_type, $first_name, $last_name, $email, 
            $hashed_password, $student_number, $filiere, $payment_receipt
        ]);
        
        $_SESSION['success'] = "Compte créé avec succès! Votre compte sera vérifié par l'administration.";
        
    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur lors de la création du compte: " . $e->getMessage();
    }
}

header('Location: ../index.php');
exit();
?>