<?php
/**
 * mail.php
 * Fonction reutilisable pour envoyer un vrai email via Gmail (PHPMailer).
 *
 * IMPORTANT : remplis les 2 lignes ci-dessous avec TES informations
 * avant d'utiliser ce fichier.
 */

require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';
require 'PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ===================================================================
// A REMPLIR TOI-MEME (ne partage jamais ce fichier avec ces infos remplies)
// ===================================================================
define('GMAIL_ADRESSE', 'rouanenouhaila80@gmail.com');           // <-- ton adresse Gmail
define('GMAIL_MOT_DE_PASSE_APP', 'hcyl wcch fjfe zrad');    // <-- le code a 16 caracteres de Google
// ===================================================================

/**
 * Envoie un email.
 * Retourne true si succes, false si echec (et remplit $erreur avec le message).
 */
function envoyerEmail($destinataire, $sujet, $corpsHtml, &$erreur = null) {
    $mail = new PHPMailer(true);

    try {
        // Configuration du serveur Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = GMAIL_ADRESSE;
        $mail->Password   = GMAIL_MOT_DE_PASSE_APP;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // Expediteur et destinataire
        $mail->setFrom(GMAIL_ADRESSE, 'Portail Appels d\'Offres SRM-CS');
        $mail->addAddress($destinataire);

        // Contenu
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
