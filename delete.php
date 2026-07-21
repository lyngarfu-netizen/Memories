<?php
include 'db.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // 1. Cari nama fail gambar dalam database dulu sebelum padam
    $stmt = $conn->prepare("SELECT image_path FROM photos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $image_path = "uploads/" . $row['image_path'];

        // 2. Padam fail gambar dari folder 'uploads' jika wujud
        if (file_exists($image_path)) {
            unlink($image_path);
        }

        // 3. Padam rekod dari database (phpMyAdmin)
        $deleteStmt = $conn->prepare("DELETE FROM photos WHERE id = ?");
        $deleteStmt->bind_param("i", $id);
        $deleteStmt->execute();
        $deleteStmt->close();
    }
    $stmt->close();
}

// Redirect balik ke halaman utama dengan mesej kejayaan
header("Location: index.php?status=deleted");
exit();
?>