<?php
session_start();

$cookieFile = $_SESSION["sis_cookie"] ?? "";
$token = $_SESSION["sis_token"] ?? "";

if (!$cookieFile || !file_exists($cookieFile)) {
    http_response_code(400);
    exit("No hay sesión SIS");
}

$captchaUrl = "https://cel.sis.gob.pe/SisConsultaEnLinea/Consulta/crearCaptcha";

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $captchaUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER => [
        "Accept: */*",
        "Referer: https://cel.sis.gob.pe/SisConsultaEnLinea",
        "Token: " . $token,
        "User-Agent: Mozilla/5.0"
    ]
]);

$img = curl_exec($ch);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

header("Content-Type: " . ($contentType ?: "image/png"));
echo $img;