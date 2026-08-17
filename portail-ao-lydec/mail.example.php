<?php
/**
 * mail.example.php
 * MODELE a copier en mail.php et a remplir avec TES vraies informations.
 * Ce fichier-ci (sans les vrais identifiants) peut etre partage sur GitHub sans risque.
 *
 * Comment l'utiliser :
 * 1. Copie ce fichier, renomme la copie en "mail.php"
 * 2. Remplis les 2 lignes ci-dessous avec tes vraies informations
 * 3. mail.php ne sera JAMAIS envoye sur GitHub (protege par .gitignore)
 */

require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';
require 'PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ===================================================================
// A REMPLIR TOI-MEME dans ta copie "mail.php" (jamais dans ce fichier modele)
// ===================================================================
define('GMAIL_ADRESSE', 'ton.adresse@gmail.com');
define('GMAIL_MOT_DE_PASSE_APP', 'xxxx xxxx xxxx xxxx');
// ===================================================================

function envoyerEmail($destinataire, $sujet, $corpsHtml, &$erreur = null) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = GMAIL_ADRESSE;
        $mail->Password   = GMAIL_MOT_DE_PASSE_APP;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(GMAIL_ADRESSE, 'Portail Appels d\'Offres SRM-CS');
        $mail->addAddress($destinataire);

        $mail->isHTML(true);
        $mail->Subject = $sujet;
        $mail->Body    = $corpsHtml;

        $mail->send();
        return true;

    } catch (Exception $e) {
        $erreur = $mail->ErrorInfo;
        return false;
    }
}
