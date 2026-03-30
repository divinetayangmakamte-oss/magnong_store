<?php
/*
=====================================================
 PROJET   : Magnong Store — Application Web
 FICHIER  : catalogue.php
 RÔLE     : Page catalogue côté client
             Affiche les produits, filtre par catégorie,
             permet d'ajouter au panier (stocké en
             localStorage) et redirige vers panier.php

 ÉTUDIANTE : MAKAMTE Divine
 FILIÈRE   : BTS Génie Logiciel — 1ère année
 ANNÉE     : 2025 – 2026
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
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("<p style='color:red;padding:40px'>Erreur BDD : " . htmlspecialchars($e->getMessage()) . "</p>");
}

// ─── RÉCUPÉRATION DES DONNÉES ────────────────────
$categories = $pdo->query("SELECT * FROM categorie ORDER BY nom_categorie")->fetchAll();
$filtre_cat = isset($_GET['categorie']) ? (int)$_GET['categorie'] : 0;
$recherche  = trim($_GET['q'] ?? '');

$sql = "SELECT p.*, c.nom_categorie FROM produit p LEFT JOIN categorie c ON p.id_categorie = c.id_categorie WHERE p.stock > 0";
$params = [];
if ($filtre_cat > 0) { $sql .= " AND p.id_categorie = ?"; $params[] = $filtre_cat; }
if ($recherche !== '') { $sql .= " AND (p.nom_prd LIKE ? OR p.description LIKE ?)"; $params[] = "%$recherche%"; $params[] = "%$recherche%"; }
$sql .= " ORDER BY p.id_produit DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$produits = $stmt->fetchAll();
$nom_client = $_SESSION['user_nom'] ?? 'Client';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Catalogue – Magnong Store</title>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800;900&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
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
    }
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Barlow',sans-serif;background:var(--couleur-fond);color:var(--couleur-texte);min-height:100vh;}

    /* ── ENTÊTE ── */
    .entete{background:rgba(11,12,15,0.95);backdrop-filter:blur(14px);border-bottom:1px solid var(--couleur-bordure-2);padding:0 60px;height:72px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
    .zone-logo{display:flex;align-items:center;gap:14px;text-decoration:none;}
    .emplacement-logo{width:44px;height:44px;border:2px dashed var(--couleur-jaune);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--couleur-jaune);font-size:9px;font-weight:700;text-align:center;line-height:1.3;}
    .nom-marque{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:24px;letter-spacing:3px;text-transform:uppercase;color:var(--couleur-texte);}
    .nom-marque span{color:var(--couleur-jaune);}
    .actions-entete{display:flex;align-items:center;gap:14px;}
    .infos-utilisateur{display:flex;align-items:center;gap:10px;font-size:13px;color:var(--couleur-texte-muted);}
    .avatar-utilisateur{width:34px;height:34px;background:var(--degrade-jaune);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--couleur-fond);font-weight:900;font-size:14px;}
    .bouton-panier{position:relative;background:var(--degrade-jaune);color:var(--couleur-fond);border:none;border-radius:8px;padding:9px 18px;font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:14px;letter-spacing:1px;text-transform:uppercase;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;gap:8px;text-decoration:none;}
    .bouton-panier:hover{box-shadow:0 6px 20px rgba(245,196,0,0.35);transform:translateY(-1px);}
    .compteur-panier{position:absolute;top:-6px;right:-6px;background:var(--couleur-erreur);color:#fff;font-size:10px;font-weight:800;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center;}
    .lien-deconnexion{color:var(--couleur-texte-muted);font-size:12px;text-decoration:none;display:flex;align-items:center;gap:5px;padding:8px 12px;border-radius:6px;border:1px solid var(--couleur-bordure);transition:all 0.2s;}
    .lien-deconnexion:hover{color:var(--couleur-erreur);border-color:rgba(255,64,88,0.3);background:rgba(255,64,88,0.06);}

    /* ── BANNIÈRE ── */
    .banniere-catalogue{background:linear-gradient(135deg,#0B0C0F 0%,#0d1128 100%);border-bottom:1px solid var(--couleur-bordure);padding:48px 60px 40px;position:relative;overflow:hidden;}
    .banniere-catalogue::before{content:'';position:absolute;right:-60px;top:50%;transform:translateY(-50%);width:420px;height:420px;border-radius:50%;border:55px solid rgba(245,196,0,0.05);pointer-events:none;}
    .banniere-catalogue::after{content:'';position:absolute;right:80px;top:50%;transform:translateY(-50%);width:280px;height:280px;border-radius:50%;border:35px solid rgba(26,110,255,0.06);pointer-events:none;}
    .grille-points{position:absolute;inset:0;background-image:radial-gradient(circle,rgba(255,255,255,0.025) 1px,transparent 1px);background-size:32px 32px;pointer-events:none;}
    .contenu-banniere{position:relative;z-index:1;}
    .titre-catalogue{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:52px;text-transform:uppercase;letter-spacing:2px;line-height:1;margin-bottom:10px;}
    .titre-catalogue .accent-jaune{color:var(--couleur-jaune);}
    .sous-titre-catalogue{font-size:14px;color:var(--couleur-texte-muted);line-height:1.6;}

    /* ── FILTRES ── */
    .barre-filtres{background:var(--couleur-surface);border-bottom:1px solid var(--couleur-bordure);padding:16px 60px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
    .zone-recherche{position:relative;flex:1;min-width:200px;max-width:360px;}
    .zone-recherche input{width:100%;background:var(--couleur-carte);border:1.5px solid var(--couleur-bordure-2);border-radius:8px;color:var(--couleur-texte);font-family:'Barlow',sans-serif;font-size:13px;padding:10px 14px 10px 42px;outline:none;transition:border-color 0.2s,box-shadow 0.2s;}
    .zone-recherche input:focus{border-color:var(--couleur-bleu);box-shadow:0 0 0 3px var(--couleur-bleu-fondu);}
    .zone-recherche input::placeholder{color:var(--couleur-texte-muted);}
    .icone-recherche{position:absolute;left:13px;top:50%;transform:translateY(-50%);font-size:15px;opacity:0.4;pointer-events:none;}
    .filtres-categories{display:flex;gap:8px;flex-wrap:wrap;align-items:center;}
    .bouton-categorie{background:var(--couleur-carte);border:1.5px solid var(--couleur-bordure);color:var(--couleur-texte-muted);font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:11px;letter-spacing:1px;text-transform:uppercase;padding:6px 14px;border-radius:20px;cursor:pointer;text-decoration:none;transition:all 0.2s;white-space:nowrap;}
    .bouton-categorie:hover{border-color:var(--couleur-jaune);color:var(--couleur-jaune);}
    .bouton-categorie.actif{background:var(--degrade-jaune);border-color:var(--couleur-jaune);color:var(--couleur-fond);}
    .compteur-resultats{font-size:12px;color:var(--couleur-texte-muted);margin-left:auto;white-space:nowrap;}

    /* ── GRILLE PRODUITS ── */
    .contenu-principal{padding:36px 60px;}
    .grille-produits{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px;}
    .carte-produit{background:var(--couleur-carte);border:1px solid var(--couleur-bordure);border-radius:12px;overflow:hidden;transition:transform 0.25s,border-color 0.25s,box-shadow 0.25s;display:flex;flex-direction:column;}
    .carte-produit:hover{transform:translateY(-5px);border-color:rgba(245,196,0,0.3);box-shadow:0 12px 40px rgba(0,0,0,0.5);}
    .image-produit{width:100%;height:190px;background:linear-gradient(135deg,#1a1c23 0%,#0d0f14 100%);display:flex;align-items:center;justify-content:center;font-size:52px;flex-shrink:0;overflow:hidden;border-bottom:1px solid var(--couleur-bordure);}
    .image-produit img{width:100%;height:100%;object-fit:cover;}
    .corps-carte{padding:16px;flex:1;display:flex;flex-direction:column;gap:8px;}
    .badge-categorie{font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--couleur-bleu);background:var(--couleur-bleu-fondu);padding:3px 10px;border-radius:20px;display:inline-block;align-self:flex-start;}
    .nom-produit{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:18px;letter-spacing:0.5px;line-height:1.2;color:var(--couleur-texte);}
    .description-produit{font-size:12px;color:var(--couleur-texte-muted);line-height:1.5;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
    .pied-carte{padding:14px 16px;border-top:1px solid var(--couleur-bordure);display:flex;flex-direction:column;gap:12px;}
    .prix-produit{font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:24px;color:var(--couleur-jaune);}
    .prix-produit small{font-size:12px;color:var(--couleur-texte-muted);font-weight:400;margin-left:2px;}
    .info-stock{font-size:11px;color:var(--couleur-texte-muted);}
    .info-stock span{color:var(--couleur-succes);font-weight:600;}
    .groupe-boutons-carte{display:flex;gap:8px;}
    .bouton-ajouter-panier{flex:1;background:var(--degrade-jaune);color:var(--couleur-fond);border:none;border-radius:7px;font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:13px;letter-spacing:1px;text-transform:uppercase;padding:10px 8px;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;justify-content:center;gap:6px;}
    .bouton-ajouter-panier:hover{box-shadow:0 4px 16px rgba(245,196,0,0.4);transform:translateY(-1px);}
    .bouton-ajouter-panier.ajoute{background:linear-gradient(135deg,var(--couleur-succes),#009970);color:#fff;}
    .bouton-contact-email{background:transparent;color:var(--couleur-texte-doux);border:1.5px solid var(--couleur-bordure-2);border-radius:7px;font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:13px;padding:10px 12px;cursor:pointer;transition:all 0.2s;display:flex;align-items:center;justify-content:center;text-decoration:none;}
    .bouton-contact-email:hover{border-color:var(--couleur-bleu);color:var(--couleur-bleu);}
    .etat-vide{grid-column:1/-1;text-align:center;padding:60px 20px;color:var(--couleur-texte-muted);}
    .etat-vide .icone{font-size:48px;margin-bottom:14px;}
    .etat-vide h3{font-family:'Barlow Condensed',sans-serif;font-size:22px;margin-bottom:6px;color:var(--couleur-texte);}
    .etat-vide p{font-size:13px;}
    .etat-vide a{color:var(--couleur-jaune);text-decoration:none;}

    /* ── TOAST ── */
    .toast-notification{position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(20px);padding:12px 24px;border-radius:8px;font-size:13px;font-weight:600;opacity:0;transition:all 0.3s;z-index:300;white-space:nowrap;pointer-events:none;}
    .toast-notification.visible{opacity:1;transform:translateX(-50%) translateY(0);}
    .toast-notification.succes{background:var(--couleur-succes);color:#fff;}
    .toast-notification.erreur{background:var(--couleur-erreur);color:#fff;}
    .toast-notification.info{background:var(--couleur-bleu);color:#fff;}

    /* ── FOOTER ── */
    .pied-de-page{background:#070809;border-top:1px solid var(--couleur-bordure);padding:18px 60px;margin-top:40px;display:flex;justify-content:space-between;align-items:center;}
    .pied-de-page p{font-size:12px;color:var(--couleur-texte-muted);}
    .pied-de-page p span{color:var(--couleur-jaune);}

    @media(max-width:768px){
      .entete,.banniere-catalogue,.barre-filtres,.contenu-principal,.pied-de-page{padding-left:20px;padding-right:20px;}
      .grille-produits{grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;}
    }
  </style>
</head>
<body>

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
    <a href="panier.php" class="bouton-panier">
      🛒 Panier
      <span class="compteur-panier" id="compteur-panier">0</span>
    </a>
    <a href="logout.php" class="lien-deconnexion">🚪 Déconnexion</a>
  </div>
</header>

<div class="banniere-catalogue">
  <div class="grille-points"></div>
  <div class="contenu-banniere">
    <h1 class="titre-catalogue">Notre <span class="accent-jaune">Catalogue</span></h1>
    <p class="sous-titre-catalogue">Trouvez le produit qu'il vous faut parmi notre sélection de pneus et accessoires.</p>
  </div>
</div>

<div class="barre-filtres">
  <form method="GET" action="catalogue.php" style="display:contents">
    <?php if ($filtre_cat > 0): ?><input type="hidden" name="categorie" value="<?= $filtre_cat ?>"/><?php endif; ?>
    <div class="zone-recherche">
      <span class="icone-recherche">🔍</span>
      <input type="text" name="q" placeholder="Rechercher un produit…" value="<?= htmlspecialchars($recherche) ?>"/>
    </div>
  </form>
  <div class="filtres-categories">
    <a href="catalogue.php<?= $recherche?'?q='.urlencode($recherche):'' ?>" class="bouton-categorie <?= $filtre_cat===0?'actif':'' ?>">Tous</a>
    <?php foreach($categories as $cat): ?>
    <a href="catalogue.php?categorie=<?= $cat['id_categorie'] ?><?= $recherche?'&q='.urlencode($recherche):'' ?>" class="bouton-categorie <?= $filtre_cat===$cat['id_categorie']?'actif':'' ?>"><?= htmlspecialchars($cat['nom_categorie']) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="compteur-resultats"><?= count($produits) ?> produit<?= count($produits)>1?'s':'' ?></div>
</div>

<div class="contenu-principal">
  <div class="grille-produits">
    <?php if(empty($produits)): ?>
    <div class="etat-vide">
      <div class="icone">🔍</div>
      <h3>Aucun produit trouvé</h3>
      <p>Essayez une autre recherche ou <a href="catalogue.php">voir tous les produits</a>.</p>
    </div>
    <?php else: foreach($produits as $p): ?>
    <div class="carte-produit">
      <div class="image-produit">
        <?php if(!empty($p['image'])): ?><img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['nom_prd']) ?>"><?php else: ?>🛞<?php endif; ?>
      </div>
      <div class="corps-carte">
        <span class="badge-categorie"><?= htmlspecialchars($p['nom_categorie']??'—') ?></span>
        <div class="nom-produit"><?= htmlspecialchars($p['nom_prd']) ?></div>
        <?php if(!empty($p['description'])): ?><div class="description-produit"><?= htmlspecialchars($p['description']) ?></div><?php endif; ?>
      </div>
      <div class="pied-carte">
        <div>
          <div class="prix-produit"><?= number_format($p['prix'],0,',',' ') ?><small> FCFA</small></div>
          <div class="info-stock">Stock : <span><?= $p['stock'] ?> disponible<?= $p['stock']>1?'s':'' ?></span></div>
        </div>
        <div class="groupe-boutons-carte">
          <button class="bouton-ajouter-panier" id="btn-<?= $p['id_produit'] ?>"
                  onclick="ajouterAuPanier(<?= $p['id_produit'] ?>,'<?= htmlspecialchars(addslashes($p['nom_prd'])) ?>',<?= $p['prix'] ?>,<?= $p['stock'] ?>)">
            🛒 Panier
          </button>
          <a href="mailto:contact@magnong.cm?subject=Commande : <?= urlencode($p['nom_prd']) ?>&body=Bonjour, je souhaite commander : <?= urlencode($p['nom_prd']) ?> (<?= number_format($p['prix'],0) ?> FCFA)" class="bouton-contact-email" title="Contacter">📩</a>
        </div>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<footer class="pied-de-page">
  <p>© 2026 <span>Magnong Store</span>. Tous droits réservés.</p>
  <p>Connecté : <span><?= htmlspecialchars($nom_client) ?></span></p>
</footer>

<div class="toast-notification" id="toast"></div>

<script>
  // Charger le panier depuis localStorage
  function chargerPanier() {
    try { return JSON.parse(localStorage.getItem('magnong_panier')) || {}; }
    catch(e) { return {}; }
  }

  // Sauvegarder le panier
  function sauvegarderPanier(panier) {
    localStorage.setItem('magnong_panier', JSON.stringify(panier));
  }

  // Mettre à jour le compteur dans l'entête
  function mettreAJourCompteur() {
    const panier  = chargerPanier();
    const nbItems = Object.values(panier).reduce((s,i) => s + i.qte, 0);
    document.getElementById('compteur-panier').textContent = nbItems;
  }

  // Ajouter un produit au panier (localStorage)
  function ajouterAuPanier(id, nom, prix, stock) {
    const panier = chargerPanier();
    if (panier[id]) {
      if (panier[id].qte >= stock) { afficherToast('⚠️ Stock maximum atteint !','erreur'); return; }
      panier[id].qte++;
    } else {
      panier[id] = { id, nom, prix, qte: 1, stock };
    }
    sauvegarderPanier(panier);
    mettreAJourCompteur();
    const btn = document.getElementById('btn-' + id);
    btn.classList.add('ajoute'); btn.innerHTML = '✅ Ajouté';
    setTimeout(() => { btn.classList.remove('ajoute'); btn.innerHTML = '🛒 Panier'; }, 1500);
    afficherToast('✅ ' + nom + ' ajouté !', 'succes');
  }

  // Afficher un toast
  function afficherToast(msg, type='succes') {
    const t = document.getElementById('toast');
    t.textContent = msg; t.className = 'toast-notification ' + type;
    t.classList.add('visible');
    setTimeout(() => t.classList.remove('visible'), 3000);
  }

  // Recherche avec délai
  const champRech = document.querySelector('.zone-recherche input');
  if (champRech) {
    let timer;
    champRech.addEventListener('input', function() {
      clearTimeout(timer); timer = setTimeout(() => this.form.submit(), 400);
    });
  }

  mettreAJourCompteur();
</script>
</body>
</html>