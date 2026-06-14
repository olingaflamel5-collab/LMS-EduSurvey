<?php
require_once 'api/config.php';
verifierConnexion();

$utilisateur = $_SESSION['utilisateur'];
$code = $_GET['code'] ?? '';
$module_id = $_GET['module_id'] ?? 0;

// Si module_id fourni, générer le certificat
if ($module_id) {
    // Vérifier validation du module
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT c.id) as total FROM cours c
        JOIN cours_module cm ON c.id = cm.cours_id
        WHERE cm.module_id = ?
    ");
    $stmt->execute([$module_id]);
    $total = $stmt->fetch()['total'];

    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT c.id) as valides
        FROM cours c
        JOIN cours_module cm ON c.id = cm.cours_id
        JOIN lecons l ON l.cours_id = c.id
        JOIN progression p ON p.lecon_id = l.id AND p.etudiant_id = ? AND p.completee = 1
        WHERE cm.module_id = ?
    ");
    $stmt->execute([$utilisateur['id'], $module_id]);
    $valides = $stmt->fetch()['valides'];

    if ($valides < $total) {
        header('Location: /lms/dashboard.php');
        exit;
    }

    // Récupérer ou créer le certificat
    $stmt = $pdo->prepare("SELECT * FROM certificats WHERE etudiant_id = ? AND module_id = ?");
    $stmt->execute([$utilisateur['id'], $module_id]);
    $cert = $stmt->fetch();

    if (!$cert) {
        $code_cert = 'CERT-' . strtoupper(uniqid());
        $stmt = $pdo->prepare("INSERT INTO certificats (etudiant_id, module_id, code_certificat) VALUES (?, ?, ?)");
        $stmt->execute([$utilisateur['id'], $module_id, $code_cert]);
        $cert_code = $code_cert;
    } else {
        $cert_code = $cert['code_certificat'];
    }

    // Récupérer le module
    $stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ?");
    $stmt->execute([$module_id]);
    $module = $stmt->fetch();

} elseif ($code) {
    // Vérifier un certificat par code
    $stmt = $pdo->prepare("
        SELECT cert.*, u.nom as etudiant, m.titre as module_titre
        FROM certificats cert
        JOIN utilisateurs u ON cert.etudiant_id = u.id
        JOIN modules m ON cert.module_id = m.id
        WHERE cert.code_certificat = ?
    ");
    $stmt->execute([$code]);
    $cert_data = $stmt->fetch();
    $cert_code = $code;
    $module = ['titre' => $cert_data['module_titre'] ?? 'Module inconnu'];
} else {
    header('Location: /lms/dashboard.php');
    exit;
}

$date = date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat — EduSurvey</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: #0d0d1a;
            color: white;
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 30px;
        }

        .certificat {
            background: linear-gradient(135deg, rgba(255,255,255,0.03), #0f0f0f);
            border: 2px solid rgba(124,58,237,0.4);
            border-radius: 20px;
            padding: 60px;
            max-width: 800px;
            width: 100%;
            text-align: center;
            position: relative;
            box-shadow: 0 0 60px rgba(124,58,237,0.1);
        }

        .cert-corner {
            position: absolute;
            width: 80px;
            height: 80px;
            border-color: rgba(124,58,237,0.4);
            border-style: solid;
        }

        .cert-corner.tl { top: 15px; left: 15px; border-width: 2px 0 0 2px; }
        .cert-corner.tr { top: 15px; right: 15px; border-width: 2px 2px 0 0; }
        .cert-corner.bl { bottom: 15px; left: 15px; border-width: 0 0 2px 2px; }
        .cert-corner.br { bottom: 15px; right: 15px; border-width: 0 2px 2px 0; }

        .cert-logo {
            font-size: 3rem;
            margin-bottom: 10px;
        }

        .cert-appname {
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: 4px;
            color: #7c3aed;
            text-transform: uppercase;
            margin-bottom: 30px;
        }

        .cert-ligne {
            width: 100px;
            height: 2px;
            background: linear-gradient(to right, transparent, #7c3aed, transparent);
            margin: 15px auto;
        }

        .cert-titre {
            font-family: 'Playfair Display', serif;
            font-size: 0.9rem;
            letter-spacing: 4px;
            color: rgba(255,255,255,0.5);
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .cert-nom {
            font-family: 'Playfair Display', serif;
            font-size: 2.8rem;
            font-weight: 700;
            background: linear-gradient(135deg, #7c3aed, #f5e663);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 20px;
        }

        .cert-texte {
            font-size: 1rem;
            color: rgba(255,255,255,0.6);
            line-height: 1.8;
            margin-bottom: 10px;
        }

        .cert-module {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: white;
            margin: 15px 0;
        }

        .cert-date {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.4);
            margin-top: 30px;
        }

        .cert-code {
            background: rgba(124,58,237,0.1);
            border: 1px solid rgba(124,58,237,0.3);
            border-radius: 8px;
            padding: 10px 20px;
            font-size: 0.8rem;
            color: #7c3aed;
            letter-spacing: 2px;
            display: inline-block;
            margin-top: 20px;
        }

        .cert-sceau {
            font-size: 4rem;
            margin: 20px 0;
        }

        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            background: linear-gradient(135deg, #7c3aed, #6d28d9);
            color: #0d0d1a;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.2s;
            text-decoration: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(124,58,237,0.4);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid rgba(255,255,255,0.2);
            color: rgba(255,255,255,0.6);
        }

        .btn-outline:hover {
            background: rgba(255,255,255,0.05);
            transform: translateY(-2px);
        }

        @media print {
            body { background: white; }
            .actions { display: none; }
            .certificat {
                border-color: #7c3aed;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

    <div class="certificat">
        <div class="cert-corner tl"></div>
        <div class="cert-corner tr"></div>
        <div class="cert-corner bl"></div>
        <div class="cert-corner br"></div>

        <div class="cert-logo">🎓</div>
        <div class="cert-appname">EduSurvey</div>

        <div class="cert-ligne"></div>

        <p class="cert-titre">Certificat de réussite</p>

        <p class="cert-texte">Ce certificat est décerné à</p>

        <div class="cert-nom"><?= htmlspecialchars($utilisateur['nom']) ?></div>

        <p class="cert-texte">pour avoir complété avec succès le module</p>

        <div class="cert-module"><?= htmlspecialchars($module['titre']) ?></div>

        <div class="cert-ligne"></div>

        <div class="cert-sceau">🏆</div>

        <p class="cert-date">Délivré le <?= $date ?></p>

        <div class="cert-code">
            Code de vérification : <?= htmlspecialchars($cert_code) ?>
        </div>
    </div>

    <div class="actions">
        <button class="btn" onclick="window.print()">🖨️ Imprimer</button>
        <a href="/lms/dashboard.php" class="btn btn-outline">← Retour</a>
    </div>

</body>
</html>