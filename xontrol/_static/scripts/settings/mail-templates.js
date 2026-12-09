document.addEventListener("DOMContentLoaded", function () {
  const config = window.SETTINGS_MAIL_TEMPLATES || {};
  const templateSelect = document.getElementById("template");
  const previewFrame = document.getElementById("mailPreviewFrame");
  const openPreviewLink = document.getElementById("openPreviewLink");
  const modeButtons = document.querySelectorAll("[data-preview-mode]");
  const useCustomColor = document.getElementById("use_custom_color");
  const tplAccentColor = document.getElementById("tpl_accent_color");

  const accentColor = document.getElementById("accent_color");
  const bgColor = document.getElementById("bg_color");
  const headerTextColor = document.getElementById("header_text_color");
  const footerText = document.getElementById("footer_text");
  const showLogo = document.getElementById("show_logo");

  const subjectInput = document.getElementById("subject");
  const preheaderInput = document.getElementById("preheader");
  const headingInput = document.getElementById("heading");
  const introInput = document.getElementById("intro");
  const buttonLabelInput = document.getElementById("button_label");
  const closingInput = document.getElementById("closing");

  let previewTimer = null;

  function refreshLivePreview() {
    if (!previewFrame || !config.baseUrl) {
      return;
    }

    const params = new URLSearchParams();
    params.set("action", "preview");
    params.set("template", config.selectedTemplate || "welcome");

    if (accentColor) {
      params.set("accent_color", accentColor.value);
    }
    if (bgColor) {
      params.set("bg_color", bgColor.value);
    }
    if (headerTextColor) {
      params.set("header_text_color", headerTextColor.value);
    }
    if (footerText) {
      params.set("footer_text", footerText.value);
    }
    if (showLogo) {
      params.set("show_logo", showLogo.checked ? "1" : "0");
    }

    if (subjectInput) {
      params.set("subject", subjectInput.value);
    }
    if (preheaderInput) {
      params.set("preheader", preheaderInput.value);
    }
    if (headingInput) {
      params.set("heading", headingInput.value);
    }
    if (introInput) {
      params.set("intro", introInput.value);
    }
    if (buttonLabelInput) {
      params.set("button_label", buttonLabelInput.value);
    }
    if (closingInput) {
      params.set("closing", closingInput.value);
    }
    if (useCustomColor && tplAccentColor) {
      params.set("tpl_accent_color", useCustomColor.checked ? tplAccentColor.value : "");
    }

    const url = config.baseUrl + "?" + params.toString();
    previewFrame.src = url;
    if (openPreviewLink) {
      openPreviewLink.href = url;
    }
  }

  function schedulePreview() {
    if (previewTimer) {
      clearTimeout(previewTimer);
    }
    previewTimer = setTimeout(refreshLivePreview, 250);
  }

  if (templateSelect && config.baseUrl) {
    templateSelect.addEventListener("change", function () {
      window.location.href = config.baseUrl + "?template=" + encodeURIComponent(templateSelect.value);
    });
  }

  if (useCustomColor && tplAccentColor) {
    useCustomColor.addEventListener("change", function () {
      tplAccentColor.disabled = !useCustomColor.checked;
      schedulePreview();
    });
  }

  const liveInputs = [
    accentColor,
    bgColor,
    headerTextColor,
    footerText,
    showLogo,
    subjectInput,
    preheaderInput,
    headingInput,
    introInput,
    buttonLabelInput,
    closingInput,
    tplAccentColor
  ];

  liveInputs.forEach(function (el) {
    if (!el) {
      return;
    }
    const evt = el.type === "checkbox" || el.type === "color" ? "change" : "input";
    el.addEventListener(evt, schedulePreview);
  });

  if (previewFrame && modeButtons.length > 0) {
    modeButtons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        const mode = btn.getAttribute("data-preview-mode");
        previewFrame.style.width = mode === "mobile" ? "390px" : "100%";

        modeButtons.forEach(function (other) {
          other.classList.remove("btn-primary");
          other.classList.add("btn-outline-secondary");
        });

        btn.classList.remove("btn-outline-secondary");
        btn.classList.add("btn-primary");
      });
    });
  }
});
