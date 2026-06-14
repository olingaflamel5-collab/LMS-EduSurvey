<?php
header('Content-Type: application/json');
require_once 'config.php';

$utilisateur = $_SESSION['utilisateur'] ?? null;
if (!$utilisateur) {
    echo json_encode(['succes' => false, 'message' => 'Non connecté']);
    exit;
}

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== 0) {
    echo json_encode(['succes' => false, 'message' => 'Aucun fichier']);
    exit;
}

$ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if (!in_array($ext, $allowed)) {
    echo json_encode(['succes' => false, 'message' => 'Format non supporté']);
    exit;
}

if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
    echo json_encode(['succes' => false, 'message' => 'Fichier trop grand (max 2MB)']);
    exit;
}

$nom = 'photo_' . $utilisateur['id'] . '_' . uniqid() . '.' . $ext;
$dest = '/opt/lampp/htdocs/lms/uploads/' . $nom;

if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
    // Supprimer ancienne photo
    if ($utilisateur['photo']) {
        @unlink('/opt/lampp/htdocs/lms/uploads/' . $utilisateur['photo']);
    }

    $stmt = $pdo->prepare("UPDATE utilisateurs SET photo = ? WHERE id = ?");
    $stmt->execute([$nom, $utilisateur['id']]);

    // Mettre à jour la session
    $_SESSION['utilisateur']['photo'] = $nom;

    echo json_encode(['succes' => true, 'photo' => $nom]);
} else {
    echo json_encode(['succes' => false, 'message' => 'Erreur upload']);
}
?>