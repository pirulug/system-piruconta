<?php

// -----------------------------------------------------------------------------
// SECCIÓN: FUNCIONES GENERALES DEL SISTEMA
// -----------------------------------------------------------------------------

/**
 * Obtiene el valor de una opción de configuración almacenada en la base de datos.
 *
 * @param string $key Clave única de la opción.
 * @param mixed $default Valor de retorno por defecto si no existe la opción.
 * @return mixed Valor almacenado o valor por defecto.
 */
function get_option($key, $default = "") {
  static $cached_options = null;

  if ($cached_options === null) {
    $cached_options = get_all_options();
  }

  return array_key_exists($key, $cached_options) ? $cached_options[$key] : $default;
}

/**
 * Obtiene todas las opciones de configuración del sistema en un arreglo asociativo.
 *
 * @return array Arreglo asociativo clave-valor de todas las opciones.
 */
function get_all_options() {
  $connect = DataBase::connect();
  if (!$connect) {
    return [];
  }

  $query = "SELECT option_key, option_value FROM options";
  $stmt  = $connect->prepare($query);
  $stmt->execute();
  $rows  = $stmt->fetchAll(PDO::FETCH_OBJ);

  $options = [];
  foreach ($rows as $row) {
    $options[$row->option_key] = $row->option_value;
  }

  return $options;
}

/**
 * Actualiza o inserta el valor de una opción de configuración en la base de datos.
 *
 * @param string $key Clave de la opción.
 * @param mixed $value Nuevo valor para la opción.
 * @return bool True si la operación fue exitosa, false de lo contrario.
 */
function update_option($key, $value) {
  $connect = DataBase::connect();
  if (!$connect) {
    return false;
  }

  $query = "INSERT INTO options (option_key, option_value) 
            VALUES (:key, :val) 
            ON DUPLICATE KEY UPDATE option_value = :val_update";
  $stmt  = $connect->prepare($query);
  $stmt->bindParam(":key", $key);
  $stmt->bindParam(":val", $value);
  $stmt->bindParam(":val_update", $value);
  return $stmt->execute();
}

/**
 * Genera las opciones de combinaciones de nombres disponibles para el nombre a mostrar (display_name).
 *
 * @param string $login Nombre de usuario.
 * @param string $first_name Nombre(s) de la persona.
 * @param string $last_name Primer apellido.
 * @param string $second_last_name Segundo apellido.
 * @return array Lista de combinaciones únicas de nombres no vacías.
 */
function get_display_name_options($login = "", $first_name = "", $last_name = "", $second_last_name = "") {
  $options = [];

  $login            = trim($login ?? "");
  $first_name       = trim($first_name ?? "");
  $last_name        = trim($last_name ?? "");
  $second_last_name = trim($second_last_name ?? "");

  if ($login !== "") {
    $options[] = $login;
  }
  if ($first_name !== "") {
    $options[] = $first_name;
  }
  if ($last_name !== "") {
    $options[] = $last_name;
  }
  if ($first_name !== "" && $last_name !== "") {
    $options[] = $first_name . " " . $last_name;
    $options[] = $last_name . " " . $first_name;
  }
  if ($second_last_name !== "") {
    if ($last_name !== "") {
      $options[] = $last_name . " " . $second_last_name;
    }
    if ($first_name !== "" && $last_name !== "") {
      $options[] = $first_name . " " . $last_name . " " . $second_last_name;
      $options[] = $last_name . " " . $second_last_name . " " . $first_name;
    }
  }

  return array_values(array_unique(array_filter($options)));
}

// -----------------------------------------------------------------------------
// SECCIÓN: RATE LIMITING DE LOGIN
// -----------------------------------------------------------------------------

/**
 * Obtiene el registro de intentos de login de la IP actual desde usermeta.
 * Usa user_id = NULL y usermeta_key = 'login_attempt_<ip_hash>'.
 *
 * @return object|null Fila de usermeta o null si no existe.
 */
