<?php
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur) {
    echo json_encode(['erreur' => 'Non connecté']);
    exit;
}

// LISTER LES INSCRIPTIONS D'UN ÉTUDIANT
if ($action === 'mes_cours' && $utilisateur['role'] === 'etudiant') {
    $stmt = $pdo->prepare("
        SELECT c.* FROM cours c
        INNER JOIN inscriptions i ON c.id = i.cours_id
        WHERE i.etudiant_id = ?
        ORDER BY i.created_at DESC
    ");
    $stmt->execute([$utilisateur['id']]);
    echo json_encode($stmt->fetchAll());
}

// LISTER LES INSCRITS À UN COURS
elseif ($action === 'inscrits' && $utilisateur['role'] === 'enseignant') {
    $cours_id = $_GET['cours_id'];
    
    // Vérifier que c'est l'enseignant du cours
    $stmt = $pdo->prepare("SELECT id FROM cours WHERE id = ? AND enseignant_id = ?");
    $stmt->execute([$cours_id, $utilisateur['id']]);
    
    if ($stmt->fetch()) {
        $stmt = $pdo->prepare("
            SELECT u.id, u.nom, u.email FROM utilisateurs u
            INNER JOIN inscriptions i ON u.id = i.etudiant_id
            WHERE i.cours_id = ?
            ORDER BY i.created_at DESC
        ");
        $stmt->execute([$cours_id]);
        echo json_encode($stmt->fetchAll());
    } else {
        echo json_encode(['erreur' => 'Non autorisé']);
    }
}

// S'INSCRIRE À UN COURS
elseif ($action === 'inscrire' && $utilisateur['role'] === 'etudiant' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cours_id = $_POST['cours_id'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO inscriptions (etudiant_id, cours_id) VALUES (?, ?)");
        $stmt->execute([$utilisateur['id'], $cours_id]);
        echo json_encode(['succes' => true]);
    } catch (PDOException $e) {
        echo json_encode(['erreur' => 'Déjà inscrit à ce cours']);
    }
}

// SE DÉSINSCRIRE
elseif ($action === 'desinscrire' && $utilisateur['role'] === 'etudiant' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cours_id = $_POST['cours_id'];
    
    $stmt = $pdo->prepare("DELETE FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
    $stmt->execute([$utilisateur['id'], $cours_id]);
    
    echo json_encode(['succes' => true]);
}

else {
    echo json_encode(['erreur' => 'Action non autorisée']);
}
?>