<?php
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur) {
    echo json_encode(['succes' => false, 'message' => 'Non connecté']);
    exit;
}

// GÉNÉRER UN CERTIFICAT
if ($action === 'generer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $module_id = $data['module_id'];
    $etudiant_id = $utilisateur['id'];

    // Vérifier que le module est validé
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total FROM cours c
        JOIN cours_module cm ON c.id = cm.cours_id
        WHERE cm.module_id = ?
    ");
    $stmt->execute([$module_id]);
    $total_cours = $stmt->fetch()['total'];

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT c.id) as valides
        FROM cours c
        JOIN cours_module cm ON c.id = cm.cours_id
        JOIN lecons l ON l.cours_id = c.id
        JOIN progression p ON p.lecon_id = l.id AND p.etudiant_id = ? AND p.completee = 1
        WHERE cm.module_id = ?
    ");
    $stmt->execute([$etudiant_id, $module_id]);
    $cours_valides = $stmt->fetch()['valides'];

    if ($cours_valides < $total_cours) {
        echo json_encode(['succes' => false, 'message' => 'Module non complété']);
        exit;
    }

    // Vérifier si certificat existe déjà
    $stmt = $pdo->prepare("SELECT * FROM certificats WHERE etudiant_id = ? AND module_id = ?");
    $stmt->execute([$etudiant_id, $module_id]);
    $existant = $stmt->fetch();

    if ($existant) {
        echo json_encode(['succes' => true, 'code' => $existant['code_certificat']]);
        exit;
    }

    // Générer code unique
    $code = 'CERT-' . strtoupper(uniqid());

    $stmt = $pdo->prepare("INSERT INTO certificats (etudiant_id, module_id, code_certificat) VALUES (?, ?, ?)");
    $stmt->execute([$etudiant_id, $module_id, $code]);

    echo json_encode(['succes' => true, 'code' => $code]);
}

// MES CERTIFICATS
elseif ($action === 'mes_certificats') {
    $stmt = $pdo->prepare("
        SELECT cert.*, m.titre as module_titre, m.description as module_desc
        FROM certificats cert
        JOIN modules m ON cert.module_id = m.id
        WHERE cert.etudiant_id = ?
        ORDER BY cert.date_obtention DESC
    ");
    $stmt->execute([$utilisateur['id']]);
    echo json_encode(['succes' => true, 'certificats' => $stmt->fetchAll()]);
}

// VÉRIFIER UN CERTIFICAT (public)
elseif ($action === 'verifier') {
    $code = $_GET['code'] ?? '';

    $stmt = $pdo->prepare("
        SELECT cert.*, u.nom as etudiant, m.titre as module_titre
        FROM certificats cert
        JOIN utilisateurs u ON cert.etudiant_id = u.id
        JOIN modules m ON cert.module_id = m.id
        WHERE cert.code_certificat = ?
    ");
    $stmt->execute([$code]);
    $cert = $stmt->fetch();

    if ($cert) {
        echo json_encode(['succes' => true, 'certificat' => $cert]);
    } else {
        echo json_encode(['succes' => false, 'message' => 'Certificat invalide']);
    }
}

else {
    echo json_encode(['succes' => false, 'message' => 'Action non autorisée']);
}
?>