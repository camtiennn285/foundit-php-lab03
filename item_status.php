<?php
require __DIR__ . '/lib/bootstrap.php';
require_post();                                         // GET -> 405
verify_csrf();                                          // thiếu/sai token -> 403
[$me, $item] = require_item_access($pdo, $_POST['id'] ?? null);   // 404 / 403
 
$new = input_str($_POST, 'status');
if (!isset(STATUSES[$new])) {                           // trạng thái cũng phải nằm trong whitelist
    flash('error', 'Trạng thái không hợp lệ.');
    redirect_to('item.php?id=' . (int)$item['id']);
}
 
$stmt = $pdo->prepare('UPDATE items SET status = ? WHERE id = ?');
$stmt->execute([$new, $item['id']]);
flash('success', $new === 'returned' ? 'Đã đánh dấu tin là đã trả lại.' : 'Đã mở lại tin.');
redirect_to('item.php?id=' . (int)$item['id']);