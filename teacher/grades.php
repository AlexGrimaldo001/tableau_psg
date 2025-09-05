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
        $course_id = (int)$_POST['course_id'];
        $year = (int)$_POST['year'];
        $semester = (int)$_POST['semester'];
        $session_type = sanitizeInput($_POST['session_type']);
        
        // Upload du fichier de notes
        $file_path = null;
        if (isset($_FILES['grades_file']) && $_FILES['grades_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/grades/';
            $file_path = uploadFile($_FILES['grades_file'], $upload_dir);
        }
        
        try {
            // Récupérer tous les étudiants de la filière
            $sql = "SELECT id FROM users WHERE user_type = 'student' AND filiere = (SELECT filiere FROM courses WHERE id = ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$course_id]);
            $students = $stmt->fetchAll();
            
            // Insérer les notes pour chaque étudiant
            $sql = "INSERT INTO grades (student_id, course_id, year, semester, session_type, file_path, teacher_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            
            foreach ($students as $student) {
                $stmt->execute([$student['id'], $course_id, $year, $semester, $session_type, $file_path, $_SESSION['user_id']]);
            }
            
            // Envoyer notification aux étudiants de la filière
            $sql = "SELECT title, filiere FROM courses WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$course_id]);
            $course = $stmt->fetch();
            
            sendNotificationToFiliere($pdo, $course['filiere'], "Nouvelles notes disponibles", 
                "Les notes pour le cours '" . $course['title'] . "' ont été publiées par " . $_SESSION['first_name'] . ' ' . $_SESSION['last_name'], 'grade');
            
            $_SESSION['success'] = "Notes publiées avec succès!";
            header('Location: grades.php');
            exit();
        } catch (Exception $e) {
            $_SESSION['error'] = "Erreur lors de la publication des notes: " . $e->getMessage();
        }
    }
}

// Récupérer les cours de l'enseignant
$sql = "SELECT * FROM courses WHERE teacher_id = ? ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$courses = $stmt->fetchAll();

// Récupérer les notes publiées par l'enseignant
$sql = "SELECT g.*, c.title as course_title, c.code as course_code, c.filiere 
        FROM grades g 
        JOIN courses c ON g.course_id = c.id 
        WHERE g.teacher_id = ? 
        GROUP BY g.course_id, g.year, g.semester, g.session_type 
        ORDER BY g.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$grades = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Notes - Enseignant</title>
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
                        <a class="nav-link active" href="grades.php">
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
                        <h4><i class="fas fa-chart-line me-2"></i>Gestion des Notes</h4>
                        <a href="grades.php?action=add" class="btn btn-success">
                            <i class="fas fa-upload me-1"></i>Publier des notes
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
                            <!-- Formulaire de publication de notes -->
                            <div class="row">
                                <div class="col-md-8">
                                    <form method="POST" enctype="multipart/form-data">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Cours *</label>
                                            <select class="form-select" name="course_id" required>
                                                <option value="">Sélectionner un cours...</option>
                                                <?php foreach ($courses as $course): ?>
                                                    <option value="<?= $course['id'] ?>">
                                                        <?= htmlspecialchars($course['title'] . ' (' . $course['code'] . ') - ' . ucfirst($course['filiere'])) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="row">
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
                                            <div class="col-md-4">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Type de session *</label>
                                                    <select class="form-select" name="session_type" required>
                                                        <option value="controle_continu">Contrôle Continu</option>
                                                        <option value="session_normale">Session Normale</option>
                                                        <option value="session_rattrapage">Session de Rattrapage</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group mb-3">
                                            <label class="form-label">Fichier des notes *</label>
                                            <input type="file" class="form-control" name="grades_file" accept=".pdf,.xlsx,.xls" required>
                                            <div class="form-text">Formats acceptés: PDF, XLSX, XLS</div>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-upload me-1"></i>Publier les notes
                                            </button>
                                            <a href="grades.php" class="btn btn-secondary">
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
                                                <strong>Publication automatique:</strong> Les notes seront automatiquement disponibles pour tous les étudiants de la filière du cours sélectionné.
                                            </p>
                                            <p class="small text-muted">
                                                <strong>Notification:</strong> Une notification sera envoyée à tous les étudiants concernés.
                                            </p>
                                            <p class="small text-muted">
                                                <strong>Types de session:</strong>
                                            </p>
                                            <ul class="small text-muted">
                                                <li><strong>Contrôle Continu:</strong> Notes de contrôle continu</li>
                                                <li><strong>Session Normale:</strong> Notes d'examen principal</li>
                                                <li><strong>Session de Rattrapage:</strong> Notes de rattrapage</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Liste des notes publiées -->
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Cours</th>
                                            <th>Filière</th>
                                            <th>Année/Semestre</th>
                                            <th>Type de session</th>
                                            <th>Date de publication</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($grades)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <i class="fas fa-chart-line fa-2x text-muted mb-3"></i>
                                                    <p class="text-muted">Aucune note publiée</p>
                                                    <a href="grades.php?action=add" class="btn btn-success">
                                                        <i class="fas fa-upload me-1"></i>Publier vos premières notes
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($grades as $grade): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= htmlspecialchars($grade['course_title']) ?></strong>
                                                        <br><small class="text-muted"><?= htmlspecialchars($grade['course_code']) ?></small>
                                                    </td>
                                                    <td><?= htmlspecialchars(ucfirst($grade['filiere'])) ?></td>
                                                    <td><?= $grade['year'] ?>/S<?= $grade['semester'] ?></td>
                                                    <td>
                                                        <?php
                                                        $session_labels = [
                                                            'controle_continu' => 'Contrôle Continu',
                                                            'session_normale' => 'Session Normale',
                                                            'session_rattrapage' => 'Session de Rattrapage'
                                                        ];
                                                        $badge_class = [
                                                            'controle_continu' => 'bg-info',
                                                            'session_normale' => 'bg-success',
                                                            'session_rattrapage' => 'bg-warning'
                                                        ];
                                                        ?>
                                                        <span class="badge <?= $badge_class[$grade['session_type']] ?>">
                                                            <?= $session_labels[$grade['session_type']] ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <small class="text-muted">
                                                            <?= date('d/m/Y H:i', strtotime($grade['created_at'])) ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="../download.php?file=<?= urlencode($grade['file_path']) ?>" 
                                                               class="btn btn-outline-primary" title="Télécharger">
                                                                <i class="fas fa-download"></i>
                                                            </a>
                                                            <button class="btn btn-outline-danger" onclick="deleteGrades(<?= $grade['id'] ?>, '<?= $grade['course_title'] ?>')" title="Supprimer">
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
        function deleteGrades(gradeId, courseTitle) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer les notes pour "${courseTitle}" ?`)) {
                fetch('../ajax/delete_grades.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: gradeId})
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