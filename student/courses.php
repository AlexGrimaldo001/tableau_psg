<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isStudent()) {
    header('Location: ../teacher/dashboard.php');
    exit();
}

$year = $_GET['year'] ?? date('Y');
$semester = $_GET['semester'] ?? 1;
$subject_id = $_GET['subject_id'] ?? null;
$subject_type = $_GET['subject_type'] ?? 'cours_magistral';

// Récupérer les matières disponibles
$subjects = getSubjectsByFiliere($pdo, $_SESSION['filiere'], $year, $semester);

// Récupérer les cours si une matière est sélectionnée
$courses = [];
if ($subject_id) {
    $courses = getCoursesBySubject($pdo, $subject_id, $subject_type);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cours - Étudiant</title>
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
                        <a class="nav-link active" href="courses.php">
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
                    <div class="card-header">
                        <h4><i class="fas fa-book me-2"></i>Consultation des Cours</h4>
                    </div>
                    <div class="card-body">
                        <!-- Filtres -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <label class="form-label">Année</label>
                                <select class="form-select" id="yearSelect" onchange="updateFilters()">
                                    <option value="2024" <?= $year == 2024 ? 'selected' : '' ?>>2024</option>
                                    <option value="2023" <?= $year == 2023 ? 'selected' : '' ?>>2023</option>
                                    <option value="2022" <?= $year == 2022 ? 'selected' : '' ?>>2022</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Semestre</label>
                                <select class="form-select" id="semesterSelect" onchange="updateFilters()">
                                    <option value="1" <?= $semester == 1 ? 'selected' : '' ?>>Semestre 1</option>
                                    <option value="2" <?= $semester == 2 ? 'selected' : '' ?>>Semestre 2</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Matière</label>
                                <select class="form-select" id="subjectSelect" onchange="updateFilters()">
                                    <option value="">Sélectionner une matière...</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?= $subject['id'] ?>" <?= $subject_id == $subject['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($subject['name'] . ' (' . $subject['code'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Type de cours</label>
                                <select class="form-select" id="subjectTypeSelect" onchange="updateFilters()">
                                    <option value="cours_magistral" <?= $subject_type == 'cours_magistral' ? 'selected' : '' ?>>Cours Magistral</option>
                                    <option value="td" <?= $subject_type == 'td' ? 'selected' : '' ?>>Travaux Dirigés</option>
                                    <option value="tp" <?= $subject_type == 'tp' ? 'selected' : '' ?>>Travaux Pratiques</option>
                                </select>
                            </div>
                        </div>

                        <!-- Liste des cours -->
                        <?php if ($subject_id): ?>
                            <div class="row">
                                <?php if (empty($courses)): ?>
                                    <div class="col-12">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>
                                            Aucun cours disponible pour cette matière et ce type de cours.
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($courses as $course): ?>
                                        <div class="col-md-6 col-lg-4 mb-4">
                                            <div class="card h-100">
                                                <div class="card-body">
                                                    <h5 class="card-title">
                                                        <i class="fas fa-book me-2"></i>
                                                        <?= htmlspecialchars($course['title']) ?>
                                                    </h5>
                                                    <p class="card-text">
                                                        <strong>Code:</strong> <?= htmlspecialchars($course['code']) ?><br>
                                                        <strong>Enseignant:</strong> <?= htmlspecialchars($course['first_name'] . ' ' . $course['last_name']) ?><br>
                                                        <strong>Type:</strong> 
                                                        <?php
                                                        $type_labels = [
                                                            'cours_magistral' => 'Cours Magistral',
                                                            'td' => 'Travaux Dirigés',
                                                            'tp' => 'Travaux Pratiques'
                                                        ];
                                                        echo $type_labels[$course['subject_type']] ?? $course['subject_type'];
                                                        ?>
                                                    </p>
                                                    <?php if ($course['description']): ?>
                                                        <p class="card-text small text-muted">
                                                            <?= htmlspecialchars(substr($course['description'], 0, 100)) ?>...
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="card-footer">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <?= getTimeAgo($course['created_at']) ?>
                                                        </small>
                                                        <?php if ($course['file_path']): ?>
                                                            <a href="../download.php?file=<?= urlencode($course['file_path']) ?>" 
                                                               class="btn btn-primary btn-sm">
                                                                <i class="fas fa-download me-1"></i>Télécharger
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="badge bg-warning">Pas de fichier</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Sélectionnez une matière pour voir les cours disponibles</h5>
                                <p class="text-muted">Utilisez les filtres ci-dessus pour naviguer dans les cours</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateFilters() {
            const year = document.getElementById('yearSelect').value;
            const semester = document.getElementById('semesterSelect').value;
            const subject = document.getElementById('subjectSelect').value;
            const subjectType = document.getElementById('subjectTypeSelect').value;
            
            let url = `courses.php?year=${year}&semester=${semester}`;
            if (subject) {
                url += `&subject_id=${subject}&subject_type=${subjectType}`;
            }
            
            window.location.href = url;
        }
    </script>
</body>
</html>