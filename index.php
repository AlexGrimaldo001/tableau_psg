<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirection si déjà connecté
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] === 'student') {
        header('Location: student/dashboard.php');
    } else {
        header('Location: teacher/dashboard.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduConnect - Plateforme Universitaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-gradient-primary">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12 col-md-9">
                <div class="card o-hidden border-0 shadow-lg my-5">
                    <div class="card-body p-0">
                        <div class="row">
                            <div class="col-lg-6 d-none d-lg-block bg-login-image"></div>
                            <div class="col-lg-6">
                                <div class="p-5">
                                    <div class="text-center">
                                        <h1 class="h4 text-gray-900 mb-4">EduConnect</h1>
                                        <p class="text-muted">Plateforme Universitaire Interactive</p>
                                    </div>
                                    
                                    <!-- Sélection du type d'utilisateur -->
                                    <div class="text-center mb-4">
                                        <div class="btn-group" role="group">
                                            <input type="radio" class="btn-check" name="userType" id="student" value="student" checked>
                                            <label class="btn btn-outline-primary" for="student">
                                                <i class="fas fa-user-graduate me-2"></i>Étudiant
                                            </label>
                                            
                                            <input type="radio" class="btn-check" name="userType" id="teacher" value="teacher">
                                            <label class="btn btn-outline-primary" for="teacher">
                                                <i class="fas fa-chalkboard-teacher me-2"></i>Enseignant
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Formulaire de connexion -->
                                    <form class="user" id="loginForm" method="POST" action="auth/login.php">
                                        <div class="form-group mb-3">
                                            <input type="email" class="form-control form-control-user" name="email" 
                                                   placeholder="Adresse email" required>
                                        </div>
                                        <div class="form-group mb-3">
                                            <input type="password" class="form-control form-control-user" name="password" 
                                                   placeholder="Mot de passe" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-user btn-block w-100">
                                            <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                                        </button>
                                    </form>
                                    
                                    <hr>
                                    
                                    <div class="text-center">
                                        <a class="small" href="#" data-bs-toggle="modal" data-bs-target="#registerModal">
                                            Créer un compte
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal d'inscription -->
    <div class="modal fade" id="registerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Créer un compte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="registerForm" method="POST" action="auth/register.php">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Type de compte</label>
                                    <select class="form-select" name="user_type" required>
                                        <option value="">Sélectionner...</option>
                                        <option value="student">Étudiant</option>
                                        <option value="teacher">Enseignant</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Filière</label>
                                    <select class="form-select" name="filiere" required>
                                        <option value="">Sélectionner...</option>
                                        <option value="informatique">Informatique</option>
                                        <option value="mathematiques">Mathématiques</option>
                                        <option value="physique">Physique</option>
                                        <option value="chimie">Chimie</option>
                                        <option value="biologie">Biologie</option>
                                        <option value="economie">Économie</option>
                                        <option value="droit">Droit</option>
                                        <option value="lettres">Lettres</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Prénom</label>
                                    <input type="text" class="form-control" name="first_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label>Nom</label>
                                    <input type="text" class="form-control" name="last_name" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Adresse email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Mot de passe</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Confirmer le mot de passe</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Numéro d'étudiant/Enseignant</label>
                            <input type="text" class="form-control" name="student_number" required>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label>Reçu de paiement (pour vérification)</label>
                            <input type="file" class="form-control" name="payment_receipt" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Créer le compte</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>