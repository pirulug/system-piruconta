document.addEventListener("DOMContentLoaded", function () {
  const config = window.VOUCHER_CALC_CONFIG || {};
  const defaultTc = parseFloat(config.defaultExchangeRate || 3.75);

  const currencyEl = document.querySelector("[data-voucher-currency]");
  const exchangeEl = document.querySelector("[data-voucher-exchange]");
  const taxTypeEl = document.querySelector("[data-voucher-tax-type]");
  const subtotalEl = document.querySelector("[data-voucher-subtotal]");
  const exoneratedEl = document.querySelector("[data-voucher-exonerated]");
  const igvRateEl = document.querySelector("[data-voucher-igv-rate]");
  const totalInputEl = document.querySelector("[data-voucher-total-input]");
  const calcModeEl = document.querySelector("[data-voucher-calc-mode]");
  const igvPreviewEl = document.querySelector("[data-voucher-igv-preview]");
  const totalPreviewEl = document.querySelector("[data-voucher-total-preview]");
  const penPreviewEl = document.querySelector("[data-voucher-pen-preview]");
  const penBoxEl = document.querySelector("[data-voucher-pen-box]");

  if (!subtotalEl || !taxTypeEl) {
    return;
  }

  function toNumber(val) {
    const num = parseFloat(val);
    return isNaN(num) ? 0 : num;
  }

  function formatNumber(val) {
    return val.toFixed(2);
  }

  function syncCurrency() {
    const currency = currencyEl ? currencyEl.value : "PEN";
    let tc = exchangeEl ? toNumber(exchangeEl.value) : 1;

    if (exchangeEl) {
      exchangeEl.readOnly = false;
    }

    if (currency === "PEN") {
      if (penBoxEl) {
        penBoxEl.classList.add("d-none");
      }
      return { currency, tc: 1 };
    }

    if (exchangeEl && tc <= 1) {
      tc = defaultTc;
      exchangeEl.value = defaultTc.toFixed(4);
    }
    if (penBoxEl) {
      penBoxEl.classList.remove("d-none");
    }

    return { currency, tc };
  }

  function updatePreviews(currency, tc, igv, total) {
    const totalPen = +(total * tc).toFixed(2);
    const symbol = currency === "USD" ? "US$ " : "S/ ";

    if (igvPreviewEl) {
      igvPreviewEl.textContent = symbol + formatNumber(igv);
    }
    if (totalPreviewEl) {
      totalPreviewEl.textContent = symbol + formatNumber(total);
    }
    if (penPreviewEl) {
      penPreviewEl.textContent = "S/ " + formatNumber(totalPen);
    }
  }

  function recalculateFromBase() {
    const { currency, tc } = syncCurrency();
    const taxType = taxTypeEl.value || "gravado";
    const igvRate = igvRateEl ? Math.max(0, toNumber(igvRateEl.value)) : 18;

    let subtotal = Math.max(0, toNumber(subtotalEl.value));
    let exonerated = exoneratedEl ? Math.max(0, toNumber(exoneratedEl.value)) : 0;
    let igv = 0;

    if (taxType === "gravado") {
      if (exoneratedEl) {
        exoneratedEl.readOnly = true;
        exoneratedEl.value = "0.00";
      }
      subtotalEl.readOnly = false;
      exonerated = 0;
      igv = +(subtotal * (igvRate / 100)).toFixed(2);
    } else if (taxType === "mixto") {
      subtotalEl.readOnly = false;
      if (exoneratedEl) {
        exoneratedEl.readOnly = false;
      }
      igv = +(subtotal * (igvRate / 100)).toFixed(2);
    } else {
      subtotalEl.readOnly = true;
      subtotalEl.value = "0.00";
      if (exoneratedEl) {
        exoneratedEl.readOnly = false;
      }
      subtotal = 0;
      igv = 0;
    }

    const total = +(subtotal + exonerated + igv).toFixed(2);

    if (totalInputEl) {
      totalInputEl.value = formatNumber(total);
    }
    if (calcModeEl) {
      calcModeEl.value = "from_base";
    }

    updatePreviews(currency, tc, igv, total);
  }

  function recalculateFromTotal() {
    if (!totalInputEl) {
      recalculateFromBase();
      return;
    }

    const { currency, tc } = syncCurrency();
    const taxType = taxTypeEl.value || "gravado";
    const igvRate = igvRateEl ? Math.max(0, toNumber(igvRateEl.value)) : 18;
    const factor = 1 + igvRate / 100;
    const total = Math.max(0, toNumber(totalInputEl.value));

    let subtotal = 0;
    let exonerated = exoneratedEl ? Math.max(0, toNumber(exoneratedEl.value)) : 0;
    let igv = 0;

    if (taxType === "gravado") {
      if (exoneratedEl) {
        exoneratedEl.readOnly = true;
        exoneratedEl.value = "0.00";
      }
      subtotalEl.readOnly = false;
      exonerated = 0;
      subtotal = factor > 0 ? +(total / factor).toFixed(2) : total;
      igv = +(total - subtotal).toFixed(2);
      subtotalEl.value = formatNumber(subtotal);
    } else if (taxType === "mixto") {
      subtotalEl.readOnly = false;
      if (exoneratedEl) {
        exoneratedEl.readOnly = false;
      }
      const gravadoTotal = Math.max(0, +(total - exonerated).toFixed(2));
      subtotal = factor > 0 ? +(gravadoTotal / factor).toFixed(2) : gravadoTotal;
      igv = +(gravadoTotal - subtotal).toFixed(2);
      subtotalEl.value = formatNumber(subtotal);
    } else {
      subtotalEl.readOnly = true;
      subtotalEl.value = "0.00";
      if (exoneratedEl) {
        exoneratedEl.readOnly = false;
        exoneratedEl.value = formatNumber(total);
      }
      subtotal = 0;
      exonerated = total;
      igv = 0;
    }

    if (calcModeEl) {
      calcModeEl.value = "from_total";
    }

    updatePreviews(currency, tc, igv, total);
  }

  if (totalInputEl) {
    totalInputEl.addEventListener("input", recalculateFromTotal);
    totalInputEl.addEventListener("change", recalculateFromTotal);
  }

  [subtotalEl, exoneratedEl].forEach(function (field) {
    if (field) {
      field.addEventListener("input", recalculateFromBase);
      field.addEventListener("change", recalculateFromBase);
    }
  });

  [currencyEl, exchangeEl, taxTypeEl, igvRateEl].forEach(function (field) {
    if (field) {
      field.addEventListener("input", function () {
        if (calcModeEl && calcModeEl.value === "from_total" && totalInputEl && toNumber(totalInputEl.value) > 0) {
          recalculateFromTotal();
        } else {
          recalculateFromBase();
        }
      });
      field.addEventListener("change", function () {
        if (calcModeEl && calcModeEl.value === "from_total" && totalInputEl && toNumber(totalInputEl.value) > 0) {
          recalculateFromTotal();
        } else {
          recalculateFromBase();
        }
      });
    }
  });

  if (totalInputEl && toNumber(totalInputEl.value) > 0 && toNumber(subtotalEl.value) === 0) {
    recalculateFromTotal();
  } else {
    recalculateFromBase();
  }
});
