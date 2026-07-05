<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

$dni = $_POST["dni"] ?? "";
$captcha = strtoupper(trim($_POST["captcha"] ?? ""));

if (!preg_match('/^[0-9]{8}$/', $dni)) {
    echo json_encode(["ok"=>false,"activo"=>false,"mensaje"=>"DNI inválido"]);
    exit;
}

if ($captcha === "") {
    echo json_encode(["ok"=>false,"activo"=>false,"mensaje"=>"Ingrese captcha"]);
    exit;
}

$cookieFile = $_SESSION["sis_cookie"] ?? "";
$token = $_SESSION["sis_token"] ?? "";

if (!$cookieFile || !file_exists($cookieFile)) {
    echo json_encode(["ok"=>false,"activo"=>false,"mensaje"=>"Sesión SIS no iniciada"]);
    exit;
}

$urlPost = "https://cel.sis.gob.pe/SisConsultaEnLinea/Consulta/siguiente";
$payload = cifrarDatos("1¬1¬" . $dni . "¬¬¬¬" . $captcha);

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $urlPost,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER => [
        "Host: cel.sis.gob.pe",
        "Origin: https://cel.sis.gob.pe",
        "Referer: https://cel.sis.gob.pe/SisConsultaEnLinea",
        "Content-Type: text/plain;charset=UTF-8",
        "Token: " . $token,
        "Usuario: null",
        "User-Agent: Mozilla/5.0"
    ]
]);

$respuesta = curl_exec($ch);

if ($respuesta === false) {
    echo json_encode(["ok"=>false,"activo"=>false,"mensaje"=>curl_error($ch)]);
    exit;
}

curl_close($ch);

$dataDecifrada = decifrarDatos($respuesta);

if (trim($dataDecifrada) === "-1") {
    echo json_encode(["ok"=>false,"activo"=>false,"mensaje"=>"El captcha no coincide con la imagen."]);
    exit;
}

if (trim($dataDecifrada) === "-2") {
    echo json_encode(["ok"=>false,"activo"=>false,"mensaje"=>"El captcha expiró. Vuelva a generar otro."]);
    exit;
}

$a = explode("$", $dataDecifrada);

$linea = "";
if (isset($a[3])) {
    $registros = explode("|", $a[3]);
    $linea = $registros[0] ?? "";
}

$datos = explode("¬", $linea);

$nombres          = $datos[1]  ?? "";
$tipoDocumento    = $datos[2]  ?? "DNI";
$numeroDocumento  = $datos[3]  ?? $dni;
$numeroAfiliacion = $datos[5]  ?? "";
$tipoAsegurado    = $datos[6]  ?? "";
$estado           = $datos[7]  ?? "";
$tipoSeguro       = str_replace("*", "", $datos[8] ?? "");
$tipoFormato      = $datos[10] ?? "";
$fechaAfiliacion  = $datos[11] ?? "";
$planBeneficio    = $datos[12] ?? "";
$establecimiento  = $datos[13] ?? "";

$activo = strtoupper(trim($estado)) === "ACTIVO";

echo json_encode([
    "ok" => true,
    "activo" => $activo,
    "dni" => $dni,
    "nombres" => trim($nombres),
    "tipoDocumento" => trim($tipoDocumento),
    "numeroDocumento" => trim($numeroDocumento),
    "numeroAfiliacion" => trim($numeroAfiliacion),
    "tipoAsegurado" => trim($tipoAsegurado),
    "estado" => trim($estado),
    "tipoSeguro" => trim($tipoSeguro),
    "tipoFormato" => trim($tipoFormato),
    "fechaAfiliacion" => trim($fechaAfiliacion),
    "planBeneficio" => trim($planBeneficio),
    "establecimiento" => trim($establecimiento),
    "mensaje" => $activo ? "Paciente con SIS activo" : "Paciente no tiene SIS activo",
    "debug" => $dataDecifrada
]);
exit;

function cifrarDatos($d)
{
    $b = "";
    for ($i = 0; $i < mb_strlen($d, "UTF-8"); $i++) {
        $char = mb_substr($d, $i, 1, "UTF-8");
        $a = IntlChar::ord($char);
        $b .= IntlChar::chr(($a < 255) ? $a + 1 : 0);
    }
    return $b;
}

function decifrarDatos($d)
{
    $b = "";
    for ($i = 0; $i < mb_strlen($d, "UTF-8"); $i++) {
        $char = mb_substr($d, $i, 1, "UTF-8");
        $a = IntlChar::ord($char);
        $b .= IntlChar::chr(($a == 0) ? 255 : $a - 1);
    }
    return $b;
}