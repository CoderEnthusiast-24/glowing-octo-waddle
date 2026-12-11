<?php
/**
 * DermAve IMS - Machines page (read-only list)
 *
 * v2 database: last / next maintenance come from the machine's latest row in
 * maintenance_logs, so either date can be empty:
 *   - no log at all             -> "Never serviced" (counts as overdue in the filter)
 *   - a log but no next-due date -> "No date set"
 * Each physical machine is its own row (name + unit label, e.g. "Unit 2").
 *
 * Machines that are under repair or retired are listed (archived ones are hidden)
 * and get a second badge next to their maintenance status.
 *
 * v1.7: filtering and sorting are done from the clickable column headers
 * (see assets/js/table-filter.js). The Condition filter was removed.
 */
$pageTitle  = 'Machines';
$activePage = 'machines';
$pageScript = 'table-filter.js';

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/header.php';

// All machines except archived ones (the default list would leave out under repair / retired)
$machines = array_values(array_filter(
    get_directory_items(['item_type' => 'machine', 'include_archived' => true]),
    fn($m) => ($m['status'] ?? 'active') !== 'archived'
));
?>

  <main class="content">
    <h1>Machines</h1>
    <p class="subtitle">Equipment and maintenance dates</p>

    <div class="toolbar">
      <input type="search" id="tableSearch" placeholder="Search machine...">
    </div>

    <div class="table-wrap">
      <table class="table table--fit js-filter-table" id="machinesTable">
        <thead>
          <tr>
            <th class="sortable" data-col="name" data-type="text">
              Machine Name <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Sort A → Z</button>
                <button type="button" data-action="sort-desc">Sort Z → A</button>
              </div>
            </th>
            <th class="sortable" data-col="last" data-type="date">
              Last Maintenance <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Oldest first</button>
                <button type="button" data-action="sort-desc">Newest first</button>
              </div>
            </th>
            <th class="sortable" data-col="next" data-type="date">
              Next Maintenance Due Date <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="sort-asc">Soonest first</button>
                <button type="button" data-action="sort-desc">Latest first</button>
              </div>
            </th>
            <th class="filterable" data-col="status" data-type="text" data-tokens>
              Status <span class="th-icon">▾</span>
              <div class="th-menu" hidden>
                <button type="button" data-action="filter-all" class="active">All statuses</button>
                <button type="button" data-action="filter" data-value="overdue">Overdue</button>
                <button type="button" data-action="filter" data-value="never">Never serviced</button>
                <button type="button" data-action="filter" data-value="soon">Due soon</button>
                <button type="button" data-action="filter" data-value="ok">OK</button>
              </div>
            </th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($machines as $m): ?>
            <?php
              $lastDate = $m['last_maintenance'] ?? '';
              $nextDate = $m['next_maintenance'] ?? '';
              $hasDate  = !empty($nextDate);
              $hasLast  = !empty($lastDate);

              if ($hasDate) {
                  [$statusClass, $statusLabel] = machine_status($nextDate);
                  $statusAttr = $statusClass;
              } elseif (!$hasLast) {
                  // no maintenance log at all
                  $statusClass = 'overdue';
                  $statusLabel = 'Never serviced';
                  $statusAttr  = 'overdue never';
              } else {
                  // serviced before, but no next due date was recorded
                  $statusClass = 'ok';
                  $statusLabel = 'No date set';
                  $statusAttr  = 'ok';
              }

              // Machines that are not in normal use get an extra badge
              $condition = $m['status'] ?? 'active';
              $conditionBadge = [
                  'under_repair' => ['soon', 'Under repair'],
                  'retired'      => ['expired', 'Retired'],
              ][$condition] ?? null;
            ?>
            <tr data-status="<?= $statusAttr ?>"
                data-name="<?= htmlspecialchars(trim($m['name'] . ' ' . ($m['unit_label'] ?? ''))) ?>"
                data-last="<?= htmlspecialchars((string) $lastDate) ?>"
                data-next="<?= htmlspecialchars((string) $nextDate) ?>">
              <td>
                <?= htmlspecialchars($m['name']) ?>
                <?php if (!empty($m['unit_label'])): ?>
                  <span class="muted small">&middot; <?= htmlspecialchars($m['unit_label']) ?></span>
                <?php endif; ?>
              </td>
              <td class="nowrap"><?= table_date($lastDate ?: null) ?></td>
              <td class="nowrap"><?= table_date($nextDate ?: null) ?></td>
              <td>
                <span class="badge badge--<?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                <?php if ($conditionBadge): ?>
                  <span class="badge badge--<?= $conditionBadge[0] ?>"><?= $conditionBadge[1] ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p class="empty" id="noResults" hidden>No machines found.</p>
    </div>
  </main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>