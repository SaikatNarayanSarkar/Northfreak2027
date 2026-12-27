<?php
require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Enquiries';

$filter = $_GET['status'] ?? 'all';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$staySort = $_GET['stay_sort'] ?? '';
$staySort = in_array($staySort, ['asc', 'desc'], true) ? $staySort : '';
$conditions = [];
$args   = [];
if (in_array($filter, ['pending','confirmed','cancelled'], true)) {
    $conditions[] = 'e.status = ?';
    $args[] = $filter;
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $conditions[] = "(e.booking_code LIKE ?
                      OR e.name LIKE ?
                      OR e.email LIKE ?
                      OR e.phone LIKE ?
                      OR e.message LIKE ?
                      OR DATE_FORMAT(e.created_at, '%b %e %l:%i %p') LIKE ?
                      OR p.title LIKE ?
                      OR COALESCE(NULLIF(p.title, ''), 'Rishop Homestay') LIKE ?
                      OR e.check_in LIKE ?
                      OR e.check_out LIKE ?
                      OR DATE_FORMAT(e.check_in, '%b %e') LIKE ?
                      OR DATE_FORMAT(e.check_out, '%b %e, %Y') LIKE ?)";
    array_push($args, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like);
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$orderBy = $staySort !== ''
    ? "e.check_in $staySort, e.created_at DESC"
    : 'e.created_at DESC';
$stmt = $pdo->prepare("SELECT e.*, p.title AS package_title, p.slug AS package_slug,
                              (SELECT GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ', ')
                                 FROM booking_rooms br JOIN rooms r ON r.id = br.room_id
                                 WHERE br.enquiry_id = e.id) AS assigned_rooms
                       FROM enquiries e
                       LEFT JOIN packages p ON p.id = e.package_id
                       $where
                       ORDER BY $orderBy");
$stmt->execute($args);
$rows = $stmt->fetchAll();

// Counts
$counts = $pdo->query("SELECT status, COUNT(*) c FROM enquiries GROUP BY status")->fetchAll();
$countMap = ['all'=>0,'pending'=>0,'confirmed'=>0,'cancelled'=>0];
foreach ($counts as $c) { $countMap[$c['status']] = (int)$c['c']; $countMap['all'] += (int)$c['c']; }