function login_get_attempt_record() {
  $connect = DataBase::connect();
  if (!$connect) {
    return null;
  }

  $ip  = $_SERVER["REMOTE_ADDR"] ?? "unknown";
  $key = "login_attempt_" . md5($ip);

  $query = "SELECT * FROM usermeta WHERE user_id IS NULL AND usermeta_key = :key LIMIT 1";
  $stmt  = $connect->prepare($query);
  $stmt->bindParam(":key", $key);
  $stmt->execute();

  return $stmt->fetch(PDO::FETCH_OBJ) ?: null;
}

/**
 * Registra un intento fallido de login para la IP actual en usermeta.
 * Incrementa el contador y activa el bloqueo al alcanzar el límite.
 *
 * @return void
 */
function login_record_failed_attempt() {
  $connect = DataBase::connect();
  if (!$connect) {
    return;
  }

  $max_attempts = defined("LOGIN_MAX_ATTEMPTS") ? LOGIN_MAX_ATTEMPTS : 5;
  $lockout_secs = defined("LOGIN_LOCKOUT_SECONDS") ? LOGIN_LOCKOUT_SECONDS : 900;

  $ip  = $_SERVER["REMOTE_ADDR"] ?? "unknown";
  $key = "login_attempt_" . md5($ip);

  $record = login_get_attempt_record();

  if (!$record) {
    // Primer intento fallido: crear registro
    $data = json_encode([
      "count"      => 1,
      "first_at"   => date("Y-m-d H:i:s"),
      "locked_at"  => null,
      "unlock_at"  => null,
    ]);

    $query = "INSERT INTO usermeta (user_id, usermeta_key, usermeta_value) VALUES (NULL, :key, :val)";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":key", $key);
    $stmt->bindParam(":val", $data);
    $stmt->execute();
  } else {
    $payload = json_decode($record->usermeta_value, true) ?? [];
    $count   = intval($payload["count"] ?? 0) + 1;

    $locked_at = $payload["locked_at"] ?? null;
    $unlock_at = $payload["unlock_at"] ?? null;

    // Activar bloqueo al alcanzar el límite por primera vez
    if ($count >= $max_attempts && empty($locked_at)) {
      $locked_at = date("Y-m-d H:i:s");
      $unlock_at = date("Y-m-d H:i:s", time() + $lockout_secs);
    }

    $data = json_encode([
      "count"     => $count,
      "first_at"  => $payload["first_at"] ?? date("Y-m-d H:i:s"),
      "locked_at" => $locked_at,
      "unlock_at" => $unlock_at,
    ]);

    $query = "UPDATE usermeta SET usermeta_value = :val WHERE user_id IS NULL AND usermeta_key = :key";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":val", $data);
    $stmt->bindParam(":key", $key);
    $stmt->execute();
  }
}

/**
 * Comprueba si la IP actual está bloqueada por exceso de intentos fallidos.
 * Libera el bloqueo automáticamente en BD cuando expira el tiempo de espera.
 *
 * @return bool True si está bloqueada, false si puede intentar nuevamente.
 */
function login_is_locked_out() {
  $record = login_get_attempt_record();
  if (!$record) {
    return false;
  }

  $payload   = json_decode($record->usermeta_value, true) ?? [];
  $unlock_at = $payload["unlock_at"] ?? null;
  $locked_at = $payload["locked_at"] ?? null;

  if (empty($locked_at)) {
    return false;
  }

  // Bloqueo expirado: limpiar registro en BD
  if (!empty($unlock_at) && strtotime($unlock_at) <= time()) {
    login_clear_attempts();
    return false;
  }

  return true;
}

/**
 * Retorna los segundos restantes de bloqueo para la IP actual.
 *
 * @return int Segundos restantes o 0 si no está bloqueada.
 */
function login_lockout_remaining() {
  $record = login_get_attempt_record();
  if (!$record) {
    return 0;
  }

  $payload   = json_decode($record->usermeta_value, true) ?? [];
  $unlock_at = $payload["unlock_at"] ?? null;

  if (empty($unlock_at)) {
    return 0;
  }

  $remaining = strtotime($unlock_at) - time();
  return max(0, $remaining);
}

/**
 * Retorna el número de intentos fallidos actuales de la IP.
 *
 * @return int Número de intentos fallidos registrados.
 */
