<?php
//Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

//Manually include the PHPMailer class files
require_once "config/PHPMailer/src/PHPMailer.php";
require_once "config/PHPMailer/src/SMTP.php";
require_once "config/PHPMailer/src/Exception.php";

//Create an instance; passing `true` enables exceptions
$mail = new PHPMailer(true);

try {
    //Server settings
    $mail->SMTPDebug  = SMTP::DEBUG_OFF;          // change to DEBUG_SERVER to see logs
    $mail->isSMTP();                              //Send using SMTP
    $mail->Host       = 'smtp.mailersend.net';    //Mailersend SMTP server
    $mail->SMTPAuth   = true;                     //Enable SMTP authentication
    $mail->Username   = 'MS_aV1pue@test-z0vklo6w1qel7qrx.mlsender.net';  //Your Mailersend SMTP username
    $mail->Password   = 'mssp.DI0gPsQ.351ndgwp5xxlzqx8.0hCjMdV';          //Your Mailersend SMTP password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;                   //Enable TLS encryption
    $mail->Port       = 587;                                              //TCP port to connect to

    //Recipients
    //❗ Must be a verified sender domain or address in Mailersend
    $mail->setFrom('noreply@garz.gamer.gd', 'LUMINA');
    $mail->addAddress('2023309289@pampangastateu.edu.ph', 'Student');

    //Content
    $mail->isHTML(true);                                  //Set email format to HTML
    $mail->Subject = 'LUMINA • Test Message';
    $mail->Body    = 'This is a test message from <b>LUMINA</b> using your Mailersend SMTP.';
    $mail->AltBody = 'This is the plain text version of the test message.';

    //Send
    $mail->send();
    echo '✅ Message has been sent successfully!';
} catch (Exception $e) {
    echo "❌ Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}