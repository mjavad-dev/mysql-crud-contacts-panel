<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/db.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('index.php');
}

$db = db();

// Fetch contact
$contactStmt = $db->prepare("
    SELECT c.*, g.name AS group_name
    FROM contacts c
    LEFT JOIN `groups` g ON c.group_id = g.id
    WHERE c.id = ? AND c.is_active = 1
");
$contactStmt->execute([$id]);
$contact = $contactStmt->fetch();

if (!$contact) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'مخاطب یافت نشد.'];
    redirect('index.php');
}

// Fetch existing phones
$phonesStmt = $db->prepare("
    SELECT id, phone_number, phone_type, is_primary
    FROM phones
    WHERE contact_id = ?
    ORDER BY is_primary DESC
");
$phonesStmt->execute([$id]);
$existingPhones = $phonesStmt->fetchAll();

$errors = [];
$values = [
    'first_name' => $contact['first_name'],
    'last_name'  => $contact['last_name'],
    'email'      => $contact['email']      ?? '',
    'address'    => $contact['address']    ?? '',
    'notes'      => $contact['notes']      ?? '',
    'birthday'   => $contact['birthday']   ?? '',
    'group_id'   => $contact['group_id']   ?? '',
];

// ── Process form submission ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach (array_keys($values) as $key) {
        $values[$key] = trim($_POST[$key] ?? '');
    }

    // Validation
    if ($values['first_name'] === '') {
        $errors['first_name'] = 'نام الزامی است.';
    }
    if ($values['last_name'] === '') {
        $errors['last_name'] = 'نام خانوادگی الزامی است.';
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'آدرس ایمیل معتبر نیست.';
    }
    if ($values['birthday'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['birthday'])) {
        $errors['birthday'] = 'فرمت تاریخ باید YYYY-MM-DD باشد.';
    }

    // Parse phone rows
    $newPhones  = [];
    $phoneNums  = $_POST['phone_number'] ?? [];
    $phoneTypes = $_POST['phone_type']   ?? [];
    $primary    = (int) ($_POST['phone_primary'] ?? 0);

    foreach ($phoneNums as $i => $num) {
        $num = trim($num);
        if ($num === '') continue;
        if (!preg_match('/^[0-9\+\-\s]{7,20}$/', $num)) {
            $errors['phone_' . $i] = 'شماره تلفن ' . ($i + 1) . ' معتبر نیست.';
            continue;
        }
        $newPhones[] = [
            'number'  => $num,
            'type'    => in_array($phoneTypes[$i] ?? '', ['mobile','home','work','other'], true)
                            ? $phoneTypes[$i] : 'mobile',
            'primary' => ($i === $primary) ? 1 : 0,
        ];
    }

    if (empty($errors)) {
        // Update contact
        $db->prepare("
            UPDATE contacts SET
                first_name = ?,
                last_name  = ?,
                email      = ?,
                address    = ?,
                notes      = ?,
                birthday   = ?,
                group_id   = ?,
                updated_at = NOW()
            WHERE id = ?
        ")->execute([
            $values['first_name'],
            $values['last_name'],
            $values['email']    !== '' ? $values['email']    : null,
            $values['address']  !== '' ? $values['address']  : null,
            $values['notes']    !== '' ? $values['notes']    : null,
            $values['birthday'] !== '' ? $values['birthday'] : null,
            $values['group_id'] !== '' ? (int) $values['group_id'] : null,
            $id,
        ]);

        // Replace phones: delete old, insert new
        $db->prepare('DELETE FROM phones WHERE contact_id = ?')->execute([$id]);
        if (!empty($newPhones)) {
            $ins = $db->prepare("
                INSERT INTO phones (contact_id, phone_number, phone_type, is_primary)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($newPhones as $ph) {
                $ins->execute([$id, $ph['number'], $ph['type'], $ph['primary']]);
            }
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'اطلاعات مخاطب با موفقیت به‌روز شد.'];
        redirect('index.php');
    }
}

$groups = all_groups();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ویرایش مخاطب — پنل مدیریت</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="inner">
        <a href="index.php" class="brand">📋 مخاطبین</a>
        <nav>
            <a href="index.php">لیست</a>
            <a href="create.php">افزودن مخاطب</a>
            <a href="search.php">جستجو</a>
        </nav>
    </div>
</nav>

