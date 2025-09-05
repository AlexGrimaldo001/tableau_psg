<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isTeacher()) {
    header('Location: ../student/profile.php');
    exit();
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
        $first_name = sanitizeInput($_POST['first_name']);
        $last_name = sanitizeInput($_POST['last_name']);
        $email = sanitizeInput($_POST['email']);
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        try {
            // Vérifier le mot de passe actuel si un nouveau mot de passe est fourni
            if ($new_password) {
                $sql = "SELECT password FROM users WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_SESSION['user_id']]);
                $user = $stmt->fetch();
                
                if (!verifyPassword($current_password, $user['password'])) {
                    $_SESSION['error'] = "Mot de passe actuel incorrect.";
                    header('Location: profile.php');
                    exit();
                }
                
                if ($new_password !== $confirm_password) {
                    $_SESSION['error'] = "Les nouveaux mots de passe ne correspondent pas.";
                    header('Location: profile.php');
                    exit();
                }
                
                if (strlen($new_password) < 6) {
                    $_SESSION['error'] = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
                    header('Location: profile.php');
                    exit();
                }
            }
            
            // Vérifier si l'email est déjà utilisé par un autre utilisateur
            $sql = "SELECT id FROM users WHERE email = ? AND id != ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email, $_SESSION['user_id']]);
            if ($stmt->fetch()) {
                $_SESSION['error'] = "Cette adresse email est déjà utilisée.";
                header('Location: profile.php');
                exit();
            }
            
            // Mettre à jour le profil
            if ($new_password) {
                $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, password = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $hashed_password = generatePasswordHash($new_password);
                $stmt->execute([$first_name, $last_name, $email, $hashed_password, $_SESSION['user_id']]);
            } else {
                $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$first_name, $last_name, $email, $_SESSION['user_id']]);
            }
            
            // Mettre à jour la session
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['email'] = $email;
            
            $_SESSION['success'] = "Profil mis à jour avec succès!";
            header('Location: profile.php');
            exit();
        } catch (Exception $e) {
            $_SESSION['error'] = "Erreur lors de la mise à jour du profil: " . $e->getMessage();
        }
    }
}

// Récupérer les informations de l'utilisateur
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Récupérer les statistiques de l'enseignant
$sql = "SELECT COUNT(*) as total_courses FROM courses WHERE teacher_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$total_courses = $stmt->fetch()['total_courses'];

$sql = "SELECT COUNT(*) as total_grades FROM grades WHERE teacher_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$total_grades = $stmt->fetch()['total_grades'];

$sql = "SELECT COUNT(*) as total_schedules FROM schedules WHERE teacher_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$total_schedules = $stmt->fetch()['total_schedules'];

$sql = "SELECT COUNT(*) as total_messages FROM forum_messages WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$total_messages = $stmt->fetch()['total_messages'];

$sql = "SELECT COUNT(*) as total_files FROM shared_files WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$total_files = $stmt->fetch()['total_files'];

