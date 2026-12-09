<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO INTERACTIVO
// -----------------------------------------------------------------------------
$antixss = new AntiXSS();
$cipher  = new Cipher();

// Valores de prueba AntiXSS
$dirty_input = $_POST["dirty_input"] ?? "<script>alert('Ataque XSS');</script><p>Párrafo <strong>válido</strong> con <a href=\"javascript:evil()\">enlace malicioso</a>.</p>";
$clean_plain = $antixss->clean($dirty_input);
$clean_html  = $antixss->cleanHtml($dirty_input);

// Valores de prueba Cipher
$plain_text      = clean_input($_POST["plain_text"] ?? "Información Secreta 2026");
$encrypted_b64   = $cipher->encrypt($plain_text);
$decrypted_b64   = $cipher->decrypt($encrypted_b64);

$url_token       = $cipher->encryptUrl(987654);
$decrypted_token = $cipher->decryptUrl($url_token);

$test_number     = 105423;
$base_str        = $cipher->b10ToBstr($test_number, "mixed");
$recovered_num   = $cipher->bstrToB10($base_str, "mixed");

$test_pass       = "MiClaveSegura2026";
$hash_pass       = $cipher->password($test_pass);
$pass_valid      = $cipher->verifyPassword($test_pass, $hash_pass);

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Seguridad y Cifrado - Componentes - " . APP_NAME;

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
  "Seguridad"
]);
?>

<div class="row g-3">
  <!-- Sección AntiXSS -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Demostración AntiXSS</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" autocomplete="off" class="mb-3">
          <div class="mb-3">
            <label for="dirty_input" class="form-label">Entrada Cruda / Contenido Peligroso</label>
            <textarea class="form-control" id="dirty_input" name="dirty_input" rows="3"><?= htmlspecialchars($dirty_input, ENT_QUOTES, "UTF-8") ?></textarea>
          </div>
          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-sm btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-shield-check me-1"></i>
              Sanitizar Entrada
            </button>
          </div>
        </form>

        <div class="mb-3">
          <label class="form-label text-body-secondary small fw-bold">Texto Plano Sanitizado (clean):</label>
          <div class="p-2 bg-body-tertiary rounded border font-monospace small">
            <?= htmlspecialchars($clean_plain, ENT_QUOTES, "UTF-8") ?>
          </div>
        </div>

        <div>
          <label class="form-label text-body-secondary small fw-bold">HTML Enriquecido Seguro (cleanHtml):</label>
          <div class="p-2 bg-body-tertiary rounded border small">
            <?= $clean_html ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Sección Cipher -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Demostración Cipher (AES-256-CBC)</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" autocomplete="off" class="mb-3">
          <div class="mb-3">
            <label for="plain_text" class="form-label">Texto Plano a Cifrar</label>
            <input type="text" class="form-control" id="plain_text" name="plain_text" value="<?= $plain_text ?>" />
          </div>
          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-sm btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-lock me-1"></i>
              Cifrar y Probar
            </button>
          </div>
        </form>

        <div class="mb-3">
          <label class="form-label text-body-secondary small fw-bold">Cifrado Base64 (AES-256):</label>
          <div class="p-2 bg-body-tertiary rounded border font-monospace small text-break">
            <?= $encrypted_b64 ?>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label text-body-secondary small fw-bold">Descifrado Exitoso:</label>
          <div class="p-2 bg-body-tertiary rounded border font-monospace small text-success">
            <?= $decrypted_b64 ?>
          </div>
        </div>

        <div class="row g-2">
          <div class="col-sm-6">
            <label class="form-label text-body-secondary small fw-bold">Token URL Seguro (encryptUrl):</label>
            <div class="p-2 bg-body-tertiary rounded border font-monospace small text-break">
              <?= $url_token ?> &rarr; <?= $decrypted_token ?>
            </div>
          </div>
          <div class="col-sm-6">
            <label class="form-label text-body-secondary small fw-bold">Conversión Base (105423):</label>
            <div class="p-2 bg-body-tertiary rounded border font-monospace small">
              <?= $base_str ?> &rarr; <?= $recovered_num ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-header">
    <h5 class="card-title mb-0">
      <i class="bi bi-code-slash me-2"></i>
      Ejemplo de Uso en PHP (AntiXSS y Cipher)
    </h5>
  </div>
  <div class="card-body">
    <pre class="mb-0"><code class="language-php">&lt;?php
// Sanitización de entradas (includes/clean.php)
$texto_limpio = clean_input($_POST["nombre"]);
$html_seguro  = clean_html($_POST["contenido"]);

// Cifrado bidireccional AES-256-CBC y tokens URL (libs/security/Cipher.php)
$cipher     = new Cipher();
$cifrado    = $cipher->encrypt("Información Secreta");
$descifrado = $cipher->decrypt($cifrado);

$token_url  = $cipher->encryptUrl(987654);
$id_orig    = $cipher->decryptUrl($token_url);</code></pre>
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
