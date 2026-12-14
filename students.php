<?php
require __DIR__ . '/db.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$fields = [
    'citizen_id'   => 'เลขประจำตัวประชาชน',
    'std_title'    => 'คำนำหน้า',
    'std_fullname' => 'ชื่อ-นามสกุล',
    'std_level'    => 'ระดับชั้น',
    'std_major'    => 'สาขาวิชา',
    'std_date'    => 'วันที่สมัคร'
];

$field = isset($_GET['field']) && is_string($_GET['field'])
    ? $_GET['field'] : '';

$keyword = isset($_GET['keyword']) && is_string($_GET['keyword'])
    ? trim($_GET['keyword']) : '';

$sql = "SELECT id, citizen_id, std_title, std_fullname,
               std_level, std_major, std_date
        FROM student";
$params = [];

// อนุญาตให้ค้นหาเฉพาะคอลัมน์ใน $fields
if (isset($fields[$field]) && $keyword !== '') {
    $sql .= " WHERE $field LIKE :keyword";
    $params['keyword'] = '%' . $keyword . '%';
}

$sql .= " ORDER BY std_date DESC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>รายชื่อผู้สมัคร</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px 16px;
            font-family: Tahoma, sans-serif;
            font-size: 14px;
            color: #344054;
            background: #fff;
        }

        .panel {
            max-width: 1100px;
            margin: 20px auto;
            padding: 16px;
            border: 1px solid #333;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #91c7c8;
        }

        h2 {
            margin: 0;
            font-size: 18px;
            color: #344054;
        }

        .search {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        select, input, button, .btn {
            font: inherit;
            padding: 8px 10px;
            border: 1px solid #d0d5dd;
            border-radius: 5px;
        }

        select, input { background: white; }

        button, .btn {
            cursor: pointer;
            text-decoration: none;
            color: white;
            border: 0;
        }

        .btn-search { background: #258ac2; }
        .btn-add { background: #22a65a; }

        .table-wrap {
            margin-top: 14px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        th, td {
            padding: 12px 8px;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap;
        }

        th {
            background: #f4f5f7;
            font-weight: bold;
        }

        tbody tr:hover { background: #f8fafc; }

        .level {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            background: #e1f4ff;
            color: #087ba5;
        }

        .action {
            color: #344054;
            text-decoration: none;
        }

        .action:hover { text-decoration: underline; }

        .back {
            display: inline-block;
            margin-top: 16px;
            color: #06345c;
        }

        .empty { text-align: center; }
    </style>
</head>
<body>
<main class="panel">
    <div class="toolbar">
        <h2>รายชื่อผู้สมัครเรียนล่าสุดดดด</h2>

        <form method="get" action="index.php" class="search">
            <label for="field">ค้นหาด้วย</label>
            <select name="field" id="field" required>
                <option value="">-- กรุณาเลือก --</option>
                <?php foreach ($fields as $key => $label): ?>
                    <option value="<?= e($key) ?>"
                        <?= $field === $key ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="text" name="keyword"
                   value="<?= e($keyword) ?>" required>
            <button type="submit" class="btn-search">ค้นหา</button>

            <?php if ($keyword !== ''): ?>
                <a href="index.php">ล้าง</a>
            <?php endif; ?>
        </form>

        <a href="add.php" class="btn btn-add">+ เพิ่มผู้สมัครใหม่</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>เลขประจำตัวประชาชน</th>
                    <th>คำนำหน้า</th>
                    <th>ชื่อ-นามสกุล</th>
                    <th>ระดับชั้น</th>
                    <th>สาขาวิชา</th>
                    <th>วันที่สมัคร</th>
                    <th>ลบ</th>
                    <th>แก้ไข</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $row): ?>
                    <tr>
                        <td><?= e($row['citizen_id']) ?></td>
                        <td><?= e($row['std_title']) ?></td>
                        <td><?= e($row['std_fullname']) ?></td>
                        <td>
                            <span class="level"><?= e($row['std_level']) ?></span>
                        </td>
                        <td><?= e($row['std_major']) ?></td>
                        <td><?= e($row['std_date']) ?></td>
                        <td>
                            <a class="action"
                               href="delete.php?id=<?= (int)$row['id'] ?>">ลบ</a>
                        </td>
                        <td>
                            <a class="action"
                               href="edit.php?id=<?= (int)$row['id'] ?>">แก้ไข</a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$students): ?>
                    <tr>
                        <td colspan="8" class="empty">ไม่พบรายชื่อผู้สมัคร</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <a class="back" href="menu.php">กลับหน้าเมนู</a>
</main>
</body>
</html>