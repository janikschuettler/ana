<?php

if (!isset($_GET["mail"]) || !isset($_GET["message"]))
    exit("-1:Missing parameters");

$mail       = urldecode($_GET["mail"]);
$message    = urldecode($_GET["message"]);

if ($mail == "" || $message == "") 
    exit("-1:Empty parameters");

if (!filter_var($mail, FILTER_VALIDATE_EMAIL))
    exit("-1:Invalid mail");

date_default_timezone_set('Europe/Berlin');

$message    = wordwrap($message, 70, "\r\n");
$subject    = "Kontakt-Form Anfrage vom " . strftime('%d.%m.%Y um %H:%M Uhr');
$headers    = 'From: ' . $mail . "\r\n";

// Unused: nothing in the web app ever called this endpoint. Kept for reference
// only. Note that it mails to a fixed recipient with a caller-supplied From
// header and no rate limiting or spam protection — do not deploy it as-is.
$recipient = "CHANGE_ME@example.com";

$send = mail($recipient, $subject, $message, $headers);

if ($send)
    echo "1:Nachricht erfolgreich versendet!";

else
    echo "-1:Fehler beim Versenden der E-Mail";

