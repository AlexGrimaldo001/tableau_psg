<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$year = $_GET['year'] ?? date('Y');
$semester = $_GET['semester'] ?? 1;

// Récupérer l'emploi du temps
$schedule = getScheduleByFiliere($pdo, $_SESSION['filiere'], $year, $semester);

// Créer le fichier CSV
$filename = "emploi_du_temps_" . $_SESSION['filiere'] . "_" . $year . "_S" . $semester . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// En-têtes CSV
fputcsv($output, ['Titre', 'Description', 'Jour', 'Heure de Début', 'Heure de Fin', 'Enseignant']);

// Données
foreach ($schedule as $item) {
    $day_labels = [
        'monday' => 'Lundi',
        'tuesday' => 'Mardi', 
        'wednesday' => 'Mercredi',
        'thursday' => 'Jeudi',
        'friday' => 'Vendredi',
        'saturday' => 'Samedi'
    ];
    
    fputcsv($output, [
        $item['title'],
        $item['description'] ?? '',
        $day_labels[$item['day_of_week']],
        $item['start_time'],
        $item['end_time'],
        $item['first_name'] . ' ' . $item['last_name']
    ]);
}

fclose($output);
exit();
?>