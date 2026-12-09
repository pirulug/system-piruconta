<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: CONJUNTOS DE DATOS PARA EXPORTACIÓN
// -----------------------------------------------------------------------------

/**
 * Construye encabezados y filas de ejemplo o reales de la base de datos.
 *
 * @param string $dataset Nombre del conjunto (demo o users).
 * @return array Arreglo con claves 'headers', 'rows', 'filename' y 'sheet'.
 */
function build_spreadsheet_dataset($dataset) {
  if ($dataset === "users") {
    $connect = DataBase::connect();
    $query = "SELECT u.user_id, u.user_login, u.user_display_name, u.user_email, r.role_name, u.user_status, u.user_created
              FROM users u
              LEFT JOIN roles r ON r.role_id = u.role_id
              WHERE u.user_deleted IS NULL
              ORDER BY u.user_id ASC";
    $stmt = $connect->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_OBJ);

    $rows = [];
    foreach ($users as $item) {
      $rows[] = [
        $item->user_id,
        $item->user_login,
        $item->user_display_name,
        $item->user_email,
        $item->role_name ?? "Sin rol",
        $item->user_status == 1 ? "Activo" : "Inactivo",
        $item->user_created
      ];
    }

    return [
      "headers"  => ["ID", "Usuario", "Nombre", "Correo", "Rol", "Estado", "Fecha de Registro"],
      "rows"     => $rows,
      "filename" => "usuarios-" . date("Ymd-His"),
      "sheet"    => "Usuarios"
    ];
  }

  return [
    "headers" => ["Código", "Producto", "Categoría", "Stock", "Precio (S/)", "Estado"],
    "rows"    => [
      ["PRD-001", "Laptop Pro 14\"", "Tecnología", 15, 3499.90, "Activo"],
      ["PRD-002", "Mouse Inalámbrico Ergonómico", "Accesorios", 48, 89.50, "Activo"],
      ["PRD-003", "Monitor 27\" 4K IPS", "Tecnología", 8, 1290.00, "Activo"],
      ["PRD-004", "Teclado Mecánico Español", "Accesorios", 22, 245.00, "Activo"],
      ["PRD-005", "Silla Oficina Ejecutiva", "Mobiliario", 0, 680.00, "Agotado"]
    ],
    "filename" => "productos-demo-" . date("Ymd-His"),
    "sheet"    => "Productos"
  ];
}

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DE DESCARGAS (GET)
// -----------------------------------------------------------------------------
$action = clean_input($_GET["action"] ?? "");

if ($action === "export") {
  $dataset   = clean_input($_GET["dataset"] ?? "demo");
  $format    = clean_input($_GET["format"] ?? "xlsx");
  $delimiter = $_GET["delimiter"] ?? ",";
  $sheet     = clean_input($_GET["sheet_name"] ?? "");

  if (!in_array($dataset, ["demo", "users"], true)) {
    $dataset = "demo";
  }

  if (!in_array($delimiter, [",", ";", "\t"], true)) {
    $delimiter = ",";
  }

  $data = build_spreadsheet_dataset($dataset);
  $sheet_title = $sheet !== "" ? $sheet : $data["sheet"];

  if ($format === "csv") {
    Spreadsheet::downloadCsv($data["filename"] . ".csv", $data["headers"], $data["rows"], $delimiter);
  }

  Spreadsheet::downloadXlsx($data["filename"] . ".xlsx", $data["headers"], $data["rows"], $sheet_title);
}

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DE IMPORTACIÓN / LECTURA (POST)
// -----------------------------------------------------------------------------
$preview_result = null;
$uploaded_name  = "";
$preview_limit  = 50;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/components/spreadsheet.php");
    exit();
  }

  $has_header = !empty($_POST["has_header"]);
  $csv_delim  = $_POST["csv_delimiter"] ?? "auto";

  if ($csv_delim === "auto") {
    $delimiter = null;
  } elseif ($csv_delim === "tab") {
    $delimiter = "\t";
  } elseif (in_array($csv_delim, [",", ";"], true)) {
    $delimiter = $csv_delim;
  } else {
    $delimiter = null;
  }

  if (empty($_FILES["spreadsheet_file"]) || $_FILES["spreadsheet_file"]["error"] !== UPLOAD_ERR_OK) {
    Notifier::danger("Selecciona un archivo Excel (.xlsx) o CSV (.csv) válido.");
  } else {
    $tmp_path      = $_FILES["spreadsheet_file"]["tmp_name"];
    $uploaded_name = clean_input($_FILES["spreadsheet_file"]["name"]);
    $file_size     = $_FILES["spreadsheet_file"]["size"] ?? 0;

    if ($file_size > 5 * 1024 * 1024) {
      Notifier::danger("El archivo supera el tamaño máximo permitido de 5 MB.");
    } else {
      try {
        $preview_result = Spreadsheet::read($tmp_path, $has_header, $delimiter, $uploaded_name);
        Notifier::success("Archivo procesado correctamente: " . $preview_result["total"] . " fila(s) detectada(s).");
      } catch (Exception $e) {
        Notifier::danger($e->getMessage());
      }
    }
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Excel / CSV - Componentes - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Demostración de Componentes", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Componentes",
  "Excel / CSV"
]);
?>

