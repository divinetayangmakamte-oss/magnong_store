<?php
/*
=====================================================
 PROJET   : Magnong Store — Application Web
 FICHIER  : authentification.php
 RÔLE     : Page de connexion et d'inscription
             des clients du Magnong Store

 ÉTUDIANTE : MAKAMTE Divine
 FILIÈRE   : BTS Génie Logiciel — 1ère année
 ANNÉE     : 2025 – 2026

 NOTE :
 Ce fichier gère deux formulaires sur une seule page :
 - La connexion d'un client existant
 - L'inscription d'un nouveau client
 J'utilise les sessions PHP pour mémoriser l'utilisateur
 connecté, et password_hash() pour sécuriser les mots
 de passe stockés en base de données.
=====================================================
*/

include "login.php"; // Fichier contenant la fonction getDatabaseConnection()

// ─── TRAITEMENT DE L'INSCRIPTION ────────────────────────────────
// Ce bloc s'exécute quand le client clique sur "Créer mon compte"
if (isset($_POST['submit_register'])) {

    // Récupération et nettoyage des données du formulaire
    $nom_user    = trim($_POST['nom']);
    $prenom_user = trim($_POST['prenom']);
    $email_user  = trim($_POST['email']);
    $telephone   = trim($_POST['tel']);
    $pwd         = $_POST['mot_de_passe'];
    $pwd_confirm = $_POST['mot_de_passe_confirm'];

    $erreur = "";

    // Vérifications côté serveur (toujours valider en PHP, pas seulement en JS !)
    if (empty($nom_user) || empty($prenom_user) || empty($email_user) || empty($telephone) || empty($pwd)) {
        $erreur = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email_user, FILTER_VALIDATE_EMAIL)) {
        $erreur = "Adresse e-mail invalide.";
    } elseif (strlen($pwd) < 8) {
        $erreur = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($pwd !== $pwd_confirm) {
        $erreur = "Les mots de passe ne correspondent pas.";
    }

    if (empty($erreur)) {
        // Hachage sécurisé du mot de passe avec bcrypt
        // RÈGLE D'OR : on ne stocke JAMAIS un mot de passe en clair !
        $pwd_hash = password_hash($pwd, PASSWORD_DEFAULT);

        $conn = getDatabaseConnection();

        // Requête préparée pour éviter les injections SQL
        $sql  = "INSERT INTO utilisateur (nom, prenom, email, tel, mot_de_passe, mot_de_passe_confirm) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssss", $nom_user, $prenom_user, $email_user, $telephone, $pwd_hash, $pwd_hash);

        if (mysqli_stmt_execute($stmt)) {
            $succes_inscription = true;
        } else {
            $erreur = "Erreur lors de l'inscription : " . mysqli_error($conn);
        }

        mysqli_stmt_close($stmt);
        mysqli_close($conn);
    }
}

