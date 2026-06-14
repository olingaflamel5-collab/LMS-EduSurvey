<?php
session_start();

$host = 'localhost';
$dbname = 'lms';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(json_encode(['erreur' => 'Connexion échouée : ' . $e->getMessage()]));
}

// Vérifier si l'utilisateur est connecté
function verifierConnexion() {
    if (!isset($_SESSION['utilisateur'])) {
        header('Location: /lms/connexion.php');
        exit;
    }
}

// Vérifier le rôle
function verifierRole($role) {
    verifierConnexion();
    if ($_SESSION['utilisateur']['role'] !== $role) {
        header('Location: /lms/dashboard.php');
        exit;
    }
}
?>