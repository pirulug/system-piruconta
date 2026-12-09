<?php
/**
 * Tarea y Manejador de Envío de Correos (Send Mails Job)
 * MeruStart - PiruAdmin
 *
 * Se encarga de procesar los envíos de correo en cola mediante PHPMailer
 * y la configuración SMTP almacenada en el sistema.
 *
 * Invocación independiente (CLI):
 *   php cron/jobs/send-mails.php           # Procesa la cola de correos pendientes
 *   php cron/jobs/send-mails.php --watch   # Worker continuo para correos
 */

if (!defined("PATH_ROOT")) {
  require_once dirname(__DIR__, 2) . "/includes/core.php";
}

// -----------------------------------------------------------------------------
// SECCIÓN: FUNCIÓN CONTROLADORA DEL ENVÍO DE CORREOS
// -----------------------------------------------------------------------------

/**
 * Ejecuta el envío de un correo electrónico utilizando PHPMailer y SMTP.
 *
 * @param array $payload Datos del correo (to, subject, body, is_html, reply_to).
 * @param PDO|null $connect Conexión PDO opcional.
 * @return string Mensaje de éxito de la operación.
 * @throws Exception Si faltan datos, la librería o falla el servidor SMTP.
 */
function send_mail_job($payload, $connect = null) {
  if (empty($payload["to"])) {
    throw new Exception("El destinatario (to) es obligatorio para el envío.");
  }

  $options    = get_all_options();
  $site_name  = !empty($options["site_name"]) ? $options["site_name"] : APP_NAME;
  $host       = $options["smtp_host"] ?? "";
  $port       = intval($options["smtp_port"] ?? 587);
  $encryption = $options["smtp_encryption"] ?? "tls";
  $username   = $options["smtp_email"] ?? "";
  $password   = $options["smtp_password"] ?? "";

  if (empty($host) || empty($username)) {
    throw new Exception("Configuración SMTP incompleta en el sistema.");
  }

  $mailer_path = PATH_ROOT . "/libs/php-mailer/PHPMailer.php";
  if (!file_exists($mailer_path)) {
    throw new Exception("La librería PHPMailer no se encuentra disponible.");
  }

  require_once PATH_ROOT . "/libs/php-mailer/Exception.php";
  require_once PATH_ROOT . "/libs/php-mailer/PHPMailer.php";
  require_once PATH_ROOT . "/libs/php-mailer/SMTP.php";

  $mail = new PHPMailer\PHPMailer\PHPMailer(true);

  try {
    $mail->isSMTP();
    $mail->Host       = $host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $username;
    $mail->Password   = $password;
    $mail->Port       = $port;
    $mail->Timeout    = 15;
    $mail->CharSet    = "UTF-8";

    if ($encryption === "ssl") {
      $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($encryption === "tls") {
      $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    } else {
      $mail->SMTPAutoTLS = false;
      $mail->SMTPSecure  = false;
    }

    $mail->setFrom($username, $site_name);

    // Destinatarios múltiples o individual
    if (is_array($payload["to"])) {
      foreach ($payload["to"] as $address) {
        $mail->addAddress(trim($address));
      }
    } else {
      $mail->addAddress(trim($payload["to"]));
    }

    if (!empty($payload["reply_to"])) {
      $mail->addReplyTo(trim($payload["reply_to"]));
    }

    if (!empty($payload["cc"])) {
      $cc_list = is_array($payload["cc"]) ? $payload["cc"] : explode(",", $payload["cc"]);
      foreach ($cc_list as $cc_item) {
        $mail->addCC(trim($cc_item));
      }
    }

    if (!empty($payload["bcc"])) {
      $bcc_list = is_array($payload["bcc"]) ? $payload["bcc"] : explode(",", $payload["bcc"]);
      foreach ($bcc_list as $bcc_item) {
        $mail->addBCC(trim($bcc_item));
      }
    }

    // Adjuntos
    if (!empty($payload["attachments"]) && is_array($payload["attachments"])) {
      foreach ($payload["attachments"] as $attachment) {
        if (file_exists($attachment)) {
          $mail->addAttachment($attachment);
        }
      }
    }

    $mail->isHTML($payload["is_html"] ?? true);
    $mail->Subject = $payload["subject"] ?? ("Notificación de " . APP_NAME);
    $mail->Body    = $payload["body"] ?? "";

    $mail->send();

    $destination = is_array($payload["to"]) ? implode(", ", $payload["to"]) : $payload["to"];
    return "Correo enviado exitosamente a " . $destination;
  } catch (Exception $e) {
    throw new Exception("Error SMTP: " . $mail->ErrorInfo);
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: REGISTRO EN EL MOTOR DE JOBS
// -----------------------------------------------------------------------------
if (class_exists("Jobs")) {
  Jobs::register("send_email", "send_mail_job");
  Jobs::register("send_mails", "send_mail_job");
}

// -----------------------------------------------------------------------------
// SECCIÓN: EJECUCIÓN DIRECTA VÍA CLI
// -----------------------------------------------------------------------------
if (php_sapi_name() === "cli" && isset($argv[0]) && realpath($argv[0]) === realpath(__FILE__)) {
  $is_watch      = in_array("--watch", $argv) || in_array("-w", $argv);
  $sleep_seconds = 3;

  foreach ($argv as $arg) {
    if (str_starts_with($arg, "--sleep=")) {
      $sleep_val     = intval(substr($arg, 8));
      $sleep_seconds = $sleep_val > 0 ? $sleep_val : 3;
    }
  }

  echo "=========================================================\n";
  echo " " . APP_NAME . " - Worker de Correos Electrónicos (send-mails)\n";
  echo " Fecha: " . date("Y-m-d H:i:s") . "\n";
  if ($is_watch) {
    echo " Modo continuo: Escuchando cada {$sleep_seconds} segundo(s)...\n";
    echo " Presiona Ctrl + C para detener.\n";
  }
  echo "=========================================================\n\n";

  $connect = DataBase::connect();

  if ($is_watch) {
    set_time_limit(0);
    while (true) {
      try {
        $connect->query("SELECT 1");
      } catch (Throwable $e) {
        $connect = DataBase::connect();
      }

      $result = Jobs::work("default", 10, $connect);
      if (!empty($result["total"]) && $result["total"] > 0) {
        $now = date("Y-m-d H:i:s");
        echo "[{$now}] Procesados: {$result['processed']} | Fallidos: {$result['failed']}\n";
        if (!empty($result["details"])) {
          foreach ($result["details"] as $detail) {
            $tag = ($detail["status"] === "completed") ? "OK" : "ERROR";
            $msg = $detail["output"] ?? ($detail["error"] ?? "");
            echo "  -> [#{$detail['id']}] {$tag}: {$msg}\n";
          }
        }
      }

      sleep($sleep_seconds);
    }
  } else {
    $result = Jobs::work("default", 10, $connect);
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
  }
}