function login_failed_attempts() {
  $record = login_get_attempt_record();
  if (!$record) {
    return 0;
  }

  $payload = json_decode($record->usermeta_value, true) ?? [];
  return intval($payload["count"] ?? 0);
}

/**
 * Elimina el registro de intentos fallidos de la IP actual en usermeta.
 * Se llama tras un login exitoso.
 *
 * @return void
 */
function login_clear_attempts() {
  $connect = DataBase::connect();
  if (!$connect) {
    return;
  }

  $ip  = $_SERVER["REMOTE_ADDR"] ?? "unknown";
  $key = "login_attempt_" . md5($ip);

  $query = "DELETE FROM usermeta WHERE user_id IS NULL AND usermeta_key = :key";
  $stmt  = $connect->prepare($query);
  $stmt->bindParam(":key", $key);
  $stmt->execute();
}

// -----------------------------------------------------------------------------
// SECCIÓN: COLA DE CORREOS ASÍNCRONOS (JOBS)
// -----------------------------------------------------------------------------

/**
 * Encola un correo electrónico para su envío asíncrono mediante el sistema de Jobs.
 *
 * @param string|array $to Destinatario o lista de destinatarios.
 * @param string $subject Asunto del mensaje.
 * @param string $body Contenido o cuerpo del correo.
 * @param bool $is_html Indica si el correo se envía en formato HTML.
 * @param string|null $reply_to Dirección de respuesta opcional.
 * @return int ID del trabajo registrado en la cola de base de datos.
 */
function send_email_async($to, $subject, $body, $is_html = true, $reply_to = null) {
  if (!class_exists("Jobs") && file_exists(PATH_ROOT . "/libs/jobs/Jobs.php")) {
    require_once PATH_ROOT . "/libs/jobs/Jobs.php";
  }

  $payload = [
    "to"      => $to,
    "subject" => $subject,
    "body"    => $body,
    "is_html" => !empty($is_html)
  ];

  if (!empty($reply_to)) {
    $payload["reply_to"] = $reply_to;
  }

  return Jobs::dispatch("send_email", $payload);
}

// -----------------------------------------------------------------------------
// SECCIÓN: SEGURIDAD Y CIFRADO DE PARÁMETROS
// -----------------------------------------------------------------------------

/**
 * Cifra un identificador o valor para su uso seguro en parámetros de URL.
 *
 * @param string|int $id Identificador a cifrar.
 * @return string Identificador cifrado compatible con URL.
 */
function encrypt_id($id) {
  if (!class_exists("Cipher") && file_exists(PATH_ROOT . "/libs/Cipher.php")) {
    require_once PATH_ROOT . "/libs/Cipher.php";
  }

  if (class_exists("Cipher")) {
    static $cipher = null;
    if ($cipher === null) {
      $cipher = new Cipher();
    }
    return $cipher->encryptUrl($id);
  }

  return $id;
}

/**
 * Descifra un identificador recibido desde una URL.
 *
 * @param string $token Token o identificador cifrado.
 * @return string|false Identificador original desencriptado o false si es inválido.
 */
function decrypt_id($token) {
  if (!class_exists("Cipher") && file_exists(PATH_ROOT . "/libs/Cipher.php")) {
    require_once PATH_ROOT . "/libs/Cipher.php";
  }

  if (class_exists("Cipher")) {
    static $cipher = null;
    if ($cipher === null) {
      $cipher = new Cipher();
    }
    return $cipher->decryptUrl($token);
  }

  return $token;
}

// -----------------------------------------------------------------------------
// SECCIÓN: NOTIFICACIONES FLASH
// -----------------------------------------------------------------------------

/**
 * Helper corto para acceder a un canal de Notifier.
 *
 * @param string $channel Canal de salida (bootstrap, toast, swal, sweetalert).
 * @return NotifierChannel
 */
function notify($channel = "bootstrap") {
  $normalized = strtolower(trim($channel));

  if ($normalized === "toast") {
    return Notifier::toast();
  }

  if ($normalized === "swal" || $normalized === "sweetalert") {
    return Notifier::swal();
  }

  return Notifier::bootstrap();
}


