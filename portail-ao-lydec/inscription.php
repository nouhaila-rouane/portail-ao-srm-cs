<?php
require 'db.php';
require 'mail.php';

$erreurs = [];
$succes = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- Recuperation des champs ----
    $entrepriseNom       = trim($_POST['entrepriseNom'] ?? '');
    $numeroRC            = trim($_POST['numeroRC'] ?? '');
    $adresseSiege        = trim($_POST['adresseSiege'] ?? '');
    $telephoneEntreprise = trim($_POST['telephoneEntreprise'] ?? '');
    $faxEntreprise       = trim($_POST['faxEntreprise'] ?? '');
    $emailEntreprise     = trim($_POST['emailEntreprise'] ?? '');
    $confirmationEmail   = trim($_POST['confirmationEmail'] ?? '');
    $referenceClient     = trim($_POST['referenceClient'] ?? '');

    $utilNom       = trim($_POST['utilNom'] ?? '');
    $utilPrenom    = trim($_POST['utilPrenom'] ?? '');
    $utilTitre     = trim($_POST['utilTitre'] ?? '');
    $utilTelephone = trim($_POST['utilTelephone'] ?? '');
    $utilFax       = trim($_POST['utilFax'] ?? '');
    $utilEmail     = trim($_POST['utilEmail'] ?? '');

    $accepteCharte = isset($_POST['accepteCharte']);

    // ---- Validations simples ----
    if ($entrepriseNom === '' || $numeroRC === '' || $adresseSiege === '' || $telephoneEntreprise === '' || $emailEntreprise === '') {
        $erreurs[] = "Merci de remplir tous les champs obligatoires de l'entreprise.";
    }
    if ($emailEntreprise !== $confirmationEmail) {
        $erreurs[] = "L'email et sa confirmation ne correspondent pas.";
    }
    if ($utilNom === '' || $utilPrenom === '' || $utilTitre === '' || $utilTelephone === '' || $utilEmail === '') {
        $erreurs[] = "Merci de remplir tous les champs obligatoires de l'interlocuteur.";
    }
    if (!$accepteCharte) {
        $erreurs[] = "Vous devez accepter la charte d'utilisation.";
    }

    // ---- Verifier que le login (email pro) n'existe pas deja ----
    if (empty($erreurs)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Utilisateur WHERE login = ?");
        $stmt->execute([$utilEmail]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs[] = "Un compte existe deja avec cet email professionnel.";
        }
    }

    // ---- Enregistrement en base ----
    if (empty($erreurs)) {
        try {
            $pdo->beginTransaction();

            $pdo->prepare("INSERT INTO Entreprise
                (nom, adresse_siege, telephone, fax, email, confirmation_email, reference_client, numero_rc, statut_inscription)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'en_attente')")
                ->execute([$entrepriseNom, $adresseSiege, $telephoneEntreprise, $faxEntreprise, $emailEntreprise, $confirmationEmail, $referenceClient ?: null, $numeroRC]);

            $idEntreprise = $pdo->lastInsertId();

            // Le login = l'email pro. Le mot de passe est temporaire et inutilisable :
            // il sera regenere par l'administrateur au moment de la validation (cf. admin-inscriptions.php a venir).
            $motDePasseTemporaire = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);

            $pdo->prepare("INSERT INTO Utilisateur
                (nom, prenom, titre, email_pro, telephone_pro, fax_pro, login, mot_de_passe, id_entreprise)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$utilNom, $utilPrenom, $utilTitre, $utilEmail, $utilTelephone, $utilFax, $utilEmail, $motDePasseTemporaire, $idEntreprise]);

            $pdo->commit();
            $succes = true;

            // ---- Envoi du vrai email de confirmation ----
            $sujet = "Confirmation de votre demande d'inscription - Portail SRM-CS";
            $corps = "
                <p>Bonjour {$utilPrenom} {$utilNom},</p>
                <p>Votre demande d'inscription pour l'entreprise <strong>{$entrepriseNom}</strong> a bien été enregistrée sur le portail Appels d'Offres SRM-CS.</p>
                <p>Elle est actuellement en cours d'examen par un administrateur. Vous recevrez un second email contenant vos identifiants de connexion dès que votre demande sera validée.</p>
                <p>Cordialement,<br>L'équipe SRM-CS</p>
            ";
            envoyerEmail($utilEmail, $sujet, $corps);

        } catch (Exception $e) {
            $pdo->rollBack();
            $erreurs[] = "Une erreur est survenue lors de l'enregistrement. Merci de reessayer.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inscription — Portail Appels d'Offres SRM-CS</title>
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
        <li class="nav-item"><a class="nav-link" href="index.php">Appels d'offres</a></li>
        <li class="nav-item"><a class="nav-link" href="index.php">Se connecter</a></li>
      </ul>
    </div>
  </div>
</nav>

<section class="hero py-4">
  <div class="container">
    <h1 class="h3 mb-1">Créer un compte</h1>
    <p class="mb-0">Inscrivez votre entreprise pour accéder aux appels d'offres et télécharger les dossiers</p>
  </div>
</section>

<section class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-9">

      <?php if ($succes): ?>
        <div class="card-lydec p-4 p-md-5 text-center">
          <i class="bi bi-check-circle" style="font-size:2.5rem; color:var(--accent);"></i>
          <h2 class="h4 mt-3 mb-2">Demande d'inscription envoyée</h2>
          <p class="text-muted">
            Votre demande a bien été enregistrée. Elle sera examinée par un administrateur.
            Vous recevrez vos identifiants par email dès validation.
          </p>
          <a href="index.php" class="btn btn-accent mt-2">Retour à l'accueil</a>
        </div>

      <?php else: ?>

        <?php if (!empty($erreurs)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($erreurs as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form class="card-lydec p-4 p-md-5" method="POST" action="inscription.php">

          <h2 class="h5 mb-1"><i class="bi bi-building me-2" style="color:var(--accent);"></i>Informations sur l'entreprise</h2>
          <p class="text-muted small mb-4">Renseignez les informations légales de votre entreprise</p>

          <div class="row g-3 mb-4">
            <div class="col-md-8">
              <label class="form-label" for="entrepriseNom">Nom de l'entreprise</label>
              <input type="text" class="form-control" name="entrepriseNom" id="entrepriseNom" placeholder="Raison sociale" value="<?= htmlspecialchars($_POST['entrepriseNom'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="numeroRC">Numéro RC</label>
              <input type="text" class="form-control" name="numeroRC" id="numeroRC" placeholder="Registre de commerce" value="<?= htmlspecialchars($_POST['numeroRC'] ?? '') ?>" required>
            </div>

            <div class="col-12">
              <label class="form-label" for="adresseSiege">Adresse du siège social</label>
              <input type="text" class="form-control" name="adresseSiege" id="adresseSiege" placeholder="Adresse complète" value="<?= htmlspecialchars($_POST['adresseSiege'] ?? '') ?>" required>
            </div>

            <div class="col-md-4">
              <label class="form-label" for="telephoneEntreprise">Téléphone</label>
              <input type="tel" class="form-control" name="telephoneEntreprise" id="telephoneEntreprise" placeholder="05 XX XX XX XX" value="<?= htmlspecialchars($_POST['telephoneEntreprise'] ?? '') ?>" required>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="faxEntreprise">Fax</label>
              <input type="tel" class="form-control" name="faxEntreprise" id="faxEntreprise" placeholder="05 XX XX XX XX" value="<?= htmlspecialchars($_POST['faxEntreprise'] ?? '') ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="emailEntreprise">Email de l'entreprise</label>
              <input type="email" class="form-control" name="emailEntreprise" id="emailEntreprise" placeholder="contact@entreprise.ma" value="<?= htmlspecialchars($_POST['emailEntreprise'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="confirmationEmail">Confirmation adresse e-mail</label>
              <input type="email" class="form-control" name="confirmationEmail" id="confirmationEmail" placeholder="Retapez l'adresse e-mail" value="<?= htmlspecialchars($_POST['confirmationEmail'] ?? '') ?>" required>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="referenceClient">Référence client SRM-CS (si existante)</label>
              <input type="text" class="form-control" name="referenceClient" id="referenceClient" placeholder="Optionnel" value="<?= htmlspecialchars($_POST['referenceClient'] ?? '') ?>">
            </div>
          </div>

          <hr class="my-4">

          <h2 class="h5 mb-1"><i class="bi bi-person me-2" style="color:var(--accent);"></i>Informations sur l'interlocuteur</h2>
          <p class="text-muted small mb-4">La personne qui utilisera le compte pour se connecter</p>

          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label" for="utilNom">Nom</label>
              <input type="text" class="form-control" name="utilNom" id="utilNom" value="<?= htmlspecialchars($_POST['utilNom'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="utilPrenom">Prénom</label>
              <input type="text" class="form-control" name="utilPrenom" id="utilPrenom" value="<?= htmlspecialchars($_POST['utilPrenom'] ?? '') ?>" required>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="utilTitre">Titre / fonction</label>
              <input type="text" class="form-control" name="utilTitre" id="utilTitre" placeholder="Ex : Responsable commercial" value="<?= htmlspecialchars($_POST['utilTitre'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="utilTelephone">Téléphone professionnel</label>
              <input type="tel" class="form-control" name="utilTelephone" id="utilTelephone" value="<?= htmlspecialchars($_POST['utilTelephone'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="utilFax">Fax pro</label>
              <input type="tel" class="form-control" name="utilFax" id="utilFax" value="<?= htmlspecialchars($_POST['utilFax'] ?? '') ?>">
            </div>

            <div class="col-md-6">
              <label class="form-label" for="utilEmail">Email professionnel</label>
              <input type="email" class="form-control" name="utilEmail" id="utilEmail" placeholder="prenom.nom@entreprise.ma" value="<?= htmlspecialchars($_POST['utilEmail'] ?? '') ?>" required>
            </div>
          </div>

          <hr class="my-4">

          <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="accepteCharte" id="accepteCharte" required>
            <label class="form-check-label small" for="accepteCharte">
              J'ai lu et j'accepte la <a href="#" data-bs-toggle="modal" data-bs-target="#modalCharte" style="color:var(--accent);">charte d'utilisation</a> du portail Appels d'Offres SRM-CS
            </label>
          </div>

          <button type="submit" class="btn btn-accent px-5">Créer mon compte</button>
          <p class="text-muted small mt-3 mb-0">
            Votre demande sera examinée par un administrateur. Vous recevrez vos identifiants par email dès validation.
          </p>
        </form>

      <?php endif; ?>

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

<div class="modal fade" id="modalCharte" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <div class="modal-content" style="border-radius:var(--radius);">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-file-text me-2" style="color:var(--accent);"></i>Charte d'utilisation du portail</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body small">
        <p><strong>1. Objet</strong><br>
        La présente charte définit les conditions d'accès et d'utilisation du portail Appels d'Offres de SRM-CS par les entreprises candidates.</p>
        <p><strong>2. Inscription et accès</strong><br>
        L'entreprise s'engage à fournir des informations exactes et à jour lors de son inscription. L'accès au portail n'est activé qu'après validation de la demande par un administrateur SRM-CS.</p>
        <p><strong>3. Traçabilité des téléchargements</strong><br>
        Tout téléchargement d'un dossier d'appel d'offres est enregistré et associé à l'entreprise connectée.</p>
        <p><strong>4. Notifications</strong><br>
        L'entreprise ayant téléchargé un dossier est automatiquement notifiée par email en cas de report ou de modification.</p>
        <p><strong>5. Confidentialité des identifiants</strong><br>
        L'identifiant et le mot de passe transmis par email sont personnels et confidentiels.</p>
        <p><strong>6. Responsabilité</strong><br>
        SRM-CS ne saurait être tenue responsable des conséquences d'une mauvaise utilisation du portail.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-accent" data-bs-dismiss="modal">J'ai compris</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>