// Récupérer le nombre d'étudiants dans la filière
$sql = "SELECT COUNT(*) as total_students FROM users WHERE user_type = 'student' AND filiere = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['filiere']]);
$total_students = $stmt->fetch()['total_students'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Enseignant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-chalkboard-teacher me-2"></i>EduConnect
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
                            <i class="fas fa-book me-1"></i>Gestion des Cours
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="grades.php">
                            <i class="fas fa-chart-line me-1"></i>Gestion des Notes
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
                            <li><a class="dropdown-item active" href="profile.php"><i class="fas fa-user me-2"></i>Profil</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog me-2"></i>Paramètres</a></li>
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
            <div class="col-md-4">
                <!-- Informations du profil -->
                <div class="card">
                    <div class="card-body text-center">
                        <div class="avatar-circle bg-success text-white mx-auto mb-3" style="width: 100px; height: 100px; font-size: 2rem;">
                            <?= strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)) ?>
                        </div>
                        <h4><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h4>
                        <p class="text-muted"><?= htmlspecialchars(ucfirst($user['filiere'])) ?></p>
                        <p class="text-muted small">
                            <i class="fas fa-id-card me-1"></i>
                            <?= htmlspecialchars($user['student_number']) ?>
                        </p>
                        <p class="text-muted small">
                            <i class="fas fa-envelope me-1"></i>
                            <?= htmlspecialchars($user['email']) ?>
                        </p>
                        <p class="text-muted small">
                            <i class="fas fa-calendar me-1"></i>
                            Membre depuis <?= date('F Y', strtotime($user['created_at'])) ?>
                        </p>
                        <hr>
                        <div class="d-grid">
                            <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                <i class="fas fa-edit me-1"></i>Modifier le profil
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Statistiques -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h6><i class="fas fa-chart-bar me-2"></i>Statistiques</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <h5 class="text-primary"><?= $total_courses ?></h5>
                                <small class="text-muted">Cours publiés</small>
                            </div>
                            <div class="col-6">
                                <h5 class="text-success"><?= $total_grades ?></h5>
                                <small class="text-muted">Notes publiées</small>
                            </div>
                        </div>
                        <hr>
                        <div class="row text-center">
                            <div class="col-6">
                                <h5 class="text-info"><?= $total_schedules ?></h5>
                                <small class="text-muted">Horaires fixés</small>
                            </div>
                            <div class="col-6">
                                <h5 class="text-warning"><?= $total_students ?></h5>
                                <small class="text-muted">Étudiants</small>
                            </div>
                        </div>
                        <hr>
                        <div class="row text-center">
                            <div class="col-6">
                                <h5 class="text-secondary"><?= $total_messages ?></h5>
                                <small class="text-muted">Messages forum</small>
                            </div>
                            <div class="col-6">
                                <h5 class="text-dark"><?= $total_files ?></h5>
                                <small class="text-muted">Fichiers partagés</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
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

                <!-- Informations détaillées -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user me-2"></i>Informations du profil</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Informations personnelles</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Prénom:</strong></td>
                                        <td><?= htmlspecialchars($user['first_name']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nom:</strong></td>
                                        <td><?= htmlspecialchars($user['last_name']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Numéro d'enseignant:</strong></td>
                                        <td><?= htmlspecialchars($user['student_number']) ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6>Informations professionnelles</h6>
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Filière:</strong></td>
                                        <td><?= htmlspecialchars(ucfirst($user['filiere'])) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Type de compte:</strong></td>
                                        <td><span class="badge bg-success">Enseignant</span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Statut:</strong></td>
                                        <td>
                                            <?php if ($user['is_verified']): ?>
                                                <span class="badge bg-success">Vérifié</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">En attente</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Membre depuis:</strong></td>
                                        <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activité récente -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5><i class="fas fa-history me-2"></i>Activité récente</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-book text-primary me-2"></i>
                                    <span>Publication d'un cours</span>
                                </div>
                                <small class="text-muted">Aujourd'hui</small>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-chart-line text-success me-2"></i>
                                    <span>Publication de notes</span>
                                </div>
                                <small class="text-muted">Hier</small>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-calendar text-info me-2"></i>
                                    <span>Ajout d'un horaire</span>
                                </div>
                                <small class="text-muted">Il y a 2 jours</small>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-comments text-warning me-2"></i>
                                    <span>Message sur le forum</span>
                                </div>
                                <small class="text-muted">Il y a 3 jours</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal modification du profil -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier le profil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="form-label">Prénom *</label>
                                    <input type="text" class="form-control" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" class="form-control" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Adresse email *</label>
                            <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        
                        <hr>
                        <h6>Changer le mot de passe (optionnel)</h6>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Mot de passe actuel</label>
                            <input type="password" class="form-control" name="current_password">
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Nouveau mot de passe</label>
                            <input type="password" class="form-control" name="new_password">
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Confirmer le nouveau mot de passe</label>
                            <input type="password" class="form-control" name="confirm_password">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-1"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
</body>
</html>