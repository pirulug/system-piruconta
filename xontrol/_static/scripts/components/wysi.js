document.addEventListener("DOMContentLoaded", function () {
  if (typeof Wysi === "undefined") {
    return;
  }

  // 1. Inicializacion del Editor Principal
  Wysi({
    el: "#wysi_standard",
    height: 280,
    tools: [
      "format",
      "|",
      "bold",
      "italic",
      "underline",
      "strike",
      "|",
      {
        label: "Alineación",
        items: ["alignLeft", "alignCenter", "alignRight", "alignJustify"],
      },
      "|",
      "quote",
      "hr",
      "|",
      "ul",
      "ol",
      "|",
      "indent",
      "outdent",
      "|",
      "link",
      "image",
      "|",
      "removeFormat",
    ],
  });

  // 2. Inicializacion del Editor Compacto
  Wysi({
    el: "#wysi_compact",
    height: 160,
    tools: [
      "bold",
      "italic",
      "underline",
      "|",
      "ul",
      "ol",
      "|",
      "link",
    ],
  });

  // 3. Sincronizacion de Previsualizacion en Tiempo Real
  const standardTextarea = document.getElementById("wysi_standard");
  const livePreview = document.getElementById("wysi_live_preview");
  const liveHtml = document.getElementById("wysi_live_html");
  const charCount = document.getElementById("char_count");
  const wordCount = document.getElementById("word_count");

  function syncLivePreview() {
    if (!standardTextarea) {
      return;
    }

    const htmlContent = standardTextarea.value || "";

    if (livePreview) {
      livePreview.innerHTML = htmlContent.trim() !== ""
        ? htmlContent
        : '<span class="text-body-secondary fst-italic">Sin contenido en el editor...</span>';
    }

    if (liveHtml) {
      liveHtml.textContent = htmlContent;
      if (typeof Prism !== "undefined") {
        Prism.highlightElement(liveHtml);
      }
    }

    const tempElement = document.createElement("div");
    tempElement.innerHTML = htmlContent;
    const plainText = (tempElement.textContent || tempElement.innerText || "").trim();

    if (charCount) {
      charCount.textContent = plainText.length + " caracteres";
    }

    if (wordCount) {
      const words = plainText.length > 0 ? plainText.split(/\s+/).length : 0;
      wordCount.textContent = words + " palabras";
    }
  }

  if (standardTextarea) {
    standardTextarea.addEventListener("change", syncLivePreview);
  }

  document.addEventListener("input", function (event) {
    const parentEditor = event.target.closest(".wysi-editor");
    if (parentEditor && parentEditor.closest(".wysi-wrapper")?.nextElementSibling?.id === "wysi_standard") {
      syncLivePreview();
    }
  });

  setTimeout(syncLivePreview, 150);

  // 4. Botones de Plantillas y Limpieza
  const btnTemplateArticle = document.getElementById("btn_template_article");
  const btnTemplateNotice = document.getElementById("btn_template_notice");
  const btnClearStandard = document.getElementById("btn_clear_standard");

  if (btnTemplateArticle) {
    btnTemplateArticle.addEventListener("click", function () {
      const articleHtml = "<h2>Avances en la Modernización del Sistema</h2><p>Durante este trimestre se culminaron las mejoras de interfaz y optimización de recursos.</p><blockquote>La calidad no es un acto, es un hábito de desarrollo constante.</blockquote><h3>Resultados Alcanzados</h3><ul><li>Integración completa de temas oscuros y claros con variables Bootstrap.</li><li>Procesamiento automático de imágenes en formato WebP.</li><li>Sanitización estricta de entradas contra ataques XSS.</li></ul><p>Para mayor información, consulte la documentación interna.</p>";
      Wysi.setContent("#wysi_standard", articleHtml);
      syncLivePreview();
    });
  }

  if (btnTemplateNotice) {
    btnTemplateNotice.addEventListener("click", function () {
      const noticeHtml = "<h3>Comunicado Oficial del Sistema</h3><p>Se comunica a todos los administradores que el servidor entrará en ventana de mantenimiento el <strong>próximo domingo a las 02:00 AM</strong>.</p><p>Recomendamos guardar todos los cambios pendientes antes de la hora indicada.</p>";
      Wysi.setContent("#wysi_standard", noticeHtml);
      syncLivePreview();
    });
  }

  if (btnClearStandard) {
    btnClearStandard.addEventListener("click", function () {
      Wysi.setContent("#wysi_standard", "<p><br></p>");
      syncLivePreview();
    });
  }

  // 5. Boton Copiar HTML
  const btnCopyHtml = document.getElementById("btn_copy_html");
  if (btnCopyHtml && standardTextarea) {
    btnCopyHtml.addEventListener("click", function () {
      const htmlToCopy = standardTextarea.value || "";
      if (navigator.clipboard) {
        navigator.clipboard.writeText(htmlToCopy).then(function () {
          const originalHtml = btnCopyHtml.innerHTML;
          btnCopyHtml.innerHTML = '<i class="bi bi-check-lg me-1"></i> Copiado';
          btnCopyHtml.classList.replace("btn-outline-secondary", "btn-success");
          setTimeout(function () {
            btnCopyHtml.innerHTML = originalHtml;
            btnCopyHtml.classList.replace("btn-success", "btn-outline-secondary");
          }, 2000);
        });
      }
    });
  }

  // 6. Acciones del Editor Compacto
  const btnInsertQuote = document.getElementById("btn_insert_quote");
  const btnGetCompact = document.getElementById("btn_get_compact");
  const compactTextarea = document.getElementById("wysi_compact");
  const compactContainer = document.getElementById("compact_output_container");
  const compactCode = document.getElementById("compact_output_code");

  if (btnInsertQuote && compactTextarea) {
    btnInsertQuote.addEventListener("click", function () {
      const quoteHtml = (compactTextarea.value || "") + "<blockquote>Nota rápida añadida desde acción interactiva.</blockquote>";
      Wysi.setContent("#wysi_compact", quoteHtml);
    });
  }

  if (btnGetCompact && compactTextarea && compactContainer && compactCode) {
    btnGetCompact.addEventListener("click", function () {
      compactCode.textContent = compactTextarea.value || "(Vacio)";
      compactContainer.classList.remove("d-none");
      if (typeof Prism !== "undefined") {
        Prism.highlightElement(compactCode);
      }
    });
  }
});
