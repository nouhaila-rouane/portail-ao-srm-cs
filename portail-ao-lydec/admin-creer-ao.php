<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}
$peutModifier = ($_SESSION['admin_role'] ?? 'complet') !== 'consultation';

$erreurs = [];
$succes = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['numeroAO'])) {

    if (!$peutModifier) {
        $erreurs[] = "Votre compte est en consultation seule, vous n'avez pas le droit de créer un appel d'offres.";
    } else {

    $numeroAO            = trim($_POST['numeroAO'] ?? '');
    $objet                = trim($_POST['objet'] ?? '');
    $journaux             = trim($_POST['journaux'] ?? '');
    $dateVisite           = $_POST['dateVisite'] ?: null;
    $datePublication      = $_POST['datePublication'] ?? '';
    $dateRetrait          = $_POST['dateRetrait'] ?? '';
    $montantCaution       = $_POST['montantCaution'] ?? '';
    $montantEstimation    = $_POST['montantEstimation'] ?? '';
    $dateLimiteDepot      = $_POST['dateLimiteDepot'] ?? '';
    $dateOuverturePlis    = $_POST['dateOuverturePlis'] ?? '';
    $dateReport           = $_POST['dateReport'] ?: null;
    $journauxReport       = trim($_POST['journauxReport'] ?? '') ?: null;
    $dateLimiteDepotReport   = $_POST['dateLimiteDepotReport'] ?: null;
    $dateOuverturePlisReport = $_POST['dateOuverturePlisReport'] ?: null;

    // ---- Validations simples ----
    if ($numeroAO === '' || $objet === '' || $datePublication === '' || $dateRetrait === '' ||
        $montantCaution === '' || $montantEstimation === '' || $dateLimiteDepot === '' || $dateOuverturePlis === '') {
        $erreurs[] = "Merci de remplir tous les champs obligatoires.";
    }

    // ---- Verifier que le numero AO n'existe pas deja ----
    if (empty($erreurs)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM AppelOffres WHERE numero_ao = ?");
        $stmt->execute([$numeroAO]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs[] = "Ce numéro d'appel d'offres existe déjà.";
        }
    }

    // ---- Gestion du fichier PDF ----
    $nomFichier = null;
    if (empty($erreurs)) {
        if (!isset($_FILES['fichierAO']) || $_FILES['fichierAO']['error'] !== UPLOAD_ERR_OK) {
            $erreurs[] = "Merci de joindre le dossier de l'appel d'offres (PDF).";
        } else {
            $extension = strtolower(pathinfo($_FILES['fichierAO']['name'], PATHINFO_EXTENSION));
            if ($extension !== 'pdf') {
                $erreurs[] = "Le dossier doit être un fichier PDF.";
            } else {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0755, true);
                }
                $nomFichier = $numeroAO . '_' . time() . '.pdf';
                move_uploaded_file($_FILES['fichierAO']['tmp_name'], 'uploads/' . $nomFichier);
            }
        }
    }

    // ---- Calcul automatique de la date de suppression = J+1 apres ouverture des plis ----
    if (empty($erreurs)) {
        $dateSuppression = date('Y-m-d', strtotime($dateOuverturePlis . ' +1 day'));

        try {
            $pdo->prepare("INSERT INTO AppelOffres
                (numero_ao, objet, journaux_publication, date_visite_lieux, date_publication, date_retrait,
                 date_suppression, montant_caution, montant_estimation, date_limite_depot, date_ouverture_plis,
                 date_report, journaux_report, date_limite_depot_report, date_ouverture_plis_report,
                 statut, fichier_dossier, id_administrateur)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ouvert', ?, ?)")
                ->execute([
                    $numeroAO, $objet, $journaux ?: null, $dateVisite, $datePublication, $dateRetrait,
                    $dateSuppression, $montantCaution, $montantEstimation, $dateLimiteDepot, $dateOuverturePlis,
                    $dateReport, $journauxReport, $dateLimiteDepotReport, $dateOuverturePlisReport,
                    $nomFichier, $_SESSION['admin_id']
                ]);
            $succes = true;
        } catch (Exception $e) {
            $erreurs[] = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Créer un AO — Espace Administrateur SRM-CS</title>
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
      <a href="admin-creer-ao.php" class="active"><i class="bi bi-plus-circle"></i> Créer un AO</a>
      <a href="admin-inscriptions.php"><i class="bi bi-person-check"></i> Valider inscriptions</a>
      <a href="admin-telechargements.php"><i class="bi bi-list-check"></i> Liste des téléchargements</a>
      <a href="admin-resultats.php"><i class="bi bi-trophy"></i> Publier résultats</a>
      <a href="admin-liste-ao.php"><i class="bi bi-folder2-open"></i> Gérer les AO</a>
      <a href="admin-comptes.php"><i class="bi bi-people"></i> Gérer les administrateurs</a>
    </nav>
    <hr style="border-color:rgba(255,255,255,0.15);">
    <a href="logout.php"><i class="bi bi-box-arrow-left"></i> Déconnexion</a>
  </aside>

  <main class="admin-main">
    <div class="container-fluid px-4 py-4">
      <h1 class="h4 mb-1">Créer un appel d'offres</h1>
      <p class="text-muted small mb-4">Renseignez les informations avant publication sur le site</p>

      <?php if ($succes): ?>
        <div class="alert alert-success">
          <i class="bi bi-check-circle me-1"></i>
          Appel d'offres <strong><?= htmlspecialchars($numeroAO) ?></strong> publié avec succès.
          Il apparaît maintenant dans la liste des AO disponibles côté candidat.
        </div>
      <?php endif; ?>

      <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form class="card-lydec p-4 p-md-5" method="POST" action="admin-creer-ao.php" enctype="multipart/form-data">

        <h2 class="section-title">Informations principales</h2>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="numeroAO">N° Appel d'offres</label>
            <input type="text" class="form-control" name="numeroAO" id="numeroAO" placeholder="AO-2026-0XX" required>
          </div>
          <div class="col-md-8">
            <label class="form-label" for="objet">Objet</label>
            <input type="text" class="form-control" name="objet" id="objet" placeholder="Ex : Travaux de réhabilitation réseau assainissement" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="journaux">Journaux de publication</label>
            <input type="text" class="form-control" name="journaux" id="journaux" placeholder="Ex : Le Matin, L'Économiste">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dateVisite">Date de visite des lieux (si applicable)</label>
            <input type="datetime-local" class="form-control" name="dateVisite" id="dateVisite">
          </div>
        </div>

        <h2 class="section-title">Publication et retrait du dossier</h2>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="datePublication">Date &amp; heure de publication</label>
            <input type="datetime-local" class="form-control" name="datePublication" id="datePublication" required>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="dateRetrait">Date de retrait du dossier</label>
            <input type="date" class="form-control" name="dateRetrait" id="dateRetrait" required>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="dateSuppression">Date de suppression (calculée : J+1 après ouverture des plis)</label>
            <input type="text" class="form-control" id="dateSuppression" readonly placeholder="Calculée automatiquement" style="background:#f1f3f6;">
          </div>
        </div>

        <h2 class="section-title">Montants</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="montantCaution">Montant de la caution provisoire (DH)</label>
            <input type="number" step="0.01" class="form-control" name="montantCaution" id="montantCaution" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="montantEstimation">Montant de l'estimation du projet (DH TTC)</label>
            <input type="number" step="0.01" class="form-control" name="montantEstimation" id="montantEstimation" required>
          </div>
        </div>

        <h2 class="section-title">Dépôt et ouverture des plis</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="dateLimiteDepot">Date &amp; heure limite de dépôt des offres (BO)</label>
            <input type="datetime-local" class="form-control" name="dateLimiteDepot" id="dateLimiteDepot" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dateOuverturePlis">Date d'ouverture publique des plis</label>
            <input type="datetime-local" class="form-control" name="dateOuverturePlis" id="dateOuverturePlis" required>
          </div>
        </div>

        <h2 class="section-title">En cas de report <span class="fw-normal text-muted" style="font-family:var(--font-body); font-size:0.8rem;">(à remplir uniquement si l'AO est reporté)</span></h2>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="dateReport">Date de report</label>
            <input type="date" class="form-control" name="dateReport" id="dateReport">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="journauxReport">Journaux de report</label>
            <input type="text" class="form-control" name="journauxReport" id="journauxReport">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dateLimiteDepotReport">Date &amp; heure limite de dépôt après report</label>
            <input type="datetime-local" class="form-control" name="dateLimiteDepotReport" id="dateLimiteDepotReport">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dateOuverturePlisReport">Date d'ouverture des plis après report</label>
            <input type="datetime-local" class="form-control" name="dateOuverturePlisReport" id="dateOuverturePlisReport">
          </div>
        </div>

        <h2 class="section-title">Dossier de l'appel d'offres</h2>
        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label" for="fichierAO">Télécharger le dossier (PDF)</label>
            <input type="file" class="form-control" name="fichierAO" id="fichierAO" accept=".pdf" required>
          </div>
        </div>

        <div class="d-flex gap-3 mt-4">
          <button type="submit" class="btn btn-accent px-4">Publier l'appel d'offres</button>
        </div>
      </form>
    </div>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
<script>
  document.getElementById('dateOuverturePlis').addEventListener('change', function(){
    if(this.value){
      const d = new Date(this.value);
      d.setDate(d.getDate() + 1);
      document.getElementById('dateSuppression').value = d.toISOString().split('T')[0];
    }
  });
</script>
</body>
</html>
