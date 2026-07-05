<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

$dni = $_POST["dni"] ?? "";

if (!preg_match('/^[0-9]{8}$/', $dni)) {
    echo json_encode(["ok" => false, "mensaje" => "DNI inválido"]);
    exit;
}

$cookieFile = __DIR__ . "/cookie_sis_" . session_id() . ".txt";
$url = "https://cel.sis.gob.pe/SisConsultaEnLinea";

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_ENCODING => "",
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER => [
        "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36",
        "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8"
    ]
]);

$html = curl_exec($ch);
$error = curl_error($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($html === false || $http != 200) {
    echo json_encode([
        "ok" => false,
        "mensaje" => "No se pudo abrir SIS. HTTP: $http - $error"
    ]);
    exit;
}

$token = "";

// Forma 1: id="hdfToken" value="..."
if (preg_match('/id=["\']hdfToken["\'][^>]*value=["\']([^"\']+)["\']/i', $html, $m)) {
    $token = $m[1];
}

// Forma 2: name="hdfToken" value="..."
if ($token === "" && preg_match('/name=["\']hdfToken["\'][^>]*value=["\']([^"\']+)["\']/i', $html, $m)) {
    $token = $m[1];
}

// Forma 3: value antes que id/name
if ($token === "" && preg_match('/value=["\']([^"\']+)["\'][^>]*(id|name)=["\']hdfToken["\']/i', $html, $m)) {
    $token = $m[1];
}

if ($token === "") {
    file_put_contents(__DIR__ . "/debug_sis.html", $html);

    echo json_encode([
        "ok" => false,
        "mensaje" => "No se encontró hdfToken. Revisa debug_sis.html"
    ]);
    exit;
}

$_SESSION["sis_dni"] = $dni;
$_SESSION["sis_token"] = $token;
$_SESSION["sis_cookie"] = $cookieFile;

echo json_encode([
    "ok" => true,
    "token" => $token,
    "mensaje" => "Sesión SIS iniciada"
]);