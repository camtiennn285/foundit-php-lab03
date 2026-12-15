<?php
require __DIR__ . '/lib/bootstrap.php';
$me = current_user($pdo);
 
// 1) Đọc và LÀM SẠCH tham số GET (giá trị lạ bị bỏ qua, không gây lỗi)
$q        = input_str($_GET, 'q');
$category = input_str($_GET, 'category');
$status   = input_str($_GET, 'status');
$page     = max(1, (int)input_str($_GET, 'page'));
 
if (!isset(CATEGORIES[$category])) {                       // whitelist danh mục
    $category = '';
}
if (!in_array($status, ['open', 'returned', 'all'], true)) { // whitelist trạng thái
    $status = 'open';                                      // mặc định: chỉ tin đang chờ chủ
}
 
// 2) Ghép WHERE: chuỗi SQL chỉ chứa placeholder cố định, giá trị đi qua $params
$conds  = [];
$params = [];
if ($q !== '') {
    // Cùng một giá trị nhưng KHÔNG dùng lại tên placeholder (EMULATE_PREPARES=false)
    $conds[] = '(i.title LIKE :q_title OR i.location LIKE :q_loc)';
    $like = '%' . addcslashes($q, '\\%_') . '%';           // '%' và '_' người dùng gõ chỉ là chữ thường
    $params[':q_title'] = $like;
    $params[':q_loc']   = $like;
}
if ($category !== '') {
    $conds[] = 'i.category = :category';
    $params[':category'] = $category;
}
if ($status !== 'all') {
    $conds[] = 'i.status = :status';
    $params[':status'] = $status;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
 
// 3) Đếm tổng số dòng để tính số trang
$stmt = $pdo->prepare("SELECT COUNT(*) FROM items i $where");
$stmt->execute($params);
$total   = (int)$stmt->fetchColumn();
$perPage = $config['per_page'];
$pages   = max(1, (int)ceil($total / $perPage));
$page    = min($page, $pages);
$offset  = ($page - 1) * $perPage;
 
// 4) Lấy đúng một trang: LIMIT/OFFSET phải là số nguyên -> PARAM_INT
$sql = "SELECT i.id, i.title, i.category, i.location, i.found_date, i.status, i.photo, u.username
        FROM items i JOIN users u ON u.id = i.user_id
        $where
        ORDER BY i.found_date DESC, i.id DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();
 
$statusLabels = ['open' => 'Đang chờ chủ', 'returned' => 'Đã trả lại', 'all' => 'Tất cả trạng thái'];
$pageTitle = 'Tin đăng';
require __DIR__ . '/partials/header.php';
?>
<section class="page-head">
  <div>
    <h1>Đồ thất lạc trong campus</h1>
    <p class="muted"><?= $total ?> tin<?= $q !== '' ? ' khớp với "' . e($q) . '"' : '' ?></p>
  </div>
  <?php if ($me): ?><a class="btn" href="item_create.php">+ Đăng tin</a><?php endif; ?>
</section>
 
<form class="panel toolbar" method="get" action="index.php">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên món đồ hoặc nơi nhặt...">
  <select name="category">
    <option value="">Tất cả danh mục</option>
    <?php foreach (CATEGORIES as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="status">
    <?php foreach ($statusLabels as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Lọc</button>
  <?php if ($q !== '' || $category !== '' || $status !== 'open'): ?>
    <a class="btn ghost" href="index.php">Xoá lọc</a>
  <?php endif; ?>
</form>
 
<?php if (!$items): ?>
  <div class="panel empty">Không tìm thấy tin nào.</div>
<?php else: ?>
  <section class="grid">
    <?php foreach ($items as $it): ?>
      <article class="card">
        <a class="thumb" href="item.php?id=<?= (int)$it['id'] ?>">
          <img src="<?= e(upload_url('items', $it['photo'])) ?>" alt="<?= e($it['title']) ?>">
        </a>
        <div class="card-body">
          <span class="cat"><?= e(CATEGORIES[$it['category']] ?? $it['category']) ?></span>
          <h3><a href="item.php?id=<?= (int)$it['id'] ?>"><?= e($it['title']) ?></a></h3>
          <p class="muted small">📍 <?= e($it['location']) ?> · <?= e(format_date($it['found_date'])) ?></p>
          <p class="small">
            <span class="badge badge-<?= e($it['status']) ?>"><?= e(STATUSES[$it['status']] ?? $it['status']) ?></span>
            <span class="muted"> · đăng bởi <?= e($it['username']) ?></span>
          </p>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
 
  <?php if ($pages > 1): ?>
    <nav class="pager">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php
        $url = 'index.php?' . http_build_query(array_filter(
            ['q' => $q, 'category' => $category, 'status' => $status],
            static fn($v) => $v !== ''
        ) + ['page' => $i]);
        ?>
        <a class="<?= $i === $page ? 'current' : '' ?>" href="<?= e($url) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
