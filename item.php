<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);
 
// id không hợp lệ hoặc không có tin -> 404 (không warning)
$id   = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$item = false;
if ($id !== false) {
    $stmt = $pdo->prepare(
        'SELECT i.*, u.username, u.full_name, u.email
         FROM items i JOIN users u ON u.id = i.user_id
         WHERE i.id = ?'
    );
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
if (!$item) {
    http_error($pdo, 404, 'Tin này không tồn tại hoặc đã bị xoá.');
}
 
$pageTitle = $item['title'];
require __DIR__ . '/partials/header.php';
?>
<p><a href="index.php">← Về danh sách</a></p>
<article class="panel detail">
  <img class="detail-photo" src="<?= e(upload_url('items', $item['photo'])) ?>" alt="<?= e($item['title']) ?>">
  <div class="detail-info">
    <span class="cat"><?= e(CATEGORIES[$item['category']] ?? $item['category']) ?></span>
    <h1><?= e($item['title']) ?></h1>
    <p><span class="badge badge-<?= e($item['status']) ?>"><?= e(STATUSES[$item['status']] ?? $item['status']) ?></span></p>
    <p class="muted">📍 <?= e($item['location']) ?> · nhặt ngày <?= e(format_date($item['found_date'])) ?></p>
    <p><?= nl2br(e($item['description'])) ?></p>
    <hr>
    <p class="small">Người đăng: <strong><?= e($item['full_name']) ?></strong> (@<?= e($item['username']) ?>)</p>
    <?php if ($me): ?>
      <p class="small">Email liên hệ: <a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a></p>
    <?php else: ?>
      <p class="small muted">Đăng nhập để xem email liên hệ của người đăng.</p>
    <?php endif; ?>
    <?php if (can_manage_item($me, $item)): ?>
      <?php require __DIR__ . '/partials/item_actions.php'; ?>
    <?php endif; ?>
  </div>
</article>
<?php require __DIR__ . '/partials/footer.php'; ?>

