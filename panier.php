<?php
/*
=====================================================
 PROJET   : Magnong Store — Application Web
 FICHIER  : panier.php
 RÔLE     : Page panier — affiche les articles
             sélectionnés par le client, permet de
             choisir le mode de paiement et d'envoyer
             la commande en base de données.

 ÉTUDIANTE : MAKAMTE Divine
 FILIÈRE   : BTS Génie Logiciel — 1ère année
 ANNÉE     : 2025 – 2026

 NOTE :
 Le panier est lu depuis localStorage (côté JS).
 Quand le client confirme, on envoie les données
 au PHP via fetch() en JSON, qui les insère dans
 les tables commande, detail_commande et paiement.
=====================================================
*/

session_start();

// ─── VÉRIFICATION SESSION CLIENT ────────────────
if (!isset($_SESSION['user_id'])) {
    header('Location: authentification.php');
    exit;
}

// ─── CONNEXION BASE DE DONNÉES ───────────────────
$host = 'localhost'; $dbname = 'magnong_store'; $dbuser = 'root'; $dbpass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("<p style='color:red;padding:40px'>Erreur BDD : " . htmlspecialchars($e->getMessage()) . "</p>");
}

// ─── TRAITEMENT DE LA COMMANDE (appelé via fetch JS) ────────────
// Ce bloc s'exécute quand le client clique sur "Confirmer la commande"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'passer_commande') {

    header('Content-Type: application/json');

    $panier_json   = $_POST['panier']        ?? '';
    $mode_paiement = $_POST['mode_paiement'] ?? '';
    $panier        = json_decode($panier_json, true);

    // Validation : panier non vide
    if (empty($panier)) {
        echo json_encode(['ok' => false, 'msg' => 'Panier vide.']);
        exit;
    }

    // Validation : mode de paiement autorisé
    $modes_autorises = ['mobile_money', 'carte_bancaire', 'paiement_livraison'];
    if (!in_array($mode_paiement, $modes_autorises)) {
        echo json_encode(['ok' => false, 'msg' => 'Veuillez choisir un mode de paiement.']);
        exit;
    }

    try {
        // Transaction SQL : toutes les insertions doivent réussir ou aucune
        $pdo->beginTransaction();

        // 1. Insérer la commande avec statut "en_attente"
        $stmt = $pdo->prepare("INSERT INTO commande (date_commande, statut, id_utilisateur) VALUES (CURDATE(), 'en_attente', ?)");
        $stmt->execute([$_SESSION['user_id']]);
        $id_commande = $pdo->lastInsertId();

        // 2. Insérer chaque article dans detail_commande
        $stmt_detail    = $pdo->prepare("INSERT INTO detail_commande (id_commande, id_produit, qnt, prix) VALUES (?, ?, ?, ?)");
        $total_commande = 0;

        foreach ($panier as $item) {
            $id_produit = (int)$item['id'];
            $qte        = (int)$item['qte'];
            $prix       = (float)$item['prix'];

            if ($id_produit <= 0 || $qte <= 0) continue;

            // Vérifier le stock disponible
            $check = $pdo->prepare("SELECT stock FROM produit WHERE id_produit = ?");
            $check->execute([$id_produit]);
            $produit = $check->fetch();

            if (!$produit) {
                $pdo->rollBack();
                echo json_encode(['ok' => false, 'msg' => "Produit introuvable (id=$id_produit)."]);
                exit;
            }
            if ($produit['stock'] < $qte) {
                $pdo->rollBack();
                echo json_encode(['ok' => false, 'msg' => "Stock insuffisant pour le produit id=$id_produit."]);
                exit;
            }

            $stmt_detail->execute([$id_commande, $id_produit, $qte, $prix]);
            $total_commande += $prix * $qte;

            // Déduire la quantité du stock
            $pdo->prepare("UPDATE produit SET stock = stock - ? WHERE id_produit = ?")->execute([$qte, $id_produit]);
        }

        // 3. Enregistrer le paiement dans la table paiement
        $stmt_paiement = $pdo->prepare("INSERT INTO paiement (methode, montant, date_paiement, id_commande) VALUES (?, ?, CURDATE(), ?)");
        $stmt_paiement->execute([$mode_paiement, $total_commande, $id_commande]);

        $pdo->commit();
        echo json_encode(['ok' => true, 'id_commande' => $id_commande, 'msg' => 'Commande enregistrée avec succès !']);

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'msg' => 'Erreur BDD : ' . $e->getMessage()]);
    }
    exit;
}

