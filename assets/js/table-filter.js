// DermAve IMS - search + dropdown filters + optional sort for any table with class "js-filter-table"
// (used by the Products, Machines and Supplies pages)
//
// Dropdown filters:  <select data-filter="status"> ... </select>
//   - compares the chosen value with the row's data-status attribute (data-filter="type" -> data-type, ...)
//   - add the attribute data-tokens when the row value is a space-separated list (data-status="expired low")
//   - the value "all" means "do not filter"
// Sort dropdown:     <select data-sort="expiry"> with values "" (default), "asc", "desc"
//   - orders the rows by their data-expiry attribute (YYYY-MM-DD); rows with no date always go last

(function () {
  const table = document.querySelector(".js-filter-table");
  if (!table) return;

  const tbody = table.querySelector("tbody");
  const rows = Array.from(tbody.querySelectorAll("tr"));
  const searchInput = document.getElementById("tableSearch");
  const noResults = document.getElementById("noResults");
  const filters = Array.from(document.querySelectorAll("select[data-filter]"));
  const sortSelect = document.querySelector("select[data-sort]");

  // Remember the page's own order so "default order" can bring it back
  rows.forEach((row, i) => {
    row.dataset.order = String(i);
  });

  // Does this row pass one dropdown?
  function passes(row, select) {
    const want = select.value;
    if (want === "all") return true;
    const have = row.dataset[select.dataset.filter] || "";
    return "tokens" in select.dataset ? have.split(" ").includes(want) : have === want;
  }

  // Show only the rows that match the search text and every dropdown
  function applyFilters() {
    const text = searchInput ? searchInput.value.trim().toLowerCase() : "";
    let visible = 0;

    rows.forEach((row) => {
      const matchesText = row.textContent.toLowerCase().includes(text);
      const show = matchesText && filters.every((select) => passes(row, select));
      row.hidden = !show;
      if (show) visible++;
    });

    if (noResults) noResults.hidden = visible > 0;
  }

  // Order the rows (or restore the page's own order)
  function applySort() {
    if (!sortSelect) return;
    const dir = sortSelect.value;
    const key = sortSelect.dataset.sort;
    const byOrder = (a, b) => Number(a.dataset.order) - Number(b.dataset.order);

    const sorted = rows.slice().sort((a, b) => {
      if (!dir) return byOrder(a, b);

      const da = a.dataset[key] || "";
      const db = b.dataset[key] || "";
      if (!da && !db) return byOrder(a, b);
      if (!da) return 1; // no date: last, whichever direction
      if (!db) return -1;
      if (da === db) return byOrder(a, b);
      return (da < db ? -1 : 1) * (dir === "asc" ? 1 : -1);
    });

    sorted.forEach((row) => tbody.appendChild(row));
  }

  if (searchInput) searchInput.addEventListener("input", applyFilters);
  filters.forEach((select) => select.addEventListener("change", applyFilters));
  if (sortSelect) sortSelect.addEventListener("change", applySort);
})();