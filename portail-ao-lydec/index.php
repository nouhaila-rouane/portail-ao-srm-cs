<?php
session_start();
require 'db.php';

$erreurConnexion = '';

// ---- Traitement du formulaire de connexion ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $motDePasse = $_POST['pwd'] ?? '';
    $role = $_POST['role'] ?? 'candidat';

    if ($login === '' || $motDePasse === '') {
        $erreurConnexion = "Merci de remplir l'identifiant et le mot de passe.";
    } else {

        if ($role === 'admin') {
            // ---- Verification cote Administrateur ----
            $stmt = $pdo->prepare("SELECT * FROM Administrateur WHERE login = ?");
            $stmt->execute([$login]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($motDePasse, $admin['mot_de_passe'])) {
                $_SESSION['admin_id'] = $admin['id_administrateur'];
                $_SESSION['admin_nom'] = $admin['nom'];
                $_SESSION['admin_role'] = $admin['role'];
                header('Location: admin-inscriptions.php');
                exit;
            } else {
                $erreurConnexion = "Identifiant ou mot de passe administrateur incorrect.";
            }

        } else {
            // ---- Verification cote Candidat (Utilisateur) ----
            $stmt = $pdo->prepare("
                SELECT u.*, e.nom AS nom_entreprise, e.statut_inscription
                FROM Utilisateur u
                INNER JOIN Entreprise e ON u.id_entreprise = e.id_entreprise
                WHERE u.login = ?
            ");
            $stmt->execute([$login]);
            $utilisateur = $stmt->fetch();

            if (!$utilisateur) {
                $erreurConnexion = "Identifiant ou mot de passe incorrect.";
            } elseif ($utilisateur['statut_inscription'] !== 'validee') {
                $erreurConnexion = "Votre compte n'a pas encore ete valide par un administrateur.";
            } elseif (!password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                $erreurConnexion = "Identifiant ou mot de passe incorrect.";
            } else {
                // ---- Connexion reussie : on enregistre une Trace ----
                $pdo->prepare("INSERT INTO Trace (action, id_utilisateur) VALUES ('connexion', ?)")
                    ->execute([$utilisateur['id_utilisateur']]);

                $_SESSION['utilisateur_id'] = $utilisateur['id_utilisateur'];
                $_SESSION['utilisateur_nom'] = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
                $_SESSION['entreprise_nom'] = $utilisateur['nom_entreprise'];
                $_SESSION['id_entreprise'] = $utilisateur['id_entreprise'];

                header('Location: espace-candidat.php');
                exit;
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
<title>Portail Appels d'Offres — SRM-CS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-lydec">
  <div class="container">
    <a class="brand" href="index.php">
      <img src="assets/logo-srm.png" alt="SRM-CS" style="height:80px;">
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="navMenu">
      <ul class="navbar-nav align-items-lg-center gap-lg-3">
        <li class="nav-item"><a class="nav-link" href="#login">Appels d'offres</a></li>
        <li class="nav-item"><a class="nav-link" href="inscription.php">S'inscrire</a></li>
      </ul>
    </div>
  </div>
</nav>

<section class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <h1>Téléchargez les dossiers d'appel d'offres SRM-CS en toute traçabilité</h1>
        <p class="mt-3">
          Consultez les appels d'offres en cours, téléchargez gratuitement les dossiers
          et soyez notifié automatiquement en cas de report ou de modification.
        </p>
      </div>

      <div class="col-lg-5 offset-lg-1" id="login">
        <div class="card-lydec p-4 p-md-5">
          <h2 class="h4 mb-1">Connexion</h2>
          <p class="text-muted small mb-4">Accédez à votre espace membre</p>

          <?php if ($erreurConnexion): ?>
            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($erreurConnexion) ?></div>
          <?php endif; ?>

          <div class="btn-group w-100 mb-4" role="group">
            <button type="button" id="btnCandidat" class="btn btn-accent" onclick="document.getElementById('roleField').value='candidat'; document.getElementById('btnCandidat').className='btn btn-accent'; document.getElementById('btnAdmin').className='btn btn-outline-primary-lydec';">
              <i class="bi bi-building me-1"></i>Candidat
            </button>
            <button type="button" id="btnAdmin" class="btn btn-outline-primary-lydec" onclick="document.getElementById('roleField').value='admin'; document.getElementById('btnAdmin').className='btn btn-accent'; document.getElementById('btnCandidat').className='btn btn-outline-primary-lydec';">
              <i class="bi bi-shield-lock me-1"></i>Administrateur
            </button>
          </div>

          <form method="POST" action="index.php">
            <input type="hidden" name="role" id="roleField" value="candidat">
            <div class="mb-3">
              <label class="form-label" for="login">Identifiant</label>
              <input type="text" class="form-control" name="login" id="loginInput" placeholder="Votre identifiant" required>
            </div>
            <div class="mb-2">
              <label class="form-label" for="pwd">Mot de passe</label>
              <input type="password" class="form-control" name="pwd" placeholder="••••••••" required>
            </div>
            <div class="d-flex justify-content-end mb-3">
              <a href="mot-de-passe-oublie.html" class="small" style="color:var(--accent);">Mot de passe oublié ?</a>
            </div>
            <button type="submit" class="btn btn-accent w-100">Se connecter</button>
          </form>

          <hr class="my-4">
          <p class="text-center small mb-0">
            Pas encore membre ?
            <a href="inscription.php" class="fw-semibold" style="color:var(--primary);">Créer un compte</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="container py-5">
  <div class="row g-4">
    <div class="col-md-4">
      <div class="feature-icon"><i class="bi bi-fingerprint"></i></div>
      <h3 class="h6">Identification des candidats</h3>
      <p class="text-muted small">Chaque téléchargement est enregistré avec les informations du candidat.</p>
    </div>
    <div class="col-md-4">
      <div class="feature-icon"><i class="bi bi-bell"></i></div>
      <h3 class="h6">Notifications automatiques</h3>
      <p class="text-muted small">Alerte immédiate en cas de report ou de modification d'un dossier.</p>
    </div>
    <div class="col-md-4">
      <div class="feature-icon"><i class="bi bi-search"></i></div>
      <h3 class="h6">Recherche multicritère</h3>
      <p class="text-muted small">Filtrez les appels d'offres par type de prestation, montant, année ou site.</p>
    </div>
  </div>
</section>

<footer class="footer-lydec">
  <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
    <div>&copy; 2026 SRM-CS — Espace Appels d'Offres</div>
    <div class="d-flex gap-4">
      <a href="#" onclick="event.preventDefault(); alert('Le règlement des marchés SRM-CS est disponible sur demande auprès du service concerné.');">Règlement des marchés</a>
      <a href="#" onclick="event.preventDefault(); alert('Pour nous contacter : contact@srm-cs.ma');">Contact</a>
      <a href="#" onclick="event.preventDefault(); alert('Besoin d\'aide ? Contactez le support SRM-CS via la rubrique Contact.');">Aide</a>
    </div>
  </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>
