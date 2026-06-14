<?php
require_once 'api/config.php';
verifierConnexion();
verifierRole('enseignant');

$utilisateur = $_SESSION['utilisateur'];
$cours_id = $_GET['id'] ?? 0;

// Vérifier que le cours appartient à l'enseignant
$stmt = $pdo->prepare("SELECT id FROM cours WHERE id = ? AND enseignant_id = ?");
$stmt->execute([$cours_id, $utilisateur['id']]);
$cours = $stmt->fetch();

if (!$cours) {
    header('Location: /lms/dashboard.php');
    exit;
}

// Supprimer le cours (les leçons et inscriptions se suppriment en cascade)
$stmt = $pdo->prepare("DELETE FROM cours WHERE id = ? AND enseignant_id = ?");
$stmt->execute([$cours_id, $utilisateur['id']]);

header('Location: /lms/dashboard.php');
exit;
?>