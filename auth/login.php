<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    try {
        $sql = "SELECT * FROM users WHERE email = ? AND is_verified = TRUE";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user['user_type'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['filiere'] = $user['filiere'];
            $_SESSION['email'] = $user['email'];
            
            if ($user['user_type'] === 'student') {
                header('Location: ../student/dashboard.php');
            } else {
                header('Location: ../teacher/dashboard.php');
            }
            exit();
        } else {
            $_SESSION['error'] = "Email ou mot de passe incorrect, ou compte non vérifié.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Erreur de connexion: " . $e->getMessage();
    }
}

header('Location: ../index.php');
exit();
?>