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
 * v1.6: a Condition filter (Active / Under repair / Retired). Machines that are
 * under repair or retired are now listed (archived ones are still hidden) and get
 * a second badge next to their maintenance status.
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
      <select id="statusFilter" data-filter="status" data-tokens aria-label="Filter by maintenance status">
        <option value="all">All statuses</option>
        <option value="overdue">Overdue</option>
        <option value="never">Never serviced</option>
        <option value="soon">Due soon</option>
        <option value="ok">OK</option>
      </select>
      <select id="conditionFilter" data-filter="condition" aria-label="Filter by condition">
        <option value="all">All conditions</option>
        <option value="active">Active</option>
        <option value="under_repair">Under repair</option>
        <option value="retired">Retired</option>
      </select>
    </div>

    <div class="table-wrap">
      <table class="table table--fit js-filter-table" id="machinesTable">
        <thead>
          <tr>
            <th>Machine Name</th>
            <th>Last Maintenance</th>
            <th>Next Maintenance Due Date</th>
            <th>Status</th>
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
            <tr data-status="<?= $statusAttr ?>" data-condition="<?= htmlspecialchars($condition) ?>">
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