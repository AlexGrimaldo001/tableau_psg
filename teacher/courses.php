<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isTeacher()) {
    header('Location: ../student/dashboard.php');
    exit();
}

$action = $_GET['action'] ?? 'list';

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $title = sanitizeInput($_POST['title']);
        $code = sanitizeInput($_POST['code']);
        $description = sanitizeInput($_POST['description']);
        $filiere = sanitizeInput($_POST['filiere']);
        $year = (int)$_POST['year'];
        $semester = (int)$_POST['semester'];
        $subject_type = sanitizeInput($_POST['subject_type']);
        
        // Upload du fichier
        $file_path = null;
        if (isset($_FILES['course_file']) && $_FILES['course_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/courses/';
            $file_path = uploadFile($_FILES['course_file'], $upload_dir);
        }
        
        try {
            $sql = "INSERT INTO courses (title, code, description, filiere, year, semester, subject_type, file_path, teacher_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $code, $description, $filiere, $year, $semester, $subject_type, $file_path, $_SESSION['user_id']]);
            
            // Envoyer notification aux étudiants de la filière
            sendNotificationToFiliere($pdo, $filiere, "Nouveau cours disponible", 
                "Un nouveau cours '$title' a été publié par " . $_SESSION['first_name'] . ' ' . $_SESSION['last_name'], 'course');
            
            $_SESSION['success'] = "Cours publié avec succès!";
            header('Location: courses.php');
            exit();
        } catch (Exception $e) {
            $_SESSION['error'] = "Erreur lors de la publication du cours: " . $e->getMessage();
        }
    }
}

// Récupérer les cours de l'enseignant
$sql = "SELECT * FROM courses WHERE teacher_id = ? ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$courses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Cours - Enseignant</title>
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
                        <a class="nav-link active" href="courses.php">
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
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4><i class="fas fa-book me-2"></i>Gestion des Cours</h4>
                        <a href="courses.php?action=add" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Ajouter un cours
                        </a>
                    </div>
                    <div class="card-body">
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

                        <?php if ($action === 'add'): ?>
                            <!-- Formulaire d'ajout de cours -->
                            <div class="row">
                                <div class="col-md-8">
                                    <form method="POST" enctype="multipart/form-data">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Titre du cours *</label>
                                                    <input type="text" class="form-control" name="title" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Code du cours *</label>
                                                    <input type="text" class="form-control" name="code" required>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" name="description" rows="3"></textarea>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Filière *</label>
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
                                            <div class="col-md-4">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Année *</label>
                                                    <select class="form-select" name="year" required>
                                                        <option value="2024">2024</option>
                                                        <option value="2023">2023</option>
                                                        <option value="2022">2022</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Semestre *</label>
                                                    <select class="form-select" name="semester" required>
                                                        <option value="1">Semestre 1</option>
                                                        <option value="2">Semestre 2</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group mb-3">
                                            <label class="form-label">Type de cours *</label>
                                            <select class="form-select" name="subject_type" required>
                                                <option value="cours_magistral">Cours Magistral</option>
                                                <option value="td">Travaux Dirigés</option>
                                                <option value="tp">Travaux Pratiques</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group mb-3">
                                            <label class="form-label">Fichier du cours *</label>
                                            <input type="file" class="form-control" name="course_file" accept=".pdf,.doc,.docx,.ppt,.pptx" required>
                                            <div class="form-text">Formats acceptés: PDF, DOC, DOCX, PPT, PPTX</div>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-1"></i>Publier le cours
                                            </button>
                                            <a href="courses.php" class="btn btn-secondary">
                                                <i class="fas fa-times me-1"></i>Annuler
                                            </a>
                                        </div>
                                    </form>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <h6><i class="fas fa-info-circle me-2"></i>Informations</h6>
                                        </div>
                                        <div class="card-body">
                                            <p class="small text-muted">
                                                <strong>Publication automatique:</strong> Une notification sera automatiquement envoyée à tous les étudiants de la filière sélectionnée.
                                            </p>
                                            <p class="small text-muted">
                                                <strong>Types de cours:</strong>
                                            </p>
                                            <ul class="small text-muted">
                                                <li><strong>Cours Magistral:</strong> Cours théoriques</li>
                                                <li><strong>Travaux Dirigés:</strong> Exercices et applications</li>
                                                <li><strong>Travaux Pratiques:</strong> Travaux en laboratoire</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Liste des cours -->
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Titre</th>
                                            <th>Code</th>
                                            <th>Filière</th>
                                            <th>Année/Semestre</th>
                                            <th>Type</th>
                                            <th>Date de publication</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($courses)): ?>
                                            <tr>
                                                <td colspan="7" class="text-center py-4">
                                                    <i class="fas fa-book fa-2x text-muted mb-3"></i>
                                                    <p class="text-muted">Aucun cours publié</p>
                                                    <a href="courses.php?action=add" class="btn btn-primary">
                                                        <i class="fas fa-plus me-1"></i>Publier votre premier cours
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($courses as $course): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= htmlspecialchars($course['title']) ?></strong>
                                                        <?php if ($course['description']): ?>
                                                            <br><small class="text-muted"><?= htmlspecialchars(substr($course['description'], 0, 50)) ?>...</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-secondary"><?= htmlspecialchars($course['code']) ?></span>
                                                    </td>
                                                    <td><?= htmlspecialchars(ucfirst($course['filiere'])) ?></td>
                                                    <td><?= $course['year'] ?>/S<?= $course['semester'] ?></td>
                                                    <td>
                                                        <?php
                                                        $type_labels = [
                                                            'cours_magistral' => 'Cours Magistral',
                                                            'td' => 'Travaux Dirigés',
                                                            'tp' => 'Travaux Pratiques'
                                                        ];
                                                        $badge_class = [
                                                            'cours_magistral' => 'bg-primary',
                                                            'td' => 'bg-info',
                                                            'tp' => 'bg-success'
                                                        ];
                                                        ?>
                                                        <span class="badge <?= $badge_class[$course['subject_type']] ?>">
                                                            <?= $type_labels[$course['subject_type']] ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <?= date('d/m/Y H:i', strtotime($course['created_at'])) ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <?php if ($course['file_path']): ?>
                                                                <a href="../download.php?file=<?= urlencode($course['file_path']) ?>" 
                                                                   class="btn btn-outline-primary" title="Télécharger">
                                                                    <i class="fas fa-download"></i>
                                                                </a>
                                                            <?php endif; ?>
                                                            <button class="btn btn-outline-danger" onclick="deleteCourse(<?= $course['id'] ?>)" title="Supprimer">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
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
        function deleteCourse(courseId) {
            if (confirm('Êtes-vous sûr de vouloir supprimer ce cours ?')) {
                fetch('../ajax/delete_course.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: courseId})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Erreur lors de la suppression: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>