<div class="row g-3 mb-3">
  <!-- Exportador Excel / CSV -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Exportar a Excel (.xlsx) o CSV</h5>
      </div>
      <div class="card-body">
        <p class="text-body-secondary small mb-3">
          Genera archivos reales en formato Excel OOXML (.xlsx) o CSV con UTF-8 BOM sin dependencias externas.
        </p>

        <form method="GET" action="" autocomplete="off">
          <input type="hidden" name="action" value="export" />

          <div class="mb-3">
            <label for="dataset" class="form-label">Origen de Datos</label>
            <select class="form-select" id="dataset" name="dataset">
              <option value="demo">Productos de Demostración (Ejemplo)</option>
              <option value="users">Usuarios del Sistema (Base de Datos)</option>
            </select>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="format" class="form-label">Formato de Salida</label>
              <select class="form-select" id="format" name="format">
                <option value="xlsx">Excel (.xlsx)</option>
                <option value="csv">CSV (.csv)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="delimiter" class="form-label">Delimitador CSV</label>
              <select class="form-select" id="delimiter" name="delimiter">
                <option value=",">Coma (,)</option>
                <option value=";">Punto y coma (;)</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label for="sheet_name" class="form-label">Nombre de Hoja (solo Excel)</label>
            <input type="text" class="form-control" id="sheet_name" name="sheet_name" placeholder="Ej. Reporte 2026" />
          </div>

          <div class="d-flex flex-wrap justify-content-end gap-2">
            <a href="<?= XONTROL_URL ?>/components/spreadsheet.php?action=export&dataset=demo&format=csv" class="btn btn-outline-secondary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-filetype-csv me-1"></i>
              Plantilla CSV
            </a>
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-download me-1"></i>
              Descargar Archivo
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Importador y Lector Excel / CSV -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="card-title mb-0">Importar y Leer Excel / CSV</h5>
        <a href="<?= XONTROL_URL ?>/components/spreadsheet.php?action=export&dataset=demo&format=xlsx" class="btn btn-sm btn-outline-success text-uppercase fw-bold text-nowrap">
          <i class="bi bi-file-earmark-spreadsheet me-1"></i>
          Plantilla XLSX
        </a>
      </div>
      <div class="card-body">
        <p class="text-body-secondary small mb-3">
          Sube cualquier archivo .xlsx o .csv (máx. 5 MB) para leer sus columnas y previsualizar los registros detectados.
        </p>

        <form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
          <?= csrf_field() ?>

          <div class="mb-3">
            <label for="spreadsheet_file" class="form-label">Archivo Excel o CSV <span class="text-danger">*</span></label>
            <input
              type="file"
              class="form-control"
              id="spreadsheet_file"
              name="spreadsheet_file"
              accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
              required
            />
          </div>

          <div class="row g-3 mb-3 align-items-end">
            <div class="col-md-6">
              <label for="csv_delimiter" class="form-label">Delimitador (solo CSV)</label>
              <select class="form-select" id="csv_delimiter" name="csv_delimiter">
                <option value="auto">Detección automática</option>
                <option value=",">Coma (,)</option>
                <option value=";">Punto y coma (;)</option>
                <option value="tab">Tabulación</option>
              </select>
            </div>
            <div class="col-md-6">
              <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="has_header" name="has_header" value="1" checked />
                <label class="form-check-label" for="has_header">La primera fila contiene encabezados</label>
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-upload me-1"></i>
              Leer y Previsualizar
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php if ($preview_result !== null): ?>
  <div class="bg-body p-3 rounded mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h5 class="mb-1">Resultado de Lectura: <?= $uploaded_name ?></h5>
        <div class="small text-body-secondary">
          Mostrando <?= min($preview_result["total"], $preview_limit) ?> de <?= $preview_result["total"] ?> fila(s) y <?= count($preview_result["headers"]) ?> columna(s).
        </div>
      </div>
      <div class="d-flex gap-2">
        <span class="badge bg-primary-subtle text-primary text-uppercase">Formato: <?= strtoupper($preview_result["format"]) ?></span>
        <span class="badge bg-success-subtle text-success text-uppercase">Filas: <?= $preview_result["total"] ?></span>
      </div>
    </div>

    <?php if (empty($preview_result["rows"])): ?>
      <div class="alert alert-info mb-0">
        El archivo fue leído correctamente pero no contiene filas de datos.
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle table-sm m-0">
          <thead>
            <tr>
              <th class="ps-2 text-uppercase fw-bold text-nowrap">#</th>
              <?php foreach ($preview_result["headers"] as $header): ?>
                <th class="text-uppercase fw-bold text-nowrap"><?= clean_input($header) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php
            $display_rows = array_slice($preview_result["rows"], 0, $preview_limit);
            foreach ($display_rows as $idx => $row):
            ?>
              <tr>
                <td class="ps-2 text-body-secondary"><?= $idx + 1 ?></td>
                <?php foreach ($row as $cell): ?>
                  <td><?= clean_input($cell) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h5 class="card-title mb-0">
      <i class="bi bi-code-slash me-2"></i>
      Ejemplo de Uso en PHP (Spreadsheet)
    </h5>
  </div>
  <div class="card-body">
    <pre class="mb-0"><code class="language-php">&lt;?php
