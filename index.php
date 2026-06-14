<?php
require_once 'api/config.php';

if (isset($_SESSION['utilisateur'])) {
    header('Location: /lms/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduSurvey — Plateforme d'apprentissage</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: #0d0d1a;
            color: white;
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
        }

        /* BACKGROUND ANIMÉ */
        .bg-animation {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 0;
            overflow: hidden;
        }

        .bg-circle {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.15;
            animation: float 8s ease-in-out infinite;
        }

        .bg-circle:nth-child(1) {
            width: 500px; height: 500px;
            background: #7c3aed;
            top: -100px; left: -100px;
            animation-delay: 0s;
        }

        .bg-circle:nth-child(2) {
            width: 400px; height: 400px;
            background: #4f46e5;
            top: 50%; right: -100px;
            animation-delay: 2s;
        }

        .bg-circle:nth-child(3) {
            width: 300px; height: 300px;
            background: #7c3aed;
            bottom: -50px; left: 40%;
            animation-delay: 4s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-30px); }
        }

        /* NAVBAR */
        .navbar {
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 60px;
            background: rgba(13,13,26,0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .navbar-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #a78bfa, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: 1px;
        }

        .navbar-logo span { font-size: 1.8rem; }

        .navbar-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .navbar-links a {
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s;
        }

        .navbar-links a:hover { color: white; }

        .btn-nav {
            background: #7c3aed;
            color: white !important;
            padding: 10px 25px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s !important;
        }

        .btn-nav:hover {
            background: #6d28d9 !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124,58,237,0.4);
        }

        /* HERO */
        .hero {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 120px 40px 80px;
        }

        .hero-badge {
            background: rgba(124,58,237,0.15);
            border: 1px solid rgba(124,58,237,0.3);
            color: #a78bfa;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 30px;
            display: inline-block;
            letter-spacing: 1px;
        }

        .hero h1 {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 25px;
            max-width: 800px;
        }

        .hero h1 span {
            background: linear-gradient(135deg, #a78bfa, #7c3aed, #4f46e5);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.5);
            max-width: 600px;
            line-height: 1.8;
            margin-bottom: 40px;
        }

        .hero-btns {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: linear-gradient(135deg, #7c3aed, #4f46e5);
            color: white;
            padding: 15px 35px;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 30px rgba(124,58,237,0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(124,58,237,0.5);
        }

        .btn-secondary {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.15);
            color: white;
            padding: 15px 35px;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background: rgba(255,255,255,0.1);
            transform: translateY(-3px);
        }

        /* STATS */
        .hero-stats {
            display: flex;
            gap: 50px;
            margin-top: 70px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .stat {
            text-align: center;
        }

        .stat h3 {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #a78bfa, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat p {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.4);
            margin-top: 5px;
        }

        /* FEATURES */
        .features {
            position: relative;
            z-index: 1;
            padding: 80px 60px;
        }

        .section-title {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-title h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .section-title h2 span {
            background: linear-gradient(135deg, #a78bfa, #7c3aed);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .section-title p {
            color: rgba(255,255,255,0.5);
            font-size: 1rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            max-width: 1100px;
            margin: 0 auto;
        }

        .feature-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 20px;
            padding: 30px;
            transition: all 0.3s;
        }

        .feature-card:hover {
            background: rgba(124,58,237,0.08);
            border-color: rgba(124,58,237,0.3);
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(124,58,237,0.15);
        }

        .feature-icon {
            width: 55px;
            height: 55px;
            border-radius: 14px;
            background: rgba(124,58,237,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin-bottom: 20px;
        }

        .feature-card h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .feature-card p {
            color: rgba(255,255,255,0.5);
            font-size: 0.9rem;
            line-height: 1.7;
        }

        /* RÔLES */
        .roles {
            position: relative;
            z-index: 1;
            padding: 80px 60px;
            background: rgba(255,255,255,0.02);
        }

        .roles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            max-width: 1100px;
            margin: 0 auto;
        }

        .role-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s;
        }

        .role-card:hover {
            border-color: rgba(124,58,237,0.4);
            transform: translateY(-5px);
        }

        .role-icon { font-size: 3rem; margin-bottom: 15px; }

        .role-card h3 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #a78bfa;
        }

        .role-card p {
            color: rgba(255,255,255,0.5);
            font-size: 0.88rem;
            line-height: 1.7;
        }

        /* CTA */
        .cta {
            position: relative;
            z-index: 1;
            padding: 100px 60px;
            text-align: center;
        }

        .cta-card {
            background: linear-gradient(135deg, rgba(124,58,237,0.15), rgba(79,70,229,0.15));
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 30px;
            padding: 70px 40px;
            max-width: 700px;
            margin: 0 auto;
        }

        .cta-card h2 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 15px;
        }

        .cta-card p {
            color: rgba(255,255,255,0.6);
            margin-bottom: 35px;
            font-size: 1rem;
        }

        /* FOOTER */
        .footer {
            position: relative;
            z-index: 1;
            border-top: 1px solid rgba(255,255,255,0.05);
            padding: 30px 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: rgba(255,255,255,0.3);
            font-size: 0.85rem;
        }

        .footer-logo {
            font-weight: 700;
            color: #a78bfa;
        }
    </style>
</head>
<body>

    <!-- BACKGROUND -->
    <div class="bg-animation">
        <div class="bg-circle"></div>
        <div class="bg-circle"></div>
        <div class="bg-circle"></div>
    </div>

    <!-- NAVBAR -->
    <nav class="navbar">
        <div class="navbar-logo">
            <span>🎓</span> EduSurvey
        </div>
        <div class="navbar-links">
            <a href="#features">Fonctionnalités</a>
            <a href="#roles">Qui sommes-nous ?</a>
            <a href="/lms/connexion.php">Se connecter</a>
            <a href="/lms/inscription.php" class="btn-nav">Commencer →</a>
        </div>
    </nav>

    <!-- HERO -->
    <section class="hero">
        <div class="hero-badge">🎓 Plateforme d'apprentissage en ligne</div>
        <h1>Apprenez, Progressez,<br><span>Excellez avec EduSurvey</span></h1>
        <p>Une plateforme LMS moderne conçue pour les étudiants, enseignants et promoteurs. Suivez vos cours, passez vos évaluations et obtenez vos certificats en ligne.</p>
        <div class="hero-btns">
            <a href="/lms/inscription.php" class="btn-primary">🚀 Commencer gratuitement</a>
            <a href="/lms/connexion.php" class="btn-secondary">Se connecter</a>
        </div>
        <div class="hero-stats">
            <div class="stat">
                <h3>3</h3>
                <p>Types d'utilisateurs</p>
            </div>
            <div class="stat">
                <h3>100%</h3>
                <p>En ligne</p>
            </div>
            <div class="stat">
                <h3>PDF</h3>
                <p>& Vidéo</p>
            </div>
            <div class="stat">
                <h3>🏆</h3>
                <p>Certificats</p>
            </div>
        </div>
    </section>

    <!-- FEATURES -->
    <section class="features" id="features">
        <div class="section-title">
            <h2>Tout ce dont vous avez <span>besoin</span></h2>
            <p>Une plateforme complète pour un apprentissage efficace</p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📄</div>
                <h3>Cours PDF & Vidéo</h3>
                <p>Les enseignants peuvent uploader des documents PDF ou des vidéos pour chaque leçon.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📝</div>
                <h3>Évaluations QCM</h3>
                <p>Chaque leçon est suivie d'un quiz de 10 questions. Un score minimum de 50% est requis.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Suivi de progression</h3>
                <p>Visualisez votre progression en pourcentage pour chaque cours et module.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🏆</div>
                <h3>Certificats</h3>
                <p>Obtenez un certificat de validation pour chaque module complété avec succès.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💬</div>
                <h3>Messagerie Campus</h3>
                <p>Communiquez avec vos enseignants et camarades directement sur la plateforme.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📦</div>
                <h3>Modules de cours</h3>
                <p>Les promoteurs regroupent les cours en modules cohérents pour une meilleure organisation.</p>
            </div>
        </div>
    </section>

    <!-- RÔLES -->
    <section class="roles" id="roles">
        <div class="section-title">
            <h2>Une plateforme pour <span>tous</span></h2>
            <p>Trois types d'utilisateurs, une seule plateforme</p>
        </div>
        <div class="roles-grid">
            <div class="role-card">
                <div class="role-icon">👨‍🏫</div>
                <h3>Enseignant</h3>
                <p>Créez vos cours, uploadez vos leçons en PDF ou vidéo, et évaluez vos étudiants avec des quiz personnalisés.</p>
            </div>
            <div class="role-card">
                <div class="role-icon">👨‍🎓</div>
                <h3>Étudiant</h3>
                <p>Suivez vos cours, passez vos évaluations et suivez votre progression en temps réel. Obtenez vos certificats.</p>
            </div>
            <div class="role-card">
                <div class="role-icon">🏛️</div>
                <h3>Promoteur</h3>
                <p>Définissez des modules de cours et attribuez des certificats aux étudiants qui valident un module complet.</p>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta">
        <div class="cta-card">
            <h2>Prêt à commencer ? 🚀</h2>
            <p>Rejoignez EduSurvey dès aujourd'hui et transformez votre façon d'apprendre.</p>
            <a href="/lms/inscription.php" class="btn-primary">Créer mon compte gratuitement</a>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-logo">EduSurvey</div>
        <div class="footer-center">
            <p>Université de Yaoundé I — Département Informatique — Licence 2</p>
            <p>Conçu et développé par <strong>OLINGA NYAYA Flamel</strong> · Matricule : 24F2850</p>
        </div>
        <p>© 2025–2026 EduSurvey.</p>
    </footer>
</body>
</html>