<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isStudent()) {
    header('Location: ../teacher/schedule.php');
    exit();
}

$year = $_GET['year'] ?? date('Y');
$semester = $_GET['semester'] ?? 1;

// Récupérer l'emploi du temps
$schedule = getScheduleByFiliere($pdo, $_SESSION['filiere'], $year, $semester);

// Organiser les horaires par jour
$schedule_by_day = [];
$days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
$day_labels = [
    'monday' => 'Lundi',
    'tuesday' => 'Mardi', 
    'wednesday' => 'Mercredi',
    'thursday' => 'Jeudi',
    'friday' => 'Vendredi',
    'saturday' => 'Samedi'
];

foreach ($days as $day) {
    $schedule_by_day[$day] = [];
}

foreach ($schedule as $item) {
    $schedule_by_day[$item['day_of_week']][] = $item;
}

// Trier les horaires par heure de début
foreach ($schedule_by_day as $day => $items) {
    usort($schedule_by_day[$day], function($a, $b) {
        return strcmp($a['start_time'], $b['start_time']);
    });
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emploi du Temps - Étudiant</title>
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
                        <a class="nav-link active" href="schedule.php">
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
                        <h4><i class="fas fa-calendar-alt me-2"></i>Emploi du Temps - <?= htmlspecialchars(ucfirst($_SESSION['filiere'])) ?></h4>
                        <div class="btn-group">
                            <button class="btn btn-outline-primary" onclick="exportSchedule()">
                                <i class="fas fa-download me-1"></i>Exporter
                            </button>
                            <button class="btn btn-outline-secondary" onclick="printSchedule()">
                                <i class="fas fa-print me-1"></i>Imprimer
                            </button>
                        </div>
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
                            <div class="col-md-6">
                                <label class="form-label">&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-outline-info" onclick="viewWeek()">
                                        <i class="fas fa-calendar-week me-1"></i>Vue Semaine
                                    </button>
                                    <button class="btn btn-outline-info" onclick="viewMonth()">
                                        <i class="fas fa-calendar me-1"></i>Vue Mois
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Emploi du temps -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th style="width: 12%;">Heure</th>
                                        <?php foreach ($days as $day): ?>
                                            <th style="width: 14.6%;"><?= $day_labels[$day] ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Créer des créneaux horaires de 8h à 18h
                                    $time_slots = [];
                                    for ($hour = 8; $hour <= 18; $hour++) {
                                        $time_slots[] = sprintf('%02d:00', $hour);
                                        if ($hour < 18) {
                                            $time_slots[] = sprintf('%02d:30', $hour);
                                        }
                                    }
                                    
                                    foreach ($time_slots as $time_slot):
                                        $has_class = false;
                                        foreach ($schedule_by_day as $day => $items) {
                                            foreach ($items as $item) {
                                                if ($item['start_time'] <= $time_slot && $item['end_time'] > $time_slot) {
                                                    $has_class = true;
                                                    break 2;
                                                }
                                            }
                                        }
                                    ?>
                                        <tr>
                                            <td class="text-center fw-bold bg-light"><?= $time_slot ?></td>
                                            <?php foreach ($days as $day): ?>
                                                <td class="schedule-cell">
                                                    <?php
                                                    $class_found = false;
                                                    foreach ($schedule_by_day[$day] as $item) {
                                                        if ($item['start_time'] <= $time_slot && $item['end_time'] > $time_slot) {
                                                            $class_found = true;
                                                            $duration = (strtotime($item['end_time']) - strtotime($item['start_time'])) / 3600;
                                                            $rowspan = max(1, round($duration * 2)); // 2 créneaux par heure
                                                            ?>
                                                            <div class="schedule-item bg-primary text-white p-2 rounded" 
                                                                 style="min-height: 40px;" 
                                                                 data-bs-toggle="tooltip" 
                                                                 title="<?= htmlspecialchars($item['title']) ?> - <?= htmlspecialchars($item['first_name'] . ' ' . $item['last_name']) ?>">
                                                                <div class="fw-bold"><?= htmlspecialchars($item['title']) ?></div>
                                                                <div class="small">
                                                                    <?= date('H:i', strtotime($item['start_time'])) ?> - <?= date('H:i', strtotime($item['end_time'])) ?>
                                                                </div>
                                                                <div class="small">
                                                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($item['first_name'] . ' ' . $item['last_name']) ?>
                                                                </div>
                                                            </div>
                                                            <?php
                                                            break;
                                                        }
                                                    }
                                                    if (!$class_found): ?>
                                                        <div class="schedule-empty" style="min-height: 40px;"></div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Légende -->
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6><i class="fas fa-info-circle me-2"></i>Informations</h6>
                                        <ul class="mb-0 small">
                                            <li><strong>Année:</strong> <?= $year ?></li>
                                            <li><strong>Semestre:</strong> <?= $semester ?></li>
                                            <li><strong>Filière:</strong> <?= htmlspecialchars(ucfirst($_SESSION['filiere'])) ?></li>
                                            <li><strong>Total des cours:</strong> <?= count($schedule) ?></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6><i class="fas fa-clock me-2"></i>Horaires</h6>
                                        <ul class="mb-0 small">
                                            <li><strong>Début:</strong> 08:00</li>
                                            <li><strong>Fin:</strong> 18:00</li>
                                            <li><strong>Créneaux:</strong> 30 minutes</li>
                                            <li><strong>Jours:</strong> Lundi - Samedi</li>
                                        </ul>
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
        function updateFilters() {
            const year = document.getElementById('yearSelect').value;
            const semester = document.getElementById('semesterSelect').value;
            
            window.location.href = `schedule.php?year=${year}&semester=${semester}`;
        }

        function exportSchedule() {
            const year = document.getElementById('yearSelect').value;
            const semester = document.getElementById('semesterSelect').value;
            
            window.open(`../export/schedule.php?year=${year}&semester=${semester}`, '_blank');
        }

        function printSchedule() {
            window.print();
        }

        function viewWeek() {
            // Fonctionnalité pour vue semaine (à implémenter)
            alert('Vue semaine en cours de développement');
        }

        function viewMonth() {
            // Fonctionnalité pour vue mois (à implémenter)
            alert('Vue mois en cours de développement');
        }

        // Initialiser les tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>

    <style>
        .schedule-cell {
            vertical-align: top;
            padding: 2px;
        }
        
        .schedule-item {
            font-size: 0.8rem;
            margin-bottom: 2px;
        }
        
        .schedule-empty {
            border: 1px dashed #dee2e6;
            border-radius: 4px;
        }
        
        @media print {
            .btn, .form-select, .card-header {
                display: none !important;
            }
            
            .table {
                font-size: 0.8rem;
            }
            
            .schedule-item {
                font-size: 0.7rem;
            }
        }
    </style>
</body>
</html>