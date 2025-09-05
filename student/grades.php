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
$session_type = $_GET['session_type'] ?? 'controle_continu';

// Récupérer les notes de l'étudiant
$grades = getGradesByStudent($pdo, $_SESSION['user_id'], $year, $semester, $session_type);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notes - Étudiant</title>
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
                        <a class="nav-link active" href="grades.php">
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
                        <h4><i class="fas fa-chart-line me-2"></i>Consultation des Notes</h4>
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
                                <label class="form-label">Type de session</label>
                                <select class="form-select" id="sessionTypeSelect" onchange="updateFilters()">
                                    <option value="controle_continu" <?= $session_type == 'controle_continu' ? 'selected' : '' ?>>Contrôle Continu</option>
                                    <option value="session_normale" <?= $session_type == 'session_normale' ? 'selected' : '' ?>>Session Normale</option>
                                    <option value="session_rattrapage" <?= $session_type == 'session_rattrapage' ? 'selected' : '' ?>>Session de Rattrapage</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-grid">
                                    <button class="btn btn-outline-primary" onclick="exportGrades()">
                                        <i class="fas fa-download me-1"></i>Exporter
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Liste des notes -->
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Matière</th>
                                        <th>Code</th>
                                        <th>Type de Session</th>
                                        <th>Date de Publication</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($grades)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4">
                                                <i class="fas fa-chart-line fa-2x text-muted mb-3"></i>
                                                <p class="text-muted">Aucune note disponible pour cette période</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($grades as $grade): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($grade['course_title']) ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?= htmlspecialchars($grade['course_code']) ?></span>
                                                </td>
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
                                                    <a href="../download.php?file=<?= urlencode($grade['file_path']) ?>" 
                                                       class="btn btn-primary btn-sm">
                                                        <i class="fas fa-download me-1"></i>Télécharger
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Statistiques des notes -->
                        <?php if (!empty($grades)): ?>
                            <div class="row mt-4">
                                <div class="col-md-4">
                                    <div class="card bg-primary text-white">
                                        <div class="card-body text-center">
                                            <h4><?= count($grades) ?></h4>
                                            <p class="mb-0">Notes Disponibles</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-success text-white">
                                        <div class="card-body text-center">
                                            <h4><?= $year ?></h4>
                                            <p class="mb-0">Année Académique</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-info text-white">
                                        <div class="card-body text-center">
                                            <h4>Semestre <?= $semester ?></h4>
                                            <p class="mb-0">Période</p>
                                        </div>
                                    </div>
                                </div>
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
            const sessionType = document.getElementById('sessionTypeSelect').value;
            
            window.location.href = `grades.php?year=${year}&semester=${semester}&session_type=${sessionType}`;
        }

        function exportGrades() {
            const year = document.getElementById('yearSelect').value;
            const semester = document.getElementById('semesterSelect').value;
            const sessionType = document.getElementById('sessionTypeSelect').value;
            
            window.open(`../export/grades.php?year=${year}&semester=${semester}&session_type=${sessionType}`, '_blank');
        }
    </script>
</body>
</html>