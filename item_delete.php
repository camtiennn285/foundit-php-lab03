<?php
require __DIR__ . '/lib/bootstrap.php';
require_post();                                         // không xoá bằng link GET -> 405
verify_csrf();                                          // 403 nếu thiếu/sai token
[$me, $item] = require_item_access($pdo, $_POST['id'] ?? null);   // 404 / 403
 
// Xoá dòng TRƯỚC, xoá file SAU: nếu DB lỗi thì file vẫn còn, tin không bị "mất ảnh"
$stmt = $pdo->prepare('DELETE FROM items WHERE id = ?');
$stmt->execute([$item['id']]);
 
if ($stmt->rowCount() === 1) {
    delete_upload('items', $item['photo']);
    flash('success', 'Đã xoá tin #' . (int)$item['id'] . '.');
} else {
    flash('error', 'Không tìm thấy tin cần xoá.');
}
redirect_to('index.php');
