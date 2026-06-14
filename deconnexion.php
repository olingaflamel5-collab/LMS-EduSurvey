<?php
require_once 'api/config.php';

session_destroy();
header('Location: /lms/connexion.php');
exit;
?>
