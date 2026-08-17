<?php
session_start();
require 'db.php';
require 'mail.php';

// ---- Protection : il faut etre connecte en tant qu'admin ----
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$messageMotDePasse = null; // sert a afficher le mot de passe genere, en attendant l'envoi d'email reel
$peutModifier = ($_SESSION['admin_role'] ?? 'complet') !== 'consultation';
$erreurDroits = null;

// ---- Traitement des actions Valider / Refuser ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_entreprise'], $_POST['action'])) {
    if (!$peutModifier) {
        $erreurDroits = "Votre compte est en consultation seule, vous n'avez pas le droit de valider ou refuser une inscription.";
    } else {
    $idEntreprise = (int) $_POST['id_entreprise'];

    if ($_POST['action'] === 'valider') {
        // 1. Generer un vrai mot de passe aleatoire (8 caracteres, lettres+chiffres)
        $motDePasseClair = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'), 0, 8);
        $motDePasseHache = password_hash($motDePasseClair, PASSWORD_DEFAULT);

        // 2. Mettre a jour l'utilisateur de cette entreprise avec ce nouveau mot de passe
        $pdo->prepare("UPDATE Utilisateur SET mot_de_passe = ? WHERE id_entreprise = ?")
            ->execute([$motDePasseHache, $idEntreprise]);

        // 3. Valider l'entreprise
        $pdo->prepare("UPDATE Entreprise SET statut_inscription = 'validee', id_administrateur_validateur = ? WHERE id_entreprise = ?")
            ->execute([$_SESSION['admin_id'], $idEntreprise]);

        // 4. Recuperer le login (email pro) pour l'affichage
        $stmt = $pdo->prepare("SELECT login FROM Utilisateur WHERE id_entreprise = ?");
        $stmt->execute([$idEntreprise]);
        $login = $stmt->fetchColumn();

        // 5. Envoyer un vrai email avec les identifiants
        $sujetEmail = "Votre compte a été validé - Portail SRM-CS";
        $corpsEmail = "
            <p>Bonjour,</p>
            <p>Votre demande d'inscription sur le portail Appels d'Offres SRM-CS a été <strong>validée</strong>.</p>
            <p>Voici vos identifiants de connexion :</p>
            <p><strong>Identifiant :</strong> {$login}<br>
               <strong>Mot de passe :</strong> {$motDePasseClair}</p>
            <p>Vous pouvez dès à présent vous connecter sur le portail pour consulter et télécharger les appels d'offres disponibles.</p>
            <p>Cordialement,<br>L'équipe SRM-CS</p>
        ";
        $emailEnvoye = envoyerEmail($login, $sujetEmail, $corpsEmail, $erreurEmail);

        $messageMotDePasse = [
            'login' => $login,
            'motDePasse' => $motDePasseClair,
            'emailEnvoye' => $emailEnvoye,
            'erreurEmail' => $erreurEmail ?? null,
        ];

    } elseif ($_POST['action'] === 'refuser') {
        $pdo->prepare("UPDATE Entreprise SET statut_inscription = 'refusee' WHERE id_entreprise = ?")
            ->execute([$idEntreprise]);
    }
    }
}

