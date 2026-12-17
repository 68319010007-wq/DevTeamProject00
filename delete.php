<?php
session_start();
require __DIR__ . '/db.php';

$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('รหัสไม่ถูกต้อง');
}

$stmt = $pdo->prepare("SELECT std_fullname FROM student WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    http_response_code(404);
    exit('ไม่พบผู้สมัคร');
}

// ลบเมื่อกดยืนยันเท่านั้น ไม่ลบทันทีที่เปิดหน้า
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('คำขอไม่ถูกต้อง');
    }

    $stmt = $pdo->prepare("DELETE FROM student WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ยืนยันลบผู้สมัคร</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f5f6f8; }
        main { max-width: 480px; margin: 50px auto; padding: 22px;
               background: white; border: 1px solid #ddd;
               border-radius: 8px; text-align: center; }
        button, a { display: inline-block; padding: 9px 16px;
                    border: 0; border-radius: 4px; font: inherit;
                    color: white; text-decoration: none; cursor: pointer; }
        button { background: #dc3545; }
        a { background: #64748b; }
    </style>
</head>
<body>
<main>
    <h2>ยืนยันการลบ</h2>
    <p>ต้องการลบผู้สมัคร <strong><?= e($student['std_fullname']) ?></strong> หรือไม่?</p>
    <p>เมื่อลบแล้วจะไม่สามารถกู้คืนจากหน้าานี้ได้</p>

    <form method="post" action="delete.php?id=<?= (int)$id ?>">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <button type="submit">ยืนยันการลบ</button>
        <a href="index.php">ยกเลิก</a>
    </form>
</main>
</body>
</html>