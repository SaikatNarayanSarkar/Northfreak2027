<?php
require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Dashboard';

// Stats
$totalBookings   = (int)$pdo->query("SELECT COUNT(*) FROM enquiries WHERE status='confirmed'")->fetchColumn();
$pendingEnquires = (int)$pdo->query("SELECT COUNT(*) FROM enquiries WHERE status='pending'")->fetchColumn();

// Calendar navigation
$now   = new DateTime('first day of this month');
$month = isset($_GET['m']) ? (int)$_GET['m'] : (int)$now->format('n');
$year  = isset($_GET['y']) ? (int)$_GET['y'] : (int)$now->format('Y');
if ($month < 1)   { $month = 12; $year--; }
if ($month > 12)  { $month = 1;  $year++; }
$first        = new DateTime("$year-$month-01");
$daysInMonth  = (int)$first->format('t');
$startStr     = $first->format('Y-m-d');
$endExclusive = (clone $first)->modify('+1 month')->format('Y-m-d');

$prevM = $month - 1; $prevY = $year;
if ($prevM < 1) { $prevM = 12; $prevY--; }
$nextM = $month + 1; $nextY = $year;
if ($nextM > 12) { $nextM = 1; $nextY++; }

// Active rooms — columns of the flipped Gantt
$rooms = $pdo->query("SELECT * FROM rooms WHERE is_active=1 ORDER BY room_number")->fetchAll();
$nRooms = count($rooms);

