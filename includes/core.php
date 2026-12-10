<?php

require_once __DIR__ . "/../config.php";

// Inicializacion de sesion segura
$is_https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
  || (!empty($_SERVER["SERVER_PORT"]) && $_SERVER["SERVER_PORT"] == 443);

if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params([
    "lifetime" => 0,
    "path"     => "/",
    "domain"   => "",
    "secure"   => $is_https,
    "httponly" => true,
    "samesite" => "Lax",
  ]);
  session_start();
}

// Control de errores y entorno
if (defined("APP_ENV") && APP_ENV === "development") {
  ini_set("display_errors", "1");
  ini_set("display_startup_errors", "1");
  error_reporting(E_ALL);
} else {
  ini_set("display_errors", "0");
  ini_set("display_startup_errors", "0");
  ini_set("log_errors", "1");
  ini_set("error_log", dirname(__DIR__) . "/storage/log/php-errors.log");
  error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// Zona horaria
$app_timezone = defined("APP_TIMEZONE") && !empty(APP_TIMEZONE) ? APP_TIMEZONE : "America/Lima";
date_default_timezone_set($app_timezone);

// Rutas y constantes internas del sistema
if (!defined("XONTROL_URL")) {
  define("XONTROL_URL", APP_URL . "/xontrol");
}
if (!defined("PATH_ROOT")) {
  define("PATH_ROOT", dirname(__DIR__));
}
if (!defined("PATH_INCLUDES")) {
  define("PATH_INCLUDES", __DIR__);
}
if (!defined("PATH_FRONT")) {
  define("PATH_FRONT", dirname(__DIR__) . "/front");
}
if (!defined("PATH_XONTROL")) {
  define("PATH_XONTROL", dirname(__DIR__) . "/xontrol");
}
if (!defined("PATH_STORAGE")) {
  define("PATH_STORAGE", dirname(__DIR__) . "/storage");
}
if (!defined("APP_VERSION")) {
  $version_file = PATH_ROOT . "/VERSION";
  define("APP_VERSION", file_exists($version_file) ? trim(file_get_contents($version_file)) : "0.0.0");
}

require_once __DIR__ . "/DataBase.php";
require_once __DIR__ . "/template_engine.php";
require_once __DIR__ . "/access.php";
require_once __DIR__ . "/Sidebar.php";
require_once __DIR__ . "/clean.php";
require_once __DIR__ . "/csrf.php";
require_once __DIR__ . "/functions.php";
require_once __DIR__ . "/accounting.php";
require_once __DIR__ . "/apiperu.php";

$lib_files = [
  "/libs/notifier/Notifier.php",
  "/libs/uploader/UploadImage.php",
  "/libs/uploader/UploadFile.php",
  "/libs/uploader/FaviconGenerator.php",
  "/libs/security/Cipher.php",
  "/libs/security/AntiXSS.php",
  "/libs/barcode/BarcCode.php",
  "/libs/qrcode/QRCode.php",
  "/libs/fpdf/fpdf.php",
  "/libs/spreadsheet/Spreadsheet.php",
  "/libs/mail/MailTemplate.php",
  "/libs/backup/BackupSQL.php",
  "/libs/validator/Validator.php",
  "/libs/jobs/Jobs.php",
];

foreach ($lib_files as $lib_file) {
  $lib_path = PATH_ROOT . $lib_file;
  if (file_exists($lib_path)) {
    require_once $lib_path;
  }
}

// Configuracion de la base de datos
$db = (new DataBase())
->host(DB_HOST)
->name(DB_NAME)
->user(DB_USER)
->password(DB_PASS);

$connect = $db->getConnection();
