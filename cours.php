<?php
require_once 'api/config.php';
verifierConnexion();

$utilisateur = $_SESSION['utilisateur'];
$cours_id = $_GET['id'] ?? 0;

// Récupérer le cours
$stmt = $pdo->prepare("SELECT * FROM cours WHERE id = ?");
$stmt->execute([$cours_id]);
$cours = $stmt->fetch();

if (!$cours) {
    header('Location: /lms/dashboard.php');
    exit;
}

// Récupérer les leçons
$stmt = $pdo->prepare("SELECT * FROM lecons WHERE cours_id = ? ORDER BY ordre");
$stmt->execute([$cours_id]);
$lecons = $stmt->fetchAll();

// Vérifier inscription (pour étudiants)
$inscrit = false;
if ($utilisateur['role'] === 'etudiant') {
    $stmt = $pdo->prepare("SELECT id FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
    $stmt->execute([$utilisateur['id'], $cours_id]);
    $inscrit = (bool)$stmt->fetch();
}

// Vérifier si c'est le créateur (pour enseignants)
$est_createur = ($utilisateur['role'] === 'enseignant' && $cours['enseignant_id'] === $utilisateur['id']) || $utilisateur['role'] === 'admin';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($cours['titre']) ?> — LMS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0d0d1a;
            color: white;
            font-family: 'Segoe UI', sans-serif;
        }
        .navbar {
            background: #0f0f0f;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #7c3aed;
        }
        .navbar h1 { color: #7c3aed; font-size: 1.5rem; }
        .container {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 20px;
            padding: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .main {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 30px;
        }
        .header { margin-bottom: 30px; }
        .header h1 { color: #7c3aed; margin-bottom: 8px; }
        .header p { color: rgba(255,255,255,0.6); }
        .btn {
            background: #7c3aed;
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
            font-weight: bold;
        }
        .btn:hover { background: #6d28d9; }
        .btn-secondary {
            background: transparent;
            border: 1px solid #7c3aed;
            color: #7c3aed;
        }
        .btn-secondary:hover { background: rgba(124,58,237,0.1); }
        .lecons {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
            padding: 20px;
            position: sticky;
            top: 20px;
        }
        .lecons h3 { color: #7c3aed; margin-bottom: 15px; }
        .lecon-item {
            padding: 10px;
            background: rgba(255,255,255,0.02);
            border-radius: 6px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all 0.2s;
            border-left: 3px solid transparent;
        }
        .lecon-item:hover {
            background: rgba(124,58,237,0.1);
            border-left-color: #7c3aed;
        }
        .lecon-item.active {
            background: rgba(124,58,237,0.2);
            border-left-color: #7c3aed;
        }
        .lecon-item a {
            color: white;
            text-decoration: none;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .lecon-item .checkmark {
            color: #2ed573;
            font-weight: bold;
        }
        .contenu-lecon {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .contenu-lecon h2 { color: #7c3aed; margin-bottom: 15px; }
        .contenu-lecon p { line-height: 1.6; color: rgba(255,255,255,0.8); }
        .vide {
            text-align: center;
            color: rgba(255,255,255,0.5);
            padding: 40px;
        }
        .actions { margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🎓 EduSurvey</h1>
        <a href="/lms/dashboard.php" style="color: white; text-decoration: none;">← Retour</a>
    </div>

    <div class="container">
        <div class="main">
            <div class="header">
                <h1><?= htmlspecialchars($cours['titre']) ?></h1>
                <p><?= htmlspecialchars($cours['description']) ?></p>
            </div>

            <?php if ($utilisateur['role'] === 'etudiant' && !$inscrit): ?>
                <div style="background: rgba(46,213,115,0.2); border: 1px solid #2ed573; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <p style="color: #2ed573; margin-bottom: 10px;">Vous n'êtes pas inscrit à ce cours.</p>
                    <a href="/lms/inscription_cours.php?id=<?= $cours_id ?>" class="btn">S'inscrire maintenant</a>
                </div>
            <?php elseif ($utilisateur['role'] === 'etudiant'): ?>
                <div id="lecons-content">
                    <?php if (count($lecons) > 0): ?>
                        <div id="lecon-1">
                            <h2><?= htmlspecialchars($lecons[0]['titre']) ?></h2>
                            <div><?= $lecons[0]['contenu'] ?></div>
                            <div class="actions">
                                <button onclick="marquerComplete(<?= $lecons[0]['id'] ?>)" class="btn">✓ Marquer comme complétée</button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="vide">Aucune leçon dans ce cours pour le moment.</div>
                    <?php endif; ?>
                </div>

            <?php elseif ($est_createur): ?>
                <div class="actions">
                    <a href="/lms/creer_lecon.php?cours_id=<?= $cours_id ?>" class="btn">+ Ajouter une leçon</a>
                    <a href="/lms/editer_cours.php?id=<?= $cours_id ?>" class="btn btn-secondary">Éditer le cours</a>
                </div>

                <h2 style="margin-top: 30px;"> Leçons</h2>
                <?php if (count($lecons) > 0): ?>
                    <div style="margin-top: 15px;">
                        <?php foreach ($lecons as $lecon): ?>
                            <div style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; padding: 15px; margin-bottom: 10px;">
                                <h3><?= htmlspecialchars($lecon['titre']) ?></h3>
                                <div class="actions" style="margin-top: 10px;">
                                    <a href="/lms/editer_lecon.php?id=<?= $lecon['id'] ?>" class="btn btn-secondary">Éditer</a>
                                    <a href="/lms/creer_quiz.php?lecon_id=<?= $lecon['id'] ?>" class="btn" style="background:#7c3aed;"> Quiz</a>
                                    <a href="/lms/supprimer_lecon.php?id=<?= $lecon['id'] ?>" class="btn btn-secondary" style="color: #7c3aed; border-color: #7c3aed;">Supprimer</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="vide">Aucune leçon. Créez-en une !</div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <?php if ($utilisateur['role'] === 'etudiant' && $inscrit && count($lecons) > 0): ?>
            <div class="lecons">
                <h3> Leçons</h3>
                <?php foreach ($lecons as $index => $lecon): 
                    $stmt = $pdo->prepare("SELECT completee FROM progression WHERE etudiant_id = ? AND lecon_id = ?");
                    $stmt->execute([$utilisateur['id'], $lecon['id']]);
                    $prog = $stmt->fetch();
                    $completee = $prog && $prog['completee'];
                ?>
                    <div class="lecon-item <?= $index === 0 ? 'active' : '' ?>" onclick="afficherLecon(<?= $lecon['id'] ?>)">
                        <a href="javascript:void(0)">
                            <span><?= htmlspecialchars($lecon['titre']) ?></span>
                            <?php if ($completee): ?><span class="checkmark">✓</span><?php endif; ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
 


 const lecons = <?= json_encode($lecons) ?>;


function afficherLecon(id) {
    const lecon = lecons.find(l => l.id == id);
    if (!lecon) return;

    let contenuHtml = '';

    // Afficher selon le type de contenu
    if (lecon.type_contenu === 'pdf' && lecon.fichier_url) {
        contenuHtml = `
            <div style="margin-bottom:20px;">
                <iframe src="/lms/uploads/${lecon.fichier_url}" 
                    width="100%" height="500px" 
                    style="border-radius:10px; border:1px solid rgba(255,255,255,0.1);">
                </iframe>
            </div>
        `;
    } else if (lecon.type_contenu === 'video' && lecon.video_url) {
        const videoUrl = lecon.video_url.includes('youtube') 
            ? lecon.video_url.replace('watch?v=', 'embed/')
            : lecon.video_url;
        contenuHtml = `
            <div style="margin-bottom:20px;">
                <iframe src="${videoUrl}" 
                    width="100%" height="400px"
                    style="border-radius:10px; border:none;"
                    allowfullscreen>
                </iframe>
            </div>
        `;
    } else {
        contenuHtml = `<div style="line-height:1.8; white-space:pre-wrap; margin-bottom:20px;">${lecon.contenu || ''}</div>`;
    }

    const html = `
        <h2 style="color:#f5e663; margin-bottom:15px;">${lecon.titre}</h2>
        ${contenuHtml}
        <div class="actions">
            <a href="/lms/passer_quiz.php?lecon_id=${lecon.id}" class="btn"> Passer le quiz</a>
        </div>
    `;
    document.getElementById('lecons-content').innerHTML = html;
    document.querySelectorAll('.lecon-item').forEach(el => el.classList.remove('active'));
    event.target.closest('.lecon-item').classList.add('active');
}

        function marquerComplete(leconId) {
            fetch('/lms/api/progression.php?action=completer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `lecon_id=${leconId}`
            })
            .then(r => r.json())
            .then(data => {
                if (data.succes) {
                    alert('Leçon marquée comme complétée !');
                    location.reload();
                }
            });
        }
    </script>
</body>
</html>