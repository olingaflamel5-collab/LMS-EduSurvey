<?php
require_once 'api/config.php';
verifierConnexion();
verifierRole('enseignant');

$utilisateur = $_SESSION['utilisateur'];
$lecon_id = $_GET['lecon_id'] ?? 0;

// Vérifier que la leçon appartient à l'enseignant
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

// Vérifier si un quiz existe déjà
$stmt = $pdo->prepare("SELECT q.*, COUNT(qu.id) as nb_questions FROM quiz q LEFT JOIN questions qu ON q.id = qu.quiz_id WHERE q.lecon_id = ? GROUP BY q.id");
$stmt->execute([$lecon_id]);
$quiz_existant = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un Quiz — EduSurvey</title>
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
        .carte h2 {
            font-size: 1.2rem;
            margin-bottom: 5px;
            color: #f5e663;
        }
        .sous-titre {
            color: rgba(255,255,255,0.4);
            font-size: 0.85rem;
            margin-bottom: 25px;
        }
        .question-block {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(124,58,237,0.2);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            position: relative;
        }
        .question-num {
            font-size: 0.75rem;
            color: #7c3aed;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .champ { margin-bottom: 12px; }
        label {
            display: block;
            margin-bottom: 5px;
            font-size: 0.82rem;
            color: rgba(255,255,255,0.5);
        }
        input[type="text"], select {
            width: 100%;
            padding: 10px 14px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            color: white;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            outline: none;
            transition: border 0.2s;
        }
        input:focus, select:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124,58,237,0.1);
        }
        select option { background: rgba(255,255,255,0.03); }
        .options-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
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
            display: inline-block;
        }
        .btn:hover {
            background: #6d28d9;
            transform: translateY(-1px);
        }
        .btn-outline {
            background: transparent;
            border: 1px solid #7c3aed;
            color: #7c3aed;
        }
        .btn-outline:hover { background: rgba(124,58,237,0.1); }
        .actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        .info-box {
            background: rgba(124,58,237,0.1);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: #f5e663;
        }
        .succes-box {
            background: rgba(124,58,237,0.1);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: #7c3aed;
            display: none;
        }
        #msg-result { text-align: center; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🎓 EduSurvey</h1>
        <a href="/lms/cours.php?id=<?= $lecon['cours_id'] ?>" style="color:rgba(255,255,255,0.5); text-decoration:none; font-size:0.9rem;">← Retour au cours</a>
    </div>

    <div class="container">
        <div class="carte">
            <h2> Quiz — <?= htmlspecialchars($lecon['titre']) ?></h2>
            <p class="sous-titre">Cours : <?= htmlspecialchars($lecon['cours_titre']) ?></p>

            <?php if ($quiz_existant): ?>
                <div class="info-box">
                    ⚠️ Un quiz existe déjà pour cette leçon (<?= $quiz_existant['nb_questions'] ?> questions). Le recréer remplacera l'ancien.
                </div>
            <?php endif; ?>

            <div class="info-box">
                 Créez exactement <strong>10 questions</strong> QCM. L'étudiant doit obtenir au moins <strong>50%</strong> pour valider la leçon.
            </div>

            <div class="champ">
                <label>Titre du quiz</label>
                <input type="text" id="titre-quiz" placeholder="Ex: Quiz sur les variables JavaScript" value="Quiz — <?= htmlspecialchars($lecon['titre']) ?>">
            </div>
        </div>

        <!-- Questions -->
        <div id="questions-container"></div>

        <div class="succes-box" id="succes-box">
            ✅ Quiz créé avec succès !
        </div>

        <div class="actions">
            <button class="btn" onclick="sauvegarderQuiz()"> Sauvegarder le quiz</button>
            <a href="/lms/cours.php?id=<?= $lecon['cours_id'] ?>" class="btn btn-outline">Annuler</a>
        </div>
    </div>

    <script>
        const leconId = <?= $lecon_id ?>;
        const lettres = ['a', 'b', 'c', 'd'];

        // Générer 10 questions
        function genererQuestions() {
            const container = document.getElementById('questions-container');
            container.innerHTML = '';

            for (let i = 1; i <= 10; i++) {
                const block = document.createElement('div');
                block.classList.add('carte');
                block.innerHTML = `
                    <p class="question-num">Question ${i} / 10</p>
                    <div class="champ">
                        <label>Question</label>
                        <input type="text" id="q${i}-question" placeholder="Entrez votre question...">
                    </div>
                    <div class="options-grid">
                        <div class="champ">
                            <label>Option A</label>
                            <input type="text" id="q${i}-a" placeholder="Option A">
                        </div>
                        <div class="champ">
                            <label>Option B</label>
                            <input type="text" id="q${i}-b" placeholder="Option B">
                        </div>
                        <div class="champ">
                            <label>Option C</label>
                            <input type="text" id="q${i}-c" placeholder="Option C">
                        </div>
                        <div class="champ">
                            <label>Option D</label>
                            <input type="text" id="q${i}-d" placeholder="Option D">
                        </div>
                    </div>
                    <div class="champ">
                        <label>Bonne réponse</label>
                        <select id="q${i}-reponse">
                            <option value="a">A</option>
                            <option value="b">B</option>
                            <option value="c">C</option>
                            <option value="d">D</option>
                        </select>
                    </div>
                `;
                container.appendChild(block);
            }
        }

        function sauvegarderQuiz() {
            const titre = document.getElementById('titre-quiz').value.trim();
            if (!titre) { alert('Entrez un titre pour le quiz'); return; }

            const questions = [];
            for (let i = 1; i <= 10; i++) {
                const q = document.getElementById(`q${i}-question`).value.trim();
                const a = document.getElementById(`q${i}-a`).value.trim();
                const b = document.getElementById(`q${i}-b`).value.trim();
                const c = document.getElementById(`q${i}-c`).value.trim();
                const d = document.getElementById(`q${i}-d`).value.trim();
                const rep = document.getElementById(`q${i}-reponse`).value;

                if (!q || !a || !b || !c || !d) {
                    alert(`Remplissez tous les champs de la question ${i}`);
                    return;
                }

                questions.push({
                    question: q,
                    option_a: a,
                    option_b: b,
                    option_c: c,
                    option_d: d,
                    bonne_reponse: rep
                });
            }

            fetch('/lms/api/quiz.php?action=creer', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ lecon_id: leconId, titre, questions })
            })
            .then(r => r.json())
            .then(data => {
                if (data.succes) {
                    document.getElementById('succes-box').style.display = 'block';
                    setTimeout(() => {
                        window.location.href = `/lms/cours.php?id=<?= $lecon['cours_id'] ?>`;
                    }, 1500);
                } else {
                    alert('Erreur : ' + data.message);
                }
            });
        }

        genererQuestions();
    </script>
</body>
</html>