// ---- Recuperer les demandes en attente ----
$enAttente = $pdo->query("
    SELECT e.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom, u.titre, u.email_pro, u.telephone_pro
    FROM Entreprise e
    INNER JOIN Utilisateur u ON u.id_entreprise = e.id_entreprise
    WHERE e.statut_inscription = 'en_attente'
    ORDER BY e.date_inscription DESC
")->fetchAll();

// ---- Recuperer les comptes deja valides ----
$valides = $pdo->query("
    SELECT e.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom
    FROM Entreprise e
    INNER JOIN Utilisateur u ON u.id_entreprise = e.id_entreprise
    WHERE e.statut_inscription = 'validee'
    ORDER BY e.date_inscription DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Valider les inscriptions — Espace Administrateur SRM-CS</title>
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
  .badge-attente{
    background:rgba(212,142,15,0.12); color:#8a5a0a;
    font-weight:600; padding:0.35em 0.7em; border-radius:20px; font-size:0.78rem;
  }
  .badge-valide{
    background:rgba(83,187,90,0.12); color:var(--accent-dark);
    font-weight:600; padding:0.35em 0.7em; border-radius:20px; font-size:0.78rem;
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
      <a href="admin-inscriptions.php" class="active"><i class="bi bi-person-check"></i> Valider inscriptions</a>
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
      <h1 class="h4 mb-1">Valider les inscriptions</h1>
      <p class="text-muted small mb-4">Connecté en tant que <?= htmlspecialchars($_SESSION['admin_nom']) ?></p>

      <?php if (!$peutModifier): ?>
        <div class="alert alert-warning small"><i class="bi bi-eye me-1"></i>Votre compte est en <strong>consultation seule</strong> — vous pouvez voir les demandes mais pas les valider/refuser.</div>
      <?php endif; ?>

      <?php if ($erreurDroits): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreurDroits) ?></div>
      <?php endif; ?>

      <?php if ($messageMotDePasse): ?>
        <div class="alert alert-success">
          <i class="bi bi-check-circle me-1"></i>
          Compte validé avec succès. Identifiants générés :
          <strong>Login :</strong> <?= htmlspecialchars($messageMotDePasse['login']) ?> —
          <strong>Mot de passe :</strong> <?= htmlspecialchars($messageMotDePasse['motDePasse']) ?>
          <br>
          <?php if ($messageMotDePasse['emailEnvoye']): ?>
            <span class="small" style="color:var(--accent-dark);"><i class="bi bi-envelope-check"></i> Email envoyé avec succès à l'entreprise.</span>
          <?php else: ?>
            <span class="small text-danger"><i class="bi bi-envelope-exclamation"></i> L'email n'a pas pu être envoyé (<?= htmlspecialchars($messageMotDePasse['erreurEmail'] ?? 'erreur inconnue') ?>). Transmets les identifiants manuellement.</span>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <h2 class="h6 mb-3"><i class="bi bi-hourglass-split me-1"></i> Demandes en attente <span class="badge-attente ms-1"><?= count($enAttente) ?></span></h2>
      <div class="table-responsive card-lydec mb-5">
        <table class="table mb-0 align-middle">
          <thead style="background:var(--primary); color:#fff;">
            <tr>
              <th>Entreprise</th>
              <th>N° RC</th>
              <th>Interlocuteur</th>
              <th>Email</th>
              <th>Date de demande</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($enAttente as $e): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($e['nom']) ?></td>
              <td>RC <?= htmlspecialchars($e['numero_rc']) ?></td>
              <td><?= htmlspecialchars($e['utilisateur_prenom'] . ' ' . $e['utilisateur_nom']) ?></td>
              <td><?= htmlspecialchars($e['email_pro']) ?></td>
              <td><?= date('d/m/Y', strtotime($e['date_inscription'])) ?></td>
              <td class="text-end">
                <form method="POST" action="admin-inscriptions.php" class="d-inline">
                  <input type="hidden" name="id_entreprise" value="<?= $e['id_entreprise'] ?>">
                  <input type="hidden" name="action" value="valider">
                  <button type="submit" class="btn btn-sm btn-accent me-1"><i class="bi bi-check-lg"></i> Valider</button>
                </form>
                <form method="POST" action="admin-inscriptions.php" class="d-inline" onsubmit="return confirm('Refuser cette inscription ?');">
                  <input type="hidden" name="id_entreprise" value="<?= $e['id_entreprise'] ?>">
                  <input type="hidden" name="action" value="refuser">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($enAttente)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Aucune demande en attente.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <h2 class="h6 mb-3"><i class="bi bi-check-circle me-1"></i> Comptes déjà validés</h2>
      <div class="table-responsive card-lydec">
        <table class="table mb-0 align-middle">
          <thead style="background:var(--primary); color:#fff;">
            <tr>
              <th>Entreprise</th>
              <th>N° RC</th>
              <th>Interlocuteur</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($valides as $e): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($e['nom']) ?></td>
              <td>RC <?= htmlspecialchars($e['numero_rc']) ?></td>
              <td><?= htmlspecialchars($e['utilisateur_prenom'] . ' ' . $e['utilisateur_nom']) ?></td>
              <td><span class="badge-valide">Validé</span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($valides)): ?>
            <tr><td colspan="4" class="text-center text-muted py-4">Aucun compte validé pour le moment.</td></tr>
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
