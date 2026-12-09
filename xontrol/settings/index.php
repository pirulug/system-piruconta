<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["SuperAdministrador"]);

$options = get_all_options();

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO
// -----------------------------------------------------------------------------
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/settings/index.php");
    exit();
  }

  $site_name            = clean_input($_POST["site_name"] ?? "");
  $site_url             = clean_input($_POST["site_url"] ?? "");
  $site_description     = clean_textarea($_POST["site_description"] ?? "");
  $site_keywords_raw    = clean_input($_POST["site_keywords"] ?? "");
  $site_maintenance_msg = clean_textarea($_POST["site_maintenance_msg"] ?? "");

  // Procesar formato de palabras clave (Tagify JSON o lista separada por comas)
  if (!empty($site_keywords_raw)) {
    $decoded = json_decode($site_keywords_raw, true);
    if (is_array($decoded)) {
      $keywords_arr  = array_column($decoded, "value");
      $site_keywords = implode(",", array_filter(array_map("clean_input", $keywords_arr)));
    } else {
      $site_keywords = $site_keywords_raw;
    }
  } else {
    $site_keywords = "";
  }

  if (empty($site_name)) {
    $errors["site_name"] = "El nombre del sitio es obligatorio.";
  }

  if (empty($site_url)) {
    $errors["site_url"] = "La URL del sitio es obligatoria.";
  }

  if (empty($errors)) {
    // Procesar Logo Claro
    if (!empty($_FILES["white_logo"]["tmp_name"])) {
      if (file_exists(PATH_ROOT . "/libs/UploadImage.php")) {
        require_once PATH_ROOT . "/libs/UploadImage.php";
        $uploader = (new UploadImage())
        ->file($_FILES["white_logo"])
        ->dir(PATH_STORAGE . "/uploads/site")
        ->convertTo("webp")
        ->prefix("logo_light_");
        $res = $uploader->upload();
        if (!empty($res["success"])) {
          update_option("white_logo", $res["file_name"]);
        }
      }
    }

    // Procesar Logo Oscuro
    if (!empty($_FILES["dark_logo"]["tmp_name"])) {
      if (file_exists(PATH_ROOT . "/libs/UploadImage.php")) {
        require_once PATH_ROOT . "/libs/UploadImage.php";
        $uploader = (new UploadImage())
        ->file($_FILES["dark_logo"])
        ->dir(PATH_STORAGE . "/uploads/site")
        ->convertTo("webp")
        ->prefix("logo_dark_");
        $res = $uploader->upload();
        if (!empty($res["success"])) {
          update_option("dark_logo", $res["file_name"]);
        }
      }
    }

    // Procesar Imagen Open Graph (Redes Sociales)
    if (!empty($_FILES["og_image"]["tmp_name"])) {
      if (file_exists(PATH_ROOT . "/libs/UploadImage.php")) {
        require_once PATH_ROOT . "/libs/UploadImage.php";
        $uploader = (new UploadImage())
        ->file($_FILES["og_image"])
        ->dir(PATH_STORAGE . "/uploads/site")
        ->convertTo("webp")
        ->prefix("og_");
        $res = $uploader->upload();
        if (!empty($res["success"])) {
          update_option("og_image", $res["file_name"]);
        }
      }
    }

    // Procesar Favicon (Generación de set completo de iconos)
    if (!empty($_FILES["favicon"]["tmp_name"])) {
      if (file_exists(PATH_ROOT . "/libs/FaviconGenerator.php")) {
        require_once PATH_ROOT . "/libs/FaviconGenerator.php";
        try {
          $generator = new FaviconGenerator(PATH_STORAGE . "/uploads/site/favicons");
          $favicons  = $generator->generate($_FILES["favicon"]["tmp_name"]);
          update_option("favicon", json_encode($favicons));
        } catch (Exception $e) {
          // Si no es un PNG válido, continuar sin abortar
        }
      }
    }

    // Actualizar campos de texto
    update_option("site_name", $site_name);
    update_option("site_url", $site_url);
    update_option("site_description", $site_description);
    update_option("site_keywords", $site_keywords);
    update_option("site_maintenance_msg", $site_maintenance_msg);

    Notifier::success("Configuración general guardada exitosamente.");

    header("Location: " . XONTROL_URL . "/settings/index.php");
    exit();
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Configuración General - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.css" />
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/tagify/tagify.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Configuración del Sistema", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Configuración",
  "General"
]);
?>

<?php require __DIR__ . "/_nav.php"; ?>

