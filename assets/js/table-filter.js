// DermAve IMS - search + clickable column headers (sort / filter) for any table with class "js-filter-table"
// (used by the Products, Machines and Supplies pages)
//
// Header cell:  <th class="sortable filterable" data-col="type" data-type="text"> ... <div class="th-menu"> </th>
//   - data-col    the row attribute to use (data-col="type" -> the row's data-type)
//   - data-type   how to sort: "text", "number" or "date" (YYYY-MM-DD)
//   - data-tokens the row value is a space-separated list (data-status="expired low")
//   - data-sort-col  sort by a different row attribute than the one used to filter
// Menu buttons: data-action="sort-asc" | "sort-desc" | "filter-all" | "filter" (with data-value)

(function () {
  const table = document.querySelector(".js-filter-table");
  if (!table) return;

  const tbody = table.querySelector("tbody");
  const rows = Array.from(tbody.querySelectorAll("tr")); // the page's own (default) order
  const headers = Array.from(table.querySelectorAll("th[data-col]"));
  const searchInput = document.getElementById("tableSearch");
  const noResults = document.getElementById("noResults");

  const filters = new Map(); // header cell -> chosen value
  let sort = null; // { th, dir: 1 (ascending) or -1 (descending) }

  // Does this row pass one column filter?
  function passes(row, th, want) {
    const have = row.dataset[th.dataset.col] || "";
    return "tokens" in th.dataset ? have.split(" ").includes(want) : have === want;
  }

  // Show only the rows that match the search text and every column filter
  function applyFilters() {
    const text = searchInput ? searchInput.value.trim().toLowerCase() : "";
    let visible = 0;

    rows.forEach((row) => {
      const show =
        row.textContent.toLowerCase().includes(text) &&
        Array.from(filters).every(([th, want]) => passes(row, th, want));
      row.hidden = !show;
      if (show) visible++;
    });

    if (noResults) noResults.hidden = visible > 0;
  }

  // Order the rows by the chosen column, or restore the default order
  function applySort() {
    const sorted = rows.slice();

    if (sort) {
      const key = sort.th.dataset.sortCol || sort.th.dataset.col;
      const isNumber = sort.th.dataset.type === "number";

      sorted.sort((a, b) => {
        const va = a.dataset[key] || "";
        const vb = b.dataset[key] || "";
        // empty values always go last, whichever direction
        if (!va || !vb) return !va - !vb;

        const result = isNumber
          ? Number(va) - Number(vb)
          : va.localeCompare(vb, undefined, { numeric: true, sensitivity: "base" });
        return result * sort.dir;
      });
    }

    sorted.forEach((row) => tbody.appendChild(row));
  }

  /* ---------- header menus ---------- */
  function closeMenus() {
    headers.forEach((th) => (th.querySelector(".th-menu").hidden = true));
  }

  // Place the menu under its header, kept inside the window
  function openMenu(th, menu) {
    menu.hidden = false;
    const head = th.getBoundingClientRect();
    const left = Math.min(head.left, document.documentElement.clientWidth - menu.offsetWidth - 8);
    menu.style.left = Math.max(8, left) + "px";
    menu.style.top = head.bottom + "px";
    menu.style.maxHeight = Math.max(120, Math.min(280, window.innerHeight - head.bottom - 8)) + "px";
  }

  headers.forEach((th) => {
    const menu = th.querySelector(".th-menu");

    th.addEventListener("click", (e) => {
      const btn = e.target.closest("button[data-action]");

      // click on the header itself: open or close its menu
      if (!btn) {
        if (e.target.closest(".th-menu")) return;
        const wasHidden = menu.hidden;
        closeMenus();
        if (wasHidden) openMenu(th, menu);
        return;
      }

      const action = btn.dataset.action;

      if (action === "sort-asc" || action === "sort-desc") {
        const wasActive = btn.classList.contains("active");
        table.querySelectorAll('[data-action^="sort"]').forEach((b) => b.classList.remove("active"));
        sort = wasActive ? null : { th, dir: action === "sort-asc" ? 1 : -1 };
        if (sort) btn.classList.add("active");
        applySort();
      } else {
        if (action === "filter") filters.set(th, btn.dataset.value);
        else filters.delete(th);

        menu.querySelectorAll('[data-action^="filter"]').forEach((b) => b.classList.remove("active"));
        btn.classList.add("active");
        th.classList.toggle("is-filtered", filters.has(th));
        applyFilters();
      }

      menu.hidden = true;
    });
  });

  // Close menus on an outside click, Escape, or when the page moves
  document.addEventListener("click", (e) => {
    if (!e.target.closest(".js-filter-table th")) closeMenus();
  });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeMenus();
  });
  window.addEventListener("resize", closeMenus);
  document.addEventListener(
    "scroll",
    (e) => {
      // scrolling inside a long menu must not close it
      if (!(e.target instanceof Element && e.target.closest(".th-menu"))) closeMenus();
    },
    true
  );

  if (searchInput) searchInput.addEventListener("input", applyFilters);
})();