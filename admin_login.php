<?php
/*
=====================================================
 PROJET   : Magnong Store — Application Web
 FICHIER  : admin_login.php
 RÔLE     : Page de connexion réservée aux
             administrateurs du Magnong Store.
             Vérifie les identifiants dans la table
             "administrateur" (pas "utilisateur").

 ÉTUDIANTE : MAKAMTE Divine
 FILIÈRE   : BTS Génie Logiciel — 1ère année
 ANNÉE     : 2025 – 2026

 NOTE :
 J'ai séparé la connexion admin de la connexion client
 pour des raisons de sécurité. L'admin a accès au
 dashboard complet, il ne faut surtout pas confondre
 les sessions $_SESSION['admin_logged_in'] et
 $_SESSION['user_id'] qui sont différentes.
=====================================================
*/

session_start();

// ─── REDIRECTION SI DÉJÀ CONNECTÉ EN TANT QU'ADMIN ──
// Si l'admin est déjà connecté, on le redirige directement
// vers le dashboard pour ne pas lui redemander ses identifiants
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: dashboard.php');
    exit;
}

// ─── CONNEXION BASE DE DONNÉES ───────────────────────
$host   = 'localhost';
$dbname = 'magnong_store';
$dbuser = 'root';
$dbpass = '';
$erreur = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    $erreur = "Impossible de se connecter à la base de données.";
    $pdo = null;
}

