<?php

/**
 * MailTemplate
 *
 * Sistema de plantillas HTML para correos electrónicos con diseño global y textos
 * configurables persistidos en la tabla options, previsualización y envío asíncrono
 * integrado con send_email_async().
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class MailTemplate {

  // ---------------------------------------------------------------------------
  // SECCIÓN: CATÁLOGO Y CONFIGURACIÓN PERSISTENTE
  // ---------------------------------------------------------------------------

  /**
   * Devuelve el catálogo base de plantillas disponibles y sus valores de fábrica.
   *
   * @return array Lista asociativa indexada por identificador de plantilla.
   */
  public static function catalog() {
    $login_url = defined("XONTROL_URL") ? XONTROL_URL . "/login.php" : "http://localhost/xontrol/login.php";
    $dash_url  = defined("XONTROL_URL") ? XONTROL_URL . "/dashboard.php" : "http://localhost/xontrol/dashboard.php";

    return [
      "welcome" => [
        "label"        => "Bienvenida de Usuario",
        "description"  => "Correo de alta para nuevos usuarios registrados en el sistema.",
        "placeholders" => ["{{app_name}}", "{{user_name}}", "{{user_email}}", "{{login_url}}"],
        "config"       => [
          "subject"      => "Bienvenido a {{app_name}}",
          "preheader"    => "Tu cuenta en {{app_name}} ya está lista para usarse.",
          "heading"      => "¡Bienvenido a {{app_name}}, {{user_name}}!",
          "intro"        => "Tu cuenta ha sido creada exitosamente y ya puedes ingresar al panel administrativo para comenzar a trabajar.",
          "button_label" => "Ingresar al Panel",
          "closing"      => "Si no solicitaste esta cuenta, puedes ignorar este mensaje o contactar al administrador.",
          "accent_color" => ""
        ],
        "sample_vars" => [
          "user_name"  => "Ana López",
          "user_email" => "ana.lopez@ejemplo.com",
          "login_url"  => $login_url
        ]
      ],
      "temp-access" => [
        "label"        => "Acceso Temporal",
        "description"  => "Envío de credenciales temporales con cambio obligatorio de contraseña.",
        "placeholders" => ["{{app_name}}", "{{user_name}}", "{{user_login}}", "{{user_email}}", "{{temp_password}}", "{{login_url}}"],
        "config"       => [
          "subject"      => "Tus credenciales de acceso temporal - {{app_name}}",
          "preheader"    => "Un administrador generó una contraseña temporal para tu cuenta.",
          "heading"      => "Credenciales de Acceso Temporal",
          "intro"        => "Hola {{user_name}}, un administrador ha habilitado acceso temporal a tu cuenta en {{app_name}}. Al iniciar sesión el sistema te pedirá definir una nueva contraseña personal.",
          "button_label" => "Iniciar Sesión",
          "closing"      => "Por seguridad, no compartas esta contraseña temporal con terceros.",
          "accent_color" => ""
        ],
        "sample_vars" => [
          "user_name"     => "Carlos Mendoza",
          "user_login"    => "cmendoza",
          "user_email"    => "carlos.mendoza@ejemplo.com",
          "temp_password" => "Temp#2026!Qx",
          "login_url"     => $login_url
        ]
      ],
      "alert" => [
        "label"        => "Alerta del Sistema",
        "description"  => "Notificación operativa o de seguridad con detalle técnico y botón de acción.",
        "placeholders" => ["{{app_name}}", "{{alert_badge}}", "{{alert_details}}", "{{timestamp}}", "{{action_url}}"],
        "config"       => [
          "subject"      => "[Alerta] Notificación de {{app_name}}",
          "preheader"    => "Se registró un evento importante que requiere tu revisión.",
          "heading"      => "Notificación del Sistema",
          "intro"        => "Se ha registrado un evento importante en {{app_name}}. Revisa los detalles a continuación.",
          "button_label" => "Ir al Panel",
          "closing"      => "Este aviso se genera automáticamente según las reglas del sistema.",
          "accent_color" => ""
        ],
        "sample_vars" => [
          "alert_badge"   => "Aviso Operativo",
          "alert_details" => "Módulo: Configuración SMTP | Estado: Prueba de conexión",
          "timestamp"     => date("d/m/Y H:i:s"),
          "action_url"    => $dash_url
        ]
      ]
    ];
  }

  /**
   * Obtiene la configuración global de diseño de correos desde options.
   *
   * @return array Configuración global de marca y colores.
   */
  public static function getBranding() {
    $app_name = self::readOption("site_name", defined("APP_NAME") ? APP_NAME : "MeruStart");

    return [
      "app_name"          => $app_name,
      "accent_color"      => self::sanitizeColor(self::readOption("mail_accent_color", "#ff0055"), "#ff0055"),
      "bg_color"          => self::sanitizeColor(self::readOption("mail_bg_color", "#f4f6f8"), "#f4f6f8"),
      "header_text_color" => self::sanitizeColor(self::readOption("mail_header_text_color", "#ffffff"), "#ffffff"),
      "footer_text"       => self::readOption("mail_footer_text", "Este correo fue enviado automáticamente por {{app_name}}."),
      "show_logo"         => self::readOption("mail_show_logo", "0") == "1" ? "1" : "0",
      "white_logo"        => self::readOption("white_logo", "")
    ];
  }

  /**
   * Guarda la configuración global de diseño de correos en la tabla options.
   *
   * @param array $data Datos validados de branding.
   * @return void
   */
  public static function saveBranding($data) {
    if (!function_exists("update_option")) {
      return;
    }

    update_option("mail_accent_color", self::sanitizeColor($data["accent_color"] ?? "#ff0055", "#ff0055"));
    update_option("mail_bg_color", self::sanitizeColor($data["bg_color"] ?? "#f4f6f8", "#f4f6f8"));
    update_option("mail_header_text_color", self::sanitizeColor($data["header_text_color"] ?? "#ffffff", "#ffffff"));
    update_option("mail_footer_text", trim(strval($data["footer_text"] ?? "")));
    update_option("mail_show_logo", !empty($data["show_logo"]) ? "1" : "0");
  }

  /**
   * Obtiene la configuración efectiva de una plantilla combinando valores de fábrica y options.
   *
   * @param string $template_name Identificador de la plantilla.
   * @return array Configuración editable de la plantilla.
   */
  public static function getTemplateConfig($template_name) {
    $safe_name = self::sanitizeTemplateName($template_name);
    $catalog = self::catalog();
    $defaults = $catalog[$safe_name]["config"] ?? [];

    $saved_raw = self::readOption("mail_tpl_" . $safe_name, "");
    $saved = [];

    if ($saved_raw !== "") {
      $decoded = json_decode($saved_raw, true);
      if (is_array($decoded)) {
        $saved = $decoded;
      }
    }

    return array_merge($defaults, $saved);
  }

  /**
   * Guarda las personalizaciones de una plantilla en la tabla options.
   *
   * @param string $template_name Identificador de la plantilla.
   * @param array $data Campos editables (subject, preheader, heading, intro, button_label, closing, accent_color).
   * @return void
   */
  public static function saveTemplateConfig($template_name, $data) {
    if (!function_exists("update_option")) {
      return;
    }

    $safe_name = self::sanitizeTemplateName($template_name);
    $custom_color = trim(strval($data["accent_color"] ?? ""));
    if ($custom_color !== "" && !preg_match("/^#[0-9a-fA-F]{6}$/", $custom_color)) {
      $custom_color = "";
    }

    $payload = [
      "subject"      => trim(strval($data["subject"] ?? "")),
      "preheader"    => trim(strval($data["preheader"] ?? "")),
      "heading"      => trim(strval($data["heading"] ?? "")),
      "intro"        => trim(strval($data["intro"] ?? "")),
      "button_label" => trim(strval($data["button_label"] ?? "")),
      "closing"      => trim(strval($data["closing"] ?? "")),
      "accent_color" => $custom_color
    ];

    update_option("mail_tpl_" . $safe_name, json_encode($payload, JSON_UNESCAPED_UNICODE));
  }

  /**
   * Restablece una plantilla a sus valores de fábrica eliminando su personalización en options.
   *
   * @param string $template_name Identificador de la plantilla.
   * @return void
   */
  public static function resetTemplateConfig($template_name) {
    if (!function_exists("update_option")) {
      return;
    }

    $safe_name = self::sanitizeTemplateName($template_name);
    update_option("mail_tpl_" . $safe_name, "");
  }

  /**
   * Resuelve el asunto configurado de una plantilla reemplazando placeholders.
   *
   * @param string $template_name Identificador de la plantilla.
   * @param array $variables Variables disponibles para el asunto.
   * @param string $override_subject Asunto temporal opcional (para vista previa).
   * @return string Asunto final en texto plano.
   */
  public static function getSubject($template_name, $variables = [], $override_subject = "") {
    $branding = self::getBranding();
    $tpl_cfg  = self::getTemplateConfig($template_name);
    $subject  = $override_subject !== "" ? $override_subject : ($tpl_cfg["subject"] ?? $branding["app_name"]);

    $vars = array_merge(["app_name" => $branding["app_name"]], $variables);
    foreach ($vars as $key => $val) {
      $subject = str_replace("{{" . $key . "}}", strval($val), $subject);
    }

    return $subject;
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: RENDERIZADO Y ENVÍO
  // ---------------------------------------------------------------------------

  /**
   * Renderiza una plantilla HTML aplicando diseño global, textos guardados y variables dinámicas.
   *
   * @param string $template_name Nombre de la plantilla (welcome, temp-access, alert).
   * @param array $variables Variables dinámicas de negocio (user_name, temp_password, etc.).
   * @param array $options Sobrescrituras opcionales en memoria (branding, template_config, title).
   * @return string Documento HTML completo listo para envío o previsualización.
   * @throws Exception Si la plantilla o el layout no existen.
   */
  public static function render($template_name, $variables = [], $options = []) {
    $safe_name     = self::sanitizeTemplateName($template_name);
    $templates_dir = __DIR__ . "/templates";
    $template_path = $templates_dir . "/" . $safe_name . ".html";
    $layout_path   = $templates_dir . "/layout.html";

    if ($safe_name === "" || !file_exists($template_path)) {
      throw new Exception("MailTemplate: la plantilla '" . $safe_name . "' no existe.");
    }

    if (!file_exists($layout_path)) {
      throw new Exception("MailTemplate: no se encontró layout.html.");
    }

    $catalog  = self::catalog();
    $branding = array_merge(self::getBranding(), $options["branding"] ?? []);
    $tpl_cfg  = array_merge(self::getTemplateConfig($safe_name), $options["template_config"] ?? []);

    $app_name = $branding["app_name"];
    $app_url  = defined("APP_URL") ? APP_URL : "http://localhost";

    $tpl_color = trim(strval($tpl_cfg["accent_color"] ?? ""));
    $effective_accent = $tpl_color !== ""
      ? self::sanitizeColor($tpl_color, $branding["accent_color"])
      : self::sanitizeColor($options["accent_color"] ?? $branding["accent_color"], "#ff0055");

    $bg_color          = self::sanitizeColor($branding["bg_color"], "#f4f6f8");
    $header_text_color = self::sanitizeColor($branding["header_text_color"], "#ffffff");

    // Variables base del mensaje
    $base_vars = array_merge(
      $catalog[$safe_name]["sample_vars"] ?? [],
      [
        "app_name"          => $app_name,
        "app_url"           => $app_url,
        "accent_color"      => $effective_accent,
        "bg_color"          => $bg_color,
        "header_text_color" => $header_text_color,
        "year"              => date("Y")
      ],
      $variables
    );

    // Resolver placeholders dentro de los textos configurables (heading, intro, closing, etc.)
    $resolved_texts = [];
    foreach (["heading", "intro", "button_label", "closing", "preheader"] as $text_key) {
      $raw_text = $variables[$text_key] ?? ($tpl_cfg[$text_key] ?? "");
      foreach ($base_vars as $v_key => $v_val) {
        $raw_text = str_replace("{{" . $v_key . "}}", strval($v_val), $raw_text);
      }
      $resolved_texts[$text_key] = $raw_text;
    }

    $merged_vars = array_merge($base_vars, $resolved_texts);

    $body_tpl      = file_get_contents($template_path);
    $rendered_body = self::replacePlaceholders($body_tpl, $merged_vars);

    // Resolver pie de página
    $footer_text = strval($branding["footer_text"]);
    foreach ($base_vars as $v_key => $v_val) {
      $footer_text = str_replace("{{" . $v_key . "}}", strval($v_val), $footer_text);
    }

    // Cabecera con logotipo o texto
    $header_brand = self::buildHeaderBrand($app_name, $header_text_color, $branding["show_logo"], $branding["white_logo"], $app_url);

    $title = $options["title"] ?? self::getSubject($safe_name, $base_vars, $tpl_cfg["subject"] ?? "");

    $layout_tpl  = file_get_contents($layout_path);
    $layout_vars = [
      "title"             => $title,
      "preheader"         => $resolved_texts["preheader"],
      "app_name"          => $app_name,
      "app_url"           => $app_url,
      "accent_color"      => $effective_accent,
      "bg_color"          => $bg_color,
      "header_text_color" => $header_text_color,
      "header_brand"      => $header_brand,
      "footer_text"       => $footer_text,
      "year"              => date("Y"),
      "content"           => $rendered_body
    ];

    return self::replacePlaceholders($layout_tpl, $layout_vars, ["content", "header_brand"]);
  }

  /**
   * Renderiza una plantilla configurada y la encola mediante send_email_async().
   *
   * @param string|array $to Correo o lista de destinatarios.
   * @param string $subject Asunto del correo (si está vacío usa el asunto configurado en la plantilla).
   * @param string $template_name Nombre de la plantilla.
   * @param array $variables Variables dinámicas de la plantilla.
   * @param array $options Opciones adicionales (reply_to, accent_color, branding, template_config).
   * @return int ID del trabajo encolado en Jobs.
   * @throws Exception Si send_email_async() no está disponible.
   */
  public static function send($to, $subject, $template_name, $variables = [], $options = []) {
    if (!function_exists("send_email_async")) {
      throw new Exception("MailTemplate: la función send_email_async() no está disponible.");
    }

    $final_subject = trim(strval($subject)) !== ""
      ? $subject
      : self::getSubject($template_name, $variables);

    $options["title"] = $final_subject;
    $html = self::render($template_name, $variables, $options);
    $reply_to = $options["reply_to"] ?? null;

    return send_email_async($to, $final_subject, $html, true, $reply_to);
  }

  // ---------------------------------------------------------------------------
  // SECCIÓN: UTILIDADES INTERNAS
  // ---------------------------------------------------------------------------

  /**
   * Construye el bloque HTML de cabecera (imagen de logo o título de texto).
   *
   * @param string $app_name Nombre de la aplicación.
   * @param string $text_color Color de texto hexadecimal.
   * @param string $show_logo "1" para mostrar logo si existe.
   * @param string $white_logo Nombre de archivo del logo claro en storage/uploads/site/.
   * @param string $app_url URL base del sitio.
   * @return string
   */
  private static function buildHeaderBrand($app_name, $text_color, $show_logo, $white_logo, $app_url) {
    $escaped_name = self::escapeHtml($app_name);

    if ($show_logo === "1" && $white_logo !== "") {
      $logo_url = self::escapeHtml(rtrim($app_url, "/") . "/storage/uploads/site/" . $white_logo);
      return "<img src=\"{$logo_url}\" alt=\"{$escaped_name}\" style=\"max-height: 36px; width: auto; display: block; border: 0;\" />";
    }

    return "<h1 style=\"margin: 0; font-size: 20px; line-height: 1.3; color: {$text_color}; font-weight: 700;\">{$escaped_name}</h1>";
  }

  /**
   * Lee una opción desde base de datos evitando caché obsoleta tras guardar cambios.
   *
   * @param string $key Clave en la tabla options.
   * @param mixed $default Valor de respaldo.
   * @return mixed
   */
  private static function readOption($key, $default = "") {
    if (function_exists("get_all_options")) {
      $all = get_all_options();
      if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== "") {
        return $all[$key];
      }
      return $default;
    }

    if (function_exists("get_option")) {
      $val = get_option($key, $default);
      return ($val !== null && $val !== "") ? $val : $default;
    }

    return $default;
  }

  /**
   * Sanitiza el nombre de plantilla permitiendo solo caracteres alfanuméricos y guiones.
   *
   * @param string $name Nombre recibido.
   * @return string
   */
  private static function sanitizeTemplateName($name) {
    return preg_replace("/[^a-zA-Z0-9_\-]/", "", strval($name));
  }

  /**
   * Sustituye placeholders {{clave}} (escapado) y {{{clave}}} (HTML crudo permitido).
   *
   * @param string $template Contenido HTML con placeholders.
   * @param array $variables Mapa clave-valor.
   * @param array $raw_keys Claves permitidas para inserción sin escape en {{{clave}}}.
   * @return string
   */
  private static function replacePlaceholders($template, $variables, $raw_keys = []) {
    $result = $template;

    foreach ($variables as $key => $value) {
      $str_val = strval($value);

      if (in_array($key, $raw_keys, true)) {
        $result = str_replace("{{{" . $key . "}}}", $str_val, $result);
      }

      $escaped = self::escapeHtml($str_val);
      $result = str_replace("{{" . $key . "}}", $escaped, $result);
    }

    return $result;
  }

  /**
   * Escapa entidades HTML básicas para prevenir inyección dentro de las plantillas.
   *
   * @param string $text Texto plano.
   * @return string
   */
  private static function escapeHtml($text) {
    return str_replace(
      ["&", "<", ">", "\"", "'"],
      ["&amp;", "&lt;", "&gt;", "&quot;", "&#39;"],
      $text
    );
  }

  /**
   * Valida que un color tenga formato hexadecimal seguro (#RRGGBB).
   *
   * @param string $color Color recibido.
   * @param string $fallback Color por defecto si es inválido.
   * @return string
   */
  private static function sanitizeColor($color, $fallback = "#0d6efd") {
    $trimmed = trim(strval($color));
    if (preg_match("/^#[0-9a-fA-F]{6}$/", $trimmed)) {
      return $trimmed;
    }
    return $fallback;
  }
}
