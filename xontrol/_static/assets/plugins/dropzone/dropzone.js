/**
 * Pirulug Dropzone - JavaScript
 * Plugin interactivo y animado de subida de archivos con soporte para carga individual y múltiple.
 * Valida formatos con lógica avanzada similar a DropImg, sincroniza DataTransfer nativo
 * y soporta microanimaciones fluidas.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */

class PirulugDropzone {
  constructor(input) {
    this.input = input;

    // Configuración de modo (individual o múltiple)
    this.multiple =
      input.hasAttribute("multiple") ||
      input.getAttribute("data-multiple") === "true" ||
      input.getAttribute("data-pdz-multiple") === "true";

    // Límites de archivos y tamaño
    this.maxFiles =
      parseInt(
        input.getAttribute("data-max-files") ||
        input.getAttribute("data-pdz-max") ||
        input.getAttribute("data-max")
      ) || (this.multiple ? 5 : 1);

    this.maxSizeMB =
      parseFloat(
        input.getAttribute("data-max-size") ||
        input.getAttribute("data-pdz-max-size")
      ) || 10;

    // Gestión avanzada de aceptados (estilo DropImg)
    const rawAccept =
      input.getAttribute("accept") ||
      input.getAttribute("data-accept") ||
      input.getAttribute("data-pdz-accept") ||
      "";

    this.acceptedList = rawAccept
      ? rawAccept
          .split(",")
          .map((s) => s.trim().toLowerCase())
          .filter(Boolean)
      : [];

    // Almacenamiento interno de archivos mediante DataTransfer para sincronizar $_FILES
    this.dataTransfer = new DataTransfer();

    this.buildUI();
    this.bindEvents();
  }

  /**
   * Genera el icono de Bootstrap correspondiente según la extensión del archivo.
   */
  static getFileIcon(ext) {
    const cleanExt = ext.replace(/^\./, "").toLowerCase();

    switch (cleanExt) {
      case "pdf":
        return { icon: '<i class="bi bi-file-earmark-pdf"></i>', className: "pdz-icon-pdf" };
      case "doc":
      case "docx":
      case "odt":
      case "rtf":
        return { icon: '<i class="bi bi-file-earmark-word"></i>', className: "pdz-icon-doc" };
      case "xls":
      case "xlsx":
      case "ods":
      case "csv":
        return { icon: '<i class="bi bi-file-earmark-excel"></i>', className: "pdz-icon-xls" };
      case "ppt":
      case "pptx":
      case "odp":
        return { icon: '<i class="bi bi-file-earmark-ppt"></i>', className: "pdz-icon-ppt" };
      case "zip":
      case "rar":
      case "7z":
      case "tar":
      case "gz":
        return { icon: '<i class="bi bi-file-earmark-zip"></i>', className: "pdz-icon-zip" };
      case "jpg":
      case "jpeg":
      case "png":
      case "webp":
      case "gif":
      case "svg":
        return { icon: '<i class="bi bi-file-earmark-image"></i>', className: "pdz-icon-img" };
      case "txt":
      case "log":
      case "md":
        return { icon: '<i class="bi bi-file-earmark-text"></i>', className: "pdz-icon-txt" };
      case "php":
      case "js":
      case "css":
      case "html":
      case "json":
      case "sql":
      case "xml":
        return { icon: '<i class="bi bi-file-earmark-code"></i>', className: "pdz-icon-code" };
      default:
        return { icon: '<i class="bi bi-file-earmark"></i>', className: "" };
    }
  }

  /**
   * Formatea el tamaño en bytes a una representación legible (KB, MB).
   */
  static formatBytes(bytes) {
    if (bytes === 0) return "0 Bytes";
    const k = 1024;
    const sizes = ["Bytes", "KB", "MB", "GB"];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + " " + sizes[i];
  }

