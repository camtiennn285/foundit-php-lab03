# FoundIt — Campus Lost & Found (PHPLab03)
 
Ứng dụng PHP thuần (PDO + MySQL, không framework): đăng tin nhặt được đồ trong campus.
 
## Chạy trên máy
1. Cài XAMPP (PHP >= 8.1), bật Apache và MySQL.
2. Chép project vào `C:\xampp\htdocs\foundit`.
3. Mở phpMyAdmin -> tab SQL -> chạy toàn bộ `database/schema.sql`.
4. Sao chép `config.example.php` thành `config.php`, sửa thông số DB nếu cần.
5. Mở http://localhost/foundit/
 
(Tuỳ chọn) Tạo tin mẫu để thử phân trang:  php tools/seed_demo.php 12
(Cần ít nhất một ảnh JPG/PNG hợp lệ trong thư mục `sample-images/`.)
 
## Tài khoản mẫu
| Username | Mật khẩu    | Vai trò |
|----------|-------------|---------|
| admin    | Admin@123   | admin   |
| student  | Student@123 | user    |
 
## Chức năng chính
- Danh sách + tìm theo tiêu đề/nơi nhặt + lọc danh mục/trạng thái + phân trang (8 tin/trang)
- Đăng ký / đăng nhập / đăng xuất (POST + CSRF), hồ sơ + avatar
- Đăng, sửa, xoá, đánh dấu "đã trả lại": chỉ chủ tin hoặc admin (403 nếu không)
- Upload ảnh an toàn (5 cửa: error, size, finfo, tên ngẫu nhiên, move_uploaded_file)
- Admin: danh sách user, nâng/hạ vai trò
 
## Bảo mật đã áp dụng
Prepared statements, whitelist (category/status), password_hash, session_regenerate_id,
CSRF token, htmlspecialchars khi in, kiểm tra quyền ở server, uploads/.htaccess cấm chạy script.
 
## Tác giả
24110252 - Nguyễn Thị Cẩm Tiên - PHP 
