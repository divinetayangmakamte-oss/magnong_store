<?php
/*
=====================================================
 FICHIER  : admin_logout.php
 RÔLE     : Déconnexion de l'administrateur
 ÉTUDIANTE: MAKAMTE Divine — BTS GL 1ère année
=====================================================
*/
session_start();

// On détruit uniquement les variables de session admin
unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);

// Si plus aucune variable, on détruit la session entièrement
if (empty($_SESSION)) {
    session_destroy();
}

// Redirection vers la page de connexion admin
header('Location: admin_login.php');
exit;