<?php
require __DIR__ . '/lib/bootstrap.php';
// Gác cửa: đăng nhập? tin có tồn tại (404)? có phải chủ hoặc admin (403)?
[$me, $item] = require_item_access($pdo, $_GET['id'] ?? null);
 
$data = [
    'title'       => $item['title'],
    'description' => $item['description'],
    'category'    => $item['category'],
    'location'    => $item['location'],
    'found_date'  => $item['found_date'],
];
$errors = [];
 
if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);
    $errors = $result['errors'];
    $data   = $result['data'];
 
    $photo = $item['photo'];                 // mặc định giữ ảnh cũ (ảnh mới là không bắt buộc)
    if (!$errors) {
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } elseif ($up['name'] !== null) {
            $photo = $up['name'];            // có ảnh mới -> thay ảnh cũ
        }
    }
 
    if (!$errors) {
        try {
            // WHERE dùng id của tin đã được kiểm tra quyền, không dùng dữ liệu từ form
            $stmt = $pdo->prepare(
                'UPDATE items SET title = ?, description = ?, category = ?, location = ?,
                                  found_date = ?, photo = ? WHERE id = ?'
            );
            $stmt->execute([
                $data['title'], $data['description'], $data['category'],
                $data['location'], $data['found_date'], $photo, $item['id'],
            ]);
            if ($photo !== $item['photo']) {
                delete_upload('items', $item['photo']);   // dọn ảnh cũ SAU KHI DB đã cập nhật
            }
            flash('success', 'Đã cập nhật tin.');
            redirect_to('item.php?id=' . (int)$item['id']);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            if ($photo !== $item['photo']) {
                delete_upload('items', $photo);           // DB lỗi -> bỏ ảnh mới vừa lưu
            }
            $errors['form'] = 'Không cập nhật được tin. Vui lòng thử lại.';
        }
    }
}
 
$pageTitle    = 'Sửa tin';
$submitLabel  = 'Cập nhật';
$currentPhoto = $item['photo'];
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Sửa tin #<?= (int)$item['id'] ?></h1></section>
<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
