<?php
header('Content-Type: application/json');
require_once 'config.php';

$action = $_GET['action'] ?? '';
$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur) {
    echo json_encode(['succes' => false, 'message' => 'Non connecté']);
    exit;
}

// CRÉER UN QUIZ POUR UNE LEÇON
if ($action === 'creer' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $lecon_id = $data['lecon_id'];
    $titre = $data['titre'];
    $questions = $data['questions'];

    // Vérifier que l'enseignant est propriétaire
    $stmt = $pdo->prepare("
        SELECT l.id FROM lecons l
        JOIN cours c ON l.cours_id = c.id
        WHERE l.id = ? AND c.enseignant_id = ?
    ");
    $stmt->execute([$lecon_id, $utilisateur['id']]);

    if (!$stmt->fetch()) {
        echo json_encode(['succes' => false, 'message' => 'Non autorisé']);
        exit;
    }

    // Supprimer ancien quiz si existe
    $stmt = $pdo->prepare("DELETE FROM quiz WHERE lecon_id = ?");
    $stmt->execute([$lecon_id]);

    // Créer le quiz
    $stmt = $pdo->prepare("INSERT INTO quiz (lecon_id, titre) VALUES (?, ?)");
    $stmt->execute([$lecon_id, $titre]);
    $quiz_id = $pdo->lastInsertId();

    // Créer les questions
    foreach ($questions as $q) {
        $stmt = $pdo->prepare("
            INSERT INTO questions (quiz_id, question, option_a, option_b, option_c, option_d, bonne_reponse)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $quiz_id,
            $q['question'],
            $q['option_a'],
            $q['option_b'],
            $q['option_c'],
            $q['option_d'],
            $q['bonne_reponse']
        ]);
    }

    echo json_encode(['succes' => true, 'quiz_id' => $quiz_id]);
}

// RÉCUPÉRER LE QUIZ D'UNE LEÇON
elseif ($action === 'get') {
    $lecon_id = $_GET['lecon_id'];

    $stmt = $pdo->prepare("SELECT * FROM quiz WHERE lecon_id = ?");
    $stmt->execute([$lecon_id]);
    $quiz = $stmt->fetch();

    if (!$quiz) {
        echo json_encode(['succes' => false, 'message' => 'Aucun quiz']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
    $stmt->execute([$quiz['id']]);
    $questions = $stmt->fetchAll();

    // Masquer les bonnes réponses pour les étudiants
    if ($utilisateur['role'] === 'etudiant') {
        foreach ($questions as &$q) {
            unset($q['bonne_reponse']);
        }
    }

    echo json_encode(['succes' => true, 'quiz' => $quiz, 'questions' => $questions]);
}

// SOUMETTRE UN QUIZ
elseif ($action === 'soumettre' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $quiz_id = $data['quiz_id'];
    $reponses = $data['reponses'];

    // Récupérer les bonnes réponses
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE quiz_id = ?");
    $stmt->execute([$quiz_id]);
    $questions = $stmt->fetchAll();

    $score = 0;
    $total = count($questions);

    foreach ($questions as $q) {
        if (isset($reponses[$q['id']]) && $reponses[$q['id']] === $q['bonne_reponse']) {
            $score++;
        }
    }

    $pourcentage = round(($score / $total) * 100);
    $reussi = $pourcentage >= 50 ? 1 : 0;

    // Sauvegarder le résultat
    $stmt = $pdo->prepare("
        INSERT INTO resultats_quiz (etudiant_id, quiz_id, score, total, reussi)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE score = ?, total = ?, reussi = ?
    ");
    $stmt->execute([
        $utilisateur['id'], $quiz_id, $score, $total, $reussi,
        $score, $total, $reussi
    ]);

    // Mettre à jour la progression si réussi
    if ($reussi) {
        $stmt = $pdo->prepare("SELECT lecon_id FROM quiz WHERE id = ?");
        $stmt->execute([$quiz_id]);
        $lecon = $stmt->fetch();

        $stmt = $pdo->prepare("
            INSERT INTO progression (etudiant_id, lecon_id, completee, score_quiz, pourcentage)
            VALUES (?, ?, 1, ?, ?)
            ON DUPLICATE KEY UPDATE completee = 1, score_quiz = ?, pourcentage = ?
        ");
        $stmt->execute([
            $utilisateur['id'], $lecon['lecon_id'], $score, $pourcentage,
            $score, $pourcentage
        ]);
    }

    echo json_encode([
        'succes' => true,
        'score' => $score,
        'total' => $total,
        'pourcentage' => $pourcentage,
        'reussi' => $reussi
    ]);
}

// RÉSULTAT D'UN ÉTUDIANT
elseif ($action === 'mon_resultat') {
    $quiz_id = $_GET['quiz_id'];

    $stmt = $pdo->prepare("
        SELECT * FROM resultats_quiz
        WHERE etudiant_id = ? AND quiz_id = ?
    ");
    $stmt->execute([$utilisateur['id'], $quiz_id]);
    $resultat = $stmt->fetch();

    echo json_encode(['succes' => true, 'resultat' => $resultat]);
}

else {
    echo json_encode(['succes' => false, 'message' => 'Action non autorisée']);
}
?>