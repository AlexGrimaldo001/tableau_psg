<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isTeacher()) {
    header('Location: ../student/dashboard.php');
    exit();
}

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

// Récupérer les notifications
$notifications = getNotifications($pdo, $_SESSION['user_id'], 5);

// Récupérer les derniers messages du forum
$forum_messages = getForumMessages($pdo, $_SESSION['filiere'], 5);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Enseignant</title>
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
                        <a class="nav-link active" href="dashboard.php">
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
                        <a class="nav-link dropdown-toggle" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell me-1"></i>
                            <span class="badge bg-danger" id="notificationCount"><?= count($notifications) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="width: 300px;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <?php if (empty($notifications)): ?>
                                <li><span class="dropdown-item-text">Aucune notification</span></li>
                            <?php else: ?>
                                <?php foreach ($notifications as $notification): ?>
                                    <li>
                                        <a class="dropdown-item" href="#" onclick="markAsRead(<?= $notification['id'] ?>)">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1"><?= htmlspecialchars($notification['title']) ?></h6>
                                                <small><?= getTimeAgo($notification['created_at']) ?></small>
                                            </div>
                                            <p class="mb-1 small"><?= htmlspecialchars(substr($notification['message'], 0, 100)) ?>...</p>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-center" href="notifications.php">Voir toutes</a></li>
                        </ul>
                    </li>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?= htmlspecialchars($_SESSION['first_name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profil</a></li>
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
            <!-- Sidebar -->
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chalkboard-teacher me-2"></i>Profil Enseignant</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <div class="avatar-circle bg-success text-white">
                                <?= strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1)) ?>
                            </div>
                        </div>
                        <h6 class="text-center"><?= htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) ?></h6>
                        <p class="text-muted text-center small"><?= htmlspecialchars($_SESSION['filiere']) ?></p>
                        <hr>
                        <div class="d-grid">
                            <a href="profile.php" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-edit me-1"></i>Modifier le profil
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Actions rapides -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h6><i class="fas fa-bolt me-2"></i>Actions Rapides</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="courses.php?action=add" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-plus me-1"></i>Ajouter un cours
                            </a>
                            <a href="grades.php?action=add" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-upload me-1"></i>Publier des notes
                            </a>
                            <a href="schedule.php?action=add" class="btn btn-outline-warning btn-sm">
                                <i class="fas fa-calendar-plus me-1"></i>Ajouter un horaire
                            </a>
                            <a href="forum.php" class="btn btn-outline-info btn-sm">
                                <i class="fas fa-comments me-1"></i>Forum de discussion
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contenu principal -->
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

                <!-- Statistiques -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?= $total_courses ?></h4>
                                        <p class="mb-0">Cours Publiés</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-book fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?= $total_grades ?></h4>
                                        <p class="mb-0">Notes Publiées</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-chart-line fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?= $total_schedules ?></h4>
                                        <p class="mb-0">Horaires Fixés</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0"><?= count($notifications) ?></h4>
                                        <p class="mb-0">Notifications</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-bell fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dernières activités -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-comments me-2"></i>Derniers Messages du Forum</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($forum_messages)): ?>
                                    <p class="text-muted">Aucun message récent</p>
                                <?php else: ?>
                                    <?php foreach ($forum_messages as $message): ?>
                                        <div class="d-flex mb-3">
                                            <div class="flex-shrink-0">
                                                <div class="avatar-circle-sm bg-secondary text-white">
                                                    <?= strtoupper(substr($message['first_name'], 0, 1)) ?>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-1"><?= htmlspecialchars($message['subject']) ?></h6>
                                                <p class="mb-1 small text-muted"><?= htmlspecialchars(substr($message['message'], 0, 100)) ?>...</p>
                                                <small class="text-muted">
                                                    Par <?= htmlspecialchars($message['first_name'] . ' ' . $message['last_name']) ?> 
                                                    (<?= ucfirst($message['user_type']) ?>)
                                                    - <?= getTimeAgo($message['created_at']) ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <div class="text-center">
                                    <a href="forum.php" class="btn btn-outline-primary btn-sm">Voir tout le forum</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-tasks me-2"></i>Tâches Récentes</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-book text-primary me-2"></i>
                                            <span>Gestion des cours</span>
                                        </div>
                                        <a href="courses.php" class="btn btn-outline-primary btn-sm">Gérer</a>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-chart-line text-success me-2"></i>
                                            <span>Publication des notes</span>
                                        </div>
                                        <a href="grades.php" class="btn btn-outline-success btn-sm">Gérer</a>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-calendar text-info me-2"></i>
                                            <span>Emploi du temps</span>
                                        </div>
                                        <a href="schedule.php" class="btn btn-outline-info btn-sm">Gérer</a>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <i class="fas fa-file-alt text-warning me-2"></i>
                                            <span>Partage de fichiers</span>
                                        </div>
                                        <a href="files.php" class="btn btn-outline-warning btn-sm">Gérer</a>
                                    </div>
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
        function markAsRead(notificationId) {
            fetch('../ajax/mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({id: notificationId})
            });
        }
    </script>
</body>
</html>