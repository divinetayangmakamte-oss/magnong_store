<?php
/*
=====================================================
 PROJET   : Magnong Store — Application Web
 FICHIER  : dashboard.php
 RÔLE     : Panneau d'administration complet —
             Produits, Catégories, Clients,
             Commandes, Fournisseurs (contact si
             stock insuffisant ou terminé)

 ÉTUDIANTE : MAKAMTE Divine
 FILIÈRE   : BTS Génie Logiciel — 1ère année
 ANNÉE     : 2025 – 2026

 NOTE :
 J'ai redesigné ce dashboard pour qu'il soit cohérent
 avec toutes les autres pages du projet. Le fond est
 clair avec des dégradés colorés sur chaque carte
 de statistique, et le menu reste sombre pour
 contraster. J'ai aussi ajouté la gestion des
 fournisseurs avec une alerte automatique quand le
 stock d'un produit est bas ou épuisé.
=====================================================
*/
session_start();

// ─── GARDE ADMIN ─────────────────────────────────
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php'); exit;
}

// ─── CONNEXION BDD ────────────────────────────────
$host = 'localhost'; $dbname = 'magnong_store'; $dbuser = 'root'; $dbpass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:40px;color:#FF4058;min-height:100vh'><h2>❌ Erreur BDD</h2><p>".htmlspecialchars($e->getMessage())."</p></div>");
}

// ─── DOSSIER UPLOAD ───────────────────────────────
$dossierUpload = __DIR__ . '/uploads/';
if (!is_dir($dossierUpload)) mkdir($dossierUpload, 0755, true);

