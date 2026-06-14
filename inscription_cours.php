<?php
require_once 'api/config.php';
verifierConnexion();
verifierRole('etudiant');

$utilisateur = $_SESSION['utilisateur'];
$cours_id = $_GET['id'] ?? 0;

// Récupérer le cours
$stmt = $pdo->prepare("SELECT c.*, u.nom as enseignant FROM cours c JOIN utilisateurs u ON c.enseignant_id = u.id WHERE c.id = ?");
$stmt->execute([$cours_id]);
$cours = $stmt->fetch();

if (!$cours) {
    header('Location: /lms/dashboard.php');
    exit;
}

// Vérifier si déjà inscrit
$stmt = $pdo->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
$stmt->execute([$utilisateur['id'], $cours_id]);
$deja_inscrit = $stmt->fetch();

// Inscrire l'étudiant
if (!$deja_inscrit) {
    $stmt = $pdo->prepare("INSERT INTO inscriptions (etudiant_id, cours_id) VALUES (?, ?)");
    $stmt->execute([$utilisateur['id'], $cours_id]);
}

header('Location: /lms/cours.php?id=' . $cours_id);
exit;
?>