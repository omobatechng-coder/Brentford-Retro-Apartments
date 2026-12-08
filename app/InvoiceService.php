<?php
declare(strict_types=1);

class InvoiceService
{
    public static function issueForReservation(
        int $reservationId,
        string $docType = 'invoice',
        ?int $paymentId = null,
        ?int $adminId = null
    ): ?array {
        $res = ReservationEngine::getById($reservationId);
        if (!$res) {
            return null;
        }
        $prefix = $docType === 'receipt' ? 'RCP' : 'INV';
        $year   = date('Y');
        $seq    = (int)Database::fetchColumn(
            'SELECT COUNT(*) FROM invoices WHERE document_type = ? AND YEAR(created_at) = ?',
            [$docType, $year],
            0
        ) + 1;
        do {
            $number = sprintf('%s-%s-%04d', $prefix, $year, $seq);
            $exists = Database::fetchColumn('SELECT id FROM invoices WHERE invoice_number = ?', [$number]);
            $seq++;
        } while ($exists);

        $id = Database::insert('invoices', [
            'invoice_number' => $number,
            'reservation_id' => $reservationId,
            'document_type'  => $docType,
            'payment_id'     => $paymentId,
            'subtotal'       => $res['subtotal'],
            'discounts'      => $res['discount_amount'],
            'extras'         => $res['extra_charges'],
            'tax'            => $res['tax_amount'],
            'total_amount'   => $res['total_amount'],
            'amount_paid'    => $res['amount_paid'],
            'balance_due'    => $res['balance_due'],
            'issued_by'      => $adminId,
            'issued_at'      => date('Y-m-d H:i:s'),
        ]);
        Logger::activity('invoice_issued', 'invoice', $id, "Issued {$docType} {$number} for {$res['booking_ref']}", $adminId);
        return self::getById($id);
    }

    public static function getById(int $id): ?array
    {
        return Database::fetch(
            'SELECT i.*, r.booking_ref, r.check_in_date, r.check_out_date, r.nights, r.adults, r.children,
                    r.nightly_rate, r.status AS booking_status, r.payment_status,
                    g.full_name AS guest_name, g.phone AS guest_phone, g.email AS guest_email,
                    rc.name AS category_name, pr.room_number,
                    p.payment_ref, p.gateway AS payment_gateway, p.amount AS payment_amount, p.paid_at AS payment_date
             FROM invoices i
             JOIN reservations r ON r.id = i.reservation_id
             JOIN guests g ON g.id = r.guest_id
             JOIN room_categories rc ON rc.id = r.room_category_id
             LEFT JOIN physical_rooms pr ON pr.id = r.physical_room_id
             LEFT JOIN payments p ON p.id = i.payment_id
             WHERE i.id = ?',
            [$id]
        );
    }