include __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($_GET['confirmed'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-forest-100 text-forest-900 text-sm transition-opacity">
    <i class="fa-solid fa-circle-check mr-2"></i>Enquiry confirmed. It's now on the bookings calendar.
  </div>
<?php endif; ?>
<?php if (!empty($_GET['created'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-forest-100 text-forest-900 text-sm transition-opacity">
    <i class="fa-solid fa-circle-check mr-2"></i>Guest added successfully.
  </div>
<?php endif; ?>
<?php if (!empty($_GET['deleted'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-forest-100 text-forest-900 text-sm transition-opacity">
    <i class="fa-solid fa-circle-check mr-2"></i>Enquiry permanently deleted.
  </div>
<?php elseif (!empty($_GET['delete_error'])): ?>
  <div class="mb-6 p-4 rounded-xl bg-red-100 text-red-700 text-sm">
    <i class="fa-solid fa-circle-exclamation mr-2"></i>The enquiry could not be found; nothing was deleted.
  </div>
<?php endif; ?>

<div class="bg-mist border border-earth-100 rounded-2xl">
  <div class="p-5 border-b border-earth-100 flex flex-wrap items-center gap-3">
    <?php foreach (['all'=>'All','pending'=>'Pending','confirmed'=>'Confirmed','cancelled'=>'Cancelled'] as $k=>$v): ?>
      <a href="?<?= e(http_build_query(['status' => $k, 'q' => $search, 'stay_sort' => $staySort])) ?>" class="px-4 py-2 rounded-full text-sm border <?= $filter===$k?'bg-forest-900 text-mist border-forest-900':'border-earth-100 text-forest-700 hover:bg-earth-100/50' ?>">
        <?= $v ?> <span class="text-xs opacity-70">(<?= $countMap[$k] ?? 0 ?>)</span>
      </a>
    <?php endforeach; ?>
    <form method="get" class="flex flex-wrap items-center gap-2">
      <input type="hidden" name="status" value="<?= e($filter) ?>">
      <?php if ($staySort !== ''): ?>
        <input type="hidden" name="stay_sort" value="<?= e($staySort) ?>">
      <?php endif; ?>
      <label class="sr-only" for="enquiry-search">Search bookings</label>
      <input id="enquiry-search" type="search" name="q" value="<?= e($search) ?>"
             placeholder="Booking, guest, package, stay dates"
             class="w-56 max-w-full px-4 py-2 rounded-full border border-earth-100 text-sm text-forest-900 focus:outline-none focus:ring-2 focus:ring-forest-500">
      <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-forest-900 text-forest-900 text-sm hover:bg-forest-900 hover:text-mist transition">
        <i class="fa-solid fa-magnifying-glass text-xs"></i>Search
      </button>
    </form>
    <a href="<?= SITE_URL ?>/admin/enquiry-form.php" class="ml-auto inline-flex items-center gap-2 px-4 py-2 rounded-full bg-forest-900 text-mist text-sm hover:bg-forest-700 transition">
      <i class="fa-solid fa-plus text-xs"></i>Add New Guest
    </a>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="text-left text-xs uppercase tracking-widest text-earth-500 bg-earth-100/40">
        <tr>
          <th class="px-6 py-3">Booking / Guest</th>
          <th class="px-6 py-3">Package</th>
          <th class="px-6 py-3">
            <a href="?<?= e(http_build_query([
                'status' => $filter,
                'q' => $search,
                'stay_sort' => $staySort === 'asc' ? 'desc' : 'asc',
            ])) ?>" class="inline-flex items-center gap-2 hover:text-forest-900"
               aria-label="Sort by stay dates <?= $staySort === 'asc' ? 'descending' : 'ascending' ?>">
              Stay Dates
              <i class="fa-solid <?= $staySort === 'desc' ? 'fa-arrow-down' : 'fa-arrow-up' ?>" aria-hidden="true"></i>
            </a>
          </th>
          <th class="px-6 py-3">Guests / Rooms</th>
          <th class="px-6 py-3">Plan</th>
          <th class="px-6 py-3">Allocated</th>
          <th class="px-6 py-3">Status</th>
          <th class="w-40 px-3 py-3 text-right">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="8" class="px-6 py-14 text-center text-earth-500">
            <i class="fa-solid fa-inbox text-3xl text-earth-300 block mb-3"></i>
            No enquiries in this view.
          </td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr class="border-t border-earth-100 hover:bg-mist/60">
            <td class="px-6 py-4 align-top">
              <?php if (!empty($r['booking_code'])): ?>
                <div class="font-mono text-xs text-gold-600 mb-1"><?= e($r['booking_code']) ?></div>
              <?php endif; ?>
              <div class="font-medium text-forest-900"><?= e($r['name']) ?></div>
              <div class="text-xs text-earth-500 mt-0.5"><i class="fa-solid fa-envelope mr-1"></i><?= e($r['email']) ?></div>
              <div class="text-xs text-earth-500"><i class="fa-solid fa-phone mr-1"></i><?= e($r['phone']) ?></div>
              <div class="text-[10px] text-earth-300 mt-1"><?= date('M j g:i a', strtotime($r['created_at'])) ?></div>
              <?php if (!empty($r['message'])): ?>
                <div class="mt-2 text-xs text-ink/60 max-w-xs line-clamp-2 italic">"<?= e($r['message']) ?>"</div>
              <?php endif; ?>
            </td>
            <td class="px-6 py-4 align-top">
              <?php if ($r['package_title']): ?>
                <a href="<?= SITE_URL ?>/package-detail.php?slug=<?= e($r['package_slug']) ?>" target="_blank" class="text-forest-700 hover:underline"><?= e($r['package_title']) ?></a>
              <?php else: ?>
                <span class="text-earth-500 italic">Rishop Homestay</span>
              <?php endif; ?>
            </td>
            <td class="px-6 py-4 align-top text-ink/70">
              <?php if ($r['check_in'] && $r['check_out']): ?>
                <div><?= date('M j', strtotime($r['check_in'])) ?> → <?= date('M j, Y', strtotime($r['check_out'])) ?></div>
                <?php $nights = max(1, (int)round((strtotime($r['check_out']) - strtotime($r['check_in']))/86400)); ?>
                <div class="text-[11px] text-earth-500 mt-0.5"><?= $nights ?> night<?= $nights===1?'':'s' ?></div>
              <?php else: ?>
                <span class="text-earth-500">—</span>
              <?php endif; ?>
            </td>
            <td class="px-6 py-4 align-top text-ink/70">
              <div><i class="fa-solid fa-users text-xs text-earth-500 mr-1"></i><?= (int)$r['guests'] ?></div>
              <div class="text-xs mt-0.5"><i class="fa-solid fa-door-open text-earth-500 mr-1"></i><?= (int)$r['rooms_needed'] ?> asked</div>
            </td>
            <td class="px-6 py-4 align-top text-ink/70 text-xs">
              <?php if ($r['plan']): ?>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid <?= plan_icon($r['plan']) ?> text-forest-500"></i><?= e(plan_label($r['plan'])) ?></span>
              <?php else: ?>
                <span class="text-earth-500">—</span>
              <?php endif; ?>
            </td>
            <td class="px-6 py-4 align-top">
              <?php if ($r['assigned_rooms']): ?>
                <div class="flex flex-wrap gap-1">
                  <?php foreach (explode(', ', $r['assigned_rooms']) as $rn): ?>
                    <span class="inline-block text-[11px] font-medium px-2 py-0.5 rounded bg-forest-100 text-forest-700"><?= e($rn) ?></span>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <span class="text-earth-500 text-xs">—</span>
              <?php endif; ?>
            </td>
            <td class="px-6 py-4 align-top">
              <?php $s = $r['status']; $tone = $s==='confirmed'?'bg-forest-100 text-forest-700':($s==='cancelled'?'bg-red-100 text-red-700':'bg-earth-100 text-earth-700'); ?>
              <span class="text-xs px-2.5 py-1 rounded-full <?= $tone ?> capitalize"><?= e($s) ?></span>
            </td>
            <td class="w-40 px-3 py-4 align-top text-right">
              <?php if ($r['status'] === 'pending'): ?>
                <a href="<?= SITE_URL ?>/admin/confirm-booking.php?id=<?= (int)$r['id'] ?>"
                   class="flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 rounded-full bg-forest-900 text-center text-mist text-xs hover:bg-forest-700 transition">
                  <i class="fa-solid fa-check text-[10px]"></i><?= $r['package_title'] ? 'Confirm Booking' : 'Confirm & Assign Rooms' ?>
                </a>
                <form method="post" action="<?= SITE_URL ?>/admin/confirm-booking.php" class="mt-1">
                  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="action" value="cancel">
                  <button class="flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 rounded-full border border-earth-100 text-earth-700 text-xs hover:bg-red-50 hover:text-red-700 hover:border-red-200 transition">
                    <i class="fa-solid fa-xmark text-[10px]"></i>Cancel
                  </button>
                </form>
              <?php elseif ($r['status'] === 'confirmed'): ?>
                <button type="button"
                        class="download-booking-summary flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 mb-1 rounded-full bg-gold-500 text-forest-900 text-center text-xs hover:bg-gold-400 transition"
                        data-summary-url="<?= SITE_URL ?>/admin/confirm-booking.php?id=<?= (int)$r['id'] ?>"
                        data-filename="booking-summary-<?= e(preg_replace('/[^A-Za-z0-9_-]/', '-', $r['booking_code'] ?: (string)$r['id'])) ?>.pdf">
                  <i class="fa-solid fa-download text-[10px]"></i>Download
                </button>
                <a href="<?= SITE_URL ?>/admin/confirm-booking.php?id=<?= (int)$r['id'] ?>"
                   class="flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 rounded-full border border-forest-900 text-center text-forest-900 text-xs hover:bg-forest-900 hover:text-mist transition">
                  <i class="fa-solid fa-pen text-[10px]"></i>Edit Booking
                </a>
                <form method="post" action="<?= SITE_URL ?>/admin/confirm-booking.php" class="mt-1">
                  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="action" value="revert">
                  <button class="flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 rounded-full border border-earth-100 text-earth-700 text-xs hover:bg-earth-100/60 transition">
                    <i class="fa-solid fa-rotate-left text-[10px]"></i>Revert
                  </button>
                </form>
              <?php elseif ($r['status'] === 'cancelled'): ?>
                <form method="post" action="<?= SITE_URL ?>/admin/confirm-booking.php">
                  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="action" value="revert">
                  <button class="flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 rounded-full border border-earth-100 text-earth-700 text-xs hover:bg-earth-100/60 transition">
                    <i class="fa-solid fa-rotate-left text-[10px]"></i>Revert to Pending
                  </button>
                </form>
              <?php else: ?>
                <span class="text-xs text-earth-500">—</span>
              <?php endif; ?>
              <form method="post" action="<?= SITE_URL ?>/admin/enquiry-delete.php" class="mt-1"
                    onsubmit="return confirm('Permanently delete this enquiry? This cannot be undone.');">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="status" value="<?= e($filter) ?>">
                <button class="flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 rounded-full border border-red-200 text-red-700 text-xs hover:bg-red-50 transition">
                  <i class="fa-solid fa-trash text-[10px]"></i>Delete
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
  function loadHtml2Canvas(doc) {
    if (doc.defaultView.html2canvas) return Promise.resolve();
    return new Promise((resolve, reject) => {
      const script = doc.createElement('script');
      script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
      script.onload = resolve;
      script.onerror = () => reject(new Error('The image capture library could not be loaded.'));
      doc.head.appendChild(script);
    });
  }

  function loadJsPdf() {
    if (window.jspdf && window.jspdf.jsPDF) return Promise.resolve();
    return new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = 'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js';
      script.onload = resolve;
      script.onerror = () => reject(new Error('The PDF library could not be loaded.'));
      document.head.appendChild(script);
    });
  }

  document.querySelectorAll('.download-booking-summary').forEach(button => {
    button.addEventListener('click', async () => {
      let frame;
      let pdfUrl;
      button.disabled = true;
      try {
        const frameWidth = Math.max(320, document.documentElement.clientWidth);
        frame = document.createElement('iframe');
        frame.title = 'Booking summary image source';
        frame.setAttribute('aria-hidden', 'true');
        frame.style.cssText = 'position:fixed;left:0;top:0;width:' + frameWidth + 'px;height:' + Math.max(800, window.innerHeight) + 'px;opacity:0;pointer-events:none;z-index:-1;border:0;';

        const frameLoaded = new Promise((resolve, reject) => {
          frame.addEventListener('load', resolve, { once: true });
          frame.addEventListener('error', () => reject(new Error('The booking page could not be loaded.')), { once: true });
        });
        frame.src = button.dataset.summaryUrl;
        document.body.appendChild(frame);
        await frameLoaded;

        const doc = frame.contentDocument;
        if (!doc || !frame.contentWindow) {
          throw new Error('The booking page could not be accessed.');
        }
        if (doc.fonts && doc.fonts.ready) await doc.fonts.ready;

        const section = doc.evaluate(
          '/html/body/div[2]/div/div[3]/div[2]',
          doc,
          null,
          frame.contentWindow.XPathResult.FIRST_ORDERED_NODE_TYPE,
          null
        ).singleNodeValue;
        const summary = section && section.querySelector('#booking-summary-card')
          ? section.querySelector('#booking-summary-card')
          : doc.getElementById('booking-summary-card');
        if (!summary) {
          throw new Error('The booking summary section could not be found on the booking page.');
        }

        summary.scrollIntoView({ block: 'center' });
        await new Promise(resolve => frame.contentWindow.requestAnimationFrame(() => frame.contentWindow.requestAnimationFrame(resolve)));
        await loadHtml2Canvas(doc);
        await loadJsPdf();

        const canvas = await frame.contentWindow.html2canvas(summary, {
          scale: 2,
          useCORS: true,
          backgroundColor: '#faf7f2',
          logging: false
        });
        const pageWidth = 210;
        const pageHeight = pageWidth * canvas.height / canvas.width;
        const pdf = new window.jspdf.jsPDF({
          orientation: 'portrait',
          unit: 'mm',
          format: [pageWidth, pageHeight],
          compress: true
        });
        pdf.addImage(canvas, 'PNG', 0, 0, pageWidth, pageHeight, undefined, 'FAST');
        const pdfBlob = pdf.output('blob');
        if (!pdfBlob.size) {
          throw new Error('The booking summary PDF is empty.');
        }
        pdfUrl = URL.createObjectURL(pdfBlob);
        const link = document.createElement('a');
        link.href = pdfUrl;
        link.download = button.dataset.filename;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        link.remove();
      } catch (error) {
        console.error('Booking summary PDF download failed:', error);
        alert('Could not download the booking summary PDF. Please try again.');
      } finally {
        if (frame) frame.remove();
        if (pdfUrl) window.setTimeout(() => URL.revokeObjectURL(pdfUrl), 10000);
        button.disabled = false;
      }
    });
  });
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
