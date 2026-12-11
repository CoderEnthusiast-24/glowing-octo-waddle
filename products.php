<?php
/**
 * DermAve IMS - Products page (read-only list)
 *
 * v2 database: quantity and expiry come from the item's batches.
 *   qty    = total of its active batches (v_item_stock.total_qty)
 *   expiry = the soonest expiry among batches that still have stock (next_expiry)
 * An item that does not track expiry, or has no stock in any batch, has no expiry
 * date, so it only gets a stock badge. Manufacturing dates now belong to individual
 * batches, so they are no longer shown here (see the Barcode page for batches).
 *
 * v1.6: Type and Brand dropdowns, a Next Expiry sort (ascending / descending),
 * and the dosage is shown next to the product name.
 */
$pageTitle  = 'Products';
$activePage = 'products';
$pageScript = 'table-filter.js';

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/header.php';

// Same rows get_products() builds, plus the unit (so quantities can show "vial", "box", ...)
$products = array_map(function ($r) {
    return [
        'item'   => $r['name'],
        'type'   => $r['subcategory'] ?: ($r['category'] ?? ''),
        'brand'  => $r['brand'] ?? '',
        'dosage' => $r['dosage'] ?? '',
        'expiry' => $r['expiration_date'],            // null when no stock / no batch
        'price'  => $r['price'] !== null ? (float) $r['price'] : null,
        'qty'    => (int) $r['quantity'],
        'min'    => (int) ($r['min_stock'] ?? 0),
        'unit'   => $r['unit'] ?? '',
    ];
}, get_directory_items(['item_type' => 'product']));

// Options for the Type and Brand dropdowns
$types  = array_values(array_unique(array_filter(array_column($products, 'type'))));
$brands = array_values(array_unique(array_filter(array_column($products, 'brand'))));
sort($types, SORT_NATURAL | SORT_FLAG_CASE);
sort($brands, SORT_NATURAL | SORT_FLAG_CASE);
?>

  <main class="content">
    <h1>Products</h1>
    <p class="subtitle">Products, brands, dosage, stock and the next expiry date</p>

    <div class="toolbar">
      <input type="search" id="tableSearch" placeholder="Search product, brand or type...">
      <select id="typeFilter" data-filter="type" aria-label="Filter by type">
        <option value="all">All types</option>
        <?php foreach ($types as $t): ?>
          <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="brandFilter" data-filter="brand" aria-label="Filter by brand">
        <option value="all">All brands</option>
        <?php foreach ($brands as $b): ?>
          <option value="<?= htmlspecialchars($b) ?>"><?= htmlspecialchars($b) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="statusFilter" data-filter="status" data-tokens aria-label="Filter by status">
        <option value="all">All statuses</option>
        <option value="expired">Expired</option>
        <option value="soon">Expiring soon</option>
        <option value="low">Low stock</option>
        <option value="out">Out of stock</option>
        <option value="ok">OK</option>
      </select>
      <select id="sortSelect" data-sort="expiry" aria-label="Sort by next expiry">
        <option value="">Next Expiry: default order</option>
        <option value="asc">Next Expiry: Ascending</option>
        <option value="desc">Next Expiry: Descending</option>
      </select>
    </div>

    <div class="table-wrap">
      <table class="table table--fit js-filter-table" id="productsTable">
        <thead>
          <tr>
            <th>Product Name</th>
            <th>Type</th>
            <th>Brand</th>
            <th>Next Expiry</th>
            <th class="num">Price</th>
            <th class="num">Quantity</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <?php
              // A product can have an expiry warning AND a stock warning, so it may get two badges.
              // No expiry date (not tracked, or nothing in stock) means no expiry badge.
              if (!empty($p['expiry'])) {
                  [$expClass, $expLabel] = product_status($p['expiry']);
              } else {
                  [$expClass, $expLabel] = ['ok', 'OK'];
              }
              $stockLevel = supply_status((int) $p['qty'], (int) $p['min']);

              $badges = [];
              if ($expClass !== 'ok') {
                  $badges[] = [$expClass, $expLabel];
              }
              if ($stockLevel === 'out') {
                  $badges[] = ['out', 'Out of Stock'];
              } elseif ($stockLevel === 'low') {
                  $badges[] = ['low', 'Low Stock'];
              }
              if (!$badges) {
                  $badges[] = ['ok', 'OK'];
              }
              $statusAttr = implode(' ', array_column($badges, 0));
            ?>
            <tr data-status="<?= $statusAttr ?>"
                data-type="<?= htmlspecialchars($p['type']) ?>"
                data-brand="<?= htmlspecialchars($p['brand']) ?>"
                data-expiry="<?= htmlspecialchars((string) ($p['expiry'] ?? '')) ?>">
              <td>
                <?= htmlspecialchars($p['item']) ?>
                <?php if ($p['dosage'] !== ''): ?>
                  <span class="muted small"><?= htmlspecialchars($p['dosage']) ?></span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($p['type'] ?: '—') ?></td>
              <td><?= htmlspecialchars($p['brand'] ?: '—') ?></td>
              <td class="nowrap"><?= table_date($p['expiry'] ?? null) ?></td>
              <td class="num"><?= $p['price'] !== null ? '₱' . number_format($p['price'], 2) : '—' ?></td>
              <td class="num"><?= (int) $p['qty'] ?><?= $p['unit'] !== '' ? ' ' . htmlspecialchars($p['unit']) : '' ?></td>
              <td>
                <?php foreach ($badges as [$bClass, $bLabel]): ?>
                  <span class="badge badge--<?= $bClass ?>"><?= htmlspecialchars($bLabel) ?></span>
                <?php endforeach; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p class="empty" id="noResults" hidden>No products found.</p>
    </div>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>