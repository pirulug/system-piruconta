<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["SuperAdministrador"]);

$backups_dir = PATH_STORAGE . "/backups";
if (!is_dir($backups_dir)) {
  mkdir($backups_dir, 0755, true);
}

// Proteger directorio de respaldos contra acceso HTTP directo
$htaccess_path = $backups_dir . "/.htaccess";
if (!file_exists($htaccess_path)) {
  file_put_contents($htaccess_path, "Require all denied\n");
}

/**
 * Formatea bytes en una cadena legible.
 *
 * @param int $bytes Tamaño en bytes.
 * @return string
 */
function format_backup_bytes($bytes) {
  $bytes = intval($bytes);
  if ($bytes >= 1048576) {
    return round($bytes / 1048576, 2) . " MB";
  }
  if ($bytes >= 1024) {
    return round($bytes / 1024, 2) . " KB";
  }
  return $bytes . " B";
}

// -----------------------------------------------------------------------------
// SECCIÓN: DESCARGA DE RESPALDO GUARDADO (GET)
// -----------------------------------------------------------------------------
$action = clean_input($_GET["action"] ?? "");
if ($action === "download_saved") {
  $file = basename(clean_input($_GET["file"] ?? ""));
  $path = $backups_dir . "/" . $file;

  if ($file !== "" && preg_match("/\.(sql|sql\.gz)$/i", $file) && file_exists($path)) {
    if (ob_get_length()) {
      ob_end_clean();
    }
    $mime = str_ends_with(strtolower($file), ".gz") ? "application/gzip" : "application/sql; charset=UTF-8";
    header("Content-Type: " . $mime);
    header("Content-Disposition: attachment; filename=\"" . $file . "\"");
    header("Content-Length: " . filesize($path));
    readfile($path);
    exit();
  }

  Notifier::danger("El archivo de respaldo solicitado no existe.");
  header("Location: " . XONTROL_URL . "/system/backup.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: ACCIONES POST (EXPORTAR, GUARDAR EN SERVIDOR, ELIMINAR)
// -----------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/system/backup.php");
    exit();
  }

  $post_action = clean_input($_POST["post_action"] ?? "");

  if ($post_action === "download" || $post_action === "save_server") {
    $selected_tables = is_array($_POST["tables"] ?? null) ? clean_array($_POST["tables"]) : [];
    $compress        = ($_POST["format"] ?? "sql") === "gz";
    $include_drop    = !empty($_POST["include_drop"]);
    $include_data    = !empty($_POST["include_data"]);

    $options = [
      "include_drop" => $include_drop,
      "include_data" => $include_data
    ];

    try {
      if ($post_action === "download") {
        BackupSQL::download("", $selected_tables, $compress, $options, $connect);
      } else {
        $ext = $compress && function_exists("gzencode") ? ".sql.gz" : ".sql";
        $filename = (defined("DB_NAME") ? DB_NAME : "backup") . "-" . date("Ymd-His") . $ext;
        BackupSQL::save($backups_dir . "/" . $filename, $selected_tables, $compress, $options, $connect);
        Notifier::success("Respaldo guardado en el servidor: " . $filename);
      }
    } catch (Exception $e) {
      Notifier::danger($e->getMessage());
    }

    header("Location: " . XONTROL_URL . "/system/backup.php");
    exit();
  }

  if ($post_action === "delete_saved") {
    $file = basename(clean_input($_POST["file"] ?? ""));
    $path = $backups_dir . "/" . $file;

    if ($file !== "" && preg_match("/\.(sql|sql\.gz)$/i", $file) && file_exists($path)) {
      @unlink($path);
      Notifier::success("Respaldo " . $file . " eliminado del servidor.");
    } else {
      Notifier::danger("No se encontró el archivo de respaldo.");
    }

    header("Location: " . XONTROL_URL . "/system/backup.php");
    exit();
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: DATOS PARA LA VISTA
// -----------------------------------------------------------------------------
$tables = BackupSQL::tables($connect);
$total_rows = 0;
$total_size = 0;
foreach ($tables as $tbl) {
  $total_rows += $tbl["rows"];
  $total_size += $tbl["size_bytes"];
}

$saved_backups = [];
$backup_glob = glob($backups_dir . "/*.{sql,gz}", GLOB_BRACE);
if (is_array($backup_glob)) {
  foreach ($backup_glob as $path) {
    $saved_backups[] = [
      "name"     => basename($path),
      "size"     => filesize($path),
      "modified" => filemtime($path)
    ];
  }
  usort($saved_backups, function ($a, $b) {
    return $b["modified"] <=> $a["modified"];
  });
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Respaldo SQL - Sistema - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Respaldo de Base de Datos (SQL)", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Sistema",
  "Respaldo SQL"
]);
?>

<?php require __DIR__ . "/_nav.php"; ?>

<form method="POST" action="" id="backupForm" autocomplete="off">
  <?= csrf_field() ?>

  <div class="row g-3 mb-3">
    <!-- Selección de Tablas -->
    <div class="col-lg-7">
      <div class="card h-100">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="card-title mb-0">Tablas de <?= defined("DB_NAME") ? DB_NAME : "Base de Datos" ?></h5>
            <div class="small text-body-secondary">
              <?= count($tables) ?> tabla(s) | <?= $total_rows ?> fila(s) aprox. | <?= format_backup_bytes($total_size) ?>
            </div>
          </div>
          <div class="d-flex gap-1">
            <button type="button" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap" id="btnSelectAllTables">
              <i class="bi bi-check-all me-1"></i>
              Todas
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap" id="btnUnselectAllTables">
              <i class="bi bi-square me-1"></i>
              Ninguna
            </button>
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle table-sm m-0">
              <thead>
                <tr>
                  <th class="ps-2 text-uppercase fw-bold text-nowrap" style="width: 40px;"></th>
                  <th class="text-uppercase fw-bold text-nowrap">Tabla</th>
                  <th class="text-uppercase fw-bold text-nowrap">Motor</th>
                  <th class="text-end text-uppercase fw-bold text-nowrap">Filas</th>
                  <th class="text-end pe-2 text-uppercase fw-bold text-nowrap">Tamaño</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($tables as $tbl): ?>
                  <tr>
                    <td class="ps-2">
                      <input class="form-check-input backup-table-check" type="checkbox" name="tables[]" value="<?= $tbl["name"] ?>" checked />
                    </td>
                    <td class="fw-bold font-monospace"><?= $tbl["name"] ?></td>
                    <td class="small text-body-secondary"><?= $tbl["engine"] ?></td>
                    <td class="text-end"><?= $tbl["rows"] ?></td>
                    <td class="text-end pe-2 small"><?= format_backup_bytes($tbl["size_bytes"]) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Opciones de Exportación -->
    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="card-title mb-0">Opciones de Respaldo</h5>
        </div>
        <div class="card-body">
          <p class="text-body-secondary small mb-3">
            Exporta estructura y registros directamente mediante PDO sin depender de mysqldump.
          </p>

          <div class="mb-3">
            <label for="format" class="form-label">Formato de Archivo</label>
            <select class="form-select" id="format" name="format">
              <option value="sql">SQL sin comprimir (.sql)</option>
              <?php if (function_exists("gzencode")): ?>
                <option value="gz">Comprimido GZip (.sql.gz)</option>
              <?php endif; ?>
            </select>
          </div>

          <div class="mb-3">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" id="include_drop" name="include_drop" value="1" checked />
              <label class="form-check-label" for="include_drop">Incluir DROP TABLE IF EXISTS</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="include_data" name="include_data" value="1" checked />
              <label class="form-check-label" for="include_data">Incluir datos (INSERT INTO)</label>
            </div>
          </div>

          <div class="d-grid gap-2">
            <button type="submit" name="post_action" value="download" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-download me-1"></i>
              Descargar Respaldo
            </button>
            <button type="submit" name="post_action" value="save_server" class="btn btn-outline-success text-uppercase fw-bold text-nowrap">
              <i class="bi bi-hdd me-1"></i>
              Guardar en Servidor
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>

<!-- Historial de Respaldos Guardados en Servidor -->
<div class="bg-body p-3 rounded">
  <h5 class="mb-3">Respaldos Guardados en Servidor (storage/backups/)</h5>

  <div class="table-responsive">
    <table class="table table-hover align-middle table-sm m-0">
      <thead>
        <tr>
          <th class="ps-2 text-uppercase fw-bold text-nowrap">Archivo</th>
          <th class="text-uppercase fw-bold text-nowrap">Tamaño</th>
          <th class="text-uppercase fw-bold text-nowrap">Fecha de Creación</th>
          <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($saved_backups)): ?>
          <tr>
            <td colspan="4" class="text-center py-4 text-body-secondary">
              Aún no hay respaldos guardados en el servidor.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($saved_backups as $bk): ?>
            <tr>
              <td class="ps-2 font-monospace fw-bold"><?= $bk["name"] ?></td>
              <td><?= format_backup_bytes($bk["size"]) ?></td>
              <td><?= date("d M Y H:i:s", $bk["modified"]) ?></td>
              <td class="text-end pe-3 text-nowrap">
                <div class="d-flex justify-content-end gap-1">
                  <a href="<?= XONTROL_URL ?>/system/backup.php?action=download_saved&file=<?= urlencode($bk["name"]) ?>" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
                    <i class="bi bi-download me-1"></i>
                    Descargar
                  </a>
                  <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_action" value="delete_saved" />
                    <input type="hidden" name="file" value="<?= $bk["name"] ?>" />
                    <button type="submit" class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap">
                      <i class="bi bi-trash me-1"></i>
                      Eliminar
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
script_start();
?>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/system/backup.js"></script>
<?php
script_end();

render_partial("xontrol/footer");
?>
