# MailTemplate - Plantillas HTML de Correo

Motor ligero de plantillas HTML responsive para correos electrónicos en PHP nativo, con reemplazo seguro de variables `{{clave}}` y envío asíncrono integrado con `send_email_async()`.

## Plantillas Incluidas

* `templates/layout.html`: Contenedor base responsive compatible con clientes de correo.
* `templates/welcome.html`: Correo de bienvenida para nuevos usuarios.
* `templates/temp-access.html`: Envío de credenciales de acceso temporal.
* `templates/alert.html`: Notificación o alerta del sistema con etiqueta, detalle y botón de acción.

## Uso Básico

```php
<?php
// Renderizar y encolar en Jobs mediante send_email_async()
MailTemplate::send(
  "usuario@ejemplo.com",
  "Bienvenido a " . APP_NAME,
  "welcome",
  [
    "user_name"      => "Ana López",
    "user_email"     => "usuario@ejemplo.com",
    "custom_message" => "Tu cuenta está lista.",
    "login_url"      => XONTROL_URL . "/login.php"
  ]
);

// Renderizar solo el HTML
$html = MailTemplate::render("alert", [
  "alert_badge"   => "Alerta",
  "alert_title"   => "Evento detectado",
  "alert_message" => "Descripción del evento."
]);
```
