document.addEventListener("DOMContentLoaded", function () {
  if (typeof Chart === "undefined") {
    return;
  }

  const getVar = (variable) =>
    getComputedStyle(document.body).getPropertyValue(variable).trim();

  const chartData = window.DASHBOARD_CHARTS || {};
  const salesMonthly = chartData.salesMonthly || [];
  const purchasesMonthly = chartData.purchasesMonthly || [];

  const accountingElem = document.getElementById("chartjs-dashboard-accounting");
  if (accountingElem) {
    new Chart(accountingElem.getContext("2d"), {
      type: "bar",
      data: {
        labels: ["Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"],
        datasets: [
          {
            label: "Ventas (PEN)",
            backgroundColor: "#0d6efd",
            borderRadius: 4,
            data: salesMonthly,
          },
          {
            label: "Compras (PEN)",
            backgroundColor: "#dc3545",
            borderRadius: 4,
            data: purchasesMonthly,
          },
        ],
      },
      options: {
        maintainAspectRatio: false,
        plugins: {
          legend: { display: true },
          tooltip: { intersect: false, mode: "index" },
        },
        scales: {
          x: { grid: { display: false } },
          y: {
            grid: { color: getVar("--bs-border-color-translucent") || "rgba(0, 0, 0, 0.05)" },
            beginAtZero: true,
          },
        },
      },
    });
  }
});