  /**
   * Construye la estructura visual de la zona de subida.
   */
  buildUI() {
    this.wrapper = document.createElement("div");
    this.wrapper.className = "pirulug-dropzone-wrapper";

    this.dropZone = document.createElement("div");
    this.dropZone.className = "pirulug-dropzone";

    // Icono animado de subida
    this.iconWrap = document.createElement("div");
    this.iconWrap.className = "pdz-icon-wrap";
    this.iconWrap.innerHTML = '<i class="bi bi-cloud-arrow-up"></i>';

    // Título descriptivo
    this.title = document.createElement("div");
    this.title.className = "pdz-title";
    this.title.textContent = this.multiple
      ? "Arrastra o selecciona tus archivos"
      : "Arrastra o selecciona un archivo";

    // Subtítulo de acción
    this.subtitle = document.createElement("div");
    this.subtitle.className = "pdz-subtitle";
    this.subtitle.textContent = "Haz clic en esta zona para explorar en tu equipo";

    // Etiqueta de formatos aceptados y tamaño máximo
    this.badge = document.createElement("div");
    this.badge.className = "pdz-accepted-badge";
    const formatsLabel = this.acceptedList.length > 0
      ? this.acceptedList.map(a => a.toUpperCase().replace(/^\./, "")).join(", ")
      : "Cualquier formato";
    this.badge.textContent = `Formatos: ${formatsLabel} · Máx: ${this.maxSizeMB}MB`;

    // Contador de archivos para modo múltiple
    if (this.multiple) {
      this.counter = document.createElement("div");
      this.counter.className = "pdz-counter";
      this.counter.textContent = `0 / ${this.maxFiles} archivos`;
    }

    // Contenedor animado de mensaje de error
    this.errorMsg = document.createElement("div");
    this.errorMsg.className = "pdz-error";

    // Ensamblar zona de drop
    this.dropZone.appendChild(this.iconWrap);
    this.dropZone.appendChild(this.title);
    this.dropZone.appendChild(this.subtitle);
    this.dropZone.appendChild(this.badge);
    if (this.multiple) {
      this.dropZone.appendChild(this.counter);
    }
    this.dropZone.appendChild(this.errorMsg);

    this.wrapper.appendChild(this.dropZone);

    // Contenedor de lista para archivos múltiples
    if (this.multiple) {
      this.fileList = document.createElement("div");
      this.fileList.className = "pdz-file-list";
      this.wrapper.appendChild(this.fileList);
    }

    // Ocultar input nativo e insertar el wrapper en el DOM
    this.input.style.display = "none";
    this.input.parentNode.insertBefore(this.wrapper, this.input);
  }

