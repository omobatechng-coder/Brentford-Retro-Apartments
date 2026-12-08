<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Dynamic Rate &amp; Discount Rules</h2></div>
    <form method="post" action="/admin?module=rates" style="margin-bottom:1.25rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_rate_rule">
      <div class="form-row">
        <div class="field"><label>Rule Name</label><input type="text" name="name" placeholder="e.g. Festive Season Rate" required></div>
        <div class="field"><label>Rule Type</label>
          <select name="rule_type">
            <option value="weekend">Weekend Rate</option>
            <option value="holiday">Public Holiday Rate</option>
            <option value="seasonal">Seasonal Rate</option>
            <option value="promotional">Promotional Rate</option>
            <option value="corporate">Corporate Rate</option>
            <option value="extended_stay">Extended-Stay Discount</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="field"><label>Applies To Suite</label>
          <select name="category_id">
            <option value="">All Suites</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>Adjustment Type</label>
          <select name="adjustment_type">
            <option value="percent_discount">% Discount</option>
            <option value="fixed_discount">Fixed Discount (₦/night)</option>
            <option value="fixed_rate">Override Nightly Rate (₦)</option>
            <option value="percent_markup">% Markup</option>
          </select>
        </div>
        <div class="field"><label>Value</label><input type="number" step="0.01" name="value" required></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Start Date (Optional)</label><input type="date" name="start_date"></div>
        <div class="field"><label>End Date (Optional)</label><input type="date" name="end_date"></div>
        <div class="field"><label>Min Nights</label><input type="number" name="min_nights" value="1" min="1"></div>
        <div class="field"><label>Promo Code (Optional)</label><input type="text" name="promo_code" placeholder="e.g. CORP10"></div>
      </div>
      <button class="btn btn-primary btn-sm" type="submit">Add Rate Rule</button>
    </form>

    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Rule</th><th>Scope</th><th>Adjustment</th><th>Window / Code</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (empty($rules)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);">No dynamic rate rules configured. Base suite rates apply.</td></tr>
          <?php else: foreach ($rules as $rl): ?>
            <tr>
              <td><strong><?= e($rl['name']) ?></strong><br><small><?= e(human_status($rl['rule_type'])) ?></small></td>
              <td><?= e($rl['category_name'] ?: 'All Suites') ?><br><small>Min <?= (int)$rl['min_nights'] ?>n</small></td>
              <td><?= e(human_status($rl['adjustment_type'])) ?>: <strong><?= e((string)$rl['value']) ?></strong></td>
              <td><?= e(($rl['start_date'] ?: 'Any') . ' → ' . ($rl['end_date'] ?: 'Any')) ?><?= !empty($rl['promo_code']) ? '<br><span class="badge badge-info">' . e($rl['promo_code']) . '</span>' : '' ?></td>
              <td>
                <form method="post" action="/admin?module=rates" style="display:inline;">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete_rate_rule"><input type="hidden" name="id" value="<?= (int)$rl['id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h2>Blackout Dates &amp; Temporary Closures</h2></div>
    <form method="post" action="/admin?module=rates" style="margin-bottom:1.25rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_blackout">
      <div class="form-row">
        <div class="field"><label>Category (Optional)</label>
          <select name="category_id">
            <option value="">All Categories</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>Or Specific Physical Room</label>
          <select name="physical_room_id">
            <option value="">None (Category-Wide)</option>
            <?php foreach ($physicalRooms as $pr): ?><option value="<?= (int)$pr['id'] ?>">Room <?= e($pr['room_number']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="field"><label>Start Date</label><input type="date" name="start_date" required></div>
        <div class="field"><label>End Date</label><input type="date" name="end_date" required></div>
      </div>
      <div class="field"><label>Reason</label><input type="text" name="reason" placeholder="e.g. Scheduled renovation or private buyout" required></div>
      <button class="btn btn-dark btn-sm" type="submit">Add Blackout Period</button>
    </form>

    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Scope</th><th>Dates</th><th>Reason</th><th>Remove</th></tr></thead>
        <tbody>
          <?php if (empty($blackouts)): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--muted);">No blackout periods scheduled.</td></tr>
          <?php else: foreach ($blackouts as $bo): ?>
            <tr>
              <td><?= !empty($bo['room_number']) ? 'Room ' . e($bo['room_number']) : e($bo['category_name'] ?: 'Entire Property') ?></td>
              <td><?= e($bo['start_date']) ?> &rarr; <?= e($bo['end_date']) ?></td>
              <td><?= e($bo['reason']) ?></td>
              <td>
                <form method="post" action="/admin?module=rates" style="display:inline;">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete_blackout"><input type="hidden" name="id" value="<?= (int)$bo['id'] ?>">
                  <button class="btn btn-sm btn-danger" type="submit">&times;</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
