---
trigger: always_on
description: Reglas para el estilo ui.
---

## Clases de Bootstrap PROHIBIDAS

Para que el framework gestione correctamente el cambio de tema (Light/Dark), tienes estrictamente prohibido usar las siguientes clases nativas:

- Sombras: .shadow, .shadow-sm, .shadow-lg. 
  - Alternativa: Usa los bordes nativos del framework o clases CSS personalizadas que se adapten al modo oscuro.
- Fondos: .bg-white, .bg-light, .bg-dark.
  - Alternativa: Deja que el contenedor (.card, .modal, etc.) use su color de fondo automático.
- Texto: .text-white, .text-light, .text-dark.
  - Alternativa: Usa .text-body o deja que el color se herede para asegurar legibilidad.
- Bordes: .border-0 en elementos .card. Se requiere el borde sutil para delimitar secciones en Dark Mode.
- Redondeado: .rounded en elementos .card. Las tarjetas ya tienen su radio de borde predefinido.
- Grupos: .btn-group en columnas de acción de tablas de datos. Usa botones individuales separados para evitar colapsos visuales.
- Etiquetas: Los elementos label solo deben tener la clase .form-label. Está estrictamente prohibido usar .fw-bold, .small, .text-uppercase o .text-secondary.

- Usar: `.mb-3 .p-3 .g-3 .mt-3 .pt-3`
- Prohibido: `.mb-4 .p-4 .g-4 .mt-4 .pt-4`

### Cards (no duplicar estilos base)
- `.card`: no usar `.bg-body .border .p-3`
- `.card-header`: no `.bg-body .border-bottom .py-3`
- `.card-body`: no `.p-3 .p-0`
- `.card-footer`: no `.bg-body .border-top .py-3`

## Estética

- **Iconos:** Uso **estrictamente obligatorio** de Bootstrap Icons (`bi bi-...`). Si se encuentran otros iconos (FontAwesome `fa-solid`/`fa-regular`, etiquetas `<svg>`, etc.), se deben reemplazar obligatoriamente por su equivalente de Bootstrap Icons.
- **Botones:** `text-uppercase fw-bold + icono`
- **Tablas:** Siempre dentro de `.table-responsive`

## para la seccion guardar cancelar

La sección de botones de acción (Guardar/Cancelar) debe ir SIEMPRE **fuera** de los elementos `.card` y **estrictamente FUERA del `.row`** (no colocar dentro de `col-*`), ubicada directamente al final del formulario (`<form>`) utilizando la clase `.sticky-bottom mt-3` para abarcar el ancho completo del contenedor.

Está **TERMINANTEMENTE PROHIBIDO** colocar la botonera dentro de `col-md-8`, `col-lg-8`, `col-12` o dentro de cualquier columna del `.row`.

```html
<form method="POST" autocomplete="off">
  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">...</div>
      <div class="card">...</div>
    </div>
    <div class="col-lg-4">
      <div class="card">...</div>
    </div>
  </div>

  <!-- Botonera SIEMPRE FUERA DEL .row, antes de cerrar el form -->
  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/modulo/index.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
      <i class="bi bi-x-lg me-2"></i>
      <span>Cancelar</span>
    </a>
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Cambios</span>
    </button>
  </div>
</form>
```

- Si el `.card` que le antecede tiene `.mb-3` no poner `.mt-3` a la botonera, pero si no tiene, sí poner `.mt-3`.
- Usa `.sticky-bottom` para los botones de guardar y cancelar.
- Nunca coloques este contenedor dentro de un `.card`, `.card-body`, `.card-footer` ni dentro de un `.col-*` / `.row`.
- No uses `.border` si se va a usar `.rounded`.
- No uses la clase `.btn-group` en columnas de acción de tablas de datos. Usa botones individuales separados para evitar colapsos visuales.

## para los input type password

Para campos de contraseña, usa estrictamente la siguiente estructura. El atributo `data-pr-toggle-password` se coloca directamente como atributo booleano en el elemento `input`. No requiere de un `input-group` ni de un `button` externo para el toggle.

```html
<input type="password" class="form-control" id="user_password" name="user_password" placeholder="Ingresar contraseña" data-pr-toggle-password>
```

## Prohibición de Iconos en Inputs

Está estrictamente prohibido el uso de `input-group` con `input-group-text` para mostrar iconos decorativos al inicio de los inputs (prepend). Los inputs deben ser limpios y directos.

**Incorrecto:**
```html
<div class="input-group">
  <span class="input-group-text bg-transparent"><i class="fa-solid fa-user"></i></span>
  <input type="text" class="form-control">
</div>
```

**Correcto:**
```html
<input type="text" class="form-control">
```

La única excepción de `input-group` es para el campo `password` con su botón de toggle al final (append), o cuando se requiere un botón de acción adjunto (ej. copiar API key).

