document.addEventListener("DOMContentLoaded", function () {
  const config = window.APIPERU_CONFIG || {};
  const endpoint = config.endpoint || "";

  if (!endpoint) {
    return;
  }

  function setFeedback(el, text, isError) {
    if (!el) {
      return;
    }
    el.textContent = text;
    el.classList.remove("d-none", "text-danger", "text-success", "text-body-secondary");
    el.classList.add(isError ? "text-danger" : "text-success");
  }

  function setButtonLoading(btn, loading) {
    if (!btn) {
      return;
    }
    if (loading) {
      btn.dataset.originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = "<span class=\"spinner-border spinner-border-sm me-1\"></span>Consultando...";
    } else {
      btn.disabled = false;
      if (btn.dataset.originalHtml) {
        btn.innerHTML = btn.dataset.originalHtml;
      }
    }
  }

  async function queryApiPeru(params) {
    const url = endpoint + "?" + new URLSearchParams(params).toString();
    const response = await fetch(url, {
      method: "GET",
      headers: { Accept: "application/json" },
    });
    return response.json();
  }

  // Consulta RUC en Configuración de Empresa
  const companyRucBtn = document.querySelector("[data-apiperu-lookup='company-ruc']");
  if (companyRucBtn) {
    companyRucBtn.addEventListener("click", async function () {
      const rucInput = document.getElementById("company_ruc");
      const nameInput = document.getElementById("company_business_name");
      const tradeInput = document.getElementById("company_trade_name");
      const addressInput = document.getElementById("company_address");
      const feedbackEl = document.getElementById("company_ruc_feedback");

      const ruc = rucInput ? rucInput.value.trim() : "";
      if (!/^[0-9]{11}$/.test(ruc)) {
        setFeedback(feedbackEl, "Ingresa un RUC válido de 11 dígitos.", true);
        return;
      }

      setButtonLoading(companyRucBtn, true);
      try {
        const res = await queryApiPeru({ type: "ruc", number: ruc });
        if (!res.success) {
          setFeedback(feedbackEl, res.message || "No se encontró el RUC.", true);
          return;
        }
        if (nameInput && res.razon_social) {
          nameInput.value = res.razon_social;
        }
        if (tradeInput && res.nombre_comercial) {
          tradeInput.value = res.nombre_comercial;
        }
        if (addressInput && res.direccion) {
          addressInput.value = res.direccion;
        }
        const statusInfo = [res.estado, res.condicion].filter(Boolean).join(" / ");
        setFeedback(feedbackEl, "Datos cargados desde SUNAT" + (statusInfo ? " (" + statusInfo + ")." : "."), false);
      } catch (err) {
        setFeedback(feedbackEl, "Error de conexión al consultar RUC.", true);
      } finally {
        setButtonLoading(companyRucBtn, false);
      }
    });
  }

  // Consulta DNI / RUC en Clientes y Proveedores
  const partnerBtn = document.querySelector("[data-apiperu-lookup='partner-doc']");
  if (partnerBtn) {
    partnerBtn.addEventListener("click", async function () {
      const docTypeEl = document.getElementById("partner_doc_type");
      const docNumEl = document.getElementById("partner_doc_number");
      const nameEl = document.getElementById("partner_name");
      const tradeEl = document.getElementById("partner_trade_name");
      const addressEl = document.getElementById("partner_address");
      const phoneEl = document.getElementById("partner_phone");
      const feedbackEl = document.getElementById("partner_doc_feedback");

      const docType = docTypeEl ? docTypeEl.value : "";
      const docNum = docNumEl ? docNumEl.value.trim() : "";

      if (docType !== "1" && docType !== "6") {
        setFeedback(feedbackEl, "La consulta automática aplica solo para DNI (1) y RUC (6).", true);
        return;
      }

      const queryType = docType === "6" ? "ruc" : "dni";
      if (queryType === "ruc" && !/^[0-9]{11}$/.test(docNum)) {
        setFeedback(feedbackEl, "El RUC debe tener 11 dígitos.", true);
        return;
      }
      if (queryType === "dni" && !/^[0-9]{8}$/.test(docNum)) {
        setFeedback(feedbackEl, "El DNI debe tener 8 dígitos.", true);
        return;
      }

      setButtonLoading(partnerBtn, true);
      try {
        const res = await queryApiPeru({ type: queryType, number: docNum });
        if (!res.success) {
          setFeedback(feedbackEl, res.message || "No se encontraron resultados.", true);
          return;
        }

        if (queryType === "dni") {
          if (nameEl && res.nombre_completo) {
            nameEl.value = res.nombre_completo;
          }
          setFeedback(feedbackEl, "DNI encontrado: " + (res.nombre_completo || ""), false);
        } else {
          if (nameEl && res.razon_social) {
            nameEl.value = res.razon_social;
          }
          if (tradeEl && res.nombre_comercial) {
            tradeEl.value = res.nombre_comercial;
          }
          if (addressEl && res.direccion) {
            addressEl.value = res.direccion;
          }
          if (phoneEl && res.telefonos) {
            phoneEl.value = res.telefonos;
          }
          const statusInfo = [res.estado, res.condicion].filter(Boolean).join(" / ");
          setFeedback(feedbackEl, "RUC encontrado" + (statusInfo ? " (" + statusInfo + ")." : "."), false);
        }
      } catch (err) {
        setFeedback(feedbackEl, "Error de conexión al consultar documento.", true);
      } finally {
        setButtonLoading(partnerBtn, false);
      }
    });
  }

  // Consulta Tipo de Cambio SUNAT (manual y automática en Compras/Ventas/Configuración)
  const tcBtn = document.querySelector("[data-apiperu-lookup='tc']");
  if (tcBtn) {
    const targetInputId = tcBtn.dataset.tcTarget || "";
    const dateInputId = tcBtn.dataset.tcDateSource || "";
    const feedbackId = tcBtn.dataset.tcFeedback || "";

    async function fetchExchangeRate(silent) {
      const targetEl = document.getElementById(targetInputId);
      const dateEl = dateInputId ? document.getElementById(dateInputId) : null;
      const feedbackEl = feedbackId ? document.getElementById(feedbackId) : null;

      if (!targetEl) {
        return;
      }

      const dateVal = dateEl && dateEl.value ? dateEl.value.trim() : "hoy";

      if (!silent) {
        setButtonLoading(tcBtn, true);
      }

      try {
        const res = await queryApiPeru({ type: "tc", date: dateVal });
        if (!res.success || typeof res.venta === "undefined") {
          if (!silent) {
            setFeedback(feedbackEl, res.message || "No se encontró T.C. para la fecha " + dateVal + ".", true);
          }
          return;
        }

        const venta = parseFloat(res.venta);
        const compra = parseFloat(res.compra || res.venta);
        if (!isNaN(venta) && venta > 0) {
          targetEl.value = venta.toFixed(4);
          targetEl.dispatchEvent(new Event("input", { bubbles: true }));
          targetEl.dispatchEvent(new Event("change", { bubbles: true }));
          setFeedback(
            feedbackEl,
            "SUNAT (" + (res.fecha || dateVal) + "): Compra " + compra.toFixed(3) + " / Venta " + venta.toFixed(3),
            false
          );
        }
      } catch (err) {
        if (!silent) {
          setFeedback(feedbackEl, "Error de conexión al consultar tipo de cambio.", true);
        }
      } finally {
        if (!silent) {
          setButtonLoading(tcBtn, false);
        }
      }
    }

    tcBtn.addEventListener("click", function () {
      fetchExchangeRate(false);
    });

    // Autocompletar T.C. cuando en Compras/Ventas se selecciona USD o cambia la fecha en USD
    const currencyEl = document.querySelector("[data-voucher-currency]");
    const dateEl = dateInputId ? document.getElementById(dateInputId) : null;

    if (currencyEl) {
      currencyEl.addEventListener("change", function () {
        if (this.value === "USD") {
          fetchExchangeRate(true);
        }
      });
    }

    if (dateEl && currencyEl) {
      dateEl.addEventListener("change", function () {
        if (currencyEl.value === "USD") {
          fetchExchangeRate(true);
        }
      });
    }
  }
});
