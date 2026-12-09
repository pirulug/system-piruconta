<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DE VALIDACIÓN DE PRUEBA
// -----------------------------------------------------------------------------
$validator = null;
$form_data = [
  "demo_login"                 => "",
  "demo_email"                 => "",
  "demo_age"                   => "",
  "demo_website"               => "",
  "demo_role"                  => "",
  "demo_password"              => "",
  "demo_password_confirmation" => ""
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/components/validator.php");
    exit();
  }

  $form_data = [
    "demo_login"                 => clean_input($_POST["demo_login"] ?? ""),
    "demo_email"                 => clean_email($_POST["demo_email"] ?? ""),
    "demo_age"                   => clean_input($_POST["demo_age"] ?? ""),
    "demo_website"               => clean_input($_POST["demo_website"] ?? ""),
    "demo_role"                  => clean_input($_POST["demo_role"] ?? ""),
    "demo_password"              => $_POST["demo_password"] ?? "",
    "demo_password_confirmation" => $_POST["demo_password_confirmation"] ?? ""
  ];

  $validator = Validator::make(
    $form_data,
    [
      "demo_login"    => "required|min:3|max:30|alpha_dash|unique:users,user_login",
      "demo_email"    => "required|email|unique:users,user_email",
      "demo_age"      => "required|integer|min_val:18|max_val:99",
      "demo_website"  => "url",
      "demo_role"     => "required|in:admin,editor,viewer",
      "demo_password" => "required|min:8|confirmed"
    ],
    [
      "demo_login"    => "Usuario",
      "demo_email"    => "Correo electrónico",
      "demo_age"      => "Edad",
      "demo_website"  => "Sitio web",
      "demo_role"     => "Perfil",
      "demo_password" => "Contraseña"
    ]
  );

  if ($validator->fails()) {
    Notifier::danger("Se encontraron " . count($validator->errors()) . " error(es) de validación en el formulario.");
  } else {
    Notifier::success("Todos los campos pasaron la validación correctamente.");
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Validador de Formularios - Componentes - " . APP_NAME;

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
  "Validador de Formularios"
]);
?>