$nom_client = $_SESSION['user_nom'] ?? 'Client';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Mon Panier – Magnong Store</title>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800;900&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    /* ── Même palette CSS que toutes les pages ── */
    :root {
      --couleur-jaune:#F5C400; --couleur-jaune-fonce:#D4A900; --couleur-jaune-fondu:rgba(245,196,0,0.10);
      --couleur-bleu:#1A6EFF;  --couleur-bleu-fonce:#1258CC;  --couleur-bleu-fondu:rgba(26,110,255,0.10);
      --couleur-orange:#FF6B1A; --couleur-orange-fondu:rgba(255,107,26,0.10);
      --couleur-fond:#0B0C0F;  --couleur-surface:#13151A; --couleur-carte:#1A1C23;
      --couleur-bordure:#252830; --couleur-bordure-2:#2E3140;
      --couleur-texte:#FFFFFF; --couleur-texte-doux:#B0B5C3; --couleur-texte-muted:#606575;
      --couleur-succes:#00C896; --couleur-erreur:#FF4058;
      --degrade-jaune:linear-gradient(135deg,#F5C400,#D4A900);
      --degrade-bleu:linear-gradient(135deg,#1A6EFF,#0A4FCC);
      --degrade-fond:linear-gradient(135deg,#0B0C0F 0%,#111420 60%,#0d1128 100%);
    }
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Barlow',sans-serif;background:var(--degrade-fond);color:var(--couleur-texte);min-height:100vh;display:flex;flex-direction:column;}

    /* ── ENTÊTE ── */
    .entete{background:rgba(11,12,15,0.95);backdrop-filter:blur(14px);border-bottom:1px solid var(--couleur-bordure-2);padding:0 60px;height:72px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
    .zone-logo{display:flex;align-items:center;gap:14px;text-decoration:none;}
    .emplacement-logo{width:44px;height:44px;border:2px dashed var(--couleur-jaune);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--couleur-jaune);font-size:9px;font-weight:700;text-align:center;line-height:1.3;}
    .nom-marque{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:24px;letter-spacing:3px;text-transform:uppercase;color:var(--couleur-texte);}
    .nom-marque span{color:var(--couleur-jaune);}
    .actions-entete{display:flex;align-items:center;gap:14px;}
    .infos-utilisateur{display:flex;align-items:center;gap:10px;font-size:13px;color:var(--couleur-texte-muted);}
    .avatar-utilisateur{width:34px;height:34px;background:var(--degrade-jaune);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--couleur-fond);font-weight:900;font-size:14px;}
    .lien-retour{color:var(--couleur-texte-doux);text-decoration:none;font-size:13px;font-weight:500;padding:8px 16px;border:1px solid var(--couleur-bordure-2);border-radius:8px;display:flex;align-items:center;gap:6px;transition:all 0.2s;}
    .lien-retour:hover{border-color:var(--couleur-jaune);color:var(--couleur-jaune);}
    .lien-deconnexion{color:var(--couleur-texte-muted);font-size:12px;text-decoration:none;display:flex;align-items:center;gap:5px;padding:8px 12px;border-radius:6px;border:1px solid var(--couleur-bordure);transition:all 0.2s;}
    .lien-deconnexion:hover{color:var(--couleur-erreur);border-color:rgba(255,64,88,0.3);}

    /* ── BANNIÈRE PANIER ── */
    .banniere-panier{background:linear-gradient(135deg,#0B0C0F 0%,#0d1128 100%);border-bottom:1px solid var(--couleur-bordure);padding:40px 60px 36px;position:relative;overflow:hidden;}
    .banniere-panier::before{content:'';position:absolute;right:-40px;top:50%;transform:translateY(-50%);width:360px;height:360px;border-radius:50%;border:50px solid rgba(26,110,255,0.05);pointer-events:none;}
    .grille-points{position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,0.025) 1px,transparent 1px);background-size:32px 32px;pointer-events:none;}
    .contenu-banniere{position:relative;z-index:1;}
    .titre-panier{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:46px;text-transform:uppercase;letter-spacing:2px;line-height:1;margin-bottom:8px;}
    .titre-panier .accent-jaune{color:var(--couleur-jaune);}
    .sous-titre-panier{font-size:13px;color:var(--couleur-texte-muted);}

    /* ── CONTENU PRINCIPAL : grille 2 colonnes ── */
    .zone-principale{flex:1;display:grid;grid-template-columns:1fr 380px;gap:30px;padding:40px 60px;align-items:start;}

    /* ── LISTE DES ARTICLES ── */
    .section-articles h2{font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:20px;text-transform:uppercase;letter-spacing:1px;margin-bottom:20px;display:flex;align-items:center;gap:10px;}
    .section-articles h2 span{color:var(--couleur-texte-muted);font-size:14px;font-weight:400;}

    /* Panier vide */
    .panier-vide{background:var(--couleur-carte);border:1px solid var(--couleur-bordure);border-radius:12px;padding:60px 30px;text-align:center;display:none;}
    .panier-vide.visible{display:block;}
    .panier-vide .grande-icone{font-size:56px;margin-bottom:16px;}
    .panier-vide h3{font-family:'Barlow Condensed',sans-serif;font-size:24px;margin-bottom:8px;color:var(--couleur-texte);}
    .panier-vide p{font-size:13px;color:var(--couleur-texte-muted);margin-bottom:20px;}
    .bouton-aller-catalogue{display:inline-flex;align-items:center;gap:8px;background:var(--degrade-jaune);color:var(--couleur-fond);text-decoration:none;padding:12px 28px;border-radius:8px;font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:14px;letter-spacing:1px;text-transform:uppercase;transition:all 0.2s;}
    .bouton-aller-catalogue:hover{box-shadow:0 6px 20px rgba(245,196,0,0.4);transform:translateY(-1px);}

    /* Liste des articles du panier */
    .liste-articles{display:flex;flex-direction:column;gap:12px;}

    /* Un article du panier */
    .article-panier{background:var(--couleur-carte);border:1px solid var(--couleur-bordure);border-radius:12px;padding:18px;display:flex;align-items:center;gap:16px;transition:border-color 0.2s;animation:entree-article 0.3s ease both;}
    @keyframes entree-article{from{opacity:0;transform:translateX(-10px)}to{opacity:1;transform:translateX(0)}}
    .article-panier:hover{border-color:var(--couleur-bordure-2);}
    .icone-article{font-size:32px;width:54px;height:54px;background:linear-gradient(135deg,#1a1c23,#0d0f14);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:1px solid var(--couleur-bordure);}
    .infos-article{flex:1;}
    .nom-article{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:17px;margin-bottom:3px;}
    .prix-unitaire-article{font-size:12px;color:var(--couleur-texte-muted);}
    .sous-total-article{font-size:14px;color:var(--couleur-jaune);font-weight:700;margin-top:4px;}
    .controles-quantite{display:flex;align-items:center;gap:10px;}
    .bouton-qte{width:28px;height:28px;background:var(--couleur-surface);border:1px solid var(--couleur-bordure-2);border-radius:6px;color:var(--couleur-texte);font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.2s;}
    .bouton-qte:hover{background:var(--couleur-jaune);border-color:var(--couleur-jaune);color:var(--couleur-fond);}
    .valeur-qte{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:16px;min-width:28px;text-align:center;}
    .bouton-retirer{background:none;border:none;color:var(--couleur-texte-muted);font-size:18px;cursor:pointer;padding:6px;border-radius:6px;transition:all 0.2s;}
    .bouton-retirer:hover{color:var(--couleur-erreur);background:rgba(255,64,88,0.08);}

    /* Barre d'action (vider le panier) */
    .barre-action{display:flex;justify-content:flex-end;margin-top:14px;}
    .bouton-vider-panier{background:transparent;color:var(--couleur-texte-muted);border:1px solid var(--couleur-bordure-2);border-radius:7px;font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:12px;letter-spacing:1px;text-transform:uppercase;padding:8px 18px;cursor:pointer;transition:all 0.2s;}
    .bouton-vider-panier:hover{border-color:var(--couleur-erreur);color:var(--couleur-erreur);}

    /* ── RÉSUMÉ + PAIEMENT (colonne droite) ── */
    .section-resume{display:flex;flex-direction:column;gap:16px;position:sticky;top:90px;}

    /* Carte résumé de la commande */
    .carte-resume{background:linear-gradient(180deg,#1A1C23 0%,#13151A 100%);border:1px solid var(--couleur-bordure-2);border-radius:14px;padding:24px;box-shadow:0 16px 48px rgba(0,0,0,0.4);}

    .titre-resume{font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:18px;text-transform:uppercase;letter-spacing:1px;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--couleur-bordure);}

    /* Ligne de sous-total */
    .ligne-sous-total{display:flex;justify-content:space-between;font-size:13px;color:var(--couleur-texte-muted);padding:6px 0;}
    .ligne-sous-total.total-final{border-top:1px solid var(--couleur-bordure);margin-top:10px;padding-top:14px;}
    .ligne-sous-total.total-final .libelle{font-family:'Barlow Condensed',sans-serif;font-size:16px;font-weight:700;color:var(--couleur-texte);text-transform:uppercase;letter-spacing:1px;}
    .ligne-sous-total.total-final .montant{font-family:'Barlow Condensed',sans-serif;font-size:28px;font-weight:900;color:var(--couleur-jaune);}

    /* ── MODE DE PAIEMENT ── */
    .titre-paiement{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:12px;letter-spacing:2px;text-transform:uppercase;color:var(--couleur-texte-muted);margin:18px 0 10px;display:flex;align-items:center;gap:6px;}

    /* Options de paiement */
    .options-paiement{display:flex;flex-direction:column;gap:8px;margin-bottom:16px;}
    .option-paiement{position:relative;}
    .option-paiement input[type="radio"]{position:absolute;opacity:0;width:0;height:0;}
    .option-paiement label{display:flex;align-items:center;gap:12px;padding:13px 16px;border:1.5px solid var(--couleur-bordure-2);border-radius:10px;cursor:pointer;transition:all 0.2s;background:rgba(11,12,15,0.5);}
    .option-paiement label:hover{border-color:var(--couleur-jaune);}
    .option-paiement input[type="radio"]:checked + label{border-color:var(--couleur-jaune);background:var(--couleur-jaune-fondu);}
    .icone-paiement{font-size:20px;width:36px;text-align:center;}
    .texte-paiement{flex:1;}
    .nom-paiement{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:14px;letter-spacing:0.5px;color:var(--couleur-texte);}
    .desc-paiement{font-size:11px;color:var(--couleur-texte-muted);margin-top:2px;}
    .coche-paiement{width:18px;height:18px;border:2px solid var(--couleur-bordure-2);border-radius:50%;margin-left:auto;transition:all 0.2s;display:flex;align-items:center;justify-content:center;}
    .option-paiement input[type="radio"]:checked + label .coche-paiement{background:var(--couleur-jaune);border-color:var(--couleur-jaune);color:var(--couleur-fond);font-size:10px;}
    .option-paiement input[type="radio"]:checked + label .coche-paiement::after{content:'✓';font-weight:900;}

    /* Message d'erreur si aucun paiement sélectionné */
    .erreur-paiement{font-size:12px;color:var(--couleur-erreur);margin-bottom:10px;display:none;align-items:center;gap:5px;}
    .erreur-paiement.visible{display:flex;}

    /* Bouton confirmer la commande */
    .bouton-confirmer{width:100%;background:var(--degrade-jaune);color:var(--couleur-fond);border:none;border-radius:10px;font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:16px;letter-spacing:2px;text-transform:uppercase;padding:16px;cursor:pointer;transition:all 0.2s;box-shadow:0 4px 20px rgba(245,196,0,0.25);display:flex;align-items:center;justify-content:center;gap:8px;}
    .bouton-confirmer:hover{box-shadow:0 8px 30px rgba(245,196,0,0.45);transform:translateY(-2px);}
    .bouton-confirmer:disabled{background:var(--couleur-bordure-2);color:var(--couleur-texte-muted);cursor:not-allowed;transform:none;box-shadow:none;}

    /* Note sécurité sous le bouton */
    .note-securite{text-align:center;font-size:11px;color:var(--couleur-texte-muted);margin-top:12px;line-height:1.5;}

    /* ── MODAL SUCCÈS ── */
    .fond-modal-succes{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.8);backdrop-filter:blur(6px);z-index:400;align-items:center;justify-content:center;}
    .fond-modal-succes.visible{display:flex;}
    .modal-succes{background:linear-gradient(180deg,#1A1C23 0%,#13151A 100%);border:1px solid rgba(0,200,150,0.3);border-top:3px solid var(--couleur-succes);border-radius:16px;padding:40px;max-width:440px;width:90%;text-align:center;animation:pop-modal 0.3s ease;}
    @keyframes pop-modal{from{opacity:0;transform:scale(0.9)}to{opacity:1;transform:scale(1)}}
    .icone-succes{font-size:56px;margin-bottom:16px;}
    .modal-succes h3{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:26px;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;color:var(--couleur-succes);}
    .modal-succes p{font-size:13px;color:var(--couleur-texte-doux);line-height:1.6;margin-bottom:6px;}
    .numero-commande{font-family:'Barlow Condensed',sans-serif;font-size:22px;font-weight:800;color:var(--couleur-jaune);margin:12px 0;}
    .boutons-modal-succes{display:flex;gap:12px;margin-top:24px;justify-content:center;}
    .bouton-continuer{background:var(--degrade-jaune);color:var(--couleur-fond);text-decoration:none;padding:12px 28px;border-radius:8px;font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:14px;letter-spacing:1px;text-transform:uppercase;transition:all 0.2s;}
    .bouton-continuer:hover{box-shadow:0 6px 20px rgba(245,196,0,0.4);}

    /* ── TOAST ── */
    .toast-notification{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(20px);padding:12px 24px;border-radius:8px;font-size:13px;font-weight:600;opacity:0;transition:all 0.3s;z-index:300;white-space:nowrap;pointer-events:none;}
    .toast-notification.visible{opacity:1;transform:translateX(-50%) translateY(0);}
    .toast-notification.succes{background:var(--couleur-succes);color:#fff;}
    .toast-notification.erreur{background:var(--couleur-erreur);color:#fff;}
    .toast-notification.info{background:var(--couleur-bleu);color:#fff;}

    /* ── FOOTER ── */
    .pied-de-page{background:#070809;border-top:1px solid var(--couleur-bordure);padding:18px 60px;display:flex;justify-content:space-between;align-items:center;}
    .pied-de-page p{font-size:12px;color:var(--couleur-texte-muted);}
    .pied-de-page p span{color:var(--couleur-jaune);}

    /* ── RESPONSIVE ── */
    @media(max-width:900px){
      .zone-principale{grid-template-columns:1fr;padding:24px 20px;}
      .section-resume{position:static;}
      .entete,.banniere-panier,.pied-de-page{padding-left:20px;padding-right:20px;}
    }
  </style>
</head>
<body>

<!-- ════════════════════════════════════════════
     EN-TÊTE
════════════════════════════════════════════ -->
<header class="entete">
  <a href="catalogue.php" class="zone-logo">
    <div class="emplacement-logo"><img src="image_projet/logo.png"alt="mon logo"style="width:50px;height:48px"></div>
    <div class="nom-marque">Magnong<span> Store</span></div>
  </a>
  <div class="actions-entete">
    <div class="infos-utilisateur">
      <div class="avatar-utilisateur"><?= strtoupper(substr($nom_client,0,1)) ?></div>
      <span><?= htmlspecialchars($nom_client) ?></span>
    </div>
    <a href="catalogue.php" class="lien-retour">← Continuer mes achats</a>
    <a href="logout.php" class="lien-deconnexion">🚪 Déconnexion</a>
  </div>
</header>

<!-- ════════════════════════════════════════════
     BANNIÈRE
════════════════════════════════════════════ -->
<div class="banniere-panier">
  <div class="grille-points"></div>
  <div class="contenu-banniere">
    <h1 class="titre-panier">Mon <span class="accent-jaune">Panier</span></h1>
    <p class="sous-titre-panier">Vérifiez vos articles et choisissez votre mode de paiement avant de commander.</p>
  </div>
</div>

<!-- ════════════════════════════════════════════
     CONTENU PRINCIPAL
     Gauche : liste articles | Droite : résumé + paiement
════════════════════════════════════════════ -->
<div class="zone-principale">

  <!-- ── COLONNE GAUCHE : Articles ── -->
  <div class="section-articles">
    <h2>Vos articles <span id="nb-articles-titre"></span></h2>

    <!-- Panier vide (caché par défaut, affiché par JS) -->
    <div class="panier-vide" id="panier-vide">
      <div class="grande-icone">🛒</div>
      <h3>Votre panier est vide</h3>
      <p>Vous n'avez pas encore ajouté de produits à votre panier.</p>
      <a href="catalogue.php" class="bouton-aller-catalogue">🛞 Voir le catalogue</a>
    </div>

    <!-- Liste des articles (remplie par JS) -->
    <div class="liste-articles" id="liste-articles"></div>

    <!-- Bouton vider le panier -->
    <div class="barre-action" id="barre-action" style="display:none">
      <button class="bouton-vider-panier" onclick="viderPanier()">🗑 Vider le panier</button>
    </div>
  </div>

  <!-- ── COLONNE DROITE : Résumé + Paiement ── -->
  <div class="section-resume">
    <div class="carte-resume">

      <div class="titre-resume">Résumé de commande</div>

      <!-- Lignes de sous-total -->
      <div class="ligne-sous-total">
        <span class="libelle">Sous-total</span>
        <span class="montant" id="sous-total">0 FCFA</span>
      </div>
      <div class="ligne-sous-total">
        <span class="libelle">Livraison</span>
        <span class="montant" style="color:var(--couleur-succes);font-weight:600">Gratuite</span>
      </div>
      <div class="ligne-sous-total total-final">
        <span class="libelle">Total</span>
        <span class="montant" id="total-final">0 FCFA</span>
      </div>

      <!-- Choix du mode de paiement -->
      <div class="titre-paiement">💳 Mode de paiement *</div>
      <div class="options-paiement">

        <div class="option-paiement">
          <input type="radio" name="mode_paiement" id="pay-momo" value="mobile_money"/>
          <label for="pay-momo">
            <span class="icone-paiement">📱</span>
            <span class="texte-paiement">
              <span class="nom-paiement">Mobile Money</span>
              <span class="desc-paiement">MTN, Orange Money</span>
            </span>
            <span class="coche-paiement"></span>
          </label>
        </div>

        <div class="option-paiement">
          <input type="radio" name="mode_paiement" id="pay-livraison" value="paiement_livraison"/>
          <label for="pay-livraison">
            <span class="icone-paiement">🚚</span>
            <span class="texte-paiement">
              <span class="nom-paiement">Paiement à la livraison</span>
              <span class="desc-paiement">Cash à la réception</span>
            </span>
            <span class="coche-paiement"></span>
          </label>
        </div>

        <div class="option-paiement">
          <input type="radio" name="mode_paiement" id="pay-carte" value="carte_bancaire"/>
          <label for="pay-carte">
            <span class="icone-paiement">💳</span>
            <span class="texte-paiement">
              <span class="nom-paiement">Carte bancaire</span>
              <span class="desc-paiement">Visa, Mastercard</span>
            </span>
            <span class="coche-paiement"></span>
          </label>
        </div>

      </div>

      <!-- Erreur mode de paiement -->
      <div class="erreur-paiement" id="erreur-paiement">
        ⚠️ Veuillez choisir un mode de paiement.
      </div>

      <!-- Bouton confirmer -->
      <button class="bouton-confirmer" id="bouton-confirmer" onclick="confirmerCommande()">
        ✅ Confirmer la commande
      </button>

      <p class="note-securite">🔒 Paiement sécurisé — Vos données sont protégées</p>

    </div>
  </div>

</div>

<!-- ════════════════════════════════════════════
     MODAL SUCCÈS COMMANDE
════════════════════════════════════════════ -->
<div class="fond-modal-succes" id="modal-succes">
  <div class="modal-succes">
    <div class="icone-succes">🎉</div>
    <h3>Commande confirmée !</h3>
    <p>Votre commande a été enregistrée avec succès.</p>
    <div class="numero-commande" id="numero-commande"></div>
    <p style="font-size:12px;color:var(--couleur-texte-muted)">
      Notre équipe vous contactera pour organiser la livraison ou le retrait en agence.
    </p>
    <div class="boutons-modal-succes">
      <a href="catalogue.php" class="bouton-continuer">🛞 Continuer mes achats</a>
    </div>
  </div>
</div>

<!-- ════════════════════════════════════════════
     PIED DE PAGE
════════════════════════════════════════════ -->
<footer class="pied-de-page">
  <p>© 2026 <span>Magnong Store</span>. Tous droits réservés.</p>
  <p>Connecté : <span><?= htmlspecialchars($nom_client) ?></span></p>
</footer>

<div class="toast-notification" id="toast"></div>

<script>
  // ════════════════════════════════════════════════════
  // GESTION DU PANIER — lecture localStorage + envoi BDD
  // ════════════════════════════════════════════════════

  // Charger le panier depuis localStorage
  function chargerPanier() {
    try { return JSON.parse(localStorage.getItem('magnong_panier')) || {}; }
    catch(e) { return {}; }
  }

  // Sauvegarder le panier
  function sauvegarderPanier(panier) {
    localStorage.setItem('magnong_panier', JSON.stringify(panier));
  }

  // Formater un nombre en français (espace comme séparateur de milliers)
  function formaterPrix(n) {
    return new Intl.NumberFormat('fr-FR').format(n);
  }

  // Afficher un toast de notification
  function afficherToast(msg, type='succes') {
    const t = document.getElementById('toast');
    t.textContent = msg; t.className = 'toast-notification ' + type;
    t.classList.add('visible');
    setTimeout(() => t.classList.remove('visible'), 3000);
  }

  // ── RENDU DE LA PAGE PANIER ──────────────────────────
  function afficherPanier() {
    const panier  = chargerPanier();
    const items   = Object.values(panier);
    const total   = items.reduce((s,i) => s + i.prix * i.qte, 0);
    const nbItems = items.reduce((s,i) => s + i.qte, 0);

    const listeDom   = document.getElementById('liste-articles');
    const panierVide = document.getElementById('panier-vide');
    const barreAction = document.getElementById('barre-action');

    document.getElementById('nb-articles-titre').textContent = nbItems > 0 ? `(${nbItems})` : '';
    document.getElementById('sous-total').textContent  = formaterPrix(total) + ' FCFA';
    document.getElementById('total-final').textContent = formaterPrix(total) + ' FCFA';

    if (items.length === 0) {
      panierVide.classList.add('visible');
      listeDom.innerHTML = '';
      barreAction.style.display = 'none';
      document.getElementById('bouton-confirmer').disabled = true;
      return;
    }

    panierVide.classList.remove('visible');
    barreAction.style.display = 'flex';
    document.getElementById('bouton-confirmer').disabled = false;

    // Construire le HTML des articles
    listeDom.innerHTML = items.map((item, index) => `
      <div class="article-panier" style="animation-delay:${index * 0.06}s">
        <div class="icone-article">🛞</div>
        <div class="infos-article">
          <div class="nom-article">${item.nom}</div>
          <div class="prix-unitaire-article">${formaterPrix(item.prix)} FCFA / unité</div>
          <div class="sous-total-article">Sous-total : ${formaterPrix(item.prix * item.qte)} FCFA</div>
        </div>
        <div class="controles-quantite">
          <button class="bouton-qte" onclick="changerQuantite(${item.id}, -1)">−</button>
          <span class="valeur-qte">${item.qte}</span>
          <button class="bouton-qte" onclick="changerQuantite(${item.id}, +1)">+</button>
        </div>
        <button class="bouton-retirer" onclick="retirerArticle(${item.id})" title="Retirer">✕</button>
      </div>
    `).join('');
  }

  // Changer la quantité d'un article
  function changerQuantite(id, delta) {
    const panier = chargerPanier();
    if (!panier[id]) return;
    panier[id].qte += delta;
    if (panier[id].qte <= 0) delete panier[id];
    sauvegarderPanier(panier);
    afficherPanier();
  }

  // Retirer un article du panier
  function retirerArticle(id) {
    const panier = chargerPanier();
    delete panier[id];
    sauvegarderPanier(panier);
    afficherPanier();
    afficherToast('🗑 Article retiré du panier.', 'info');
  }

  // Vider tout le panier
  function viderPanier() {
    sauvegarderPanier({});
    afficherPanier();
    afficherToast('🗑 Panier vidé.', 'info');
  }

  // ── ENVOI DE LA COMMANDE EN BDD ──────────────────────
  async function confirmerCommande() {
    // Vérification : mode de paiement obligatoire
    const modePaiement = document.querySelector('input[name="mode_paiement"]:checked');
    if (!modePaiement) {
      document.getElementById('erreur-paiement').classList.add('visible');
      return;
    }
    document.getElementById('erreur-paiement').classList.remove('visible');

    const panier = chargerPanier();
    const items  = Object.values(panier);
    if (items.length === 0) {
      afficherToast('⚠️ Votre panier est vide !', 'erreur');
      return;
    }

    const btn = document.getElementById('bouton-confirmer');
    btn.disabled = true;
    btn.innerHTML = '⏳ Envoi en cours…';

    try {
      // Envoi des données au PHP via fetch (AJAX)
      const formData = new FormData();
      formData.append('action', 'passer_commande');
      formData.append('panier', JSON.stringify(items));
      formData.append('mode_paiement', modePaiement.value);

      const reponse  = await fetch('panier.php', { method: 'POST', body: formData });
      const resultat = await reponse.json();

      if (resultat.ok) {
        // Succès : vider le panier et afficher la modal
        sauvegarderPanier({});
        afficherPanier();
        document.getElementById('numero-commande').textContent = 'Commande #' + resultat.id_commande;
        document.getElementById('modal-succes').classList.add('visible');
      } else {
        // Erreur renvoyée par le PHP
        afficherToast('❌ ' + resultat.msg, 'erreur');
        btn.disabled = false;
        btn.innerHTML = '✅ Confirmer la commande';
      }
    } catch(e) {
      afficherToast('❌ Erreur réseau. Réessayez.', 'erreur');
      btn.disabled = false;
      btn.innerHTML = '✅ Confirmer la commande';
    }
  }

  // Initialisation au chargement de la page
  afficherPanier();
</script>
</body>
</html>