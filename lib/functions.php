<?php
declare(strict_types=1);
 
/* ---------- Hằng số nghiệp vụ (whitelist) ---------- */
const CATEGORIES = [
    'electronics' => 'Đồ điện tử',
    'documents'   => 'Giấy tờ / thẻ',
    'wallet'      => 'Ví / tiền',
    'clothing'    => 'Quần áo / balo',
    'other'       => 'Khác',
];
const STATUSES = [
    'open'     => 'Đang chờ chủ',
    'returned' => 'Đã trả lại',
];
 
/* ---------- Tiện ích chung ---------- */
/** Escape mọi thứ trước khi in ra HTML (chống XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
 
/** Chuyển hướng 303 rồi dừng hẳn (Post/Redirect/Get). */
function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}
 
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}
 
/** Trang chỉ nhận POST: GET -> 405 và dừng. */
function require_post(): void
{
    if (!is_post()) {
        http_response_code(405);
        header('Allow: POST');
        exit('405 — Method Not Allowed');
    }
}
 
/** Lấy một chuỗi từ $_GET/$_POST. Mảng (?q[]=x) hoặc thiếu khoá -> '' (không warning). */
function input_str(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
 
/** 2026-12-01 -> 01/12/2026 */
function format_date(string $ymd): string
{
    $d = DateTime::createFromFormat('!Y-m-d', $ymd);
    return $d ? $d->format('d/m/Y') : '';
}
 
/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
 
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
 
/** Gọi ở đầu mọi nhánh POST. Sai token -> 403 và dừng. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('403 — CSRF token không hợp lệ. Hãy tải lại trang và thử lại.');
    }
}
 
/* ---------- Flash message (hiện 1 lần sau redirect) ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
 
function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}
 
/* ---------- Trang lỗi HTTP (403 / 404) ---------- */
function http_error(PDO $pdo, int $code, string $message): never
{
    http_response_code($code);
    $titles = [403 => '403 — Forbidden', 404 => '404 — Không tìm thấy'];
    $pageTitle = $titles[$code] ?? "Lỗi $code";
    require __DIR__ . '/../partials/header.php';
    echo '<section class="panel center"><h1>' . e($pageTitle) . '</h1>'
       . '<p>' . e($message) . '</p>'
       . '<p><a class="btn" href="index.php">Về trang chủ</a></p></section>';
    require __DIR__ . '/../partials/footer.php';
    exit;
}
 
/* ---------- Validation tin đăng (dùng chung cho create & edit) ---------- */
function validate_item(array $input): array
{
    $errors      = [];
    $title       = input_str($input, 'title');
    $description = input_str($input, 'description');
    $location    = input_str($input, 'location');
    $category    = input_str($input, 'category');
    $foundDate   = input_str($input, 'found_date');
 
    if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
        $errors['title'] = 'Tiêu đề từ 3 đến 120 ký tự.';
    }
    if (mb_strlen($description) < 10 || mb_strlen($description) > 1000) {
        $errors['description'] = 'Mô tả từ 10 đến 1000 ký tự.';
    }
    if (mb_strlen($location) < 2 || mb_strlen($location) > 100) {
        $errors['location'] = 'Nơi nhặt từ 2 đến 100 ký tự.';
    }
    if (!isset(CATEGORIES[$category])) {
        $errors['category'] = 'Vui lòng chọn một danh mục hợp lệ.';
    }
 
    // '!Y-m-d' đặt giờ về 00:00:00; so sánh format() để loại ngày "tràn" như 2026-02-31
    $date = DateTime::createFromFormat('!Y-m-d', $foundDate);
    if ($date === false || $date->format('Y-m-d') !== $foundDate) {
        $errors['found_date'] = 'Ngày nhặt phải đúng định dạng YYYY-MM-DD.';
    } elseif ($date > new DateTime('today')) {
        $errors['found_date'] = 'Ngày nhặt không được ở tương lai.';
    }
 
    return [
        'errors' => $errors,
        'data'   => [
            'title'       => $title,
            'description' => $description,
            'category'    => $category,
            'location'    => $location,
            'found_date'  => $foundDate,
        ],
    ];
}
