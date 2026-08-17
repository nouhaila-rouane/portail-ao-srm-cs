<?php
/**
 * setup_test_data.php
 * A EXECUTER UNE SEULE FOIS, en ouvrant cette page dans le navigateur :
 * http://localhost/portail-ao-lydec/setup_test_data.php
 *
 * Cree des donnees de test : 1 administrateur, 1 entreprise + son utilisateur (candidat),
 * et quelques appels d'offres, pour pouvoir tester la connexion et la liste des AO.
 *
 * IMPORTANT : supprime ou renomme ce fichier une fois que tu l'as execute,
 * pour eviter de recreer les memes donnees plusieurs fois par erreur.
 */

require 'db.php';

echo "<h2>Creation des donnees de test...</h2>";

// ---- 1. Un administrateur de test ----
$mdpAdminHache = password_hash('admin1234', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO Administrateur (nom, login, mot_de_passe, role) VALUES (?, ?, ?, ?)")
    ->execute(['Amine Tazi', 'admin', $mdpAdminHache, 'complet']);
echo "<p>Administrateur cree : login = <b>admin</b> / mot de passe = <b>admin1234</b></p>";

// ---- 2. Une entreprise validee ----
$pdo->prepare("INSERT INTO Entreprise (nom, adresse_siege, telephone, email, confirmation_email, numero_rc, statut_inscription)
                VALUES (?, ?, ?, ?, ?, ?, 'validee')")
    ->execute(['NOVA CONSTRUCTION SA', '12 Rue des Fleurs, Casablanca', '0522000000', 'contact@nova.ma', 'contact@nova.ma', '45892']);
$idEntreprise = $pdo->lastInsertId();

// ---- 3. Son utilisateur (interlocuteur / candidat) ----
$mdpCandidatHache = password_hash('candidat1234', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO Utilisateur (nom, prenom, titre, email_pro, telephone_pro, login, mot_de_passe, id_entreprise)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
    ->execute(['Bennani', 'Karim', 'Responsable commercial', 'karim.bennani@nova.ma', '0661000000', 'karim.bennani', $mdpCandidatHache, $idEntreprise]);
echo "<p>Candidat cree : login = <b>karim.bennani</b> / mot de passe = <b>candidat1234</b></p>";

// ---- 4. Quelques appels d'offres ----
$idAdmin = $pdo->query("SELECT id_administrateur FROM Administrateur ORDER BY id_administrateur DESC LIMIT 1")->fetchColumn();

$appelsOffres = [
    ['AO-2026-014', 'Travaux de rehabilitation reseau assainissement', '2026-08-05 16:00:00', '2026-08-06 10:00:00', 15000, 1200000],
    ['AO-2026-013', 'Fourniture de compteurs electriques', '2026-07-28 16:00:00', '2026-07-29 10:00:00', 8000, 340000],
    ['AO-2026-011', "Prestation d'entretien des espaces verts", '2026-08-02 16:00:00', '2026-08-03 10:00:00', 5000, 90000],
];

$stmt = $pdo->prepare("INSERT INTO AppelOffres
    (numero_ao, objet, date_publication, date_retrait, date_suppression, montant_caution, montant_estimation,
     date_limite_depot, date_ouverture_plis, statut, fichier_dossier, id_administrateur)
    VALUES (?, ?, NOW(), CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), ?, ?, ?, ?, 'ouvert', 'dossier.pdf', ?)");

foreach ($appelsOffres as $ao) {
    $stmt->execute([$ao[0], $ao[1], $ao[4], $ao[5], $ao[2], $ao[3], $idAdmin]);
}
echo "<p>" . count($appelsOffres) . " appels d'offres crees.</p>";

echo "<h3 style='color:green;'>Termine ! Tu peux maintenant tester la connexion.</h3>";
echo "<p><a href='index.php'>Aller a la page de connexion</a></p>";
