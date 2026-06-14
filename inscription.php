<?php
require_once 'api/config.php';

if (isset($_SESSION['utilisateur'])) {
    header('Location: /lms/dashboard.php');
    exit;
}

$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $mdp = trim($_POST['mot_de_passe']);
    $role = $_POST['role'];

    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        $erreur = 'Cet email est déjà utilisé';
    } elseif (strlen($mdp) < 6) {
        $erreur = 'Le mot de passe doit contenir au moins 6 caractères';
    } else {
        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nom, $email, $hash, $role]);
        header('Location: /lms/connexion.php?succes=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription — EduSurvey</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0d0d1a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', sans-serif;
            color: white;
            overflow-y: auto
            padding: 20px;
            background-image: radial-gradient(ellipse at 20% 50%, rgba(124,58,237,0.08) 0%, transparent 60%),
                              radial-gradient(ellipse at 80% 20%, rgba(124,58,237,0.05) 0%, transparent 50%);
        }
        .carte {
            background: rgba(255,255,255,0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(124,58,237,0.2);
            border-radius: 24px;
            padding: 35px 40px;
            width: 100%;
            max-width: 430px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5), inset 0 1px 0 rgba(124,58,237,0.1);
        }
        .logo {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo-icon {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 8px;
        }
        .logo h1 {
            font-size: 1.6rem;
            font-weight: 700;
            background: linear-gradient(135deg, #7c3aed, #f5e663, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 2px;
        }
        .logo p {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.4);
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-top: 4px;
        }
        .champ { margin-bottom: 12px; }
        label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.85rem;
            color: rgba(255,255,255,0.5);
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        input, select {
            width: 100%;
            padding: 14px 18px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            outline: none;
            transition: all 0.3s;
        }
        select option { background: rgba(255,255,255,0.03); }
        input:focus, select:focus {
            border-color: rgba(124,58,237,0.5);
            background: rgba(124,58,237,0.05);
            box-shadow: 0 0 0 3px rgba(124,58,237,0.1);
        }
        .erreur {
            background: rgba(255,59,59,0.1);
            border: 1px solid rgba(255,59,59,0.3);
            border-radius: 10px;
            padding: 12px 15px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: #7c3aed;
            text-align: center;
        }
        button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
            border: none;
            border-radius: 12px;
            color: #0d0d1a;
            font-size: 1rem;
            font-weight: 700;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            transition: all 0.3s;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-top: 10px;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124,58,237,0.4);
        }
        .lien {
            text-align: center;
            margin-top: 25px;
            font-size: 0.9rem;
            color: rgba(255,255,255,0.4);
        }
        .lien a {
            color: #7c3aed;
            text-decoration: none;
            font-weight: 600;
        }
        .lien a:hover { text-decoration: underline; }
        .divider {
            display: flex;
            align-items: center;
            gap: 15px;
            margin: 25px 0;
            color: rgba(255,255,255,0.2);
            font-size: 0.8rem;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>
    <div class="carte">
        <div class="logo">
            <span class="logo-icon">🎓</span>
            <h1>EDUSURVEY</h1>
            <p>Créer un compte</p>
        </div>

        <?php if ($erreur): ?>
            <div class="erreur">⚠️ <?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="champ">
                <label>Nom complet</label>
                <input type="text" name="nom" placeholder="flamel laurier" required>
            </div>
            <div class="champ">
                <label>Email</label>
                <input type="email" name="email" placeholder="votre@email.com" required>
            </div>
            <div class="champ">
                <label>Mot de passe</label>
                <input type="password" name="mot_de_passe" placeholder="••••••••" required>
            </div>
            <div class="champ">
                <label>Je suis</label>
                <select name="role">
                    <option value="etudiant">Étudiant</option>
                    <option value="enseignant">Enseignant</option>
                    <option value="promoteur">Promoteur</option>
                </select>
            </div>
            <button type="submit">Créer mon compte →</button>
        </form>

        <div class="divider">ou</div>

        <div class="lien">
            Déjà un compte ? <a href="/lms/connexion.php">Se connecter</a>
        </div>
    </div>
</body>
</html>