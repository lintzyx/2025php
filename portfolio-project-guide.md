# 作品集網站完整建置教學

這是一份**從零開始**建立「前端+後端整合」作品集網站的完整教學，即使是程式設計新手也能跟著步驟完成。

## 📋 專案簡介

這個作品集網站具備以下功能：
- ✅ **前端首頁**：漂亮的Bootstrap版面，自動顯示作品集
- ✅ **後台管理**：可以新增/刪除作品，上傳圖片
- ✅ **資料庫整合**：使用MySQL儲存作品資料
- ✅ **圖片上傳**：圖片自動存到伺服器，前端正確顯示
- ✅ **即時天氣**：串接API顯示天氣資訊

---

## 🗂️ 專案檔案結構說明

```
D:\project\                    ← 專案根目錄（網站根目錄）
│  index.php                   ← 首頁（顯示作品集）
│  style.css                   ← 網頁樣式檔案
│  app.js                      ← 前端JavaScript功能
└─backend\                     ← 後端PHP程式資料夾
    │  config.php              ← 資料庫連線設定
    │  admin.php               ← 後台管理頁面
    │  get_works.php           ← API接口（可選用）
    └─uploads\                 ← 圖片上傳存放資料夾
        ├─ sample1.jpg         ← 測試圖片1
        └─ sample2.jpg         ← 測試圖片2
```

**為什麼這樣設計？**
- `D:\project\` 是網站根目錄，瀏覽器訪問 `http://localhost/` 時會對應到這裡
- `backend\` 資料夾放所有後端程式，方便管理
- `uploads\` 專門放上傳的圖片，路徑清楚不會亂

---

## 🛠️ 建置步驟

### 步驟1：建立資料夾結構
在 `D:\project\` 下建立上述的檔案與資料夾結構。

### 步驟2：建立資料庫
使用phpMyAdmin匯入以下SQL檔案：

**database.sql** - 建立資料庫與資料表
```sql
-- 建立資料庫（如果不存在的話）
CREATE DATABASE IF NOT EXISTS portfolio DEFAULT CHARACTER SET utf8mb4;
USE portfolio;

-- 建立作品資料表
CREATE TABLE IF NOT EXISTS works (
    id INT PRIMARY KEY AUTO_INCREMENT,    -- 作品編號（自動遞增）
    title VARCHAR(100),                    -- 作品標題
    description TEXT,                      -- 作品描述
    image VARCHAR(255)                     -- 圖片路徑
);

-- 插入兩筆測試資料
INSERT INTO works (title, description, image) VALUES
('範例作品1', '這是一個示範作品', 'backend/uploads/sample1.jpg'),
('範例作品2', '這是另一個作品', 'backend/uploads/sample2.jpg');
```

**為什麼這樣設計？**
- `utf8mb4` 編碼支援中文和特殊符號
- `AUTO_INCREMENT` 讓每個作品都有唯一編號
- `image` 欄位存的是「相對於網站根目錄的路徑」，這樣前端才能正確顯示圖片

### 步驟3：後端程式檔案

**backend/config.php** - 資料庫連線設定
```php
<?php
// 資料庫連線參數
$host = "localhost";        // 主機名稱（本地開發用localhost）
$user = "root";             // 資料庫使用者名稱（XAMPP預設是root）
$pass = "";                 // 資料庫密碼（XAMPP預設為空）
$dbname = "portfolio";      // 要連接的資料庫名稱

// 建立MySQL連線
$conn = new mysqli($host, $user, $pass, $dbname);

// 檢查連線是否成功
if ($conn->connect_error) {
    die("連線失敗：" . $conn->connect_error);
}

// 設定字元編碼為UTF-8，確保中文正常顯示
$conn->set_charset("utf8mb4");
?>
```

**為什麼要這樣寫？**
- 把資料庫設定寫在獨立檔案，其他頁面只要 `include` 就能連線
- 檢查連線錯誤，避免程式執行到一半才發現資料庫有問題
- 設定編碼避免中文亂碼

**backend/admin.php** - 後台管理頁面
```php
<?php
// 引入資料庫連線設定
include "config.php";

// 確保圖片上傳資料夾存在
$upload_dir = __DIR__ . "/uploads/";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);  // 建立資料夾，權限設為可讀寫
}

// 處理新增作品的表單提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 取得表單資料並清除空白
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $image_path = '';  // 預設圖片路徑為空

    // 處理圖片上傳
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // 取得檔案副檔名並轉為小寫
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        // 允許的圖片格式
        $allowed = ['jpg','jpeg','png','gif'];
        
        if (in_array($ext, $allowed)) {
            // 產生唯一檔名（時間戳記+隨機數字）
            $new_name = time() . "_" . rand(1000,9999) . ".$ext";
            
            // 移動上傳的檔案到指定位置
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_name)) {
                // 儲存可被前端訪問的相對路徑
                $image_path = "backend/uploads/" . $new_name;
            }
        }
    }

    // 將資料插入資料庫（使用預處理語句防止SQL注入）
    $stmt = $conn->prepare("INSERT INTO works (title, description, image) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $title, $desc, $image_path);
    $stmt->execute();
}

