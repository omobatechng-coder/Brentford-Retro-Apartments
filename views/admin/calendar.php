<div class="card">
  <div class="card-head">
    <h2>Room Availability &amp; Booking Tape Chart (14 Days from <?= e(format_date_human($startDate)) ?>)</h2>
    <form method="get" action="/admin" style="display:flex;gap:.5rem;align-items:center;">
      <input type="hidden" name="module" value="calendar">
      <input type="date" name="start" value="<?= e($startDate) ?>" style="padding:.4rem .6rem;border:1px solid var(--line);border-radius:6px;">
      <button class="btn btn-sm btn-dark" type="submit">Jump to Date</button>
    </form>
  </div>

  <div style="display:flex;gap:1rem;font-size:.78rem;margin-bottom:.9rem;flex-wrap:wrap;">
    <span><span class="badge badge-success">Free</span> Available</span>
    <span><span class="badge badge-danger">Booked</span> Reserved (Pending/Confirmed)</span>
    <span><span class="badge badge-info">In-House</span> Checked In</span>
    <span><span class="badge badge-neutral">Maint</span> Maintenance / Out of Service</span>
  </div>

  <div class="table-wrap">
    <table class="cal-table">
      <thead>
        <tr>
          <th class="room-col">Physical Room</th>
          <?php foreach ($days as $d): ?>
            <th><?= e(date('D', strtotime($d))) ?><br><?= e(date('d M', strtotime($d))) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rooms as $rm): ?>
          <tr>
            <td class="room-col">Room <?= e($rm['room_number']) ?><br><small style="font-weight:400;color:var(--muted);"><?= e($rm['category_name']) ?></small></td>
            <?php foreach ($days as $d):
              $cellRes = null;
              foreach ($bookings as $b) {
                  if ((int)$b['physical_room_id'] === (int)$rm['id'] && $b['check_in_date'] <= $d && $b['check_out_date'] > $d) {
                      $cellRes = $b;
                      break;
                  }
              }
              if ($cellRes):
                $cls = $cellRes['status'] === 'checked_in' ? 'cal-cell-in' : 'cal-cell-booked';
            ?>
                <td class="<?= $cls ?>">
                  <a href="/admin?module=reservations&view_id=<?= (int)$cellRes['id'] ?>" title="<?= e($cellRes['guest_name'] . ' — ' . $cellRes['booking_ref']) ?>" style="color:inherit;">
                    <?= e(substr($cellRes['guest_name'], 0, 8)) ?>
                  </a>
                </td>
              <?php elseif (in_array($rm['status'], ['maintenance', 'out_of_service'], true)): ?>
                <td class="cal-cell-maint">Maint</td>
              <?php else: ?>
                <td class="cal-cell-free">✓</td>
              <?php endif; ?>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
