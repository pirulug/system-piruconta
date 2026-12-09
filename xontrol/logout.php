<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y DESTRUCCIÓN DE SESIÓN
// -----------------------------------------------------------------------------
require_once __DIR__ . "/../includes/core.php";

// Limpiar cookie y token persistente de recordarme si existen
if (!empty($_COOKIE["remember_token"])) {
  $token_hash = hash("sha256", $_COOKIE["remember_token"]);
  $query      = "UPDATE usermeta SET usermeta_value = '' WHERE usermeta_key = 'remember_token' AND usermeta_value = :token";
  $stmt       = $connect->prepare($query);
  $stmt->bindParam(":token", $token_hash);
  $stmt->execute();

  $is_https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
    || (!empty($_SERVER["SERVER_PORT"]) && $_SERVER["SERVER_PORT"] == 443);

  setcookie("remember_token", "", [
    "expires"  => time() - 3600,
    "path"     => "/",
    "domain"   => "",
    "secure"   => $is_https,
    "httponly" => true,
    "samesite" => "Lax",
  ]);
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {
  $params = session_get_cookie_params();
  setcookie(
    session_name(),
    "",
    time() - 42000,
    $params["path"],
    $params["domain"],
    $params["secure"],
    $params["httponly"]
  );
}

session_destroy();

header("Location: " . XONTROL_URL . "/login.php");
exit();

