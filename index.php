<?php include "backend/config.php"; ?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>我的作品集</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>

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

<header id="home" class="vh-100 d-flex align-items-center justify-content-center text-white bg-primary">
  <div class="text-center">
    <h1>歡迎來到我的作品集</h1>
    <p>前端 + 後端整合示範</p>
  </div>
</header>

<section id="about" class="container py-5">
  <h2>關於我</h2>
  <p>我是網頁設計學生，這是作品示範。</p>
</section>

<section id="works" class="py-5 bg-light">
  <div class="container">
    <h2>作品集</h2>
    <div class="row">
      <?php
      $result = $conn->query("SELECT * FROM works ORDER BY id DESC");
      while ($row = $result->fetch_assoc()):
      ?>
      <div class="col-md-4 mb-4">
        <div class="card h-100">
          <img src="<?= htmlspecialchars($row['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($row['title']) ?>">
          <div class="card-body">
            <h5 class="card-title"><?= htmlspecialchars($row['title']) ?></h5>
            <p class="card-text"><?= nl2br(htmlspecialchars($row['description'])) ?></p>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<section id="weather" class="py-5 bg-light">
  <div class="container">
    <h2>即時天氣</h2>
    <div id="weatherData">載入中...</div>
  </div>
</section>

<footer class="bg-dark text-white text-center py-3">© 2025 我的作品集</footer>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="app.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
