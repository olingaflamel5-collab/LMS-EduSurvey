<?php
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur) {
    echo json_encode(['erreur' => 'Non connecté']);
    exit;
}

// LISTER LES COURS D'UN ENSEIGNANT
if ($action === 'liste' && $utilisateur['role'] === 'enseignant') {
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE enseignant_id = ? ORDER BY created_at DESC");
    $stmt->execute([$utilisateur['id']]);
    echo json_encode($stmt->fetchAll());
}

// CRÉER UN COURS
elseif ($action === 'creer' && $utilisateur['role'] === 'enseignant' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = $_POST['titre'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("INSERT INTO cours (titre, description, enseignant_id) VALUES (?, ?, ?)");
    $stmt->execute([$titre, $description, $utilisateur['id']]);
    
    echo json_encode(['succes' => true, 'id' => $pdo->lastInsertId()]);
}

// METTRE À JOUR UN COURS
elseif ($action === 'editer' && $utilisateur['role'] === 'enseignant' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $titre = $_POST['titre'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("UPDATE cours SET titre = ?, description = ? WHERE id = ? AND enseignant_id = ?");
    $stmt->execute([$titre, $description, $id, $utilisateur['id']]);
    
    echo json_encode(['succes' => true]);
}

// SUPPRIMER UN COURS
elseif ($action === 'supprimer' && $utilisateur['role'] === 'enseignant' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    
    $stmt = $pdo->prepare("DELETE FROM cours WHERE id = ? AND enseignant_id = ?");
    $stmt->execute([$id, $utilisateur['id']]);
    
    echo json_encode(['succes' => true]);
}

else {
    echo json_encode(['erreur' => 'Action non autorisée']);
}
?>