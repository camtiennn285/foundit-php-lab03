<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);
 
// Thống kê: id lấy từ session ($me), không lấy từ URL/form
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'open'), 0)     AS open_n,
            COALESCE(SUM(status = 'returned'), 0) AS returned_n
     FROM items WHERE user_id = ?"
);
$stmt->execute([$me['id']]);
$stats = $stmt->fetch();
 
$stmt = $pdo->prepare(
    'SELECT id, user_id, title, category, location, found_date, status, photo
     FROM items WHERE user_id = ? ORDER BY id DESC'
);
$stmt->execute([$me['id']]);
$rows = $stmt->fetchAll();
 
$pageTitle = 'Tin của tôi';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div><h1>Tin của tôi</h1><p class="muted">Chỉ gồm các tin do bạn đăng</p></div>
  <a class="btn" href="item_create.php">+ Đăng tin</a>
</section>
 
<section class="stats">
  <div class="panel center"><strong><?= (int)$stats['total'] ?></strong><span class="muted small">Tổng số tin</span></div>
  <div class="panel center"><strong><?= (int)$stats['open_n'] ?></strong><span class="muted small">Đang chờ chủ</span></div>
  <div class="panel center"><strong><?= (int)$stats['returned_n'] ?></strong><span class="muted small">Đã trả lại</span></div>
</section>
 
<?php if (!$rows): ?>
  <div class="panel empty">Bạn chưa đăng tin nào.</div>
<?php else: ?>
  <div class="panel table-wrap">
    <table class="table">
      <thead><tr><th>Ảnh</th><th>Tin</th><th>Ngày nhặt</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $item): ?>
        <tr>
          <td><img class="thumb-sm" src="<?= e(upload_url('items', $item['photo'])) ?>" alt=""></td>
          <td>
            <a href="item.php?id=<?= (int)$item['id'] ?>"><strong><?= e($item['title']) ?></strong></a><br>
            <span class="muted small"><?= e(CATEGORIES[$item['category']] ?? $item['category']) ?> · <?= e($item['location']) ?></span>
          </td>
          <td class="small"><?= e(format_date($item['found_date'])) ?></td>
          <td><span class="badge badge-<?= e($item['status']) ?>"><?= e(STATUSES[$item['status']] ?? $item['status']) ?></span></td>
          <td><?php require __DIR__ . '/partials/item_actions.php'; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
