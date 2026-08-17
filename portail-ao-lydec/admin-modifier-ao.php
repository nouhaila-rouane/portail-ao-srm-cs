<?php
session_start();
require 'db.php';
require 'mail.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

// ---- Charger l'AO concerné ----
$stmt = $pdo->prepare("SELECT * FROM AppelOffres WHERE id_appel_offres = ?");
$stmt->execute([$id]);
$ao = $stmt->fetch();

if (!$ao) {
    header('Location: admin-liste-ao.php');
    exit;
}

$succes = false;
$nbNotifies = 0;
$peutModifier = ($_SESSION['admin_role'] ?? 'complet') !== 'consultation';
$erreurDroits = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$peutModifier) {
        $erreurDroits = "Votre compte est en consultation seule, vous n'avez pas le droit de modifier un appel d'offres.";
    } else {
    $dateReport              = $_POST['dateReport'] ?? '';
    $journauxReport          = trim($_POST['journauxReport'] ?? '') ?: null;
    $dateLimiteDepotReport   = $_POST['dateLimiteDepotReport'] ?? '';
    $dateOuverturePlisReport = $_POST['dateOuverturePlisReport'] ?? '';
    $motif                   = trim($_POST['motif'] ?? '');

    // ---- Recalcul de la date de suppression (J+1 apres la nouvelle ouverture des plis) ----
    $dateSuppression = date('Y-m-d', strtotime($dateOuverturePlisReport . ' +1 day'));

    // ---- Mise a jour de l'AO ----
    $pdo->prepare("UPDATE AppelOffres SET
        date_report = ?, journaux_report = ?, date_limite_depot_report = ?,
        date_ouverture_plis_report = ?, date_suppression = ?
        WHERE id_appel_offres = ?")
        ->execute([$dateReport, $journauxReport, $dateLimiteDepotReport, $dateOuverturePlisReport, $dateSuppression, $id]);

    // ---- Creer la notification ----
    $contenuNotif = "L'appel d'offres {$ao['numero_ao']} ({$ao['objet']}) a été reporté. "
        . "Nouvelle date limite de dépôt : " . date('d/m/Y H:i', strtotime($dateLimiteDepotReport)) . ". "
        . ($motif ? "Motif : {$motif}" : '');

    $pdo->prepare("INSERT INTO Notification (type, contenu, id_appel_offres) VALUES ('report', ?, ?)")
        ->execute([$contenuNotif, $id]);
    $idNotification = $pdo->lastInsertId();

    // ---- Trouver toutes les entreprises ayant deja telecharge cet AO ----
    $stmt = $pdo->prepare("
        SELECT DISTINCT e.id_entreprise, e.nom AS entreprise_nom, u.email_pro
        FROM Telechargement t
        INNER JOIN Utilisateur u ON t.id_utilisateur = u.id_utilisateur
        INNER JOIN Entreprise e ON u.id_entreprise = e.id_entreprise
        WHERE t.id_appel_offres = ?
    ");
    $stmt->execute([$id]);
    $entreprisesConcernees = $stmt->fetchAll();

    // ---- Relier la notification a chaque entreprise (table de jonction) + envoyer l'email ----
    $stmtJonction = $pdo->prepare("INSERT INTO Notification_Entreprise (id_notification, id_entreprise) VALUES (?, ?)");

    foreach ($entreprisesConcernees as $entreprise) {
        $stmtJonction->execute([$idNotification, $entreprise['id_entreprise']]);

        $sujet = "Report de l'appel d'offres {$ao['numero_ao']} - SRM-CS";
        $corps = "
            <p>Bonjour,</p>
            <p>Nous vous informons que l'appel d'offres <strong>{$ao['numero_ao']} — {$ao['objet']}</strong>, que vous avez précédemment téléchargé, a été reporté.</p>
            <p><strong>Nouvelle date limite de dépôt :</strong> " . date('d/m/Y à H:i', strtotime($dateLimiteDepotReport)) . "<br>
               <strong>Nouvelle date d'ouverture des plis :</strong> " . date('d/m/Y à H:i', strtotime($dateOuverturePlisReport)) . "</p>
            " . ($motif ? "<p><strong>Motif :</strong> {$motif}</p>" : "") . "
            <p>Cordialement,<br>L'équipe SRM-CS</p>
        ";
        envoyerEmail($entreprise['email_pro'], $sujet, $corps);
        $nbNotifies++;
    }

    $succes = true;

    // Recharger les infos a jour de l'AO pour l'affichage
    $stmt = $pdo->prepare("SELECT * FROM AppelOffres WHERE id_appel_offres = ?");
    $stmt->execute([$id]);
    $ao = $stmt->fetch();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Modifier un AO — Espace Administrateur SRM-CS</title>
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
  .alert-report{
    background: rgba(212,142,15,0.1); border:1px solid rgba(212,142,15,0.3);
    color:#8a5a0a; border-radius:var(--radius); padding:0.9rem 1.1rem; font-size:0.88rem;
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
      <a href="admin-resultats.php"><i class="bi bi-trophy"></i> Publier résultats</a>
      <a href="admin-liste-ao.php" class="active"><i class="bi bi-folder2-open"></i> Gérer les AO</a>
      <a href="admin-comptes.php"><i class="bi bi-people"></i> Gérer les administrateurs</a>
    </nav>
    <hr style="border-color:rgba(255,255,255,0.15);">
    <a href="logout.php"><i class="bi bi-box-arrow-left"></i> Déconnexion</a>
  </aside>

  <main class="admin-main">
    <div class="container-fluid px-4 py-4">

      <p class="small text-muted mb-1"><a href="admin-liste-ao.php" style="color:var(--text-muted);">Gérer les AO</a> / <?= htmlspecialchars($ao['numero_ao']) ?></p>
      <h1 class="h4 mb-1">Modifier / reporter l'appel d'offres</h1>
      <p class="text-muted small mb-4"><?= htmlspecialchars($ao['numero_ao']) ?> — <?= htmlspecialchars($ao['objet']) ?></p>

      <?php if (!$peutModifier): ?>
        <div class="alert alert-warning small"><i class="bi bi-eye me-1"></i>Votre compte est en <strong>consultation seule</strong> — vous pouvez voir cet AO mais pas le modifier.</div>
      <?php endif; ?>

      <?php if ($erreurDroits): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreurDroits) ?></div>
      <?php endif; ?>

      <?php if ($succes): ?>
        <div class="alert alert-success">
          <i class="bi bi-check-circle me-1"></i>
          Appel d'offres mis à jour avec succès.
          <?php if ($nbNotifies > 0): ?>
            <strong><?= $nbNotifies ?></strong> entreprise(s) ayant téléchargé ce dossier ont été notifiées automatiquement par email.
          <?php else: ?>
            Aucune entreprise n'avait encore téléchargé ce dossier, aucune notification à envoyer.
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="alert-report mb-4">
        <i class="bi bi-info-circle me-1"></i>
        Toute modification enregistrée ici déclenche automatiquement l'envoi d'une notification
        par email à toutes les entreprises ayant déjà téléchargé ce dossier.
      </div>

      <form class="card-lydec p-4 p-md-5" method="POST" action="admin-modifier-ao.php?id=<?= $id ?>">
        <input type="hidden" name="id" value="<?= $id ?>">

        <h2 class="section-title">Informations actuelles</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Date limite de dépôt actuelle</label>
            <input type="text" class="form-control" value="<?= date('d/m/Y — H:i', strtotime($ao['date_limite_depot'])) ?>" disabled>
          </div>
          <div class="col-md-6">
            <label class="form-label">Date d'ouverture des plis actuelle</label>
            <input type="text" class="form-control" value="<?= date('d/m/Y — H:i', strtotime($ao['date_ouverture_plis'])) ?>" disabled>
          </div>
        </div>

        <h2 class="section-title">Nouvelles dates de report</h2>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="dateReport">Date de report</label>
            <input type="date" class="form-control" name="dateReport" id="dateReport" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="journauxReport">Journaux de report</label>
            <input type="text" class="form-control" name="journauxReport" id="journauxReport" placeholder="Ex : Le Matin, L'Économiste">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dateLimiteDepotReport">Nouvelle date &amp; heure limite de dépôt</label>
            <input type="datetime-local" class="form-control" name="dateLimiteDepotReport" id="dateLimiteDepotReport" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="dateOuverturePlisReport">Nouvelle date d'ouverture des plis</label>
            <input type="datetime-local" class="form-control" name="dateOuverturePlisReport" id="dateOuverturePlisReport" required>
          </div>
        </div>

        <h2 class="section-title">Motif de la modification</h2>
        <div class="row g-3">
          <div class="col-12">
            <textarea class="form-control" name="motif" rows="3" placeholder="Ex : Report suite à une demande de clarification technique..."></textarea>
          </div>
        </div>

        <div class="d-flex gap-3 mt-4">
          <button type="submit" class="btn btn-accent px-4">Enregistrer et notifier les candidats</button>
          <a href="admin-liste-ao.php" class="btn btn-outline-primary-lydec px-4">Annuler</a>
        </div>
      </form>

    </div>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>
