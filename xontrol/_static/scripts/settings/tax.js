document.addEventListener("DOMContentLoaded", function () {
  const data = window.TAX_REGIMES_DATA || {};
  const regimes = data.regimes || {};

  const selectEl = document.getElementById("company_tax_regime");
  const badgeEl = document.getElementById("regime_badge");
  const nameEl = document.getElementById("regime_name");
  const descEl = document.getElementById("regime_description");
  const igvEl = document.getElementById("regime_igv");
  const rentaEl = document.getElementById("regime_renta");
  const annualEl = document.getElementById("regime_annual");
  const vouchersEl = document.getElementById("regime_vouchers");
  const booksEl = document.getElementById("regime_books");

  if (!selectEl) {
    return;
  }

  function renderRegimeSummary(code) {
    const item = regimes[code];
    if (!item) {
      return;
    }

    if (badgeEl) {
      badgeEl.textContent = item.code;
    }
    if (nameEl) {
      nameEl.textContent = item.name;
    }
    if (descEl) {
      descEl.textContent = item.description || "";
    }
    if (igvEl) {
      igvEl.textContent = item.applies_igv ? "Sí (" + item.igv_rate.toFixed(2) + "%)" : "No (Cuota fija)";
    }
    if (rentaEl) {
      if (item.code === "NRUS") {
        rentaEl.textContent = "S/ 20 o S/ 50";
      } else if (item.renta_high_rate !== null) {
        rentaEl.textContent = item.renta_rate.toFixed(2) + "% / " + item.renta_high_rate.toFixed(2) + "%";
      } else {
        rentaEl.textContent = item.renta_rate.toFixed(2) + "%";
      }
    }
    if (annualEl) {
      annualEl.textContent = item.requires_annual ? "Obligatoria" : "No aplica";
    }
    if (vouchersEl) {
      vouchersEl.textContent = item.allowed_vouchers || "-";
    }
    if (booksEl) {
      booksEl.textContent = item.required_books || "-";
    }
  }

  renderRegimeSummary(selectEl.value);

  selectEl.addEventListener("change", function () {
    renderRegimeSummary(this.value);
  });
});