// 處理刪除作品
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);  // 確保ID是整數
    
    // 先找出要刪除的圖片檔案
    $stmt = $conn->prepare("SELECT image FROM works WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res && $row = $res->fetch_assoc()) {
        // 刪除實體圖片檔案
        $file_path = __DIR__ . "/uploads/" . basename($row['image']);
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    // 從資料庫刪除記錄
    $stmt = $conn->prepare("DELETE FROM works WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// 取得所有作品資料
$result = $conn->query("SELECT * FROM works ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <title>後台管理</title>
  <style>
    body{font-family:Arial;margin:20px;} 
    img{vertical-align:middle;margin-right:10px;}
  </style>
</head>
<body>
<h2>作品管理</h2>

<!-- 新增作品表單 -->
<form method="post" enctype="multipart/form-data">
  <p>標題：<input name="title" required></p>
  <p>描述：<textarea name="description" rows="3" required></textarea></p>
  <p>圖片：<input type="file" name="image" accept="image/*" required></p>
  <button type="submit">新增</button>
</form>

<hr>

<!-- 顯示現有作品清單 -->
<?php while ($row = $result->fetch_assoc()): ?>
<div>
  <img src="../<?= htmlspecialchars($row['image']) ?>" width="80" alt="">
  <?= htmlspecialchars($row['title']) ?>
  <a href="?delete=<?= intval($row['id']) ?>" onclick="return confirm('確定刪除?')">刪除</a>
</div>
<?php endwhile; ?>

</body>
</html>
```

**為什麼這樣寫？**
- 用 `time()` + 隨機數產生唯一檔名，避免檔名重複
- 檢查檔案格式，只允許圖片檔案上傳
- 使用預處理語句（prepared statement）防止SQL注入攻擊
- 刪除作品時，同時刪除實體圖片檔案，避免垃圾檔案累積
- 用 `htmlspecialchars()` 防止XSS攻擊

### 步驟4：前端頁面檔案

**index.php** - 首頁
```php
<?php 
// 引入資料庫連線
include "backend/config.php"; 
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>我的作品集</title>
  <!-- Bootstrap CSS框架 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- 自訂CSS -->
  <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- 固定在頂部的導覽列 -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
  <div class="container">
    <a class="navbar-brand" href="#home">我的作品集</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="#home">首頁</a></li>
        <li class="nav-item"><a class="nav-link" href="#about">關於我</a></li>
        <li class="nav-item"><a class="nav-link" href="#works">作品集</a></li>
        <li class="nav-item"><a class="nav-link" href="#weather">天氣資訊</a></li>
        <li class="nav-item"><a class="nav-link" href="backend/admin.php" target="_blank">後台管理</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- 首頁橫幅區域 -->
<header id="home" class="vh-100 d-flex align-items-center justify-content-center text-white bg-primary">
  <div class="text-center">
    <h1>歡迎來到我的作品集</h1>
    <p>前端 + 後端整合示範</p>
  </div>
</header>

<!-- 關於我區域 -->
<section id="about" class="container py-5">
  <h2>關於我</h2>
  <p>我是網頁設計學生，這是作品示範。</p>
</section>

<!-- 作品集區域 - 重點！動態從資料庫載入 -->
<section id="works" class="py-5 bg-light">
  <div class="container">
    <h2>作品集</h2>
    <div class="row">
      <?php
      // 從資料庫取得所有作品（按新到舊排序）
      $result = $conn->query("SELECT * FROM works ORDER BY id DESC");
      
      // 用迴圈輸出每一個作品
      while ($row = $result->fetch_assoc()):
      ?>
      <div class="col-md-4 mb-4">
        <div class="card h-100">
          <!-- 作品圖片 -->
          <img src="<?= htmlspecialchars($row['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($row['title']) ?>">
          <div class="card-body">
            <!-- 作品標題 -->
            <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
            <!-- 作品描述（支援換行） -->
            <p class="card-text"><?= nl2br(htmlspecialchars($row['description'])) ?></p>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<!-- 天氣資訊區域 -->
<section id="weather" class="py-5 bg-light">
  <div class="container">
    <h2>即時天氣</h2>
    <div id="weatherData">載入中...</div>
  </div>
</section>

<!-- 頁尾 -->
<footer class="bg-dark text-white text-center py-3">© 2025 我的作品集</footer>

<!-- JavaScript檔案 -->
<script src="app.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
```

**為什麼這樣寫？**
- 首頁直接用PHP從資料庫抓資料，不需要額外的AJAX請求
- 用Bootstrap的網格系統（`col-md-4`）讓作品以卡片形式排列
- `nl2br()` 讓描述文字的換行正常顯示
- 所有輸出都用 `htmlspecialchars()` 防止XSS攻擊

**app.js** - 前端JavaScript功能
```javascript
$(document).ready(function(){
    // 頁面載入完成後執行天氣API
    $.getJSON(
      "https://api.open-meteo.com/v1/forecast?latitude=25.03&longitude=121.56&current_weather=true"
    )
    .done(function(res){
      // API成功回傳資料
      if(res.current_weather){
        let w = res.current_weather;
        $("#weatherData").html(
          `台北現在溫度：<strong>${w.temperature}°C</strong>，風速 ${w.windspeed} km/h`
        );
      } else {
        $("#weatherData").html("天氣資料暫時無法取得");
      }
    })
    .fail(function(){
      // API請求失敗
      $("#weatherData").html("無法連接天氣服務，請稍後再試");
    });
});
```

**為什麼這樣寫？**
- 用 `.done()` 和 `.fail()` 處理成功與失敗的情況
- 避免頁面一直顯示「載入中...」的問題
- 給使用者明確的錯誤提示

**style.css** - 網頁樣式
```css
/* 平滑滾動效果 */
html {
  scroll-behavior: smooth;
}

/* 卡片懸停效果 */
.card:hover {
  transform: scale(1.05);    /* 放大5% */
  transition: 0.3s;          /* 0.3秒動畫過渡 */
}
```

**為什麼這樣寫？**
- `scroll-behavior: smooth` 讓導覽列點擊後平滑滾動到對應區域
- 卡片懸停效果提升使用者體驗

---

## 🚀 使用步驟

### 1. 環境準備
- 安裝XAMPP（包含Apache + MySQL + PHP）
- 確保Apache和MySQL服務都有啟動

### 2. 檔案部署
- 將所有檔案放到 `D:\project\` 資料夾
- 確保XAMPP的網站根目錄指向 `D:\project\`

### 3. 資料庫設定
- 開啟 `http://localhost/phpmyadmin`
- 匯入 `database.sql` 檔案
- 確認 `portfolio` 資料庫和 `works` 資料表建立成功

### 4. 測試圖片準備
- 在 `D:\project\backend\uploads\` 放兩張圖片
- 分別命名為 `sample1.jpg` 和 `sample2.jpg`

### 5. 測試運行
- 瀏覽 `http://localhost/index.php` 查看首頁
- 瀏覽 `http://localhost/backend/admin.php` 測試後台功能

---

## 📚 學習重點

### 1. 前後端整合
- 前端用HTML/CSS/JavaScript處理使用者介面
- 後端用PHP處理業務邏輯和資料庫操作
- 兩者透過表單提交和資料庫查詢進行溝通

### 2. 資料庫設計
- 用AUTO_INCREMENT建立唯一ID
- 圖片不直接存資料庫，而是存檔案路徑
- 使用預處理語句防止SQL注入

### 3. 檔案上傳處理
- 檢查檔案類型和大小
- 產生唯一檔名避免衝突
- 正確設定檔案權限

### 4. 安全性考量
- 使用 `htmlspecialchars()` 防止XSS攻擊
- 使用預處理語句防止SQL注入
- 檢查使用者輸入的資料格式

### 5. 用戶體驗
- 提供明確的錯誤訊息
- 加入載入動畫和過渡效果
- 響應式設計支援不同裝置

---

## 🔧 常見問題與解決方法

### Q1: 圖片無法顯示？
**A:** 檢查以下幾點：
- 圖片檔案是否存在於 `backend/uploads/` 資料夾
- 資料庫中的圖片路徑是否正確（應為 `backend/uploads/檔名.jpg`）
- XAMPP的Apache服務是否正常運行

### Q2: 資料庫連線失敗？
**A:** 檢查以下幾點：
- MySQL服務是否啟動
- `config.php` 中的資料庫帳號密碼是否正確
- 資料庫名稱是否存在

### Q3: 天氣資訊顯示「載入中」很久？
**A:** 可能原因：
- 網路連線問題
- API服務暫時無法使用
- 已有錯誤處理機制會自動顯示錯誤訊息

### Q4: 後台無法上傳檔案？
**A:** 檢查以下幾點：
- `uploads` 資料夾是否存在且有寫入權限
- PHP設定是否允許檔案上傳
- 檔案大小是否超過限制

---

## 🎯 進階擴充建議

完成基礎版本後，可以考慮加入以下功能：

1. **使用者登入系統** - 保護後台管理頁面
2. **圖片縮圖生成** - 提升頁面載入速度
3. **分頁功能** - 當作品數量很多時使用
4. **搜尋功能** - 讓訪客能搜尋特定作品
5. **RWD優化** - 進一步優化手機版顯示
6. **SEO優化** - 加入meta標籤提升搜尋引擎排名

這個專案涵蓋了現代網站開發的核心技術，是學習全端開發的絕佳起點！