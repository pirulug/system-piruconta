<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO Y SANITIZACIÓN
// -----------------------------------------------------------------------------
$saved_content = null;
$saved_plain   = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action = clean_input($_POST["action"] ?? "save");

  if ($action === "save") {
    $raw_content   = $_POST["wysi_content"] ?? "";
    $saved_content = clean_html($raw_content);
    $saved_plain   = clean_textarea($raw_content);
    Notifier::success("Contenido procesado y sanitizado exitosamente con AntiXSS.");
  }
}

// Contenido por defecto para la demostración inicial
$default_content = $saved_content !== null ? $saved_content : "<h2>Editor WYSIWYG Integrado</h2><p>Este componente proporciona una experiencia de edicion enriquecida, ligera y totalmente compatible con el modo oscuro y claro de <strong>PiruAdmin</strong>.</p><blockquote>La simplicidad combinada con la potencia crea interfaces limpias y confiables.</blockquote><p>Funcionalidades disponibles en esta barra de herramientas:</p><ul><li>Formato de encabezados (H1 - H4) y parrafos estandar.</li><li>Estilos de texto: <strong>Negrita</strong>, <em>Cursiva</em>, <u>Subrayado</u> y <s>Tachado</s>.</li><li>Alineacion de parrafos: Izquierda, Centro, Derecha y Justificado.</li><li>Listas ordenadas y desordenadas con niveles de sangria.</li><li>Insercion de enlaces externos e imagenes configurables.</li></ul>";

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Editor WYSI - Componentes - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/wysi/wysi.css" />
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.css" />
<style>
  :root {
    --wysi-primary: var(--bs-primary, #027ffe);
    --wysi-hover: var(--bs-primary-border-subtle, #0266cb);
    --wysi-highlight: rgba(var(--bs-primary-rgb, 2, 127, 254), 0.15);
  }
  .wysi-live-preview img {
    max-width: 100%;
    height: auto;
  }
</style>
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Demostración de Componentes", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Componentes",
  "Editor WYSI"
]);
?>

<!-- Fila 1: Editor Principal y Previsualización -->
<div class="row g-3 mb-3">
  <!-- Columna Formulario con Editor Estándar -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h5 class="card-title mb-0">
          <i class="bi bi-pencil-square me-2"></i>
          Editor Principal (Barra Completa)
        </h5>
        <div class="d-flex gap-1">
          <button type="button" id="btn_template_article" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap" title="Cargar plantilla de artículo">
            <i class="bi bi-file-earmark-text me-1"></i>
            Artículo
          </button>
          <button type="button" id="btn_template_notice" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap" title="Cargar plantilla de comunicado">
            <i class="bi bi-megaphone me-1"></i>
            Aviso
          </button>
          <button type="button" id="btn_clear_standard" class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap" title="Limpiar contenido">
            <i class="bi bi-trash me-1"></i>
            Limpiar
          </button>
        </div>
      </div>
      <div class="card-body">
        <form method="POST" action="" autocomplete="off" id="form_wysi_standard">
          <input type="hidden" name="action" value="save" />

          <div class="mb-3">
            <label for="wysi_standard" class="form-label">
              Contenido del Documento <span class="text-danger">*</span>
            </label>
            <textarea
              class="form-control"
              id="wysi_standard"
              name="wysi_content"
              rows="10"
              required
            ><?= $default_content ?></textarea>
          </div>

          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
            <div class="small text-body-secondary">
              <i class="bi bi-shield-check text-success me-1"></i>
              Sanitizado mediante <code>clean_html()</code> en el servidor
            </div>
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-floppy me-1"></i>
              Guardar y Procesar
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Columna Previsualización y Salida en Tiempo Real -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h5 class="card-title mb-0">
          <i class="bi bi-eye me-2"></i>
          Previsualización en Vivo
        </h5>
        <div class="d-flex align-items-center gap-1">
          <span class="badge bg-body-secondary text-body" id="char_count">0 caracteres</span>
          <span class="badge bg-body-secondary text-body" id="word_count">0 palabras</span>
        </div>
      </div>
      <div class="card-body d-flex flex-column">
        <!-- Renderizado Visual -->
        <div class="mb-3 flex-grow-1">
          <label class="form-label text-body-secondary small fw-bold text-uppercase">
            <i class="bi bi-window me-1"></i>
            Salida Renderizada
          </label>
          <div
            id="wysi_live_preview"
            class="p-3 bg-body-tertiary rounded border overflow-auto wysi-live-preview"
            style="min-height: 180px; max-height: 260px;"
          ></div>
        </div>

        <!-- Código HTML Crudo -->
        <div>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label text-body-secondary small fw-bold text-uppercase mb-0">
              <i class="bi bi-code-square me-1"></i>
              Markup HTML Generado
            </label>
            <button type="button" id="btn_copy_html" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap py-0 px-2" style="font-size: 0.75rem;">
              <i class="bi bi-clipboard me-1"></i>
              Copiar HTML
            </button>
          </div>
          <pre class="mb-0 overflow-auto" style="max-height: 160px;"><code id="wysi_live_html" class="language-markup"></code></pre>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Fila 2: Editor Compacto y Guía Técnica de Integración -->
