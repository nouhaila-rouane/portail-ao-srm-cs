<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$erreurs = [];
$succes = false;
$peutModifier = ($_SESSION['admin_role'] ?? 'complet') !== 'consultation';

// ---- AO cloturés sans resultat encore publié ----
$aoDisponibles = $pdo->query("
    SELECT a.id_appel_offres, a.numero_ao, a.objet
    FROM AppelOffres a
    LEFT JOIN Resultat r ON r.id_appel_offres = a.id_appel_offres
    WHERE r.id_resultat IS NULL
    ORDER BY a.numero_ao
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$peutModifier) {
        $erreurs[] = "Votre compte est en consultation seule, vous n'avez pas le droit de publier un résultat.";
    } else {
    $idAO                = (int) ($_POST['aoSelect'] ?? 0);
    $dateAchevement       = $_POST['dateAchevement'] ?? '';
    $entrepriseAttrib     = trim($_POST['entrepriseAttributaire'] ?? '');
    $montantMarche        = $_POST['montantMarche'] ?? '';
    $dateAttribution      = $_POST['dateAttribution'] ?? '';
    $nbOffres             = $_POST['nbOffres'] ?: null;
    $canevas              = trim($_POST['canevas'] ?? '');

    if ($idAO <= 0 || $dateAchevement === '' || $entrepriseAttrib === '' || $montantMarche === '' || $dateAttribution === '') {
        $erreurs[] = "Merci de remplir tous les champs obligatoires.";
    }

    if (empty($erreurs)) {
        // La date d'affichage = date d'achevement + 30 jours restants a compter, on stocke la date de debut d'affichage = date d'achevement
        $pdo->prepare("INSERT INTO Resultat
            (date_affichage, entreprise_attributaire, montant_marche, date_attribution, nb_offres_recues, contenu, id_appel_offres)
            VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$dateAchevement, $entrepriseAttrib, $montantMarche, $dateAttribution, $nbOffres, $canevas ?: null, $idAO]);

        // ---- Cloturer l'AO ----
        $pdo->prepare("UPDATE AppelOffres SET statut = 'cloture' WHERE id_appel_offres = ?")->execute([$idAO]);

        $succes = true;
        // Rafraichir la liste des AO disponibles pour le prochain formulaire
        $aoDisponibles = $pdo->query("
            SELECT a.id_appel_offres, a.numero_ao, a.objet
            FROM AppelOffres a
            LEFT JOIN Resultat r ON r.id_appel_offres = a.id_appel_offres
            WHERE r.id_resultat IS NULL
            ORDER BY a.numero_ao
        ")->fetchAll();
    }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Publier les résultats — Espace Administrateur SRM-CS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
<style>
  .admin-shell{ display:flex; min-height:100vh; }
  .admin-sidebar{
    width:230px; background:var(--primary); color:#fff; flex-shrink:0;
    padding:1.5rem 1rem;
  }
  .admin-sidebar a{
    display:flex; align-items:center; gap:0.6rem;
    color:#cddbe8; text-decoration:none; padding:0.6rem 0.8rem;
    border-radius:8px; font-size:0.92rem; margin-bottom:0.2rem;
  }
  .admin-sidebar a.active, .admin-sidebar a:hover{ background:rgba(255,255,255,0.12); color:#fff; }
  .admin-main{ flex:1; background:var(--bg); }
  .admin-toggle-btn{
    display:none; background:none; border:1px solid rgba(255,255,255,0.3);
    color:#fff; font-size:0.9rem; border-radius:8px; padding:0.4rem 0.8rem; margin-bottom:1rem;
  }
  @media (max-width: 767.98px){
    .admin-shell{ flex-direction:column; }
    .admin-sidebar{ width:100%; padding:1rem; }
    .admin-sidebar nav{ display:none !important; }
    .admin-toggle-btn{ display:inline-block; }
  }
  .section-title{
    font-family: var(--font-heading); color: var(--primary);
    font-size:1rem; font-weight:700; margin: 1.6rem 0 1rem;
    padding-bottom:0.5rem; border-bottom:2px solid var(--border);
  }
  .alert-info-30j{
    background: rgba(30,110,156,0.06); border:1px solid rgba(30,110,156,0.15);
    color:var(--primary); border-radius:var(--radius); padding:0.9rem 1.1rem; font-size:0.88rem;
  }
</style>
</head>
<body>

<div class="admin-shell">

  <aside class="admin-sidebar">
    <div class="d-flex align-items-center gap-2 mb-4">
      <span style="background:#fff; border-radius:8px; padding:4px 6px; display:inline-flex;"><img src="assets/logo-srm.png" alt="SRM-CS" style="height:52px;"></span>
      <div>
        <div class="fw-bold">SRM-CS</div>
        <div class="small" style="color:#a9c0d6;">Espace Admin</div>
      </div>
    </div>
    <button class="admin-toggle-btn" onclick="var n=document.getElementById('adminNav'); var cur=getComputedStyle(n).display; n.style.setProperty('display', cur==='none' ? 'flex' : 'none', 'important');">
      <i class="bi bi-list"></i> Menu
    </button>
    <nav class="d-flex flex-column" id="adminNav">
      <a href="admin-creer-ao.php"><i class="bi bi-plus-circle"></i> Créer un AO</a>
      <a href="admin-inscriptions.php"><i class="bi bi-person-check"></i> Valider inscriptions</a>
      <a href="admin-telechargements.php"><i class="bi bi-list-check"></i> Liste des téléchargements</a>
      <a href="admin-resultats.php" class="active"><i class="bi bi-trophy"></i> Publier résultats</a>
      <a href="admin-liste-ao.php"><i class="bi bi-folder2-open"></i> Gérer les AO</a>
      <a href="admin-comptes.html"><i class="bi bi-people"></i> Gérer les administrateurs</a>
    </nav>
    <hr style="border-color:rgba(255,255,255,0.15);">
    <a href="logout.php"><i class="bi bi-box-arrow-left"></i> Déconnexion</a>
  </aside>

  <main class="admin-main">
    <div class="container-fluid px-4 py-4">
      <h1 class="h4 mb-1">Publier les résultats d'un appel d'offres</h1>
      <p class="text-muted small mb-4">À remplir une fois l'AO adjugé, selon le canevas en vigueur</p>

      <?php if (!$peutModifier): ?>
        <div class="alert alert-warning small"><i class="bi bi-eye me-1"></i>Votre compte est en <strong>consultation seule</strong> — vous pouvez voir mais pas publier de résultat.</div>
      <?php endif; ?>

      <?php if ($succes): ?>
        <div class="alert alert-success">
          <i class="bi bi-check-circle me-1"></i>
          Résultat publié avec succès. Il sera visible par les candidats pendant 30 jours, et l'AO est maintenant clôturé.
        </div>
      <?php endif; ?>

      <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger">
          <ul class="mb-0"><?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <div class="alert-info-30j mb-4">
        <i class="bi bi-info-circle me-1"></i>
        Le résultat sera affiché aux candidats pendant <strong>30 jours</strong> à partir de la date d'achèvement
        des travaux de la Commission d'Appel d'Offres.
      </div>

      <?php if (empty($aoDisponibles)): ?>
        <div class="card-lydec p-4 text-center text-muted">
          Aucun appel d'offres en attente de résultat pour le moment.
        </div>
      <?php else: ?>
      <form class="card-lydec p-4 p-md-5" method="POST" action="admin-resultats.php">

        <h2 class="section-title">Appel d'offres concerné</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="aoSelect">Sélectionner l'AO adjugé</label>
            <select class="form-select" name="aoSelect" id="aoSelect" required>
              <option value="" selected disabled>Choisir un AO...</option>
              <?php foreach ($aoDisponibles as $ao): ?>
                <option value="<?= $ao['id_appel_offres'] ?>"><?= htmlspecialchars($ao['numero_ao'] . ' — ' . $ao['objet']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dateAchevement">Date d'achèvement des travaux de la CAO</label>
            <input type="date" class="form-control" name="dateAchevement" id="dateAchevement" required>
          </div>
        </div>

        <h2 class="section-title">Résultat de l'appel d'offres</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="entrepriseAttributaire">Entreprise attributaire</label>
            <input type="text" class="form-control" name="entrepriseAttributaire" id="entrepriseAttributaire" placeholder="Nom de l'entreprise retenue" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="montantMarche">Montant du marché (DH TTC)</label>
            <input type="number" step="0.01" class="form-control" name="montantMarche" id="montantMarche" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dateAttribution">Date d'attribution</label>
            <input type="date" class="form-control" name="dateAttribution" id="dateAttribution" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="nbOffres">Nombre d'offres reçues</label>
            <input type="number" class="form-control" name="nbOffres" id="nbOffres">
          </div>
        </div>

        <h2 class="section-title">État de synthèse (canevas en vigueur)</h2>
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label" for="canevas">Commentaire / détail de l'attribution</label>
            <textarea class="form-control" name="canevas" id="canevas" rows="4" placeholder="Résumé de la décision de la Commission d'Appel d'Offres..."></textarea>
          </div>
        </div>

        <div class="d-flex gap-3 mt-4">
          <button type="submit" class="btn btn-accent px-4">Publier le résultat</button>
          <a href="admin-liste-ao.php" class="btn btn-outline-primary-lydec px-4">Annuler</a>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>
