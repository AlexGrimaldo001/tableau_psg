<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est admin (vous pouvez ajouter une colonne is_admin dans la table users)
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];

if (!$is_admin) {
    header('Location: ../index.php');
    exit();
}

// Statistiques générales
$sql = "SELECT COUNT(*) as total_users FROM users";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$total_users = $stmt->fetch()['total_users'];

$sql = "SELECT COUNT(*) as total_students FROM users WHERE user_type = 'student'";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$total_students = $stmt->fetch()['total_students'];

$sql = "SELECT COUNT(*) as total_teachers FROM users WHERE user_type = 'teacher'";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$total_teachers = $stmt->fetch()['total_teachers'];

$sql = "SELECT COUNT(*) as total_courses FROM courses";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$total_courses = $stmt->fetch()['total_courses'];

$sql = "SELECT COUNT(*) as total_grades FROM grades";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$total_grades = $stmt->fetch()['total_grades'];

$sql = "SELECT COUNT(*) as total_messages FROM forum_messages";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$total_messages = $stmt->fetch()['total_messages'];

// Utilisateurs en attente de vérification
$sql = "SELECT * FROM users WHERE is_verified = FALSE ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$pending_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - EduConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-danger">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cog me-2"></i>Administration EduConnect
            </a>
            
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="../auth/logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Déconnexion
                </a>
            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <h2><i class="fas fa-tachometer-alt me-2"></i>Tableau de Bord Administrateur</h2>
                
                <!-- Statistiques -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h4><?= $total_users ?></h4>
                                <p class="mb-0">Utilisateurs</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h4><?= $total_students ?></h4>
                                <p class="mb-0">Étudiants</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h4><?= $total_teachers ?></h4>
                                <p class="mb-0">Enseignants</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h4><?= $total_courses ?></h4>
                                <p class="mb-0">Cours</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-secondary text-white">
                            <div class="card-body text-center">
                                <h4><?= $total_grades ?></h4>
                                <p class="mb-0">Notes</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card bg-dark text-white">
                            <div class="card-body text-center">
                                <h4><?= $total_messages ?></h4>
                                <p class="mb-0">Messages</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Utilisateurs en attente -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user-clock me-2"></i>Utilisateurs en attente de vérification</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending_users)): ?>
                            <p class="text-muted">Aucun utilisateur en attente de vérification.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Nom</th>
                                            <th>Email</th>
                                            <th>Type</th>
                                            <th>Filière</th>
                                            <th>Date d'inscription</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_users as $user): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                                                <td><?= htmlspecialchars($user['email']) ?></td>
                                                <td>
                                                    <span class="badge <?= $user['user_type'] === 'student' ? 'bg-primary' : 'bg-success' ?>">
                                                        <?= ucfirst($user['user_type']) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars(ucfirst($user['filiere'])) ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-success" onclick="verifyUser(<?= $user['id'] ?>)">
                                                            <i class="fas fa-check"></i> Vérifier
                                                        </button>
                                                        <button class="btn btn-danger" onclick="rejectUser(<?= $user['id'] ?>)">
                                                            <i class="fas fa-times"></i> Rejeter
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verifyUser(userId) {
            if (confirm('Voulez-vous vérifier cet utilisateur ?')) {
                fetch('verify_user.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: userId, action: 'verify'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        }

        function rejectUser(userId) {
            if (confirm('Voulez-vous rejeter cet utilisateur ? Cette action est irréversible.')) {
                fetch('verify_user.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: userId, action: 'reject'})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>