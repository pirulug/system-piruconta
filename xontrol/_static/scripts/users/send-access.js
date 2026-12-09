document.addEventListener("DOMContentLoaded", function () {
  const tempAccess = window.USERS_TEMP_ACCESS || {};

  const copyToClipboard = function (text, buttonEl, copiedLabel) {
    if (!text || !buttonEl) {
      return;
    }

    const showFeedback = function () {
      const originalHtml = buttonEl.innerHTML;
      buttonEl.innerHTML = '<i class="bi bi-check-lg me-1"></i>' + copiedLabel;
      setTimeout(function () {
        buttonEl.innerHTML = originalHtml;
      }, 2000);
    };

    const fallbackCopy = function () {
      const tempInput = document.createElement("textarea");
      tempInput.value = text;
      document.body.appendChild(tempInput);
      tempInput.select();
      document.execCommand("copy");
      document.body.removeChild(tempInput);
      showFeedback();
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(showFeedback).catch(fallbackCopy);
    } else {
      fallbackCopy();
    }
  };

  const btnCopyWhatsapp = document.getElementById("btn_copy_whatsapp");
  if (btnCopyWhatsapp && tempAccess.whatsappText) {
    btnCopyWhatsapp.addEventListener("click", function () {
      copyToClipboard(tempAccess.whatsappText, btnCopyWhatsapp, "Copiado");
    });
  }

  const btnCopyTempPass = document.getElementById("btn_copy_temp_pass");
  if (btnCopyTempPass && tempAccess.tempPassword) {
    btnCopyTempPass.addEventListener("click", function () {
      copyToClipboard(tempAccess.tempPassword, btnCopyTempPass, "Copiada");
    });
  }
});
