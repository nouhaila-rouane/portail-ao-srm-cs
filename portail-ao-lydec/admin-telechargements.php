<?php
session_start();
require 'db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// ---- Filtres ----
$filtreAO = $_GET['filtreAO'] ?? '';
$filtreEntreprise = trim($_GET['filtreEntreprise'] ?? '');

$sql = "
    SELECT t.date_heure, a.numero_ao, a.objet, e.nom AS entreprise_nom,
           u.nom AS interlocuteur_nom, u.prenom AS interlocuteur_prenom
    FROM Telechargement t
    INNER JOIN AppelOffres a ON t.id_appel_offres = a.id_appel_offres
    INNER JOIN Utilisateur u ON t.id_utilisateur = u.id_utilisateur
    INNER JOIN Entreprise e ON u.id_entreprise = e.id_entreprise
    WHERE 1=1
";
$params = [];

if ($filtreAO !== '' && $filtreAO !== 'Tous les AO') {
    $sql .= " AND a.numero_ao = ?";
    $params[] = $filtreAO;
}
if ($filtreEntreprise !== '') {
    $sql .= " AND e.nom LIKE ?";
    $params[] = '%' . $filtreEntreprise . '%';
}
$sql .= " ORDER BY t.date_heure DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$telechargements = $stmt->fetchAll();

// ---- Statistiques ----
$totalTelechargements = $pdo->query("SELECT COUNT(*) FROM Telechargement")->fetchColumn();
$entreprisesDistinctes = $pdo->query("
    SELECT COUNT(DISTINCT e.id_entreprise)
    FROM Telechargement t
    INNER JOIN Utilisateur u ON t.id_utilisateur = u.id_utilisateur
    INNER JOIN Entreprise e ON u.id_entreprise = e.id_entreprise
")->fetchColumn();
$aoConcernes = $pdo->query("SELECT COUNT(DISTINCT id_appel_offres) FROM Telechargement")->fetchColumn();

// ---- Liste des AO pour le filtre ----
$listeAO = $pdo->query("SELECT numero_ao FROM AppelOffres ORDER BY numero_ao")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Liste des téléchargements — Espace Administrateur SRM-CS</title>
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
  .stat-card{
    background:#fff; border:1px solid var(--border); border-radius:var(--radius);
    padding:1.2rem;
  }
  .stat-num{ font-family:var(--font-heading); font-size:1.8rem; font-weight:700; color:var(--primary); }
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
      <a href="admin-telechargements.php" class="active"><i class="bi bi-list-check"></i> Liste des téléchargements</a>
      <a href="admin-resultats.php"><i class="bi bi-trophy"></i> Publier résultats</a>
      <a href="admin-liste-ao.php"><i class="bi bi-folder2-open"></i> Gérer les AO</a>
      <a href="admin-comptes.php"><i class="bi bi-people"></i> Gérer les administrateurs</a>
    </nav>
    <hr style="border-color:rgba(255,255,255,0.15);">
    <a href="logout.php"><i class="bi bi-box-arrow-left"></i> Déconnexion</a>
  </aside>

  <main class="admin-main">
    <div class="container-fluid px-4 py-4">
      <h1 class="h4 mb-1">Liste des téléchargements</h1>
      <p class="text-muted small mb-4">La liste de retrait — qui a téléchargé quel dossier, et quand</p>

      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-num"><?= $totalTelechargements ?></div>
            <div class="small text-muted">Téléchargements au total</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-num"><?= $entreprisesDistinctes ?></div>
            <div class="small text-muted">Entreprises distinctes</div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="stat-card">
            <div class="stat-num"><?= $aoConcernes ?></div>
            <div class="small text-muted">AO concernés</div>
          </div>
        </div>
      </div>

      <div class="card-lydec p-3 mb-4">
        <form class="row g-3 align-items-end" method="GET" action="admin-telechargements.php">
          <div class="col-md-4">
            <label class="form-label" for="filtreAO">Filtrer par AO</label>
            <select class="form-select" name="filtreAO" id="filtreAO">
              <option<?= $filtreAO === '' ? ' selected' : '' ?>>Tous les AO</option>
              <?php foreach ($listeAO as $ao): ?>
                <option<?= $filtreAO === $ao ? ' selected' : '' ?>><?= htmlspecialchars($ao) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="filtreEntreprise">Filtrer par entreprise</label>
            <input type="text" class="form-control" name="filtreEntreprise" id="filtreEntreprise" placeholder="Nom de l'entreprise" value="<?= htmlspecialchars($filtreEntreprise) ?>">
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-accent w-100">Filtrer</button>
          </div>
          <div class="col-md-2">
            <a href="admin-telechargements.php" class="btn btn-outline-primary-lydec w-100">Réinitialiser</a>
          </div>
        </form>
      </div>

      <div class="table-responsive card-lydec">
        <table class="table mb-0 align-middle">
          <thead style="background:var(--primary); color:#fff;">
            <tr>
              <th>N° AO</th>
              <th>Objet</th>
              <th>Entreprise</th>
              <th>Interlocuteur</th>
              <th>Date de téléchargement</th>
              <th>Heure</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($telechargements as $t): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($t['numero_ao']) ?></td>
              <td><?= htmlspecialchars($t['objet']) ?></td>
              <td><?= htmlspecialchars($t['entreprise_nom']) ?></td>
              <td><?= htmlspecialchars($t['interlocuteur_prenom'] . ' ' . $t['interlocuteur_nom']) ?></td>
              <td><?= date('d/m/Y', strtotime($t['date_heure'])) ?></td>
              <td><?= date('H:i', strtotime($t['date_heure'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($telechargements)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Aucun téléchargement trouvé.</td></tr>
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