// ─── UPLOAD IMAGE ─────────────────────────────────
function uploadImage($fichier, $dir) {
    if (!isset($fichier) || $fichier['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($fichier['error'] !== UPLOAD_ERR_OK) throw new Exception("Erreur upload.");
    $types = ['image/jpeg','image/png','image/webp','image/gif'];
    $fi = finfo_open(FILEINFO_MIME_TYPE); $mime = finfo_file($fi, $fichier['tmp_name']); finfo_close($fi);
    if (!in_array($mime, $types)) throw new Exception("Format non autorisé (JPG/PNG/WEBP/GIF).");
    if ($fichier['size'] > 2*1024*1024) throw new Exception("Image trop lourde (max 2 Mo).");
    $ext = pathinfo($fichier['name'], PATHINFO_EXTENSION);
    $nom = 'produit_'.uniqid().'.'.strtolower($ext);
    if (!move_uploaded_file($fichier['tmp_name'], $dir.$nom)) throw new Exception("Sauvegarde impossible.");
    return 'uploads/'.$nom;
}

// ─── FONCTIONS DE DONNÉES ─────────────────────────
function getProduits($pdo) {
    // Jointure avec fournisseur pour afficher le contact en cas de stock bas
    try {
        return $pdo->query("SELECT p.id_produit AS id, p.nom_prd AS nom, p.prix, p.stock, p.description, p.image, COALESCE(c.nom_categorie,'—') AS categorie, p.id_categorie, COALESCE(p.id_fournisseur,0) AS id_fournisseur, COALESCE(f.nom,'—') AS fournisseur FROM produit p LEFT JOIN categorie c ON p.id_categorie=c.id_categorie LEFT JOIN fournisseur f ON p.id_fournisseur=f.id_fournisseur ORDER BY p.id_produit DESC")->fetchAll();
    } catch(Exception $e) {
        // Si la colonne id_fournisseur n'existe pas encore, on fait sans
        return $pdo->query("SELECT p.id_produit AS id, p.nom_prd AS nom, p.prix, p.stock, p.description, p.image, COALESCE(c.nom_categorie,'—') AS categorie, p.id_categorie, 0 AS id_fournisseur, '—' AS fournisseur FROM produit p LEFT JOIN categorie c ON p.id_categorie=c.id_categorie ORDER BY p.id_produit DESC")->fetchAll();
    }
}
function getCategories($pdo) { return $pdo->query("SELECT * FROM categorie ORDER BY nom_categorie")->fetchAll(); }
function getClients($pdo) { return $pdo->query("SELECT id_utilisateur AS id, nom, prenom, email, tel AS telephone FROM utilisateur ORDER BY id_utilisateur DESC")->fetchAll(); }
function getCommandes($pdo) {
    return $pdo->query("SELECT co.id_commande AS id, co.date_commande, co.statut, u.nom, u.prenom, u.email, COUNT(dc.id_detail) AS nb_articles, SUM(dc.prix*dc.qnt) AS total, p.methode AS mode_paiement FROM commande co LEFT JOIN utilisateur u ON co.id_utilisateur=u.id_utilisateur LEFT JOIN detail_commande dc ON co.id_commande=dc.id_commande LEFT JOIN paiement p ON co.id_commande=p.id_commande GROUP BY co.id_commande ORDER BY co.id_commande DESC")->fetchAll();
}
function getFournisseurs($pdo) {
    try { return $pdo->query("SELECT * FROM fournisseur ORDER BY nom")->fetchAll(); }
    catch(Exception $e) { return []; }
}

// ─── SECTION ET ACTION ────────────────────────────
$section     = $_GET['section'] ?? 'dashboard';
$action      = $_POST['action'] ?? '';
$message     = '';
$typeMessage = 'succes';

if ($action) {
    try {
        // ── PRODUITS ──
        if ($action === 'add_product') {
            $img = !empty($_FILES['image']['name']) ? uploadImage($_FILES['image'], $dossierUpload) : null;
            $idFourn = !empty($_POST['id_fournisseur']) ? (int)$_POST['id_fournisseur'] : null;
            try {
                $pdo->prepare("INSERT INTO produit (nom_prd,id_categorie,prix,stock,description,image,id_fournisseur) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$_POST['nom'],$_POST['id_categorie'],$_POST['prix'],$_POST['stock'],$_POST['description'],$img,$idFourn]);
            } catch(Exception $e2) {
                $pdo->prepare("INSERT INTO produit (nom_prd,id_categorie,prix,stock,description,image) VALUES (?,?,?,?,?,?)")
                    ->execute([$_POST['nom'],$_POST['id_categorie'],$_POST['prix'],$_POST['stock'],$_POST['description'],$img]);
            }
            $message = 'Produit ajouté avec succès.';
        }
        if ($action === 'edit_product') {
            $ancImg = $pdo->prepare("SELECT image FROM produit WHERE id_produit=?"); $ancImg->execute([$_POST['id']]); $ancImg = $ancImg->fetchColumn();
            $img = $ancImg;
            if (!empty($_FILES['image']['name'])) { $img = uploadImage($_FILES['image'], $dossierUpload); if($ancImg&&file_exists(__DIR__.'/'.$ancImg)) unlink(__DIR__.'/'.$ancImg); }
            if (isset($_POST['supprimer_image'])&&$_POST['supprimer_image']==='1') { if($ancImg&&file_exists(__DIR__.'/'.$ancImg)) unlink(__DIR__.'/'.$ancImg); $img=null; }
            $idFourn = !empty($_POST['id_fournisseur']) ? (int)$_POST['id_fournisseur'] : null;
            try {
                $pdo->prepare("UPDATE produit SET nom_prd=?,id_categorie=?,prix=?,stock=?,description=?,image=?,id_fournisseur=? WHERE id_produit=?")
                    ->execute([$_POST['nom'],$_POST['id_categorie'],$_POST['prix'],$_POST['stock'],$_POST['description'],$img,$idFourn,$_POST['id']]);
            } catch(Exception $e2) {
                $pdo->prepare("UPDATE produit SET nom_prd=?,id_categorie=?,prix=?,stock=?,description=?,image=? WHERE id_produit=?")
                    ->execute([$_POST['nom'],$_POST['id_categorie'],$_POST['prix'],$_POST['stock'],$_POST['description'],$img,$_POST['id']]);
            }
            $message = 'Produit modifié.';
        }
        if ($action === 'delete_product') {
            $img = $pdo->prepare("SELECT image FROM produit WHERE id_produit=?"); $img->execute([$_POST['id']]); $img = $img->fetchColumn();
            if ($img&&file_exists(__DIR__.'/'.$img)) unlink(__DIR__.'/'.$img);
            $pdo->prepare("DELETE FROM produit WHERE id_produit=?")->execute([$_POST['id']]);
            $message = 'Produit supprimé.'; $typeMessage = 'warning';
        }
        // ── CATÉGORIES ──
        if ($action==='add_categorie')    { $pdo->prepare("INSERT INTO categorie (nom_categorie) VALUES (?)")->execute([$_POST['nom_categorie']]); $message='Catégorie ajoutée.'; }
        if ($action==='edit_categorie')   { $pdo->prepare("UPDATE categorie SET nom_categorie=? WHERE id_categorie=?")->execute([$_POST['nom_categorie'],$_POST['id']]); $message='Catégorie modifiée.'; }
        if ($action==='delete_categorie') { $pdo->prepare("DELETE FROM categorie WHERE id_categorie=?")->execute([$_POST['id']]); $message='Catégorie supprimée.'; $typeMessage='warning'; }
        // ── CLIENTS ──
        if ($action==='add_client')    { $h=password_hash($_POST['mot_de_passe'],PASSWORD_DEFAULT); $pdo->prepare("INSERT INTO utilisateur (nom,prenom,email,tel,mot_de_passe,mot_de_passe_confirm) VALUES (?,?,?,?,?,?)")->execute([$_POST['nom'],$_POST['prenom'],$_POST['email'],$_POST['telephone'],$h,$h]); $message='Client ajouté.'; }
        if ($action==='edit_client')   { $pdo->prepare("UPDATE utilisateur SET nom=?,prenom=?,email=?,tel=? WHERE id_utilisateur=?")->execute([$_POST['nom'],$_POST['prenom'],$_POST['email'],$_POST['telephone'],$_POST['id']]); $message='Client modifié.'; }
        if ($action==='delete_client') { $pdo->prepare("DELETE FROM utilisateur WHERE id_utilisateur=?")->execute([$_POST['id']]); $message='Client supprimé.'; $typeMessage='warning'; }
        // ── COMMANDES ──
        if ($action==='update_statut')    { $pdo->prepare("UPDATE commande SET statut=? WHERE id_commande=?")->execute([$_POST['statut'],$_POST['id']]); $message='Statut mis à jour.'; }
        if ($action==='delete_commande')  { $pdo->prepare("DELETE FROM paiement WHERE id_commande=?")->execute([$_POST['id']]); $pdo->prepare("DELETE FROM detail_commande WHERE id_commande=?")->execute([$_POST['id']]); $pdo->prepare("DELETE FROM commande WHERE id_commande=?")->execute([$_POST['id']]); $message='Commande supprimée.'; $typeMessage='warning'; }
        // ── FOURNISSEURS ──
        if ($action==='add_fournisseur')    { $pdo->prepare("INSERT INTO fournisseur (nom,contact,email,tel,adresse) VALUES (?,?,?,?,?)")->execute([$_POST['nom'],$_POST['contact'],$_POST['email'],$_POST['tel'],$_POST['adresse']]); $message='Fournisseur ajouté.'; }
        if ($action==='edit_fournisseur')   { $pdo->prepare("UPDATE fournisseur SET nom=?,contact=?,email=?,tel=?,adresse=? WHERE id_fournisseur=?")->execute([$_POST['nom'],$_POST['contact'],$_POST['email'],$_POST['tel'],$_POST['adresse'],$_POST['id']]); $message='Fournisseur modifié.'; }
        if ($action==='delete_fournisseur') { $pdo->prepare("DELETE FROM fournisseur WHERE id_fournisseur=?")->execute([$_POST['id']]); $message='Fournisseur supprimé.'; $typeMessage='warning'; }

        $map = ['product'=>'produits','categorie'=>'categories','client'=>'clients','commande'=>'commandes','statut'=>'commandes','fournisseur'=>'fournisseurs'];
        $redir = 'dashboard';
        foreach ($map as $k=>$v) { if(str_contains($action,$k)){$redir=$v;break;} }
        header("Location: dashboard.php?section=$redir&msg=".urlencode($message)."&type=$typeMessage"); exit;
    } catch (Exception $e) { $message='Erreur : '.$e->getMessage(); $typeMessage='erreur'; }
}

if (isset($_GET['msg'])) { $message=htmlspecialchars($_GET['msg']); $typeMessage=$_GET['type']??'succes'; }

$listeProduits     = getProduits($pdo);
$listeCategories   = getCategories($pdo);
$listeClients      = getClients($pdo);
$listeCommandes    = getCommandes($pdo);
$listeFournisseurs = getFournisseurs($pdo);

$produitEnEdition = $categorieEnEdition = $clientEnEdition = $fournisseurEnEdition = null;
if (isset($_GET['edit_product']))     { $eid=(int)$_GET['edit_product'];     foreach($listeProduits   as $p){ if($p['id']==$eid){$produitEnEdition=$p;break;} } }
if (isset($_GET['edit_categorie']))   { $eid=(int)$_GET['edit_categorie'];   foreach($listeCategories as $c){ if($c['id_categorie']==$eid){$categorieEnEdition=$c;break;} } }
if (isset($_GET['edit_client']))      { $eid=(int)$_GET['edit_client'];      foreach($listeClients    as $c){ if($c['id']==$eid){$clientEnEdition=$c;break;} } }
if (isset($_GET['edit_fournisseur'])) { $eid=(int)$_GET['edit_fournisseur']; foreach($listeFournisseurs as $f){ if($f['id_fournisseur']==$eid){$fournisseurEnEdition=$f;break;} } }

$totalProduits     = count($listeProduits);
$totalClients      = count($listeClients);
$totalCommandes    = count($listeCommandes);
$totalCategories   = count($listeCategories);
$totalFournisseurs = count($listeFournisseurs);
$totalStock        = !empty($listeProduits) ? array_sum(array_column($listeProduits,'stock')) : 0;
$chiffreAffaires   = !empty($listeCommandes) ? array_sum(array_column($listeCommandes,'total')) : 0;
$produitsStockBas  = array_filter($listeProduits, fn($p) => $p['stock'] <= 5);

$couleursStatuts = [
    'en_attente'=>['label'=>'En attente','color'=>'#B25E00','bg'=>'rgba(255,152,0,0.12)'],
    'payer'     =>['label'=>'Payée',     'color'=>'#1258CC','bg'=>'rgba(26,110,255,0.12)'],
    'expedier'  =>['label'=>'Expédiée',  'color'=>'#5B21B6','bg'=>'rgba(124,58,237,0.12)'],
    'livrer'    =>['label'=>'Livrée',    'color'=>'#007A5E','bg'=>'rgba(0,200,150,0.12)'],
    'annuler'   =>['label'=>'Annulée',   'color'=>'#CC0020','bg'=>'rgba(255,64,88,0.12)'],
];
$libellesPaiement = [
    'mobile_money'       =>['label'=>'Mobile Money','icon'=>'📱'],
    'carte_bancaire'     =>['label'=>'Carte','icon'=>'💳'],
    'paiement_livraison' =>['label'=>'Livraison','icon'=>'🚚'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard Admin – Magnong Store</title>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;600;700;800;900&family=Barlow:wght@300;400;500;600&display=swap" rel="stylesheet"/>
  <style>
    /* ============================================================
       PALETTE CSS — fond CLAIR avec dégradés vivants
       Menu sombre pour contraster avec le contenu clair
    ============================================================ */
    :root {
      /* Couleurs vives */
      --j:#F5C400; --jd:rgba(245,196,0,0.12); --jf:#D4A900;
      --b:#1A6EFF; --bd:rgba(26,110,255,0.12); --bf:#1258CC;
      --o:#FF6B1A; --od:rgba(255,107,26,0.12);
      --v:#00C896; --vd:rgba(0,200,150,0.12);
      --r:#FF4058; --rd:rgba(255,64,88,0.12);
      --violet:#7C3AED; --violetd:rgba(124,58,237,0.12);

      /* Fond clair — contraste avec menu sombre */
      --fond:#EEF2FF;
      --surface:#FFFFFF;
      --carte:#FFFFFF;
      --bordure:#E2E8F5;
      --bordure-2:#C8D4EE;

      --texte:#0F172A;
      --texte-doux:#475569;
      --texte-muted:#8898BB;

      /* Dégradés */
      --deg-j:linear-gradient(135deg,#F5C400,#D4A900);
      --deg-b:linear-gradient(135deg,#1A6EFF,#0A4FCC);
      --deg-o:linear-gradient(135deg,#FF6B1A,#E5550A);
      --deg-v:linear-gradient(135deg,#00C896,#009970);
      --deg-violet:linear-gradient(135deg,#7C3AED,#5B21B6);
      --deg-r:linear-gradient(135deg,#FF4058,#CC0020);
      --deg-fond:linear-gradient(135deg,#EEF2FF 0%,#F0F9FF 50%,#FFF7ED 100%);
      /* Menu lateral sombre */
      --deg-menu:linear-gradient(180deg,#0F172A 0%,#1A2540 100%);

      --menu-largeur:252px;
    }

    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Barlow',sans-serif;background:var(--fond);color:var(--texte);display:flex;min-height:100vh;}

    /* ============================================================
       MENU LATÉRAL — sombre pour contraster avec le fond clair
    ============================================================ */
    .menu-lateral{width:var(--menu-largeur);background:var(--deg-menu);display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:50;box-shadow:4px 0 24px rgba(0,0,0,0.2);}

    .entete-menu{padding:22px 20px;border-bottom:1px solid rgba(255,255,255,0.07);display:flex;align-items:center;gap:12px;}
    .logo-menu{width:42px;height:42px;background:var(--deg-j);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#000;font-size:9px;font-weight:800;text-align:center;line-height:1.3;flex-shrink:0;}
    .nom-menu{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:18px;letter-spacing:2px;text-transform:uppercase;color:#fff;}
    .nom-menu span{color:var(--j);}
    .sous-nom-menu{font-size:9px;color:rgba(255,255,255,0.35);text-transform:uppercase;letter-spacing:1.5px;}

    .nav-menu{flex:1;padding:16px 0;overflow-y:auto;}
    .etiquette-nav{font-size:10px;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:rgba(255,255,255,0.25);padding:10px 20px 5px;}

    .lien-nav{display:flex;align-items:center;gap:10px;padding:11px 20px;color:rgba(255,255,255,0.5);text-decoration:none;font-size:13px;font-weight:500;transition:all 0.2s;border-left:3px solid transparent;}
    .lien-nav:hover{color:#fff;background:rgba(255,255,255,0.05);}
    .lien-nav.actif{color:#fff;background:rgba(245,196,0,0.10);border-left-color:var(--j);}
    .lien-nav .ico{font-size:16px;width:22px;text-align:center;}

    .badge-nav{margin-left:auto;font-size:10px;font-weight:800;padding:2px 8px;border-radius:10px;}
    .badge-nav.j{background:var(--j);color:#000;}
    .badge-nav.b{background:var(--b);color:#fff;}
    .badge-nav.r{background:var(--r);color:#fff;}

    .pied-menu{padding:16px 20px;border-top:1px solid rgba(255,255,255,0.07);}
    .bloc-admin{display:flex;align-items:center;gap:10px;margin-bottom:14px;}
    .avatar-admin{width:36px;height:36px;background:var(--deg-j);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#000;font-weight:900;font-size:15px;flex-shrink:0;}
    .nom-admin{font-size:13px;font-weight:600;color:#fff;}
    .role-admin{font-size:10px;color:rgba(255,255,255,0.35);text-transform:uppercase;letter-spacing:1px;}
    .btn-deconnexion{display:flex;align-items:center;justify-content:center;gap:8px;background:rgba(255,64,88,0.1);border:1px solid rgba(255,64,88,0.3);color:var(--r);font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;text-decoration:none;padding:10px;border-radius:8px;transition:all 0.2s;width:100%;}
    .btn-deconnexion:hover{background:rgba(255,64,88,0.2);}

    /* ============================================================
       ZONE PRINCIPALE — fond clair dégradé
    ============================================================ */
    .zone-principale{margin-left:var(--menu-largeur);flex:1;display:flex;flex-direction:column;min-height:100vh;}

    .barre-sup{background:#fff;border-bottom:1px solid var(--bordure);padding:0 32px;height:64px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:40;box-shadow:0 2px 12px rgba(15,23,42,0.06);}
    .barre-sup-gauche{display:flex;align-items:center;gap:14px;}
    .titre-barre{font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:20px;letter-spacing:1px;text-transform:uppercase;color:var(--texte);}
    .badge-date{font-size:11px;color:var(--texte-muted);background:var(--fond);padding:4px 12px;border-radius:20px;border:1px solid var(--bordure);}

    /* ============================================================
       BOUTONS
    ============================================================ */
    .btn{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:13px;letter-spacing:1px;text-transform:uppercase;padding:9px 18px;border-radius:8px;border:none;cursor:pointer;transition:all 0.18s;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
    .btn-j{background:var(--deg-j);color:#000;box-shadow:0 4px 12px rgba(245,196,0,0.3);}
    .btn-j:hover{box-shadow:0 6px 20px rgba(245,196,0,0.5);transform:translateY(-1px);}
    .btn-b{background:var(--deg-b);color:#fff;box-shadow:0 4px 12px rgba(26,110,255,0.25);}
    .btn-b:hover{transform:translateY(-1px);box-shadow:0 6px 18px rgba(26,110,255,0.4);}
    .btn-contour{background:transparent;color:var(--texte-doux);border:1.5px solid var(--bordure-2);}
    .btn-contour:hover{border-color:var(--b);color:var(--b);background:var(--bd);}
    .btn-danger{background:transparent;color:var(--r);border:1.5px solid rgba(255,64,88,0.35);}
    .btn-danger:hover{background:var(--rd);}
    .btn-sm{padding:5px 12px;font-size:11px;}

    .contenu{padding:28px 32px;flex:1;background:var(--deg-fond);}

    /* ============================================================
       MESSAGES D'ALERTE
    ============================================================ */
    .alerte{padding:12px 16px;border-radius:8px;font-size:13px;margin-bottom:20px;display:flex;align-items:center;gap:8px;}
    .alerte-succes {background:var(--vd);  border:1px solid rgba(0,200,150,0.3); color:#007A5E;}
    .alerte-warning{background:var(--od);  border:1px solid rgba(255,107,26,0.3);color:#B25000;}
    .alerte-erreur {background:var(--rd);  border:1px solid rgba(255,64,88,0.3); color:var(--r);}
    .alerte-info   {background:var(--bd);  border:1px solid rgba(26,110,255,0.3);color:var(--b);}

    /* ============================================================
       GRILLE DE STATISTIQUES — cartes avec dégradés distincts
       Chaque carte a son propre dégradé de fond clair
    ============================================================ */
    .grille-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:26px;}

    .carte-stat{border-radius:14px;padding:22px;display:flex;align-items:center;gap:16px;position:relative;overflow:hidden;box-shadow:0 4px 16px rgba(15,23,42,0.07);transition:transform 0.2s,box-shadow 0.2s;border:1px solid transparent;}
    .carte-stat:hover{transform:translateY(-3px);box-shadow:0 10px 30px rgba(15,23,42,0.12);}

    /* Fond dégradé unique pour chaque carte stat */
    .stat-j{background:linear-gradient(135deg,#FEFCE8,#FEF08A);border-color:rgba(245,196,0,0.3);}
    .stat-b{background:linear-gradient(135deg,#EFF6FF,#BFDBFE);border-color:rgba(26,110,255,0.25);}
    .stat-v{background:linear-gradient(135deg,#ECFDF5,#A7F3D0);border-color:rgba(0,200,150,0.25);}
    .stat-o{background:linear-gradient(135deg,#FFF7ED,#FED7AA);border-color:rgba(255,107,26,0.25);}
    .stat-violet{background:linear-gradient(135deg,#F5F3FF,#DDD6FE);border-color:rgba(124,58,237,0.25);}
    .stat-r{background:linear-gradient(135deg,#FFF1F2,#FECDD3);border-color:rgba(255,64,88,0.25);}
    .stat-vert-fourn{background:linear-gradient(135deg,#ECFDF5,#BBF7D0);border-color:rgba(0,200,150,0.3);}
    .stat-vert-stock{background:linear-gradient(135deg,#D1FAE5,#A7F3D0);border-color:rgba(0,200,150,0.4);}

    .icone-stat-wrap{width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0;box-shadow:0 4px 12px rgba(0,0,0,0.15);}
    .icone-stat-wrap.j{background:var(--deg-j);}
    .icone-stat-wrap.b{background:var(--deg-b);}
    .icone-stat-wrap.v{background:var(--deg-v);}
    .icone-stat-wrap.o{background:var(--deg-o);}
    .icone-stat-wrap.violet{background:var(--deg-violet);}
    .icone-stat-wrap.r{background:var(--deg-r);}

    .chiffre-stat{font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:36px;line-height:1;}
    .chiffre-stat.j{color:#92700A;} .chiffre-stat.b{color:var(--bf);}
    .chiffre-stat.v{color:#007A5E;} .chiffre-stat.o{color:#B25000;}
    .chiffre-stat.violet{color:#5B21B6;} .chiffre-stat.r{color:#CC0020;}
    .libelle-stat{font-size:11px;color:var(--texte-muted);text-transform:uppercase;letter-spacing:1px;margin-top:3px;}

    /* Décoration coin droit de chaque carte */
    .carte-stat::after{content:'';position:absolute;right:-20px;top:-20px;width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,0.5);pointer-events:none;}

    /* ============================================================
       ALERTE STOCK BAS
    ============================================================ */
    .alerte-stock-bas{background:linear-gradient(135deg,#FFF7ED,#FED7AA);border:1px solid rgba(255,107,26,0.3);border-radius:12px;padding:16px 20px;margin-bottom:22px;display:flex;align-items:center;gap:14px;box-shadow:0 4px 14px rgba(255,107,26,0.1);}
    .alerte-stock-bas .ico-alerte{font-size:26px;}
    .alerte-stock-bas h4{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:15px;color:#B25000;margin-bottom:3px;}
    .alerte-stock-bas p{font-size:12px;color:#8B4000;line-height:1.5;}
    .alerte-stock-bas a{color:var(--o);font-weight:600;text-decoration:none;}
    .alerte-stock-bas a:hover{text-decoration:underline;}

    /* ============================================================
       CARTES DE SECTION — fond blanc, ombre douce
    ============================================================ */
    .carte-section{background:var(--carte);border:1px solid var(--bordure);border-radius:12px;overflow:hidden;margin-bottom:22px;box-shadow:0 2px 10px rgba(15,23,42,0.05);}
    .entete-carte{padding:16px 20px;border-bottom:1px solid var(--bordure);display:flex;align-items:center;justify-content:space-between;background:linear-gradient(90deg,#FAFBFF,#F5F8FF);}
    .titre-carte{font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:15px;letter-spacing:1px;text-transform:uppercase;color:var(--texte);}

    /* ============================================================
       TABLEAUX
    ============================================================ */
    .conteneur-tableau{overflow-x:auto;}
    table{width:100%;border-collapse:collapse;}
    thead tr{background:linear-gradient(90deg,#F8FAFF,#F0F5FF);border-bottom:2px solid var(--bordure);}
    th{padding:11px 16px;font-size:10px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--texte-muted);text-align:left;white-space:nowrap;}
    td{padding:12px 16px;font-size:13px;border-bottom:1px solid var(--bordure);vertical-align:middle;color:var(--texte);}
    tr:last-child td{border-bottom:none;}
    tr:hover td{background:rgba(26,110,255,0.025);}
    .actions-tab{display:flex;gap:6px;}

    .miniature{width:44px;height:44px;border-radius:8px;border:1px solid var(--bordure);background:var(--fond);display:flex;align-items:center;justify-content:center;font-size:20px;overflow:hidden;}
    .miniature img{width:44px;height:44px;border-radius:8px;object-fit:cover;}

    /* Badges */
    .badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;}
    .badge-j{background:var(--jd);color:#92700A;}
    .badge-b{background:var(--bd);color:var(--bf);}
    .badge-v{background:var(--vd);color:#007A5E;}
    .badge-r{background:var(--rd);color:#CC0020;}
    .badge-o{background:var(--od);color:#B25000;}
    .badge-gris{background:rgba(136,152,187,0.12);color:var(--texte-muted);}
    .badge-paiement{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:10px;font-weight:700;background:var(--bd);color:var(--bf);white-space:nowrap;}

    /* ============================================================
       FORMULAIRES
    ============================================================ */
    .panneau-form{background:var(--carte);border:1px solid var(--bordure);border-top:3px solid var(--b);border-radius:12px;padding:26px;margin-bottom:22px;box-shadow:0 2px 10px rgba(15,23,42,0.05);}
    .titre-form{font-family:'Barlow Condensed',sans-serif;font-weight:800;font-size:18px;letter-spacing:1px;text-transform:uppercase;margin-bottom:20px;color:var(--texte);}
    .titre-form span{color:var(--b);}

    .grille-form{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
    .grille-form.trois{grid-template-columns:1fr 1fr 1fr;}
    .pleine-lgr{grid-column:1/-1;}
    .groupe-champ{display:flex;flex-direction:column;gap:6px;}
    .etiquette-champ{font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--texte-muted);}

    input.champ,select.champ,textarea.champ{background:var(--fond);border:1.5px solid var(--bordure-2);border-radius:8px;color:var(--texte);font-family:'Barlow',sans-serif;font-size:13px;padding:10px 13px;outline:none;transition:border-color 0.2s,box-shadow 0.2s;resize:vertical;}
    input.champ:focus,select.champ:focus,textarea.champ:focus{border-color:var(--b);box-shadow:0 0 0 3px var(--bd);}
    input.champ::placeholder,textarea.champ::placeholder{color:var(--texte-muted);}
    select.champ option{background:#fff;}
    .actions-form{display:flex;gap:10px;margin-top:16px;}

    /* Zone upload */
    .zone-upload{border:2px dashed var(--bordure-2);border-radius:10px;padding:22px;text-align:center;cursor:pointer;transition:all 0.2s;position:relative;background:var(--fond);}
    .zone-upload:hover,.zone-upload.dragover{border-color:var(--b);background:var(--bd);}
    .zone-upload input[type="file"]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;}
    .zone-upload .uz-ico{font-size:28px;margin-bottom:8px;}
    .zone-upload .uz-txt{font-size:13px;color:var(--texte-muted);}
    .zone-upload .uz-txt span{color:var(--b);font-weight:600;}
    .zone-upload .uz-note{font-size:11px;color:var(--texte-muted);margin-top:4px;opacity:0.7;}
    .apercu-img-wrap{display:none;position:relative;margin-top:10px;border:1px solid var(--bordure);border-radius:10px;overflow:hidden;}
    .apercu-img-wrap img{width:100%;max-height:200px;object-fit:cover;display:block;}
    .legende-apercu{position:absolute;bottom:0;left:0;right:0;background:rgba(0,0,0,0.4);font-size:11px;color:#fff;padding:5px 10px;text-align:center;}
    .btn-retirer-img{position:absolute;top:8px;right:8px;background:rgba(255,64,88,0.85);color:#fff;border:none;border-radius:50%;width:26px;height:26px;font-size:14px;cursor:pointer;display:flex;align-items:center;justify-content:center;}
    .img-actuelle{border:1px solid var(--bordure);border-radius:10px;overflow:hidden;margin-bottom:10px;}
    .img-actuelle img{width:100%;max-height:160px;object-fit:cover;display:block;}
    .legende-img-actuelle{background:rgba(0,0,0,0.3);font-size:11px;color:#ddd;padding:5px 10px;text-align:center;}
    .case-del-img{display:flex;align-items:center;gap:8px;margin-bottom:8px;font-size:12px;color:var(--texte-muted);cursor:pointer;}
    .case-del-img input{accent-color:var(--r);cursor:pointer;}

    /* Select statut inline */
    select.sel-statut{background:var(--fond);border:1.5px solid var(--bordure-2);border-radius:6px;color:var(--texte);font-size:11px;padding:5px 9px;cursor:pointer;outline:none;font-family:'Barlow',sans-serif;}
    select.sel-statut:focus{border-color:var(--b);}

    /* État vide */
    .etat-vide{text-align:center;padding:50px 20px;color:var(--texte-muted);}
    .etat-vide .ico{font-size:36px;margin-bottom:10px;}
    .etat-vide p{font-size:13px;}

    /* ============================================================
       SECTION FOURNISSEURS
    ============================================================ */
    .grille-fournisseurs{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:16px;}
    .carte-fournisseur{background:var(--carte);border:1px solid var(--bordure);border-radius:12px;padding:20px;display:flex;gap:14px;align-items:flex-start;transition:all 0.2s;position:relative;overflow:hidden;box-shadow:0 2px 8px rgba(15,23,42,0.05);}
    .carte-fournisseur::before{content:'';position:absolute;top:0;left:0;height:100%;width:4px;background:var(--deg-b);transform:scaleY(0);transition:transform 0.25s;transform-origin:top;}
    .carte-fournisseur:hover::before{transform:scaleY(1);}
    .carte-fournisseur:hover{border-color:rgba(26,110,255,0.2);transform:translateX(4px);box-shadow:0 6px 20px rgba(15,23,42,0.08);}
    .ico-fournisseur{width:46px;height:46px;background:var(--deg-b);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;}
    .infos-fournisseur h4{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:16px;color:var(--texte);margin-bottom:5px;}
    .infos-fournisseur p{font-size:12px;color:var(--texte-muted);line-height:1.7;}
    .infos-fournisseur a{color:var(--b);text-decoration:none;font-weight:500;}
    .infos-fournisseur a:hover{color:var(--j);}
    .alerte-reappro{font-size:11px;color:#B25000;font-weight:600;margin-top:8px;background:var(--od);padding:4px 10px;border-radius:6px;display:inline-block;}

    /* ============================================================
       MODAL SUPPRESSION
    ============================================================ */
    .fond-modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,0.45);backdrop-filter:blur(4px);z-index:200;align-items:center;justify-content:center;}
    .fond-modal.visible{display:flex;}
    .boite-modal{background:var(--carte);border:1px solid var(--bordure);border-top:3px solid var(--r);border-radius:12px;padding:28px;max-width:380px;width:90%;animation:pop .2s ease;box-shadow:0 20px 60px rgba(15,23,42,0.18);}
    @keyframes pop{from{opacity:0;transform:translateY(-10px)}to{opacity:1;transform:translateY(0)}}
    .boite-modal h3{font-family:'Barlow Condensed',sans-serif;font-weight:700;font-size:18px;margin-bottom:10px;color:var(--texte);}
    .boite-modal p{font-size:13px;color:var(--texte-muted);line-height:1.6;}
    .actions-modal{display:flex;gap:10px;margin-top:22px;justify-content:flex-end;}

    @media(max-width:1100px){.grille-stats{grid-template-columns:repeat(2,1fr);}  .grille-form.trois{grid-template-columns:1fr 1fr;}}
  </style>
</head>
<body>

<!-- ════════════════════════════════════════════
     MENU LATÉRAL SOMBRE
════════════════════════════════════════════ -->
<aside class="menu-lateral">
  <div class="entete-menu">
   <div class="emplacement-logo"><img src="image_projet/logo.png"alt="mon logo"style="width:50px;height:48px"></div>
    <div>
      <div class="nom-menu">Magnong<span> Store</span></div>
      <div class="sous-nom-menu">Admin Panel</div>
    </div>
  </div>
  <nav class="nav-menu">
    <div class="etiquette-nav">Navigation</div>
    <a href="dashboard.php?section=dashboard"    class="lien-nav <?= $section==='dashboard'   ?'actif':'' ?>"><span class="ico">📊</span> Tableau de bord</a>
    <a href="dashboard.php?section=produits"     class="lien-nav <?= $section==='produits'    ?'actif':'' ?>"><span class="ico">🛞</span> Produits <span class="badge-nav j"><?= $totalProduits ?></span></a>
    <a href="dashboard.php?section=categories"   class="lien-nav <?= $section==='categories'  ?'actif':'' ?>"><span class="ico">🏷️</span> Catégories <span class="badge-nav b"><?= $totalCategories ?></span></a>
    <a href="dashboard.php?section=clients"      class="lien-nav <?= $section==='clients'     ?'actif':'' ?>"><span class="ico">👥</span> Clients <span class="badge-nav b"><?= $totalClients ?></span></a>
    <a href="dashboard.php?section=commandes"    class="lien-nav <?= $section==='commandes'   ?'actif':'' ?>"><span class="ico">📦</span> Commandes <span class="badge-nav j"><?= $totalCommandes ?></span></a>
    <a href="dashboard.php?section=fournisseurs" class="lien-nav <?= $section==='fournisseurs'?'actif':'' ?>"><span class="ico">🏭</span> Fournisseurs <span class="badge-nav b"><?= $totalFournisseurs ?></span></a>
    <?php if(count($produitsStockBas)>0): ?>
    <a href="dashboard.php?section=fournisseurs" class="lien-nav"><span class="ico">⚠️</span> Stock bas <span class="badge-nav r"><?= count($produitsStockBas) ?></span></a>
    <?php endif; ?>
  </nav>
  <div class="pied-menu">
    <div class="bloc-admin">
      <div class="avatar-admin"><?= strtoupper(substr($_SESSION['admin_name']??'A',0,1)) ?></div>
      <div><div class="nom-admin"><?= htmlspecialchars($_SESSION['admin_name']??'Admin') ?></div><div class="role-admin">Administrateur</div></div>
    </div>
    <a href="admin_logout.php" class="btn-deconnexion">🚪 Déconnexion</a>
  </div>
</aside>

<!-- ════════════════════════════════════════════
     CONTENU PRINCIPAL — fond clair dégradé
════════════════════════════════════════════ -->
<main class="zone-principale">
  <div class="barre-sup">
    <div class="barre-sup-gauche">
      <span class="titre-barre"><?php $titres=['dashboard'=>'📊 Tableau de bord','produits'=>'🛞 Produits','categories'=>'🏷️ Catégories','clients'=>'👥 Clients','commandes'=>'📦 Commandes','fournisseurs'=>'🏭 Fournisseurs']; echo $titres[$section]??'Dashboard'; ?></span>
      <span class="badge-date"><?= date('d/m/Y') ?></span>
    </div>
    <div>
      <?php if($section==='produits'):      ?><a href="dashboard.php?section=produits&add=1"      class="btn btn-j">+ Ajouter un produit</a>
      <?php elseif($section==='categories'):?><a href="dashboard.php?section=categories&add=1"    class="btn btn-b">+ Catégorie</a>
      <?php elseif($section==='clients'):   ?><a href="dashboard.php?section=clients&add=1"       class="btn btn-b">+ Client</a>
      <?php elseif($section==='fournisseurs'):?><a href="dashboard.php?section=fournisseurs&add=1" class="btn btn-b">+ Fournisseur</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="contenu">
    <?php if($message): ?><div class="alerte alerte-<?= htmlspecialchars($typeMessage) ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>

    <!-- Alerte stock bas visible partout -->
    <?php if(count($produitsStockBas)>0 && in_array($section,['dashboard','produits'])): ?>
    <div class="alerte-stock-bas">
      <span class="ico-alerte">⚠️</span>
      <div>
        <h4><?= count($produitsStockBas) ?> produit<?= count($produitsStockBas)>1?'s':'' ?> en stock bas (≤ 5 unités)</h4>
        <p>
          <?= implode(', ', array_map(fn($p) => '<strong>'.$p['nom'].'</strong> ('.$p['stock'].' restant'.(($p['fournisseur']!='—')?' — fourn. : '.$p['fournisseur']:'').')', array_slice($produitsStockBas,0,3))) ?>.
          <a href="dashboard.php?section=fournisseurs">Contacter un fournisseur →</a>
        </p>
      </div>
    </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════
         TABLEAU DE BORD
    ════════════════════════════════════ -->
    <?php if($section==='dashboard'): ?>
    <div class="grille-stats">
      <div class="carte-stat stat-j">  <div class="icone-stat-wrap j">🛞</div><div><div class="chiffre-stat j"><?= $totalProduits ?></div>  <div class="libelle-stat">Produits</div></div></div>
      <div class="carte-stat stat-b">  <div class="icone-stat-wrap b">👥</div><div><div class="chiffre-stat b"><?= $totalClients ?></div>   <div class="libelle-stat">Clients</div></div></div>
      <div class="carte-stat stat-v">  <div class="icone-stat-wrap v">📦</div><div><div class="chiffre-stat v"><?= $totalCommandes ?></div>  <div class="libelle-stat">Commandes</div></div></div>
      <div class="carte-stat stat-violet"><div class="icone-stat-wrap violet">🏷️</div><div><div class="chiffre-stat violet"><?= $totalCategories ?></div><div class="libelle-stat">Catégories</div></div></div>
      <div class="carte-stat stat-o">  <div class="icone-stat-wrap o">📊</div><div><div class="chiffre-stat o"><?= $totalStock ?></div>     <div class="libelle-stat">Unités stock</div></div></div>
      <div class="carte-stat stat-r">  <div class="icone-stat-wrap r">💰</div><div><div class="chiffre-stat r"><?= $chiffreAffaires>0?number_format($chiffreAffaires/1000,0).'K':'0' ?></div><div class="libelle-stat">CA Total (FCFA)</div></div></div>
      <div class="carte-stat stat-vert-fourn"><div class="icone-stat-wrap v">🏭</div><div><div class="chiffre-stat v"><?= $totalFournisseurs ?></div><div class="libelle-stat">Fournisseurs</div></div></div>
      <div class="carte-stat stat-vert-stock"><div class="icone-stat-wrap v">📦</div><div><div class="chiffre-stat v"><?= count($produitsStockBas) ?></div><div class="libelle-stat">Stock bas</div></div></div>
    </div>

    <!-- Derniers produits -->
    <div class="carte-section">
      <div class="entete-carte"><span class="titre-carte">Derniers produits</span><a href="dashboard.php?section=produits" class="btn btn-contour btn-sm">Voir tout</a></div>
      <div class="conteneur-tableau"><table>
        <thead><tr><th>Image</th><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Fournisseur</th></tr></thead>
        <tbody>
          <?php if(empty($listeProduits)): ?><tr><td colspan="6" style="text-align:center;color:var(--texte-muted);padding:20px">Aucun produit.</td></tr>
          <?php else: foreach(array_slice($listeProduits,0,5) as $p): ?>
          <tr>
            <td><div class="miniature"><?php if(!empty($p['image'])): ?><img src="<?= htmlspecialchars($p['image']) ?>"><?php else: ?>🛞<?php endif; ?></div></td>
            <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
            <td><span class="badge badge-j"><?= htmlspecialchars($p['categorie']) ?></span></td>
            <td><?= number_format($p['prix'],0,',',' ') ?> FCFA</td>
            <td><span class="badge <?= $p['stock']>5?'badge-v':($p['stock']>0?'badge-o':'badge-r') ?>"><?= $p['stock'] ?></span></td>
            <td><span class="badge badge-b"><?= htmlspecialchars($p['fournisseur']) ?></span></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table></div>
    </div>

    <!-- Dernières commandes -->
    <div class="carte-section" style="margin-top:22px">
      <div class="entete-carte"><span class="titre-carte">Dernières commandes</span><a href="dashboard.php?section=commandes" class="btn btn-contour btn-sm">Voir tout</a></div>
      <div class="conteneur-tableau"><table>
        <thead><tr><th>#</th><th>Client</th><th>Date</th><th>Total</th><th>Paiement</th><th>Statut</th></tr></thead>
        <tbody>
          <?php if(empty($listeCommandes)): ?><tr><td colspan="6" style="text-align:center;color:var(--texte-muted);padding:20px">Aucune commande.</td></tr>
          <?php else: foreach(array_slice($listeCommandes,0,5) as $co):
            $s=$couleursStatuts[$co['statut']]??['label'=>$co['statut'],'color'=>'#aaa','bg'=>'#eee'];
            $pm=$libellesPaiement[$co['mode_paiement']]??null;
          ?>
          <tr>
            <td><strong>#<?= $co['id'] ?></strong></td>
            <td><?= htmlspecialchars($co['prenom'].' '.$co['nom']) ?></td>
            <td><?= $co['date_commande'] ?></td>
            <td><?= $co['total']?number_format($co['total'],0,',',' ').' FCFA':'—' ?></td>
            <td><?php if($pm): ?><span class="badge-paiement"><?= $pm['icon'] ?> <?= $pm['label'] ?></span><?php else: ?>—<?php endif; ?></td>
            <td><span class="badge" style="background:<?= $s['bg'] ?>;color:<?= $s['color'] ?>"><?= $s['label'] ?></span></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table></div>
    </div>

    <!-- Derniers clients inscrits -->
    <div class="carte-section" style="margin-top:22px">
      <div class="entete-carte">
        <span class="titre-carte">Derniers clients inscrits</span>
        <a href="dashboard.php?section=clients" class="btn btn-contour btn-sm">Voir tout</a>
      </div>
      <div class="conteneur-tableau"><table>
        <thead><tr><th>Avatar</th><th>Nom complet</th><th>Email</th><th>Téléphone</th><th>Statut</th></tr></thead>
        <tbody>
          <?php if(empty($listeClients)): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--texte-muted);padding:20px">Aucun client enregistré.</td></tr>
          <?php else: foreach(array_slice($listeClients,0,5) as $c): ?>
          <tr>
            <td>
              <!-- Avatar avec initiale du client, fond vert -->
              <div style="width:36px;height:36px;background:linear-gradient(135deg,#00C896,#009970);border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:15px;color:#fff;">
                <?= strtoupper(substr($c['prenom'],0,1)) ?>
              </div>
            </td>
            <td><strong><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></strong></td>
            <td style="color:var(--texte-muted);font-size:12px"><?= htmlspecialchars($c['email']) ?></td>
            <td><?= htmlspecialchars($c['telephone']??'—') ?></td>
            <td><span class="badge badge-v">Actif</span></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table></div>
    </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════
         PRODUITS
    ════════════════════════════════════ -->
    <?php if($section==='produits'): ?>
    <?php if(isset($_GET['add'])||$produitEnEdition): ?>
    <div class="panneau-form">
      <div class="titre-form"><?= $produitEnEdition?'Modifier le <span>Produit</span>':'Nouveau <span>Produit</span>' ?></div>
      <form method="POST" action="dashboard.php?section=produits" enctype="multipart/form-data">
        <input type="hidden" name="action" value="<?= $produitEnEdition?'edit_product':'add_product' ?>"/>
        <?php if($produitEnEdition): ?><input type="hidden" name="id" value="<?= $produitEnEdition['id'] ?>"/><?php endif; ?>
        <div class="grille-form trois">
          <div class="groupe-champ"><label class="etiquette-champ">Nom du produit *</label><input type="text" name="nom" class="champ" placeholder="ex: Michelin Primacy 4" value="<?= htmlspecialchars($produitEnEdition['nom']??'') ?>" required/></div>
          <div class="groupe-champ"><label class="etiquette-champ">Catégorie *</label>
            <select name="id_categorie" class="champ" required><option value="">Choisir…</option>
              <?php foreach($listeCategories as $cat): ?><option value="<?= $cat['id_categorie'] ?>" <?= (isset($produitEnEdition)&&$produitEnEdition['id_categorie']==$cat['id_categorie'])?'selected':'' ?>><?= htmlspecialchars($cat['nom_categorie']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="groupe-champ"><label class="etiquette-champ">Fournisseur</label>
            <select name="id_fournisseur" class="champ"><option value="">Aucun</option>
              <?php foreach($listeFournisseurs as $f): ?><option value="<?= $f['id_fournisseur'] ?>" <?= (isset($produitEnEdition)&&$produitEnEdition['id_fournisseur']==$f['id_fournisseur'])?'selected':'' ?>><?= htmlspecialchars($f['nom']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="groupe-champ"><label class="etiquette-champ">Prix (FCFA) *</label><input type="number" name="prix" class="champ" placeholder="75000" value="<?= $produitEnEdition['prix']??'' ?>" step="0.01" min="0" required/></div>
          <div class="groupe-champ"><label class="etiquette-champ">Stock *</label><input type="number" name="stock" class="champ" placeholder="20" value="<?= $produitEnEdition['stock']??'' ?>" min="0" required/></div>
          <div class="groupe-champ pleine-lgr"><label class="etiquette-champ">Description</label><textarea name="description" class="champ" rows="2" placeholder="Dimensions, usage, compatibilité…"><?= htmlspecialchars($produitEnEdition['description']??'') ?></textarea></div>
          <div class="groupe-champ pleine-lgr">
            <label class="etiquette-champ">Image <?= $produitEnEdition?'(laisser vide pour garder l\'actuelle)':'' ?></label>
            <?php if($produitEnEdition&&!empty($produitEnEdition['image'])): ?>
            <div class="img-actuelle"><img src="<?= htmlspecialchars($produitEnEdition['image']) ?>"/><div class="legende-img-actuelle">Image actuelle</div></div>
            <label class="case-del-img"><input type="checkbox" name="supprimer_image" value="1" id="case-del-img"/> Supprimer l'image actuelle</label>
            <?php endif; ?>
            <div class="zone-upload" id="zone-upload">
              <input type="file" name="image" id="input-img" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewImg(this)"/>
              <div class="uz-ico">🖼️</div>
              <div class="uz-txt">Glissez ou <span>cliquez pour parcourir</span></div>
              <div class="uz-note">JPG, PNG, WEBP, GIF — max 2 Mo</div>
            </div>
            <div class="apercu-img-wrap" id="apercu-img-wrap"><img id="img-apercu" src="" alt=""/><div class="legende-apercu" id="legende-apercu"></div><button type="button" class="btn-retirer-img" onclick="retirerApercu()">✕</button></div>
          </div>
        </div>
        <div class="actions-form"><button type="submit" class="btn btn-j"><?= $produitEnEdition?'💾 Enregistrer':'+ Ajouter' ?></button><a href="dashboard.php?section=produits" class="btn btn-contour">Annuler</a></div>
      </form>
    </div>
    <?php endif; ?>
    <div class="carte-section">
      <div class="entete-carte"><span class="titre-carte">Produits (<?= $totalProduits ?>)</span></div>
      <div class="conteneur-tableau">
        <?php if(empty($listeProduits)): ?><div class="etat-vide"><div class="ico">🛞</div><p>Aucun produit.</p></div>
        <?php else: ?>
        <table><thead><tr><th>Image</th><th>#</th><th>Nom</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Fournisseur</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($listeProduits as $p): ?>
          <tr>
            <td><div class="miniature"><?php if(!empty($p['image'])): ?><img src="<?= htmlspecialchars($p['image']) ?>"><?php else: ?>🛞<?php endif; ?></div></td>
            <td><?= $p['id'] ?></td>
            <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
            <td><span class="badge badge-j"><?= htmlspecialchars($p['categorie']) ?></span></td>
            <td><?= number_format($p['prix'],0,',',' ') ?> FCFA</td>
            <td><span class="badge <?= $p['stock']>10?'badge-v':($p['stock']>5?'badge-o':'badge-r') ?>"><?= $p['stock'] ?></span></td>
            <td><?php if($p['fournisseur']!='—'): ?><span class="badge badge-b"><?= htmlspecialchars($p['fournisseur']) ?></span><?php else: ?><span style="color:var(--texte-muted);font-size:12px">—</span><?php endif; ?></td>
            <td><div class="actions-tab">
              <a href="dashboard.php?section=produits&edit_product=<?= $p['id'] ?>" class="btn btn-contour btn-sm">✏️</a>
              <button class="btn btn-danger btn-sm" onclick="ouvrirSuppr('product',<?= $p['id'] ?>,'<?= htmlspecialchars(addslashes($p['nom'])) ?>')">🗑</button>
            </div></td>
          </tr>
          <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════
         CATÉGORIES
    ════════════════════════════════════ -->
    <?php if($section==='categories'): ?>
    <?php if(isset($_GET['add'])||$categorieEnEdition): ?>
    <div class="panneau-form">
      <div class="titre-form"><?= $categorieEnEdition?'Modifier la <span>Catégorie</span>':'Nouvelle <span>Catégorie</span>' ?></div>
      <form method="POST" action="dashboard.php?section=categories">
        <input type="hidden" name="action" value="<?= $categorieEnEdition?'edit_categorie':'add_categorie' ?>"/>
        <?php if($categorieEnEdition): ?><input type="hidden" name="id" value="<?= $categorieEnEdition['id_categorie'] ?>"/><?php endif; ?>
        <div class="grille-form"><div class="groupe-champ pleine-lgr"><label class="etiquette-champ">Nom de la catégorie *</label><input type="text" name="nom_categorie" class="champ" placeholder="ex: Pneu Été" value="<?= htmlspecialchars($categorieEnEdition['nom_categorie']??'') ?>" required/></div></div>
        <div class="actions-form"><button type="submit" class="btn btn-b"><?= $categorieEnEdition?'💾 Enregistrer':'+ Ajouter' ?></button><a href="dashboard.php?section=categories" class="btn btn-contour">Annuler</a></div>
      </form>
    </div>
    <?php endif; ?>
    <div class="carte-section">
      <div class="entete-carte"><span class="titre-carte">Catégories (<?= $totalCategories ?>)</span></div>
      <div class="conteneur-tableau">
        <?php if(empty($listeCategories)): ?><div class="etat-vide"><div class="ico">🏷️</div><p>Aucune catégorie.</p></div>
        <?php else: ?>
        <table><thead><tr><th>#</th><th>Nom</th><th>Nb produits</th><th>Actions</th></tr></thead><tbody>
          <?php foreach($listeCategories as $cat): $nb=count(array_filter($listeProduits,fn($p)=>$p['id_categorie']==$cat['id_categorie'])); ?>
          <tr><td><?= $cat['id_categorie'] ?></td><td><strong><?= htmlspecialchars($cat['nom_categorie']) ?></strong></td><td><span class="badge badge-j"><?= $nb ?> produit<?= $nb>1?'s':'' ?></span></td>
          <td><div class="actions-tab"><a href="dashboard.php?section=categories&edit_categorie=<?= $cat['id_categorie'] ?>" class="btn btn-contour btn-sm">✏️</a><button class="btn btn-danger btn-sm" onclick="ouvrirSuppr('categorie',<?= $cat['id_categorie'] ?>,'<?= htmlspecialchars(addslashes($cat['nom_categorie'])) ?>')">🗑</button></div></td></tr>
          <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════
         CLIENTS
    ════════════════════════════════════ -->
    <?php if($section==='clients'): ?>
    <?php if(isset($_GET['add'])||$clientEnEdition): ?>
    <div class="panneau-form">
      <div class="titre-form"><?= $clientEnEdition?'Modifier le <span>Client</span>':'Nouveau <span>Client</span>' ?></div>
      <form method="POST" action="dashboard.php?section=clients">
        <input type="hidden" name="action" value="<?= $clientEnEdition?'edit_client':'add_client' ?>"/>
        <?php if($clientEnEdition): ?><input type="hidden" name="id" value="<?= $clientEnEdition['id'] ?>"/><?php endif; ?>
        <div class="grille-form">
          <div class="groupe-champ"><label class="etiquette-champ">Prénom *</label><input type="text" name="prenom" class="champ" value="<?= htmlspecialchars($clientEnEdition['prenom']??'') ?>" required/></div>
          <div class="groupe-champ"><label class="etiquette-champ">Nom *</label><input type="text" name="nom" class="champ" value="<?= htmlspecialchars($clientEnEdition['nom']??'') ?>" required/></div>
          <div class="groupe-champ"><label class="etiquette-champ">Email *</label><input type="email" name="email" class="champ" value="<?= htmlspecialchars($clientEnEdition['email']??'') ?>" required/></div>
          <div class="groupe-champ"><label class="etiquette-champ">Téléphone</label><input type="tel" name="telephone" class="champ" value="<?= htmlspecialchars($clientEnEdition['telephone']??'') ?>"/></div>
          <?php if(!$clientEnEdition): ?><div class="groupe-champ pleine-lgr"><label class="etiquette-champ">Mot de passe *</label><input type="password" name="mot_de_passe" class="champ" placeholder="Minimum 8 caractères" required minlength="8"/></div><?php endif; ?>
        </div>
        <div class="actions-form"><button type="submit" class="btn btn-b"><?= $clientEnEdition?'💾 Enregistrer':'+ Ajouter' ?></button><a href="dashboard.php?section=clients" class="btn btn-contour">Annuler</a></div>
      </form>
    </div>
    <?php endif; ?>
    <div class="carte-section">
      <div class="entete-carte"><span class="titre-carte">Clients (<?= $totalClients ?>)</span></div>
      <div class="conteneur-tableau">
        <?php if(empty($listeClients)): ?><div class="etat-vide"><div class="ico">👥</div><p>Aucun client.</p></div>
        <?php else: ?>
        <table><thead><tr><th>#</th><th>Nom complet</th><th>Email</th><th>Téléphone</th><th>Actions</th></tr></thead><tbody>
          <?php foreach($listeClients as $c): ?>
          <tr><td><?= $c['id'] ?></td><td><strong><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></strong></td><td><?= htmlspecialchars($c['email']) ?></td><td><?= htmlspecialchars($c['telephone']??'—') ?></td>
          <td><div class="actions-tab"><a href="dashboard.php?section=clients&edit_client=<?= $c['id'] ?>" class="btn btn-contour btn-sm">✏️</a><button class="btn btn-danger btn-sm" onclick="ouvrirSuppr('client',<?= $c['id'] ?>,'<?= htmlspecialchars(addslashes($c['prenom'].' '.$c['nom'])) ?>')">🗑</button></div></td></tr>
          <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════
         COMMANDES — toutes les commandes BDD
    ════════════════════════════════════ -->
    <?php if($section==='commandes'): ?>
    <div class="carte-section">
      <div class="entete-carte"><span class="titre-carte">Toutes les commandes (<?= $totalCommandes ?>)</span></div>
      <div class="conteneur-tableau">
        <?php if(empty($listeCommandes)): ?><div class="etat-vide"><div class="ico">📦</div><p>Aucune commande enregistrée.</p></div>
        <?php else: ?>
        <table><thead><tr><th>#</th><th>Client</th><th>Email</th><th>Date</th><th>Articles</th><th>Total</th><th>Paiement</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach($listeCommandes as $co):
            $s=$couleursStatuts[$co['statut']]??['label'=>$co['statut'],'color'=>'#aaa','bg'=>'#eee'];
            $pm=$libellesPaiement[$co['mode_paiement']]??null;
          ?>
          <tr>
            <td><strong>#<?= $co['id'] ?></strong></td>
            <td><?= htmlspecialchars($co['prenom'].' '.$co['nom']) ?></td>
            <td style="color:var(--texte-muted);font-size:12px"><?= htmlspecialchars($co['email']) ?></td>
            <td><?= $co['date_commande'] ?></td>
            <td><span class="badge badge-gris"><?= $co['nb_articles'] ?></span></td>
            <td><strong><?= $co['total']?number_format($co['total'],0,',',' ').' FCFA':'—' ?></strong></td>
            <td><?php if($pm): ?><span class="badge-paiement"><?= $pm['icon'] ?> <?= $pm['label'] ?></span><?php else: ?><span style="color:var(--texte-muted)">—</span><?php endif; ?></td>
            <td>
              <form method="POST" action="dashboard.php?section=commandes" style="display:inline">
                <input type="hidden" name="action" value="update_statut"/>
                <input type="hidden" name="id" value="<?= $co['id'] ?>"/>
                <select name="statut" class="sel-statut" onchange="this.form.submit()">
                  <?php foreach($couleursStatuts as $val=>$info): ?><option value="<?= $val ?>" <?= $co['statut']===$val?'selected':'' ?>><?= $info['label'] ?></option><?php endforeach; ?>
                </select>
              </form>
            </td>
            <td><button class="btn btn-danger btn-sm" onclick="ouvrirSuppr('commande',<?= $co['id'] ?>,'commande #<?= $co['id'] ?>')">🗑</button></td>
          </tr>
          <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- ════════════════════════════════════
         FOURNISSEURS
         Affiche les contacts à appeler si
         le stock est insuffisant
    ════════════════════════════════════ -->
    <?php if($section==='fournisseurs'): ?>

    <?php if(count($produitsStockBas)>0): ?>
    <div class="alerte-stock-bas">
      <span class="ico-alerte">📞</span>
      <div>
        <h4><?= count($produitsStockBas) ?> produit<?= count($produitsStockBas)>1?'s':'' ?> à réapprovisionner</h4>
        <p>Contactez le fournisseur concerné pour passer une nouvelle commande de réapprovisionnement.</p>
      </div>
    </div>
    <?php endif; ?>

    <?php if(isset($_GET['add'])||$fournisseurEnEdition): ?>
    <div class="panneau-form">
      <div class="titre-form"><?= $fournisseurEnEdition?'Modifier le <span>Fournisseur</span>':'Nouveau <span>Fournisseur</span>' ?></div>
      <form method="POST" action="dashboard.php?section=fournisseurs">
        <input type="hidden" name="action" value="<?= $fournisseurEnEdition?'edit_fournisseur':'add_fournisseur' ?>"/>
        <?php if($fournisseurEnEdition): ?><input type="hidden" name="id" value="<?= $fournisseurEnEdition['id_fournisseur'] ?>"/><?php endif; ?>
        <div class="grille-form">
          <div class="groupe-champ"><label class="etiquette-champ">Nom du fournisseur *</label><input type="text" name="nom" class="champ" placeholder="ex: Michelin Cameroun" value="<?= htmlspecialchars($fournisseurEnEdition['nom']??'') ?>" required/></div>
          <div class="groupe-champ"><label class="etiquette-champ">Personne contact</label><input type="text" name="contact" class="champ" placeholder="Prénom Nom" value="<?= htmlspecialchars($fournisseurEnEdition['contact']??'') ?>"/></div>
          <div class="groupe-champ"><label class="etiquette-champ">Email</label><input type="email" name="email" class="champ" placeholder="fournisseur@email.com" value="<?= htmlspecialchars($fournisseurEnEdition['email']??'') ?>"/></div>
          <div class="groupe-champ"><label class="etiquette-champ">Téléphone</label><input type="tel" name="tel" class="champ" placeholder="+237 6XX XXX XXX" value="<?= htmlspecialchars($fournisseurEnEdition['tel']??'') ?>"/></div>
          <div class="groupe-champ pleine-lgr"><label class="etiquette-champ">Adresse</label><input type="text" name="adresse" class="champ" placeholder="Ville, quartier" value="<?= htmlspecialchars($fournisseurEnEdition['adresse']??'') ?>"/></div>
        </div>
        <div class="actions-form"><button type="submit" class="btn btn-b"><?= $fournisseurEnEdition?'💾 Enregistrer':'+ Ajouter' ?></button><a href="dashboard.php?section=fournisseurs" class="btn btn-contour">Annuler</a></div>
      </form>
    </div>
    <?php endif; ?>

    <!-- Cartes fournisseurs -->
    <div class="grille-fournisseurs">
      <?php if(empty($listeFournisseurs)): ?><div class="etat-vide"><div class="ico">🏭</div><p>Aucun fournisseur enregistré.<br>Ajoutez-en un pour pouvoir les contacter lors d'un manque de stock.</p></div>
      <?php else: foreach($listeFournisseurs as $f):
        $prodsBas = array_filter($listeProduits, fn($p)=>$p['id_fournisseur']==$f['id_fournisseur']&&$p['stock']<=5);
      ?>
      <div class="carte-fournisseur">
        <div class="ico-fournisseur">🏭</div>
        <div class="infos-fournisseur" style="flex:1">
          <h4><?= htmlspecialchars($f['nom']) ?></h4>
          <?php if(!empty($f['contact'])): ?><p>👤 <?= htmlspecialchars($f['contact']) ?></p><?php endif; ?>
          <?php if(!empty($f['tel'])): ?><p>📞 <a href="tel:<?= htmlspecialchars($f['tel']) ?>"><?= htmlspecialchars($f['tel']) ?></a></p><?php endif; ?>
          <?php if(!empty($f['email'])): ?><p>✉️ <a href="mailto:<?= htmlspecialchars($f['email']) ?>"><?= htmlspecialchars($f['email']) ?></a></p><?php endif; ?>
          <?php if(!empty($f['adresse'])): ?><p>📍 <?= htmlspecialchars($f['adresse']) ?></p><?php endif; ?>
          <?php if(count($prodsBas)>0): ?>
          <span class="alerte-reappro">⚠️ <?= count($prodsBas) ?> produit<?= count($prodsBas)>1?'s':'' ?> à réapprovisionner</span>
          <?php endif; ?>
          <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;">
            <?php if(!empty($f['tel'])): ?><a href="tel:<?= htmlspecialchars($f['tel']) ?>" class="btn btn-b btn-sm">📞 Appeler</a><?php endif; ?>
            <?php if(!empty($f['email'])): ?><a href="mailto:<?= htmlspecialchars($f['email']) ?><?= count($prodsBas)>0?'?subject=Réapprovisionnement urgent — '.implode(', ',array_map(fn($p)=>$p['nom'],array_slice($prodsBas,0,3))):'' ?>" class="btn btn-contour btn-sm">✉️ Email</a><?php endif; ?>
          </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:6px;flex-shrink:0">
          <a href="dashboard.php?section=fournisseurs&edit_fournisseur=<?= $f['id_fournisseur'] ?>" class="btn btn-contour btn-sm">✏️</a>
          <button class="btn btn-danger btn-sm" onclick="ouvrirSuppr('fournisseur',<?= $f['id_fournisseur'] ?>,'<?= htmlspecialchars(addslashes($f['nom'])) ?>')">🗑</button>
        </div>
      </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- Tableau état des stocks par fournisseur -->
    <?php if(!empty($listeProduits)&&!empty($listeFournisseurs)): ?>
    <div class="carte-section" style="margin-top:22px">
      <div class="entete-carte"><span class="titre-carte">État des stocks par fournisseur</span></div>
      <div class="conteneur-tableau"><table>
        <thead><tr><th>Produit</th><th>Stock actuel</th><th>Fournisseur</th><th>Contact</th><th>État</th></tr></thead>
        <tbody>
          <?php foreach($listeProduits as $p):
            $fourn=null; foreach($listeFournisseurs as $f){ if($f['id_fournisseur']==$p['id_fournisseur']){$fourn=$f;break;} }
          ?>
          <tr>
            <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
            <td><span class="badge <?= $p['stock']>10?'badge-v':($p['stock']>5?'badge-o':'badge-r') ?>"><?= $p['stock'] ?> unité<?= $p['stock']>1?'s':'' ?></span></td>
            <td><?= $fourn?'<span class="badge badge-b">'.htmlspecialchars($fourn['nom']).'</span>':'<span style="color:var(--texte-muted)">Non assigné</span>' ?></td>
            <td><?php if($fourn&&!empty($fourn['tel'])): ?><a href="tel:<?= htmlspecialchars($fourn['tel']) ?>" style="color:var(--b);text-decoration:none;font-size:12px">📞 <?= htmlspecialchars($fourn['tel']) ?></a><?php else: ?>—<?php endif; ?></td>
            <td>
              <?php if($p['stock']==0): ?><span class="badge badge-r">🔴 Rupture !</span>
              <?php elseif($p['stock']<=5): ?><span class="badge badge-o">⚠️ Stock bas</span>
              <?php elseif($p['stock']<=10): ?><span class="badge" style="background:rgba(255,152,0,0.1);color:#B25E00">📉 À surveiller</span>
              <?php else: ?><span class="badge badge-v">✅ OK</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

  </div><!-- fin contenu -->
</main>

<!-- MODAL SUPPRESSION -->
<div class="fond-modal" id="modal-suppr">
  <div class="boite-modal">
    <h3>🗑 Confirmer la suppression</h3>
    <p id="texte-suppr">Cette action est irréversible.</p>
    <div class="actions-modal">
      <button class="btn btn-contour" onclick="fermerSuppr()">Annuler</button>
      <form method="POST" action="dashboard.php" id="form-suppr" style="display:inline">
        <input type="hidden" name="action" id="action-suppr"/>
        <input type="hidden" name="id" id="id-suppr"/>
        <button type="submit" class="btn btn-danger">Supprimer</button>
      </form>
    </div>
  </div>
</div>

<script>
  // Modal suppression
  function ouvrirSuppr(type, id, nom) {
    document.getElementById('texte-suppr').textContent = 'Supprimer "'+nom+'" ? Cette action est irréversible.';
    document.getElementById('action-suppr').value = 'delete_'+type;
    document.getElementById('id-suppr').value = id;
    document.getElementById('modal-suppr').classList.add('visible');
  }
  function fermerSuppr() { document.getElementById('modal-suppr').classList.remove('visible'); }
  document.getElementById('modal-suppr').addEventListener('click', function(e){ if(e.target===this) fermerSuppr(); });

  // Aperçu image upload
  function previewImg(input) {
    const f = input.files[0]; if(!f) return;
    if(f.size>2*1024*1024){ alert('⚠️ Image trop lourde (max 2 Mo).'); input.value=''; return; }
    const r = new FileReader();
    r.onload = e => {
      document.getElementById('img-apercu').src = e.target.result;
      document.getElementById('legende-apercu').textContent = f.name+' ('+(f.size/1024).toFixed(0)+' Ko)';
      document.getElementById('apercu-img-wrap').style.display = 'block';
    };
    r.readAsDataURL(f);
  }
  function retirerApercu() { document.getElementById('input-img').value=''; document.getElementById('apercu-img-wrap').style.display='none'; }

  // Drag & drop zone upload
  const zu = document.getElementById('zone-upload');
  if(zu) {
    zu.addEventListener('dragover', e=>{ e.preventDefault(); zu.classList.add('dragover'); });
    zu.addEventListener('dragleave', ()=>zu.classList.remove('dragover'));
    zu.addEventListener('drop', e=>{ e.preventDefault(); zu.classList.remove('dragover'); const inp=document.getElementById('input-img'); inp.files=e.dataTransfer.files; previewImg(inp); });
    const dc = document.getElementById('case-del-img');
    if(dc) document.getElementById('input-img').addEventListener('change', function(){ if(this.files.length>0) dc.checked=false; });
  }
</script>
</body>
</html>