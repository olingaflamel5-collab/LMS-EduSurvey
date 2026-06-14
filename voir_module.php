<?php
require_once 'api/config.php';
verifierConnexion();

$utilisateur = $_SESSION['utilisateur'];
$module_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT m.*, u.nom as promoteur FROM modules m
    JOIN utilisateurs u ON m.promoteur_id = u.id
    WHERE m.id = ?
");
$stmt->execute([$module_id]);
$module = $stmt->fetch();

if (!$module) {
    header('Location: /lms/dashboard.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT c.*, u.nom as enseignant FROM cours c
    JOIN cours_module cm ON c.id = cm.cours_id
    JOIN utilisateurs u ON c.enseignant_id = u.id
    WHERE cm.module_id = ?
    ORDER BY cm.ordre
");
$stmt->execute([$module_id]);
$cours = $stmt->fetchAll();

// Vérifier progression étudiant
$progression = [];
if ($utilisateur['role'] === 'etudiant') {
    foreach ($cours as $c) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total FROM lecons WHERE cours_id = ?
        ");
        $stmt->execute([$c['id']]);
        $total = $stmt->fetch()['total'];

        $stmt = $pdo->prepare("
            SELECT COUNT(*) as valides FROM progression
            WHERE etudiant_id = ? AND completee = 1
            AND lecon_id IN (SELECT id FROM lecons WHERE cours_id = ?)
        ");
        $stmt->execute([$utilisateur['id'], $c['id']]);
        $valides = $stmt->fetch()['valides'];

        $progression[$c['id']] = [
            'total' => $total,
            'valides' => $valides,
            'pct' => $total > 0 ? round(($valides / $total) * 100) : 0
        ];
    }
}

// Vérifier si module complété
$module_complete = false;
if ($utilisateur['role'] === 'etudiant' && count($cours) > 0) {
    $tous_valides = true;
    foreach ($cours as $c) {
        if (!isset($progression[$c['id']]) || $progression[$c['id']]['pct'] < 100) {
            $tous_valides = false;
            break;
        }
    }
    $module_complete = $tous_valides;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($module['titre']) ?> — EduSurvey</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0d0d1a;
            color: white;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
        }
        .navbar {
            background: #0f0f0f;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .navbar h1 {
            font-size: 1.3rem;
            background: linear-gradient(135deg, #7c3aed, #f5e663);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .module-header {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 25px;
            border: 1px solid rgba(124,58,237,0.2);
        }
        .module-header h2 {
            font-size: 1.8rem;
            margin-bottom: 8px;
            background: linear-gradient(135deg, #7c3aed, #f5e663);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .module-header p {
            color: rgba(255,255,255,0.5);
            font-size: 0.9rem;
        }
        .cert-banner {
            background: linear-gradient(135deg, rgba(124,58,237,0.15), rgba(124,58,237,0.05));
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            text-align: center;
        }
        .cert-banner h3 {
            color: #7c3aed;
            font-size: 1.2rem;
            margin-bottom: 10px;
        }
        .cert-banner p {
            color: rgba(255,255,255,0.5);
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        .cours-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        .cours-card {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: all 0.2s;
        }
        .cours-card:hover {
            border-color: rgba(124,58,237,0.4);
            transform: translateY(-3px);
        }
        .cours-card h3 {
            font-size: 1rem;
            margin-bottom: 8px;
        }
        .cours-card p {
            color: rgba(255,255,255,0.4);
            font-size: 0.8rem;
            margin-bottom: 15px;
        }
        .progress-bar {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            height: 6px;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #7c3aed, #f5e663);
            border-radius: 10px;
        }
        .progress-fill.complete {
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
        }
        .progress-text {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.4);
            margin-bottom: 12px;
        }
        .btn {
            background: #7c3aed;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover { background: #6d28d9; }
        .btn-gold {
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
            color: #0d0d1a;
        }
        .btn-gold:hover {
            box-shadow: 0 8px 25px rgba(124,58,237,0.4);
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🎓 EduSurvey</h1>
        <a href="/lms/dashboard.php" style="color:rgba(255,255,255,0.5); text-decoration:none; font-size:0.9rem;">← Retour</a>
    </div>

    <div class="container">
        <div class="module-header">
            <h2>📦 <?= htmlspecialchars($module['titre']) ?></h2>
            <p><?= htmlspecialchars($module['description']) ?></p>
            <p style="margin-top:8px;">Créé par : <?= htmlspecialchars($module['promoteur']) ?></p>
        </div>

        <?php if ($utilisateur['role'] === 'etudiant'): ?>
            <div class="cert-banner">
                <?php if ($module_complete): ?>
                    <h3>🏆 Module complété !</h3>
                    <p>Félicitations ! Vous avez validé tous les cours de ce module.</p>
                    <a href="/lms/certificat.php?module_id=<?= $module_id ?>" class="btn btn-gold">🎓 Obtenir mon certificat</a>
                <?php else: ?>
                    <h3>🎓 Certificat disponible</h3>
                    <p>Complétez tous les cours de ce module pour obtenir votre certificat.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h3 style="margin-bottom:20px; color:rgba(255,255,255,0.7);">📚 Cours du module (<?= count($cours) ?>)</h3>

        <div class="cours-grid">
            <?php foreach ($cours as $c): ?>
                <div class="cours-card">
                    <h3><?= htmlspecialchars($c['titre']) ?></h3>
                    <p>👨‍🏫 <?= htmlspecialchars($c['enseignant']) ?></p>

                    <?php if ($utilisateur['role'] === 'etudiant' && isset($progression[$c['id']])): ?>
                        <div class="progress-bar">
                            <div class="progress-fill <?= $progression[$c['id']]['pct'] >= 100 ? 'complete' : '' ?>"
                                style="width:<?= $progression[$c['id']]['pct'] ?>%"></div>
                        </div>
                        <p class="progress-text">
                            Progression : <?= $progression[$c['id']]['pct'] ?>%
                            (<?= $progression[$c['id']]['valides'] ?>/<?= $progression[$c['id']]['total'] ?> leçons)
                        </p>
                    <?php endif; ?>

                    <a href="/lms/cours.php?id=<?= $c['id'] ?>" class="btn">Voir le cours</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>