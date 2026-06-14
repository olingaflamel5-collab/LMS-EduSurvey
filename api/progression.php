<?php
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur) {
    echo json_encode(['erreur' => 'Non connecté']);
    exit;
}

// LISTER MA PROGRESSION DANS UN COURS
if ($action === 'ma_progression' && $utilisateur['role'] === 'etudiant') {
    $cours_id = $_GET['cours_id'];
    
    // Vérifier inscription
    $stmt = $pdo->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
    $stmt->execute([$utilisateur['id'], $cours_id]);
    
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("
            SELECT l.*, p.completee FROM lecons l
            LEFT JOIN progression p ON l.id = p.lecon_id AND p.etudiant_id = ?
            WHERE l.cours_id = ?
            ORDER BY l.ordre
        ");
        $stmt->execute([$utilisateur['id'], $cours_id]);
        echo json_encode($stmt->fetchAll());
    } else {
        echo json_encode(['erreur' => 'Non inscrit']);
    }
}

// MARQUER UNE LEÇON COMME COMPLÉTÉE
elseif ($action === 'completer' && $utilisateur['role'] === 'etudiant' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $lecon_id = $_POST['lecon_id'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO progression (etudiant_id, lecon_id, completee) VALUES (?, ?, 1) 
            ON DUPLICATE KEY UPDATE completee = 1");
        $stmt->execute([$utilisateur['id'], $lecon_id]);
        echo json_encode(['succes' => true]);
    } catch (PDOException $e) {
        echo json_encode(['erreur' => 'Erreur']);
    }
}

// MARQUER COMME NON COMPLÉTÉE
elseif ($action === 'decompleter' && $utilisateur['role'] === 'etudiant' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $lecon_id = $_POST['lecon_id'];
    
    $stmt = $pdo->prepare("UPDATE progression SET completee = 0 WHERE etudiant_id = ? AND lecon_id = ?");
    $stmt->execute([$utilisateur['id'], $lecon_id]);
    
    echo json_encode(['succes' => true]);
}

// VOIR LA PROGRESSION D'UN ÉTUDIANT (pour enseignant)
elseif ($action === 'progression_etudiant' && $utilisateur['role'] === 'enseignant') {
    $etudiant_id = $_GET['etudiant_id'];
    $cours_id = $_GET['cours_id'];
    
    // Vérifier que c'est l'enseignant du cours
    $stmt = $pdo->prepare("SELECT id FROM cours WHERE id = ? AND enseignant_id = ?");
    $stmt->execute([$cours_id, $utilisateur['id']]);
    
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("
            SELECT l.id, l.titre, p.completee FROM lecons l
            LEFT JOIN progression p ON l.id = p.lecon_id AND p.etudiant_id = ?
            WHERE l.cours_id = ?
            ORDER BY l.ordre
        ");
        $stmt->execute([$etudiant_id, $cours_id]);
        echo json_encode($stmt->fetchAll());
    } else {
        echo json_encode(['erreur' => 'Non autorisé']);
    }
}

else {
    echo json_encode(['erreur' => 'Action non autorisée']);
}
?>