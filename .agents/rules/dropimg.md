# Reglas de Uso del Plugin DropImg

Este documento define el estándar obligatorio para la implementación de subida de imágenes con previsualización mediante el plugin `DropImg` en todo el panel administrativo.

## 1. Reglas Estructurales y Buenas Prácticas

### A. Prohibición de Envoltorios Innecesarios
Está estrictamente prohibido envolver el elemento `<input type="file" ... data-dropimg>` en contenedores adicionales como `<div class="d-flex justify-content-center">`. `DropImg` encapsula y gestiona automáticamente el DOM dentro de su contenedor `.dropimg-content`.

### B. Prohibición de Textos de Ayuda Manuales
No colocar elementos manuales de texto secundario debajo del input (ej. `<div class="small text-body-secondary mt-2">Logotipo...</div>`). `DropImg` genera automáticamente el bloque informativo con dimensiones recomendadas y formatos permitidos.

### C. Prohibición de Variables de Un Solo Uso
Está prohibido declarar variables intermedias antes del input (ej. `<?php $white_logo = $options['white_logo']; ?>`). La ruta de la imagen debe imprimirse directamente dentro del atributo `data-default`.

### D. data-default Directo sin Fallbacks Redundantes
No utilizar fallbacks estáticos innecesarios como `?? 'st_logo_light.webp'`. Pasar el valor directo proveniente de la base de datos:
`data-default="<?= APP_URL ?>/storage/uploads/site/<?= $options['white_logo'] ?>"`

## 2. Implementación Estándar en Formularios

### A. Campo Simple (Columna Secundaria o Formulario Estándar)
```html
<div class="mb-3">
  <label for="user_image" class="form-label">Foto de Perfil</label>
  <input
    type="file"
    id="user_image"
    name="user_image"
    data-dropimg
    data-width="150"
    data-height="150"
    data-aspect="circle"
    data-default="<?= APP_URL ?>/storage/uploads/user/<?= $user->user_image ?>"
    accept="image/*"
  />
</div>
```

## 3. Múltiples Imágenes: Separación por Tarjetas (Cards Independientes)

Cuando un formulario gestiona varios recursos visuales (ej. Configuración de Identidad Visual: Logo Claro, Logo Oscuro, Open Graph, Favicon), cada imagen debe colocarse en su propia tarjeta (`.card .h-100`) dentro de una fila responsiva (`.row .g-3`):

```html
<div class="row g-3 mb-3">
  <!-- Logo Tema Claro (Fondo oscuro para contraste) -->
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
```

## 4. Fondos de Contraste para Imágenes Claras / Blancas

Para imágenes con trazos o tipografía blanca/clara (como el Logo para Tema Claro), se debe aplicar la clase `bg-dark rounded-bottom` directamente en el `.card-body` que aloja el componente para asegurar la legibilidad y contraste del asset.

## 5. Inclusión de Assets

- **Estilos en el Head:**
  ```php
  <?php style_start(); ?>
  <link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.css" />
  <?php style_end(); ?>
  ```

- **Scripts en el Footer:**
  ```php
  <?php script_start(); ?>
  <script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.js"></script>
  <?php script_end(); ?>
  ```
