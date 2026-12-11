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
 * v1.7: filtering and sorting are done from the clickable column headers
 * (see assets/js/table-filter.js). The dosage is shown next to the product name.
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

// Choices for the Type and Brand header menus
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
    </div>

    <div class="table-wrap">
      <table class="table table--fit js-filter-table" id="productsTable">
        <thead>
          <tr>
            <th class="sortable" data-col="name" data-type="text">
              Product Name <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort A → Z</button>
                <button type="button" data-action="sort-desc">Sort Z → A</button>
              </div>
            </th>
            <th class="sortable filterable" data-col="type" data-type="text">
              Type <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort A → Z</button>
                <button type="button" data-action="sort-desc">Sort Z → A</button>
                <hr>
                <button type="button" data-action="filter-all" class="active">All types</button>
                <?php foreach ($types as $v): ?>
                  <button type="button" data-action="filter" data-value="<?= htmlspecialchars($v) ?>"><?= htmlspecialchars($v) ?></button>
                <?php endforeach; ?>
              </div>
            </th>
            <th class="sortable filterable" data-col="brand" data-type="text">
              Brand <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort A → Z</button>
                <button type="button" data-action="sort-desc">Sort Z → A</button>
                <hr>
                <button type="button" data-action="filter-all" class="active">All brands</button>
                <?php foreach ($brands as $v): ?>
                  <button type="button" data-action="filter" data-value="<?= htmlspecialchars($v) ?>"><?= htmlspecialchars($v) ?></button>
                <?php endforeach; ?>
              </div>
            </th>
            <th class="sortable" data-col="expiry" data-type="date">
              Next Expiry <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Soonest first</button>
                <button type="button" data-action="sort-desc">Latest first</button>
              </div>
            </th>
            <th class="num sortable" data-col="price" data-type="number">
              Price <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort low → high</button>
                <button type="button" data-action="sort-desc">Sort high → low</button>
              </div>
            </th>
            <th class="num sortable" data-col="qty" data-type="number">
              Quantity <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort low → high</button>
                <button type="button" data-action="sort-desc">Sort high → low</button>
              </div>
            </th>
            <th class="filterable" data-col="status" data-type="text" data-tokens>
              Status <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="filter-all" class="active">All statuses</button>
                <button type="button" data-action="filter" data-value="expired">Expired</button>
                <button type="button" data-action="filter" data-value="soon">Expiring soon</button>
                <button type="button" data-action="filter" data-value="low">Low stock</button>
                <button type="button" data-action="filter" data-value="out">Out of stock</button>
                <button type="button" data-action="filter" data-value="ok">OK</button>
              </div>
            </th>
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
                data-name="<?= htmlspecialchars($p['item']) ?>"
                data-type="<?= htmlspecialchars($p['type']) ?>"
                data-brand="<?= htmlspecialchars($p['brand']) ?>"
                data-expiry="<?= htmlspecialchars((string) ($p['expiry'] ?? '')) ?>"
                data-price="<?= $p['price'] !== null ? $p['price'] : '' ?>"
                data-qty="<?= (int) $p['qty'] ?>">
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