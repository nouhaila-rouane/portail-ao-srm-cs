<?php
session_start();
require 'db.php';

// ---- Protection de la page : il faut etre connecte ----
if (!isset($_SESSION['utilisateur_id'])) {
    header('Location: index.php');
    exit;
}

// ---- Recuperer la vraie liste des appels d'offres ouverts ----
$appelsOffres = $pdo->query("SELECT * FROM AppelOffres WHERE statut = 'ouvert' ORDER BY date_publication DESC")->fetchAll();

// ---- Recuperer les telechargements deja faits par cet utilisateur ----
$stmtTel = $pdo->prepare("
    SELECT t.date_heure, a.numero_ao, a.objet, a.statut
    FROM Telechargement t
    INNER JOIN AppelOffres a ON t.id_appel_offres = a.id_appel_offres
    WHERE t.id_utilisateur = ?
    ORDER BY t.date_heure DESC
");
$stmtTel->execute([$_SESSION['utilisateur_id']]);
$mesTelechargements = $stmtTel->fetchAll();

// ---- Traitement d'un telechargement (quand le candidat confirme) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_appel_offres'])) {
    $pdo->prepare("INSERT INTO Telechargement (id_utilisateur, id_appel_offres) VALUES (?, ?)")
        ->execute([$_SESSION['utilisateur_id'], $_POST['id_appel_offres']]);
    header('Location: espace-candidat.php?telecharge=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon espace — Portail Appels d'Offres SRM-CS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-lydec">
  <div class="container">
    <a class="brand" href="espace-candidat.php">
      <img src="assets/logo-srm.png" alt="SRM-CS" style="height:80px;">
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="navMenu">
      <ul class="navbar-nav align-items-lg-center gap-lg-3">
        <li class="nav-item"><a class="nav-link active" href="#ao-disponibles">Appels d'offres</a></li>
        <li class="nav-item"><a class="nav-link" href="#mes-telechargements">Mes téléchargements</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['entreprise_nom']) ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="logout.php">Déconnexion</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>

<section class="hero py-4">
  <div class="container">
    <h1 class="h3 mb-1">Bienvenue, <?= htmlspecialchars($_SESSION['entreprise_nom']) ?></h1>
    <p class="mb-0">Connecté en tant que <?= htmlspecialchars($_SESSION['utilisateur_nom']) ?></p>
  </div>
</section>

<?php if (isset($_GET['telecharge'])): ?>
<section class="container pt-4">
  <div class="alert alert-success">
    <i class="bi bi-check-circle me-1"></i>Téléchargement enregistré avec succès. Vous serez notifié en cas de modification de ce dossier.
  </div>
</section>
<?php endif; ?>

<section class="container py-5" id="ao-disponibles">
  <h2 class="h4 mb-3">Appels d'offres disponibles</h2>

  <div class="table-responsive card-lydec">
    <table class="table table-ao mb-0 align-middle">
      <thead>
        <tr>
          <th>N° AO</th>
          <th>Objet</th>
          <th>Date limite de dépôt</th>
          <th>Montant caution</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($appelsOffres as $ao): ?>
        <tr>
          <td class="fw-semibold"><?= htmlspecialchars($ao['numero_ao']) ?></td>
          <td><?= htmlspecialchars($ao['objet']) ?></td>
          <td><?= date('d/m/Y', strtotime($ao['date_limite_depot'])) ?></td>
          <td><?= number_format($ao['montant_caution'], 2, ',', ' ') ?> DH</td>
          <td>
            <form method="POST" action="espace-candidat.php" class="d-inline">
              <input type="hidden" name="id_appel_offres" value="<?= $ao['id_appel_offres'] ?>">
              <button type="submit" class="btn btn-accent btn-sm"><i class="bi bi-download me-1"></i>Télécharger</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($appelsOffres)): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">Aucun appel d'offres disponible pour le moment.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="container pb-5" id="mes-telechargements">
  <h2 class="h4 mb-3">Mes téléchargements</h2>
  <div class="table-responsive card-lydec">
    <table class="table mb-0 align-middle">
      <thead>
        <tr>
          <th>N° AO</th>
          <th>Objet</th>
          <th>Date de téléchargement</th>
          <th>Statut de l'AO</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($mesTelechargements as $t): ?>
        <tr>
          <td class="fw-semibold"><?= htmlspecialchars($t['numero_ao']) ?></td>
          <td><?= htmlspecialchars($t['objet']) ?></td>
          <td><?= date('d/m/Y — H:i', strtotime($t['date_heure'])) ?></td>
          <td><span class="badge-statut-ouvert"><?= $t['statut'] === 'ouvert' ? 'Ouvert' : 'Clôturé' ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($mesTelechargements)): ?>
        <tr><td colspan="4" class="text-center text-muted py-4">Vous n'avez encore téléchargé aucun dossier.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<footer class="footer-lydec">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
    <div>&copy; 2026 SRM-CS — Espace Appels d'Offres</div>
  </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>
