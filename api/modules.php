<?php
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur) {
    echo json_encode(['succes' => false, 'message' => 'Non connecté']);
    exit;
}

// LISTER LES MODULES
if ($action === 'liste') {
    $stmt = $pdo->query("
        SELECT m.*, u.nom as promoteur, COUNT(cm.cours_id) as nb_cours
        FROM modules m
        JOIN utilisateurs u ON m.promoteur_id = u.id
        LEFT JOIN cours_module cm ON m.id = cm.module_id
        GROUP BY m.id
        ORDER BY m.created_at DESC
    ");
    echo json_encode(['succes' => true, 'modules' => $stmt->fetchAll()]);
}

// CRÉER UN MODULE
elseif ($action === 'creer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($utilisateur['role'] !== 'promoteur' && $utilisateur['role'] !== 'admin') {
        echo json_encode(['succes' => false, 'message' => 'Non autorisé']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $titre = $data['titre'];
    $description = $data['description'];
    $cours_ids = $data['cours_ids'];

    $stmt = $pdo->prepare("INSERT INTO modules (titre, description, promoteur_id) VALUES (?, ?, ?)");
    $stmt->execute([$titre, $description, $utilisateur['id']]);
    $module_id = $pdo->lastInsertId();

    foreach ($cours_ids as $ordre => $cours_id) {
        $stmt = $pdo->prepare("INSERT INTO cours_module (module_id, cours_id, ordre) VALUES (?, ?, ?)");
        $stmt->execute([$module_id, $cours_id, $ordre + 1]);
    }

    echo json_encode(['succes' => true, 'module_id' => $module_id]);
}

// VOIR UN MODULE
elseif ($action === 'voir') {
    $module_id = $_GET['module_id'];

    $stmt = $pdo->prepare("
        SELECT m.*, u.nom as promoteur FROM modules m
        JOIN utilisateurs u ON m.promoteur_id = u.id
        WHERE m.id = ?
    ");
    $stmt->execute([$module_id]);
    $module = $stmt->fetch();

    $stmt = $pdo->prepare("
        SELECT c.*, u.nom as enseignant FROM cours c
        JOIN cours_module cm ON c.id = cm.cours_id
        JOIN utilisateurs u ON c.enseignant_id = u.id
        WHERE cm.module_id = ?
        ORDER BY cm.ordre
    ");
    $stmt->execute([$module_id]);
    $cours = $stmt->fetchAll();

    echo json_encode(['succes' => true, 'module' => $module, 'cours' => $cours]);
}

// SUPPRIMER UN MODULE
elseif ($action === 'supprimer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($utilisateur['role'] !== 'promoteur' && $utilisateur['role'] !== 'admin') {
        echo json_encode(['succes' => false, 'message' => 'Non autorisé']);
        exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $module_id = $data['module_id'];

    $stmt = $pdo->prepare("DELETE FROM modules WHERE id = ? AND promoteur_id = ?");
    $stmt->execute([$module_id, $utilisateur['id']]);

    echo json_encode(['succes' => true]);
}

// VÉRIFIER SI ÉTUDIANT A VALIDÉ LE MODULE
elseif ($action === 'verifier_validation') {
    $module_id = $_GET['module_id'];
    $etudiant_id = $utilisateur['id'];

    // Récupérer tous les cours du module
    $stmt = $pdo->prepare("
        SELECT c.id FROM cours c
        JOIN cours_module cm ON c.id = cm.cours_id
        WHERE cm.module_id = ?
    ");
    $stmt->execute([$module_id]);
    $cours = $stmt->fetchAll();

    $total_cours = count($cours);
    $cours_valides = 0;

    foreach ($cours as $c) {
        // Vérifier si toutes les leçons du cours sont validées
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total FROM lecons WHERE cours_id = ?
        ");
        $stmt->execute([$c['id']]);
        $total_lecons = $stmt->fetch()['total'];

        $stmt = $pdo->prepare("
            SELECT COUNT(*) as valides FROM progression
            WHERE etudiant_id = ? AND completee = 1
            AND lecon_id IN (SELECT id FROM lecons WHERE cours_id = ?)
        ");
        $stmt->execute([$etudiant_id, $c['id']]);
        $lecons_validees = $stmt->fetch()['valides'];

        if ($total_lecons > 0 && $lecons_validees >= $total_lecons) {
            $cours_valides++;
        }
    }

    $module_valide = ($total_cours > 0 && $cours_valides >= $total_cours);

    echo json_encode([
        'succes' => true,
        'valide' => $module_valide,
        'cours_valides' => $cours_valides,
        'total_cours' => $total_cours
    ]);
}

else {
    echo json_encode(['succes' => false, 'message' => 'Action non autorisée']);
}
?>