// Confirmed bookings overlapping this month, with room assignments
$stmt = $pdo->prepare("
    SELECT e.id, e.booking_code, e.name, e.email, e.phone, e.guests, e.rooms_needed, e.plan,
           e.check_in, e.check_out, e.message,
           p.title AS package_title,
           br.room_id
    FROM enquiries e
    JOIN booking_rooms br ON br.enquiry_id = e.id
    LEFT JOIN packages p  ON p.id = e.package_id
    WHERE e.status='confirmed'
      AND e.check_in  < ?
      AND e.check_out > ?");
$stmt->execute([$endExclusive, $startStr]);
$rows = $stmt->fetchAll();

// Build a lookup: cellMap[room_id][day-of-month] = booking data
$cellMap = [];
$enquiryDetails = []; // for popover — indexed by enquiry id
$bookedNights = 0;
foreach ($rows as $b) {
    $rid = (int)$b['room_id'];
    $eid = (int)$b['id'];
    $enquiryDetails[$eid] = $b;

    $bStart = strtotime($b['check_in']);
    $bEnd   = strtotime($b['check_out']); // exclusive
    $mStart = strtotime($startStr);
    $mEnd   = strtotime($endExclusive);
    $iterStart = max($bStart, $mStart);
    $iterEnd   = min($bEnd,   $mEnd);
    for ($t = $iterStart; $t < $iterEnd; $t += 86400) {
        $d = (int)date('j', $t);
        $cellMap[$rid][$d] = $eid;
        $bookedNights++;
    }
}

$totalRoomNights = $nRooms * $daysInMonth;
$occupancyPct = $totalRoomNights > 0 ? round(($bookedNights / $totalRoomNights) * 100) : 0;

// Recent enquiries
$recent = $pdo->query("
    SELECT e.id, e.booking_code, e.name, e.email, e.status, e.check_in, e.check_out, e.plan,
           p.title AS package_title,
           (SELECT GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ', ')
              FROM booking_rooms br JOIN rooms r ON r.id = br.room_id
              WHERE br.enquiry_id = e.id) AS assigned_rooms
    FROM enquiries e
    LEFT JOIN packages p ON p.id = e.package_id
    ORDER BY e.created_at DESC LIMIT 5")->fetchAll();

include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Stats -->
<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
  <?php
  $cards = [
    ['label'=>'Confirmed Bookings','value'=>$totalBookings,'icon'=>'fa-calendar-check','tone'=>'bg-forest-900 text-mist','sub'=>'All-time'],
    ['label'=>'Pending Enquiries','value'=>$pendingEnquires,'icon'=>'fa-inbox','tone'=>'bg-mist border border-earth-100','sub'=>'Awaiting reply'],
    ['label'=>'Occupancy — '.$first->format('M'),'value'=>$occupancyPct.'%','icon'=>'fa-bed','tone'=>'bg-mist border border-earth-100','sub'=>$bookedNights.' / '.$totalRoomNights.' room-nights'],
    ['label'=>'Active Rooms','value'=>$nRooms,'icon'=>'fa-key','tone'=>'bg-mist border border-earth-100','sub'=>'Live inventory'],
  ];
  foreach ($cards as $c):
  ?>
  <div class="rounded-2xl p-6 <?= $c['tone'] ?>">
    <div class="flex items-center justify-between">
      <div class="text-xs uppercase tracking-widest opacity-70"><?= e($c['label']) ?></div>
      <span class="w-9 h-9 rounded-full <?= str_contains($c['tone'],'forest-900')?'bg-mist/10 text-gold-500':'bg-forest-900/5 text-forest-700' ?> flex items-center justify-center"><i class="fa-solid <?= $c['icon'] ?>"></i></span>
    </div>
    <div class="font-serif text-4xl mt-4"><?= $c['value'] ?></div>
    <div class="text-xs mt-1 opacity-70"><?= e($c['sub']) ?></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Flipped Gantt: dates as rows, rooms as columns -->
<div class="mt-10 bg-mist border border-earth-100 rounded-2xl p-6">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
      <h2 class="font-serif text-2xl text-forest-900">Room Availability</h2>
      <p class="text-xs text-earth-500 mt-1">Dates flow top → bottom. Rooms are the columns. Hover a booked cell for guest details.</p>
    </div>
    <div class="flex items-center gap-2">
      <a href="?m=<?= $prevM ?>&y=<?= $prevY ?>" class="w-9 h-9 rounded-full border border-earth-100 flex items-center justify-center text-forest-700 hover:bg-forest-900 hover:text-mist transition"><i class="fa-solid fa-chevron-left text-xs"></i></a>
      <div class="px-4 py-2 rounded-full bg-forest-900 text-mist text-sm font-medium min-w-[160px] text-center">
        <?= $first->format('F Y') ?>
      </div>
      <a href="?m=<?= $nextM ?>&y=<?= $nextY ?>" class="w-9 h-9 rounded-full border border-earth-100 flex items-center justify-center text-forest-700 hover:bg-forest-900 hover:text-mist transition"><i class="fa-solid fa-chevron-right text-xs"></i></a>
      <a href="?m=<?= date('n') ?>&y=<?= date('Y') ?>" class="ml-2 px-3 py-2 text-xs text-forest-700 hover:text-forest-900">Today</a>
    </div>
  </div>

  <?php if ($nRooms === 0): ?>
    <div class="py-14 text-center text-earth-500">
      <i class="fa-solid fa-bed text-3xl text-earth-300 block mb-3"></i>
      No active rooms yet. <a href="<?= SITE_URL ?>/admin/rooms.php" class="text-forest-700 hover:underline">Add rooms →</a>
    </div>
  <?php else: ?>
    <div class="overflow-x-auto">
      <div class="gantt-flipped" style="grid-template-columns: 100px repeat(<?= $nRooms ?>, minmax(120px, 1fr));">
        <!-- Corner + room headers -->
        <div class="gf-corner">Date</div>
        <?php foreach ($rooms as $room): ?>
          <div class="gf-room-header">
            <div class="font-serif text-forest-900"><?= e($room['room_number']) ?></div>
            <div class="text-[11px] text-earth-500 truncate mt-0.5"><?= e($room['name']) ?></div>
            <div class="text-[10px] text-earth-500 mt-0.5"><i class="fa-solid fa-users text-[9px] mr-0.5"></i><?= (int)$room['capacity'] ?></div>
          </div>
        <?php endforeach; ?>

        <?php
        $todayStr = date('Y-n-j');
        for ($d = 1; $d <= $daysInMonth; $d++):
          $isToday   = ("$year-$month-$d" === $todayStr);
          $dow       = date('D', mktime(0, 0, 0, $month, $d, $year));
          $isWeekend = in_array($dow, ['Sat','Sun'], true);
        ?>
          <div class="gf-date-cell <?= $isToday?'is-today':'' ?> <?= $isWeekend?'is-weekend':'' ?>">
            <span class="gf-date-num"><?= $d ?></span>
            <span class="gf-date-dow"><?= substr($dow, 0, 3) ?></span>
          </div>
          <?php foreach ($rooms as $room):
            $rid = (int)$room['id'];
            $eid = $cellMap[$rid][$d] ?? null;
            $cellCls = 'gf-cell';
            if ($isToday)   $cellCls .= ' is-today';
            if ($isWeekend) $cellCls .= ' is-weekend';
            if ($eid)       $cellCls .= ' is-booked';
          ?>
            <?php if ($eid && isset($enquiryDetails[$eid])):
              $b = $enquiryDetails[$eid];
              $nights = max(1, (int)round((strtotime($b['check_out']) - strtotime($b['check_in']))/86400));
              $tooltipText = ($b['booking_code'] ?: '#'.$eid) . ' — ' . $b['name']
                           . "\nStay: " . date('M j', strtotime($b['check_in'])) . ' → ' . date('M j', strtotime($b['check_out'])) . ' (' . $nights . 'n)'
                           . "\nGuests: " . (int)$b['guests']
                           . "\nPlan: " . plan_label($b['plan'])
                           . "\nPhone: " . $b['phone'];
            ?>
              <a class="<?= $cellCls ?>" href="<?= SITE_URL ?>/admin/confirm-booking.php?id=<?= $eid ?>"
                 title="<?= e($tooltipText) ?>">
                <span class="gf-code"><?= e($b['booking_code'] ?: 'HN-'.str_pad((string)$eid, 4, '0', STR_PAD_LEFT)) ?></span>
                <div class="gf-popover">
                  <div class="gf-pop-code"><?= e($b['booking_code'] ?: '#'.$eid) ?></div>
                  <div class="gf-pop-name"><?= e($b['name']) ?></div>
                  <div class="gf-pop-row"><i class="fa-solid fa-envelope"></i><?= e($b['email']) ?></div>
                  <div class="gf-pop-row"><i class="fa-solid fa-phone"></i><?= e($b['phone']) ?></div>
                  <div class="gf-pop-row"><i class="fa-solid fa-calendar-days"></i><?= date('M j', strtotime($b['check_in'])) ?> → <?= date('M j', strtotime($b['check_out'])) ?> (<?= $nights ?>n)</div>
                  <div class="gf-pop-row"><i class="fa-solid fa-users"></i><?= (int)$b['guests'] ?> guests · <?= (int)$b['rooms_needed'] ?> rooms wanted</div>
                  <div class="gf-pop-row"><i class="fa-solid <?= plan_icon($b['plan']) ?>"></i><?= e(plan_label($b['plan'])) ?></div>
                  <?php if (!empty($b['package_title'])): ?>
                    <div class="gf-pop-row"><i class="fa-solid fa-map-location-dot"></i><?= e($b['package_title']) ?></div>
                  <?php endif; ?>
                </div>
              </a>
            <?php else: ?>
              <div class="<?= $cellCls ?>"></div>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endfor; ?>
      </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-5 text-xs text-earth-500">
      <span class="inline-flex items-center gap-2"><span class="w-4 h-4 rounded bg-forest-500"></span>Booked (hover for guest details, click to edit)</span>
      <span class="inline-flex items-center gap-2"><span class="w-4 h-4 rounded bg-mist border-2 border-gold-500"></span>Today</span>
      <span class="inline-flex items-center gap-2"><span class="w-4 h-4 rounded bg-earth-100/60"></span>Weekend</span>
    </div>
  <?php endif; ?>
</div>

<!-- Recent enquiries -->
<div class="mt-10 bg-mist border border-earth-100 rounded-2xl">
  <div class="flex items-center justify-between p-6 border-b border-earth-100">
    <h2 class="font-serif text-xl text-forest-900">Recent Enquiries</h2>
    <a href="<?= SITE_URL ?>/admin/enquiries.php" class="text-sm text-forest-700 hover:text-forest-900">View all <i class="fa-solid fa-arrow-right text-xs ml-1"></i></a>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="text-left text-xs uppercase tracking-widest text-earth-500 bg-earth-100/40">
        <tr>
          <th class="px-6 py-3">Booking / Guest</th>
          <th class="px-6 py-3">Package</th>
          <th class="px-6 py-3">Stay</th>
          <th class="px-6 py-3">Rooms</th>
          <th class="px-6 py-3">Plan</th>
          <th class="px-6 py-3">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($recent)): ?>
          <tr><td colspan="6" class="px-6 py-8 text-center text-earth-500">No enquiries yet.</td></tr>
        <?php else: foreach ($recent as $r): ?>
          <tr class="border-t border-earth-100">
            <td class="px-6 py-4">
              <?php if (!empty($r['booking_code'])): ?>
                <div class="font-mono text-[11px] text-gold-600"><?= e($r['booking_code']) ?></div>
              <?php endif; ?>
              <div class="font-medium text-forest-900"><?= e($r['name']) ?></div>
              <div class="text-xs text-earth-500"><?= e($r['email']) ?></div>
            </td>
            <td class="px-6 py-4 text-ink/70"><?= e($r['package_title'] ?? 'Rishop Homestay') ?></td>
            <td class="px-6 py-4 text-ink/70 text-xs">
              <?php if ($r['check_in'] && $r['check_out']): ?>
                <?= date('M j', strtotime($r['check_in'])) ?> → <?= date('M j', strtotime($r['check_out'])) ?>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td class="px-6 py-4 text-ink/70 text-xs"><?= $r['assigned_rooms'] ? e($r['assigned_rooms']) : '<span class="text-earth-500">—</span>' ?></td>
            <td class="px-6 py-4 text-ink/70 text-xs"><?= e(plan_label($r['plan'])) ?></td>
            <td class="px-6 py-4">
              <?php $s = $r['status']; $tone = $s==='confirmed'?'bg-forest-100 text-forest-700':($s==='cancelled'?'bg-red-100 text-red-700':'bg-earth-100 text-earth-700'); ?>
              <span class="text-xs px-2.5 py-1 rounded-full <?= $tone ?> capitalize"><?= e($s) ?></span>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
