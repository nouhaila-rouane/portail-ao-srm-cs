<?php
session_start();
require 'db.php';
require 'mail.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$erreurs = [];
$succes = null;
$peutModifier = ($_SESSION['admin_role'] ?? 'complet') !== 'consultation';

// ---- Ajout d'un administrateur ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    if (!$peutModifier) {
        $erreurs[] = "Votre compte est en consultation seule, vous n'avez pas le droit d'ajouter un administrateur.";
    } else {
    $nom   = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role'] ?? '';

    if ($nom === '' || $email === '' || $role === '') {
        $erreurs[] = "Merci de remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Administrateur WHERE login = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs[] = "Un administrateur existe déjà avec cet email.";
        } else {
            $motDePasseClair = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'), 0, 8);
            $hash = password_hash($motDePasseClair, PASSWORD_DEFAULT);
            $roleDB = ($role === 'Administrateur complet') ? 'complet' : 'consultation';

            $pdo->prepare("INSERT INTO Administrateur (nom, login, mot_de_passe, role) VALUES (?, ?, ?, ?)")
                ->execute([$nom, $email, $hash, $roleDB]);

            $sujet = "Votre compte administrateur - Portail SRM-CS";
            $corps = "
                <p>Bonjour {$nom},</p>
                <p>Un compte administrateur vient de vous être créé sur le portail Appels d'Offres SRM-CS.</p>
                <p><strong>Identifiant :</strong> {$email}<br><strong>Mot de passe :</strong> {$motDePasseClair}</p>
                <p>Rôle attribué : <strong>{$role}</strong></p>
                <p>Cordialement,<br>L'équipe SRM-CS</p>
            ";
            envoyerEmail($email, $sujet, $corps);

            $succes = "Administrateur ajouté avec succès. Ses identifiants lui ont été envoyés par email.";
        }
    }
    }
}

// ---- Desactivation d'un administrateur ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'desactiver') {
    if (!$peutModifier) {
        $erreurs[] = "Votre compte est en consultation seule, vous n'avez pas le droit de désactiver un administrateur.";
    } else {
    $idAdmin = (int) ($_POST['id_administrateur'] ?? 0);
    if ($idAdmin !== (int) $_SESSION['admin_id']) { // on evite de pouvoir se desactiver soi-meme
        $pdo->prepare("DELETE FROM Administrateur WHERE id_administrateur = ?")->execute([$idAdmin]);
        $succes = "Compte administrateur désactivé.";
    } else {
        $erreurs[] = "Vous ne pouvez pas désactiver votre propre compte.";
    }
    }
}

$administrateurs = $pdo->query("SELECT * FROM Administrateur ORDER BY nom")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gérer les administrateurs — Espace Administrateur SRM-CS</title>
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
  .badge-role-complet{ background:rgba(83,187,90,0.12); color:var(--accent-dark); font-weight:600; padding:0.35em 0.7em; border-radius:20px; font-size:0.78rem; }
  .badge-role-consultation{ background:rgba(30,110,156,0.1); color:var(--primary); font-weight:600; padding:0.35em 0.7em; border-radius:20px; font-size:0.78rem; }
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
      <a href="admin-liste-ao.php"><i class="bi bi-folder2-open"></i> Gérer les AO</a>
      <a href="admin-comptes.php" class="active"><i class="bi bi-people"></i> Gérer les administrateurs</a>
    </nav>
    <hr style="border-color:rgba(255,255,255,0.15);">
    <a href="logout.php"><i class="bi bi-box-arrow-left"></i> Déconnexion</a>
  </aside>

  <main class="admin-main">
    <div class="container-fluid px-4 py-4">
      <div class="d-flex justify-content-between align-items-center mb-1">
        <h1 class="h4 mb-0">Gérer les administrateurs</h1>
        <?php if ($peutModifier): ?>
        <button class="btn btn-accent btn-sm" data-bs-toggle="modal" data-bs-target="#modalAjoutAdmin"><i class="bi bi-plus-lg me-1"></i>Ajouter un administrateur</button>
        <?php endif; ?>
      </div>
      <p class="text-muted small mb-4">Profils administrateurs et droits de consultation de la plateforme</p>

      <?php if (!$peutModifier): ?>
        <div class="alert alert-warning small"><i class="bi bi-eye me-1"></i>Votre compte est en <strong>consultation seule</strong> — vous pouvez voir la liste mais pas ajouter/désactiver un administrateur.</div>
      <?php endif; ?>

      <?php if ($succes): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($succes) ?></div>
      <?php endif; ?>
      <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <div class="table-responsive card-lydec">
        <table class="table mb-0 align-middle">
          <thead style="background:var(--primary); color:#fff;">
            <tr>
              <th>Nom</th>
              <th>Email</th>
              <th>Rôle</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($administrateurs as $a): ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($a['nom']) ?></td>
              <td><?= htmlspecialchars($a['login']) ?></td>
              <td>
                <?php if ($a['role'] === 'complet'): ?>
                  <span class="badge-role-complet">Administrateur complet</span>
                <?php else: ?>
                  <span class="badge-role-consultation">Consultation seule</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?php if ((int)$a['id_administrateur'] !== (int)$_SESSION['admin_id'] && $peutModifier): ?>
                <form method="POST" action="admin-comptes.php" class="d-inline" onsubmit="return confirm('Désactiver ce compte administrateur ?');">
                  <input type="hidden" name="action" value="desactiver">
                  <input type="hidden" name="id_administrateur" value="<?= $a['id_administrateur'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-slash-circle"></i></button>
                </form>
                <?php else: ?>
                  <span class="small text-muted">(vous)</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <p class="text-muted small mt-3">
        <strong>Administrateur complet</strong> : peut créer/modifier les AO, valider les inscriptions, publier les résultats.<br>
        <strong>Consultation seule</strong> : peut uniquement consulter les AO et la liste des téléchargements, sans droit de modification.
      </p>
    </div>
  </main>
</div>

<div class="modal fade" id="modalAjoutAdmin" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:var(--radius);">
      <div class="modal-header">
        <h5 class="modal-title">Ajouter un administrateur</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" action="admin-comptes.php">
        <input type="hidden" name="action" value="ajouter">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nom complet</label>
            <input type="text" class="form-control" name="nom" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email professionnel</label>
            <input type="email" class="form-control" name="email" placeholder="prenom.nom@srm-cs.ma" required>
          </div>
          <div class="mb-1">
            <label class="form-label">Rôle</label>
            <select class="form-select" name="role" required>
              <option value="" selected disabled>Choisir un rôle...</option>
              <option>Administrateur complet</option>
              <option>Consultation seule</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-primary-lydec" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-accent">Ajouter</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>
