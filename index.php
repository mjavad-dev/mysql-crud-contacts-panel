<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/db.php';

// ── Toggle favourite via POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_fav'])) {
    $id = (int) ($_POST['contact_id'] ?? 0);
    if ($id > 0) {
        db()->prepare('UPDATE contacts SET is_favorite = NOT is_favorite WHERE id = ? AND is_active = 1')
           ->execute([$id]);
    }
    redirect('index.php');
}

// ── Pagination ─────────────────────────────────────────────────────────────
$page    = max(1, (int) ($_GET['page'] ?? 1));
$groupId = (int) ($_GET['group_id'] ?? 0);

// Base WHERE clause
$where  = 'c.is_active = 1';
$params = [];

if ($groupId > 0) {
    $where   .= ' AND c.group_id = ?';
    $params[] = $groupId;
}

// Total count
$totalStmt = db()->prepare("SELECT COUNT(*) AS total FROM contacts c WHERE {$where}");
$totalStmt->execute($params);
$total  = (int) $totalStmt->fetchColumn();
$pages  = (int) ceil($total / PER_PAGE);
$page   = min($page, max(1, $pages));
$offset = ($page - 1) * PER_PAGE;

// Fetch page
$sql = "
    SELECT
        c.id,
        c.first_name,
        c.last_name,
        c.email,
        c.is_favorite,
        g.name  AS group_name,
        g.color AS group_color,
        (SELECT phone_number FROM phones WHERE contact_id = c.id AND is_primary = 1 LIMIT 1) AS primary_phone
    FROM contacts c
    LEFT JOIN `groups` g ON c.group_id = g.id
    WHERE {$where}
    ORDER BY c.first_name, c.last_name
    LIMIT ?, ?
";
$params[] = $offset;
$params[] = PER_PAGE;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$contacts = $stmt->fetchAll();

// Stats for dashboard row
$statsStmt = db()->query("
    SELECT
        (SELECT COUNT(*) FROM contacts WHERE is_active = 1)   AS total,
        (SELECT COUNT(*) FROM contacts WHERE is_active = 1 AND is_favorite = 1) AS favourites,
        (SELECT COUNT(*) FROM contacts WHERE is_active = 0)   AS deleted,
        (SELECT COUNT(*) FROM `groups`)                        AS groups
");
$stats = $statsStmt->fetch();

$groups = all_groups();
$flash  = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>پنل مدیریت مخاطبین</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="inner">
        <a href="index.php" class="brand">📋 مخاطبین</a>
        <nav>
            <a href="index.php" class="active">لیست</a>
            <a href="create.php">افزودن مخاطب</a>
            <a href="search.php">جستجو</a>
            <a href="index.php?trash=1">سطل زباله</a>
        </nav>
    </div>
</nav>

<div class="container">

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- Stats row -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-value"><?= (int) $stats['total'] ?></div>
            <div class="stat-label">مخاطبین فعال</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= (int) $stats['favourites'] ?></div>
            <div class="stat-label">علاقه‌مندی‌ها</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= (int) $stats['groups'] ?></div>
            <div class="stat-label">گروه‌ها</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= (int) $stats['deleted'] ?></div>
            <div class="stat-label">حذف‌شده‌ها</div>
        </div>
    </div>

    <!-- Page header -->
    <div class="page-header">
        <h1>لیست مخاطبین</h1>
        <a href="create.php" class="btn btn-primary">+ افزودن مخاطب</a>
    </div>

    <div class="card">
        <!-- Filter by group -->
        <form method="get" class="search-form">
            <select name="group_id" onchange="this.form.submit()">
                <option value="0">همه گروه‌ها</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= (int) $g['id'] ?>"
                        <?= $groupId === (int) $g['id'] ? 'selected' : '' ?>>
                        <?= e($g['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a href="search.php" class="btn btn-outline">جستجوی پیشرفته</a>
        </form>

        <?php if (empty($contacts)): ?>
            <div class="empty-state">
                <span class="icon">👤</span>
                هیچ مخاطبی یافت نشد.
                <br><br>
                <a href="create.php" class="btn btn-primary">افزودن اولین مخاطب</a>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>⭐</th>
                        <th>نام</th>
                        <th>ایمیل</th>
                        <th>تلفن</th>
                        <th>گروه</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($contacts as $c): ?>
                    <tr>
                        <td>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="contact_id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" name="toggle_fav" class="fav-btn <?= $c['is_favorite'] ? 'fav-on' : 'fav-off' ?>"
                                        title="<?= $c['is_favorite'] ? 'حذف از علاقه‌مندی' : 'افزودن به علاقه‌مندی' ?>">
                                    <?= $c['is_favorite'] ? '★' : '☆' ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <strong><?= e($c['first_name']) ?> <?= e($c['last_name']) ?></strong>
                        </td>
                        <td><?= $c['email'] ? e($c['email']) : '<span style="color:var(--gray-400)">—</span>' ?></td>
                        <td><?= $c['primary_phone'] ? e($c['primary_phone']) : '<span style="color:var(--gray-400)">—</span>' ?></td>
                        <td>
                            <?php if ($c['group_name']): ?>
                                <span class="badge" style="background:<?= e($c['group_color']) ?>">
                                    <?= e($c['group_name']) ?>
                                </span>
                            <?php else: ?>
                                <span style="color:var(--gray-400)">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="edit.php?id=<?= (int) $c['id'] ?>" class="btn btn-warning btn-sm">ویرایش</a>
                                <button class="btn btn-danger btn-sm"
                                        onclick="confirmDelete(<?= (int) $c['id'] ?>, '<?= e($c['first_name'] . ' ' . $c['last_name']) ?>')">
                                    حذف
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <div class="pagination">
            <a href="?page=<?= $page - 1 ?>&group_id=<?= $groupId ?>"
               class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">« قبلی</a>

            <?php for ($p = 1; $p <= $pages; $p++): ?>
                <a href="?page=<?= $p ?>&group_id=<?= $groupId ?>"
                   class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>

            <a href="?page=<?= $page + 1 ?>&group_id=<?= $groupId ?>"
               class="page-link <?= $page >= $pages ? 'disabled' : '' ?>">بعدی »</a>
        </div>
        <p style="text-align:center;margin-top:10px;color:var(--gray-600);font-size:.85rem">
            نمایش <?= $offset + 1 ?>–<?= min($offset + PER_PAGE, $total) ?> از <?= $total ?> مخاطب
        </p>
        <?php endif; ?>

        <?php endif; ?>
    </div><!-- .card -->
</div><!-- .container -->

<!-- Delete confirm dialog -->
<div class="confirm-overlay" id="delete-overlay">
    <div class="confirm-box">
        <h2>تأیید حذف</h2>
        <p id="delete-msg"></p>
        <div class="btn-row">
            <a id="delete-confirm-link" href="#" class="btn btn-danger">بله، حذف شود</a>
            <button onclick="closeConfirm()" class="btn btn-secondary">انصراف</button>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById('delete-msg').textContent =
        'آیا از حذف "' + name + '" اطمینان دارید؟';
    document.getElementById('delete-confirm-link').href = 'delete.php?id=' + id;
    document.getElementById('delete-overlay').classList.add('show');
}
function closeConfirm() {
    document.getElementById('delete-overlay').classList.remove('show');
}
document.getElementById('delete-overlay').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm();
});
</script>

</body>
</html>
