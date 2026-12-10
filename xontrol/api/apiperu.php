<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";

header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION["user_id"])) {
  http_response_code(401);
  echo json_encode([
    "success" => false,
    "message" => "Sesión no autorizada.",
  ]);
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: DESPACHO DE CONSULTAS APIPERU
// -----------------------------------------------------------------------------
$type   = strtolower(clean_input($_GET["type"] ?? ""));
$number = clean_input($_GET["number"] ?? "");
$date   = clean_input($_GET["date"] ?? "hoy");

if ($type === "dni") {
  echo json_encode(apiperu_dni($number));
  exit();
}

if ($type === "ruc") {
  echo json_encode(apiperu_ruc($number));
  exit();
}

if ($type === "tc") {
  echo json_encode(apiperu_tc($date));
  exit();
}

http_response_code(400);
echo json_encode([
  "success" => false,
  "message" => "Tipo de consulta no soportado. Usa dni, ruc o tc.",
]);
exit();
