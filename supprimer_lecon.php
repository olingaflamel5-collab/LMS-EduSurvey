<?php
require_once 'api/config.php';
verifierConnexion();
verifierRole('enseignant');

$utilisateur = $_SESSION['utilisateur'];
$lecon_id = $_GET['id'] ?? 0;

// Vérifier que la leçon appartient à l'enseignant
$stmt = $pdo->prepare("
    SELECT l.*, c.id as cours_id FROM lecons l
    JOIN cours c ON l.cours_id = c.id
    WHERE l.id = ? AND c.enseignant_id = ?
");
$stmt->execute([$lecon_id, $utilisateur['id']]);
$lecon = $stmt->fetch();

if (!$lecon) {
    header('Location: /lms/dashboard.php');
    exit;
}

// Supprimer la leçon
$stmt = $pdo->prepare("DELETE FROM lecons WHERE id = ?");
$stmt->execute([$lecon_id]);

header('Location: /lms/cours.php?id=' . $lecon['cours_id']);
exit;
?>