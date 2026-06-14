<?php
require_once 'api/config.php';
verifierConnexion();
verifierRole('enseignant');

$utilisateur = $_SESSION['utilisateur'];
$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);

    if (empty($titre)) {
        $erreur = 'Le titre est obligatoire';
    } else {
        $stmt = $pdo->prepare("INSERT INTO cours (titre, description, enseignant_id) VALUES (?, ?, ?)");
        $stmt->execute([$titre, $description, $utilisateur['id']]);
        header('Location: /lms/dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un cours — LMS</title>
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
            max-width: 700px;
            margin: 50px auto;
            padding: 0 20px;
        }
        .carte {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 15px;
            padding: 40px;
        }
        h2 { color: #7c3aed; margin-bottom: 25px; }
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
        textarea { height: 120px; resize: vertical; }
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
        <h1>🎓 EduSurvey</h1>
        <a href="/lms/dashboard.php" style="color: white; text-decoration: none;">← Retour</a>
    </div>

    <div class="container">
        <div class="carte">
            <h2>➕ Créer un nouveau cours</h2>

            <?php if ($erreur): ?>
                <div class="erreur"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="champ">
                    <label>Titre du cours *</label>
                    <input type="text" name="titre" placeholder="Ex: Introduction à Python" required>
                </div>
                <div class="champ">
                    <label>Description</label>
                    <textarea name="description" placeholder="Décrivez votre cours..."></textarea>
                </div>
                <div class="actions">
                    <button type="submit" class="btn"> Créer le cours</button>
                    <a href="/lms/dashboard.php" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>