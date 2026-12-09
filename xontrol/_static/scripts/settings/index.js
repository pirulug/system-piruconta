document.addEventListener("DOMContentLoaded", function () {
  const keywordsInput = document.getElementById("site_keywords");
  if (keywordsInput && typeof Tagify !== "undefined") {
    new Tagify(keywordsInput, {
      originalInputValueFormat: (valuesArr) => valuesArr.map((item) => item.value).join(","),
    });
  }
});
