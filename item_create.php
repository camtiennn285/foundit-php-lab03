<?php
require __DIR__ . '/lib/bootstrap.php';
$me = require_login($pdo);                   // phải đăng nhập mới được đăng tin
 
$data   = ['title' => '', 'description' => '', 'category' => '', 'location' => '',
           'found_date' => date('Y-m-d')];
$errors = [];
 
if (is_post()) {
    verify_csrf();
    $result = validate_item($_POST);         // 1) validate các trường chữ
    $errors = $result['errors'];
    $data   = $result['data'];
 
    // Ảnh là BẮT BUỘC khi đăng tin
    if (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors['photo'] = 'Vui lòng chọn một ảnh minh hoạ.';
    }
 
    $photo = null;
    if (!$errors) {                          // 2) chữ đúng rồi mới nhận file
        $up = save_uploaded_image($_FILES['photo'] ?? null, 'items', $config['upload_max_bytes']);
        if (!$up['ok']) {
            $errors['photo'] = $up['error'];
        } else {
            $photo = $up['name'];
        }
    }
 
    if (!$errors) {                          // 3) INSERT — user_id lấy từ SESSION, KHÔNG từ form
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO items (user_id, title, description, category, location, found_date, photo)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $me['id'], $data['title'], $data['description'],
                $data['category'], $data['location'], $data['found_date'], $photo,
            ]);
            $newId = (int)$pdo->lastInsertId();
            flash('success', 'Đã đăng tin thành công.');
            redirect_to('item.php?id=' . $newId);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            delete_upload('items', $photo);  // DB lỗi -> dọn file vừa lưu
            $errors['form'] = 'Không lưu được tin. Vui lòng thử lại.';
        }
    }
}
 
$pageTitle   = 'Đăng tin';
$submitLabel = 'Đăng tin';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head"><h1>Đăng tin nhặt được đồ</h1></section>
<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
<?php require __DIR__ . '/partials/item_form.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