  /**
   * Enlaza los eventos de arrastrar, soltar, clics y cambios de archivo.
   */
  bindEvents() {
    this.dropZone.addEventListener("click", () => {
      this.input.click();
    });

    ["dragenter", "dragover"].forEach((eventName) => {
      this.dropZone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        this.dropZone.classList.add("dragover");
      });
    });

    ["dragleave", "dragend"].forEach((eventName) => {
      this.dropZone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        this.dropZone.classList.remove("dragover");
      });
    });

    this.dropZone.addEventListener("drop", (e) => {
      e.preventDefault();
      e.stopPropagation();
      this.dropZone.classList.remove("dragover");

      const droppedFiles = e.dataTransfer ? e.dataTransfer.files : [];
      this.processFiles(droppedFiles);
    });

    this.input.addEventListener("change", (e) => {
      if (this.isSyncing) return;
      this.processFiles(e.target.files);
    });
  }

  /**
   * Valida un archivo de acuerdo con accept y tamaño máximo.
   */
  validateFile(file) {
    if (!file) return { valid: false, error: "Archivo no válido." };

    const ext = "." + file.name.split(".").pop().toLowerCase();
    const mime = file.type.toLowerCase();

    // Validación de extensiones / mime types
    if (this.acceptedList.length > 0) {
      const match = this.acceptedList.some((rule) => {
        if (rule.startsWith(".")) {
          return rule === ext;
        }
        if (rule.endsWith("/*")) {
          const prefix = rule.replace("/*", "");
          return mime.startsWith(prefix);
        }
        return mime === rule || rule === ext.replace(/^\./, "");
      });

      if (!match) {
        return {
          valid: false,
          error: `Formato no permitido para "${file.name}". Use: ${this.acceptedList.join(", ")}`
        };
      }
    }

    // Validación de peso en MB
    const maxSizeBytes = this.maxSizeMB * 1024 * 1024;
    if (file.size > maxSizeBytes) {
      return {
        valid: false,
        error: `"${file.name}" supera el límite de ${this.maxSizeMB}MB (${PirulugDropzone.formatBytes(file.size)}).`
      };
    }

    return { valid: true };
  }

  /**
   * Procesa la lista de archivos seleccionados o soltados.
   */
  processFiles(fileList) {
    if (!fileList || fileList.length === 0) return;

    this.hideError();

    if (!this.multiple) {
      // Modo individual: toma el primer archivo válido
      const file = fileList[0];
      const validation = this.validateFile(file);

      if (!validation.valid) {
        this.showError(validation.error);
        return;
      }

      this.dataTransfer = new DataTransfer();
      this.dataTransfer.items.add(file);
      this.syncInput();
      this.renderSinglePreview(file);
    } else {
      // Modo múltiple: agrega archivos respetando el límite máximo
      let hasError = false;

      Array.from(fileList).forEach((file) => {
        if (this.dataTransfer.files.length >= this.maxFiles) {
          this.showError(`Límite de ${this.maxFiles} archivos alcanzado.`);
          hasError = true;
          return;
        }

        // Evitar duplicados exactos por nombre y tamaño
        const isDuplicate = Array.from(this.dataTransfer.files).some(
          (existing) => existing.name === file.name && existing.size === file.size
        );

        if (isDuplicate) return;

        const validation = this.validateFile(file);
        if (!validation.valid) {
          this.showError(validation.error);
          hasError = true;
          return;
        }

        this.dataTransfer.items.add(file);
      });

      this.syncInput();
      this.renderMultipleList();
    }
  }

  /**
   * Renderiza la vista previa en modo individual.
   */
  renderSinglePreview(file) {
    const ext = file.name.split(".").pop();
    const iconData = PirulugDropzone.getFileIcon(ext);

    // Ocultar elementos estándar del dropzone
    this.iconWrap.style.display = "none";
    this.title.style.display = "none";
    this.subtitle.style.display = "none";
    this.badge.style.display = "none";

    // Remover preview anterior si existía
    const existing = this.dropZone.querySelector(".pdz-single-preview");
    if (existing) existing.remove();

    const preview = document.createElement("div");
    preview.className = "pdz-single-preview";

    const iconBox = document.createElement("div");
    iconBox.className = `pdz-file-icon ${iconData.className}`;
    iconBox.innerHTML = iconData.icon;

    const infoBox = document.createElement("div");
    infoBox.className = "pdz-file-info";

    const nameEl = document.createElement("div");
    nameEl.className = "pdz-name";
    nameEl.textContent = file.name;

    const sizeEl = document.createElement("div");
    sizeEl.className = "pdz-size";
    sizeEl.textContent = PirulugDropzone.formatBytes(file.size);

    infoBox.appendChild(nameEl);
    infoBox.appendChild(sizeEl);

    const removeBtn = document.createElement("button");
    removeBtn.type = "button";
    removeBtn.className = "pdz-remove-btn";
    removeBtn.innerHTML = '<i class="bi bi-x-lg"></i>';
    removeBtn.title = "Eliminar archivo";

    removeBtn.addEventListener("click", (e) => {
      e.stopPropagation();
      this.resetSingle();
    });

    preview.appendChild(iconBox);
    preview.appendChild(infoBox);
    preview.appendChild(removeBtn);

    this.dropZone.appendChild(preview);
  }

  /**
   * Restablece la zona de subida en modo individual.
   */
  resetSingle() {
    const preview = this.dropZone.querySelector(".pdz-single-preview");
    if (preview) preview.remove();

    this.iconWrap.style.display = "";
    this.title.style.display = "";
    this.subtitle.style.display = "";
    this.badge.style.display = "";

    this.dataTransfer = new DataTransfer();
    this.syncInput();
    this.hideError();
  }

  /**
   * Renderiza la lista de archivos en modo múltiple.
   */
  renderMultipleList() {
    if (!this.fileList) return;

    this.fileList.innerHTML = "";
    const files = Array.from(this.dataTransfer.files);

    if (this.counter) {
      this.counter.textContent = `${files.length} / ${this.maxFiles} archivos`;
    }

    files.forEach((file, index) => {
      const ext = file.name.split(".").pop();
      const iconData = PirulugDropzone.getFileIcon(ext);

      const item = document.createElement("div");
      item.className = "pdz-file-item";

      const iconBox = document.createElement("div");
      iconBox.className = `pdz-item-icon ${iconData.className}`;
      iconBox.innerHTML = iconData.icon;

      const details = document.createElement("div");
      details.className = "pdz-item-details";

      const nameEl = document.createElement("div");
      nameEl.className = "pdz-item-name";
      nameEl.textContent = file.name;

      const sizeEl = document.createElement("div");
      sizeEl.className = "pdz-item-size";
      sizeEl.textContent = PirulugDropzone.formatBytes(file.size);

      details.appendChild(nameEl);
      details.appendChild(sizeEl);

      const removeBtn = document.createElement("button");
      removeBtn.type = "button";
      removeBtn.className = "pdz-remove-btn";
      removeBtn.innerHTML = '<i class="bi bi-x-lg"></i>';
      removeBtn.title = "Eliminar este archivo";

      removeBtn.addEventListener("click", (e) => {
        e.stopPropagation();
        item.classList.add("pdz-removing");
        setTimeout(() => {
          this.removeMultipleFile(index);
        }, 220);
      });

      item.appendChild(iconBox);
      item.appendChild(details);
      item.appendChild(removeBtn);

      this.fileList.appendChild(item);
    });
  }

  /**
   * Elimina un archivo específico de la lista múltiple.
   */
  removeMultipleFile(indexToRemove) {
    const updatedTransfer = new DataTransfer();
    const currentFiles = Array.from(this.dataTransfer.files);

    currentFiles.forEach((file, i) => {
      if (i !== indexToRemove) {
        updatedTransfer.items.add(file);
      }
    });

    this.dataTransfer = updatedTransfer;
    this.syncInput();
    this.renderMultipleList();
    this.hideError();
  }

  /**
   * Sincroniza la lista interna de archivos con el elemento input nativo.
   */
  syncInput() {
    this.isSyncing = true;
    this.input.files = this.dataTransfer.files;
    this.input.dispatchEvent(new Event("change", { bubbles: true }));
    this.isSyncing = false;
  }

  /**
   * Muestra un mensaje de error con animación shake.
   */
  showError(msg) {
    this.errorMsg.innerHTML = `<i class="bi bi-exclamation-triangle-fill"></i> <span>${msg}</span>`;
    this.errorMsg.classList.remove("active");
    // Forzar reflujo para reiniciar la animación CSS
    void this.errorMsg.offsetWidth;
    this.errorMsg.classList.add("active");
  }

  /**
   * Oculta el mensaje de error.
   */
  hideError() {
    this.errorMsg.classList.remove("active");
    this.errorMsg.innerHTML = "";
  }
}

// ---------------------------------------------------------------------------
// AUTO-INICIALIZACIÓN EN ELEMENTOS DOM
// ---------------------------------------------------------------------------
(function () {
  function initDropzones() {
    document
      .querySelectorAll("[data-dropzone], [data-pdz], .pirulug-dropzone-input")
      .forEach((input) => {
        if (!input.dataset.pdzInit) {
          input.dataset.pdzInit = "true";
          new PirulugDropzone(input);
        }
      });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDropzones);
  } else {
    initDropzones();
  }
})();