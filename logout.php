<?php
/*
=====================================================
 FICHIER  : logout.php
 RÔLE     : Déconnexion du client
 ÉTUDIANTE: MAKAMTE Divine — BTS GL 1ère année
=====================================================
*/
session_start();

// On détruit uniquement les variables de session client
unset($_SESSION['user_id']);
unset($_SESSION['user_nom']);

// Si plus aucune variable, on détruit la session entièrement
if (empty($_SESSION)) {
    session_destroy();
}

// Redirection vers la page de connexion client
header('Location: authentification.php');
exit;