<?php
require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Enquiries';

$filter = $_GET['status'] ?? 'all';
$where  = '';
$args   = [];
if (in_array($filter, ['pending','confirmed','cancelled'], true)) {
    $where = 'WHERE e.status = ?';
    $args[] = $filter;
}

$stmt = $pdo->prepare("SELECT e.*, p.title AS package_title, p.slug AS package_slug,
                              (SELECT GROUP_CONCAT(r.room_number ORDER BY r.room_number SEPARATOR ', ')
                                 FROM booking_rooms br JOIN rooms r ON r.id = br.room_id
                                 WHERE br.enquiry_id = e.id) AS assigned_rooms,
                              (SELECT GROUP_CONCAT(CONCAT(r.room_number, ' — ', r.name) ORDER BY r.room_number SEPARATOR ' | ')
                                 FROM booking_rooms br JOIN rooms r ON r.id = br.room_id
                                 WHERE br.enquiry_id = e.id) AS assigned_room_details
                       FROM enquiries e
                       LEFT JOIN packages p ON p.id = e.package_id
                       $where
                       ORDER BY e.created_at DESC");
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
      <a href="?status=<?= $k ?>" class="px-4 py-2 rounded-full text-sm border <?= $filter===$k?'bg-forest-900 text-mist border-forest-900':'border-earth-100 text-forest-700 hover:bg-earth-100/50' ?>">
        <?= $v ?> <span class="text-xs opacity-70">(<?= $countMap[$k] ?? 0 ?>)</span>
      </a>
    <?php endforeach; ?>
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
          <th class="px-6 py-3">Stay Dates</th>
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
                        data-summary-id="booking-summary-<?= (int)$r['id'] ?>"
                        data-filename="booking-summary-<?= e(preg_replace('/[^A-Za-z0-9_-]/', '-', $r['booking_code'] ?: (string)$r['id'])) ?>.pdf">
                  <i class="fa-solid fa-download text-[10px]"></i>Download
                </button>
                <a href="<?= SITE_URL ?>/admin/confirm-booking.php?id=<?= (int)$r['id'] ?>"
                   class="flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 rounded-full border border-forest-900 text-center text-forest-900 text-xs hover:bg-forest-900 hover:text-mist transition">
                  <i class="fa-solid fa-pen text-[10px]"></i>Edit Booking
                </a>
                <?php
                  $summaryNights = ($r['check_in'] && $r['check_out'])
                    ? max(1, (int)round((strtotime($r['check_out']) - strtotime($r['check_in'])) / 86400))
                    : null;
                ?>
                <template id="booking-summary-<?= (int)$r['id'] ?>">
                  <div style="box-sizing:border-box;width:700px;padding:32px;border-radius:20px;background:#1f3a2b;color:#faf7f2;font-family:Inter,Arial,sans-serif;">
                    <div style="color:#d9b872;font-size:10px;letter-spacing:4px;text-transform:uppercase;">Booking Summary</div>
                    <div style="font-family:'Playfair Display',Georgia,serif;font-size:28px;margin-top:8px;color:#d9b872;">
                      <?= !empty($r['booking_code']) ? e($r['booking_code']) : '#' . (int)$r['id'] ?>
                    </div>
                    <div style="font-size:14px;color:rgba(250,247,242,.7);margin-top:4px;"><?= e($r['name']) ?></div>
                    <div style="margin-top:20px;padding-top:20px;border-top:1px solid rgba(250,247,242,.1);font-size:14px;">
                      <div style="display:flex;justify-content:space-between;margin-bottom:12px;"><span style="color:rgba(250,247,242,.6);">Check-in</span><span><?= $r['check_in'] ? date('M j, Y', strtotime($r['check_in'])) : '—' ?></span></div>
                      <div style="display:flex;justify-content:space-between;margin-bottom:12px;"><span style="color:rgba(250,247,242,.6);">Check-out</span><span><?= $r['check_out'] ? date('M j, Y', strtotime($r['check_out'])) : '—' ?></span></div>
                      <div style="display:flex;justify-content:space-between;margin-bottom:12px;"><span style="color:rgba(250,247,242,.6);">Nights</span><span><?= $summaryNights ?? '—' ?></span></div>
                      <div style="display:flex;justify-content:space-between;margin-bottom:12px;"><span style="color:rgba(250,247,242,.6);">Guests</span><span><?= (int)$r['guests'] ?></span></div>
                      <div style="display:flex;justify-content:space-between;margin-bottom:12px;"><span style="color:rgba(250,247,242,.6);">Rooms wanted</span><span><?= (int)$r['rooms_needed'] ?></span></div>
                      <div style="display:flex;justify-content:space-between;"><span style="color:rgba(250,247,242,.6);">Plan</span><span style="color:#d9b872;text-align:right;max-width:70%;"><?= e(plan_label($r['plan'])) ?></span></div>
                      <?php if (!empty($r['assigned_room_details'])): ?>
                        <div style="margin-top:16px;padding-top:12px;border-top:1px solid rgba(250,247,242,.1);">
                          <div style="color:rgba(250,247,242,.6);margin-bottom:8px;">Current rooms</div>
                          <?php foreach (explode(' | ', $r['assigned_room_details']) as $roomDetail): ?>
                            <div style="color:#d9b872;font-size:12px;margin-bottom:4px;">· <?= e($roomDetail) ?></div>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($r['message'])): ?>
                      <div style="margin-top:20px;">
                        <div style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:rgba(250,247,242,.6);margin-bottom:4px;">Notes / Message</div>
                        <div style="font-size:14px;color:rgba(250,247,242,.8);line-height:1.6;"><?= nl2br(e($r['message'])) ?></div>
                      </div>
                    <?php endif; ?>
                    <?php if ($summaryNights !== null): ?>
                      <p data-summary-footer style="font-size:11px;color:rgba(250,247,242,.5);margin:16px 0 0;line-height:1.5;">
                        Every selected room is held for the entire <?= $summaryNights ?>-night range. No other booking can be confirmed for those dates.
                      </p>
                    <?php endif; ?>
                  </div>
                </template>
                <form method="post" action="<?= SITE_URL ?>/admin/confirm-booking.php" class="mt-1">
                  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="action" value="revert">
                  <button class="flex w-full items-center justify-center gap-1.5 whitespace-normal px-3 py-1.5 rounded-full border border-earth-100 text-earth-700 text-xs hover:bg-earth-100/60 transition">
                    <i class="fa-solid fa-rotate-left text-[10px]"></i>Revert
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
  let bookingPdfLibrary;
  function loadBookingPdfLibrary() {
    if (window.html2pdf) return Promise.resolve();
    if (!bookingPdfLibrary) {
      bookingPdfLibrary = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
        script.onload = resolve;
        script.onerror = () => {
          bookingPdfLibrary = null;
          reject(new Error('The PDF library could not be loaded.'));
        };
        document.head.appendChild(script);
      });
    }
    return bookingPdfLibrary;
  }

  document.querySelectorAll('.download-booking-summary').forEach(button => {
    button.addEventListener('click', async () => {
      let summary;
      let exportOverlay;
      button.disabled = true;
      try {
        await loadBookingPdfLibrary();
        const template = document.getElementById(button.dataset.summaryId);
        if (!template || !template.content.firstElementChild) {
          throw new Error('The booking summary could not be found.');
        }
        summary = template.content.firstElementChild.cloneNode(true);
        const baseSummaryWidth = 648;
        const summaryScale = Math.min(1, Math.max(1, document.documentElement.clientWidth - 24) / baseSummaryWidth);
        summary.style.width = baseSummaryWidth + 'px';
        summary.style.minHeight = '1145px';
        summary.style.display = 'flex';
        summary.style.flexDirection = 'column';
        summary.style.zoom = summaryScale;
        const footer = summary.querySelector('[data-summary-footer]');
        if (footer) {
          footer.style.marginTop = 'auto';
          footer.style.paddingTop = '16px';
        }
        exportOverlay = document.createElement('div');
        exportOverlay.style.cssText = 'position:fixed;inset:0;z-index:9999;display:flex;justify-content:center;align-items:flex-start;overflow:auto;box-sizing:border-box;padding:12px;background:rgba(0,0,0,.65);';
        summary.style.margin = '0 auto';
        exportOverlay.appendChild(summary);
        document.body.appendChild(exportOverlay);
        const summaryBounds = summary.getBoundingClientRect();
        const pageMargin = 12;
        const pageWidth = 210;
        const pageHeight = ((pageWidth - pageMargin * 2) * summaryBounds.height / summaryBounds.width) + pageMargin * 2;
        await window.html2pdf().set({
          margin: pageMargin,
          filename: button.dataset.filename,
          image: { type: 'jpeg', quality: 0.98 },
          html2canvas: {
            scale: 2,
            useCORS: true,
            backgroundColor: '#faf7f2',
            windowWidth: Math.max(document.documentElement.clientWidth, baseSummaryWidth + 24),
            windowHeight: Math.max(document.documentElement.clientHeight, summary.scrollHeight + 24),
            scrollX: 0,
            scrollY: 0
          },
          jsPDF: { unit: 'mm', format: [pageWidth, pageHeight], orientation: 'portrait' }
        }).from(summary).save();
      } catch (error) {
        console.error('Booking summary PDF download failed:', error);
        alert('Could not download the booking summary. Please try again.');
      } finally {
        if (exportOverlay) exportOverlay.remove();
        button.disabled = false;
      }
    });
  });
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
