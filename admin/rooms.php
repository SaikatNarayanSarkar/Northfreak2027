<?php
require_once __DIR__ . '/../includes/auth.php';
$page_title = 'Rooms';

// Rooms + upcoming-booking count per room (via booking_rooms junction)
$rooms = $pdo->query("
  SELECT r.*,
    (SELECT COUNT(*) FROM booking_rooms br
      JOIN enquiries e ON e.id = br.enquiry_id
      WHERE br.room_id = r.id
        AND e.status='confirmed'
        AND e.check_out >= CURDATE()) AS upcoming
  FROM rooms r
  ORDER BY r.room_number")->fetchAll();

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

include __DIR__ . '/../includes/admin_header.php';
?>

<?php if (!empty($_GET['saved'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-forest-100 text-forest-900 text-sm"><i class="fa-solid fa-circle-check mr-2"></i>Room saved.</div>
<?php elseif (!empty($_GET['deleted'])): ?>
  <div data-flash class="mb-6 p-4 rounded-xl bg-earth-100 text-earth-700 text-sm"><i class="fa-solid fa-trash mr-2"></i>Room removed.</div>
<?php elseif (!empty($_GET['err'])): ?>
  <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm"><i class="fa-solid fa-triangle-exclamation mr-2"></i><?= e($_GET['err']) ?></div>
<?php endif; ?>

<div class="grid lg:grid-cols-3 gap-8">

  <!-- LEFT: rooms list -->
  <div class="lg:col-span-2">
    <div class="flex items-center justify-between mb-5">
      <div>
        <h2 class="font-serif text-2xl text-forest-900">Homestay Rooms</h2>
        <p class="text-sm text-earth-500 mt-1"><?= count($rooms) ?> total · manage inventory for bookings</p>
      </div>
    </div>

    <div class="bg-mist border border-earth-100 rounded-2xl overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="text-left text-xs uppercase tracking-widest text-earth-500 bg-earth-100/40">
            <tr>
              <th class="px-5 py-3">Room #</th>
              <th class="px-5 py-3">Name</th>
              <th class="px-5 py-3">Capacity</th>
              <th class="px-5 py-3">Status</th>
              <th class="px-5 py-3">Upcoming</th>
              <th class="px-5 py-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($rooms)): ?>
            <tr><td colspan="6" class="px-5 py-14 text-center text-earth-500">
              <i class="fa-solid fa-bed text-3xl text-earth-300 block mb-3"></i>
              No rooms yet. Add your first room →
            </td></tr>
          <?php else: foreach ($rooms as $r): ?>
            <tr class="border-t border-earth-100 hover:bg-mist/60">
              <td class="px-5 py-4 font-serif text-forest-900"><?= e($r['room_number']) ?></td>
              <td class="px-5 py-4">
                <div class="font-medium text-forest-900"><?= e($r['name']) ?></div>
                <?php if (!empty($r['description'])): ?>
                  <div class="text-xs text-earth-500 mt-0.5 line-clamp-1"><?= e($r['description']) ?></div>
                <?php endif; ?>
              </td>
              <td class="px-5 py-4 text-ink/70"><i class="fa-solid fa-users text-xs mr-1"></i><?= (int)$r['capacity'] ?></td>
              <td class="px-5 py-4">
                <?php if ((int)$r['is_active'] === 1): ?>
                  <span class="text-xs px-2.5 py-1 rounded-full bg-forest-100 text-forest-700">Active</span>
                <?php else: ?>
                  <span class="text-xs px-2.5 py-1 rounded-full bg-earth-100 text-earth-500">Inactive</span>
                <?php endif; ?>
              </td>
              <td class="px-5 py-4">
                <?php $n = (int)$r['upcoming']; ?>
                <span class="text-xs <?= $n>0?'text-forest-700 font-medium':'text-earth-500' ?>"><?= $n ?> booking<?= $n===1?'':'s' ?></span>
              </td>
              <td class="px-5 py-4 text-right whitespace-nowrap">
                <a href="?edit=<?= (int)$r['id'] ?>#room-form" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-forest-900 text-mist text-xs hover:bg-forest-700"><i class="fa-solid fa-pen text-[10px]"></i>Edit</a>
                <form method="post" action="<?= SITE_URL ?>/admin/room-delete.php" class="inline" onsubmit="return confirm('Delete <?= e($r['room_number']) ?>? Existing bookings will lose their room allocation.');">
                  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full border border-earth-100 text-red-600 text-xs hover:bg-red-50 hover:border-red-200 ml-1"><i class="fa-solid fa-trash text-[10px]"></i>Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- RIGHT: add / edit form -->
  <div id="room-form">
    <div class="bg-mist border border-earth-100 rounded-2xl p-6 sticky top-24">
      <h3 class="font-serif text-lg text-forest-900 mb-1"><?= $editing ? 'Edit Room' : 'Add New Room' ?></h3>
      <p class="text-xs text-earth-500 mb-5"><?= $editing ? 'Update details for ' . e($editing['room_number']) : 'A new room is instantly bookable once added.' ?></p>

      <form method="post" action="<?= SITE_URL ?>/admin/room-save.php" class="space-y-4">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>">

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="field-label">Room # *</label>
            <input required type="text" name="room_number" value="<?= e($editing['room_number'] ?? '') ?>" class="field" placeholder="R8">
          </div>
          <div>
            <label class="field-label">Capacity *</label>
            <input required type="number" min="1" name="capacity" value="<?= (int)($editing['capacity'] ?? 2) ?>" class="field">
          </div>
        </div>

        <div>
          <label class="field-label">Room Name *</label>
          <input required type="text" name="name" value="<?= e($editing['name'] ?? '') ?>" class="field" placeholder="e.g. Kanchenjunga Suite">
        </div>

        <div>
          <label class="field-label">Description</label>
          <textarea name="description" rows="3" class="field" placeholder="Optional — shows in the room picker."><?= e($editing['description'] ?? '') ?></textarea>
        </div>

        <label class="flex items-center gap-3 text-sm cursor-pointer">
          <input type="checkbox" name="is_active" value="1" <?= ((int)($editing['is_active'] ?? 1) === 1) ? 'checked' : '' ?> class="w-4 h-4 accent-forest-700">
          <span class="text-forest-900">Active (available for new bookings)</span>
        </label>

        <div class="flex gap-2 pt-2">
          <button type="submit" class="btn-primary flex-1 text-sm"><i class="fa-solid fa-floppy-disk"></i> <?= $editing ? 'Update' : 'Add Room' ?></button>
          <?php if ($editing): ?>
            <a href="<?= SITE_URL ?>/admin/rooms.php" class="px-4 py-2 rounded-full border border-earth-100 text-sm text-earth-700 hover:bg-earth-100/40">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
