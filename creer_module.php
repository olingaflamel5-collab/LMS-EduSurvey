<?php
require_once 'api/config.php';
verifierConnexion();

$utilisateur = $_SESSION['utilisateur'];

if ($utilisateur['role'] !== 'promoteur' && $utilisateur['role'] !== 'admin') {
    header('Location: /lms/dashboard.php');
    exit;
}

// Récupérer tous les cours
$stmt = $pdo->query("
    SELECT c.*, u.nom as enseignant FROM cours c
    JOIN utilisateurs u ON c.enseignant_id = u.id
    ORDER BY c.titre
");
$tous_cours = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un Module — EduSurvey</title>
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
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .carte {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 20px;
        }
        h2 { color: #f5e663; margin-bottom: 8px; }
        .sous-titre {
            color: rgba(255,255,255,0.4);
            font-size: 0.85rem;
            margin-bottom: 25px;
        }
        .champ { margin-bottom: 18px; }
        label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.85rem;
            color: rgba(255,255,255,0.5);
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            color: white;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
            outline: none;
            transition: border 0.2s;
        }
        input:focus, textarea:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124,58,237,0.1);
        }
        textarea { height: 100px; resize: vertical; }
        .cours-liste {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            max-height: 300px;
            overflow-y: auto;
            padding: 5px;
        }
        .cours-item {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 12px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .cours-item:hover {
            border-color: rgba(124,58,237,0.4);
        }
        .cours-item.selected {
            background: rgba(124,58,237,0.15);
            border-color: #7c3aed;
        }
        .cours-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #7c3aed;
            flex-shrink: 0;
        }
        .cours-info h4 {
            font-size: 0.9rem;
            margin-bottom: 2px;
        }
        .cours-info p {
            font-size: 0.75rem;
            color: rgba(255,255,255,0.4);
        }
        .actions { display: flex; gap: 15px; margin-top: 20px; }
        .btn {
            background: #7c3aed;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn:hover { background: #6d28d9; }
        .btn-outline {
            background: transparent;
            border: 1px solid rgba(255,255,255,0.2);
            color: rgba(255,255,255,0.5);
        }
        .succes-box {
            background: rgba(124,58,237,0.1);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 10px;
            padding: 15px;
            color: #7c3aed;
            display: none;
            margin-bottom: 15px;
        }
        .erreur-box {
            background: rgba(124,58,237,0.1);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 10px;
            padding: 15px;
            color: #7c3aed;
            display: none;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🎓 EduSurvey</h1>
        <a href="/lms/dashboard.php" style="color:rgba(255,255,255,0.5); text-decoration:none; font-size:0.9rem;">← Retour</a>
    </div>

    <div class="container">
        <div class="carte">
            <h2>📦 Créer un module</h2>
            <p class="sous-titre">Un module regroupe plusieurs cours. Les étudiants qui valident tous les cours obtiennent un certificat.</p>

            <div id="succes-box" class="succes-box">✅ Module créé avec succès !</div>
            <div id="erreur-box" class="erreur-box"></div>

            <div class="champ">
                <label>Titre du module *</label>
                <input type="text" id="titre" placeholder="Ex: Développement Web Complet">
            </div>
            <div class="champ">
                <label>Description</label>
                <textarea id="description" placeholder="Décrivez ce module..."></textarea>
            </div>
        </div>

        <div class="carte">
            <h2> Sélectionner les cours</h2>
            <p class="sous-titre">Cochez les cours qui font partie de ce module</p>

            <?php if (count($tous_cours) > 0): ?>
                <div class="cours-liste">
                    <?php foreach ($tous_cours as $c): ?>
                        <div class="cours-item" onclick="toggleCours(<?= $c['id'] ?>, this)">
                            <input type="checkbox" id="cours-<?= $c['id'] ?>" value="<?= $c['id'] ?>">
                            <div class="cours-info">
                                <h4><?= htmlspecialchars($c['titre']) ?></h4>
                                <p><?= htmlspecialchars($c['enseignant']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="color:rgba(255,255,255,0.4); text-align:center; padding:20px;">
                    Aucun cours disponible. Les enseignants doivent d'abord créer des cours.
                </p>
            <?php endif; ?>
        </div>

        <div class="actions">
            <button class="btn" onclick="creerModule()"> Créer le module</button>
            <a href="/lms/dashboard.php" class="btn btn-outline">Annuler</a>
        </div>
    </div>

    <script>
        function toggleCours(id, el) {
            const cb = document.getElementById('cours-' + id);
            cb.checked = !cb.checked;
            el.classList.toggle('selected', cb.checked);
        }

        function creerModule() {
            const titre = document.getElementById('titre').value.trim();
            const description = document.getElementById('description').value.trim();

            if (!titre) {
                document.getElementById('erreur-box').textContent = 'Le titre est obligatoire';
                document.getElementById('erreur-box').style.display = 'block';
                return;
            }

            const cours_ids = [];
            document.querySelectorAll('.cours-item input:checked').forEach(cb => {
                cours_ids.push(parseInt(cb.value));
            });

            if (cours_ids.length === 0) {
                document.getElementById('erreur-box').textContent = 'Sélectionnez au moins un cours';
                document.getElementById('erreur-box').style.display = 'block';
                return;
            }

            document.getElementById('erreur-box').style.display = 'none';

            fetch('/lms/api/modules.php?action=creer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ titre, description, cours_ids })
            })
            .then(r => r.json())
            .then(data => {
                if (data.succes) {
                    document.getElementById('succes-box').style.display = 'block';
                    setTimeout(() => {
                        window.location.href = '/lms/dashboard.php';
                    }, 1500);
                } else {
                    document.getElementById('erreur-box').textContent = data.message;
                    document.getElementById('erreur-box').style.display = 'block';
                }
            });
        }
    </script>
</body>
</html>