<div class="container">
    <div class="page-header">
        <h1>ویرایش: <?= e($contact['first_name'] . ' ' . $contact['last_name']) ?></h1>
        <a href="index.php" class="btn btn-secondary">← بازگشت</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            لطفاً خطاهای زیر را برطرف کنید:
            <ul style="margin-top:8px;padding-right:20px">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="post" novalidate>

            <div class="form-grid">

                <div class="form-group">
                    <label for="first_name">نام <span style="color:red">*</span></label>
                    <input type="text" id="first_name" name="first_name"
                           value="<?= e($values['first_name']) ?>">
                    <?php if (isset($errors['first_name'])): ?>
                        <span class="form-hint" style="color:var(--danger)"><?= e($errors['first_name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="last_name">نام خانوادگی <span style="color:red">*</span></label>
                    <input type="text" id="last_name" name="last_name"
                           value="<?= e($values['last_name']) ?>">
                    <?php if (isset($errors['last_name'])): ?>
                        <span class="form-hint" style="color:var(--danger)"><?= e($errors['last_name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">ایمیل</label>
                    <input type="email" id="email" name="email"
                           value="<?= e($values['email']) ?>">
                    <?php if (isset($errors['email'])): ?>
                        <span class="form-hint" style="color:var(--danger)"><?= e($errors['email']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="birthday">تاریخ تولد</label>
                    <input type="date" id="birthday" name="birthday"
                           value="<?= e($values['birthday']) ?>">
                    <span class="form-hint">فرمت: YYYY-MM-DD</span>
                    <?php if (isset($errors['birthday'])): ?>
                        <span class="form-hint" style="color:var(--danger)"><?= e($errors['birthday']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="group_id">گروه</label>
                    <select id="group_id" name="group_id">
                        <option value="">— بدون گروه —</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"
                                <?= (string) $values['group_id'] === (string) $g['id'] ? 'selected' : '' ?>>
                                <?= e($g['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full">
                    <label for="address">آدرس</label>
                    <textarea id="address" name="address" rows="2"><?= e($values['address']) ?></textarea>
                </div>

                <div class="form-group full">
                    <label for="notes">یادداشت</label>
                    <textarea id="notes" name="notes" rows="3"><?= e($values['notes']) ?></textarea>
                </div>

            </div><!-- .form-grid -->

            <hr style="margin:24px 0;border:none;border-top:1px solid var(--gray-200)">
            <h3 style="margin-bottom:16px;font-size:1rem">شماره تلفن‌ها</h3>

            <div id="phones-list"></div>

            <button type="button" id="add-phone-btn" class="btn btn-outline btn-sm">+ افزودن شماره</button>

            <div style="margin-top:28px;display:flex;gap:12px">
                <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
                <a href="index.php" class="btn btn-secondary">انصراف</a>
            </div>

        </form>
    </div>
</div>

<script>
(function () {
    const list   = document.getElementById('phones-list');
    const addBtn = document.getElementById('add-phone-btn');
    let counter  = 0;

    function createRow(number, type, isPrimary) {
        const idx = counter++;
        const row = document.createElement('div');
        row.className = 'phone-row';
        row.innerHTML = `
            <input type="text" name="phone_number[${idx}]"
                   value="${number || ''}"
                   placeholder="مثال: 09121234567" maxlength="20">
            <select name="phone_type[${idx}]">
                <option value="mobile" ${type === 'mobile' ? 'selected' : ''}>موبایل</option>
                <option value="home"   ${type === 'home'   ? 'selected' : ''}>منزل</option>
                <option value="work"   ${type === 'work'   ? 'selected' : ''}>محل کار</option>
                <option value="other"  ${type === 'other'  ? 'selected' : ''}>سایر</option>
            </select>
            <label style="white-space:nowrap;font-weight:400">
                <input type="radio" name="phone_primary" value="${idx}" ${isPrimary ? 'checked' : ''}> اصلی
            </label>
            <button type="button" class="btn btn-danger btn-sm remove-btn">×</button>
        `;
        row.querySelector('.remove-btn').addEventListener('click', () => row.remove());
        return row;
    }

    // Seed with POST data (after validation error) or existing DB phones
    <?php
    $hasPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
    if ($hasPost) {
        $pn = array_values(array_filter(array_map('trim', (array)($_POST['phone_number'] ?? [])), fn($v) => $v !== ''));
        $pt = array_values((array)($_POST['phone_type'] ?? []));
        $pp = (int)($_POST['phone_primary'] ?? 0);
        echo 'const seed = ' . json_encode(array_map(fn($v, $i) => ['n' => $v, 't' => $pt[$i] ?? 'mobile', 'p' => $i === $pp], $pn, array_keys($pn))) . ";\n";
    } else {
        $seed = array_map(fn($ph) => ['n' => $ph['phone_number'], 't' => $ph['phone_type'], 'p' => (bool)$ph['is_primary']], $existingPhones);
        echo 'const seed = ' . json_encode($seed) . ";\n";
    }
    ?>

    if (seed.length > 0) {
        seed.forEach(function(s) {
            list.appendChild(createRow(s.n, s.t, s.p));
        });
    } else {
        list.appendChild(createRow('', 'mobile', true));
    }

    addBtn.addEventListener('click', () => {
        list.appendChild(createRow('', 'mobile', list.children.length === 0));
    });
})();
</script>

</body>
</html>