    public static function renderPrintableHtml(array $doc): string
    {
        $hotelName = Settings::get('hotel_name', 'Brentford Retro Apartments');
        $address   = Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria');
        $phone     = Settings::get('phone_display', '0905 555 0267');
        $whatsapp  = Settings::get('whatsapp_display', '0812 101 6655');
        $bankName  = Settings::get('bank_name');
        $bankAcc   = Settings::get('bank_account_number');
        $bankHolder = Settings::get('bank_account_name', $hotelName);
        $isReceipt = $doc['document_type'] === 'receipt';
        $title     = $isReceipt ? 'OFFICIAL PAYMENT RECEIPT' : 'PRO-FORMA / TAX INVOICE';

        ob_start();
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= e($doc['invoice_number']) ?> — <?= e($hotelName) ?></title>
<style>
  body{font-family:Georgia,'Times New Roman',serif;color:#2B2320;background:#FBF7EE;margin:0;padding:24px;}
  .sheet{max-width:820px;margin:0 auto;background:#fff;border:1px solid #E5DCC8;padding:42px 46px;box-shadow:0 12px 32px rgba(43,35,32,.08);}
  .top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #C9A227;padding-bottom:20px;margin-bottom:26px;}
  .brand h1{margin:0;font-size:24px;color:#2B2320;letter-spacing:.02em;}
  .brand p{margin:4px 0 0;font-family:system-ui,sans-serif;font-size:12.5px;color:#6E6257;line-height:1.5;}
  .doc-meta{text-align:right;font-family:system-ui,sans-serif;}
  .doc-badge{display:inline-block;background:<?= $isReceipt ? '#1E6B45' : '#8A151B' ?>;color:#fff;padding:5px 12px;border-radius:4px;font-size:11px;letter-spacing:.14em;font-weight:600;}
  .doc-num{font-size:20px;font-weight:700;margin:8px 0 2px;color:#2B2320;}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:26px;font-family:system-ui,sans-serif;font-size:13px;}
  .box{background:#FBF7EE;border:1px solid #EAE2D2;padding:14px 16px;border-radius:6px;}
  .box h4{margin:0 0 8px;font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:#8A151B;}
  table{width:100%;border-collapse:collapse;font-family:system-ui,sans-serif;font-size:13.5px;margin-bottom:20px;}
  th{background:#2B2320;color:#F6F0E4;text-align:left;padding:10px 12px;font-size:11.5px;letter-spacing:.08em;text-transform:uppercase;}
  td{padding:11px 12px;border-bottom:1px solid #EAE2D2;}
  .num{text-align:right;}
  .totals{width:320px;margin-left:auto;font-family:system-ui,sans-serif;font-size:13.5px;}
  .totals tr td{padding:7px 10px;border-bottom:1px solid #EFE8DA;}
  .totals tr.grand td{font-weight:700;font-size:16px;border-top:2px solid #2B2320;border-bottom:none;color:#8A151B;}
  .foot{margin-top:28px;padding-top:16px;border-top:1px solid #E5DCC8;font-family:system-ui,sans-serif;font-size:12px;color:#6E6257;display:flex;justify-content:space-between;align-items:center;}
  .print-actions{max-width:820px;margin:0 auto 16px;display:flex;justify-content:flex-end;gap:10px;}
  .print-btn{background:#8A151B;color:#fff;border:none;padding:10px 18px;border-radius:6px;cursor:pointer;font-size:13px;text-decoration:none;font-family:system-ui,sans-serif;}
  .print-btn.sec{background:#2B2320;}
  @media print{body{background:#fff;padding:0;}.sheet{box-shadow:none;border:none;}.print-actions{display:none;}}
</style>
</head>
<body>
<div class="print-actions">
  <button class="print-btn" onclick="window.print()">Print / Save as PDF</button>
  <a class="print-btn sec" href="/admin?module=invoices">Back to Invoices</a>
</div>
<div class="sheet">
  <div class="top">
    <div class="brand">
      <h1><?= e($hotelName) ?></h1>
      <p><?= e($address) ?><br>Tel: <?= e($phone) ?> &nbsp;|&nbsp; WhatsApp: <?= e($whatsapp) ?></p>
    </div>
    <div class="doc-meta">
      <span class="doc-badge"><?= e($title) ?></span>
      <div class="doc-num"><?= e($doc['invoice_number']) ?></div>
      <div style="font-size:12px;color:#6E6257;">Issued: <?= e(date('d M Y, H:i', strtotime($doc['issued_at']))) ?></div>
      <div style="font-size:12px;color:#6E6257;">Booking Ref: <strong><?= e($doc['booking_ref']) ?></strong></div>
    </div>
  </div>

  <div class="grid">
    <div class="box">
      <h4>Billed To</h4>
      <strong><?= e($doc['guest_name']) ?></strong><br>
      Phone: <?= e($doc['guest_phone']) ?><br>
      <?php if (!empty($doc['guest_email'])): ?>Email: <?= e($doc['guest_email']) ?><br><?php endif; ?>
    </div>
    <div class="box">
      <h4>Stay Details</h4>
      Suite: <strong><?= e($doc['category_name']) ?></strong> <?= !empty($doc['room_number']) ? '(Room ' . e($doc['room_number']) . ')' : '' ?><br>
      Check-in: <?= e(format_date_human($doc['check_in_date'])) ?> (<?= e(Settings::get('checkin_time', '1:00 PM')) ?>)<br>
      Check-out: <?= e(format_date_human($doc['check_out_date'])) ?> (<?= e(Settings::get('checkout_time', '12:00 PM')) ?>)<br>
      Duration: <?= (int)$doc['nights'] ?> night(s) · <?= (int)$doc['adults'] + (int)$doc['children'] ?> guest(s)
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Description</th>
        <th class="num">Qty / Nights</th>
        <th class="num">Unit Rate</th>
        <th class="num">Amount</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td><?= e($doc['category_name']) ?> Accommodation (<?= e($doc['check_in_date']) ?> to <?= e($doc['check_out_date']) ?>)</td>
        <td class="num"><?= (int)$doc['nights'] ?></td>
        <td class="num"><?= e(money($doc['nightly_rate'], true)) ?></td>
        <td class="num"><?= e(money($doc['subtotal'], true)) ?></td>
      </tr>
      <?php if ((float)$doc['extras'] > 0): ?>
      <tr>
        <td>Additional Charges (Extra Guests / Breakfast / Late Check-out)</td>
        <td class="num">1</td>
        <td class="num"><?= e(money($doc['extras'], true)) ?></td>
        <td class="num"><?= e(money($doc['extras'], true)) ?></td>
      </tr>
      <?php endif; ?>
      <?php if ((float)$doc['discounts'] > 0): ?>
      <tr>
        <td>Promotional / Stay Discount</td>
        <td class="num">—</td>
        <td class="num">—</td>
        <td class="num">-<?= e(money($doc['discounts'], true)) ?></td>
      </tr>
      <?php endif; ?>
      <?php if ((float)$doc['tax'] > 0): ?>
      <tr>
        <td>Applicable Taxes</td>
        <td class="num">—</td>
        <td class="num">—</td>
        <td class="num"><?= e(money($doc['tax'], true)) ?></td>
      </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <table class="totals">
    <tr><td>Total Stay Charges</td><td class="num"><?= e(money($doc['total_amount'], true)) ?></td></tr>
    <tr><td>Verified Payments Received</td><td class="num" style="color:#1E6B45;"><?= e(money($doc['amount_paid'], true)) ?></td></tr>
    <tr class="grand"><td>Outstanding Balance</td><td class="num"><?= e(money($doc['balance_due'], true)) ?></td></tr>
  </table>

  <?php if ($isReceipt && !empty($doc['payment_ref'])): ?>
  <div class="box" style="margin-top:20px;">
    <h4>Payment Verification Record</h4>
    Receipt for verified payment <strong><?= e($doc['payment_ref']) ?></strong> of <strong><?= e(money($doc['payment_amount'], true)) ?></strong>
    via <?= e(human_status((string)$doc['payment_gateway'])) ?> on <?= e(date('d M Y, H:i', strtotime($doc['payment_date']))) ?>.
  </div>
  <?php elseif ($bankName !== '' && $bankAcc !== ''): ?>
  <div class="box" style="margin-top:20px;">
    <h4>Bank Transfer Instructions</h4>
    Bank: <strong><?= e($bankName) ?></strong> &nbsp;|&nbsp; Account Name: <strong><?= e($bankHolder) ?></strong> &nbsp;|&nbsp; Account No: <strong><?= e($bankAcc) ?></strong><br>
    Please use Booking Reference <strong><?= e($doc['booking_ref']) ?></strong> as transfer narration and share proof via WhatsApp (<?= e($whatsapp) ?>).
  </div>
  <?php endif; ?>

  <div class="foot">
    <span>Thank you for choosing <?= e($hotelName) ?> — Vintage Elegance, Modern Comfort.</span>
    <span>Status: <strong><?= e(human_status((string)$doc['payment_status'])) ?></strong></span>
  </div>
</div>
</body>
</html>
        <?php
        return (string)ob_get_clean();
    }
}
