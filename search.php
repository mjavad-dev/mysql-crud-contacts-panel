<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

// ── Input ─────────────────────────────────────────────────────────────────
$query   = trim($_GET['q']        ?? '');
$groupId = (int) ($_GET['group_id'] ?? 0);
$type    = $_GET['type'] ?? 'name';   // 'name' | 'phone'
$page    = max(1, (int) ($_GET['page'] ?? 1));

$validTypes = ['name', 'phone'];
if (!in_array($type, $validTypes, true)) {
    $type = 'name';
}

$results  = [];
$total    = 0;
$pages    = 0;
$searched = false;

if ($query !== '' || $groupId > 0) {
    $searched = true;

    // ── Build WHERE conditions ─────────────────────────────────────────
    $where  = 'c.is_active = 1';
    $params = [];

    if ($groupId > 0) {
        $where   .= ' AND c.group_id = ?';
        $params[] = $groupId;
    }

    if ($query !== '') {
        if ($type === 'phone') {
            $where   .= ' AND p.phone_number LIKE ?';
            $params[] = '%' . $query . '%';
        } else {
            $where   .= ' AND (c.first_name LIKE ? OR c.last_name LIKE ? OR c.email LIKE ?)';
            $like     = '%' . $query . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
    }

    // ── Count ─────────────────────────────────────────────────────────
    $joinPhone = ($type === 'phone') ? "LEFT JOIN phones p ON p.contact_id = c.id" : '';

    $countSql = "
        SELECT COUNT(DISTINCT c.id) AS total
        FROM contacts c
        {$joinPhone}
        WHERE {$where}
    ";
    $countStmt = db()->prepare($countSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = (int) ceil($total / PER_PAGE);
    $page   = min($page, max(1, $pages));
    $offset = ($page - 1) * PER_PAGE;

    // ── Fetch ──────────────────────────────────────────────────────────
    $fetchSql = "
        SELECT DISTINCT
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
        {$joinPhone}
        WHERE {$where}
        ORDER BY c.first_name, c.last_name
        LIMIT ?, ?
    ";

    $fetchParams   = $params;
    $fetchParams[] = $offset;
    $fetchParams[] = PER_PAGE;

    $fetchStmt = db()->prepare($fetchSql);
    $fetchStmt->execute($fetchParams);
    $results = $fetchStmt->fetchAll();
}

$groups = all_groups();

// Build query string helper for pagination links
function buildPagerUrl(int $p): string
{
    global $query, $groupId, $type;
    return 'search.php?' . http_build_query([
        'q'        => $query,
        'group_id' => $groupId,
        'type'     => $type,
        'page'     => $p,
    ]);
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>جستجو — پنل مدیریت</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="inner">
        <a href="index.php" class="brand">📋 مخاطبین</a>
        <nav>
            <a href="index.php">لیست</a>
            <a href="create.php">افزودن مخاطب</a>
            <a href="search.php" class="active">جستجو</a>
        </nav>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1>جستجوی مخاطبین</h1>
    </div>

    <div class="card">
        <form method="get" action="search.php">
            <div class="form-grid" style="margin-bottom:16px">

                <div class="form-group" style="flex:2 1 240px">
                    <label for="q">عبارت جستجو</label>
                    <input type="text" id="q" name="q"
                           value="<?= e($query) ?>"
                           placeholder="نام، ایمیل یا شماره تلفن...">
                </div>

                <div class="form-group">
                    <label for="type">نوع جستجو</label>
                    <select id="type" name="type">
                        <option value="name"  <?= $type === 'name'  ? 'selected' : '' ?>>نام / ایمیل</option>
                        <option value="phone" <?= $type === 'phone' ? 'selected' : '' ?>>شماره تلفن</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="group_id">فیلتر گروه</label>
                    <select id="group_id" name="group_id">
                        <option value="0">همه گروه‌ها</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"
                                <?= $groupId === (int) $g['id'] ? 'selected' : '' ?>>
                                <?= e($g['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div style="display:flex;gap:10px">
                <button type="submit" class="btn btn-primary">جستجو</button>
                <a href="search.php" class="btn btn-secondary">پاک کردن</a>
            </div>
        </form>
    </div>

    <?php if ($searched): ?>
    <div class="card">
        <?php if (empty($results)): ?>
            <div class="empty-state">
                <span class="icon">🔍</span>
                نتیجه‌ای یافت نشد.
                <?php if ($query !== ''): ?>
                    <br><small>«<?= e($query) ?>» در مخاطبین موجود نیست.</small>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p style="margin-bottom:16px;color:var(--gray-600);font-size:.9rem">
                <?= $total ?> نتیجه یافت شد
                <?= $query !== '' ? 'برای «' . e($query) . '»' : '' ?>
            </p>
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
                    <?php foreach ($results as $c): ?>
                        <tr>
                            <td>
                                <?= $c['is_favorite']
                                    ? '<span class="fav-on" title="علاقه‌مندی">★</span>'
                                    : '<span class="fav-off">☆</span>' ?>
                            </td>
                            <td><strong><?= e($c['first_name']) ?> <?= e($c['last_name']) ?></strong></td>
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
                <a href="<?= e(buildPagerUrl($page - 1)) ?>"
                   class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">« قبلی</a>

                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <a href="<?= e(buildPagerUrl($p)) ?>"
                       class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                <?php endfor; ?>

                <a href="<?= e(buildPagerUrl($page + 1)) ?>"
                   class="page-link <?= $page >= $pages ? 'disabled' : '' ?>">بعدی »</a>
            </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
    <?php endif; ?>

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
