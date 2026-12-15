<?php
// Nút quản lý một tin: đổi trạng thái, sửa, xoá. Cần có $item. CHỈ include khi can_manage_item() == true.
// Ẩn nút chỉ là trải nghiệm; bảo vệ thật nằm ở item_*.php (require_item_access).
$nextStatus = $item['status'] === 'open' ? 'returned' : 'open';
?>
<div class="actions">
  <form method="post" action="item_status.php" class="inline">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
    <input type="hidden" name="status" value="<?= e($nextStatus) ?>">
    <button class="btn sm"><?= $nextStatus === 'returned' ? 'Đánh dấu đã trả' : 'Mở lại tin' ?></button>
  </form>
  <a class="btn sm ghost" href="item_edit.php?id=<?= (int)$item['id'] ?>">Sửa</a>
  <form method="post" action="item_delete.php" class="inline"
        onsubmit="return confirm('Xoá tin này và ảnh đính kèm?');">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
    <button class="btn sm danger">Xoá</button>
  </form>
</div>
