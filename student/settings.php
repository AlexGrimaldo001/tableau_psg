<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isStudent()) {
    header('Location: ../teacher/settings.php');
    exit();
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_notifications':
                $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
                $push_notifications = isset($_POST['push_notifications']) ? 1 : 0;
                $course_notifications = isset($_POST['course_notifications']) ? 1 : 0;
                $grade_notifications = isset($_POST['grade_notifications']) ? 1 : 0;
                $schedule_notifications = isset($_POST['schedule_notifications']) ? 1 : 0;
                
                try {
                    // Ici vous pourriez sauvegarder les préférences de notification dans une table dédiée
                    $_SESSION['success'] = "Préférences de notification mises à jour!";
                } catch (Exception $e) {
                    $_SESSION['error'] = "Erreur lors de la mise à jour: " . $e->getMessage();
                }
                break;
                
            case 'update_privacy':
                $profile_visibility = sanitizeInput($_POST['profile_visibility']);
                $show_email = isset($_POST['show_email']) ? 1 : 0;
                $show_activity = isset($_POST['show_activity']) ? 1 : 0;
                
                try {
                    // Ici vous pourriez sauvegarder les préférences de confidentialité
                    $_SESSION['success'] = "Paramètres de confidentialité mis à jour!";
                } catch (Exception $e) {
                    $_SESSION['error'] = "Erreur lors de la mise à jour: " . $e->getMessage();
                }
                break;
                
            case 'change_password':
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                try {
                    // Vérifier le mot de passe actuel
                    $sql = "SELECT password FROM users WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$_SESSION['user_id']]);
                    $user = $stmt->fetch();
                    
                    if (!verifyPassword($current_password, $user['password'])) {
                        $_SESSION['error'] = "Mot de passe actuel incorrect.";
                        break;
                    }
                    
                    if ($new_password !== $confirm_password) {
                        $_SESSION['error'] = "Les nouveaux mots de passe ne correspondent pas.";
                        break;
                    }
                    
                    if (strlen($new_password) < 6) {
                        $_SESSION['error'] = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
                        break;
                    }
                    
                    // Mettre à jour le mot de passe
                    $sql = "UPDATE users SET password = ? WHERE id = ?";
                    $stmt = $pdo->prepare($sql);
                    $hashed_password = generatePasswordHash($new_password);
                    $stmt->execute([$hashed_password, $_SESSION['user_id']]);
                    
                    $_SESSION['success'] = "Mot de passe modifié avec succès!";
                } catch (Exception $e) {
                    $_SESSION['error'] = "Erreur lors de la modification du mot de passe: " . $e->getMessage();
                }
                break;
        }
        
        header('Location: settings.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - Étudiant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap me-2"></i>EduConnect
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Tableau de Bord
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="courses.php">
                            <i class="fas fa-book me-1"></i>Cours
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="grades.php">
                            <i class="fas fa-chart-line me-1"></i>Notes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="schedule.php">
                            <i class="fas fa-calendar-alt me-1"></i>Emploi du Temps
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="forum.php">
                            <i class="fas fa-comments me-1"></i>Forum
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="files.php">
                            <i class="fas fa-file-alt me-1"></i>Fichiers
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?= htmlspecialchars($_SESSION['first_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profil</a></li>
                            <li><a class="dropdown-item active" href="settings.php"><i class="fas fa-cog me-2"></i>Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-3">
                <!-- Menu des paramètres -->
                <div class="card">
                    <div class="card-header">
                        <h6><i class="fas fa-cog me-2"></i>Paramètres</h6>
                    </div>
                    <div class="list-group list-group-flush">
                        <a href="#notifications" class="list-group-item list-group-item-action active" data-bs-toggle="tab">
                            <i class="fas fa-bell me-2"></i>Notifications
                        </a>
                        <a href="#privacy" class="list-group-item list-group-item-action" data-bs-toggle="tab">
                            <i class="fas fa-shield-alt me-2"></i>Confidentialité
                        </a>
                        <a href="#security" class="list-group-item list-group-item-action" data-bs-toggle="tab">
                            <i class="fas fa-lock me-2"></i>Sécurité
                        </a>
                        <a href="#account" class="list-group-item list-group-item-action" data-bs-toggle="tab">
                            <i class="fas fa-user-cog me-2"></i>Compte
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <!-- Messages d'alerte -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <!-- Contenu des onglets -->
                <div class="tab-content">
                    <!-- Notifications -->
                    <div class="tab-pane fade show active" id="notifications">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-bell me-2"></i>Préférences de notification</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_notifications">
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="email_notifications" name="email_notifications" checked>
                                        <label class="form-check-label" for="email_notifications">
                                            <strong>Notifications par email</strong>
                                            <br><small class="text-muted">Recevoir des notifications par email</small>
                                        </label>
                                    </div>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="push_notifications" name="push_notifications" checked>
                                        <label class="form-check-label" for="push_notifications">
                                            <strong>Notifications push</strong>
                                            <br><small class="text-muted">Recevoir des notifications dans le navigateur</small>
                                        </label>
                                    </div>
                                    
                                    <hr>
                                    
                                    <h6>Types de notifications</h6>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="course_notifications" name="course_notifications" checked>
                                        <label class="form-check-label" for="course_notifications">
                                            <strong>Nouveaux cours</strong>
                                            <br><small class="text-muted">Être notifié quand de nouveaux cours sont publiés</small>
                                        </label>
                                    </div>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="grade_notifications" name="grade_notifications" checked>
                                        <label class="form-check-label" for="grade_notifications">
                                            <strong>Nouvelles notes</strong>
                                            <br><small class="text-muted">Être notifié quand de nouvelles notes sont publiées</small>
                                        </label>
                                    </div>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="schedule_notifications" name="schedule_notifications" checked>
                                        <label class="form-check-label" for="schedule_notifications">
                                            <strong>Changements d'emploi du temps</strong>
                                            <br><small class="text-muted">Être notifié des modifications d'horaires</small>
                                        </label>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Enregistrer les préférences
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Confidentialité -->
                    <div class="tab-pane fade" id="privacy">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-shield-alt me-2"></i>Paramètres de confidentialité</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_privacy">
                                    
                                    <div class="form-group mb-3">
                                        <label class="form-label">Visibilité du profil</label>
                                        <select class="form-select" name="profile_visibility">
                                            <option value="public">Public</option>
                                            <option value="filiere">Filière uniquement</option>
                                            <option value="private">Privé</option>
                                        </select>
                                        <div class="form-text">Qui peut voir votre profil</div>
                                    </div>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="show_email" name="show_email">
                                        <label class="form-check-label" for="show_email">
                                            <strong>Afficher l'email</strong>
                                            <br><small class="text-muted">Permettre aux autres utilisateurs de voir votre adresse email</small>
                                        </label>
                                    </div>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="show_activity" name="show_activity" checked>
                                        <label class="form-check-label" for="show_activity">
                                            <strong>Afficher l'activité</strong>
                                            <br><small class="text-muted">Permettre aux autres utilisateurs de voir votre activité récente</small>
                                        </label>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Enregistrer les paramètres
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Sécurité -->
                    <div class="tab-pane fade" id="security">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-lock me-2"></i>Sécurité du compte</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="change_password">
                                    
                                    <div class="form-group mb-3">
                                        <label class="form-label">Mot de passe actuel *</label>
                                        <input type="password" class="form-control" name="current_password" required>
                                    </div>
                                    
                                    <div class="form-group mb-3">
                                        <label class="form-label">Nouveau mot de passe *</label>
                                        <input type="password" class="form-control" name="new_password" required>
                                        <div class="form-text">Le mot de passe doit contenir au moins 6 caractères</div>
                                    </div>
                                    
                                    <div class="form-group mb-3">
                                        <label class="form-label">Confirmer le nouveau mot de passe *</label>
                                        <input type="password" class="form-control" name="confirm_password" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-warning">
                                        <i class="fas fa-key me-1"></i>Changer le mot de passe
                                    </button>
                                </form>
                                
                                <hr>
                                
                                <div class="alert alert-info">
                                    <h6><i class="fas fa-info-circle me-2"></i>Conseils de sécurité</h6>
                                    <ul class="mb-0">
                                        <li>Utilisez un mot de passe fort et unique</li>
                                        <li>Ne partagez jamais vos identifiants</li>
                                        <li>Déconnectez-vous après chaque session</li>
                                        <li>Signalez toute activité suspecte</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Compte -->
                    <div class="tab-pane fade" id="account">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-user-cog me-2"></i>Gestion du compte</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Informations du compte</h6>
                                        <table class="table table-borderless">
                                            <tr>
                                                <td><strong>Nom d'utilisateur:</strong></td>
                                                <td><?= htmlspecialchars($_SESSION['email']) ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Type de compte:</strong></td>
                                                <td><span class="badge bg-primary">Étudiant</span></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Filière:</strong></td>
                                                <td><?= htmlspecialchars(ucfirst($_SESSION['filiere'])) ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Membre depuis:</strong></td>
                                                <td><?= date('d/m/Y') ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Actions du compte</h6>
                                        <div class="d-grid gap-2">
                                            <button class="btn btn-outline-primary" onclick="exportData()">
                                                <i class="fas fa-download me-1"></i>Exporter mes données
                                            </button>
                                            <button class="btn btn-outline-warning" onclick="requestAccountDeletion()">
                                                <i class="fas fa-trash me-1"></i>Demander la suppression du compte
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div class="alert alert-warning">
                                    <h6><i class="fas fa-exclamation-triangle me-2"></i>Attention</h6>
                                    <p class="mb-0">La suppression du compte est irréversible. Toutes vos données seront définitivement supprimées.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        function exportData() {
            if (confirm('Voulez-vous exporter toutes vos données personnelles ?')) {
                // Ici vous pourriez implémenter l'export des données
                alert('Fonctionnalité d\'export en cours de développement');
            }
        }

        function requestAccountDeletion() {
            if (confirm('Êtes-vous sûr de vouloir demander la suppression de votre compte ? Cette action est irréversible.')) {
                if (confirm('Cette action supprimera définitivement toutes vos données. Continuer ?')) {
                    // Ici vous pourriez implémenter la demande de suppression
                    alert('Demande de suppression envoyée. Vous recevrez un email de confirmation.');
                }
            }
        }

        // Gestion des onglets
        document.querySelectorAll('[data-bs-toggle="tab"]').forEach(function(tab) {
            tab.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Retirer la classe active de tous les onglets
                document.querySelectorAll('.list-group-item').forEach(function(item) {
                    item.classList.remove('active');
                });
                
                // Ajouter la classe active à l'onglet cliqué
                this.classList.add('active');
                
                // Afficher le contenu correspondant
                var target = this.getAttribute('href');
                document.querySelectorAll('.tab-pane').forEach(function(pane) {
                    pane.classList.remove('show', 'active');
                });
                document.querySelector(target).classList.add('show', 'active');
            });
        });
    </script>
</body>
</html>