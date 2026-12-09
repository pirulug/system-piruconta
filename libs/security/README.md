# Módulo de Seguridad (Security Suite)

Conjunto de clases en PHP para la protección integral de aplicaciones web, abarcando mitigación de ataques XSS (Cross-Site Scripting), cifrado simétrico robusto mediante OpenSSL, generación de tokens seguros para URLs, conversión de bases y gestión criptográfica de contraseñas.

## Estructura del Módulo

* `AntiXSS.php`: Sanitización y filtrado preventivo contra inyecciones XSS en texto plano, HTML enriquecido y arreglos asociativos/multidimensionales.
* `Cipher.php`: Cifrado y descifrado de información confidencial (AES-256-CBC), tokens seguros para URLs, hashing criptográfico y validación de contraseñas.

## Requisitos del Sistema

* PHP 8.0 o superior.
* Extensión PHP OpenSSL habilitada (para `Cipher.php`).
* Extensión PHP MBString (recomendada para manejo de caracteres UTF-8).

## 1. AntiXSS

Clase diseñada para limpiar entradas de usuario de forma agresiva contra vectores comunes de ataque XSS (etiquetas `<script>`, eventos `onload`/`onerror`, protocolos `javascript:`, data URIs no autorizados, código PHP inyectado, etc.).

### Métodos Disponibles

#### `clean(string $input, bool $escape = true): string`

Sanitiza una cadena de texto plano. Elimina caracteres de control nulos, decodifica entidades HTML maliciosas, remueve patrones de scripts y etiquetas HTML completas. Si `$escape` es `true`, aplica `htmlspecialchars` con soporte UTF-8.

```php
<?php
require_once __DIR__ . "/libs/security/AntiXSS.php";

$antixss = new AntiXSS();

$dirty_text = "<script>alert('Ataque');</script> Juan Pérez <img src=x onerror=alert(1)>";
$clean_text = $antixss->clean($dirty_text);

// Resultado: "Juan Pérez"
```

#### `cleanHtml(string $input, string $allowedTags = "..."): string`

Sanitiza contenido HTML enriquecido (Rich Text / Editores WYSIWYG) preservando etiquetas seguras como párrafos, negritas, enlaces, listas o embeds permitidos de YouTube, mientras elimina scripts y atributos maliciosos.

```php
<?php
require_once __DIR__ . "/libs/security/AntiXSS.php";

$antixss = new AntiXSS();

$dirty_html = '<p>Texto en <strong>negrita</strong> con <script>evil()</script> enlace <a href="https://ejemplo.com">aquí</a></p>';
$clean_html = $antixss->cleanHtml($dirty_html);

// Resultado: "<p>Texto en <strong>negrita</strong> con enlace <a href=\"https://ejemplo.com\">aquí</a></p>"
```

#### `cleanArray(array $data, bool $escape = true): array`

Procesa recursivamente todos los valores de un arreglo (por ejemplo `$_POST` o `$_GET`), sanitizando cada elemento de tipo cadena.

```php
<?php
require_once __DIR__ . "/libs/security/AntiXSS.php";

$antixss    = new AntiXSS();
$clean_post = $antixss->cleanArray($_POST);
```

## 2. Cipher

Clase de seguridad para cifrado simétrico bidireccional y hashing unidireccional. Utiliza por defecto el algoritmo `aes-256-cbc`.

### Inicialización y Configuración

El constructor inicializa automáticamente la clave y el vector de inicialización (IV) a partir de la constante global `APP_KEY` o un valor predeterminado, permitiendo también configuración personalizada mediante su API fluida.

```php
<?php
require_once __DIR__ . "/libs/security/Cipher.php";

// Inicialización estándar
$cipher = new Cipher();

// O con clave personalizada y métodos fluidos
$cipher = (new Cipher())
  ->secretkey("mi_clave_secreta_super_segura")
  ->secretiv("1234567890123456") // Debe tener exactamente 16 bytes
  ->method("aes-256-cbc");
```

### Cifrado y Descifrado Estándar (Base64)

#### `encrypt(string|int $plainText): string`

Cifra un dato en texto plano y lo codifica en formato Base64.

```php
$encrypted = $cipher->encrypt("Dato confidencial: 1234-5678");
```

#### `decrypt(string $cipherText): string|false`

Descifra un texto codificado en Base64. Retorna el texto original o `false` en caso de error o manipulación.

```php
$decrypted = $cipher->decrypt($encrypted);
```

### Cifrado y Descifrado Seguro para URLs (URL-Safe)

Genera tokens compactos compatibles con parámetros de URL (reemplaza caracteres `+` y `/` por `-` y `_`, y elimina el padding `=` sobrante).

#### `encryptUrl(string|int $plainText): string`

```php
$token = $cipher->encryptUrl(4589);
// Genera: "Tk9WQlN0QkVRdz09" (apto para pasar por GET ej: ?id=Tk9WQlN0QkVRdz09)
```

#### `decryptUrl(string $cipherText): string|false`

```php
$original_id = $cipher->decryptUrl($_GET["id"]);
```

### Conversión de Bases Numéricas

Permite ofuscar identificadores numéricos convirtiéndolos a cadenas alfanuméricas cortas según diferentes alfabetos (`"lowercase"`, `"uppercase"`, `"numbers"`, `"mixed"`).

```php
// Convertir número decimal a cadena alfanumérica
$short_code = $cipher->b10ToBstr(105423, "mixed");

// Recuperar el valor numérico original
$id = $cipher->bstrToB10($short_code, "mixed");
```

### Hashing y Gestión de Contraseñas

```php
// Hashing criptográfico general (SHA-256)
$hash    = $cipher->hash("documento.pdf");
$is_valid = $cipher->verifyHash("documento.pdf", $hash);

// Hashing de contraseñas de usuarios
$password_hash = $cipher->password("MiContrasenaSegura2026");

// Verificación de contraseñas
if ($cipher->verifyPassword("MiContrasenaSegura2026", $password_hash)) {
  // Contraseña correcta
}

// Comprobar si requiere rehash por actualización de algoritmos
if ($cipher->needsRehash($password_hash)) {
  $new_hash = $cipher->password("MiContrasenaSegura2026");
}
```
