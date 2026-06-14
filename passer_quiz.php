<?php
require_once 'api/config.php';
verifierConnexion();

$utilisateur = $_SESSION['utilisateur'];
$lecon_id = $_GET['lecon_id'] ?? 0;

// Récupérer la leçon
$stmt = $pdo->prepare("
    SELECT l.*, c.titre as cours_titre, c.id as cours_id
    FROM lecons l
    JOIN cours c ON l.cours_id = c.id
    WHERE l.id = ?
");
$stmt->execute([$lecon_id]);
$lecon = $stmt->fetch();

if (!$lecon) {
    header('Location: /lms/dashboard.php');
    exit;
}

// Récupérer le quiz
$stmt = $pdo->prepare("SELECT * FROM quiz WHERE lecon_id = ?");
$stmt->execute([$lecon_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    header('Location: /lms/cours.php?id=' . $lecon['cours_id']);
    exit;
}

// Récupérer les questions (sans bonnes réponses)
$stmt = $pdo->prepare("SELECT id, question, option_a, option_b, option_c, option_d FROM questions WHERE quiz_id = ? ORDER BY id");
$stmt->execute([$quiz['id']]);
$questions = $stmt->fetchAll();

// Vérifier si déjà passé
$stmt = $pdo->prepare("SELECT * FROM resultats_quiz WHERE etudiant_id = ? AND quiz_id = ?");
$stmt->execute([$utilisateur['id'], $quiz['id']]);
$resultat_existant = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz — EduSurvey</title>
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
            max-width: 750px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .quiz-header {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid rgba(124,58,237,0.2);
        }
        .quiz-header h2 {
            font-size: 1.3rem;
            color: #f5e663;
            margin-bottom: 5px;
        }
        .quiz-header p {
            color: rgba(255,255,255,0.4);
            font-size: 0.85rem;
        }
        .progress-bar {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            height: 6px;
            margin-top: 15px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #7c3aed, #f5e663);
            border-radius: 10px;
            transition: width 0.3s;
            width: 0%;
        }
        .question-card {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 15px;
            border: 1px solid rgba(255,255,255,0.05);
            display: none;
        }
        .question-card.active { display: block; }
        .question-num {
            font-size: 0.75rem;
            color: #7c3aed;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        .question-text {
            font-size: 1.05rem;
            font-weight: 600;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        .option {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 14px 18px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .option:hover {
            background: rgba(124,58,237,0.1);
            border-color: rgba(124,58,237,0.4);
        }
        .option.selected {
            background: rgba(124,58,237,0.2);
            border-color: #7c3aed;
        }
        .option.correct {
            background: rgba(124,58,237,0.2);
            border-color: #7c3aed;
        }
        .option.incorrect {
            background: rgba(124,58,237,0.2);
            border-color: #7c3aed;
        }
        .option-lettre {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: rgba(124,58,237,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            color: #f5e663;
            flex-shrink: 0;
        }
        .nav-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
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
        }
        .btn:hover { background: #6d28d9; }
        .btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        .btn-outline {
            background: transparent;
            border: 1px solid rgba(255,255,255,0.2);
            color: rgba(255,255,255,0.5);
        }
        /* RÉSULTAT */
        #ecran-resultat {
            display: none;
            text-align: center;
        }
        .resultat-card {
            background: rgba(255,255,255,0.03);
            border-radius: 20px;
            padding: 40px;
            border: 1px solid rgba(255,255,255,0.05);
        }
        .score-cercle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 0 auto 25px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 700;
        }
        .score-cercle.reussi {
            background: rgba(124,58,237,0.15);
            border: 3px solid #7c3aed;
            color: #7c3aed;
        }
        .score-cercle.echoue {
            background: rgba(124,58,237,0.15);
            border: 3px solid #7c3aed;
            color: #7c3aed;
        }
        .score-cercle p {
            font-size: 0.75rem;
            font-weight: 400;
            color: rgba(255,255,255,0.5);
        }
        .resultat-titre {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .resultat-desc {
            color: rgba(255,255,255,0.5);
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        /* DÉJÀ PASSÉ */
        .deja-passe {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.05);
        }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🎓 EduSurvey</h1>
        <a href="/lms/cours.php?id=<?= $lecon['cours_id'] ?>" style="color:rgba(255,255,255,0.5); text-decoration:none; font-size:0.9rem;">← Retour au cours</a>
    </div>

    <div class="container">

        <?php if ($resultat_existant): ?>
            <!-- DÉJÀ PASSÉ -->
            <div class="deja-passe">
                <div style="font-size:3rem; margin-bottom:15px;">
                    <?= $resultat_existant['reussi'] ? '🏆' : '📝' ?>
                </div>
                <h2 style="margin-bottom:10px;">
                    <?= $resultat_existant['reussi'] ? 'Quiz déjà validé !' : 'Quiz déjà passé' ?>
                </h2>
                <p style="color:rgba(255,255,255,0.5); margin-bottom:20px;">
                    Votre score : <strong style="color:#f5e663"><?= $resultat_existant['score'] ?>/<?= $resultat_existant['total'] ?></strong>
                    (<?= round(($resultat_existant['score']/$resultat_existant['total'])*100) ?>%)
                </p>
                <?php if (!$resultat_existant['reussi']): ?>
                    <p style="color:rgba(255,255,255,0.4); margin-bottom:20px; font-size:0.9rem;">
                        Score insuffisant. Vous devez obtenir au moins 50% pour valider cette leçon.
                    </p>
                    <button class="btn" onclick="recommencer()">🔄 Repasser le quiz</button>
                <?php else: ?>
                    <a href="/lms/cours.php?id=<?= $lecon['cours_id'] ?>" class="btn">← Retour au cours</a>
                <?php endif; ?>
            </div>
        <?php else: ?>

            <!-- QUIZ -->
            <div id="ecran-quiz">
                <div class="quiz-header">
                    <h2>📝 <?= htmlspecialchars($quiz['titre']) ?></h2>
                    <p>Leçon : <?= htmlspecialchars($lecon['titre']) ?> · <?= count($questions) ?> questions · Minimum 50%</p>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill"></div>
                    </div>
                </div>

                <?php foreach ($questions as $index => $q): ?>
                    <div class="question-card <?= $index === 0 ? 'active' : '' ?>" id="question-<?= $index ?>">
                        <p class="question-num">Question <?= $index + 1 ?> / <?= count($questions) ?></p>
                        <p class="question-text"><?= htmlspecialchars($q['question']) ?></p>

                        <div onclick="selectionner(<?= $index ?>, 'a', this)" class="option" data-lettre="a">
                            <span class="option-lettre">A</span>
                            <span><?= htmlspecialchars($q['option_a']) ?></span>
                        </div>
                        <div onclick="selectionner(<?= $index ?>, 'b', this)" class="option" data-lettre="b">
                            <span class="option-lettre">B</span>
                            <span><?= htmlspecialchars($q['option_b']) ?></span>
                        </div>
                        <div onclick="selectionner(<?= $index ?>, 'c', this)" class="option" data-lettre="c">
                            <span class="option-lettre">C</span>
                            <span><?= htmlspecialchars($q['option_c']) ?></span>
                        </div>
                        <div onclick="selectionner(<?= $index ?>, 'd', this)" class="option" data-lettre="d">
                            <span class="option-lettre">D</span>
                            <span><?= htmlspecialchars($q['option_d']) ?></span>
                        </div>

                        <div class="nav-buttons">
                            <button class="btn btn-outline" onclick="precedent(<?= $index ?>)" <?= $index === 0 ? 'disabled' : '' ?>>← Précédent</button>
                            <?php if ($index < count($questions) - 1): ?>
                                <button class="btn" onclick="suivant(<?= $index ?>)">Suivant →</button>
                            <?php else: ?>
                                <button class="btn" onclick="soumettre()" style="background:#7c3aed;">✅ Terminer</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- RÉSULTAT -->
            <div id="ecran-resultat">
                <div class="resultat-card">
                    <div class="score-cercle" id="score-cercle">
                        <span id="score-pct">0%</span>
                        <p id="score-detail">0/10</p>
                    </div>
                    <h2 class="resultat-titre" id="resultat-titre"></h2>
                    <p class="resultat-desc" id="resultat-desc"></p>
                    <div style="display:flex; gap:15px; justify-content:center; flex-wrap:wrap;">
                        <a href="/lms/cours.php?id=<?= $lecon['cours_id'] ?>" class="btn">← Retour au cours</a>
                        <button class="btn" onclick="window.location.reload()" style="background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2);">🔄 Repasser</button>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </div>

    <script>
        const quizId = <?= $quiz['id'] ?>;
        const totalQuestions = <?= count($questions) ?>;
        let reponses = {};
        let questionActuelle = 0;

        function selectionner(index, lettre, el) {
            // Désélectionner les autres options
            const card = document.getElementById('question-' + index);
            card.querySelectorAll('.option').forEach(o => o.classList.remove('selected'));
            el.classList.add('selected');
            reponses[index] = { lettre, questionId: el.closest('.question-card').querySelector('[data-q-id]')?.dataset.qId };

            // Stocker l'ID de la question
            const qIds = <?= json_encode(array_column($questions, 'id')) ?>;
            reponses[qIds[index]] = lettre;
        }

        function suivant(index) {
            document.getElementById('question-' + index).classList.remove('active');
            document.getElementById('question-' + (index + 1)).classList.add('active');
            questionActuelle = index + 1;
            updateProgress();
        }

        function precedent(index) {
            document.getElementById('question-' + index).classList.remove('active');
            document.getElementById('question-' + (index - 1)).classList.add('active');
            questionActuelle = index - 1;
            updateProgress();
        }

        function updateProgress() {
            const pct = ((questionActuelle + 1) / totalQuestions) * 100;
            document.getElementById('progress-fill').style.width = pct + '%';
        }

        function soumettre() {
            const qIds = <?= json_encode(array_column($questions, 'id')) ?>;
            let reponsesFinales = {};
            qIds.forEach((id, index) => {
                if (reponses[id]) reponsesFinales[id] = reponses[id];
            });

            if (Object.keys(reponsesFinales).length < totalQuestions) {
                alert('Répondez à toutes les questions avant de soumettre !');
                return;
            }

            fetch('/lms/api/quiz.php?action=soumettre', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ quiz_id: quizId, reponses: reponsesFinales })
            })
            .then(r => r.json())
            .then(data => {
                if (data.succes) afficherResultat(data);
            });
        }

        function afficherResultat(data) {
            document.getElementById('ecran-quiz').style.display = 'none';
            document.getElementById('ecran-resultat').style.display = 'block';

            const cercle = document.getElementById('score-cercle');
            cercle.classList.add(data.reussi ? 'reussi' : 'echoue');

            document.getElementById('score-pct').textContent = data.pourcentage + '%';
            document.getElementById('score-detail').textContent = data.score + '/' + data.total;

            if (data.reussi) {
                document.getElementById('resultat-titre').textContent = '🏆 Félicitations !';
                document.getElementById('resultat-desc').textContent = 'Vous avez validé cette leçon avec ' + data.pourcentage + '% de réussite.';
            } else {
                document.getElementById('resultat-titre').textContent = '😔 Score insuffisant';
                document.getElementById('resultat-desc').textContent = 'Vous avez obtenu ' + data.pourcentage + '%. Il faut au moins 50% pour valider la leçon.';
            }
        }

        function recommencer() {
            window.location.reload();
        }

        updateProgress();
    </script>
</body>
</html>