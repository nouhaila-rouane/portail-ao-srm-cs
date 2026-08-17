# Dockerfile
# Construit un environnement PHP + Apache avec les extensions necessaires
# pour se connecter a MySQL (PDO), comme XAMPP le faisait.

FROM php:8.2-apache

# Installer l'extension PDO MySQL (indispensable pour db.php)
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Activer le module de reecriture d'URL d'Apache (bonne pratique, souvent utile)
RUN a2enmod rewrite