// ─── TRAITEMENT DE LA CONNEXION ──────────────────────────────────
// Ce bloc s'exécute quand le client clique sur "Se connecter"
$erreur_connexion = "";
if (isset($_POST['submit_login'])) {
    $email_login = trim($_POST['email_login']);
    $pwd_login   = $_POST['mot_de_passe_login'];

    if (empty($email_login) || empty($pwd_login)) {
        $erreur_connexion = "Veuillez remplir tous les champs.";
    } else {
        $conn   = getDatabaseConnection();
        $sql    = "SELECT * FROM utilisateur WHERE email = ? LIMIT 1";
        $stmt   = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email_login);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);

        // password_verify compare le mot de passe saisi avec le hash en BDD
        if ($user && password_verify($pwd_login, $user['mot_de_passe'])) {
            session_start();
            $_SESSION['user_id']  = $user['id_utilisateur'];
            $_SESSION['user_nom'] = $user['nom'];
            header("Location: catalogue.php");
            exit;
        } else {
            $erreur_connexion = "Email ou mot de passe incorrect.";
        }

        mysqli_stmt_close($stmt);
        mysqli_close($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <!--
  Page d'authentification — Connexion & Inscription
  Même charte graphique que la page d'accueil
  Palette : Noir, Jaune, Bleu, Orange, Gris
  -->
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Magnong Store – Connexion / Inscription</title>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800;900&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet"/>

  <style>

    /* =====================================================
       VARIABLES CSS — même palette que accueil.html
       Je réutilise exactement les mêmes couleurs pour
       que toutes les pages du site soient cohérentes.
    ===================================================== */
    :root {
      --couleur-jaune:        #F5C400;
      --couleur-jaune-fonce:  #D4A900;
      --couleur-jaune-fondu:  rgba(245,196,0,0.10);

      --couleur-bleu:         #1A6EFF;
      --couleur-bleu-fonce:   #1258CC;
      --couleur-bleu-fondu:   rgba(26,110,255,0.10);

      --couleur-orange:       #FF6B1A;
      --couleur-orange-fondu: rgba(255,107,26,0.10);

      --couleur-fond:         #0B0C0F;
      --couleur-surface:      #13151A;
      --couleur-carte:        #1A1C23;
      --couleur-bordure:      #252830;
      --couleur-bordure-2:    #2E3140;

      --couleur-texte:        #FFFFFF;
      --couleur-texte-doux:   #B0B5C3;
      --couleur-texte-muted:  #606575;

      --couleur-succes:       #00C896;
      --couleur-erreur:       #FF4058;

      /* Dégradés réutilisables */
      --degrade-jaune:  linear-gradient(135deg, #F5C400, #D4A900);
      --degrade-bleu:   linear-gradient(135deg, #1A6EFF, #0A4FCC);
      --degrade-fond:   linear-gradient(135deg, #0B0C0F 0%, #111420 60%, #0d1128 100%);
      --degrade-carte:  linear-gradient(180deg, #1A1C23 0%, #13151A 100%);
    }

    * { margin:0; padding:0; box-sizing:border-box; }

    /* Corps : fond dégradé sombre, flex pour footer collé en bas */
    body {
      font-family:'Barlow', sans-serif;
      background: var(--degrade-fond);
      color: var(--couleur-texte);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* =====================================================
       EN-TÊTE
       Même style que accueil.html — effet verre dépoli
    ===================================================== */
    .entete {
      background: rgba(11,12,15,0.92);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border-bottom: 1px solid var(--couleur-bordure-2);
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 60px;
      height: 72px;
      flex-shrink: 0;
    }

    /* Zone logo */
    .zone-logo {
      display: flex;
      align-items: center;
      gap: 14px;
      text-decoration: none;
    }

    /* Emplacement réservé pour le logo */
    .emplacement-logo {
      width: 48px; height: 48px;
      border: 2px dashed var(--couleur-jaune);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      color: var(--couleur-jaune);
      font-size: 9px; font-weight: 700;
      text-align: center; line-height: 1.3;
      /* TODO : remplacer par <img src="image_projet/logo.png"/> */
    }

    /* Nom de la marque */
    .nom-marque {
      font-family: 'Barlow Condensed', sans-serif;
      font-weight: 900;
      font-size: 26px;
      letter-spacing: 3px;
      text-transform: uppercase;
      color: var(--couleur-texte);
    }
    .nom-marque span { color: var(--couleur-jaune); }

    /* Lien retour à l'accueil */
    .lien-retour {
      color: var(--couleur-texte-muted);
      text-decoration: none;
      font-size: 13px;
      font-weight: 500;
      letter-spacing: 0.5px;
      display: flex; align-items: center; gap: 6px;
      padding: 8px 16px;
      border: 1px solid var(--couleur-bordure-2);
      border-radius: 8px;
      transition: all 0.2s;
    }
    .lien-retour:hover {
      color: var(--couleur-jaune);
      border-color: rgba(245,196,0,0.3);
      background: var(--couleur-jaune-fondu);
    }

    /* =====================================================
       ZONE PRINCIPALE D'AUTHENTIFICATION
       Centrée verticalement et horizontalement
    ===================================================== */
    .zone-auth {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 50px 20px;
      position: relative;
      overflow: hidden;
    }

    /* Cercle décoratif en arrière-plan (même style que le héro) */
    .zone-auth::before {
      content: '';
      position: absolute;
      right: -100px; top: 50%;
      transform: translateY(-50%);
      width: 500px; height: 500px;
      border-radius: 50%;
      border: 60px solid rgba(26,110,255,0.05);
      pointer-events: none;
    }
    .zone-auth::after {
      content: '';
      position: absolute;
      left: -80px; bottom: 0;
      width: 340px; height: 340px;
      border-radius: 50%;
      border: 50px solid rgba(245,196,0,0.04);
      pointer-events: none;
    }

    /* Grille de points décorative */
    .grille-points {
      position: absolute;
      inset: 0;
      background-image: radial-gradient(circle, rgba(255,255,255,0.025) 1px, transparent 1px);
      background-size: 32px 32px;
      pointer-events: none;
    }

    /* Conteneur de la carte d'auth */
    .conteneur-auth {
      width: 100%;
      max-width: 500px;
      z-index: 1;
      animation: entree-auth 0.6s ease both;
    }
    @keyframes entree-auth {
      from { opacity:0; transform:translateY(20px); }
      to   { opacity:1; transform:translateY(0); }
    }

    /* =====================================================
       ONGLETS (CONNEXION / INSCRIPTION)
       Basculement entre les deux formulaires
    ===================================================== */
    .onglets {
      display: flex;
      background: var(--couleur-carte);
      border: 1px solid var(--couleur-bordure-2);
      border-bottom: none;
      border-radius: 12px 12px 0 0;
      overflow: hidden;
    }

    /* Bouton d'onglet */
    .bouton-onglet {
      flex: 1;
      padding: 16px;
      background: none;
      border: none;
      color: var(--couleur-texte-muted);
      font-family: 'Barlow Condensed', sans-serif;
      font-weight: 700;
      font-size: 15px;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      cursor: pointer;
      transition: all 0.25s;
    }

    /* Onglet actif : dégradé jaune */
    .bouton-onglet.actif {
      background: var(--degrade-jaune);
      color: var(--couleur-fond);
    }
    .bouton-onglet:not(.actif):hover {
      color: var(--couleur-jaune);
      background: var(--couleur-jaune-fondu);
    }

    /* =====================================================
       CARTE DU FORMULAIRE
       Fond dégradé sombre avec bordure lumineuse
    ===================================================== */
    .carte-formulaire {
      background: var(--degrade-carte);
      border: 1px solid var(--couleur-bordure-2);
      border-top: none;
      border-radius: 0 0 14px 14px;
      padding: 36px 40px 40px;
      /* Légère ombre pour donner de la profondeur */
      box-shadow: 0 24px 64px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,255,255,0.03);
    }

    /* Panneau de formulaire (caché par défaut, visible si .actif) */
    .panneau-formulaire { display: none; }
    .panneau-formulaire.actif {
      display: block;
      animation: glissement 0.3s ease;
    }
    @keyframes glissement {
      from { opacity:0; transform:translateY(8px); }
      to   { opacity:1; transform:translateY(0); }
    }

    /* ── En-tête du formulaire ── */
    .entete-formulaire { margin-bottom: 28px; }
    .entete-formulaire h2 {
      font-family: 'Barlow Condensed', sans-serif;
      font-weight: 900;
      font-size: 30px;
      letter-spacing: 1px;
      text-transform: uppercase;
      margin-bottom: 6px;
      /* Dégradé de texte jaune → blanc */
      background: linear-gradient(135deg, #fff 30%, var(--couleur-jaune));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    .entete-formulaire p {
      font-size: 13px;
      color: var(--couleur-texte-muted);
      line-height: 1.6;
    }

    /* ── Alertes (erreur / succès) ── */
    .alerte {
      border-radius: 8px;
      padding: 12px 16px;
      font-size: 13px;
      margin-bottom: 18px;
      display: flex; align-items: center; gap: 8px;
    }
    .alerte-erreur {
      background: rgba(255,64,88,0.08);
      border: 1px solid rgba(255,64,88,0.3);
      color: var(--couleur-erreur);
    }
    .alerte-succes {
      background: rgba(0,200,150,0.08);
      border: 1px solid rgba(0,200,150,0.3);
      color: var(--couleur-succes);
    }

    /* ── Groupes de champs ── */
    .groupe-champ { margin-bottom: 18px; }

    /* Deux champs côte à côte (prénom + nom) */
    .rangee-champs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
    }

    /* Étiquette de champ */
    .etiquette {
      display: block;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      color: var(--couleur-texte-muted);
      margin-bottom: 7px;
    }

    /* Conteneur du champ avec icône */
    .conteneur-champ { position: relative; }

    /* Icône à gauche du champ */
    .icone-champ {
      position: absolute;
      left: 14px; top: 50%;
      transform: translateY(-50%);
      font-size: 15px;
      pointer-events: none;
      opacity: 0.4;
    }

    /* Style commun pour tous les inputs */
    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="tel"] {
      width: 100%;
      background: rgba(11,12,15,0.8);
      border: 1.5px solid var(--couleur-bordure-2);
      border-radius: 8px;
      color: var(--couleur-texte);
      font-family: 'Barlow', sans-serif;
      font-size: 14px;
      padding: 12px 14px 12px 44px;
      outline: none;
      transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    }
    input:focus {
      border-color: var(--couleur-bleu);
      box-shadow: 0 0 0 3px var(--couleur-bleu-fondu);
      background: rgba(26,110,255,0.03);
    }
    input::placeholder { color: var(--couleur-texte-muted); }

    /* Bouton afficher/masquer mot de passe */
    .bouton-voir-pwd {
      position: absolute;
      right: 14px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none;
      color: var(--couleur-texte-muted);
      cursor: pointer; font-size: 16px;
      padding: 0; transition: color 0.2s;
    }
    .bouton-voir-pwd:hover { color: var(--couleur-jaune); }

    /* ── Indicateur de force du mot de passe ── */
    .force-mdp {
      margin-top: 8px;
      display: flex; gap: 4px;
    }
    .barre-force {
      flex: 1; height: 3px;
      background: var(--couleur-bordure-2);
      border-radius: 2px;
      transition: background 0.3s;
    }
    .barre-force.faible  { background: var(--couleur-erreur); }
    .barre-force.moyen   { background: var(--couleur-orange); }
    .barre-force.fort    { background: var(--couleur-succes); }
    .libelle-force {
      font-size: 11px;
      color: var(--couleur-texte-muted);
      margin-top: 5px;
    }

    /* ── Case "Se souvenir de moi" ── */
    .case-memoire {
      display: flex; align-items: flex-start;
      gap: 10px; margin-bottom: 18px;
    }
    .case-memoire input[type="checkbox"] {
      width: 16px; height: 16px; min-width: 16px;
      padding: 0; accent-color: var(--couleur-jaune);
      margin-top: 2px; cursor: pointer;
    }
    .case-memoire label {
      font-size: 12px; font-weight: 400;
      letter-spacing: 0; text-transform: none;
      color: var(--couleur-texte-muted);
      cursor: pointer; line-height: 1.5;
    }

    /* ── Lien mot de passe oublié ── */
    .lien-oublie {
      display: block; text-align: right;
      font-size: 12px; color: var(--couleur-bleu);
      text-decoration: none;
      margin-top: -10px; margin-bottom: 20px;
      transition: opacity 0.2s;
    }
    .lien-oublie:hover { opacity: 0.75; }

    /* ── Bouton de soumission ── */
    .bouton-soumettre {
      width: 100%;
      background: var(--degrade-jaune);
      color: var(--couleur-fond);
      border: none;
      border-radius: 8px;
      font-family: 'Barlow Condensed', sans-serif;
      font-weight: 800;
      font-size: 16px;
      letter-spacing: 2px;
      text-transform: uppercase;
      padding: 15px;
      cursor: pointer;
      transition: all 0.2s;
      margin-top: 6px;
      box-shadow: 0 4px 20px rgba(245,196,0,0.2);
    }
    .bouton-soumettre:hover {
      box-shadow: 0 8px 28px rgba(245,196,0,0.4);
      transform: translateY(-2px);
    }
    .bouton-soumettre:active { transform: translateY(0); }

    /* ── Note de bas de formulaire ── */
    .note-bas-formulaire {
      text-align: center;
      margin-top: 22px;
      font-size: 13px;
      color: var(--couleur-texte-muted);
    }
    .note-bas-formulaire a {
      color: var(--couleur-jaune);
      text-decoration: none;
      font-weight: 600; cursor: pointer;
    }
    .note-bas-formulaire a:hover { text-decoration: underline; }

    /* ── Séparateur "ou" ── */
    .separateur-ou {
      display: flex; align-items: center; gap: 12px;
      margin: 20px 0; color: var(--couleur-texte-muted);
      font-size: 12px; letter-spacing: 1px;
    }
    .separateur-ou::before,
    .separateur-ou::after {
      content: ''; flex: 1;
      height: 1px; background: var(--couleur-bordure-2);
    }

    /* =====================================================
       PIED DE PAGE
    ===================================================== */
    .pied-de-page {
      background: rgba(7,8,9,0.9);
      border-top: 1px solid var(--couleur-bordure);
      padding: 16px 60px;
      display: flex; justify-content: space-between; align-items: center;
      flex-shrink: 0;
    }
    .pied-de-page p { font-size: 12px; color: var(--couleur-texte-muted); }
    .pied-de-page p span { color: var(--couleur-jaune); }

    .liens-pied { display: flex; gap: 20px; }
    .liens-pied a {
      font-size: 12px; color: var(--couleur-texte-muted);
      text-decoration: none; transition: color 0.2s;
    }
    .liens-pied a:hover { color: var(--couleur-texte); }

    /* Lien discret vers l'espace admin — visible mais sobre */
    .lien-admin-discret {
      border-left: 1px solid var(--couleur-bordure-2);
      padding-left: 20px !important;
      color: rgba(245,196,0,0.45) !important;
      letter-spacing: 0.5px;
    }
    .lien-admin-discret:hover { color: var(--couleur-jaune) !important; }

    /* =====================================================
       RESPONSIVE
    ===================================================== */
    @media (max-width: 540px) {
      .carte-formulaire { padding: 28px 20px; }
      .rangee-champs    { grid-template-columns: 1fr; }
      .entete, .pied-de-page { padding-left: 20px; padding-right: 20px; }
    }

  </style>
</head>
<body>

<!-- ════════════════════════════════════════════
     EN-TÊTE
════════════════════════════════════════════ -->
<header class="entete">
  <a href="accueil.html" class="zone-logo">
   
    <div class="emplacement-logo"><img src="image_projet/logo.png"alt="mon logo"style="width:50px;height:48px"></div>
    <div class="nom-marque">Magnong<span> Store</span></div>
  </a>
  <a href="accueil.html" class="lien-retour">← Retour à l'accueil</a>
</header>

<!-- ════════════════════════════════════════════
     ZONE D'AUTHENTIFICATION
     Formulaires connexion + inscription
════════════════════════════════════════════ -->
<div class="zone-auth">
  <!-- Décoration arrière-plan -->
  <div class="grille-points"></div>

  <div class="conteneur-auth">

    <!-- ONGLETS : Connexion / Inscription -->
    <div class="onglets">
      <button class="bouton-onglet <?= (!isset($succes_inscription) && !isset($erreur)) || isset($erreur_connexion) ? 'actif' : '' ?>"
              onclick="basculerOnglet('connexion')">
        🔐 Connexion
      </button>
      <button class="bouton-onglet <?= isset($succes_inscription) || (isset($erreur) && !isset($erreur_connexion)) ? 'actif' : '' ?>"
              onclick="basculerOnglet('inscription')">
        ✨ Inscription
      </button>
    </div>

    <!-- CARTE DU FORMULAIRE -->
    <div class="carte-formulaire">

      <!-- ══════════════════════════════════════
           PANNEAU CONNEXION
      ══════════════════════════════════════ -->
      <div class="panneau-formulaire <?= (!isset($succes_inscription) && !isset($erreur)) || isset($erreur_connexion) ? 'actif' : '' ?>"
           id="panneau-connexion">

        <div class="entete-formulaire">
          <h2>Bon retour !</h2>
          <p>Connectez-vous pour accéder à vos commandes et votre compte client.</p>
        </div>

        <!-- Message d'erreur connexion -->
        <?php if (!empty($erreur_connexion)): ?>
          <div class="alerte alerte-erreur">❌ <?= htmlspecialchars($erreur_connexion) ?></div>
        <?php endif; ?>

        <form method="POST" action="">

          <!-- Email -->
          <div class="groupe-champ">
            <label class="etiquette" for="email_login">Adresse e-mail</label>
            <div class="conteneur-champ">
              <span class="icone-champ">✉️</span>
              <input type="email" id="email_login" name="email_login"
                     placeholder="exemple@email.com"
                     value="<?= htmlspecialchars($_POST['email_login'] ?? '') ?>"/>
            </div>
          </div>

          <!-- Mot de passe -->
          <div class="groupe-champ">
            <label class="etiquette" for="mot_de_passe_login">Mot de passe</label>
            <div class="conteneur-champ">
              <span class="icone-champ">🔒</span>
              <input type="password" id="mot_de_passe_login" name="mot_de_passe_login"
                     placeholder="Votre mot de passe"/>
              <button class="bouton-voir-pwd" type="button"
                      onclick="basculerVisibiliteMdp('mot_de_passe_login', this)">👁</button>
            </div>
          </div>

          <a href="#" class="lien-oublie">Mot de passe oublié ?</a>

          <!-- Case "Se souvenir de moi" -->
          <div class="case-memoire">
            <input type="checkbox" id="souvenir" name="remember"/>
            <label for="souvenir">Se souvenir de moi sur cet appareil</label>
          </div>

          <button type="submit" name="submit_login" class="bouton-soumettre">
            Se connecter →
          </button>

        </form>

        <div class="note-bas-formulaire">
          Pas encore de compte ?
          <a onclick="basculerOnglet('inscription')">Créer un compte</a>
        </div>

      </div><!-- fin panneau connexion -->

      <!-- ══════════════════════════════════════
           PANNEAU INSCRIPTION
      ══════════════════════════════════════ -->
      <div class="panneau-formulaire <?= (isset($succes_inscription) || (isset($erreur) && !isset($erreur_connexion))) ? 'actif' : '' ?>"
           id="panneau-inscription">

        <div class="entete-formulaire">
          <h2>Créer un compte</h2>
          <p>Rejoignez Magnong Store et commandez vos pneus en quelques clics.</p>
        </div>

        <!-- Messages PHP inscription -->
        <?php if (!empty($erreur) && !isset($erreur_connexion)): ?>
          <div class="alerte alerte-erreur">❌ <?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>
        <?php if (isset($succes_inscription)): ?>
          <div class="alerte alerte-succes">🎉 Compte créé ! Vous pouvez maintenant vous connecter.</div>
        <?php endif; ?>

        <form method="POST" action="">

          <!-- Prénom + Nom sur la même ligne -->
          <div class="groupe-champ">
            <div class="rangee-champs">
              <div>
                <label class="etiquette" for="prenom">Prénom</label>
                <div class="conteneur-champ">
                  <span class="icone-champ">👤</span>
                  <input type="text" id="prenom" name="prenom"
                         placeholder="Divine"
                         value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>"/>
                </div>
              </div>
              <div>
                <label class="etiquette" for="nom">Nom</label>
                <div class="conteneur-champ">
                  <span class="icone-champ">👤</span>
                  <input type="text" id="nom" name="nom"
                         placeholder="Makamte"
                         value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"/>
                </div>
              </div>
            </div>
          </div>

          <!-- Email -->
          <div class="groupe-champ">
            <label class="etiquette" for="email">Adresse e-mail</label>
            <div class="conteneur-champ">
              <span class="icone-champ">✉️</span>
              <input type="email" id="email" name="email"
                     placeholder="exemple@email.com"
                     value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"/>
            </div>
          </div>

          <!-- Téléphone -->
          <div class="groupe-champ">
            <label class="etiquette" for="tel">Téléphone</label>
            <div class="conteneur-champ">
              <span class="icone-champ">📱</span>
              <input type="tel" id="tel" name="tel"
                     placeholder="+237 6XX XXX XXX"
                     value="<?= htmlspecialchars($_POST['tel'] ?? '') ?>"/>
            </div>
          </div>

          <!-- Mot de passe avec indicateur de force -->
          <div class="groupe-champ">
            <label class="etiquette" for="mot_de_passe">Mot de passe</label>
            <div class="conteneur-champ">
              <span class="icone-champ">🔒</span>
              <input type="password" id="mot_de_passe" name="mot_de_passe"
                     placeholder="Minimum 8 caractères"
                     oninput="verifierForceMdp(this.value)"/>
              <button class="bouton-voir-pwd" type="button"
                      onclick="basculerVisibiliteMdp('mot_de_passe', this)">👁</button>
            </div>
            <!-- Barres d'indicateur de force -->
            <div class="force-mdp">
              <div class="barre-force" id="barre1"></div>
              <div class="barre-force" id="barre2"></div>
              <div class="barre-force" id="barre3"></div>
              <div class="barre-force" id="barre4"></div>
            </div>
            <div class="libelle-force" id="libelle-force">Entrez un mot de passe</div>
          </div>

          <!-- Confirmation mot de passe -->
          <div class="groupe-champ">
            <label class="etiquette" for="mot_de_passe_confirm">Confirmer le mot de passe</label>
            <div class="conteneur-champ">
              <span class="icone-champ">🔒</span>
              <input type="password" id="mot_de_passe_confirm" name="mot_de_passe_confirm"
                     placeholder="Répétez votre mot de passe"/>
              <button class="bouton-voir-pwd" type="button"
                      onclick="basculerVisibiliteMdp('mot_de_passe_confirm', this)">👁</button>
            </div>
          </div>

          <button type="submit" name="submit_register" class="bouton-soumettre">
            Créer mon compte →
          </button>

        </form>

        <div class="note-bas-formulaire">
          Déjà inscrit ?
          <a onclick="basculerOnglet('connexion')">Se connecter</a>
        </div>

      </div><!-- fin panneau inscription -->

    </div><!-- fin carte-formulaire -->
  </div><!-- fin conteneur-auth -->
</div><!-- fin zone-auth -->

<!-- ════════════════════════════════════════════
     PIED DE PAGE
════════════════════════════════════════════ -->
<footer class="pied-de-page">
  <p>© 2026 <span>Magnong Store</span>. Tous droits réservés.</p>
  <div class="liens-pied">
    <a href="#">Confidentialité</a>
    <a href="#">CGU</a>
    <a href="contact.html">Contact</a>
    <a href="admin_login.php" class="lien-admin-discret">🔐 Espace Admin</a>
  </div>
</footer>

<script>
  // ════════════════════════════════════════════════════
  // SCRIPTS JAVASCRIPT — MAKAMTE Divine, BTS GL
  // Gèrent le basculement d'onglets, la visibilité
  // du mot de passe et l'indicateur de force
  // ════════════════════════════════════════════════════

  // Bascule entre l'onglet connexion et inscription
  function basculerOnglet(onglet) {
    // Mise à jour des boutons d'onglets
    document.querySelectorAll('.bouton-onglet').forEach((btn, i) => {
      btn.classList.toggle('actif',
        (i === 0 && onglet === 'connexion') ||
        (i === 1 && onglet === 'inscription')
      );
    });
    // Affichage du bon panneau
    document.querySelectorAll('.panneau-formulaire').forEach(p => p.classList.remove('actif'));
    document.getElementById('panneau-' + onglet).classList.add('actif');
  }

  // Affiche ou masque le mot de passe (toggle 👁 / 🙈)
  function basculerVisibiliteMdp(idChamp, bouton) {
    const champ = document.getElementById(idChamp);
    if (champ.type === 'password') {
      champ.type = 'text';
      bouton.textContent = '🙈';
    } else {
      champ.type = 'password';
      bouton.textContent = '👁';
    }
  }

  // Vérifie la force du mot de passe et colorie les barres
  // J'ai appris les regex en cours d'algorithmique !
  function verifierForceMdp(valeur) {
    const barres  = ['barre1','barre2','barre3','barre4'];
    const libelle = document.getElementById('libelle-force');
    let score = 0;

    if (valeur.length >= 8)           score++; // Longueur suffisante
    if (/[A-Z]/.test(valeur))         score++; // Majuscule
    if (/[0-9]/.test(valeur))         score++; // Chiffre
    if (/[^A-Za-z0-9]/.test(valeur))  score++; // Caractère spécial

    const niveaux = ['', 'faible', 'moyen', 'moyen', 'fort'];
    const textes  = ['Entrez un mot de passe', 'Trop faible', 'Moyen', 'Correct', 'Fort ✓'];
    const couleurs = ['', '#FF4058', '#FF6B1A', '#FF6B1A', '#00C896'];

    barres.forEach((id, i) => {
      const el = document.getElementById(id);
      el.className = 'barre-force';
      if (i < score) el.classList.add(niveaux[score]);
    });

    libelle.textContent = textes[score];
    libelle.style.color = couleurs[score] || '#606575';
  }
</script>
</body>
</html>