<?php
// Form dùng chung cho Đăng tin và Sửa tin.
// Cần có: $data (title, description, category, location, found_date), $errors, $submitLabel
// Tuỳ chọn: $currentPhoto (tên file ảnh hiện tại khi sửa)
?>
<form class="panel form" method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
 
  <label>Tiêu đề
    <input name="title" value="<?= e($data['title']) ?>" maxlength="120" required>
  </label>
  <?php if (isset($errors['title'])): ?><p class="err"><?= e($errors['title']) ?></p><?php endif; ?>
 
  <div class="row2">
    <div>
      <label>Danh mục
        <select name="category" required>
          <option value="">-- Chọn danh mục --</option>
          <?php foreach (CATEGORIES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $data['category'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <?php if (isset($errors['category'])): ?><p class="err"><?= e($errors['category']) ?></p><?php endif; ?>
    </div>
    <div>
      <label>Ngày nhặt
        <input name="found_date" type="date" value="<?= e($data['found_date']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
      </label>
      <?php if (isset($errors['found_date'])): ?><p class="err"><?= e($errors['found_date']) ?></p><?php endif; ?>
    </div>
  </div>
 
  <label>Nơi nhặt
    <input name="location" value="<?= e($data['location']) ?>" maxlength="100" required>
  </label>
  <?php if (isset($errors['location'])): ?><p class="err"><?= e($errors['location']) ?></p><?php endif; ?>
 
  <label>Mô tả (đặc điểm nhận dạng, cách liên hệ...)
    <textarea name="description" rows="5" maxlength="1000" required><?= e($data['description']) ?></textarea>
  </label>
  <?php if (isset($errors['description'])): ?><p class="err"><?= e($errors['description']) ?></p><?php endif; ?>
 
  <label>Ảnh (JPG/PNG/WEBP, tối đa 2 MB)<?= empty($currentPhoto) ? ' — bắt buộc' : ' — để trống nếu giữ ảnh cũ' ?>
    <input type="file" name="photo" accept="image/*">
  </label>
  <?php if (isset($errors['photo'])): ?><p class="err"><?= e($errors['photo']) ?></p><?php endif; ?>
  <?php if (!empty($currentPhoto)): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('items', $currentPhoto)) ?>" alt="Ảnh hiện tại">
      <span class="muted small">Ảnh hiện tại</span>
    </div>
  <?php endif; ?>
 
  <div class="actions">
    <button class="btn"><?= e($submitLabel) ?></button>
    <a class="btn ghost" href="index.php">Huỷ</a>
  </div>
</form>
