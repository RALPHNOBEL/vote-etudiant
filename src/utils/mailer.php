<?php
namespace App\Utils;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    private $mail;

    public function __construct()
    {
        $this->mail = new PHPMailer(true);
        
        // Configuration SMTP depuis les variables d'environnement
        $this->mail->isSMTP();
        $this->mail->Host = $_ENV['stmp.gmail.com'];
        $this->mail->SMTPAuth = true;
        $this->mail->Username = $_ENV['ralphloicnobel@gmail.com'];
        $this->mail->Password = $_ENV['jdgu wgkb zcvc nyyk'];
        $this->mail->SMTPSecure = $_ENV['tls'];
        $this->mail->Port = $_ENV[587];
        
        $this->mail->setFrom($_ENV['noreply@etablissement.fr'], $_ENV['Vote Étudiant']);
        $this->mail->isHTML(true);
        $this->mail->CharSet = 'UTF-8';
    }

    public function envoyerCode($destinataire, $code)
    {
        try {
            $this->mail->addAddress($destinataire);
            $this->mail->Subject = 'Votre code de vote - Élections étudiantes';
            
            $body = "
            <h2>Code de vote</h2>
            <p>Bonjour,</p>
            <p>Voici votre code de vote à 6 chiffres :</p>
            <h1 style='font-size: 32px; letter-spacing: 5px; background: #f0f0f0; padding: 10px; text-align: center;'>{$code}</h1>
            <p>Ce code est valable 15 minutes.</p>
            <p>Si vous n'avez pas demandé ce code, ignorez cet email.</p>
            <p>Merci de participer aux élections !</p>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = "Votre code de vote est : {$code}";
            
            $this->mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Erreur d'envoi d'email : " . $this->mail->ErrorInfo);
            return false;
        }
    }

    public function envoyerConfirmationVote($destinataire, $hash)
    {
        try {
            $this->mail->addAddress($destinataire);
            $this->mail->Subject = 'Confirmation de votre vote';
            
            $body = "
            <h2>Vote enregistré</h2>
            <p>Bonjour,</p>
            <p>Votre vote a bien été enregistré.</p>
            <p>Votre identifiant de vérification : <strong>{$hash}</strong></p>
            <p>Vous pouvez utiliser cet identifiant pour vérifier que votre vote a bien été comptabilisé (anonymement).</p>
            <p>Merci d'avoir participé !</p>
            ";
            
            $this->mail->Body = $body;
            $this->mail->AltBody = "Votre vote a bien été enregistré. Identifiant : {$hash}";
            
            $this->mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Erreur d'envoi d'email : " . $this->mail->ErrorInfo);
            return false;
        }
    }
}