# Notifier - Sistema de Notificaciones Flash

Sistema integral y modular de notificaciones flash en PHP basado en sesiones, diseñado para desacoplar el encolado de mensajes de su representación visual final.

## Estructura Modular

El módulo se compone de una fachada estática, un gestor de canal y tres submódulos especializados de renderizado:

* `Notifier.php`: Fachada estática central con atajos directos y acceso a canales (`bootstrap()`, `toast()`, `swal()`), manteniendo retrocompatibilidad con `Notifier::getInstance()`.
* `Channel.php`: Clase `NotifierChannel` que encapsula encolado, consulta, limpieza y renderizado para cada canal sin estado mutable compartido.
* `Bootstrap.php`: Submódulo para renderizado de alertas nativas de Bootstrap 5 (con cierre dismissible y agrupación automática en listas).
* `SweetAlert2.php`: Submódulo para generación de modales y toasts interactivos mediante SweetAlert2 (con soporte de título opcional).
* `Toast.php`: Submódulo para notificaciones emergentes no bloqueantes (soporta Toastify JS y Bootstrap 5 Toasts nativos).

## Requisitos

* PHP 8.0 o superior.
* Sesiones de PHP activas (`session_start()`).
* Bootstrap 5 / SweetAlert2 / Toastify en las vistas según el canal utilizado.

## 1. Encolado de Mensajes (Notifier API)

Los mensajes se registran en controladores o scripts de procesamiento antes de una redirección:

### Atajos Directos (Canal por defecto: Bootstrap)

```php
<?php
// Notificación de éxito
Notifier::success("Registro guardado exitosamente.");

// Notificación de error / peligro (error() es alias de danger())
Notifier::danger("No se pudo procesar la solicitud.");
Notifier::error("Error al validar el formulario.");

// Notificación de advertencia
Notifier::warning("El registro ya existía previamente.");

// Notificación informativa
Notifier::info("Se ha enviado un correo de verificación.");
```

### Por Canal Explícito

```php
<?php
// Canal Bootstrap
Notifier::bootstrap()->danger("Error en los campos del formulario.");

// Canal Toast (Toastify / Bootstrap Toast)
Notifier::toast()->info("Sincronización en segundo plano completada.");
Notifier::toast()->success("Archivo subido.");

// Canal SweetAlert2 (alias corto swal() o sweetalert(), con título opcional)
Notifier::swal()->success("Operación completada con éxito.", "¡Éxito!");
Notifier::swal()->error("No se pudo eliminar el registro.", "Error");
```

### Helper Global Opcional (`notify()`)

Disponible globalmente desde `includes/functions.php`:

```php
<?php
notify()->success("Guardado.");
notify("toast")->info("Sincronizado.");
notify("swal")->success("Listo.", "¡Éxito!");
```

### Encadenamiento Completo (Fluent API)

```php
<?php
Notifier::swal()
  ->title("Confirmación")
  ->message("¿Deseas continuar con la operación?")
  ->warning()
  ->add();
```

## 2. Consultas y Limpieza

```php
<?php
// Comprobar si hay alguna notificación pendiente en cualquier canal
if (Notifier::any()) {
  // Hay mensajes encolados
}

// Comprobar por canal o por tipo dentro del canal
if (Notifier::bootstrap()->any()) {
  // Hay alertas Bootstrap
}

if (Notifier::bootstrap()->any("danger")) {
  // Hay errores en Bootstrap
}

// Limpiar un canal específico o todos
Notifier::toast()->clear();
Notifier::clear();
```

## 3. Renderizado en Vistas y Plantillas

En las vistas o layouts se invocan los métodos de renderizado, los cuales imprimen el HTML/JS y vacían la cola correspondiente:

### A. Renderizar Alertas Bootstrap

```php
<?php Notifier::bootstrap()->show(); ?>
```

También está disponible el atajo `Notifier::showBootstrap();`.

Genera:
```html
<div class="alert alert-success alert-dismissible fade show" role="alert">
  <span>Registro guardado exitosamente.</span>
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
</div>
```

### B. Renderizar SweetAlert2

```php
<?php
// Renderizado modal estándar
Notifier::swal()->show();

// O con opciones personalizadas (ej. modo Toast flotante)
Notifier::swal()->show([
  "toast"    => true,
  "position" => "top-end",
  "timer"    => 4000
]);
?>
```

También está disponible `Notifier::showSweetAlerts($options)`.

### C. Renderizar Toasts

```php
<?php
// Driver por defecto (Toastify JS)
Notifier::toast()->show([
  "duration" => 3500,
  "gravity"  => "top",
  "position" => "right"
]);

// Driver alternativo (Bootstrap 5 Toasts nativos)
Notifier::toast()->show([
  "driver"    => "bootstrap",
  "placement" => "top-0 end-0",
  "duration"  => 4000
]);
?>
```

También está disponible `Notifier::showToasts($options)`.

### D. Renderizar Todos los Canales

```php
<?php Notifier::showAll(); ?>
```

## 4. Uso Independiente de Submódulos

Cada submódulo puede utilizarse de forma desacoplada pasando directamente un arreglo de mensajes:

### Uso directo de `Bootstrap`

```php
<?php
require_once __DIR__ . "/libs/notifier/Bootstrap.php";

$mensajes = [
  ["type" => "danger", "message" => "El campo correo es obligatorio."],
  ["type" => "danger", "message" => "La contraseña debe tener al menos 8 caracteres."]
];

// Agrupa múltiples errores en una sola alerta con lista <ul>
Bootstrap::show($mensajes);
```

### Uso directo de `SweetAlert2`

```php
<?php
require_once __DIR__ . "/libs/notifier/SweetAlert2.php";

$alertas = [
  ["type" => "success", "title" => "¡Éxito!", "message" => "Datos guardados en la nube."]
];

SweetAlert2::show($alertas, [
  "confirmButtonText" => "Aceptar",
  "confirmButtonColor" => "#0d6efd"
]);
```

### Uso directo de `Toast`

```php
<?php
require_once __DIR__ . "/libs/notifier/Toast.php";

$toasts = [
  ["type" => "info", "message" => "Nuevo mensaje recibido."]
];

Toast::show($toasts, [
  "driver"   => "toastify",
  "position" => "right"
]);
```
