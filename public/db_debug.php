<?php
require_once __DIR__ . '/../Model/DBConfig.php';
$db = new Database();
$db->connect();
$db->execute("SELECT id, title, price, status, teacher_id, created_at, updated_at FROM courses ORDER BY id ASC");
echo "<h2>Courses</h2>";
echo "<table border=1 cellpadding=6><tr><th>id</th><th>title</th><th>price</th><th>status</th><th>teacher_id</th><th>created_at</th><th>updated_at</th></tr>";
while ($r = $db->getData()) {
    if (!$r) break;
    echo "<tr>";
    echo "<td>" . htmlspecialchars($r['id']) . "</td>";
    echo "<td>" . htmlspecialchars($r['title']) . "</td>";
    echo "<td>" . htmlspecialchars($r['price']) . "</td>";
    echo "<td>" . htmlspecialchars($r['status']) . "</td>";
    echo "<td>" . htmlspecialchars($r['teacher_id']) . "</td>";
    echo "<td>" . htmlspecialchars($r['created_at']) . "</td>";
    echo "<td>" . htmlspecialchars($r['updated_at']) . "</td>";
    echo "</tr>";
}
echo "</table>";
?>
