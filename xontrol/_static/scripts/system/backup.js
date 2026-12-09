document.addEventListener("DOMContentLoaded", function () {
  const selectAllBtn = document.getElementById("btnSelectAllTables");
  const unselectAllBtn = document.getElementById("btnUnselectAllTables");
  const checkboxes = document.querySelectorAll(".backup-table-check");

  if (selectAllBtn) {
    selectAllBtn.addEventListener("click", function () {
      checkboxes.forEach(function (cb) {
        cb.checked = true;
      });
    });
  }

  if (unselectAllBtn) {
    unselectAllBtn.addEventListener("click", function () {
      checkboxes.forEach(function (cb) {
        cb.checked = false;
      });
    });
  }
});
