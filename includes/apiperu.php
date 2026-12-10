<?php

// -----------------------------------------------------------------------------
// SECCIÓN: CLIENTE APIPERU (DNI, RUC Y TIPO DE CAMBIO SUNAT)
// -----------------------------------------------------------------------------

/**
 * Ejecuta una petición GET autenticada contra el servicio ApiPeru configurado.
 *
 * @param string $endpoint Ruta relativa del recurso (ej. "dni/00000000", "ruc/20100070970", "tc/hoy").
 * @return array Respuesta estructurada con clave "success" y datos o "message" de error.
 */
function apiperu_request($endpoint) {
  $base_url = rtrim(trim(get_option("apiperu_url", "https://apiperu.piruhost.xyz/api/v1")), "/");
  $token    = trim(get_option("apiperu_token", ""));

  if ($base_url === "" || $token === "") {
    return [
      "success" => false,
      "message" => "Configura la URL y el Token de ApiPeru en Configuración -> Empresa y Régimen.",
    ];
  }

  $clean_endpoint = ltrim(trim($endpoint), "/");
  $url            = $base_url . "/" . $clean_endpoint . "?token=" . urlencode($token);

  $raw_response = false;
  $http_code    = 0;
  $curl_error   = "";

  if (function_exists("curl_init")) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Accept: application/json"]);
    curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 10.0; Win64; x64) PiruConta/1.0");
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $raw_response = curl_exec($ch);
    $http_code    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error   = curl_error($ch);
  } else {
    $context      = stream_context_create(["http" => ["timeout" => 10, "ignore_errors" => true]]);
    $raw_response = @file_get_contents($url, false, $context);
    $http_code    = $raw_response !== false ? 200 : 0;
  }

  if ($raw_response === false || $raw_response === "") {
    return [
      "success" => false,
      "message" => "No se pudo conectar con ApiPeru" . ($curl_error !== "" ? ": " . $curl_error : "."),
    ];
  }

  $decoded = json_decode($raw_response, true);
  if (!is_array($decoded)) {
    return [
      "success" => false,
      "message" => "Respuesta inválida de ApiPeru (HTTP " . $http_code . ").",
    ];
  }

  if (empty($decoded["success"])) {
    return [
      "success" => false,
      "message" => $decoded["message"] ?? $decoded["error"] ?? "No se encontraron resultados para la consulta.",
    ];
  }

  return $decoded;
}

/**
 * Consulta datos de una persona natural por DNI (8 dígitos).
 *
 * @param string $dni Número de DNI.
 * @return array Datos normalizados del DNI o error.
 */
function apiperu_dni($dni) {
  $dni = preg_replace("/[^0-9]/", "", trim($dni ?? ""));
  if (strlen($dni) !== 8) {
    return [
      "success" => false,
      "message" => "El DNI debe contener exactamente 8 dígitos numéricos.",
    ];
  }

  $res = apiperu_request("dni/" . $dni);
  if (empty($res["success"])) {
    return $res;
  }

  $full_name = trim($res["nombre_completo"] ?? "");
  if ($full_name === "") {
    $parts     = array_filter([
      trim($res["nombres"] ?? ""),
      trim($res["apellido_paterno"] ?? ""),
      trim($res["apellido_materno"] ?? ""),
    ]);
    $full_name = implode(" ", $parts);
  }

  return [
    "success"          => true,
    "dni"              => $res["dni"] ?? $dni,
    "nombres"          => $res["nombres"] ?? "",
    "apellido_paterno" => $res["apellido_paterno"] ?? "",
    "apellido_materno" => $res["apellido_materno"] ?? "",
    "nombre_completo"  => $full_name,
  ];
}

/**
 * Consulta datos de un contribuyente por RUC (11 dígitos).
 *
 * @param string $ruc Número de RUC.
 * @return array Datos normalizados del RUC o error.
 */
function apiperu_ruc($ruc) {
  $ruc = preg_replace("/[^0-9]/", "", trim($ruc ?? ""));
  if (strlen($ruc) !== 11) {
    return [
      "success" => false,
      "message" => "El RUC debe contener exactamente 11 dígitos numéricos.",
    ];
  }

  $res = apiperu_request("ruc/" . $ruc);
  if (empty($res["success"])) {
    return $res;
  }

  $address_parts = array_filter([
    trim($res["direccion"] ?? ""),
    trim($res["distrito"] ?? ""),
    trim($res["provincia"] ?? ""),
    trim($res["departamento"] ?? ""),
  ]);

  return [
    "success"          => true,
    "ruc"              => $res["ruc"] ?? $ruc,
    "razon_social"     => trim($res["razon_social"] ?? ""),
    "nombre_comercial" => trim($res["nombre_comercial"] ?? ""),
    "direccion"        => implode(" - ", $address_parts),
    "telefonos"        => trim($res["telefonos"] ?? ""),
    "estado"           => trim($res["estado"] ?? ""),
    "condicion"        => trim($res["condicion"] ?? ""),
    "padrones"         => trim($res["padrones"] ?? ""),
  ];
}

/**
 * Consulta el tipo de cambio SUNAT (hoy, una fecha YYYY-MM-DD o un mes YYYY-MM).
 *
 * @param string $date "hoy", fecha "YYYY-MM-DD" o periodo "YYYY-MM".
 * @return array Respuesta con compra y venta o listado mensual.
 */
function apiperu_tc($date = "hoy") {
  $clean_date = trim($date ?? "hoy");
  if ($clean_date === "") {
    $clean_date = "hoy";
  }

  if (
    $clean_date !== "hoy"
    && !preg_match("/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/", $clean_date)
    && !preg_match("/^[0-9]{4}-[0-9]{2}$/", $clean_date)
  ) {
    return [
      "success" => false,
      "message" => "Formato de fecha no válido para tipo de cambio.",
    ];
  }

  return apiperu_request("tc/" . $clean_date);
}
