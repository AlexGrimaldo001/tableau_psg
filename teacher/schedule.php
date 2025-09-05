<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isTeacher()) {
    header('Location: ../student/schedule.php');
    exit();
}

$action = $_GET['action'] ?? 'list';
$year = $_GET['year'] ?? date('Y');
$semester = $_GET['semester'] ?? 1;

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $title = sanitizeInput($_POST['title']);
        $description = sanitizeInput($_POST['description']);
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $day_of_week = sanitizeInput($_POST['day_of_week']);
        $filiere = sanitizeInput($_POST['filiere']);
        $year = (int)$_POST['year'];
        $semester = (int)$_POST['semester'];
        
        try {
            $sql = "INSERT INTO schedules (title, description, start_time, end_time, day_of_week, filiere, year, semester, teacher_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $description, $start_time, $end_time, $day_of_week, $filiere, $year, $semester, $_SESSION['user_id']]);
            
            // Envoyer notification aux étudiants de la filière
            sendNotificationToFiliere($pdo, $filiere, "Nouvel emploi du temps disponible", 
                "Un nouvel horaire '$title' a été ajouté par " . $_SESSION['first_name'] . ' ' . $_SESSION['last_name'], 'schedule');
            
            $_SESSION['success'] = "Horaire ajouté avec succès!";
            header('Location: schedule.php');
            exit();
        } catch (Exception $e) {
            $_SESSION['error'] = "Erreur lors de l'ajout de l'horaire: " . $e->getMessage();
        }
    }
}

// Récupérer les horaires de l'enseignant
$sql = "SELECT * FROM schedules WHERE teacher_id = ? ORDER BY day_of_week, start_time";
$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION['user_id']]);
$schedules = $stmt->fetchAll();

// Récupérer l'emploi du temps complet pour la filière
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
    <title>Gestion des Emplois du Temps - Enseignant</title>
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
                        <h4><i class="fas fa-calendar-alt me-2"></i>Gestion des Emplois du Temps</h4>
                        <div class="btn-group">
                            <a href="schedule.php?action=add" class="btn btn-primary">
                                <i class="fas fa-plus me-1"></i>Ajouter un horaire
                            </a>
                            <button class="btn btn-outline-primary" onclick="exportSchedule()">
                                <i class="fas fa-download me-1"></i>Exporter
                            </button>
                        </div>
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
                            <!-- Formulaire d'ajout d'horaire -->
                            <div class="row">
                                <div class="col-md-8">
                                    <form method="POST">
                                        <div class="form-group mb-3">
                                            <label class="form-label">Titre du cours *</label>
                                            <input type="text" class="form-control" name="title" required>
                                        </div>
                                        
                                        <div class="form-group mb-3">
                                            <label class="form-label">Description</label>
                                            <textarea class="form-control" name="description" rows="3"></textarea>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Jour de la semaine *</label>
                                                    <select class="form-select" name="day_of_week" required>
                                                        <option value="">Sélectionner...</option>
                                                        <option value="monday">Lundi</option>
                                                        <option value="tuesday">Mardi</option>
                                                        <option value="wednesday">Mercredi</option>
                                                        <option value="thursday">Jeudi</option>
                                                        <option value="friday">Vendredi</option>
                                                        <option value="saturday">Samedi</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Heure de début *</label>
                                                    <input type="time" class="form-control" name="start_time" required>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Heure de fin *</label>
                                                    <input type="time" class="form-control" name="end_time" required>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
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
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Année *</label>
                                                    <select class="form-select" name="year" required>
                                                        <option value="2024">2024</option>
                                                        <option value="2023">2023</option>
                                                        <option value="2022">2022</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Semestre *</label>
                                                    <select class="form-select" name="semester" required>
                                                        <option value="1">Semestre 1</option>
                                                        <option value="2">Semestre 2</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save me-1"></i>Ajouter l'horaire
                                            </button>
                                            <a href="schedule.php" class="btn btn-secondary">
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
                                                <strong>Notification automatique:</strong> Une notification sera automatiquement envoyée à tous les étudiants de la filière sélectionnée.
                                            </p>
                                            <p class="small text-muted">
                                                <strong>Horaires:</strong> Les cours peuvent être programmés du lundi au samedi, de 8h à 18h.
                                            </p>
                                            <p class="small text-muted">
                                                <strong>Durée:</strong> La durée minimale d'un cours est de 30 minutes.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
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

                            <!-- Liste des horaires -->
                            <div class="table-responsive mb-4">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Titre</th>
                                            <th>Jour</th>
                                            <th>Heure</th>
                                            <th>Filière</th>
                                            <th>Année/Semestre</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($schedules)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4">
                                                    <i class="fas fa-calendar fa-2x text-muted mb-3"></i>
                                                    <p class="text-muted">Aucun horaire défini</p>
                                                    <a href="schedule.php?action=add" class="btn btn-primary">
                                                        <i class="fas fa-plus me-1"></i>Ajouter votre premier horaire
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($schedules as $schedule_item): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= htmlspecialchars($schedule_item['title']) ?></strong>
                                                        <?php if ($schedule_item['description']): ?>
                                                            <br><small class="text-muted"><?= htmlspecialchars(substr($schedule_item['description'], 0, 50)) ?>...</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $day_labels[$schedule_item['day_of_week']] ?></td>
                                                    <td>
                                                        <?= date('H:i', strtotime($schedule_item['start_time'])) ?> - 
                                                        <?= date('H:i', strtotime($schedule_item['end_time'])) ?>
                                                    </td>
                                                    <td><?= htmlspecialchars(ucfirst($schedule_item['filiere'])) ?></td>
                                                    <td><?= $schedule_item['year'] ?>/S<?= $schedule_item['semester'] ?></td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button class="btn btn-outline-danger" onclick="deleteSchedule(<?= $schedule_item['id'] ?>, '<?= htmlspecialchars($schedule_item['title']) ?>')" title="Supprimer">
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

                            <!-- Emploi du temps visuel -->
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-calendar-alt me-2"></i>Vue d'ensemble - <?= htmlspecialchars(ucfirst($_SESSION['filiere'])) ?></h5>
                                </div>
                                <div class="card-body">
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
                                                                        $is_my_class = ($item['teacher_id'] == $_SESSION['user_id']);
                                                                        $bg_class = $is_my_class ? 'bg-success' : 'bg-primary';
                                                                        ?>
                                                                        <div class="schedule-item <?= $bg_class ?> text-white p-2 rounded" 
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
                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center">
                                                <div class="schedule-item bg-success text-white p-2 rounded me-2" style="width: 20px; height: 20px;"></div>
                                                <span class="small">Mes cours</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="d-flex align-items-center">
                                                <div class="schedule-item bg-primary text-white p-2 rounded me-2" style="width: 20px; height: 20px;"></div>
                                                <span class="small">Autres cours</span>
                                            </div>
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

        function deleteSchedule(scheduleId, title) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer l'horaire "${title}" ?`)) {
                fetch('../ajax/delete_schedule.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: scheduleId})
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

        function viewWeek() {
            alert('Vue semaine en cours de développement');
        }

        function viewMonth() {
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
    </style>
</body>
</html>