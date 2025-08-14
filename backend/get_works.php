<?php
include "config.php";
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
