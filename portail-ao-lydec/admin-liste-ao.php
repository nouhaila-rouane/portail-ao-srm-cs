<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$appelsOffres = $pdo->query("SELECT * FROM AppelOffres ORDER BY date_publication DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gérer les AO — Espace Administrateur SRM-CS</title>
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
      <div class="d-flex justify-content-between align-items-center mb-1">
        <h1 class="h4 mb-0">Gérer les appels d'offres</h1>
        <a href="admin-creer-ao.php" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg me-1"></i>Nouvel AO</a>
      </div>
      <p class="text-muted small mb-4">Modifiez, reportez ou consultez tous les AO publiés</p>

      <div class="table-responsive card-lydec">
        <table class="table mb-0 align-middle">
          <thead style="background:var(--primary); color:#fff;">
            <tr>
              <th>N° AO</th>
              <th>Objet</th>
              <th>Date limite de dépôt</th>
              <th>Statut</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($appelsOffres as $ao): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($ao['numero_ao']) ?></td>
              <td><?= htmlspecialchars($ao['objet']) ?></td>
              <td><?= date('d/m/Y', strtotime($ao['date_limite_depot'])) ?></td>
              <td>
                <?php if ($ao['statut'] === 'ouvert'): ?>
                  <span class="badge-statut-ouvert">Ouvert</span>
                <?php else: ?>
                  <span class="badge bg-secondary-subtle text-secondary-emphasis">Clôturé</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?php if ($ao['statut'] === 'ouvert'): ?>
                  <a href="admin-modifier-ao.php?id=<?= $ao['id_appel_offres'] ?>" class="btn btn-sm btn-outline-primary-lydec"><i class="bi bi-pencil"></i> Modifier</a>
                <?php else: ?>
                  <button class="btn btn-sm btn-outline-secondary" disabled><i class="bi bi-lock"></i> Clôturé</button>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($appelsOffres)): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">Aucun appel d'offres pour le moment.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>
