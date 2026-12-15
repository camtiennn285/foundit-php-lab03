<?php
// Tạo nhanh N tin mẫu để thử phân trang (> 8 tin).

if (PHP_SAPI !== 'cli') {
    exit('Chỉ chạy bằng dòng lệnh.');
}
$config = require __DIR__ . '/../config.php';
require __DIR__ . '/../lib/db.php';
 
$n = max(1, (int)($argv[1] ?? 10));
$allowed = ['jpg', 'jpeg', 'png', 'webp'];
$source = null;
foreach (glob(__DIR__ . '/../sample-images/*') as $f) {
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f);
    if (in_array($ext, $allowed, true) && str_starts_with($mime, 'image/') && filesize($f) < 2 * 1024 * 1024) {
        $source = $f;
        break;
    }
}
if ($source === null) {
    exit("Không tìm thấy ảnh hợp lệ trong sample-images/\n");
}
 
$userId = (int)$pdo->query("SELECT id FROM users WHERE username = 'student'")->fetchColumn();
$cats   = ['electronics', 'documents', 'wallet', 'clothing', 'other'];
$places = ['Thư viện tầng 1', 'Căng tin khu A', 'Phòng máy C3.05', 'Bãi xe cổng 2', 'Hội trường B'];
$stmt = $pdo->prepare(
    'INSERT INTO items (user_id, title, description, category, location, found_date, photo)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
for ($i = 1; $i <= $n; $i++) {
    $name = bin2hex(random_bytes(16)) . '.' . strtolower(pathinfo($source, PATHINFO_EXTENSION));
    copy($source, __DIR__ . '/../uploads/items/' . $name);      // mỗi tin có một bản sao ảnh riêng
    $stmt->execute([
        $userId, "Đồ nhặt được số $i", "Tin mẫu số $i dùng để thử phân trang và bộ lọc.",
        $cats[$i % 5], $places[$i % 5], date('Y-m-d', strtotime('-' . $i . ' days')), $name,
    ]);
}
echo "Đã tạo $n tin mẫu cho user student.\n";
