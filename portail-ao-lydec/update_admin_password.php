<?php
/**
 * update_admin_password.php
 * A EXECUTER UNE SEULE FOIS dans le navigateur :
 * http://localhost/portail-ao-lydec/update_admin_password.php
 *
 * Change le mot de passe du compte admin de test pour un mot de passe
 * moins generique (evite l'alerte Chrome "mot de passe compromis").
 *
 * Supprime ce fichier une fois execute.
 */

require 'db.php';

$nouveauMotDePasse = 'SrmCs2026!Test';
$hash = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE Administrateur SET mot_de_passe = ? WHERE login = 'admin'");
$stmt->execute([$hash]);

if ($stmt->rowCount() > 0) {
    echo "<h2 style='color:green;'>Mot de passe mis a jour !</h2>";
    echo "<p>Nouveau mot de passe admin : <b>$nouveauMotDePasse</b></p>";
    echo "<p><a href='index.php'>Aller a la page de connexion</a></p>";
} else {
    echo "<h2 style='color:red;'>Aucun compte 'admin' trouve.</h2>";
    echo "<p>Verifie que setup_test_data.php a bien ete execute avant.</p>";
}
