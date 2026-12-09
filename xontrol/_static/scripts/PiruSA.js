/**
 * PiruSA - Helper de SweetAlert2 para PhpStart / PiruAdmin
 * 
 * Gestiona alertas dinámicas de confirmación mediante atributos sa-* y eventos delegados.
 * Soporta redirecciones, envíos de formularios y alertas automáticas.
 */

const PiruSA = {
  /**
   * Inicialización global
   */
  init: function () {
    this.bindEvents();
    this.checkFlashMessages();
  },

  /**
   * Delegación de eventos para elementos con atributos sa-* o [data-sa-confirm]
   */
  bindEvents: function () {
    document.addEventListener("click", (e) => {
      const target = e.target.closest("[sa-title], [data-sa-confirm]");
      if (target) {
        e.preventDefault();
        this.fire(target);
      }
    });
  },

  /**
   * Ejecuta la alerta de confirmación basada en los atributos del elemento
   * @param {HTMLElement} el 
   */
  fire: function (el) {
    const isDanger = el.classList.contains("btn-outline-danger") || el.classList.contains("btn-danger") || el.classList.contains("text-danger");

    const title = el.getAttribute("sa-title") || el.getAttribute("data-sa-title") || "¿Estás seguro?";
    const text = el.getAttribute("sa-text") || el.getAttribute("data-sa-text") || "Esta acción no se puede deshacer.";
    const icon = el.getAttribute("sa-icon") || el.getAttribute("data-sa-icon") || (isDanger ? "warning" : "info");
    const confirmBtnText = el.getAttribute("sa-confirm-btn-text") || el.getAttribute("data-sa-confirm-btn-text") || (isDanger ? "Sí, eliminar" : "Aceptar");
    const cancelBtnText = el.getAttribute("sa-cancel-btn-text") || el.getAttribute("data-sa-cancel-btn-text") || "Cancelar";

    const confirmBtnClass = isDanger ? "btn btn-danger text-uppercase fw-bold px-4 me-2" : "btn btn-primary text-uppercase fw-bold px-4 me-2";
    const cancelBtnClass = "btn btn-outline-secondary text-uppercase fw-bold px-4";

    const options = {
      title: title,
      text: text,
      icon: icon,
      showCancelButton: el.getAttribute("sa-show-cancel-btn") !== "false",
      confirmButtonText: confirmBtnText,
      cancelButtonText: cancelBtnText,
      timer: parseInt(el.getAttribute("sa-timer"), 10) || null,
      showConfirmButton: el.getAttribute("sa-show-confirm-btn") !== "false",
      allowOutsideClick: el.getAttribute("sa-allow-outside") !== "false",
      customClass: {
        confirmButton: confirmBtnClass,
        cancelButton: cancelBtnClass,
      },
      buttonsStyling: false,
    };

    const redirectUrl = el.getAttribute("sa-redirect-url") || (el.tagName === "A" && el.getAttribute("href") && el.getAttribute("href") !== "#" ? el.getAttribute("href") : null);
    const formId = el.getAttribute("sa-form-id");

    if (typeof Swal === "undefined") {
      if (confirm(title + (text ? "\n" + text : ""))) {
        if (formId) {
          const form = document.getElementById(formId);
          if (form) form.submit();
        } else if (redirectUrl) {
          window.location.href = redirectUrl;
        }
      }
      return;
    }

    Swal.fire(options).then((result) => {
      if (result.isConfirmed) {
        if (formId) {
          const form = document.getElementById(formId);
          if (form) form.submit();
        } else if (redirectUrl) {
          window.location.href = redirectUrl;
        }
      }
    });
  },

  /**
   * Busca elementos con data-sa-flash para mostrar alertas automáticas al cargar
   */
  checkFlashMessages: function () {
    if (typeof Swal === "undefined") {
      return;
    }

    const flashElements = document.querySelectorAll("[data-sa-flash]");
    flashElements.forEach((el) => {
      const type = el.getAttribute("data-sa-type") || "info";
      const title = el.getAttribute("data-sa-title") || "Mensaje";
      const text = el.getAttribute("data-sa-text") || "";

      Swal.fire({
        icon: type,
        title: title,
        text: text,
        toast: el.hasAttribute("data-sa-toast"),
        position: el.getAttribute("data-sa-position") || "center",
        timer: 3000,
        timerProgressBar: true,
        showConfirmButton: !el.hasAttribute("data-sa-toast"),
      });
    });
  },
};

// Auto-inicialización
document.addEventListener("DOMContentLoaded", () => PiruSA.init());
