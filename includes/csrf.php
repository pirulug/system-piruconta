<?php

// -----------------------------------------------------------------------------
// SECCIÓN: GESTIÓN DE TOKENS CSRF
// -----------------------------------------------------------------------------

/**
 * Obtiene el token CSRF activo de la sesión o genera uno nuevo criptográficamente seguro.
 *
 * @return string Token CSRF hexadecimal de 64 caracteres.
 */
function csrf_token() {
  if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
  }

  return $_SESSION["csrf_token"];
}

/**
 * Genera el campo HTML oculto con el token CSRF para formularios POST.
 *
 * @return string Etiqueta input hidden lista para imprimir en formularios.
 */
function csrf_field() {
  return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '" />';
}

/**
 * Verifica que el token CSRF recibido coincida con el token almacenado en la sesión.
 *
 * @param string|null $token Token recibido opcional; si se omite se lee desde POST o GET.
 * @return bool True si el token es válido, false en caso contrario.
 */
function csrf_verify($token = null) {
  $session_token = $_SESSION["csrf_token"] ?? "";
  if ($session_token === "") {
    return false;
  }

  $provided = $token !== null ? $token : ($_POST["csrf_token"] ?? $_GET["csrf_token"] ?? "");
  if (!is_string($provided) || $provided === "") {
    return false;
  }

  return hash_equals($session_token, $provided);
}