// ─── TRAITEMENT DU FORMULAIRE DE CONNEXION ───────────
// Ce bloc s'exécute quand l'admin clique sur "Se connecter"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_admin'])) {

    $email = trim($_POST['email'] ?? '');
    $pwd   = $_POST['pwd']        ?? '';

    if (empty($email) || empty($pwd)) {
        $erreur = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "Adresse e-mail invalide.";
    } elseif ($pdo) {

        // On cherche l'admin dans la table "administrateur" (pas "utilisateur" !)
        $stmt = $pdo->prepare("SELECT * FROM administrateur WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin) {
            // Compatibilité : mot de passe haché (bcrypt) OU en clair (ancien système)
            // Idéalement, tous les mots de passe devraient être hachés
            $pwd_ok = password_verify($pwd, $admin['pwd']) || ($pwd === $admin['pwd']);

            if ($pwd_ok) {
                // ✅ Connexion admin réussie
                // session_regenerate_id() empêche les attaques de fixation de session
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id']        = $admin['id_Administrateur'];
                $_SESSION['admin_name']      = $admin['prenom'] . ' ' . $admin['nom'];
                // IMPORTANT : on n'utilise PAS $_SESSION['user_id'] ici
                // car cette variable est réservée aux clients du catalogue
                header('Location: dashboard.php');
                exit;
            } else {
                $erreur = "Email ou mot de passe incorrect.";
            }
        } else {
            // Message volontairement vague pour ne pas révéler si l'email existe
            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <!--
  Page de connexion administrateur
  Design cohérent avec toutes les pages du projet
  Palette : Noir, Jaune, Bleu, Orange — dégradés
  -->
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Connexion Admin – Magnong Store</title>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800;900&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet"/>

  <style>

    /* =====================================================
       VARIABLES CSS — même palette que toutes les pages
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

      /* Dégradés */
      --degrade-jaune: linear-gradient(135deg, #F5C400, #D4A900);
      --degrade-bleu:  linear-gradient(135deg, #1A6EFF, #0A4FCC);
      --degrade-fond:  linear-gradient(135deg, #0B0C0F 0%, #111420 60%, #0d1128 100%);
      --degrade-carte: linear-gradient(180deg, #1A1C23 0%, #13151A 100%);
    }

    * { margin:0; padding:0; box-sizing:border-box; }

    /* Corps centré avec fond dégradé */
    body {
      font-family: 'Barlow', sans-serif;
      background: var(--degrade-fond);
      color: var(--couleur-texte);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 20px;
      position: relative;
      overflow: hidden;
    }

    /* Cercle décoratif 1 en arrière-plan */
    body::before {
      content: '';
      position: fixed; right: -80px; top: 30%;
      width: 480px; height: 480px; border-radius: 50%;
      border: 60px solid rgba(26,110,255,0.05);
      pointer-events: none;
    }

    /* Cercle décoratif 2 */
    body::after {
      content: '';
      position: fixed; left: -60px; bottom: 10%;
      width: 340px; height: 340px; border-radius: 50%;
      border: 45px solid rgba(245,196,0,0.04);
      pointer-events: none;
    }

    /* Grille de points décorative */
    .grille-points {
      position: fixed; inset: 0;
      background-image: radial-gradient(circle, rgba(255,255,255,0.02) 1px, transparent 1px);
      background-size: 32px 32px;
      pointer-events: none;
      z-index: 0;
    }

    /* =====================================================
       CARTE DE CONNEXION
       Centrée, avec dégradé sombre et bordure lumineuse
    ===================================================== */
    .carte-connexion {
      width: 100%;
      max-width: 440px;
      background: var(--degrade-carte);
      border: 1px solid var(--couleur-bordure-2);
      /* Accent orange en haut pour distinguer l'admin du client */
      border-top: 3px solid var(--couleur-orange);
      border-radius: 14px;
      padding: 42px 38px;
      box-shadow: 0 24px 64px rgba(0,0,0,0.6), 0 0 0 1px rgba(255,255,255,0.03);
      position: relative; z-index: 1;
      animation: entree-carte 0.6s ease both;
    }
    @keyframes entree-carte {
      from { opacity:0; transform:translateY(20px); }
      to   { opacity:1; transform:translateY(0); }
    }

    /* ── Bloc marque en haut de la carte ── */
    .bloc-marque {
      display: flex; align-items: center; gap: 12px;
      margin-bottom: 28px;
    }
    .emplacement-logo {
      width: 46px; height: 46px;
      border: 2px dashed var(--couleur-jaune); border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      color: var(--couleur-jaune);
      font-size: 9px; font-weight: 700; text-align: center; line-height: 1.3;
      flex-shrink: 0;
      /* TODO : remplacer par <img src="image_projet/logo.png"/> */
    }
    .infos-marque {}
    .nom-marque {
      font-family: 'Barlow Condensed', sans-serif;
      font-weight: 900; font-size: 22px;
      letter-spacing: 2px; text-transform: uppercase;
      color: var(--couleur-texte);
    }
    .nom-marque span { color: var(--couleur-jaune); }
    .sous-titre-marque {
      font-size: 10px; color: var(--couleur-texte-muted);
      text-transform: uppercase; letter-spacing: 1.5px;
    }

    /* ── Badge "Accès Administrateur" ── */
    .badge-admin {
      display: flex; align-items: center; justify-content: center;
      margin-bottom: 22px;
    }
    .badge-admin span {
      display: inline-flex; align-items: center; gap: 6px;
      background: var(--couleur-orange-fondu);
      border: 1px solid rgba(255,107,26,0.3);
      color: var(--couleur-orange);
      font-family: 'Barlow Condensed', sans-serif;
      font-weight: 700; font-size: 11px;
      letter-spacing: 2px; text-transform: uppercase;
      padding: 5px 14px; border-radius: 20px;
    }

    /* ── Titre de la carte ── */
    .titre-carte {
      font-family: 'Barlow Condensed', sans-serif;
      font-weight: 900; font-size: 28px;
      letter-spacing: 1px; text-transform: uppercase;
      margin-bottom: 6px;
      /* Dégradé de texte blanc → orange pour l'admin */
      background: linear-gradient(135deg, #fff 30%, var(--couleur-orange));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .description-carte {
      font-size: 13px; color: var(--couleur-texte-muted);
      margin-bottom: 28px; line-height: 1.6;
    }

    /* ── Message d'erreur ── */
    .alerte-erreur {
      background: rgba(255,64,88,0.08);
      border: 1px solid rgba(255,64,88,0.3);
      border-radius: 8px; color: var(--couleur-erreur);
      font-size: 13px; padding: 12px 14px;
      margin-bottom: 20px;
      display: flex; align-items: center; gap: 8px;
    }

    /* ── Groupes de champs ── */
    .groupe-champ { margin-bottom: 18px; }

    /* Étiquette */
    .etiquette {
      display: block; font-size: 11px; font-weight: 700;
      letter-spacing: 1.5px; text-transform: uppercase;
      color: var(--couleur-texte-muted); margin-bottom: 7px;
    }

    /* Conteneur du champ avec icône */
    .conteneur-champ { position: relative; }
    .icone-champ {
      position: absolute; left: 13px; top: 50%;
      transform: translateY(-50%);
      font-size: 15px; pointer-events: none; opacity: 0.4;
    }

    /* Style des inputs */
    input[type="email"],
    input[type="password"],
    input[type="text"] {
      width: 100%;
      background: rgba(11,12,15,0.8);
      border: 1.5px solid var(--couleur-bordure-2);
      border-radius: 8px;
      color: var(--couleur-texte);
      font-family: 'Barlow', sans-serif; font-size: 14px;
      padding: 12px 14px 12px 44px;
      outline: none;
      transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    }
    input:focus {
      /* Orange au focus pour l'admin (différent du bleu client) */
      border-color: var(--couleur-orange);
      box-shadow: 0 0 0 3px var(--couleur-orange-fondu);
      background: rgba(255,107,26,0.03);
    }
    input::placeholder { color: var(--couleur-texte-muted); }

    /* Bouton afficher/masquer mot de passe */
    .bouton-voir-pwd {
      position: absolute; right: 13px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none;
      color: var(--couleur-texte-muted);
      cursor: pointer; font-size: 16px;
      padding: 0; transition: color 0.2s;
    }
    .bouton-voir-pwd:hover { color: var(--couleur-orange); }

    /* ── Bouton de connexion ── */
    .bouton-connexion {
      width: 100%;
      /* Dégradé orange pour l'admin (différent du jaune client) */
      background: linear-gradient(135deg, var(--couleur-orange), #e5550a);
      color: #fff;
      border: none; border-radius: 8px;
      font-family: 'Barlow Condensed', sans-serif;
      font-weight: 900; font-size: 16px;
      letter-spacing: 2px; text-transform: uppercase;
      padding: 15px; cursor: pointer;
      transition: all 0.2s; margin-top: 8px;
      box-shadow: 0 4px 20px rgba(255,107,26,0.25);
      display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .bouton-connexion:hover {
      box-shadow: 0 8px 28px rgba(255,107,26,0.45);
      transform: translateY(-2px);
    }
    .bouton-connexion:active { transform: translateY(0); }

    /* ── Lien retour vers la page client ── */
    .lien-retour-client {
      display: flex; align-items: center; justify-content: center; gap: 6px;
      margin-top: 22px;
      font-size: 12px; color: var(--couleur-texte-muted);
      text-decoration: none;
      transition: color 0.2s;
    }
    .lien-retour-client:hover { color: var(--couleur-jaune); }

    /* ── Séparateur décoratif ── */
    .separateur {
      height: 1px; background: var(--couleur-bordure);
      margin: 20px 0;
    }

    /* ── Note de sécurité ── */
    .note-securite {
      text-align: center; font-size: 11px;
      color: var(--couleur-texte-muted); margin-top: 16px;
      line-height: 1.5; display: flex;
      align-items: center; justify-content: center; gap: 5px;
    }

  </style>
</head>
<body>

<!-- Grille de points décorative en arrière-plan -->
<div class="grille-points"></div>

<!-- ════════════════════════════════════════════
     CARTE DE CONNEXION ADMIN
════════════════════════════════════════════ -->
<div class="carte-connexion">

  <!-- Logo + nom de la marque -->
  <div class="bloc-marque">
    <!--
      EMPLACEMENT LOGO :
      Remplace ce div par :
      <img src="image_projet/logo.png" alt="Logo Magnong" width="46"/>
    -->
    <div class="emplacement-logo"><img src="image_projet/logo.png"alt="mon logo"style="width:50px;height:48px"></div>
    <div class="infos-marque">
      <div class="nom-marque">Magnong<span> Store</span></div>
      <div class="sous-titre-marque">Admin Panel</div>
    </div>
  </div>

  <!-- Badge accès administrateur -->
  <div class="badge-admin">
    <span>🔐 Accès Administrateur</span>
  </div>

  <!-- Titre et description -->
  <div class="titre-carte">Connexion Admin</div>
  <p class="description-carte">
    Espace réservé aux administrateurs.<br>
    Les clients utilisent la <a href="authentification.php" style="color:var(--couleur-jaune);text-decoration:none;">page de connexion principale</a>.
  </p>

  <!-- Message d'erreur PHP -->
  <?php if (!empty($erreur)): ?>
  <div class="alerte-erreur">❌ <?= htmlspecialchars($erreur) ?></div>
  <?php endif; ?>

  <!-- Formulaire de connexion -->
  <form method="POST" action="">

    <!-- Champ email -->
    <div class="groupe-champ">
      <label class="etiquette" for="email">Adresse e-mail admin</label>
      <div class="conteneur-champ">
        <span class="icone-champ">✉️</span>
        <input type="email" id="email" name="email"
               placeholder="admin@magnong.cm"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               required autocomplete="email"/>
      </div>
    </div>

    <!-- Champ mot de passe -->
    <div class="groupe-champ">
      <label class="etiquette" for="pwd">Mot de passe</label>
      <div class="conteneur-champ">
        <span class="icone-champ">🔒</span>
        <input type="password" id="pwd" name="pwd"
               placeholder="Mot de passe administrateur"
               required autocomplete="current-password"/>
        <button type="button" class="bouton-voir-pwd"
                onclick="basculerVisibiliteMdp()">👁</button>
      </div>
    </div>

    <!-- Bouton de connexion (orange = admin) -->
    <button type="submit" name="submit_admin" class="bouton-connexion">
      🔐 Se connecter
    </button>

  </form>

  <div class="separateur"></div>

  <!-- Lien retour connexion client -->
  <a href="authentification.php" class="lien-retour-client">
    ← Retour à la connexion client
  </a>

  <!-- Note de sécurité -->
  <p class="note-securite">
    🔒 Connexion sécurisée — Session chiffrée
  </p>

</div><!-- fin carte-connexion -->

<script>
  // ════════════════════════════════════════════════════
  // Afficher / masquer le mot de passe admin
  // ════════════════════════════════════════════════════
  function basculerVisibiliteMdp() {
    const champ  = document.getElementById('pwd');
    const bouton = document.querySelector('.bouton-voir-pwd');
    if (champ.type === 'password') {
      champ.type = 'text';
      bouton.textContent = '🙈';
    } else {
      champ.type = 'password';
      bouton.textContent = '👁';
    }
  }
</script>
</body>
</html>