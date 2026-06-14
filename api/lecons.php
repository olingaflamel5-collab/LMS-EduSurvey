<?php
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur) {
    echo json_encode(['erreur' => 'Non connecté']);
    exit;
}

// LISTER LES LEÇONS D'UN COURS
if ($action === 'liste') {
    $cours_id = $_GET['cours_id'];
    
    $stmt = $pdo->prepare("SELECT * FROM lecons WHERE cours_id = ? ORDER BY ordre");
    $stmt->execute([$cours_id]);
    echo json_encode($stmt->fetchAll());
}

// CRÉER UNE LEÇON
elseif ($action === 'creer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cours_id = $_POST['cours_id'];
    $titre = $_POST['titre'];
    $contenu = $_POST['contenu'];
    
    // Vérifier que l'utilisateur est l'enseignant du cours
    $stmt = $pdo->prepare("SELECT id FROM cours WHERE id = ? AND enseignant_id = ?");
    $stmt->execute([$cours_id, $utilisateur['id']]);
    
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO lecons (cours_id, titre, contenu, ordre) VALUES (?, ?, ?, (SELECT COALESCE(MAX(ordre), 0) + 1 FROM lecons WHERE cours_id = ?))");
        $stmt->execute([$cours_id, $titre, $contenu, $cours_id]);
        echo json_encode(['succes' => true, 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['erreur' => 'Non autorisé']);
    }
}

// METTRE À JOUR UNE LEÇON
elseif ($action === 'editer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $titre = $_POST['titre'];
    $contenu = $_POST['contenu'];
    
    $stmt = $pdo->prepare("
        UPDATE lecons SET titre = ?, contenu = ? 
        WHERE id = ? AND cours_id IN (SELECT id FROM cours WHERE enseignant_id = ?)
    ");
    $stmt->execute([$titre, $contenu, $id, $utilisateur['id']]);
    
    echo json_encode(['succes' => true]);
}

// SUPPRIMER UNE LEÇON
elseif ($action === 'supprimer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    
    $stmt = $pdo->prepare("
        DELETE FROM lecons 
        WHERE id = ? AND cours_id IN (SELECT id FROM cours WHERE enseignant_id = ?)
    ");
    $stmt->execute([$id, $utilisateur['id']]);
    
    echo json_encode(['succes' => true]);
}

else {
    echo json_encode(['erreur' => 'Action non autorisée']);
}
?>