<form method="POST" enctype="multipart/form-data" autocomplete="off">
  <?= csrf_field() ?>
  <!-- Información del Sitio -->
  <div class="card mb-3">
    <div class="card-header">
      <h5 class="card-title mb-0">Información del Sitio</h5>
    </div>
    <div class="card-body">
      <div class="mb-3">
        <label for="site_name" class="form-label">Nombre del Sitio <span class="text-danger">*</span>
        </label>
        <input
          type="text"
          class="form-control <?= isset($errors['site_name']) ? 'is-invalid' : '' ?>"
          id="site_name"
          name="site_name"
          value="<?= $_POST['site_name'] ?? $options['site_name'] ?? '' ?>"
          required
        />
        <?php if (isset($errors["site_name"])): ?>
          <div class="invalid-feedback"><?= $errors["site_name"] ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="site_description" class="form-label">Descripción del Sitio</label>
        <textarea
          class="form-control"
          id="site_description"
          name="site_description"
          rows="3"
          ><?= $_POST['site_description'] ?? $options['site_description'] ?? '' ?>
        </textarea>
      </div>

      <div class="mb-3">
        <label for="site_keywords" class="form-label">Palabras Clave (Keywords SEO)</label>
        <input
          type="text"
          class="form-control"
          id="site_keywords"
          name="site_keywords"
          placeholder="erp, sistema, gestion, empresarial"
          value="<?= $_POST['site_keywords'] ?? $options['site_keywords'] ?? '' ?>"
        />
      </div>

      <div>
        <label for="site_maintenance_msg" class="form-label">Mensaje en Modo Mantenimiento</label>
        <textarea
          class="form-control"
          id="site_maintenance_msg"
          name="site_maintenance_msg"
          rows="2"
          ><?= $_POST['site_maintenance_msg'] ?? $options['site_maintenance_msg'] ?? '' ?>
        </textarea>
      </div>
    </div>
  </div>

  <!-- Identidad Visual (Cards independientes por imagen) -->
  <div class="row g-3 mb-3">
    <!-- Logo Tema Claro -->
    <div class="col-sm-6 col-lg-3">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="card-title mb-0">Logo Tema Claro</h5>
        </div>
        <div class="card-body bg-dark rounded-bottom d-flex flex-column align-items-center justify-content-center">
          <input
            type="file"
            id="white_logo"
            name="white_logo"
            data-dropimg
            data-width="220"
            data-height="70"
            data-aspect="landscape"
            data-default="<?= APP_URL ?>/storage/uploads/site/<?= $options['white_logo'] ?>"
            accept="image/*"
          />
        </div>
      </div>
    </div>

    <!-- Logo Tema Oscuro -->
    <div class="col-sm-6 col-lg-3">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="card-title mb-0">Logo Tema Oscuro</h5>
        </div>
        <div class="card-body d-flex flex-column align-items-center justify-content-center">
          <input
            type="file"
            id="dark_logo"
            name="dark_logo"
            data-dropimg
            data-width="220"
            data-height="70"
            data-aspect="landscape"
            data-default="<?= APP_URL ?>/storage/uploads/site/<?= $options['dark_logo'] ?>"
            accept="image/*"
          />
        </div>
      </div>
    </div>

    <!-- Imagen Redes Sociales (OG) -->
    <div class="col-sm-6 col-lg-3">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="card-title mb-0">Imagen Redes Sociales (OG)</h5>
        </div>
        <div class="card-body d-flex flex-column align-items-center justify-content-center">
          <input
            type="file"
            id="og_image"
            name="og_image"
            data-dropimg
            data-width="220"
            data-height="115"
            data-aspect="landscape"
            data-default="<?= APP_URL ?>/storage/uploads/site/<?= $options['og_image'] ?>"
            accept="image/*"
          />
        </div>
      </div>
    </div>

    <!-- Favicon del Sistema -->
    <div class="col-sm-6 col-lg-3">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="card-title mb-0">Favicon del Sistema</h5>
        </div>
        <div class="card-body d-flex flex-column align-items-center justify-content-center">
          <input
            type="file"
            id="favicon"
            name="favicon"
            data-dropimg
            data-width="80"
            data-height="80"
            data-aspect="square"
            data-default="<?= APP_URL ?>/storage/uploads/site/favicons/<?= json_decode($options['favicon'] ?? '', true)['android-chrome-192x192'] ?? json_decode($options['favicon'] ?? '', true)['favicon-32x32'] ?? '' ?>"
            accept="image/png"
          />
        </div>
      </div>
    </div>
  </div>

  <!-- Ajustes del Sistema -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title mb-0">Ajustes del Sistema</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6">
          <label for="app_version" class="form-label">Versión del Sistema</label>
          <input
            type="text"
            class="form-control"
            id="app_version"
            value="<?= APP_VERSION ?>"
            readonly
          />
        </div>
      </div>
    </div>
  </div>

  <!-- Botonera Sticky fuera del row -->
  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/dashboard.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
      <i class="bi bi-x-lg me-2"></i>
      <span>Cancelar</span>
    </a>
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Configuración</span>
    </button>
  </div>
</form>

<?php script_start(); ?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/tagify/tagify.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/settings/index.js"></script>
<?php script_end(); ?>

<?php
render_partial("xontrol/footer");
