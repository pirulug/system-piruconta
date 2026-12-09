document.addEventListener("DOMContentLoaded", function () {
  const filterForm = document.getElementById("users_filter_form");
  if (filterForm) {
    const autoSubmitSelects = filterForm.querySelectorAll("select[data-auto-submit]");
    autoSubmitSelects.forEach(function (selectEl) {
      selectEl.addEventListener("change", function () {
        filterForm.submit();
      });
    });
  }

  const searchInput = document.getElementById("users_search_input");
  if (searchInput) {
    document.addEventListener("keydown", function (event) {
      const activeTag = document.activeElement ? document.activeElement.tagName.toLowerCase() : "";
      const isTyping = activeTag === "input" || activeTag === "textarea" || activeTag === "select";

      if (event.key === "/" && !isTyping && !event.ctrlKey && !event.metaKey && !event.altKey) {
        event.preventDefault();
        searchInput.focus();
        searchInput.select();
      }
    });
  }
});
