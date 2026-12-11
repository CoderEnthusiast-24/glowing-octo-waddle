<?php
/**
 * DermAve IMS - Supplies page (read-only list)
 *
 * v1.7: filtering and sorting are done from the clickable column headers
 * (see assets/js/table-filter.js). The Low Stock / Out of Stock banners are on
 * the Stock page (see stock.php).
 */
$pageTitle  = 'Supplies';
$activePage = 'supplies';
$pageScript = 'table-filter.js';

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/header.php';

$supplies = get_supplies();

// Choices for the Supply Type header menu
$types = array_values(array_unique(array_filter(array_column($supplies, 'type'))));
sort($types, SORT_NATURAL | SORT_FLAG_CASE);
?>

  <main class="content">
    <h1>Supplies</h1>
    <p class="subtitle">Clinic consumables and stock levels &mdash; placeholder data</p>

    <div class="toolbar">
      <input type="search" id="tableSearch" placeholder="Search supplies or type...">
    </div>

    <div class="table-wrap">
      <table class="table table--fit js-filter-table" id="suppliesTable">
        <thead>
          <tr>
            <th class="sortable" data-col="name" data-type="text">
              Supplies Name <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort A → Z</button>
                <button type="button" data-action="sort-desc">Sort Z → A</button>
              </div>
            </th>
            <th class="sortable filterable" data-col="type" data-type="text">
              Supply Type <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort A → Z</button>
                <button type="button" data-action="sort-desc">Sort Z → A</button>
                <hr>
                <button type="button" data-action="filter-all" class="active">All supply types</button>
                <?php foreach ($types as $v): ?>
                  <button type="button" data-action="filter" data-value="<?= htmlspecialchars($v) ?>"><?= htmlspecialchars($v) ?></button>
                <?php endforeach; ?>
              </div>
            </th>
            <th class="num sortable" data-col="qty" data-type="number">
              Stock Quantity Left <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort low → high</button>
                <button type="button" data-action="sort-desc">Sort high → low</button>
              </div>
            </th>
            <th class="sortable filterable" data-col="status" data-type="text" data-sort-col="statuslabel">
              Status <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort A → Z</button>
                <button type="button" data-action="sort-desc">Sort Z → A</button>
                <hr>
                <button type="button" data-action="filter-all" class="active">All statuses</button>
                <button type="button" data-action="filter" data-value="out">Out of stock</button>
                <button type="button" data-action="filter" data-value="low">Low stock</button>
                <button type="button" data-action="filter" data-value="ok">In stock</button>
              </div>
            </th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($supplies as $s): ?>
            <?php
              $st = supply_status($s['stock'], $s['min']);
              $stLabel = ['out' => 'Out of Stock', 'low' => 'Low Stock', 'ok' => 'In Stock'][$st];
            ?>
            <tr data-status="<?= $st ?>"
                data-statuslabel="<?= $stLabel ?>"
                data-name="<?= htmlspecialchars($s['item']) ?>"
                data-type="<?= htmlspecialchars($s['type']) ?>"
                data-qty="<?= (int) $s['stock'] ?>">
              <td><?= htmlspecialchars($s['item']) ?></td>
              <td><?= htmlspecialchars($s['type'] ?: '—') ?></td>
              <td class="num"><?= (int) $s['stock'] ?> <?= htmlspecialchars($s['unit']) ?></td>
              <td><span class="badge badge--<?= $st ?>"><?= $stLabel ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p class="empty" id="noResults" hidden>No supplies found.</p>
    </div>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>