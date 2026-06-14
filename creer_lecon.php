<?php
require_once 'api/config.php';
verifierConnexion();
verifierRole('enseignant');

$utilisateur = $_SESSION['utilisateur'];
$cours_id = $_GET['cours_id'] ?? 0;
$erreur = '';

$stmt = $pdo->prepare("SELECT * FROM cours WHERE id = ? AND enseignant_id = ?");
$stmt->execute([$cours_id, $utilisateur['id']]);
$cours = $stmt->fetch();

if (!$cours) {
    header('Location: /lms/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $type_contenu = $_POST['type_contenu'];
    $contenu = trim($_POST['contenu'] ?? '');
    $video_url = trim($_POST['video_url'] ?? '');
    $fichier_url = null;
    $erreur = '';

    if (empty($titre)) {
        $erreur = 'Le titre est obligatoire';
    } else {
        // Upload PDF
        if ($type_contenu === 'pdf' && isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] === 0) {
            $ext = pathinfo($_FILES['fichier_pdf']['name'], PATHINFO_EXTENSION);
            if (strtolower($ext) !== 'pdf') {
                $erreur = 'Seuls les fichiers PDF sont acceptés';
            } else {
                $fichier_url = uniqid() . '_' . basename($_FILES['fichier_pdf']['name']);
                move_uploaded_file($_FILES['fichier_pdf']['tmp_name'], '/opt/lampp/htdocs/lms/uploads/' . $fichier_url);
            }
        }

        if (empty($erreur)) {
            $stmt = $pdo->prepare("
                INSERT INTO lecons (cours_id, titre, contenu, type_contenu, fichier_url, video_url, ordre)
                VALUES (?, ?, ?, ?, ?, ?, (SELECT COALESCE(MAX(ordre), 0) + 1 FROM lecons l2 WHERE l2.cours_id = ?))
            ");
            $stmt->execute([$cours_id, $titre, $contenu, $type_contenu, $fichier_url, $video_url, $cours_id]);
            header('Location: /lms/cours.php?id=' . $cours_id);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une leçon — EduSurvey</title>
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
        .carte {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 16px;
            padding: 30px;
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
        input[type="text"], input[type="url"], textarea, select {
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
        input:focus, textarea:focus, select:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124,58,237,0.1);
        }
        select option { background: rgba(255,255,255,0.03); }
        textarea { height: 200px; resize: vertical; }
        .type-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .type-btn {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            color: rgba(255,255,255,0.5);
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
        }
        .type-btn:hover {
            border-color: rgba(124,58,237,0.4);
            color: white;
        }
        .type-btn.active {
            background: rgba(124,58,237,0.15);
            border-color: #7c3aed;
            color: #f5e663;
        }
        .type-btn .icon { font-size: 1.8rem; display: block; margin-bottom: 5px; }
        .upload-zone {
            border: 2px dashed rgba(124,58,237,0.3);
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            color: rgba(255,255,255,0.4);
        }
        .upload-zone:hover {
            border-color: #7c3aed;
            background: rgba(124,58,237,0.05);
        }
        .upload-zone input { display: none; }
        .erreur {
            background: rgba(124,58,237,0.1);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 8px;
            padding: 12px;
            color: #7c3aed;
            margin-bottom: 15px;
            font-size: 0.9rem;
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
        .contenu-section { display: none; }
        .contenu-section.active { display: block; }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>🎓 EduSurvey</h1>
        <a href="/lms/cours.php?id=<?= $cours_id ?>" style="color:rgba(255,255,255,0.5); text-decoration:none; font-size:0.9rem;">← Retour</a>
    </div>

    <div class="container">
        <div class="carte">
            <h2>➕ Nouvelle leçon</h2>
            <p class="sous-titre">Cours : <?= htmlspecialchars($cours['titre']) ?></p>

            <?php if ($erreur): ?>
                <div class="erreur"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="champ">
                    <label>Titre de la leçon *</label>
                    <input type="text" name="titre" placeholder="Ex: Introduction aux variables" required>
                </div>

                <div class="champ">
                    <label>Type de contenu</label>
                    <div class="type-selector">
                        <div class="type-btn active" onclick="setType('texte')">
                            <span class="icon">📝</span>
                            Texte
                        </div>
                        <div class="type-btn" onclick="setType('pdf')">
                            <span class="icon">📄</span>
                            PDF
                        </div>
                        <div class="type-btn" onclick="setType('video')">
                            <span class="icon">🎬</span>
                            Vidéo
                        </div>
                    </div>
                    <input type="hidden" name="type_contenu" id="type_contenu" value="texte">
                </div>

                <!-- TEXTE -->
                <div class="contenu-section active" id="section-texte">
                    <div class="champ">
                        <label>Contenu de la leçon</label>
                        <textarea name="contenu" placeholder="Écrivez le contenu de votre leçon..."></textarea>
                    </div>
                </div>

                <!-- PDF -->
                <div class="contenu-section" id="section-pdf">
                    <div class="champ">
                        <label>Fichier PDF</label>
                        <div class="upload-zone" onclick="document.getElementById('fichier_pdf').click()">
                            <span style="font-size:2rem;">📄</span>
                            <p style="margin-top:10px;">Cliquez pour sélectionner un PDF</p>
                            <p style="font-size:0.8rem; margin-top:5px;" id="pdf-nom">Aucun fichier sélectionné</p>
                            <input type="file" id="fichier_pdf" name="fichier_pdf" accept=".pdf" onchange="document.getElementById('pdf-nom').textContent = this.files[0]?.name || 'Aucun fichier'">
                        </div>
                    </div>
                </div>

                <!-- VIDÉO -->
                <div class="contenu-section" id="section-video">
                    <div class="champ">
                        <label>Lien YouTube ou URL vidéo</label>
                        <input type="url" name="video_url" placeholder="https://www.youtube.com/watch?v=...">
                    </div>
                </div>

                <div class="actions">
                    <button type="submit" class="btn"> Créer la leçon</button>
                    <a href="/lms/cours.php?id=<?= $cours_id ?>" class="btn btn-outline">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function setType(type) {
            document.getElementById('type_contenu').value = type;
            document.querySelectorAll('.type-btn').forEach(b => b.classList.remove('active'));
            event.target.closest('.type-btn').classList.add('active');
            document.querySelectorAll('.contenu-section').forEach(s => s.classList.remove('active'));
            document.getElementById('section-' + type).classList.add('active');
        }
    </script>
</body>
</html>