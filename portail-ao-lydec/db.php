<?php
/**
 * db.php
 * Connexion a la base de donnees via PDO.
 *
 * Ce fichier fonctionne maintenant dans les 2 environnements :
 * - Sous XAMPP (comme avant) : $hote vaudra 'localhost'
 * - Sous Docker : $hote vaudra 'db' (le nom du service MySQL dans docker-compose.yml),
 *   recupere automatiquement via la variable d'environnement DB_HOST.
 */

$hote = getenv('DB_HOST') ?: 'localhost';
$nomBase = 'portail_ao';
$utilisateurDB = 'root';
$motDePasseDB = '';

try {
    $pdo = new PDO(
        "mysql:host=$hote;dbname=$nomBase;charset=utf8mb4",
        $utilisateurDB,
        $motDePasseDB,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion a la base de donnees : " . $e->getMessage());
}
