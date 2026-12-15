<?php
// Sao chép file này thành config.php rồi sửa cho đúng máy của bạn.
// config.php chứa mật khẩu DB nên đã được đưa vào .gitignore, KHÔNG đẩy lên GitHub.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'foundit',
        'user' => 'root',
        'pass' => '',               // XAMPP mặc định: root, mật khẩu rỗng
    ],
    'upload_max_bytes' => 2 * 1024 * 1024,   // 2 MB
    'per_page' => 8,                         // số tin mỗi trang
];