<div class="row g-3">
  <!-- Columna Editor Compacto -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">
          <i class="bi bi-sliders me-2"></i>
          Editor Compacto (Herramientas Básicas)
        </h5>
      </div>
      <div class="card-body">
        <p class="text-body-secondary small mb-3">
          Ideal para áreas de comentarios, notas cortas, resúmenes ejecutivos o modales que requieren un conjunto mínimo de opciones de formato.
        </p>

        <div class="mb-3">
          <label for="wysi_compact" class="form-label">
            Nota Rápida / Resumen
          </label>
          <textarea
            class="form-control"
            id="wysi_compact"
            rows="5"
          ><p>Esta es una nota con <strong>formato rápido</strong>, ideal para registrar comentarios con <a href="#">enlaces</a> o elementos destacados en viñetas:</p><ul><li>Punto importante uno</li><li>Punto importante dos</li></ul></textarea>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
          <button type="button" id="btn_insert_quote" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap">
            <i class="bi bi-chat-square-quote me-1"></i>
            Insertar Cita
          </button>
          <button type="button" id="btn_get_compact" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
            <i class="bi bi-journal-code me-1"></i>
            Ver HTML Compacto
          </button>
        </div>

        <div id="compact_output_container" class="mt-3 d-none">
          <div class="fw-bold small mb-1 text-body-secondary">HTML capturado desde JavaScript:</div>
          <pre class="mb-0 overflow-auto"><code id="compact_output_code" class="language-markup"></code></pre>
        </div>
      </div>
    </div>
  </div>

  <!-- Columna Guía de Integración y API -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">
          <i class="bi bi-journal-bookmark me-2"></i>
          Guía de Integración y Métodos
        </h5>
      </div>
      <div class="card-body">
        <div class="mb-3">
          <div class="fw-bold text-body mb-1">
            <i class="bi bi-1-circle me-1 text-primary"></i>
            Carga de Estilos en el Head
          </div>
          <pre class="mb-0"><code class="language-markup">&lt;link rel="stylesheet" href="&lt;?= APP_URL ?&gt;/xontrol/_static/assets/plugins/wysi/wysi.css" /&gt;</code></pre>
        </div>

        <div class="mb-3">
          <div class="fw-bold text-body mb-1">
            <i class="bi bi-2-circle me-1 text-primary"></i>
            Textarea en el Formulario
          </div>
          <pre class="mb-0"><code class="language-markup">&lt;textarea id="mi_editor" name="descripcion" class="form-control"&gt;&lt;?= $item-&gt;descripcion ?&gt;&lt;/textarea&gt;</code></pre>
        </div>

        <div class="mb-3">
          <div class="fw-bold text-body mb-1">
            <i class="bi bi-3-circle me-1 text-primary"></i>
            Carga de Script e Inicialización
          </div>
          <pre class="mb-0"><code class="language-markup">&lt;script src="&lt;?= APP_URL ?&gt;/xontrol/_static/assets/plugins/wysi/wysi.js"&gt;&lt;/script&gt;
&lt;script&gt;
  Wysi({
    el: "#mi_editor",
    height: 250,
    tools: ["format", "|", "bold", "italic", "|", "ul", "ol", "|", "link"]
  });
&lt;/script&gt;</code></pre>
        </div>

        <div>
          <div class="fw-bold text-body mb-1">
            <i class="bi bi-4-circle me-1 text-primary"></i>
            Sanitización en el Backend (PHP)
          </div>
          <pre class="mb-0"><code class="language-php">&lt;?php
$descripcion_segura = clean_html($_POST["descripcion"]);</code></pre>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
script_start();
?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/wysi/wysi.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/components/wysi.js"></script>
<?php
script_end();

render_partial("xontrol/footer");
?>
