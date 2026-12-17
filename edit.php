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

$stmt = $pdo->prepare("SELECT * FROM student WHERE id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    http_response_code(404);
    exit('ไม่พบผู้สมัคร');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) ||
        !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('คำขอไม่ถูกต้อง');
    }

    $fields = ['citizen_id', 'std_title', 'std_fullname', 'std_level', 'std_major'];
    foreach ($fields as $key) {
        $data[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }

    if (!preg_match('/^[0-9]{13}$/', $data['citizen_id'])) {
        $error = 'กรุณากรอกเลขประชาชน 13 หลัก';
    } elseif (!in_array($data['std_title'], ['นาย', 'นางสาว', 'นาง'], true) ||
              !in_array($data['std_level'], ['ปวช.', 'ปวส.'], true) ||
              $data['std_fullname'] === '' || $data['std_major'] === '') {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } else {
        $check = $pdo->prepare("
            SELECT id FROM student WHERE citizen_id = ? AND id <> ? LIMIT 1
        ");
        $check->execute([$data['citizen_id'], $id]);

        if ($check->fetch()) {
            $error = 'เลขประชาชนนี้ซ้ำกับผู้สมัครแถวอื่น';
        } else {
            $stmt = $pdo->prepare("
                UPDATE student SET citizen_id = ?, std_title = ?,
                std_fullname = ?, std_level = ?, std_major = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $data['citizen_id'], $data['std_title'], $data['std_fullname'],
                $data['std_level'], $data['std_major'], $id
            ]);
            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>แก้ไขผู้สมัคร</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f5f6f8; }
        main { max-width: 480px; margin: 30px auto; padding: 22px;
               background: white; border: 1px solid #ddd; border-radius: 8px; }
        label { display: block; margin-top: 12px; }
        input, select { box-sizing: border-box; width: 100%; padding: 9px;
                        margin-top: 5px; font: inherit; border: 1px solid #ccc;
                        border-radius: 4px; }
        button, .back { display: inline-block; margin-top: 18px; padding: 9px 16px;
                        border: 0; border-radius: 4px; font: inherit;
                        color: white; text-decoration: none; cursor: pointer; }
        button { background: #1677b8; }
        .back { background: #64748b; }
        .error { color: #b91c1c; }
    </style>
</head>
<body>
<main>
    <h2>แก้ไขข้อมูลผู้สมัคร</h2>
    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="edit.php?id=<?= (int)$id ?>">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

        <label>เลขประจำตัวประชาชน
            <input name="citizen_id" value="<?= e($data['citizen_id']) ?>"
                   pattern="[0-9]{13}" maxlength="13" inputmode="numeric" required>
        </label>

        <label>คำนำหน้า
            <select name="std_title" required>
                <option value="">-- เลือกคำนำหน้า --</option>
                <?php foreach (['นาย', 'นางสาว', 'นาง'] as $v): ?>
                    <option <?= $data['std_title'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>ชื่อ-นามสกุล
            <input name="std_fullname" maxlength="50"
                   value="<?= e($data['std_fullname']) ?>" required>
        </label>

        <label>ระดับชั้น
            <select name="std_level" required>
                <option value="">-- เลือกระดับชั้น --</option>
                <?php foreach (['ปวช.', 'ปวส.'] as $v): ?>
                    <option <?= $data['std_level'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>สาขาวิชา
            <input name="std_major" maxlength="50"
                   value="<?= e($data['std_major']) ?>" required>
        </label>

        <button type="submit">บันทึกการแก้ไขข</button>
        <a class="back" href="index.php">กลับ</a>
    </form>
</main>
</body>
</html>