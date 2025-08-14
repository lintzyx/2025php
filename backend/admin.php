<?php
include "config.php";

// 確保 uploads 目錄存在
$upload_dir = __DIR__ . "/uploads/";
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

// 新增作品
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $image_path = '';

    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            $new_name = time() . "_" . rand(1000,9999) . ".$ext";
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_name)) {
                $image_path = "backend/uploads/" . $new_name;
            }
        }
    }

    $stmt = $conn->prepare("INSERT INTO works (title, description, image) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $title, $desc, $image_path);
    $stmt->execute();
}

// 刪除作品
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("SELECT image FROM works WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $file_path = __DIR__ . "/uploads/" . basename($row['image']);
        if (file_exists($file_path)) unlink($file_path);
    }
    $stmt = $conn->prepare("DELETE FROM works WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

$result = $conn->query("SELECT * FROM works ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <title>後台管理</title>
  <style>body{font-family:Arial;margin:20px;} img{vertical-align:middle;margin-right:10px;}</style>
</head>
<body>
<h2>作品管理</h2>
<form method="post" enctype="multipart/form-data">
  <p>標題：<input name="title" required></p>
  <p>描述：<textarea name="description" rows="3" required></textarea></p>
  <p>圖片：<input type="file" name="image" accept="image/*" required></p>
  <button type="submit">新增</button>
</form>
<hr>
<?php while ($row = $result->fetch_assoc()): ?>
<div>
  <img src="../<?= htmlspecialchars($row['image']) ?>" width="80" alt="">
  <?= htmlspecialchars($row['title']) ?>
  <a href="?delete=<?= intval($row['id']) ?>" onclick="return confirm('確定刪除?')">刪除</a>
</div>
<?php endwhile; ?>
</body>
</html>
