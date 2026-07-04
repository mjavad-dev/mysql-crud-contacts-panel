<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/db.php';

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect('index.php');
}

$db = db();

// Verify the contact exists and is active
$stmt = $db->prepare('SELECT id, first_name, last_name FROM contacts WHERE id = ? AND is_active = 1');
$stmt->execute([$id]);
$contact = $stmt->fetch();

if (!$contact) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'مخاطب یافت نشد یا قبلاً حذف شده است.'];
    redirect('index.php');
}

// ── Soft delete ───────────────────────────────────────────────────────────
$db->prepare('UPDATE contacts SET is_active = 0, updated_at = NOW() WHERE id = ?')
   ->execute([$id]);

$name = $contact['first_name'] . ' ' . $contact['last_name'];
$_SESSION['flash'] = ['type' => 'success', 'msg' => "مخاطب «{$name}» با موفقیت حذف شد."];

redirect('index.php');
