<?php
declare(strict_types=1);
 
// Authentication (bạn là ai?) và Authorization (bạn được làm gì?).
 
/** Ghi người dùng vào session sau khi password_verify thành công. */
function login_user(array $user): void
{
    session_regenerate_id(true);          // mã session mới: chống session fixation
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role']    = $user['role'];
}
 
/** Xoá ở cả hai đầu: dữ liệu server và cookie ở trình duyệt. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
 
/** Người dùng đang đăng nhập (đọc lại từ DB mỗi request, có cache trong 1 request). */
function current_user(PDO $pdo): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    if (empty($_SESSION['user_id'])) {
        return $cache = null;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, full_name, role, avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {                          // tài khoản đã bị xoá -> coi như đăng xuất
        logout_user();
        return $cache = null;
    }
    $_SESSION['role'] = $user['role'];     // đồng bộ khi admin vừa đổi quyền
    return $cache = $user;
}
 
/** Canh cửa 1: chưa đăng nhập -> về login.php (303). */
function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect_to('login.php');
    }
    return $user;
}
 
/** Canh cửa 2: đã đăng nhập nhưng sai vai trò -> 403 Forbidden. */
function require_role(PDO $pdo, string $role): array
{
    $user = require_login($pdo);
    if ($user['role'] !== $role) {
        http_error($pdo, 403, 'Bạn đã đăng nhập nhưng không có quyền truy cập trang này.');
    }
    return $user;
}
 
function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'admin';
}
 
/* ---------- Phân quyền theo QUYỀN SỞ HỮU (ownership) ---------- */
 
/** Được quản lý tin = admin HOẶC chính chủ tin. Hàm thuần, không đụng DB/HTTP. */
function can_manage_item(?array $user, array $item): bool
{
    if ($user === null) {
        return false;
    }
    return $user['role'] === 'admin' || (int)$item['user_id'] === (int)$user['id'];
}
 
/**
 * Hàm gác cửa cho mọi trang sửa/xoá/đổi trạng thái:
 *   chưa đăng nhập -> redirect login | id sai / không có tin -> 404 | không phải chủ -> 403
 * Trả về [user, item] để trang dùng tiếp (WHERE id = ? dùng id của $item đã kiểm tra).
 */
function require_item_access(PDO $pdo, mixed $rawId): array
{
    $user = require_login($pdo);
    $id   = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $item = false;
    if ($id !== false) {
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
        $stmt->execute([$id]);
        $item = $stmt->fetch();            // false nếu không có dòng nào
    }
    if (!$item) {
        http_error($pdo, 404, 'Tin này không tồn tại hoặc đã bị xoá.');
    }
    if (!can_manage_item($user, $item)) {
        http_error($pdo, 403, 'Bạn đã đăng nhập nhưng không phải chủ của tin này.');
    }
    return [$user, $item];
}
