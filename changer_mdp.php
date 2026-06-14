<?php
header('Content-Type: application/json');
require_once 'config.php';

$utilisateur = $_SESSION['utilisateur'] ?? null;
if (!$utilisateur) {
    echo json_encode(['succes' => false, 'message' => 'Non connecté']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$actuel = $data['actuel'] ?? '';
$nouveau = $data['nouveau'] ?? '';

// Vérifier le mot de passe actuel
$stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
$stmt->execute([$utilisateur['id']]);
$user = $stmt->fetch();

if (!password_verify($actuel, $user['mot_de_passe'])) {
    echo json_encode(['succes' => false, 'message' => 'Mot de passe actuel incorrect']);
    exit;
}

// Mettre à jour
$hash = password_hash($nouveau, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?");
$stmt->execute([$hash, $utilisateur['id']]);

echo json_encode(['succes' => true]);
?>