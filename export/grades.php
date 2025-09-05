<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();
if (!isStudent()) {
    header('HTTP/1.0 403 Forbidden');
    exit('Accès refusé');
}

$year = $_GET['year'] ?? date('Y');
$semester = $_GET['semester'] ?? 1;
$session_type = $_GET['session_type'] ?? 'controle_continu';

// Récupérer les notes de l'étudiant
$grades = getGradesByStudent($pdo, $_SESSION['user_id'], $year, $semester, $session_type);

// Créer le fichier CSV
$filename = "notes_" . $_SESSION['first_name'] . "_" . $_SESSION['last_name'] . "_" . $year . "_S" . $semester . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// En-têtes CSV
fputcsv($output, ['Matière', 'Code', 'Type de Session', 'Date de Publication']);

// Données
foreach ($grades as $grade) {
    $session_labels = [
        'controle_continu' => 'Contrôle Continu',
        'session_normale' => 'Session Normale',
        'session_rattrapage' => 'Session de Rattrapage'
    ];
    
    fputcsv($output, [
        $grade['course_title'],
        $grade['course_code'],
        $session_labels[$grade['session_type']],
        date('d/m/Y H:i', strtotime($grade['created_at']))
    ]);
}

fclose($output);
exit();
?>