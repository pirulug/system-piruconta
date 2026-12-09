<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["SuperAdministrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: DESCUBRIMIENTO DE ARCHIVOS EN storage/log/
// -----------------------------------------------------------------------------
$log_dir = PATH_STORAGE . "/log";
if (!is_dir($log_dir)) {
  mkdir($log_dir, 0755, true);
}

/**
 * Formatea bytes en una cadena legible (B, KB, MB).
 *
 * @param int $bytes Tamaño en bytes.
 * @return string
 */
function format_log_bytes($bytes) {
  $bytes = intval($bytes);
  if ($bytes >= 1048576) {
    return round($bytes / 1048576, 2) . " MB";
  }
  if ($bytes >= 1024) {
    return round($bytes / 1024, 2) . " KB";
  }
  return $bytes . " B";
}

$log_files = [];
$found = glob($log_dir . "/*.log");
if (is_array($found)) {
  foreach ($found as $path) {
    $name = basename($path);
    $log_files[$name] = [
      "name"     => $name,
      "path"     => $path,
      "size"     => filesize($path),
      "modified" => filemtime($path)
    ];
  }
}

ksort($log_files);

$selected_file = basename(clean_input($_REQUEST["file"] ?? ""));
if ($selected_file === "" || !isset($log_files[$selected_file])) {
  $keys = array_keys($log_files);
  $selected_file = $keys[0] ?? "";
}

// -----------------------------------------------------------------------------
// SECCIÓN: DESCARGA (GET) Y LIMPIEZA (POST)
// -----------------------------------------------------------------------------
$action = clean_input($_GET["action"] ?? "");

if ($action === "download" && $selected_file !== "" && isset($log_files[$selected_file])) {
  $target_path = $log_files[$selected_file]["path"];

  if (ob_get_length()) {
    ob_end_clean();
  }

  header("Content-Type: text/plain; charset=UTF-8");
  header("Content-Disposition: attachment; filename=\"" . $selected_file . "\"");
  header("Content-Length: " . filesize($target_path));
  readfile($target_path);
  exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/system/logs.php");
    exit();
  }

  $post_action = clean_input($_POST["post_action"] ?? "");

  if ($post_action === "clear_log" && $selected_file !== "" && isset($log_files[$selected_file])) {
    file_put_contents($log_files[$selected_file]["path"], "");
    Notifier::success("Archivo " . $selected_file . " vaciado correctamente.");
  }

  header("Location: " . XONTROL_URL . "/system/logs.php?file=" . urlencode($selected_file));
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: LECTURA Y FILTRADO DE LÍNEAS
// -----------------------------------------------------------------------------
$search = clean_input($_GET["search"] ?? "");
$level  = clean_input($_GET["level"] ?? "");
$limit  = intval($_GET["limit"] ?? 200);
if (!in_array($limit, [100, 200, 500, 1000], true)) {
  $limit = 200;
}

$display_lines = [];
$total_lines   = 0;

if ($selected_file !== "" && isset($log_files[$selected_file])) {
  $all_lines = file($log_files[$selected_file]["path"], FILE_IGNORE_NEW_LINES);
  if (is_array($all_lines)) {
    $total_lines = count($all_lines);
    $all_lines   = array_reverse($all_lines);

    foreach ($all_lines as $line) {
      if ($level !== "" && stripos($line, $level) === false) {
        continue;
      }
      if ($search !== "" && stripos($line, $search) === false) {
        continue;
      }

      $display_lines[] = $line;
      if (count($display_lines) >= $limit) {
        break;
      }
    }
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Visor de Logs - Sistema - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Visor de Logs del Sistema", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Sistema",
  "Visor de Logs"
]);
?>

<?php require __DIR__ . "/_nav.php"; ?>

<!-- Barra de Controles y Filtros -->
<div class="bg-body p-3 rounded mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <?php if ($selected_file !== "" && isset($log_files[$selected_file])): ?>
        <span class="badge bg-primary-subtle text-primary text-uppercase">
          <?= $selected_file ?>
        </span>
        <span class="small text-body-secondary">
          Tamaño: <?= format_log_bytes($log_files[$selected_file]["size"]) ?> |
          Total líneas: <?= $total_lines ?> |
          Modificado: <?= date("d M Y H:i:s", $log_files[$selected_file]["modified"]) ?>
        </span>
      <?php else: ?>
        <span class="small text-body-secondary">No se encontraron archivos .log en storage/log/</span>
      <?php endif; ?>
    </div>

    <?php if ($selected_file !== "" && isset($log_files[$selected_file])): ?>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= XONTROL_URL ?>/system/logs.php?action=download&file=<?= urlencode($selected_file) ?>" class="btn btn-outline-primary text-uppercase fw-bold text-nowrap">
          <i class="bi bi-download me-1"></i>
          Descargar
        </a>
        <form method="POST" action="">
          <?= csrf_field() ?>
          <input type="hidden" name="post_action" value="clear_log" />
          <input type="hidden" name="file" value="<?= $selected_file ?>" />
          <button type="submit" class="btn btn-outline-danger text-uppercase fw-bold text-nowrap">
            <i class="bi bi-trash me-1"></i>
            Vaciar Log
          </button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <hr class="my-2" />

  <form method="GET" autocomplete="off">
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
      <select name="file" class="form-select w-auto" aria-label="Archivo de log">
        <?php if (empty($log_files)): ?>
          <option value="">Sin archivos .log</option>
        <?php else: ?>
          <?php foreach ($log_files as $name => $info): ?>
            <option value="<?= $name ?>" <?= $selected_file === $name ? "selected" : "" ?>>
              <?= $name ?> (<?= format_log_bytes($info["size"]) ?>)
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>

      <select name="level" class="form-select w-auto" aria-label="Nivel">
        <option value="">Todos los niveles</option>
        <option value="ERROR" <?= $level === "ERROR" ? "selected" : "" ?>>ERROR</option>
        <option value="FAILED" <?= $level === "FAILED" ? "selected" : "" ?>>FAILED</option>
        <option value="WARNING" <?= $level === "WARNING" ? "selected" : "" ?>>WARNING</option>
        <option value="RETRYING" <?= $level === "RETRYING" ? "selected" : "" ?>>RETRYING</option>
        <option value="OK" <?= $level === "OK" ? "selected" : "" ?>>OK</option>
      </select>

      <select name="limit" class="form-select w-auto" aria-label="Límite de líneas">
        <option value="100" <?= $limit === 100 ? "selected" : "" ?>>Últimas 100</option>
        <option value="200" <?= $limit === 200 ? "selected" : "" ?>>Últimas 200</option>
        <option value="500" <?= $limit === 500 ? "selected" : "" ?>>Últimas 500</option>
        <option value="1000" <?= $limit === 1000 ? "selected" : "" ?>>Últimas 1000</option>
      </select>

      <div class="input-group w-auto flex-grow-1" style="max-width: 400px;">
        <input type="text" name="search" class="form-control" placeholder="Filtrar texto en el log..." value="<?= $search ?>" />
        <?php if ($search !== "" || $level !== ""): ?>
          <a href="<?= XONTROL_URL ?>/system/logs.php?file=<?= urlencode($selected_file) ?>" class="btn btn-outline-secondary px-3 text-uppercase small fw-bold text-nowrap">
            <i class="bi bi-x-lg me-1"></i>
            Limpiar
          </a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary px-3 text-uppercase small fw-bold text-nowrap">
          <i class="bi bi-search me-1"></i>
          Filtrar
        </button>
      </div>
    </div>
  </form>
</div>

<!-- Visor de Contenido -->
<div class="bg-body p-3 rounded">
  <?php if (empty($display_lines)): ?>
    <div class="text-center py-4 text-body-secondary">
      No hay entradas para mostrar en este archivo de log.
    </div>
  <?php else: ?>
    <div class="bg-body-tertiary p-3 rounded font-monospace small" style="max-height: 600px; overflow-y: auto;">
      <?php foreach ($display_lines as $idx => $line): ?>
        <?php
        $line_class = "text-body";
        if (stripos($line, "ERROR") !== false || stripos($line, "FATAL") !== false || stripos($line, "FAILED") !== false) {
          $line_class = "text-danger";
        } elseif (stripos($line, "WARNING") !== false || stripos($line, "RETRYING") !== false) {
          $line_class = "text-warning";
        } elseif (stripos($line, " OK") !== false || stripos($line, "SUCCESS") !== false) {
          $line_class = "text-success";
        }
        ?>
        <div class="py-1 border-bottom text-break <?= $line_class ?>">
          <?= clean_input($line) ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php render_partial("xontrol/footer"); ?>
