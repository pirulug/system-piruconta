document.addEventListener("DOMContentLoaded", function () {
  if (typeof Chart === "undefined") {
    return;
  }

  const getVar = (variable) =>
    getComputedStyle(document.body).getPropertyValue(variable).trim();

  const chartData = window.DASHBOARD_CHARTS || {};
  const monthlyData = chartData.monthlyData || [];
  const roleLabels = chartData.roleLabels || [];
  const roleData = chartData.roleData || [];

  // Line Chart - Registros Mensuales
  const lineElem = document.getElementById("chartjs-dashboard-line");
  if (lineElem) {
    const ctxLine = lineElem.getContext("2d");

    new Chart(ctxLine, {
      type: "line",
      data: {
        labels: ["Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"],
        datasets: [
          {
            label: "Nuevos Usuarios",
            fill: true,
            backgroundColor: "rgba(255, 0, 85, 0.08)",
            borderColor: "#ff0055",
            data: monthlyData,
            tension: 0.4,
            pointRadius: 3,
            pointHoverRadius: 5,
          },
        ],
      },
      options: {
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { intersect: false, mode: "index" },
        },
        scales: {
          x: { grid: { display: false } },
          y: {
            grid: { color: getVar("--bs-border-color-translucent") || "rgba(0, 0, 0, 0.05)" },
            beginAtZero: true,
            ticks: {
              precision: 0,
              stepSize: 1,
            },
          },
        },
      },
    });
  }

  // Bar Chart - Distribucion por Rol
  const barElem = document.getElementById("chartjs-dashboard-bar");
  if (barElem) {
    new Chart(barElem, {
      type: "bar",
      data: {
        labels: roleLabels,
        datasets: [
          {
            label: "Usuarios",
            backgroundColor: "#ff0055",
            borderRadius: 4,
            barPercentage: 0.5,
            data: roleData,
          },
        ],
      },
      options: {
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: {
            grid: { color: getVar("--bs-border-color-translucent") || "rgba(0, 0, 0, 0.05)" },
            beginAtZero: true,
            ticks: {
              precision: 0,
              stepSize: 1,
            },
          },
        },
      },
    });
  }
});
