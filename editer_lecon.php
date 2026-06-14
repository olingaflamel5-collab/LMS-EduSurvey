<?php
require_once 'api/config.php';
verifierConnexion();
verifierRole('enseignant');

$utilisateur = $_SESSION['utilisateur'];
$lecon_id = $_GET['id'] ?? 0;
$erreur = '';

// Récupérer la leçon et vérifier que l'enseignant en est le propriétaire
$stmt = $pdo->prepare("
    SELECT l.*, c.titre as cours_titre, c.id as cours_id 
    FROM lecons l
    JOIN cours c ON l.cours_id = c.id
    WHERE l.id = ? AND c.enseignant_id = ?
");
$stmt->execute([$lecon_id, $utilisateur['id']]);
$lecon = $stmt->fetch();

if (!$lecon) {
    header('Location: /lms/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);

    if (empty($titre)) {
        $erreur = 'Le titre est obligatoire';
    } else {
        $stmt = $pdo->prepare("UPDATE lecons SET titre = ?, contenu = ? WHERE id = ?");
        $stmt->execute([$titre, $contenu, $lecon_id]);
        header('Location: /lms/cours.php?id=' . $lecon['cours_id']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Éditer la leçon — EduSurvey</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0d0d1a;
            min-height: 100vh;
            font-family: 'Segoe UI', sans-serif;
            color: white;
        }
        .navbar {
            background: #0f0f0f;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #7c3aed;
        }
        .navbar h1 { color: #7c3aed; }
        .container {
            max-width: 800px;
            margin: 50px auto;
            padding: 0 20px;
        }
        .carte {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 40px;
        }
        h2 { color: #7c3aed; margin-bottom: 8px; }
        .sous-titre {
            color: rgba(255,255,255,0.5);
            margin-bottom: 25px;
            font-size: 0.9rem;
        }
        .champ { margin-bottom: 20px; }
        label {
            display: block;
            margin-bottom: 6px;
            color: rgba(255,255,255,0.7);
        }
        input, textarea {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 10px;
            color: white;
            font-size: 1rem;
            outline: none;
        }
        textarea { height: 250px; resize: vertical; font-family: 'Segoe UI', sans-serif; }
        input:focus, textarea:focus { border-color: #7c3aed; }
        .erreur {
            background: rgba(124,58,237,0.2);
            border: 1px solid #7c3aed;
            border-radius: 8px;
            padding: 10px;
            margin-bottom: 20px;
            color: #7c3aed;
        }
        .actions { display: flex; gap: 15px; }
        .btn {
            background: #7c3aed;
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            text-decoration: none;
        }
        .btn:hover { background: #6d28d9; }
        .btn-secondary {
            background: transparent;
            border: 1px solid #7c3aed;
            color: #7c3aed;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1> 🎓 EduSurvey</h1>
        <a href="/lms/cours.php?id=<?= $lecon['cours_id'] ?>" style="color: white; text-decoration: none;">← Retour</a>
    </div>

    <div class="container">
        <div class="carte">
            <h2>✏️ Éditer la leçon</h2>
            <p class="sous-titre">Cours : <?= htmlspecialchars($lecon['cours_titre']) ?></p>

            <?php if ($erreur): ?>
                <div class="erreur"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="champ">
                    <label>Titre de la leçon *</label>
                    <input type="text" name="titre" value="<?= htmlspecialchars($lecon['titre']) ?>" required>
                </div>
                <div class="champ">
                    <label>Contenu</label>
                    <textarea name="contenu"><?= htmlspecialchars($lecon['contenu']) ?></textarea>
                </div>
                <div class="actions">
                    <button type="submit" class="btn"> Sauvegarder</button>
                    <a href="/lms/cours.php?id=<?= $lecon['cours_id'] ?>" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>