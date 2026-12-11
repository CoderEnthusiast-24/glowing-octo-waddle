<?php
/**
 * DermAve IMS - Supplies page (read-only list)
 *
 * v1.6: Status and Supply type dropdowns. The Low Stock / Out of Stock banners
 * moved to the Stock page (see stock.php).
 */
$pageTitle  = 'Supplies';
$activePage = 'supplies';
$pageScript = 'table-filter.js';

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/header.php';

$supplies = get_supplies();

// Options for the Supply type dropdown
$types = array_values(array_unique(array_filter(array_column($supplies, 'type'))));
sort($types, SORT_NATURAL | SORT_FLAG_CASE);
?>

  <main class="content">
    <h1>Supplies</h1>
    <p class="subtitle">Clinic consumables and stock levels &mdash; placeholder data</p>

    <div class="toolbar">
      <input type="search" id="tableSearch" placeholder="Search supplies or type...">
      <select id="typeFilter" data-filter="type" aria-label="Filter by supply type">
        <option value="all">All supply types</option>
        <?php foreach ($types as $t): ?>
          <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="statusFilter" data-filter="status" aria-label="Filter by stock status">
        <option value="all">All statuses</option>
        <option value="out">Out of stock</option>
        <option value="low">Low stock</option>
        <option value="ok">In stock</option>
      </select>
    </div>

    <div class="table-wrap">
      <table class="table table--fit js-filter-table" id="suppliesTable">
        <thead>
          <tr>
            <th>Supplies Name</th>
            <th>Supply Type</th>
            <th class="num">Stock Quantity Left</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($supplies as $s): ?>
            <?php
              $st = supply_status($s['stock'], $s['min']);
              $stLabel = ['out' => 'Out of Stock', 'low' => 'Low Stock', 'ok' => 'In Stock'][$st];
            ?>
            <tr data-status="<?= $st ?>" data-type="<?= htmlspecialchars($s['type']) ?>">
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