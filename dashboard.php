<?php
require_once 'api/config.php';
verifierConnexion();

$utilisateur = $_SESSION['utilisateur'];
$role = $utilisateur['role'];
$initiales = strtoupper(substr($utilisateur['nom'], 0, 2));

// Récupérer les cours selon le rôle
if ($role === 'etudiant') {
    $stmt = $pdo->prepare("
        SELECT c.*, u.nom as enseignant FROM cours c
        INNER JOIN inscriptions i ON c.id = i.cours_id
        JOIN utilisateurs u ON c.enseignant_id = u.id
        WHERE i.etudiant_id = ?
    ");
    $stmt->execute([$utilisateur['id']]);
    $mes_cours = $stmt->fetchAll();

    $stmt2 = $pdo->query("SELECT c.*, u.nom as enseignant FROM cours c JOIN utilisateurs u ON c.enseignant_id = u.id");
    $tous_cours = $stmt2->fetchAll();
} elseif ($role === 'enseignant') {
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE enseignant_id = ?");
    $stmt->execute([$utilisateur['id']]);
    $mes_cours = $stmt->fetchAll();
    $tous_cours = $mes_cours;
} else {
    $stmt = $pdo->query("SELECT c.*, u.nom as enseignant FROM cours c JOIN utilisateurs u ON c.enseignant_id = u.id");
    $mes_cours = $stmt->fetchAll();
    $tous_cours = $mes_cours;
}

$nb_cours = count($mes_cours);
$nb_total = count($tous_cours);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduSurvey</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: #0d0d1a;
            background-image: radial-gradient(ellipse at 20% 50%, rgba(124,58,237,0.08) 0%, transparent 60%),
            radial-gradient(ellipse at 80% 20%, rgba(124,58,237,0.05) 0%, transparent 50%);
            color: white;
            font-family: 'Poppins', sans-serif;
            display: flex;
            min-height: 100vh;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 70px;
            background: #0f0f0f;
            border-right: 1px solid rgba(255,255,255,0.05);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 0;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
            gap: 10px;
        }

        .sidebar-logo {
            font-size: 2rem;
            margin-bottom: 15px;
        }

        .avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #7c3aed, #7c3aed);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 700;
            color: white;
            margin-bottom: 15px;
            cursor: pointer;
        }

        .nav-item {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            color: rgba(255,255,255,0.4);
            font-size: 1.3rem;
            text-decoration: none;
            border: none;
            background: transparent;
        }

        .nav-item:hover {
            background: rgba(124,58,237,0.15);
            color: #7c3aed;
        }

        .nav-item.active {
            background: #7c3aed;
            color: white;
        }

        .sidebar-bottom {
            margin-top: auto;
        }

        /* ===== MAIN ===== */
        .main {
            margin-left: 70px;
            flex: 1;
            padding: 30px;
            max-width: calc(100vw - 70px);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .page-date {
            color: rgba(255,255,255,0.4);
            font-size: 0.9rem;
        }

        /* ===== PAGES ===== */
        .page { display: none; }
        .page.active { display: block; }

        /* ===== STATS ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-icon.blue { background: rgba(79,70,229,0.2); }
        .stat-icon.green { background: rgba(124,58,237,0.2); }
        .stat-icon.purple { background: rgba(124,58,237,0.2); }

        .stat-info h3 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .stat-info p {
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
        }

        /* ===== ANNONCES ===== */
        .annonce-card {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 15px;
        }

        .annonce-card h3 {
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .annonce-vide {
            color: rgba(255,255,255,0.4);
            font-size: 0.95rem;
        }

        /* ===== COURS ===== */
        .cours-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .cours-header h2 {
            font-size: 1.2rem;
            font-weight: 600;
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
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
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

        .btn-outline:hover {
            background: rgba(124,58,237,0.1);
            transform: translateY(-1px);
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
            box-shadow: 0 10px 30px rgba(124,58,237,0.15);
        }

        .cours-card h3 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: white;
        }

        .cours-card p {
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .cours-card .enseignant {
            font-size: 0.8rem;
            color: rgba(124,58,237,0.8);
            margin-bottom: 15px;
        }

        .cours-actions {
            display: flex;
            gap: 10px;
        }

        .cours-vide {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 50px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .cours-vide .icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .cours-vide h3 {
            font-size: 1.1rem;
            margin-bottom: 8px;
        }

        .cours-vide p {
            color: rgba(255,255,255,0.4);
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        /* ===== MESSAGERIE ===== */
        .messagerie-card {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(255,255,255,0.05);
        }

        .messagerie-status {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .status-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: rgba(124,58,237,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .status-text h3 {
            font-size: 1.3rem;
            font-weight: 700;
        }

        .status-text p {
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
        }

        .msg-vide {
            color: rgba(255,255,255,0.4);
            text-align: center;
            padding: 30px;
            font-size: 0.9rem;
        }

        /* ===== PARAMÈTRES ===== */
        .params-section {
            background: rgba(255,255,255,0.03);
            border-radius: 16px;
            padding: 25px;
            border: 1px solid rgba(255,255,255,0.05);
            margin-bottom: 20px;
        }

        .params-section h3 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: rgba(255,255,255,0.8);
            letter-spacing: 1px;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        .params-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .params-item:last-child { border-bottom: none; }

        .params-item-info h4 {
            font-size: 0.95rem;
            margin-bottom: 3px;
        }

        .params-item-info p {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.4);
        }

        .champ {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.85rem;
            color: rgba(255,255,255,0.5);
        }

        input[type="password"], input[type="text"], input[type="email"] {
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

        input:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124,58,237,0.1);
        }

        .succes-msg {
            background: rgba(124,58,237,0.15);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 8px;
            padding: 10px 15px;
            color: #7c3aed;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .erreur-msg {
            background: rgba(124,58,237,0.15);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 8px;
            padding: 10px 15px;
            color: #7c3aed;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .btn-danger {
            background: rgba(124,58,237,0.15);
            border: 1px solid rgba(124,58,237,0.3);
            color: #7c3aed;
        }

        .btn-danger:hover {
            background: rgba(124,58,237,0.25);
        }

        /* BADGE RÔLE */
        .badge {
            background: rgba(124,58,237,0.2);
            border: 1px solid rgba(124,58,237,0.4);
            color: #f5e663;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* DATE */
        .date-now {
            color: rgba(255,255,255,0.4);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-logo">🎓</div>
        
        <?php if ($utilisateur['photo']): ?>
            <div class="avatar" onclick="showPage('parametres')" style="padding:0; overflow:hidden;">
                <img src="/lms/uploads/<?= htmlspecialchars($utilisateur['photo']) ?>" 
                    style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
            </div>
        <?php else: ?>
            <div class="avatar" onclick="showPage('parametres')"><?= $initiales ?></div>
        <?php endif; ?>

       <nav style="display:flex; flex-direction:column; gap:8px; align-items:center;">
            <a class="nav-item active" id="nav-overview" onclick="showPage('overview')" title="Vue d'ensemble">🏠</a>
            <a class="nav-item" id="nav-cours" onclick="showPage('cours')" title="Mes cours">📖</a>
            <a class="nav-item" id="nav-modules" onclick="showPage('modules')" title="Modules">📦</a>
            <a class="nav-item" id="nav-messagerie" onclick="showPage('messagerie')" title="Messagerie">💬</a>
        </nav>

        <div class="sidebar-bottom">
            <a class="nav-item" id="nav-parametres" onclick="showPage('parametres')" title="Paramètres">⚙️</a>
        </div>
    </div>
    <!-- MAIN -->
    <div class="main">

        <!-- PAGE VUE D'ENSEMBLE -->
        <div class="page active" id="page-overview">
            <div class="page-header">
                <h1>Vue d'ensemble</h1>
                <span class="date-now" id="date-now"></span>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">📖</div>
                    <div class="stat-info">
                        <h3><?= $nb_cours ?></h3>
                        <p>Mes cours actifs</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">💬</div>
                    <div class="stat-info">
                        <h3>En ligne</h3>
                        <p>Messagerie disponible</p>
                    </div>
                </div>
                <?php if ($role === 'admin'): ?>
                <div class="stat-card">
                    <div class="stat-icon purple">👥</div>
                    <div class="stat-info">
                        <h3><?= $pdo->query("SELECT COUNT(*) as c FROM utilisateurs")->fetch()['c'] ?></h3>
                        <p>Utilisateurs total</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="annonce-card">
                <h3>📢 Dernières annonces universitaires</h3>
                <p class="annonce-vide">Aucune annonce publiée dans vos cours.</p>
            </div>
        </div>

        <!-- PAGE MES COURS -->
        <div class="page" id="page-cours">
            <div class="page-header">
                <h1>Mes Cours</h1>
                <span class="date-now" id="date-now2"></span>
            </div>

            <div class="cours-header">
                <h2>Catalogue de Cours</h2>
                <?php if ($role === 'enseignant'): ?>
                    <a href="/lms/creer_cours.php" class="btn">+ Créer un cours</a>
                <?php elseif ($role === 'etudiant'): ?>
                    <a href="#" onclick="showPage('catalogue')" class="btn">+ S'inscrire à un cours</a>
                <?php endif; ?>
            </div>

            <?php if (count($mes_cours) > 0): ?>
                <div class="cours-grid">
                    <?php foreach ($mes_cours as $c): ?>
                        <div class="cours-card">
                            <h3><?= htmlspecialchars($c['titre']) ?></h3>
                            <p><?= htmlspecialchars(substr($c['description'], 0, 80)) ?>...</p>
                            <?php if ($role === 'etudiant'): ?>
                                <p class="enseignant"> <?= htmlspecialchars($c['enseignant']) ?></p>
                            <?php endif; ?>
                            <div class="cours-actions">
                                <a href="/lms/cours.php?id=<?= $c['id'] ?>" class="btn">Voir</a>
                                <?php if ($role === 'enseignant'): ?>
                                    <a href="/lms/editer_cours.php?id=<?= $c['id'] ?>" class="btn btn-outline">Éditer</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="cours-vide">
                    <div class="icon">📚</div>
                    <h3>Aucun cours disponible</h3>
                    <p>Vous n'êtes inscrit à aucun cours pour le moment.</p>
                    <?php if ($role === 'etudiant'): ?>
                        <a href="#" onclick="showPage('catalogue')" class="btn">Rejoindre un cours</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- PAGE CATALOGUE (étudiant) -->
        <div class="page" id="page-catalogue">
            <div class="page-header">
                <h1>Catalogue</h1>
            </div>
            <div class="cours-header">
                <h2>Tous les cours disponibles</h2>
            </div>
            <div class="cours-grid">
                <?php foreach ($tous_cours as $c): ?>
                    <div class="cours-card">
                        <h3><?= htmlspecialchars($c['titre']) ?></h3>
                        <p><?= htmlspecialchars(substr($c['description'], 0, 80)) ?>...</p>
                        <p class="enseignant">👨‍🏫 <?= htmlspecialchars($c['enseignant'] ?? 'N/A') ?></p>
                        <div class="cours-actions">
                            <a href="/lms/inscription_cours.php?id=<?= $c['id'] ?>" class="btn">S'inscrire</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- PAGE MESSAGERIE -->
        <div class="page" id="page-messagerie">
            <div class="page-header">
                <h1>Messagerie</h1>
            </div>
            <div class="messagerie-card">
                <div class="messagerie-status">
                    <div class="status-icon">💬</div>
                    <div class="status-text">
                        <h3>En ligne</h3>
                        <p>Messagerie du campus disponible</p>
                    </div>
                </div>
                <div class="msg-vide">
                    <p>📭 Aucun message pour le moment.</p>
                </div>
            </div>
        </div>
        <!-- PAGE MODULES -->
<div class="page" id="page-modules">
    <div class="page-header">
        <h1>Modules</h1>
    </div>

    <?php if ($role === 'promoteur' || $role === 'admin'): ?>
        <div class="cours-header">
            <h2>Mes modules</h2>
            <a href="/lms/creer_module.php" class="btn">+ Créer un module</a>
        </div>
    <?php else: ?>
        <div class="cours-header">
            <h2>Modules disponibles</h2>
        </div>
    <?php endif; ?>

    <div id="liste-modules" class="cours-grid">
        <p style="color:rgba(255,255,255,0.4);">Chargement...</p>
    </div>

    <?php if ($role === 'etudiant'): ?>
        <h2 style="margin-top:40px; margin-bottom:20px;">🏆 Mes certificats</h2>
        <div id="liste-certificats" class="cours-grid">
            <p style="color:rgba(255,255,255,0.4);">Chargement...</p>
        </div>
    <?php endif; ?>
</div>

        <!-- PAGE PARAMÈTRES -->
        <div class="page" id="page-parametres">
            <div class="page-header">
                <h1>Paramètres</h1>
            </div>

            <!-- Infos compte -->
            <div class="params-section">
                <h3>Mon compte</h3>
                <div class="params-item">
                    <!-- PHOTO DE PROFIL -->
                    <div class="params-section">
                        <h3>Photo de profil</h3>
                        <div style="display:flex; align-items:center; gap:20px;">
                            <div id="preview-photo" style="width:80px; height:80px; border-radius:50%; overflow:hidden; background:rgba(124,58,237,0.2); display:flex; align-items:center; justify-content:center; font-size:1.5rem; border:2px solid rgba(124,58,237,0.3);">
                                <?php if ($utilisateur['photo']): ?>
                                    <img src="/lms/uploads/<?= htmlspecialchars($utilisateur['photo']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                <?php else: ?>
                                     <?= $initiales ?>
                                <?php endif; ?>
                             </div>
                        <div>
                            <input type="file" id="input-photo" accept="image/*" style="display:none;" onchange="previewPhoto(this)">
                            <button class="btn" onclick="document.getElementById('input-photo').click()" style="margin-bottom:10px;">Choisir une photo</button>
                            <button class="btn" id="btn-upload-photo" onclick="uploadPhoto()" style="display:none; background:rgba(124,58,237,0.2); border:1px solid rgba(124,58,237,0.4); color:#7c3aed;">✅ Sauvegarder</button>
                        </div>
                    </div>
                    <div id="msg-photo" style="margin-top:10px;"></div>
                </div>
                    <div class="params-item-info">
                        <h4><?= htmlspecialchars($utilisateur['nom']) ?></h4>
                        <p><?= htmlspecialchars($utilisateur['email']) ?></p>
                    </div>
                    <span class="badge"><?= ucfirst($role) ?></span>
                </div>
            </div>

            <!-- Changer mot de passe -->
            <div class="params-section">
                <h3>Changer le mot de passe</h3>
                <div id="msg-mdp"></div>
                <div class="champ">
                    <label>Mot de passe actuel</label>
                    <input type="password" id="mdp-actuel" placeholder="••••••••">
                </div>
                <div class="champ">
                    <label>Nouveau mot de passe</label>
                    <input type="password" id="mdp-nouveau" placeholder="••••••••">
                </div>
                <div class="champ">
                    <label>Confirmer le nouveau mot de passe</label>
                    <input type="password" id="mdp-confirm" placeholder="••••••••">
                </div>
                <button class="btn" onclick="changerMotDePasse()"> Sauvegarder</button>
            </div>

            <!-- Déconnexion -->
            <div class="params-section">
                <h3>Session</h3>
                <div class="params-item">
                    <div class="params-item-info">
                        <h4>Se déconnecter</h4>
                        <p>Terminer votre session actuelle</p>
                    </div>
                    <a href="/lms/deconnexion.php" class="btn btn-danger"> Déconnexion</a>
                </div>
            </div>
        </div>

    </div>

    <script>
        // Date
        const now = new Date();
        const opts = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        const dateStr = now.toLocaleDateString('fr-FR', opts);
        document.getElementById('date-now').textContent = dateStr;
        if (document.getElementById('date-now2')) {
            document.getElementById('date-now2').textContent = dateStr;
        }

        // Navigation
        function showPage(page) {
            document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));

            document.getElementById('page-' + page)?.classList.add('active');
            if (document.getElementById('nav-' + page)) {
                document.getElementById('nav-' + page).classList.add('active');
            }
            if (page === 'modules') {
                chargerModules();
                chargerCertificats();
            }
        }
        // Charger les modules
        function chargerModules() {
            fetch('/lms/api/modules.php?action=liste')
            .then(r => r.json())
            .then(data => {
            const container = document.getElementById('liste-modules');
            if (!data.succes || data.modules.length === 0) {
                container.innerHTML = '<div class="cours-vide"><div class="icon">📦</div><h3>Aucun module</h3><p>Aucun module disponible pour le moment.</p></div>';
                return;
            }
            container.innerHTML = data.modules.map(m => `
                <div class="cours-card">
                    <h3>${m.titre}</h3>
                    <p>${m.description || ''}</p>
                    <p class="enseignant">👤 ${m.promoteur} · ${m.nb_cours} cours</p>
                    <div class="cours-actions">
                        <a href="/lms/voir_module.php?id=${m.id}" class="btn">Voir</a>
                    </div>
                </div>
            `).join('');
        });
}

// Charger les certificats
function chargerCertificats() {
    const container = document.getElementById('liste-certificats');
    if (!container) return;

    fetch('/lms/api/certificats.php?action=mes_certificats')
        .then(r => r.json())
        .then(data => {
            if (!data.succes || data.certificats.length === 0) {
                container.innerHTML = '<div class="cours-vide"><div class="icon">🏆</div><h3>Aucun certificat</h3><p>Complétez un module pour obtenir votre certificat.</p></div>';
                return;
            }
            container.innerHTML = data.certificats.map(c => `
                <div class="cours-card" style="border-color:rgba(124,58,237,0.3);">
                    <div style="font-size:2rem; margin-bottom:10px;">🏆</div>
                    <h3 style="color:#7c3aed;">${c.module_titre}</h3>
                    <p>Obtenu le ${new Date(c.date_obtention).toLocaleDateString('fr-FR')}</p>
                    <p style="font-size:0.75rem; color:rgba(124,58,237,0.6); margin-top:5px;">${c.code_certificat}</p>
                    <div class="cours-actions" style="margin-top:12px;">
                        <a href="/lms/certificat.php?code=${c.code_certificat}" class="btn" style="background:linear-gradient(135deg,#7c3aed,#6d28d9); color:#0d0d1a;">Voir</a>
                    </div>
                </div>
            `).join('');
        });
}

// Modifier showPage pour charger les modules
const showPageOriginal = showPage;
function showPage(page) {
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById('page-' + page)?.classList.add('active');
    if (document.getElementById('nav-' + page)) {
        document.getElementById('nav-' + page).classList.add('active');
    }
    if (page === 'modules') {
        chargerModules();
        chargerCertificats();
    }
}
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview-photo').innerHTML = 
                `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
            document.getElementById('btn-upload-photo').style.display = 'inline-block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function uploadPhoto() {
    const file = document.getElementById('input-photo').files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('photo', file);

    fetch('/lms/api/upload_photo.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        const msg = document.getElementById('msg-photo');
        if (data.succes) {
            msg.innerHTML = '<div class="succes-msg">✅ Photo mise à jour !</div>';
            document.getElementById('btn-upload-photo').style.display = 'none';
            setTimeout(() => location.reload(), 1000);
        } else {
            msg.innerHTML = '<div class="erreur-msg">❌ ' + data.message + '</div>';
        }
    });
}
        // Changer mot de passe
        function changerMotDePasse() {
            const actuel = document.getElementById('mdp-actuel').value;
            const nouveau = document.getElementById('mdp-nouveau').value;
            const confirm = document.getElementById('mdp-confirm').value;
            const msgEl = document.getElementById('msg-mdp');

            if (!actuel || !nouveau || !confirm) {
                msgEl.innerHTML = '<div class="erreur-msg">Tous les champs sont obligatoires</div>';
                return;
            }
            if (nouveau !== confirm) {
                msgEl.innerHTML = '<div class="erreur-msg">Les mots de passe ne correspondent pas</div>';
                return;
            }
            if (nouveau.length < 6) {
                msgEl.innerHTML = '<div class="erreur-msg">Le mot de passe doit contenir au moins 6 caractères</div>';
                return;
            }

            fetch('/lms/api/changer_mdp.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ actuel, nouveau })
            })
            .then(r => r.json())
            .then(data => {
                if (data.succes) {
                    msgEl.innerHTML = '<div class="succes-msg">✅ Mot de passe changé avec succès !</div>';
                    document.getElementById('mdp-actuel').value = '';
                    document.getElementById('mdp-nouveau').value = '';
                    document.getElementById('mdp-confirm').value = '';
                } else {
                    msgEl.innerHTML = '<div class="erreur-msg">❌ ' + data.message + '</div>';
                }
            });
        }
        
    </script>
</body>
</html>