# Funciones de Sanitización y Seguridad (AntiXSS / Clean)

Este documento define las reglas para la sanitización de datos de entrada en formularios y peticiones en la aplicación.

## 1. Regla General de Sanitización
Todo dato proveniente del usuario (`$_POST`, `$_GET`, `$_REQUEST`, `$_COOKIE`) debe ser sanitizado utilizando las funciones del módulo `includes/clean.php` antes de ser procesado o almacenado en la base de datos.

Está **prohibido** almacenar entradas crudas sin sanitizar.

## 2. Funciones Obligatorias por Tipo de Entrada

### A. Texto Plano e Inputs Simples (`clean_input`)
Para campos de texto convencionales (`type="text"`, nombres, identificadores, códigos SKU, etc.):
```php
$user_login = clean_input($_POST["user_login"] ?? "");
$first_name = clean_input($_POST["first_name"] ?? "");
```

### B. Correos Electrónicos (`clean_email`)
Para campos de email (`type="email"`):
```php
$user_email = clean_email($_POST["user_email"] ?? "");
```

### C. Áreas de Texto Plano (`clean_textarea`)
Para elementos `<textarea>` que contienen texto sin formato HTML (descripciones, notas, mensajes de mantenimiento):
```php
$site_description = clean_textarea($_POST["site_description"] ?? "");
```

### D. Contenido HTML Enriquecido / WYSIWYG (`clean_html`)
Para editores enriquecidos donde se permite formato HTML seguro:
```php
$article_content = clean_html($_POST["content"] ?? "");
```

### E. Arreglos y Colecciones (`clean_array` o `clean`)
Para arreglos completos o estructuras multidimensionales:
```php
$sanitized_data = clean_array($_POST["meta"] ?? []);
```

## 3. Ejemplo Estándar en Procesamiento POST

```php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $user_login   = clean_input($_POST["user_login"] ?? "");
  $user_email   = clean_email($_POST["user_email"] ?? "");
  $display_name = clean_input($_POST["user_display_name"] ?? "");
  $bio          = clean_textarea($_POST["bio"] ?? "");
  $role_id      = $_POST["role_id"] ?? 0;
  
  // Validaciones y persistencia PDO
}
```
