<?php
/**
 * tache_update.php — Bascule l'état "fait" d'une tâche (appelé en AJAX).
 * Vérifie que la tâche appartient bien à l'employé connecté avant d'écrire.
 */

session_start();
require __DIR__ . '/config/db.php';

header('Content-Type: application/json');

if (empty($_SESSION['employe_id'])) {
    http_response_code(401);
    echo json_encode(['succes' => false, 'erreur' => 'Non connecté.']);
    exit;
}

$employeId = (int) $_SESSION['employe_id'];
$data      = json_decode(file_get_contents('php://input'), true);
$tacheId   = isset($data['id']) ? (int) $data['id'] : 0;

if ($tacheId <= 0) {
    http_response_code(400);
    echo json_encode(['succes' => false, 'erreur' => 'Identifiant de tâche invalide.']);
    exit;
}

// Vérifie que la tâche appartient bien à cet employé
$stmt = $pdo->prepare('SELECT fait FROM taches WHERE id = :id AND employe_id = :employe_id');
$stmt->execute(['id' => $tacheId, 'employe_id' => $employeId]);
$tache = $stmt->fetch();

if (!$tache) {
    http_response_code(404);
    echo json_encode(['succes' => false, 'erreur' => 'Tâche introuvable.']);
    exit;
}

$nouvelEtat = $tache['fait'] ? 0 : 1;

$stmt = $pdo->prepare('UPDATE taches SET fait = :fait WHERE id = :id AND employe_id = :employe_id');
$stmt->execute(['fait' => $nouvelEtat, 'id' => $tacheId, 'employe_id' => $employeId]);

echo json_encode(['succes' => true, 'fait' => $nouvelEtat]);