## Inputs

Los formularios deben ser **consistentes, accesibles y predecibles**.  
Cada input define un contrato claro entre interfaz, validación y backend.

### Base obligatoria

```html
<div class="mb-3">
  <label for="user_email" class="form-label">Correo</label>
  <input type="email" class="form-control" id="user_email" name="user_email" required>
  <div class="invalid-feedback">Correo inválido</div>
</div>
```

**Reglas:**
- `label` obligatorio
- `for = id`
- `name` obligatorio
- `invalid-feedback` si hay validación
- `placeholder` es opcional, no reemplaza label

### Naming

Los nombres deben ser **predecibles y alineados a base de datos**.

**Formato:**
```
<entidad>_<campo>
```

Ej: `user_email`, `user_password`

Prohibido: `email`, `input1`, `txtEmail`

### Tipos correctos

`text | email | password | number | date | tel`

**Ejemplo:**
```html
<input type="tel" class="form-control" name="user_phone">
```

### Validación Visual

Bootstrap maneja estados con clases:

- `is-valid`
- `is-invalid`

**Ejemplo:**
```html
<input type="email" class="form-control is-invalid" name="user_email">
<div class="invalid-feedback">Correo inválido</div>
```

**Reglas:**
- Nunca mostrar error sin `is-invalid`
- Nunca usar alertas globales para errores de input
- Validación debe ser **campo por campo**

### Inputs Requeridos

Todo campo obligatorio debe declararse explícitamente:

```html
<input type="text" class="form-control" required>
```

**Adicional:**
- Marcar visualmente en label:
```html
<label class="form-label">Nombre <span class="text-danger">*</span></label>
```

### Agrupación de Inputs

Para inputs relacionados usar:

```html
<div class="row">
  <div class="col-md-6">
    <!-- input -->
  </div>
  <div class="col-md-6">
    <!-- input -->
  </div>
</div>
```

**Reglas:**
- Máximo 2–3 inputs por fila
- Evitar formularios verticales excesivamente largos

### Selects y Textareas

**Select:**
```html
<select class="form-select">
  <option value="">-- Seleccionar --</option>
</select>
```

**Textarea:**
```html
<textarea class="form-control" name=""></textarea>
```

**Reglas:**
- `select` siempre inicia con opción -- Seleccionar --

### Inputs Deshabilitados y Solo Lectura

```html
<input type="text" class="form-control" value="123" readonly>
<input type="text" class="form-control" disabled>
```

**Diferencia:**
- `readonly`: se envía en el formulario
- `disabled`: no se envía

### Consistencia Visual

**Reglas estrictas:**
- Usar siempre `form-control`, `form-select`
- No mezclar estilos personalizados innecesarios
- Mantener espaciado con `mb-3`
- No usar `<br>` para separar inputs

### Plugin Dropimg (Subida de Imágenes)
Para campos de imagen con el plugin `dropimg`:
- **Sin Envoltorios Innecesarios:** Prohibido envolver el input en divs como `d-flex justify-content-center`.
- **Sin Textos Manuales:** No agregar leyendas de texto manuales debajo del input, la librería genera su propia recomendación automáticamente.
- **Sin Variables de Un Solo Uso:** La ruta debe imprimirse directamente en `data-default` sin variables intermedias.
- **Sin Fallbacks Redundantes:** Pasar el valor directo proveniente de base de datos sin forzar `?? 'default.webp'`.
- **Múltiples Imágenes:** Separar cada imagen en su propia tarjeta (`.card .h-100`) dentro de una cuadrícula (`.row .g-3`).
- **Fondos Oscuros para Contraste:** Para logotipos claros/blancos, aplicar `bg-dark rounded-bottom` en el `.card-body`.

```html
<input type="file" id="user_image" name="user_image" data-dropimg data-width="150" data-height="150" data-aspect="circle" data-default="<?= APP_URL ?>/storage/uploads/user/<?= $user->user_image ?>" accept="image/*">
```
Está prohibido incluir elementos `<img>` adicionales encima del input `dropimg`, ya que la librería gestiona automáticamente la previsualización con `data-default`.

### Navegación Interna de Páginas (Tabs / Submódulos)
Para menús de navegación interna entre pestañas o submódulos de un mismo apartado (ej. Perfil / Cambiar Contraseña), es **obligatorio** usar la estructura con contenedor `bg-body p-3 rounded my-3` y `nav nav-pills nav-justified`:

```html
<div class="bg-body p-3 rounded my-3">
  <ul class="nav nav-pills nav-justified">
    <li class="nav-item">
      <a class="nav-link active" href="/panel/account/profile.php">
        <i class="bi bi-person me-1"></i>
        Información de Perfil
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="/panel/account/password.php">
        <i class="bi bi-key me-1"></i>
        Cambiar Contraseña
      </a>
    </li>
  </ul>
</div>
```