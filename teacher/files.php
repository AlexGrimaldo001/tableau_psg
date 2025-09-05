<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isTeacher()) {
    header('Location: ../student/files.php');
    exit();
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'upload_file') {
        $description = sanitizeInput($_POST['description']);
        
        // Upload du fichier
        if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/shared_files/';
            $file_path = uploadFile($_FILES['file'], $upload_dir);
            
            if ($file_path) {
                try {
                    $sql = "INSERT INTO shared_files (user_id, filiere, filename, file_path, file_size, description) 
                            VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        $_SESSION['user_id'], 
                        $_SESSION['filiere'], 
                        $_FILES['file']['name'], 
                        $file_path, 
                        $_FILES['file']['size'], 
                        $description
                    ]);
                    
                    $_SESSION['success'] = "Fichier partagé avec succès!";
                    header('Location: files.php');
                    exit();
                } catch (Exception $e) {
                    $_SESSION['error'] = "Erreur lors du partage du fichier: " . $e->getMessage();
                }
            } else {
                $_SESSION['error'] = "Erreur lors de l'upload du fichier.";
            }
        } else {
            $_SESSION['error'] = "Veuillez sélectionner un fichier.";
        }
    }
}

// Récupérer les fichiers partagés
$files = getSharedFiles($pdo, $_SESSION['filiere'], 100);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fichiers Partagés - Enseignant</title>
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
                        <a class="nav-link active" href="files.php">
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
                        <h4><i class="fas fa-file-alt me-2"></i>Fichiers Partagés - <?= htmlspecialchars(ucfirst($_SESSION['filiere'])) ?></h4>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadFileModal">
                            <i class="fas fa-upload me-1"></i>Partager un fichier
                        </button>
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

                        <!-- Barre de recherche -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="searchInput" placeholder="Rechercher un fichier...">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-outline-primary" onclick="sortFiles('name')">
                                        <i class="fas fa-sort-alpha-down me-1"></i>Nom
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" onclick="sortFiles('date')">
                                        <i class="fas fa-sort-numeric-down me-1"></i>Date
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" onclick="sortFiles('size')">
                                        <i class="fas fa-sort-amount-down me-1"></i>Taille
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Liste des fichiers -->
                        <div id="filesList">
                            <?php if (empty($files)): ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Aucun fichier partagé</h5>
                                    <p class="text-muted">Soyez le premier à partager un fichier!</p>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadFileModal">
                                        <i class="fas fa-upload me-1"></i>Partager un fichier
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($files as $file): ?>
                                        <div class="col-md-6 col-lg-4 mb-4 file-item" 
                                             data-name="<?= strtolower(htmlspecialchars($file['filename'])) ?>"
                                             data-date="<?= strtotime($file['created_at']) ?>"
                                             data-size="<?= $file['file_size'] ?>">
                                            <div class="card h-100">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-start">
                                                        <div class="flex-shrink-0">
                                                            <?php
                                                            $extension = strtolower(pathinfo($file['filename'], PATHINFO_EXTENSION));
                                                            $icon_class = 'fas fa-file';
                                                            $icon_color = 'text-secondary';
                                                            
                                                            switch ($extension) {
                                                                case 'pdf':
                                                                    $icon_class = 'fas fa-file-pdf';
                                                                    $icon_color = 'text-danger';
                                                                    break;
                                                                case 'doc':
                                                                case 'docx':
                                                                    $icon_class = 'fas fa-file-word';
                                                                    $icon_color = 'text-primary';
                                                                    break;
                                                                case 'xls':
                                                                case 'xlsx':
                                                                    $icon_class = 'fas fa-file-excel';
                                                                    $icon_color = 'text-success';
                                                                    break;
                                                                case 'ppt':
                                                                case 'pptx':
                                                                    $icon_class = 'fas fa-file-powerpoint';
                                                                    $icon_color = 'text-warning';
                                                                    break;
                                                                case 'jpg':
                                                                case 'jpeg':
                                                                case 'png':
                                                                case 'gif':
                                                                    $icon_class = 'fas fa-file-image';
                                                                    $icon_color = 'text-info';
                                                                    break;
                                                                case 'zip':
                                                                case 'rar':
                                                                    $icon_class = 'fas fa-file-archive';
                                                                    $icon_color = 'text-dark';
                                                                    break;
                                                            }
                                                            ?>
                                                            <i class="<?= $icon_class ?> fa-2x <?= $icon_color ?>"></i>
                                                        </div>
                                                        <div class="flex-grow-1 ms-3">
                                                            <h6 class="card-title mb-1"><?= htmlspecialchars($file['filename']) ?></h6>
                                                            <p class="card-text small text-muted mb-2">
                                                                <?= formatFileSize($file['file_size']) ?>
                                                            </p>
                                                            <?php if ($file['description']): ?>
                                                                <p class="card-text small"><?= htmlspecialchars(substr($file['description'], 0, 100)) ?>...</p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="card-footer bg-transparent">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <i class="fas fa-user me-1"></i>
                                                            <?= htmlspecialchars($file['first_name'] . ' ' . $file['last_name']) ?>
                                                        </small>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="../download.php?file=<?= urlencode($file['file_path']) ?>" 
                                                               class="btn btn-outline-primary" title="Télécharger">
                                                                <i class="fas fa-download"></i>
                                                            </a>
                                                            <button class="btn btn-outline-info" onclick="showFileInfo(<?= $file['id'] ?>)" title="Informations">
                                                                <i class="fas fa-info"></i>
                                                            </button>
                                                            <?php if ($file['user_id'] == $_SESSION['user_id']): ?>
                                                                <button class="btn btn-outline-danger" onclick="deleteFile(<?= $file['id'] ?>, '<?= htmlspecialchars($file['filename']) ?>')" title="Supprimer">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted d-block mt-1">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?= getTimeAgo($file['created_at']) ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal upload de fichier -->
    <div class="modal fade" id="uploadFileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Partager un fichier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="upload_file">
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Fichier *</label>
                            <input type="file" class="form-control" name="file" required>
                            <div class="form-text">Formats acceptés: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, ZIP</div>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Décrivez le contenu du fichier..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload me-1"></i>Partager
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal informations fichier -->
    <div class="modal fade" id="fileInfoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Informations du fichier</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="fileInfoContent">
                    <!-- Contenu dynamique -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    <script>
        // Recherche de fichiers
        document.getElementById('searchInput').addEventListener('input', function() {
            var searchTerm = this.value.toLowerCase();
            var fileItems = document.querySelectorAll('.file-item');
            
            fileItems.forEach(function(item) {
                var fileName = item.dataset.name;
                if (fileName.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });

        // Tri des fichiers
        function sortFiles(criteria) {
            var container = document.getElementById('filesList');
            var items = Array.from(container.querySelectorAll('.file-item'));
            
            items.sort(function(a, b) {
                switch (criteria) {
                    case 'name':
                        return a.dataset.name.localeCompare(b.dataset.name);
                    case 'date':
                        return parseInt(b.dataset.date) - parseInt(a.dataset.date);
                    case 'size':
                        return parseInt(b.dataset.size) - parseInt(a.dataset.size);
                    default:
                        return 0;
                }
            });
            
            items.forEach(function(item) {
                container.appendChild(item);
            });
        }

        // Affichage des informations du fichier
        function showFileInfo(fileId) {
            // Ici vous pourriez faire un appel AJAX pour récupérer les détails du fichier
            document.getElementById('fileInfoContent').innerHTML = '<p>Chargement des informations...</p>';
            var modal = new bootstrap.Modal(document.getElementById('fileInfoModal'));
            modal.show();
        }

        // Suppression d'un fichier
        function deleteFile(fileId, fileName) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer "${fileName}" ?`)) {
                fetch('../ajax/delete_shared_file.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: fileId})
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