<div class="row g-3 mb-3">
  <!-- Formulario Interactivo -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Prueba de Reglas (Bootstrap 5)</h5>
      </div>
      <div class="card-body">
        <p class="text-body-secondary small mb-3">
          Envía datos inválidos o correos ya registrados en <code>users</code> (ej. <code>admin@gmail.com</code>) para comprobar la validación campo por campo.
        </p>

        <form method="POST" action="" novalidate autocomplete="off">
          <?= csrf_field() ?>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="demo_login" class="form-label">Usuario <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= $validator ? $validator->invalidClass("demo_login") : "" ?>"
                id="demo_login"
                name="demo_login"
                value="<?= $form_data["demo_login"] ?>"
                placeholder="Ej. juan_perez"
              />
              <?= $validator ? $validator->feedback("demo_login") : "" ?>
            </div>

            <div class="col-md-6">
              <label for="demo_email" class="form-label">Correo electrónico <span class="text-danger">*</span></label>
              <input
                type="email"
                class="form-control <?= $validator ? $validator->invalidClass("demo_email") : "" ?>"
                id="demo_email"
                name="demo_email"
                value="<?= $form_data["demo_email"] ?>"
                placeholder="correo@ejemplo.com"
              />
              <?= $validator ? $validator->feedback("demo_email") : "" ?>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label for="demo_age" class="form-label">Edad (18-99) <span class="text-danger">*</span></label>
              <input
                type="number"
                class="form-control <?= $validator ? $validator->invalidClass("demo_age") : "" ?>"
                id="demo_age"
                name="demo_age"
                value="<?= $form_data["demo_age"] ?>"
                placeholder="25"
              />
              <?= $validator ? $validator->feedback("demo_age") : "" ?>
            </div>

            <div class="col-md-4">
              <label for="demo_role" class="form-label">Perfil <span class="text-danger">*</span></label>
              <select class="form-select <?= $validator ? $validator->invalidClass("demo_role") : "" ?>" id="demo_role" name="demo_role">
                <option value="">-- Seleccionar --</option>
                <option value="admin" <?= $form_data["demo_role"] === "admin" ? "selected" : "" ?>>Administrador</option>
                <option value="editor" <?= $form_data["demo_role"] === "editor" ? "selected" : "" ?>>Editor</option>
                <option value="viewer" <?= $form_data["demo_role"] === "viewer" ? "selected" : "" ?>>Lector</option>
              </select>
              <?= $validator ? $validator->feedback("demo_role") : "" ?>
            </div>

            <div class="col-md-4">
              <label for="demo_website" class="form-label">Sitio Web (opcional)</label>
              <input
                type="text"
                class="form-control <?= $validator ? $validator->invalidClass("demo_website") : "" ?>"
                id="demo_website"
                name="demo_website"
                value="<?= $form_data["demo_website"] ?>"
                placeholder="https://ejemplo.com"
              />
              <?= $validator ? $validator->feedback("demo_website") : "" ?>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="demo_password" class="form-label">Contraseña (mín. 8) <span class="text-danger">*</span></label>
              <input
                type="password"
                class="form-control <?= $validator ? $validator->invalidClass("demo_password") : "" ?>"
                id="demo_password"
                name="demo_password"
                placeholder="Ingresar contraseña"
                data-pr-toggle-password
              />
              <?= $validator ? $validator->feedback("demo_password") : "" ?>
            </div>

            <div class="col-md-6">
              <label for="demo_password_confirmation" class="form-label">Confirmar Contraseña <span class="text-danger">*</span></label>
              <input
                type="password"
                class="form-control"
                id="demo_password_confirmation"
                name="demo_password_confirmation"
                placeholder="Repetir contraseña"
                data-pr-toggle-password
              />
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <a href="<?= XONTROL_URL ?>/components/validator.php" class="btn btn-outline-secondary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-arrow-counterclockwise me-1"></i>
              Limpiar
            </a>
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-check2-square me-1"></i>
              Validar Datos
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Reglas Disponibles -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Reglas Soportadas</h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle table-sm m-0">
            <thead>
              <tr>
                <th class="text-uppercase fw-bold text-nowrap">Regla</th>
                <th class="text-uppercase fw-bold text-nowrap">Descripción</th>
              </tr>
            </thead>
            <tbody class="small">
              <tr><td class="font-monospace fw-bold">required</td><td>Campo obligatorio</td></tr>
              <tr><td class="font-monospace fw-bold">email</td><td>Formato de correo válido</td></tr>
              <tr><td class="font-monospace fw-bold">min:N / max:N</td><td>Longitud mínima / máxima</td></tr>
              <tr><td class="font-monospace fw-bold">numeric / integer</td><td>Número o entero válido</td></tr>
              <tr><td class="font-monospace fw-bold">min_val / max_val</td><td>Rango numérico</td></tr>
              <tr><td class="font-monospace fw-bold">alpha_dash</td><td>Letras, números, - y _</td></tr>
              <tr><td class="font-monospace fw-bold">url</td><td>URL válida</td></tr>
              <tr><td class="font-monospace fw-bold">in:a,b,c</td><td>Valor dentro de una lista</td></tr>
              <tr><td class="font-monospace fw-bold">confirmed / same</td><td>Coincidencia con otro campo</td></tr>
              <tr><td class="font-monospace fw-bold">regex:/.../</td><td>Expresión regular</td></tr>
              <tr><td class="font-monospace fw-bold">unique:tbl,col[,id,pk]</td><td>Unicidad en base de datos</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h5 class="card-title mb-0">
      <i class="bi bi-code-slash me-2"></i>
      Ejemplo de Uso en PHP (Validator)
    </h5>
  </div>
  <div class="card-body">
    <pre class="mb-0"><code class="language-php">&lt;?php
$v = Validator::make(
  $_POST,
  [
    "user_login"    => "required|min:3|max:30|alpha_dash|unique:users,user_login",
    "user_email"    => "required|email|unique:users,user_email," . $user_id . ",user_id",
    "user_password" => "required|min:8|confirmed"
  ],
  [
    "user_login"    => "Usuario",
    "user_email"    => "Correo electrónico",
    "user_password" => "Contraseña"
  ]
);

if ($v->fails()) {
  Notifier::danger("Por favor corrige los errores en el formulario.");
}

// En la vista HTML (Bootstrap 5):
// &lt;input class="form-control &lt;?= $v->invalidClass("user_email") ?&gt;" name="user_email" /&gt;
// &lt;?= $v->feedback("user_email") ?&gt;</code></pre>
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