$headers = ["ID", "Nombre", "Correo"];
$rows = [
  [1, "Ana López", "ana@ejemplo.com"],
  [2, "Carlos Ruiz", "carlos@ejemplo.com"],
];

// Descargar como Excel (.xlsx) o CSV (.csv)
Spreadsheet::downloadXlsx("usuarios.xlsx", $headers, $rows, "Usuarios");
Spreadsheet::downloadCsv("usuarios.csv", $headers, $rows, ",");

// Guardar en disco
Spreadsheet::saveXlsx(PATH_STORAGE . "/uploads/reporte.xlsx", $headers, $rows, "Reporte");
Spreadsheet::saveCsv(PATH_STORAGE . "/uploads/reporte.csv", $headers, $rows);

// Leer automáticamente un archivo .xlsx o .csv
$data = Spreadsheet::read($_FILES["archivo"]["tmp_name"], true, null, $_FILES["archivo"]["name"]);
// $data["format"]  => "xlsx" o "csv"
// $data["headers"] => ["ID", "Nombre", "Correo"]
// $data["rows"]    => [[1, "Ana López", "ana@ejemplo.com"], ...]
// $data["total"]   => 2</code></pre>
  </div>
</div>

<?php
script_start();
?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.js"></script>
<?php
script_end();

render_partial("xontrol/footer");
?>
